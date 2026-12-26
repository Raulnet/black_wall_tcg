//! `search-corpus` — la preuve de ce que la recherche lit (cyberpunk E15/1.1), sur les états exportés par `state-export` :
//! pour chaque état et chaque siège, l'entrée de la recherche est la même, à l'octet, quand ce qui est caché au siège est
//! battu autrement ; et les cartes qu'elle dit non vues sont celles que l'état cache ([`twin`]).
//!
//! ```text
//! search-corpus DOSSIER PLUGINS     # make cyberpunk-rust-search-check
//! ```
//!
//! DOSSIER est celui de l'export ; PLUGINS, `src/Plugin`, porte les listes suivies ([`games`]). Code 1 au premier écart
//! d'une partie, après les avoir toutes lues ; 2 sur une erreur.

use std::collections::BTreeMap;
use std::path::Path;
use std::process::ExitCode;

use engine_cyberpunk::cards::CardBook;
use engine_cyberpunk::chance::Chance;
use engine_cyberpunk::referee::Referee;

#[path = "corpus/games.rs"]
mod games;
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
    let book = CardBook::tracked().map_err(|error| error.to_string())?;
    let referee = Referee::new(Chance::Seeded);
    let mut groups: BTreeMap<String, (usize, Tally)> = BTreeMap::new();
    let mut sound = true;
    let games = games::each(dir, plugins, &book, None, |game| {
        let proof = Proof {
            book: &book,
            referee: &referee,
            decks: game.decks,
        };
        let mut tally = Tally::default();
        for (number, state) in (1..).zip(&game.states) {
            match proof.of(state) {
                Ok(one) => tally.add(one),
                Err(why) => {
                    return (
                        game.group().to_owned(),
                        tally,
                        Some(format!("{}:{number} {why}", game.path)),
                    );
                }
            }
        }

        (game.group().to_owned(), tally, None)
    })?;
    for (group, tally, broken) in games {
        let (count, total) = groups.entry(group).or_default();
        *count += 1;
        total.add(tally);
        if let Some(why) = broken {
            eprintln!("{why}");
            sound = false;
        }
    }
    print(&groups);

    Ok(sound)
}

fn print(groups: &BTreeMap<String, (usize, Tally)>) {
    println!(
        "Ce que la recherche lit — un état lu par un siège, contre ses jumeaux où ce qui lui est caché est battu"
    );
    println!(
        "| Groupe | Parties | Lectures | Avec une offre | dont la source d'un effet est en zone cachée | Jumeaux à la même entrée | \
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
