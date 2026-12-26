//! `world-corpus` — la preuve des mondes que la recherche tire (cyberpunk E15/2.1), sur les états exportés par
//! `state-export` : pour chaque état et chaque siège, un monde tiré tient tout ce qu'il doit ([`drawn`]).
//!
//! ```text
//! world-corpus DOSSIER PLUGINS     # make cyberpunk-rust-world-check
//! ```
//!
//! À cela s'ajoutent, publiés :
//!
//! - **les mondes joués jusqu'au bout** : à chaque demande faite au siège qui cherche, son monde par `baseline`, et un sur
//!   [`RANDOM_EVERY`] par `random`, comme un tirage de la recherche le jouera ;
//! - **les demandes de l'autre siège** : [`ASKED_AGAIN`] mondes chacune, et combien ont été retirés ;
//! - **l'étendue** : à une demande par partie et par siège, sur [`SPREAD`] mondes, chaque carte non vue tombe à chaque place.
//!
//! DOSSIER est celui de l'export ; PLUGINS, `src/Plugin`, porte les listes suivies ([`games`]). Code 1 au premier écart
//! d'une partie, après les avoir toutes lues ; 2 sur une erreur.

use std::collections::BTreeMap;
use std::path::Path;
use std::process::ExitCode;

use engine_cyberpunk::cards::CardBook;
use engine_cyberpunk::policy::CpuBehaviour;
use engine_cyberpunk::state::GameState;
use engine_cyberpunk::whole_game::{self, MAX_TURNS};

#[path = "corpus/drawn.rs"]
mod drawn;
#[path = "corpus/games.rs"]
mod games;

use drawn::Drawn;
use games::Game;

/// Un monde sur combien est aussi joué par `random`, qui écrit et hache l'état à chaque réponse.
const RANDOM_EVERY: usize = 10;

/// Combien de mondes une demande de l'autre siège reçoit, pour voir s'il en est qui ne la tiennent pas.
const ASKED_AGAIN: usize = 20;

/// Combien de mondes disent l'étendue du tirage.
const SPREAD: usize = 4_000;

/// Ce que la preuve a compté d'un groupe de parties.
#[derive(Default)]
struct Tally {
    games: usize,
    readings: usize,
    worlds: usize,
    /// Les lectures où une demande est faite au siège qui cherche ; les mondes joués.
    asked: usize,
    by_random: usize,
    /// Les lectures où elle est faite à l'autre ; celles dont un monde au moins a été retiré, par demande et par carte qui la
    /// pose ; combien l'ont été, et le plus pour un seul monde.
    to_the_other: usize,
    unheld: BTreeMap<String, usize>,
    refused: u32,
    most_refused: u32,
    /// La case la plus rare et la plus fréquente, en part de l'attendu.
    spread: Option<(f64, f64)>,
}

fn main() -> ExitCode {
    let arguments: Vec<String> = std::env::args().skip(1).collect();
    let [dir, plugins] = arguments.as_slice() else {
        eprintln!("usage : world-corpus DOSSIER PLUGINS");
        return ExitCode::from(2);
    };
    match run(Path::new(dir), Path::new(plugins)) {
        Ok(true) => ExitCode::SUCCESS,
        Ok(false) => ExitCode::from(1),
        Err(message) => {
            eprintln!("world-corpus : {message}");
            ExitCode::from(2)
        }
    }
}

fn run(dir: &Path, plugins: &Path) -> Result<bool, String> {
    let book = CardBook::tracked().map_err(|error| error.to_string())?;
    let mut groups: BTreeMap<String, Tally> = BTreeMap::new();
    let mut sound = true;
    let games = games::each(dir, plugins, &book, None, |game| {
        let mut tally = Tally::default();
        let held = tally.game(game, &book);

        (
            game.group().to_owned(),
            tally,
            held.map_err(|why| format!("{}:{why}", game.path)),
        )
    })?;
    for (group, tally, held) in games {
        groups.entry(group).or_default().add(tally);
        if let Err(why) = held {
            eprintln!("{why}");
            sound = false;
        }
    }
    print(&groups);

    Ok(sound)
}

impl Tally {
    fn add(&mut self, other: Tally) {
        self.games += other.games;
        self.readings += other.readings;
        self.worlds += other.worlds;
        self.asked += other.asked;
        self.by_random += other.by_random;
        self.to_the_other += other.to_the_other;
        for (what, count) in other.unheld {
            *self.unheld.entry(what).or_default() += count;
        }
        self.refused += other.refused;
        self.most_refused = self.most_refused.max(other.most_refused);
        self.widen(other.spread);
    }

    fn widen(&mut self, spread: Option<(f64, f64)>) {
        if let Some((least, most)) = spread {
            let (before, after) = self.spread.unwrap_or((least, most));
            self.spread = Some((before.min(least), after.max(most)));
        }
    }

    fn game(&mut self, game: &Game, book: &CardBook) -> Result<(), String> {
        self.games = 1;
        let mut asked = [Vec::new(), Vec::new()];
        for (number, state) in (1..).zip(&game.states) {
            for viewer in [0, 1] {
                let drawn = Drawn {
                    book,
                    decks: game.decks,
                    state,
                    viewer,
                };
                self.reading(&drawn, number)
                    .map_err(|why| format!("{number} siège {viewer} : {why}"))?;
                if state.request.as_ref().is_some_and(|request| request.seat == viewer) {
                    asked[viewer as usize].push(state);
                }
            }
        }
        for (viewer, states) in (0..).zip(&asked) {
            let Some(state) = states.get(states.len() / 2) else {
                continue;
            };
            let drawn = Drawn {
                book,
                decks: game.decks,
                state,
                viewer,
            };
            self.spread(&drawn)
                .map_err(|why| format!("l'étendue, siège {viewer} : {why}"))?;
        }

        Ok(())
    }

    /// Un état lu par un siège. La graine est son rang dans la partie, que le siège déplace.
    fn reading(&mut self, drawn: &Drawn, number: i64) -> Result<(), String> {
        let request = drawn.state.request.as_ref();
        let to_the_other = request.is_some_and(|request| request.seat != drawn.viewer);
        let seed = 2 * number + drawn.viewer;
        let worlds = drawn.worlds(seed, if to_the_other { ASKED_AGAIN } else { 1 })?;
        if drawn.worlds(seed, 1)?[0] != worlds[0] {
            return Err("la même graine donne un autre monde".to_owned());
        }
        self.readings += 1;
        self.worlds += worlds.len();
        if to_the_other {
            self.to_the_other += 1;
            if worlds.iter().any(|world| world.refused > 0) {
                *self.unheld.entry(asking(drawn.state)).or_default() += 1;
            }
            for world in &worlds {
                self.refused += world.refused;
                self.most_refused = self.most_refused.max(world.refused);
            }
        } else if request.is_some() {
            play(&worlds[0].state, CpuBehaviour::Baseline)?;
            if self.asked.is_multiple_of(RANDOM_EVERY) {
                play(&worlds[0].state, CpuBehaviour::Random)?;
                self.by_random += 1;
            }
            self.asked += 1;
        }

        Ok(())
    }

    fn spread(&mut self, drawn: &Drawn) -> Result<(), String> {
        let Some((least, most)) = drawn.spread(7, SPREAD)? else {
            return Ok(());
        };
        if least == 0.0 {
            return Err(format!(
                "une carte non vue ne tombe jamais à une place en {SPREAD} mondes"
            ));
        }
        self.widen(Some((least, most)));

        Ok(())
    }
}

/// Une demande : son genre, et la carte dont l'effet la pose.
fn asking(state: &GameState) -> String {
    let kind = state.request.as_ref().map_or("aucune", |request| request.kind.as_str());
    let resolving = state.effects.resolving.as_ref();

    match resolving {
        Some(one) => format!("`{kind}` de `{}`", one.effect.source.card),
        None => format!("`{kind}`"),
    }
}

/// Le monde joué jusqu'à son résultat.
fn play(world: &GameState, behaviour: CpuBehaviour) -> Result<(), String> {
    whole_game::play_unrecorded(world, [behaviour; 2], "un monde", MAX_TURNS)
        .map(|_| ())
        .map_err(|interrupted| format!("un monde ne se joue pas par {behaviour} : {interrupted:?}"))
}

fn print(groups: &BTreeMap<String, Tally>) {
    println!("Les mondes que la recherche tire — un état lu par un siège, ce qui lui est caché tiré");
    println!("| Groupe | Parties | Lectures | Mondes tenus | joués par `baseline` | par `random` |");
    println!("|---|---:|---:|---:|---:|---:|");
    for (name, tally) in groups {
        println!(
            "| {name} | {} | {} | {} | {} | {} |",
            tally.games, tally.readings, tally.worlds, tally.asked, tally.by_random
        );
    }
    println!("\nUne demande faite à l'autre siège — {ASKED_AGAIN} mondes par lecture");
    println!("| Groupe | Lectures | dont un monde au moins retiré | Retirages | le plus pour un monde |");
    println!("|---|---:|---:|---:|---:|");
    for (name, tally) in groups {
        println!(
            "| {name} | {} | {} | {} | {} |",
            tally.to_the_other,
            tally.unheld.values().sum::<usize>(),
            tally.refused,
            tally.most_refused
        );
    }
    println!("\n| Ce qu'un monde au moins n'a pas tenu | Lectures |");
    println!("|---|---:|");
    for (what, count) in groups.values().flat_map(|tally| &tally.unheld) {
        println!("| {what} | {count} |");
    }
    println!("\nChaque carte non vue à chaque place — {SPREAD} mondes, en part de ce qu'un tirage uniforme attend");
    println!("| Groupe | la case la plus rare | la plus fréquente |");
    println!("|---|---:|---:|");
    for (name, tally) in groups {
        if let Some((least, most)) = tally.spread {
            println!("| {name} | {least:.2} | {most:.2} |");
        }
    }
}
