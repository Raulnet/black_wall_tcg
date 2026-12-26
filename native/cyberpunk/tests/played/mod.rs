//! Les deux parties de `counted-games.json`, rejouées : ce que lisent les tests de la recherche (`search_input.rs`,
//! `search_world.rs`, `search_decide.rs`).

use engine_cyberpunk::cards::CardBook;
use engine_cyberpunk::deck::{self, GameDeck};
use engine_cyberpunk::reference::BEHAVIOURS;
use engine_cyberpunk::setup::{self, Imposed};
use engine_cyberpunk::state::{self, CURRENT, GameState};
use engine_cyberpunk::whole_game::{self, MAX_TURNS};
use serde_json::Value;

/// Deux des 81 parties, leurs listes recopiées (`counted-games.json`) : les decks, et chaque état.
pub struct Game<'a> {
    pub decks: [GameDeck<'a>; 2],
    pub states: Vec<GameState>,
}

pub fn games(book: &CardBook) -> Vec<Game<'_>> {
    let data: Value = serde_json::from_str(include_str!("../counted-games.json")).unwrap();
    let deck = |name: &Value| deck::read(data["lists"][name.as_str().unwrap()].as_str().unwrap(), book).unwrap();
    let games = data["games"].as_array().unwrap().iter();

    games
        .map(|game| {
            let decks = [deck(&game["lists"][0]), deck(&game["lists"][1])];
            let origin = setup::origin(&decks[0], &decks[1], game["seed"].as_i64());
            let whole = whole_game::play(origin.clone(), Imposed::NOTHING, BEHAVIOURS, true, "", MAX_TURNS).unwrap();
            assert!(whole.fingerprint.starts_with(game["fingerprint"].as_str().unwrap()));
            let left = whole.trace.unwrap().into_iter().map(|entry| {
                let entry: Value = serde_json::from_str(&entry).unwrap();
                state::read(CURRENT, &entry["state"].to_string()).unwrap()
            });

            Game {
                decks,
                states: std::iter::once(origin).chain(left).collect(),
            }
        })
        .collect()
}
