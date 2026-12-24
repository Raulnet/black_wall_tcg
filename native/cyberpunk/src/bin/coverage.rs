//! `coverage` — écrit le verdict de chaque ligne imprimée, `native/cyberpunk/data/coverage.json` (cyberpunk E12/3.6).
//!
//! ```text
//! coverage            # calcule et écrit le fichier : make cyberpunk-rust-coverage
//! coverage --check    # calcule, n'écrit rien, nomme les cartes qui diffèrent : make cyberpunk-rust-coverage-check
//! ```
//!
//! Le verdict se calcule des cartes suivies (`data/cards.json`) et de ce que les gestionnaires déclarent
//! ([`engine_cyberpunk::coverage`]). Code 1 quand le fichier suivi n'est plus ce que le code calcule, 2 sur une erreur.
//!
//! Le moteur compile ce fichier dans l'exécutable : il doit exister pour que ce binaire se compile. Son contenu, lui,
//! n'entre pas dans le calcul.

use std::fs;
use std::path::Path;
use std::process::ExitCode;

use engine_cyberpunk::cards::CardBook;
use engine_cyberpunk::coverage::{self, Coverage};

fn main() -> ExitCode {
    let check = match std::env::args().nth(1).as_deref() {
        None => false,
        Some("--check") => true,
        Some(_) => {
            eprintln!("usage : coverage [--check]");
            return ExitCode::from(2);
        }
    };
    match run(check) {
        Ok(true) => ExitCode::SUCCESS,
        Ok(false) => ExitCode::from(1),
        Err(message) => {
            eprintln!("coverage : {message}");
            ExitCode::from(2)
        }
    }
}

/// `false` : le fichier suivi diffère de ce qui vient d'être calculé.
fn run(check: bool) -> Result<bool, String> {
    let book = CardBook::tracked().map_err(|error| error.to_string())?;
    let computed = coverage::document(&Coverage::standard(), &book).map_err(|error| error.to_string())?;
    let file = Path::new(env!("CARGO_MANIFEST_DIR")).join("data/coverage.json");
    if !check {
        fs::write(&file, &computed).map_err(|error| format!("{} : {error}", coverage::PATH))?;
        println!("Écrit : {} ({} cartes)", coverage::PATH, book.cards().len());
        return Ok(true);
    }
    let tracked = fs::read_to_string(&file).map_err(|error| format!("{} : {error}", coverage::PATH))?;
    if tracked == computed {
        println!(
            "OK — {} est ce que les gestionnaires déclarent, {} cartes.",
            coverage::PATH,
            book.cards().len()
        );
        return Ok(true);
    }
    println!("{} n'est plus ce que les gestionnaires déclarent :", coverage::PATH);
    let mut lines = tracked.lines();
    for new in computed.lines() {
        let old = lines.next().unwrap_or("");
        if old != new {
            println!("- {}\n+ {}", old.trim(), new.trim());
        }
    }
    println!("À réécrire par `make cyberpunk-rust-coverage`, puis à relire ligne à ligne.");

    Ok(false)
}
