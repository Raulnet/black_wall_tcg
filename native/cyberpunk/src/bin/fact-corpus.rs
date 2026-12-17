//! `fact-corpus` — la preuve de la forme d'un fait (cyberpunk E11/2.1) : chaque journal de faits exporté par le PHP
//! (`cyberpunk:state:export`, dossier `facts/`) est relu par [`FactLog::read`] puis réécrit par [`FactLog::write`], et
//! le résultat comparé à l'octet au fichier exporté ; chaque fait y est donc relu et réécrit.
//!
//! ```text
//! fact-corpus DOSSIER     # DOSSIER : celui de l'export, avec son facts.json
//! ```
//!
//! `facts.json` porte les deux listes fermées du PHP (`ActionKind::cases()` avec l'unique demande de chacune,
//! `RequestKind::cases()`) et, par fichier, son nombre de faits et leur compte par option. La sortie publie, par
//! groupe (`games`, `fixtures`), les journaux et les faits relus et identiques à l'octet, puis chaque genre de fait
//! avec ses occurrences, et nomme ceux qu'aucun journal n'exerce ; elle se termine en erreur (code 1) au premier
//! écart — un journal refusé ou réécrit autrement, un compte qui diffère du PHP, une liste fermée qui n'est pas la
//! sienne —, après avoir tout compté.

use std::collections::BTreeMap;
use std::fs;
use std::path::Path;
use std::process::ExitCode;

use engine_cyberpunk::fact::{ActionKind, FactLog, REQUEST_KINDS, request_str};
use serde_json::Value;

/// Ce qu'un groupe de fichiers a donné.
#[derive(Default)]
struct Tally {
    logs: usize,
    identical: usize,
    facts: usize,
    refused: usize,
    different: usize,
}

/// Les occurrences d'un genre, par groupe.
type Counts = BTreeMap<ActionKind, BTreeMap<String, usize>>;

fn main() -> ExitCode {
    let Some(dir) = std::env::args().nth(1) else {
        eprintln!("usage : fact-corpus DOSSIER");
        return ExitCode::from(2);
    };
    match run(Path::new(&dir)) {
        Ok(true) => ExitCode::SUCCESS,
        Ok(false) => ExitCode::from(1),
        Err(message) => {
            eprintln!("fact-corpus : {message}");
            ExitCode::from(2)
        }
    }
}

fn run(dir: &Path) -> Result<bool, String> {
    let manifest = fs::read_to_string(dir.join("facts.json")).map_err(|e| format!("facts.json : {e}"))?;
    let manifest: Value = serde_json::from_str(&manifest).map_err(|e| format!("facts.json : {e}"))?;
    let mut sound = vocabularies(&manifest);
    let files = manifest["files"].as_array().ok_or("facts.json : pas de fichiers")?;
    let mut tallies: BTreeMap<String, Tally> = BTreeMap::new();
    let mut counts = Counts::new();
    for file in files {
        let path = file["path"].as_str().ok_or("facts.json : un fichier sans chemin")?;
        let group = path.split('/').next().unwrap_or(path).to_owned();
        let tally = tallies.entry(group.clone()).or_default();
        let content = fs::read_to_string(dir.join("facts").join(path)).map_err(|e| format!("{path} : {e}"))?;
        let line = content.strip_suffix('\n').unwrap_or(&content);
        tally.logs += 1;
        let log = match FactLog::read(line) {
            Ok(log) => log,
            Err(refusal) => {
                tally.refused += 1;
                sound = false;
                eprintln!("{path} refusé : {refusal}");
                continue;
            }
        };
        tally.facts += log.count();
        if log.write() == line {
            tally.identical += 1;
        } else {
            tally.different += 1;
            sound = false;
            eprintln!("{path} réécrit autrement");
        }
        let mut mine: BTreeMap<&str, u64> = BTreeMap::new();
        for fact in log.facts() {
            *mine.entry(fact.option().as_str()).or_default() += 1;
            *counts
                .entry(fact.option())
                .or_default()
                .entry(group.clone())
                .or_default() += 1;
        }
        let php: BTreeMap<&str, u64> = file["byOption"]
            .as_object()
            .map(|by| by.iter().map(|(k, v)| (k.as_str(), v.as_u64().unwrap_or(0))).collect())
            .unwrap_or_default();
        if mine != php || file["facts"].as_u64() != Some(log.count() as u64) {
            sound = false;
            eprintln!("{path} : les comptes par option ne sont pas ceux du PHP");
        }
    }
    print(&tallies, &counts);
    Ok(sound)
}

/// Les deux listes fermées du PHP, égales à celles du Rust, dans le même ordre et avec la même demande par action.
fn vocabularies(manifest: &Value) -> bool {
    let php_actions: Vec<(String, String)> = manifest["actionKinds"]
        .as_object()
        .map(|kinds| {
            kinds
                .iter()
                .map(|(option, request)| (option.clone(), request.as_str().unwrap_or("").to_owned()))
                .collect()
        })
        .unwrap_or_default();
    let rust_actions: Vec<(String, String)> = ActionKind::ALL
        .iter()
        .map(|kind| (kind.as_str().to_owned(), request_str(kind.request()).to_owned()))
        .collect();
    let php_requests: Vec<&str> = manifest["requestKinds"]
        .as_array()
        .map(|kinds| kinds.iter().filter_map(Value::as_str).collect())
        .unwrap_or_default();
    let rust_requests: Vec<&str> = REQUEST_KINDS.iter().map(|kind| request_str(*kind)).collect();
    // `serde_json::Value` range les clefs d'un objet triées : la liste des actions se compare donc triée, l'ordre des
    // `case` étant tenu par le test `les_genres_sont_ceux_du_php_dans_leur_ordre`.
    let mut sorted = rust_actions.clone();
    sorted.sort();
    let mut php_sorted = php_actions;
    php_sorted.sort();
    let same = sorted == php_sorted && rust_requests == php_requests;
    println!(
        "Genres de fait : {} genres d'action (PHP {}), {} genres de demande (PHP {}) — {}",
        rust_actions.len(),
        php_sorted.len(),
        rust_requests.len(),
        php_requests.len(),
        if same { "égaux" } else { "DIFFÉRENTS" }
    );
    if !same {
        eprintln!("les listes fermées du Rust ne sont pas celles du PHP");
    }
    same
}

fn print(tallies: &BTreeMap<String, Tally>, counts: &Counts) {
    println!("| Groupe | Journaux | Identiques à l'octet | Faits relus et réécrits | Refusés | Réécrits autrement |");
    println!("|---|---:|---:|---:|---:|---:|");
    let mut total = Tally::default();
    for (name, tally) in tallies {
        println!(
            "| {name} | {} | {} | {} | {} | {} |",
            tally.logs, tally.identical, tally.facts, tally.refused, tally.different
        );
        total.logs += tally.logs;
        total.identical += tally.identical;
        total.facts += tally.facts;
        total.refused += tally.refused;
        total.different += tally.different;
    }
    println!(
        "| **total** | {} | {} | {} | {} | {} |",
        total.logs, total.identical, total.facts, total.refused, total.different
    );
    println!();
    println!("| Genre | Demande | games | fixtures |");
    println!("|---|---|---:|---:|");
    let mut never = Vec::new();
    for kind in ActionKind::ALL {
        let by = counts.get(kind);
        let of = |group: &str| by.and_then(|by| by.get(group)).copied().unwrap_or(0);
        if by.is_none() {
            never.push(kind.as_str());
        }
        println!(
            "| `{}` | `{}` | {} | {} |",
            kind.as_str(),
            request_str(kind.request()),
            of("games"),
            of("fixtures")
        );
    }
    println!();
    println!(
        "Genres exercés : {} sur {} ; jamais exercés : {}",
        ActionKind::ALL.len() - never.len(),
        ActionKind::ALL.len(),
        if never.is_empty() {
            "aucun".to_owned()
        } else {
            never.join(", ")
        }
    );
}
