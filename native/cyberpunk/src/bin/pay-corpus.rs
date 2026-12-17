//! `pay-corpus` — la preuve du paiement (cyberpunk E11/2.4) : chaque paiement des parties mesurées et des parties de
//! fixture, exporté par le PHP (`cyberpunk:state:export`, dossier `payments/`), rejoué par le Rust et réécrit À
//! L'OCTET.
//!
//! ```text
//! pay-corpus DOSSIER     # DOSSIER : celui de l'export, avec son payments.json
//! ```
//!
//! Une ligne exportée porte l'entrée d'un paiement (le siège tel que `Pay::spend()` le reçoit, le coût, la carte
//! exceptée, le libellé de son refus) et ce que le PHP en a calculé (le siège après, les cartes dépensées, les €$
//! payables, le refus de `Payment::shortfall()` pour un €$ de plus que payable, le message que `spend()` lève alors).
//! Le Rust relit l'entrée, calcule le reste par [`Payment`] et [`spend`], réécrit la ligne entière et la compare aux
//! octets du PHP. La sortie publie les paiements par appelant et par groupe, puis les comptes du PHP sur ce qui n'est
//! pas un paiement isolable ; elle se termine en erreur (code 1) au premier écart, après avoir tout compté.

use std::collections::BTreeMap;
use std::fs;
use std::path::Path;
use std::process::ExitCode;

use engine_cyberpunk::cards::CardBook;
use engine_cyberpunk::pay::{Payment, Spent, spend};
use engine_cyberpunk::state::{SeatState, to_php_json};
use serde::{Deserialize, Serialize};
use serde_json::Value;

/// L'entrée d'une ligne : les champs que le Rust relit. Le reste de la ligne est ce qu'il doit recalculer.
#[derive(Deserialize)]
struct Input {
    caller: String,
    seat: SeatState,
    cost: i64,
    except: Option<String>,
    what: String,
}

/// Une ligne telle que le PHP l'écrit, ses clefs dans l'ordre de `NativePayments::line()`.
#[derive(Serialize)]
struct Line<'a> {
    caller: &'a str,
    seat: &'a SeatState,
    cost: i64,
    except: Option<&'a str>,
    what: &'a str,
    after: SeatState,
    paid: Vec<String>,
    payable: i64,
    refusal: Refusal,
    raised: Option<String>,
}

#[derive(Serialize)]
struct Refusal {
    rule: Option<String>,
    reason: Option<String>,
}

/// Ce qu'un appelant a donné, par groupe.
#[derive(Default)]
struct Tally {
    seen: usize,
    identical: usize,
    refused: usize,
    cards: usize,
}

fn main() -> ExitCode {
    let Some(dir) = std::env::args().nth(1) else {
        eprintln!("usage : pay-corpus DOSSIER");
        return ExitCode::from(2);
    };
    match run(Path::new(&dir)) {
        Ok(true) => ExitCode::SUCCESS,
        Ok(false) => ExitCode::from(1),
        Err(message) => {
            eprintln!("pay-corpus : {message}");
            ExitCode::from(2)
        }
    }
}

fn run(dir: &Path) -> Result<bool, String> {
    let book = CardBook::tracked().map_err(|error| error.to_string())?;
    let manifest = fs::read_to_string(dir.join("payments.json")).map_err(|e| format!("payments.json : {e}"))?;
    let manifest: Value = serde_json::from_str(&manifest).map_err(|e| format!("payments.json : {e}"))?;
    let files = manifest["files"].as_array().ok_or("payments.json : pas de fichiers")?;
    let mut sound = true;
    let mut tallies: BTreeMap<(String, String), Tally> = BTreeMap::new();
    let mut seen_per_caller: BTreeMap<String, u64> = BTreeMap::new();
    for file in files {
        let path = file["path"].as_str().ok_or("payments.json : un fichier sans chemin")?;
        let group = path.split('/').next().unwrap_or(path).to_owned();
        let name = format!("{path}.jsonl");
        let content = fs::read_to_string(dir.join("payments").join(&name)).map_err(|e| format!("{name} : {e}"))?;
        let mut count = 0;
        for (number, line) in content.lines().enumerate() {
            count += 1;
            let (caller, outcome) = replay(&book, line);
            *seen_per_caller.entry(caller.clone()).or_default() += 1;
            let tally = tallies.entry((caller, group.clone())).or_default();
            tally.seen += 1;
            match outcome {
                Ok((rewritten, paid)) if rewritten == line => {
                    tally.identical += 1;
                    tally.cards += paid;
                }
                Ok(_) => {
                    sound = false;
                    eprintln!("{name}:{} réécrite autrement", number + 1);
                }
                Err(refusal) => {
                    tally.refused += 1;
                    sound = false;
                    eprintln!("{name}:{} refusée : {refusal}", number + 1);
                }
            }
        }
        if file["payments"].as_u64() != Some(count) {
            sound = false;
            eprintln!("{name} : {count} lignes, le PHP en annonce {}", file["payments"]);
        }
    }
    let php: BTreeMap<String, u64> = manifest["byCaller"]
        .as_object()
        .map(|by| by.iter().map(|(k, v)| (k.clone(), v.as_u64().unwrap_or(0))).collect())
        .unwrap_or_default();
    if php != seen_per_caller {
        sound = false;
        eprintln!("les comptes par appelant ne sont pas ceux du PHP");
    }
    print(&tallies, &manifest);
    Ok(sound)
}

/// Une ligne rejouée : l'appelant, et la ligne réécrite avec le nombre de cartes dépensées, ou le refus.
fn replay(book: &CardBook, line: &str) -> (String, Result<(String, usize), String>) {
    let input: Input = match serde_json::from_str(line) {
        Ok(input) => input,
        Err(error) => return ("(illisible)".to_owned(), Err(error.to_string())),
    };
    let caller = input.caller.clone();
    (caller, rewrite(book, &input))
}

fn rewrite(book: &CardBook, input: &Input) -> Result<(String, usize), String> {
    let payment = Payment::new(book);
    let except = input.except.as_deref();
    let (after, paid) = spend(&payment, &input.seat, input.cost, except).map_err(|spent| format!("{spent:?}"))?;
    let payable = payment.payable(&input.seat, except)?;
    if payment
        .shortfall(&input.seat, input.cost, &input.what, except)?
        .is_some()
    {
        return Err("le coût payé est refusé par shortfall()".to_owned());
    }
    let refusal = payment.shortfall(&input.seat, payable + 1, &input.what, except)?;
    let raised = match spend(&payment, &input.seat, payable + 1, except) {
        Ok(_) => None,
        Err(Spent::Short(message)) => Some(message),
        Err(Spent::Unreadable(message)) => return Err(message),
    };
    let count = paid.len();
    let line = Line {
        caller: &input.caller,
        seat: &input.seat,
        cost: input.cost,
        except,
        what: &input.what,
        after,
        paid,
        payable,
        refusal: Refusal {
            rule: refusal.as_ref().and_then(|verdict| verdict.rule().map(str::to_owned)),
            reason: refusal.as_ref().and_then(|verdict| verdict.reason().map(str::to_owned)),
        },
        raised,
    };
    Ok((to_php_json(&line), count))
}

fn print(tallies: &BTreeMap<(String, String), Tally>, manifest: &Value) {
    println!("| Appelant | Groupe | Paiements | Identiques à l'octet | Cartes dépensées | Refusés |");
    println!("|---|---|---:|---:|---:|---:|");
    let mut total = Tally::default();
    for ((caller, group), tally) in tallies {
        println!(
            "| `{caller}` | {group} | {} | {} | {} | {} |",
            tally.seen, tally.identical, tally.cards, tally.refused
        );
        total.seen += tally.seen;
        total.identical += tally.identical;
        total.cards += tally.cards;
        total.refused += tally.refused;
    }
    println!(
        "| **total** | | {} | {} | {} | {} |",
        total.seen, total.identical, total.cards, total.refused
    );
    println!();
    println!(
        "Refus de l'instruction `pay` vus par le PHP (rien payé, 11.1.2) : {}",
        manifest["refusedByEffect"]
    );
    let unexplained = manifest["unexplained"].as_object();
    match unexplained.filter(|by| !by.is_empty()) {
        None => println!("Cartes dépensées qu'aucun paiement capturé n'explique : aucune"),
        Some(by) => {
            println!("Cartes dépensées qu'aucun paiement capturé n'explique (PHP), par réponse ou pas :");
            for (what, count) in by {
                // `spend_legends` est le pas de la mise en place où le premier joueur dépense ses deux Legends de
                // gauche (7.7.4, ADR 0674) : une dépense imposée, pas un paiement.
                let note = if what == "step:spend_legends" {
                    " (7.7.4, la mise en place : pas un paiement)"
                } else {
                    ""
                };
                println!("- `{what}` : {count}{note}");
            }
        }
    }
}
