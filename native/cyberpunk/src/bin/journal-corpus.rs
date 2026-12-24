//! `journal-corpus` — la preuve du journal d'une partie (cyberpunk E12/2.8), sur l'export du PHP
//! (`cyberpunk:state:export --views`, fiche 1.3) : chaque ligne stockée de chaque partie est demandée à la route `journal`
//! pour le siège 0, le siège 1 et sans siège, et ce qu'elle rend est comparé À L'OCTET à ce que `CyberpunkJournal` a servi.
//!
//! ```text
//! journal-corpus DOSSIER FIXTURES   # l'export, avec son views.json ; les fixtures, dont chacune porte sa déclaration
//! ```
//!
//! **Chaque ligne est demandée deux fois** : le journal entier en une requête, avec tous les états de la partie ; puis la
//! ligne seule, avec les deux états qui l'entourent. Les deux réponses sont les mêmes octets : c'est ce qui permet de ne
//! jamais envoyer que la fenêtre. Les lignes des pas imposés viennent avec le journal entier.
//!
//! **Ce qui sort de la comparaison** : `text`, `name` et les clefs que l'appelant recopie, que la route ne rend pas ;
//! `pieces` et `hand`, que le PHP n'écrit pas. Ces deux-là sont tenus autrement : [`journal::misworded`] recompose la phrase du PHP de
//! ce que la route rend, à l'octet.
//!
//! **Rien ne fuit** : aucune chaîne d'une ligne servie n'est l'identité d'une carte que le siège ne voit ni avant ni après
//! elle, ni, dans l'offre, d'une carte qu'il ne voyait pas avant.
//!
//! Code 1 au premier écart, après avoir tout compté ; code 2 sur un corpus illisible ou périmé.

mod corpus;
#[path = "corpus/journal.rs"]
mod journal;

use std::collections::BTreeMap;
use std::fs;
use std::path::Path;
use std::process::ExitCode;
use std::time::{Duration, Instant};

use engine_core::{EngineRequest, GameEngine, GameRoute, Outcome};
use engine_cyberpunk::CyberpunkEngine;
use engine_cyberpunk::cards::CardBook;
use engine_cyberpunk::state::{self, GameState};
use engine_cyberpunk::view::HiddenCards;
use serde_json::{Map, Value, json};

use corpus::{READERS, member, read, strip};

fn main() -> ExitCode {
    let arguments: Vec<String> = std::env::args().skip(1).collect();
    let [dir, fixtures] = arguments.as_slice() else {
        eprintln!("usage : journal-corpus DOSSIER FIXTURES");
        return ExitCode::from(2);
    };
    match run(Path::new(dir), Path::new(fixtures)) {
        Ok(true) => ExitCode::SUCCESS,
        Ok(false) => ExitCode::from(1),
        Err(message) => {
            eprintln!("journal-corpus : {message}");
            ExitCode::from(2)
        }
    }
}

/// Ce que le passage a compté.
#[derive(Default)]
struct Tally {
    /// Par lecteur : les lignes comparées, identiques, puis celles dont la fenêtre rend les mêmes octets.
    lines: BTreeMap<&'static str, [usize; 3]>,
    steps: [usize; 2],
    sentences: [usize; 2],
    leaks: usize,
    gaps: usize,
    exercised: BTreeMap<String, usize>,
    /// La partie au plus grand nombre de rangs : son nom, ses rangs, et ce que son journal entier a pris à la route.
    longest: (String, usize, Duration),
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
        // Les états d'une fixture ne sont que ses points ; chacun de ses rangs est à côté.
        let (ranks, declared) = match name.strip_prefix("fixtures/") {
            Some(slug) => (
                summed(format!("views/{name}.ranks.jsonl"))?,
                declaration(fixtures, slug)?,
            ),
            None => (read(dir, states, &file["statesSha256"])?, Value::Null),
        };
        let seat = |seat: usize| file["seats"][seat]["name"].as_str().unwrap_or_default().to_owned();
        let mut served = Vec::new();
        for (_, reader, _) in READERS {
            served.push(summed(format!("journals/{name}.{reader}.jsonl"))?);
        }
        let game = Game {
            name,
            version,
            declared,
            seats: [seat(0), seat(1)],
            ranks: values(&ranks)?,
            rows: values(&summed(format!("journals/{name}.rows.jsonl"))?)?,
        };
        let steps = summed(format!("journals/{name}.steps.jsonl"))?;
        game.check(&served, steps.lines().collect(), &mut tally)?;
    }
    print(version, &tally, started.elapsed().as_secs_f64());

    Ok(tally.gaps == 0)
}

fn values(lines: &str) -> Result<Vec<Value>, String> {
    let lines = lines.lines().filter(|line| !line.is_empty());

    lines
        .map(|line| serde_json::from_str(line).map_err(|e| format!("une ligne du corpus : {e}")))
        .collect()
}

fn declaration(fixtures: &Path, slug: &str) -> Result<Value, String> {
    let path = fixtures.join(format!("{slug}.json"));
    let fixture = fs::read_to_string(&path).map_err(|e| format!("{} : {e}", path.display()))?;
    let fixture: Value = serde_json::from_str(&fixture).map_err(|e| format!("{} : {e}", path.display()))?;

    Ok(fixture["declaration"].clone())
}

/// Une partie du corpus : l'état de chacun de ses rangs, et les lignes que ses sièges y ont écrites.
struct Game<'a> {
    name: &'a str,
    version: &'a str,
    declared: Value,
    seats: [String; 2],
    ranks: Vec<Value>,
    rows: Vec<Value>,
}

impl Game<'_> {
    fn check(&self, served: &[String], steps: Vec<&str>, tally: &mut Tally) -> Result<(), String> {
        let book = CardBook::shared().ok_or("l'export des cartes ne se lit pas")?;
        let answered: Vec<usize> = self.rows.iter().filter_map(sequence).collect();
        let imposed: Vec<usize> = (1..self.ranks.len()).filter(|rank| !answered.contains(rank)).collect();
        let ranks: Vec<usize> = (0..self.ranks.len()).collect();
        let states: Vec<GameState> = self
            .ranks
            .iter()
            .map(|payload| state::read_value(self.version, payload.clone()).map_err(|e| e.to_string()))
            .collect::<Result<_, String>>()?;
        for ((label, _, seat), php) in READERS.into_iter().zip(served) {
            let place = format!("{} {label}", self.name);
            let asked = Instant::now();
            let (lines, told) = self.ask(&ranks, &self.rows, &imposed, seat)?;
            let took = asked.elapsed();
            if ranks.len() > tally.longest.1 {
                tally.longest = (self.name.to_owned(), ranks.len(), took);
            }
            tally.steps[0] += steps.len();
            let same = steps
                .iter()
                .map(|step| strip(step, "", &["name"]))
                .eq(told.iter().cloned());
            if same {
                tally.steps[1] += steps.len();
            } else {
                tally.gap(&place, &format!("les pas\n  PHP {steps:?}\n  Rust {told:?}"));
            }
            let php: Vec<&str> = php.lines().filter(|line| !line.is_empty()).collect();
            if php.len() != self.rows.len() || lines.len() != self.rows.len() {
                tally.gap(&place, &format!("{} lignes, PHP {}", lines.len(), php.len()));
                continue;
            }
            for (at, row) in self.rows.iter().enumerate() {
                let rank = sequence(row).ok_or("une ligne stockée sans rang")?;
                let place = format!("{place} rang {rank}");
                let counts = tally.lines.entry(label).or_default();
                counts[0] += 1;
                if journal::same(&lines[at], php[at]) {
                    counts[1] += 1;
                } else {
                    tally.gap(&place, &format!("PHP {}\n  Rust {}", php[at], lines[at]));
                }
                tally.sentences[0] += 1;
                match journal::misworded(row, &lines[at], php[at], &self.seats) {
                    None => tally.sentences[1] += 1,
                    Some(gap) => tally.gap(&place, &gap),
                }
                let (alone, _) = self.ask(&[rank - 1, rank], std::slice::from_ref(row), &[], seat)?;
                if alone.as_slice() == std::slice::from_ref(&lines[at]) {
                    tally.lines.entry(label).or_default()[2] += 1;
                } else {
                    tally.gap(&place, &format!("la ligne seule : {alone:?}"));
                }
                match seat {
                    Some(seat) => {
                        let [began, left] = [rank - 1, rank]
                            .map(|rank| HiddenCards::of(&states[rank], seat, book).map_err(|e| e.to_string()));
                        if let Some(leak) = journal::leak(&lines[at], &began?, &left?) {
                            tally.leaks += 1;
                            tally.gap(&place, &format!("l'identité cachée {leak} est dans la ligne"));
                        }
                        exercises(&lines[at], tally);
                    }
                    None => {
                        let action = row["actionId"].as_str().unwrap_or("?");
                        tally.exercise(action.split(':').next().unwrap_or("?"), true);
                    }
                }
            }
        }

        Ok(())
    }

    /// Les lignes et les pas que la route rend de ces rangs, chacun tel qu'elle l'a écrit.
    fn ask(
        &self,
        ranks: &[usize],
        rows: &[Value],
        steps: &[usize],
        seat: Option<i64>,
    ) -> Result<(Vec<String>, Vec<String>), String> {
        let state = |rank: &usize| {
            json!({
                "sequence": rank, "state": { "version": self.version, "payload": self.ranks[*rank] }
            })
        };
        let body = Map::from_iter([
            ("states".to_owned(), ranks.iter().map(state).collect()),
            ("rows".to_owned(), rows.iter().map(journal::sent).collect()),
            ("steps".to_owned(), json!(steps)),
            ("declared".to_owned(), self.declared.clone()),
            ("seat".to_owned(), json!(seat)),
        ]);
        let route = GameRoute::Journal;
        match CyberpunkEngine.handle(&EngineRequest { route, body }) {
            Outcome::Answered(served) => {
                let list = |key| corpus::items(member(served.as_str(), key).unwrap_or_default());
                Ok((list("rows"), list("steps")))
            }
            other => Err(format!("{} : {other:?}", self.name)),
        }
    }
}

fn sequence(row: &Value) -> Option<usize> {
    usize::try_from(row["sequence"].as_u64()?).ok()
}

/// Ce que le masque a eu à faire sur cette ligne d'un siège.
fn exercises(line: &str, tally: &mut Tally) {
    let line: Value = serde_json::from_str(line).unwrap_or_default();
    let none = Vec::new();
    let pieces = line["pieces"].as_array().unwrap_or(&none);
    tally.exercise("— siège : l'offre tue", line["alternatives"].is_null());
    tally.exercise(
        "— siège : une pièce cachée",
        pieces.iter().any(|piece| piece["hidden"] == true),
    );
    let effect = &line["detail"]["effect"];
    tally.exercise(
        "— siège : la source d'un effet cachée",
        effect.is_object() && effect["card"].is_null(),
    );
    tally.exercise("— siège : une ligne non masquée", line["masked"] == false);
}

fn print(version: &str, tally: &Tally, seconds: f64) {
    println!("Le journal d'une partie — contrat d'état {version}, chaque ligne comparée à l'octet à celle du PHP");
    println!("| Lecteur | Lignes | Identiques | Les mêmes octets, la ligne demandée seule |");
    println!("|---|---:|---:|---:|");
    for (reader, [seen, same, alone]) in &tally.lines {
        println!("| {reader} | {seen} | {same} | {alone} |");
    }
    let total = |index: usize| tally.lines.values().map(|counts| counts[index]).sum::<usize>();
    println!("| **total** | {} | {} | {} |", total(0), total(1), total(2));
    println!();
    println!("| | Comparés | Identiques |");
    println!("|---|---:|---:|");
    println!(
        "| lignes de pas imposés, par lecteur | {} | {} |",
        tally.steps[0], tally.steps[1]
    );
    println!(
        "| phrases recomposées | {} | {} |",
        tally.sentences[0], tally.sentences[1]
    );
    println!();
    println!("| Ce que le corpus exerce | Lignes |");
    println!("|---|---:|");
    for (form, count) in &tally.exercised {
        println!("| {form} | {count} |");
    }
    println!();
    let (name, ranks, took) = &tally.longest;
    println!(
        "la plus longue, {name} : {ranks} rangs, son journal entier en {} ms",
        took.as_millis()
    );
    println!("{} ligne(s) d'un siège où une identité cachée apparaît", tally.leaks);
    println!("{} écart(s), {seconds:.0} s", tally.gaps);
}
