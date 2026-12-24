//! `state-export` — le corpus des états, des faits, des offres et des paiements écrit par le Rust (cyberpunk E12/4.5) :
//! les mêmes fichiers que `cyberpunk:state:export` du PHP, à l'octet, et `invariants.txt`, que le PHP écrit par
//! `cyberpunk:invariants:vector --corpus`.
//!
//! ```text
//! state-export DOSSIER PLUGINS FIXTURES     # make cyberpunk-state-export ENGINE=rust
//! ```
//!
//! - DOSSIER, celui que les contrôles lisent (`state-corpus`, `fact-corpus`, `offer-corpus`, `pay-corpus`,
//!   `invariant-corpus`). Ses vues et ses journaux (`views/`, `journals/`, `views.json`) restent : le PHP seul les écrit ;
//! - PLUGINS, `src/Plugin` : les listes suivies et le rapport `measure.md`, dont chaque partie mesurée doit retrouver
//!   l'empreinte ;
//! - FIXTURES, `tests/js/e2e/fixtures` : les parties déclarées, jouées sur leur déclaration, leurs états étant leurs
//!   points.
//!
//! **Ce que ces octets prouvent dépend de qui les écrit.** Écrits par le PHP, ils sont une référence. Écrits par le Rust,
//! ils ne le deviennent qu'une fois égaux à ceux du PHP : un moteur relu par lui-même ne prouve que ses formes.
//! Code 1 quand une empreinte ou un point n'est pas celui qui est publié, 2 sur une erreur.

use std::collections::BTreeMap;
use std::fs;
use std::path::Path;
use std::process::ExitCode;

use engine_cyberpunk::cards::CardBook;
use engine_cyberpunk::chance::{Chance, DrawList};
use engine_cyberpunk::deck::{self, GameDeck};
use engine_cyberpunk::fact::{Fact, FactLog};
use engine_cyberpunk::invariants;
use engine_cyberpunk::ordered::Ordered;
use engine_cyberpunk::policy::CpuBehaviour;
use engine_cyberpunk::referee::{Answer, Referee, StepTaken};
use engine_cyberpunk::reference::{self, BEHAVIOURS};
use engine_cyberpunk::request::{ActionKind, Offer, REQUEST_KINDS};
use engine_cyberpunk::setup;
use engine_cyberpunk::state::{self, CURRENT, GameState, to_php_json};
use engine_cyberpunk::whole_game::{self, Interrupted, MAX_TURNS};
use serde_json::{Map, Value};
use sha2::{Digest, Sha256};

#[path = "export/offers.rs"]
mod offers;
#[path = "corpus/payment.rs"]
mod payment;
#[path = "export/payments.rs"]
mod payments;
#[path = "export/pretty.rs"]
mod pretty;
#[path = "export/walk.rs"]
mod walk;

use offers::Offers;
use payments::Payments;
use walk::{Answerer, Recorder, walk};

fn main() -> ExitCode {
    let arguments: Vec<String> = std::env::args().skip(1).collect();
    let [dir, plugins, fixtures] = arguments.as_slice() else {
        eprintln!("usage : state-export DOSSIER PLUGINS FIXTURES");
        return ExitCode::from(2);
    };
    match run(Path::new(dir), Path::new(plugins), Path::new(fixtures)) {
        Ok(failures) if failures.is_empty() => ExitCode::SUCCESS,
        Ok(failures) => {
            eprintln!("{}", failures.join("\n"));
            ExitCode::from(1)
        }
        Err(message) => {
            eprintln!("state-export : {message}");
            ExitCode::from(2)
        }
    }
}

fn run(dir: &Path, plugins: &Path, fixtures: &Path) -> Result<Vec<String>, String> {
    let book = CardBook::tracked().map_err(|error| error.to_string())?;
    let lists = reference::lists(&plugins.join(reference::DECKS))?;
    let decks: Vec<Listed<'_>> = lists
        .iter()
        .map(|(slug, text)| Listed::read(slug, text, &book))
        .collect::<Result<_, _>>()?;
    let mut corpus = Corpus::open(dir, &book)?;
    corpus.games(&decks, &read(&plugins.join(reference::REPORT))?)?;
    corpus.fixtures(&decks, fixtures)?;

    corpus.finish()
}

/// Une liste suivie : son nom de fichier, celui de sa première ligne (`# gig control`), qu'une fixture cite, et ses cartes.
struct Listed<'a> {
    slug: &'a str,
    title: &'a str,
    deck: GameDeck<'a>,
}

impl<'a> Listed<'a> {
    fn read(slug: &'a str, text: &'a str, book: &'a CardBook) -> Result<Listed<'a>, String> {
        let title = text.lines().next().unwrap_or_default().trim_start_matches('#').trim();
        let deck = deck::read(text, book).map_err(|refused| format!("{slug} : {refused}"))?;

        Ok(Listed { slug, title, deck })
    }
}

/// Une partie à écrire : son chemin sans extension, qui répond, et ce que ses états doivent être.
struct Played<'a> {
    path: String,
    referee: Referee,
    origin: GameState,
    answerer: Answerer<'a>,
}

/// Ce que l'export écrit, et ce que ses manifestes en disent.
struct Corpus<'a> {
    dir: &'a Path,
    book: &'a CardBook,
    files: Vec<Ordered>,
    facts: Vec<Ordered>,
    offers: Vec<Ordered>,
    payments: Vec<Ordered>,
    /// Les comptes des paiements, tous fichiers réunis.
    by_caller: BTreeMap<String, i64>,
    unexplained: BTreeMap<String, i64>,
    refused_by_effect: i64,
    invariants: String,
    failures: Vec<String>,
    states: usize,
}

/// Les états d'une partie et ses faits ; `until`, le point où une fixture arrête les siens.
struct Track<'a> {
    states: Vec<GameState>,
    facts: Vec<Fact>,
    until: Option<&'a GameState>,
    reached: Option<usize>,
}

impl Recorder for Track<'_> {
    fn at(&mut self, state: &GameState) -> Result<(), String> {
        match self.until {
            None => self.states.push(state.clone()),
            Some(point) if self.reached.is_none() && state == point => self.reached = Some(self.facts.len()),
            Some(_) => {}
        }

        Ok(())
    }

    fn step(&mut self, _before: &GameState, _step: &StepTaken) -> Result<(), String> {
        Ok(())
    }

    fn answer(&mut self, _state: &GameState, _offer: &Offer, answer: &Answer) -> Result<(), String> {
        self.facts.extend(answer.fact.clone());

        Ok(())
    }
}

impl<'a> Corpus<'a> {
    /// Les dossiers créés, ce qu'un export précédent y a laissé retiré.
    fn open(dir: &'a Path, book: &'a CardBook) -> Result<Corpus<'a>, String> {
        for kind in ["", "facts", "offers", "payments"] {
            for group in ["games", "fixtures"] {
                let folder = dir.join(kind).join(group);
                fs::create_dir_all(&folder).map_err(|error| format!("{} : {error}", folder.display()))?;
                let entries = fs::read_dir(&folder).map_err(|error| format!("{} : {error}", folder.display()))?;
                for file in entries.flatten().map(|entry| entry.path()) {
                    if file.extension().is_some_and(|kind| kind == "json" || kind == "jsonl") {
                        fs::remove_file(&file).map_err(|error| format!("{} : {error}", file.display()))?;
                    }
                }
            }
        }

        Ok(Corpus {
            dir,
            book,
            files: Vec::new(),
            facts: Vec::new(),
            offers: Vec::new(),
            payments: Vec::new(),
            by_caller: BTreeMap::new(),
            unexplained: BTreeMap::new(),
            refused_by_effect: 0,
            invariants: String::new(),
            failures: Vec::new(),
            states: 0,
        })
    }

    /// Les parties de la mesure : chaque couple ordonné des listes, la graine `n·i + j`, `baseline` contre `baseline`.
    fn games(&mut self, decks: &[Listed<'_>], report: &str) -> Result<(), String> {
        let published = reference::published(report);
        let pairs = decks
            .iter()
            .flat_map(|first| decks.iter().map(move |second| (first, second)));
        for ((first, second), seed) in pairs.zip(0..) {
            let path = format!("games/{seed:02}-{}-{}", first.slug, second.slug);
            let origin = setup::origin(&first.deck, &second.deck, Some(seed));
            let whole = whole_game::play(origin.clone(), BEHAVIOURS, false, &path, MAX_TURNS).map_err(interrupted)?;
            let row = format!("| `{}` | `{}` | {seed} |", first.slug, second.slug);
            let expected = published.get(&row).map_or("rien", String::as_str);
            let failure = (!whole.fingerprint.starts_with(expected)).then(|| {
                let got = &whole.fingerprint[..12];
                format!("{path}.jsonl : empreinte {got}, le rapport suivi publie {expected}")
            });
            let game = Played {
                path,
                referee: Referee::new(Chance::for_game(Some(seed), None).map_err(|error| error.to_string())?),
                origin,
                answerer: Answerer::Behaviour(CpuBehaviour::Baseline.respondent().map_err(|error| error.message)?),
            };
            let track = self.play(&game, None)?;
            if track.facts != whole.facts || track.states.last() != Some(&whole.end) {
                return Err(format!("{} : pas la partie que son empreinte décrit", game.path));
            }
            self.states(&game.path, &track.states, failure)?;
        }
        println!("{} parties exportées", self.files.len());

        Ok(())
    }

    /// Les parties de fixture : leurs états sont leurs points, relus de la version qui les a écrits.
    fn fixtures(&mut self, decks: &[Listed<'_>], folder: &Path) -> Result<(), String> {
        let entries = fs::read_dir(folder).map_err(|error| format!("{} : {error}", folder.display()))?;
        let mut names: Vec<String> = entries
            .flatten()
            .filter_map(|entry| entry.file_name().into_string().ok())
            .filter(|name| name.starts_with("cyberpunk-") && name.ends_with(".json"))
            .collect();
        names.sort();
        for name in &names {
            self.fixture(decks, &folder.join(name), name.trim_end_matches(".json"))
                .map_err(|error| format!("{name} : {error}"))?;
        }
        println!("{} parties de fixture exportées", names.len());

        Ok(())
    }

    fn fixture(&mut self, decks: &[Listed<'_>], file: &Path, name: &str) -> Result<(), String> {
        let text = read(file)?;
        let fixture: Value = serde_json::from_str(&text).map_err(|error| error.to_string())?;
        // Le même fichier, ses clefs dans leur ordre : les octets d'un point s'y lisent.
        let ordered: Ordered = serde_json::from_str(&text).map_err(|error| error.to_string())?;
        let recorded = match ordered.get("record").and_then(|record| record.get("points")) {
            Some(Ordered::List(points)) => points,
            _ => return Err("aucun point".to_owned()),
        };
        let mut points = Vec::new();
        let mut failure = None;
        for point in recorded {
            let word = |key| point.get(key).and_then(Ordered::text).unwrap_or_default();
            let bytes = to_php_json(point.get("state").ok_or("un point sans état")?);
            let state = state::read(word("schemaVersion"), &bytes).map_err(|error| error.message)?;
            if state::write(&state) != bytes {
                let name = word("name");
                failure.get_or_insert(format!("{name} : l'état ne se réécrit pas à ses octets"));
            }
            points.push(state);
        }
        let failure = failure.map(|point: String| format!("{name}, point {point}"));
        let declaration = fixture["declaration"].as_object().ok_or("aucune déclaration")?;
        let deck = |seat: usize| {
            let title = fixture["decks"][seat].as_str().unwrap_or_default();
            let listed = decks.iter().find(|listed| listed.title == title);
            listed
                .map(|listed| &listed.deck)
                .ok_or(format!("aucune liste suivie ne s'appelle « {title} »"))
        };
        let origin = setup::origin(deck(0)?, deck(1)?, None);
        let game = Played {
            path: format!("fixtures/{name}"),
            referee: Referee::new(declared_chance(declaration, &origin)?),
            origin,
            answerer: Answerer::Declared(declaration),
        };
        self.play(&game, points.last())?;

        self.states(&game.path, &points, failure)
    }

    /// La partie jouée une fois : ses faits, ses offres et ses paiements écrits.
    fn play(&mut self, game: &Played<'_>, until: Option<&GameState>) -> Result<Track<'a>, String> {
        let mut track = Track {
            states: Vec::new(),
            facts: Vec::new(),
            until,
            reached: None,
        };
        let mut offers = Offers::new(&game.referee);
        let mut payments = Payments::new(self.book);
        walk(
            &game.referee,
            &game.origin,
            &game.answerer,
            &mut [&mut track, &mut offers, &mut payments],
        )
        .map_err(|error| format!("{} : {error}", game.path))?;
        let facts = match (until, track.reached) {
            (None, _) => track.facts.clone(),
            (Some(_), Some(count)) => track.facts[..count].to_vec(),
            (Some(_), None) => return Err("la déclaration ne passe pas par son dernier point".to_owned()),
        };
        self.log(&game.path, FactLog::new(game.origin.clone(), facts))?;
        self.offered(&game.path, &offers)?;
        self.paid(&game.path, payments)?;

        Ok(Track { until: None, ..track })
    }

    fn states(&mut self, path: &str, states: &[GameState], failure: Option<String>) -> Result<(), String> {
        let path = format!("{path}.jsonl");
        let bytes = lines(&states.iter().map(state::write).collect::<Vec<_>>());
        for (number, state) in (1..).zip(states) {
            let mut broken = invariants::messages(&invariants::violations(state));
            broken.extend(invariants::messages(&invariants::conservation(&states[0], state)));
            for message in broken {
                self.invariants.push_str(&format!("{path}:{number} {message}\n"));
            }
        }
        self.states += states.len();
        self.files.push(Ordered::object([
            ("path", path.as_str().into()),
            ("states", (states.len() as i64).into()),
            ("sha256", self.write(&path, &bytes)?.into()),
            ("failure", failure.clone().into()),
        ]));
        self.failures.extend(failure);

        Ok(())
    }

    fn log(&mut self, path: &str, log: FactLog) -> Result<(), String> {
        let path = format!("{path}.json");
        let mut by_option = BTreeMap::new();
        for fact in log.facts() {
            *by_option.entry(fact.option().as_str().to_owned()).or_default() += 1;
        }
        let sha256 = self.write(&format!("facts/{path}"), &(log.write() + "\n"))?;
        self.facts.push(Ordered::object([
            ("path", path.into()),
            ("facts", (log.count() as i64).into()),
            ("byOption", counts(&by_option)),
            ("sha256", sha256.into()),
        ]));

        Ok(())
    }

    fn offered(&mut self, path: &str, offers: &Offers<'_>) -> Result<(), String> {
        let (asked, probed) = (lines(&offers.lines), lines(&offers.probes));
        self.write(&format!("offers/{path}.jsonl"), &asked)?;
        self.write(&format!("offers/{path}.probes.jsonl"), &probed)?;
        self.offers.push(Ordered::object([
            ("path", path.into()),
            ("states", (offers.lines.len() as i64).into()),
            ("offers", offers.counts.offers.into()),
            ("probes", offers.counts.probes.into()),
            ("read", offers.counts.read.into()),
            ("raised", offers.counts.raised.into()),
            ("sha256", digest(&(asked + &probed)).into()),
        ]));

        Ok(())
    }

    fn paid(&mut self, path: &str, payments: Payments<'_>) -> Result<(), String> {
        let sha256 = self.write(&format!("payments/{path}.jsonl"), &lines(&payments.lines))?;
        self.payments.push(Ordered::object([
            ("path", path.into()),
            ("payments", (payments.lines.len() as i64).into()),
            ("byCaller", counts(&payments.by_caller)),
            ("refusedByEffect", payments.refused_by_effect.into()),
            ("unexplained", counts(&payments.unexplained)),
            ("sha256", sha256.into()),
        ]));
        self.refused_by_effect += payments.refused_by_effect;
        for (caller, count) in payments.by_caller {
            *self.by_caller.entry(caller).or_default() += count;
        }
        for (by, count) in payments.unexplained {
            *self.unexplained.entry(by).or_default() += count;
        }

        Ok(())
    }

    /// Les manifestes et `invariants.txt` ; ce qui n'est pas ce que le dépôt publie.
    fn finish(mut self) -> Result<Vec<String>, String> {
        let files = Ordered::object([("version", CURRENT.into()), ("files", self.files.clone().into())]);
        let payments = Ordered::object([
            ("version", CURRENT.into()),
            ("byCaller", counts(&self.by_caller)),
            ("refusedByEffect", self.refused_by_effect.into()),
            ("unexplained", counts(&self.unexplained)),
            ("files", std::mem::take(&mut self.payments).into()),
        ]);
        let facts = facts_manifest(std::mem::take(&mut self.facts));
        let offers = offers_manifest(std::mem::take(&mut self.offers));
        for (name, manifest) in [
            ("manifest.json", files),
            ("facts.json", facts),
            ("offers.json", offers),
            ("payments.json", payments),
        ] {
            self.write(name, &pretty::write(&manifest))?;
        }
        self.write("invariants.txt", &self.invariants)?;
        println!(
            "{} fichiers, {} états, contrat {CURRENT}",
            self.files.len(),
            self.states
        );

        Ok(self.failures)
    }

    /// Un fichier écrit ; l'empreinte de ses octets.
    fn write(&self, path: &str, bytes: &str) -> Result<String, String> {
        fs::write(self.dir.join(path), bytes).map_err(|error| format!("{path} : {error}"))?;

        Ok(digest(bytes))
    }
}

fn facts_manifest(files: Vec<Ordered>) -> Ordered {
    let actions = ActionKind::ALL
        .iter()
        .map(|kind| (kind.as_str().to_owned(), kind.request().as_str().into()))
        .collect();
    let requests: Vec<&str> = REQUEST_KINDS.iter().map(|kind| kind.as_str()).collect();

    Ordered::object([
        ("version", CURRENT.into()),
        ("actionKinds", Ordered::Object(actions)),
        ("requestKinds", requests.into()),
        ("files", files.into()),
    ])
}

fn offers_manifest(files: Vec<Ordered>) -> Ordered {
    let actions: Vec<Ordered> = ActionKind::ALL
        .iter()
        .map(|kind| {
            Ordered::object([
                ("kind", kind.as_str().into()),
                ("request", kind.request().as_str().into()),
                ("rule", kind.rule().into()),
                ("label", kind.label().into()),
            ])
        })
        .collect();
    let requests: Vec<Ordered> = REQUEST_KINDS
        .iter()
        .map(|kind| {
            Ordered::object([
                ("kind", kind.as_str().into()),
                ("rule", kind.rule().into()),
                ("label", kind.label().into()),
                ("setup", kind.is_setup().into()),
                ("effect", kind.is_effect().into()),
            ])
        })
        .collect();

    Ordered::object([
        ("version", CURRENT.into()),
        ("actionKinds", actions.into()),
        ("requestKinds", requests.into()),
        ("files", files.into()),
    ])
}

/// Le hasard d'une partie déclarée : ses piles, ses lancers et ses dés, lus de sa déclaration.
fn declared_chance(declaration: &Map<String, Value>, origin: &GameState) -> Result<Chance, String> {
    let draws: DrawList = setup::declared_draws(declaration, origin)?;
    let rolls = setup::declared_gig_rolls(declaration)?;

    Chance::for_game(None, Some(draws))
        .map(|chance| chance.with_gig_rolls(rolls))
        .map_err(|error| error.to_string())
}

fn interrupted(interrupted: Interrupted) -> String {
    match interrupted {
        Interrupted::Guard(guard) => guard.to_string(),
        Interrupted::Defect(what) => what,
    }
}

fn counts(counts: &BTreeMap<String, i64>) -> Ordered {
    Ordered::Object(
        counts
            .iter()
            .map(|(key, count)| (key.clone(), (*count).into()))
            .collect(),
    )
}

/// Une ligne par élément, chacune finie ; rien quand il n'y en a aucun.
fn lines(lines: &[String]) -> String {
    lines.iter().fold(String::new(), |bytes, line| bytes + line + "\n")
}

fn digest(bytes: &str) -> String {
    Sha256::digest(bytes).iter().map(|byte| format!("{byte:02x}")).collect()
}

fn read(file: &Path) -> Result<String, String> {
    fs::read_to_string(file).map_err(|error| format!("{} : {error}", file.display()))
}
