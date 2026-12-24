//! `engine-coverage` — écrit le registre du moteur, carte par carte et par Set,
//! `resources/engine-coverage/cyberpunk_tcg.json` (cyberpunk E12/3.5).
//!
//! ```text
//! engine-coverage FICHIER              # calcule et écrit : make cyberpunk-engine-coverage
//! engine-coverage FICHIER --check      # n'écrit rien, nomme ce qui diffère : make cyberpunk-engine-coverage-check
//! engine-coverage FICHIER --set=CODE   # n'affiche que ce Set ; ce qui est écrit reste entier
//! ```
//!
//! Le registre vit hors de `native/`, le seul dossier que voit le conteneur `cargo` : la cible `make` monte le sien et
//! en donne le chemin. Code 1 quand le fichier suivi n'est plus ce que le code calcule, 2 sur une erreur.

use std::fs;
use std::process::ExitCode;

use engine_cyberpunk::cards::CardBook;
use engine_cyberpunk::coverage::Coverage;
use engine_cyberpunk::coverage::register::{PATH, Register, differences};

fn main() -> ExitCode {
    let (mut file, mut set, mut check) = (None, None, false);
    for argument in std::env::args().skip(1) {
        if argument == "--check" {
            check = true;
        } else if let Some(code) = argument.strip_prefix("--set=") {
            set = Some(code.to_owned());
        } else if file.is_none() && !argument.starts_with("--") {
            file = Some(argument);
        } else {
            eprintln!("engine-coverage : « {argument} » n'est pas une option.");
            return ExitCode::from(2);
        }
    }
    let Some(file) = file else {
        eprintln!("usage : engine-coverage FICHIER [--check] [--set=CODE]");
        return ExitCode::from(2);
    };
    match run(&file, set.as_deref(), check) {
        Ok(true) => ExitCode::SUCCESS,
        Ok(false) => ExitCode::from(1),
        Err(message) => {
            eprintln!("engine-coverage : {message}");
            ExitCode::from(2)
        }
    }
}

/// `false` : le registre suivi diffère de ce qui vient d'être calculé.
fn run(file: &str, set: Option<&str>, check: bool) -> Result<bool, String> {
    let book = CardBook::tracked().map_err(|error| error.to_string())?;
    let register = Register::of(&Coverage::standard(), &book);
    let table = register.table(set).ok_or_else(|| {
        let known: Vec<&str> = register.sets.keys().map(String::as_str).collect();
        format!("aucun Set « {} » : {}", set.unwrap_or_default(), known.join(", "))
    })?;
    println!("{table}");
    let computed = register.document().map_err(|error| error.to_string())?;
    if !check {
        fs::write(file, &computed).map_err(|error| format!("{PATH} : {error}"))?;
        println!("Écrit : {PATH}");
        return Ok(true);
    }
    let tracked = fs::read_to_string(file).map_err(|error| format!("{PATH} : {error}"))?;
    if tracked == computed {
        println!("OK — {PATH} est ce que les gestionnaires déclarent.");
        return Ok(true);
    }
    println!("{PATH} n'est plus ce que les gestionnaires déclarent :");
    for difference in differences(&tracked, &computed).map_err(|error| format!("{PATH} : {error}"))? {
        println!("- {difference}");
    }
    println!("À réécrire par `make cyberpunk-engine-coverage`, à commiter avec le changement qui l'a déplacé.");

    Ok(false)
}
