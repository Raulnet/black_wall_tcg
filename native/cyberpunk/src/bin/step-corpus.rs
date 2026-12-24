//! `step-corpus` — la preuve du pas d'un rang (cyberpunk E12/2.7), sur l'export du PHP (`cyberpunk:state:export --views`,
//! fiche 1.3) : chaque rang de chaque partie est demandé à la route `step` pour le siège 0, le siège 1 et sans siège
//! — l'état d'avant, l'état d'après, la ligne acceptée du rang —, et la réponse est comparée À L'OCTET à la clef `step`
//! que la projection PHP a écrite.
//!
//! ```text
//! step-corpus DOSSIER FIXTURES   # l'export, avec son views.json ; les fixtures, dont chacune porte sa déclaration
//! ```
//!
//! **Ce qui sort de la comparaison** : [`TEXTS`], les noms que le PHP ajoute ; et le rang 0, `origin`, que la route ne
//! reçoit pas. Et, sur les mêmes rangs :
//!
//! - **un autre état d'après n'a pas de pas** : le même rang, l'état d'après faussé d'un tirage, rend `null` ;
//! - **rien ne fuit** : aucune identité que l'état d'après cache au siège n'est une chaîne de son pas, ni `draws` ni
//!   `rank` une clef.
//!
//! La sortie compte ce que le corpus exerce : une forme absente n'est tenue que par `tests/step_vector.rs`. Code 1 au
//! premier écart, après avoir tout compté ; code 2 sur un corpus illisible ou périmé.

mod corpus;

use std::collections::BTreeMap;
use std::fs;
use std::path::Path;
use std::process::ExitCode;
use std::time::Instant;

use engine_core::{EngineRequest, GameEngine, GameRoute, Outcome};
use engine_cyberpunk::CyberpunkEngine;
use engine_cyberpunk::cards::CardBook;
use engine_cyberpunk::state;
use engine_cyberpunk::view::HiddenCards;
use serde_json::{Map, Value, json};

use corpus::{READERS, member, read, strip};

/// Les noms que `CyberpunkDesignationNames` ajoute au pas, en PHP (`http.md#textes`).
const TEXTS: &[&str] = &["chosenNames", "about.name"];

fn main() -> ExitCode {
    let arguments: Vec<String> = std::env::args().skip(1).collect();
    let [dir, fixtures] = arguments.as_slice() else {
        eprintln!("usage : step-corpus DOSSIER FIXTURES");
        return ExitCode::from(2);
    };
    match run(Path::new(dir), Path::new(fixtures)) {
        Ok(true) => ExitCode::SUCCESS,
        Ok(false) => ExitCode::from(1),
        Err(message) => {
            eprintln!("step-corpus : {message}");
            ExitCode::from(2)
        }
    }
}

/// Ce que le passage a compté.
#[derive(Default)]
struct Tally {
    steps: BTreeMap<&'static str, [usize; 2]>,
    origins: usize,
    unwritten: usize,
    gaps: usize,
    exercised: BTreeMap<String, usize>,
}

impl Tally {
    fn gap(&mut self, place: &str, message: &str) {
        self.gaps += 1;
        if self.gaps <= 20 {
            eprintln!("ÉCART {place} : {message}");
        }
    }

    fn exercise(&mut self, form: &str, seen: bool) {
        *self.exercised.entry(form.to_owned()).or_default() += usize::from(seen);
    }
}

fn run(dir: &Path, fixtures: &Path) -> Result<bool, String> {
    let started = Instant::now();
    let manifest = corpus::manifest(dir)?;
    let version = manifest["version"].as_str().ok_or("views.json : pas de version")?;
    let mut tally = Tally::default();
    for file in manifest["files"].as_array().ok_or("views.json : pas de fichiers")? {
        let states = file["states"].as_str().ok_or("views.json : un fichier sans états")?;
        let name = states.strip_suffix(".jsonl").unwrap_or(states);
        let summed = |path: String| read(dir, &path, &file["sha256"][&path]);
        // Les états et les vues d'une fixture ne sont que ses points ; chacun de ses rangs, et son pas, sont à côté.
        let (ranks, steps, declared) = match name.strip_prefix("fixtures/") {
            Some(slug) => {
                let steps = summed(format!("views/{name}.steps.jsonl"))?;
                let steps = steps
                    .lines()
                    .map(|line| READERS.map(|(_, reader, _)| written(line, reader)));
                let ranks = summed(format!("views/{name}.ranks.jsonl"))?;
                (ranks, steps.collect(), declaration(fixtures, slug)?)
            }
            None => {
                let mut views = Vec::new();
                for (_, reader, _) in READERS {
                    views.push(summed(format!("views/{name}.{reader}.jsonl"))?);
                }
                let views: Vec<Vec<&str>> = views.iter().map(|content| content.lines().collect()).collect();
                let steps =
                    (0..views[0].len()).map(|rank| [0, 1, 2].map(|reader| written(views[reader][rank], "step")));
                let steps: Vec<[String; 3]> = steps.collect();
                (read(dir, states, &file["statesSha256"])?, steps, Value::Null)
            }
        };
        let game = Game {
            name,
            version,
            declared,
            ranks: ranks.lines().collect(),
            lines: lines(&summed(format!("journals/{name}.rows.jsonl"))?)?,
        };
        if game.ranks.len() != steps.len() {
            return Err(format!("{name} n'a pas un pas par rang"));
        }
        for (rank, steps) in steps.iter().enumerate() {
            game.check(rank, steps, &mut tally)?;
        }
    }
    print(version, &tally, started.elapsed().as_secs_f64());

    Ok(tally.gaps == 0)
}

/// Un membre de cette ligne, tel que le PHP l'a écrit ; vide quand elle ne le porte pas, ce qui est un écart.
fn written(line: &str, key: &str) -> String {
    member(line, key).unwrap_or_default().to_owned()
}

fn declaration(fixtures: &Path, slug: &str) -> Result<Value, String> {
    let path = fixtures.join(format!("{slug}.json"));
    let fixture = fs::read_to_string(&path).map_err(|e| format!("{} : {e}", path.display()))?;
    let fixture: Value = serde_json::from_str(&fixture).map_err(|e| format!("{} : {e}", path.display()))?;

    Ok(fixture["declaration"].clone())
}

/// Les lignes stockées de la partie, par le rang que chacune a écrit : la clef `by` d'une réponse.
fn lines(rows: &str) -> Result<BTreeMap<u64, Value>, String> {
    let mut lines = BTreeMap::new();
    for row in rows.lines() {
        let row: Value = serde_json::from_str(row).map_err(|e| format!("une ligne stockée : {e}"))?;
        let rank = row["sequence"].as_u64().ok_or("une ligne stockée sans rang")?;
        let by = json!({
            "kind": "answer", "seat": row["seat"], "action": row["actionId"], "decidedBy": row["decidedBy"],
        });
        lines.insert(rank, by);
    }

    Ok(lines)
}

/// Une partie du corpus : l'état de chacun de ses rangs, et les lignes que ses sièges y ont écrites.
struct Game<'a> {
    name: &'a str,
    version: &'a str,
    declared: Value,
    ranks: Vec<&'a str>,
    lines: BTreeMap<u64, Value>,
}

impl Game<'_> {
    /// Un rang : son pas en PHP pour chaque lecteur, dans l'ordre de [`READERS`].
    fn check(&self, rank: usize, steps: &[String; 3], tally: &mut Tally) -> Result<(), String> {
        if rank == 0 {
            tally.origins += 1;
            if steps.iter().any(|step| step != "{\"kind\":\"origin\"}") {
                tally.gap(self.name, "le rang 0 n'est pas une origine");
            }
            return Ok(());
        }
        let payload = |rank: usize| -> Result<Value, String> {
            let line = self
                .ranks
                .get(rank)
                .ok_or(format!("{} : pas de rang {rank}", self.name))?;
            serde_json::from_str(line).map_err(|e| format!("{} : {e}", self.name))
        };
        let (before, after) = (payload(rank - 1)?, payload(rank)?);
        let by = self.lines.get(&(rank as u64)).cloned();
        let by = by.unwrap_or_else(|| json!({"kind": "imposed"}));
        for ((label, _, seat), php) in READERS.into_iter().zip(steps) {
            let place = format!("{} rang {rank} {label}", self.name);
            let expected = strip(php, "", TEXTS);
            let answered = self.ask(&before, after.clone(), seat, &by);
            let same = answered.as_ref() == Ok(&expected);
            if !same {
                tally.gap(&place, &format!("PHP {expected}\n  Rust {answered:?}"));
            }
            let counts = tally.steps.entry(label).or_default();
            counts[0] += 1;
            counts[1] += usize::from(same);
            match seat {
                Some(seat) => {
                    let answered = answered.unwrap_or_default();
                    let unprinted = answered.contains("\"printed\":null") || answered.contains("\"card\":null");
                    tally.exercise("la carte du corpus tue au siège", unprinted);
                    self.leaks(&place, &answered, &after, seat, tally)?;
                }
                None => exercises(&expected, tally),
            }
        }
        let mut other = after;
        other["randomDraws"] = json!(other["randomDraws"].as_i64().unwrap_or(0) + 1);
        match self.ask(&before, other, None, &by).as_deref() {
            Ok("null") => tally.unwritten += 1,
            served => tally.gap(self.name, &format!("rang {rank}, un autre état d'après : {served:?}")),
        }

        Ok(())
    }

    /// Le `step` que la route rend, ou ce qu'elle a répondu d'autre.
    fn ask(&self, before: &Value, after: Value, seat: Option<i64>, by: &Value) -> Result<String, String> {
        let wrapped = |payload: Value| json!({ "version": self.version, "payload": payload });
        let body = Map::from_iter([
            ("before".to_owned(), wrapped(before.clone())),
            ("after".to_owned(), wrapped(after)),
            ("declared".to_owned(), self.declared.clone()),
            ("seat".to_owned(), json!(seat)),
            ("by".to_owned(), by.clone()),
        ]);
        match CyberpunkEngine.handle(&EngineRequest {
            route: GameRoute::Step,
            body,
        }) {
            Outcome::Answered(served) => member(served.as_str(), "step")
                .map(str::to_owned)
                .ok_or_else(|| "une réponse sans `step`".to_owned()),
            other => Err(format!("{other:?}")),
        }
    }

    fn leaks(&self, place: &str, step: &str, after: &Value, seat: i64, tally: &mut Tally) -> Result<(), String> {
        let after = state::read_value(self.version, after.clone()).map_err(|e| e.to_string())?;
        let book = CardBook::shared().ok_or("l'export des cartes ne se lit pas")?;
        let hidden = HiddenCards::of(&after, seat, book).map_err(|e| e.to_string())?;
        if let Some(leak) = step.split('"').find(|text| hidden.hides(text)) {
            tally.gap(place, &format!("l'identité cachée {leak} est dans le pas"));
        }
        if step.contains("\"draws\":") || step.contains("\"rank\":") {
            tally.gap(place, "un rang de tirage est dans le pas");
        }

        Ok(())
    }
}

/// La forme de ce pas : son nom, le verbe d'une instruction, le geste d'une réponse.
fn exercises(step: &str, tally: &mut Tally) {
    let step: Value = serde_json::from_str(step).unwrap_or_default();
    let named = |value: &Value| value.as_str().unwrap_or("?").to_owned();
    let form = if step["kind"] == "answer" {
        let action = named(&step["actionId"]);
        format!("answer {}", action.split(':').next().unwrap_or_default())
    } else {
        let verb = step["revealed"]["verb"].as_str().map(|verb| format!(" {verb}"));
        format!(
            "{} {}{}",
            named(&step["kind"]),
            named(&step["step"]),
            verb.unwrap_or_default()
        )
    };
    *tally.exercised.entry(form).or_default() += 1;
    if step.get("ended").is_some() {
        *tally
            .exercised
            .entry("un pas qui finit la partie".to_owned())
            .or_default() += 1;
    }
}

fn print(version: &str, tally: &Tally, seconds: f64) {
    println!("Le pas d'un rang — contrat d'état {version}, chaque pas comparé à l'octet à celui de la projection PHP");
    println!("| Lecteur | Pas | Identiques |");
    println!("|---|---:|---:|");
    for (reader, [seen, same]) in &tally.steps {
        println!("| {reader} | {seen} | {same} |");
    }
    let total = |index: usize| tally.steps.values().map(|counts| counts[index]).sum::<usize>();
    println!("| **total** | {} | {} |", total(0), total(1));
    println!();
    println!("{} rangs 0, que la route ne reçoit pas", tally.origins);
    println!(
        "{} rangs rejoués vers un autre état d'après : pas de pas",
        tally.unwritten
    );
    println!();
    println!("| Ce que le corpus exerce | Rangs |");
    println!("|---|---:|");
    for (form, count) in &tally.exercised {
        println!("| {form} | {count} |");
    }
    println!();
    println!("{} écart(s), {seconds:.0} s", tally.gaps);
}
