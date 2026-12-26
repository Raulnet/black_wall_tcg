//! `search-corpus` — la preuve de ce que la recherche lit (cyberpunk E15/1.1), sur les états exportés par `state-export` :
//! pour chaque état et chaque siège, l'entrée de la recherche est la même, à l'octet, quand ce qui est caché au siège est
//! battu autrement ; et les cartes qu'elle dit non vues sont celles que l'état cache ([`twin`]).
//!
//! ```text
//! search-corpus DOSSIER PLUGINS     # make cyberpunk-rust-search-check
//! ```
//!
//! DOSSIER est celui de l'export ; PLUGINS, `src/Plugin`, porte les listes suivies. Les deux listes d'une partie se
//! retrouvent par ses cartes : le seul couple dont l'origine les a toutes. Code 1 au premier écart d'une partie, après les
//! avoir toutes lues ; 2 sur une erreur.

use std::collections::BTreeMap;
use std::fs;
use std::path::Path;
use std::process::ExitCode;

use engine_cyberpunk::cards::CardBook;
use engine_cyberpunk::chance::Chance;
use engine_cyberpunk::deck::{self, GameDeck};
use engine_cyberpunk::invariants;
use engine_cyberpunk::referee::Referee;
use engine_cyberpunk::reference;
use engine_cyberpunk::setup;
use engine_cyberpunk::state::{self, GameState};
use serde_json::Value;

#[path = "corpus/twin.rs"]
mod twin;

use twin::{Proof, Tally};

fn main() -> ExitCode {
    let arguments: Vec<String> = std::env::args().skip(1).collect();
    let [dir, plugins] = arguments.as_slice() else {
        eprintln!("usage : search-corpus DOSSIER PLUGINS");
        return ExitCode::from(2);
    };
    match run(Path::new(dir), Path::new(plugins)) {
        Ok(true) => ExitCode::SUCCESS,
        Ok(false) => ExitCode::from(1),
        Err(message) => {
            eprintln!("search-corpus : {message}");
            ExitCode::from(2)
        }
    }
}

fn run(dir: &Path, plugins: &Path) -> Result<bool, String> {
    let manifest = fs::read_to_string(dir.join("manifest.json")).map_err(|e| format!("manifest.json : {e}"))?;
    let manifest: Value = serde_json::from_str(&manifest).map_err(|e| format!("manifest.json : {e}"))?;
    let version = manifest["version"].as_str().ok_or("manifest.json : pas de version")?;
    let files = manifest["files"].as_array().ok_or("manifest.json : pas de fichiers")?;
    let book = CardBook::tracked().map_err(|error| error.to_string())?;
    let lists = reference::lists(&plugins.join(reference::DECKS))?;
    let decks: Vec<GameDeck<'_>> = lists
        .iter()
        .map(|(name, text)| deck::read(text, &book).map_err(|refused| format!("{name} : {refused}")))
        .collect::<Result<_, _>>()?;
    let referee = Referee::new(Chance::for_game(Some(0), None).map_err(|error| error.to_string())?);
    let mut groups: BTreeMap<String, (usize, Tally)> = BTreeMap::new();
    let mut sound = true;
    for file in files {
        let path = file["path"].as_str().ok_or("manifest.json : un fichier sans chemin")?;
        let content = fs::read_to_string(dir.join(path)).map_err(|e| format!("{path} : {e}"))?;
        let states: Vec<GameState> = content
            .lines()
            .map(|line| state::read(version, line).map_err(|refusal| format!("{path} : {refusal}")))
            .collect::<Result<_, _>>()?;
        let first = states.first().ok_or_else(|| format!("{path} : aucun état"))?;
        let proof = Proof {
            book: &book,
            referee: &referee,
            decks: pair(&decks, first).ok_or_else(|| format!("{path} : aucun couple de listes suivies"))?,
        };
        let (games, tally) = groups
            .entry(path.split('/').next().unwrap_or(path).to_owned())
            .or_default();
        *games += 1;
        for (number, state) in (1..).zip(&states) {
            match proof.of(state) {
                Ok(one) => tally.add(one),
                Err(why) => {
                    eprintln!("{path}:{number} {why}");
                    sound = false;
                    break;
                }
            }
        }
    }
    print(&groups);

    Ok(sound)
}

/// Les deux listes dont l'origine a exactement les cartes de cet état.
fn pair<'a>(decks: &'a [GameDeck<'a>], state: &GameState) -> Option<[&'a GameDeck<'a>; 2]> {
    let pairs = decks
        .iter()
        .flat_map(|first| decks.iter().map(move |second| [first, second]));

    pairs
        .into_iter()
        .find(|[first, second]| invariants::conservation(&setup::origin(first, second, None), state).is_empty())
}

fn print(groups: &BTreeMap<String, (usize, Tally)>) {
    println!(
        "Ce que la recherche lit — un état lu par un siège, contre ses jumeaux où ce qui lui est caché est battu"
    );
    println!(
        "| Groupe | Parties | Lectures | Avec une offre | dont à source d'effet cachée | Jumeaux à la même entrée | \
         dont d'autres cartes | lus autrement par l'adversaire |"
    );
    println!("|---|---:|---:|---:|---:|---:|---:|---:|");
    for (name, (games, tally)) in groups {
        println!(
            "| {name} | {games} | {} | {} | {} | {} | {} | {} |",
            tally.readings, tally.offers, tally.hidden_sources, tally.twins, tally.other_cards, tally.told_apart
        );
    }
}
