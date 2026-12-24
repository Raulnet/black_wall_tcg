//! `state-corpus` — la preuve du contrat d'état (cyberpunk E11/1.2) : chaque état exporté par le PHP
//! (`cyberpunk:state:export`) ou par `state-export` est relu par [`state::read`] puis réécrit par [`state::write`], et le résultat comparé à
//! l'octet à la ligne exportée.
//!
//! ```text
//! state-corpus DOSSIER     # DOSSIER : celui de l'export, avec son manifest.json
//! ```
//!
//! Le dossier porte un `manifest.json` (la version du contrat et, pour chaque fichier, le nombre d'états que le PHP y
//! a écrits) et un fichier `.jsonl` par partie : un état par ligne, les octets de `json_encode($state->toArray())`.
//! La sortie compte, par groupe (`games`, `fixtures`), les états relus, ceux identiques à l'octet, ceux refusés et
//! ceux réécrits autrement ; elle se termine en erreur (code 1) au premier écart, après avoir tout compté.

use std::fs;
use std::path::Path;
use std::process::ExitCode;

use engine_cyberpunk::state;
use serde_json::Value;

/// Ce qu'un groupe de fichiers a donné.
#[derive(Default)]
struct Tally {
    files: usize,
    read: usize,
    identical: usize,
    refused: usize,
    different: usize,
}

fn main() -> ExitCode {
    let Some(dir) = std::env::args().nth(1) else {
        eprintln!("usage : state-corpus DOSSIER");
        return ExitCode::from(2);
    };
    match run(Path::new(&dir)) {
        Ok(true) => ExitCode::SUCCESS,
        Ok(false) => ExitCode::from(1),
        Err(message) => {
            eprintln!("state-corpus : {message}");
            ExitCode::from(2)
        }
    }
}

/// Vrai quand chaque état du corpus est relu et réécrit à l'octet, et que chaque fichier a le compte du manifeste.
fn run(dir: &Path) -> Result<bool, String> {
    let manifest = fs::read_to_string(dir.join("manifest.json")).map_err(|e| format!("manifest.json : {e}"))?;
    let manifest: Value = serde_json::from_str(&manifest).map_err(|e| format!("manifest.json : {e}"))?;
    let version = manifest["version"].as_str().ok_or("manifest.json : pas de version")?;
    let files = manifest["files"].as_array().ok_or("manifest.json : pas de fichiers")?;
    let mut tallies: Vec<(String, Tally)> = Vec::new();
    let mut sound = true;
    for file in files {
        let path = file["path"].as_str().ok_or("manifest.json : un fichier sans chemin")?;
        let expected = file["states"]
            .as_u64()
            .ok_or("manifest.json : un fichier sans compte")? as usize;
        let group = path.split('/').next().unwrap_or(path).to_owned();
        if !tallies.iter().any(|(name, _)| *name == group) {
            tallies.push((group.clone(), Tally::default()));
        }
        let tally = &mut tallies
            .iter_mut()
            .find(|(name, _)| *name == group)
            .expect("ajouté juste avant")
            .1;
        let content = fs::read_to_string(dir.join(path)).map_err(|e| format!("{path} : {e}"))?;
        let lines: Vec<&str> = content.lines().collect();
        if lines.len() != expected {
            eprintln!("{path} : {} états lus, le manifeste en annonce {expected}", lines.len());
            sound = false;
        }
        tally.files += 1;
        for (index, line) in lines.iter().enumerate() {
            tally.read += 1;
            match state::read(version, line) {
                Err(refusal) => {
                    tally.refused += 1;
                    sound = false;
                    eprintln!("{path}:{} refusé : {refusal}", index + 1);
                }
                Ok(read) if state::write(&read) == *line => tally.identical += 1,
                Ok(read) => {
                    tally.different += 1;
                    sound = false;
                    eprintln!(
                        "{path}:{} réécrit autrement : {}",
                        index + 1,
                        first_difference(line, &state::write(&read))
                    );
                }
            }
        }
    }
    print(version, &tallies);
    Ok(sound)
}

/// Où deux écritures divergent, pour qu'un écart se lise sans ouvrir 11 Ko de JSON.
fn first_difference(expected: &str, written: &str) -> String {
    let at = expected
        .bytes()
        .zip(written.bytes())
        .take_while(|(a, b)| a == b)
        .count();
    let around = |text: &str| {
        text.get(at.saturating_sub(40)..(at + 40).min(text.len()))
            .unwrap_or("")
            .to_owned()
    };
    format!(
        "octet {at} : attendu « {} », écrit « {} »",
        around(expected),
        around(written)
    )
}

fn print(version: &str, tallies: &[(String, Tally)]) {
    println!("Contrat d'état {version} — relu puis réécrit par le Rust, comparé à l'octet à l'export du PHP");
    println!("| Groupe | Fichiers | États relus | Identiques à l'octet | Refusés | Réécrits autrement |");
    println!("|---|---:|---:|---:|---:|---:|");
    let mut total = Tally::default();
    for (name, tally) in tallies {
        println!(
            "| {name} | {} | {} | {} | {} | {} |",
            tally.files, tally.read, tally.identical, tally.refused, tally.different
        );
        total.files += tally.files;
        total.read += tally.read;
        total.identical += tally.identical;
        total.refused += tally.refused;
        total.different += tally.different;
    }
    println!(
        "| **total** | {} | {} | {} | {} | {} |",
        total.files, total.read, total.identical, total.refused, total.different
    );
}
