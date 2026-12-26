//! `decision-corpus` — la preuve des décisions de la recherche (cyberpunk E15/2.2) et leur temps, sur les états exportés par
//! `state-export`.
//!
//! ```text
//! decision-corpus DOSSIER PLUGINS     # make cyberpunk-rust-decision-check
//! ```
//!
//! **L'échantillon** : par partie et par genre de demande, celle du milieu parmi celles qui offrent au moins deux actions.
//! Chacune est tenue à [`PROVED`] tirages ([ce qu'une décision doit](decided#ce-qui-est-tenu)), puis chronométrée une fois à
//! chacun des budgets de [`TIMED`], sur un seul fil. Un temps est celui de la recherche seule, l'entrée déjà bâtie. Rien n'en
//! est conclu : le budget se mesure à la fiche 4.1.
//!
//! DOSSIER est celui de l'export ; PLUGINS, `src/Plugin`, porte les listes suivies ([`games`]). Code 1 au premier écart
//! d'une partie, après les avoir toutes lues ; 2 sur une erreur.

use std::collections::BTreeMap;
use std::num::{NonZeroU32, NonZeroUsize};
use std::path::Path;
use std::process::ExitCode;
use std::time::{Duration, Instant};

use engine_cyberpunk::cards::CardBook;
use engine_cyberpunk::chance::Chance;
use engine_cyberpunk::referee::Referee;
use engine_cyberpunk::search::{self, SearchSettings};
use engine_cyberpunk::state::GameState;

#[path = "corpus/decided.rs"]
mod decided;
#[path = "corpus/games.rs"]
mod games;
#[allow(dead_code)] // la preuve de l'entrée (1.1) y est aussi, que `search-corpus` joue
#[path = "corpus/twin.rs"]
mod twin;

use decided::Asked;
use games::Game;

/// Le budget de la preuve : elle décide quatre fois.
const PROVED: NonZeroU32 = NonZeroU32::new(50).unwrap();

/// Les budgets chronométrés.
const TIMED: [NonZeroU32; 2] = [PROVED, NonZeroU32::new(200).unwrap()];

/// La graine de la recherche.
const SEED: i64 = 11;

/// Une demande décidée : ce qu'elle offrait, et le temps de chaque budget de [`TIMED`].
struct Timed {
    actions: usize,
    took: [Duration; TIMED.len()],
}

#[derive(Default)]
struct Tally {
    games: usize,
    /// Les demandes par genre.
    decisions: BTreeMap<&'static str, Vec<Timed>>,
    /// Les jumeaux comparés qui portent d'autres cartes, et les tirages sans fin sur tous ceux chronométrés.
    others: usize,
    unfinished: u32,
}

fn main() -> ExitCode {
    let arguments: Vec<String> = std::env::args().skip(1).collect();
    let [dir, plugins] = arguments.as_slice() else {
        eprintln!("usage : decision-corpus DOSSIER PLUGINS");
        return ExitCode::from(2);
    };
    match run(Path::new(dir), Path::new(plugins)) {
        Ok(true) => ExitCode::SUCCESS,
        Ok(false) => ExitCode::from(1),
        Err(message) => {
            eprintln!("decision-corpus : {message}");
            ExitCode::from(2)
        }
    }
}

fn run(dir: &Path, plugins: &Path) -> Result<bool, String> {
    let book = CardBook::tracked().map_err(|error| error.to_string())?;
    let mut total = Tally::default();
    let mut sound = true;
    let games = games::each(dir, plugins, &book, Some(NonZeroUsize::MIN), |game| {
        let mut tally = Tally::default();
        let held = tally.game(game, &book);

        (
            tally,
            held.map_err(|why| format!("{} ({}) : {why}", game.path, game.group())),
        )
    })?;
    for (tally, held) in games {
        total.add(tally);
        if let Err(why) = held {
            eprintln!("{why}");
            sound = false;
        }
    }
    print(&total);

    Ok(sound)
}

impl Tally {
    fn add(&mut self, other: Tally) {
        self.games += other.games;
        self.others += other.others;
        self.unfinished += other.unfinished;
        for (kind, decisions) in other.decisions {
            self.decisions.entry(kind).or_default().extend(decisions);
        }
    }

    fn game(&mut self, game: &Game, book: &CardBook) -> Result<(), String> {
        self.games = 1;
        for (kind, states) in choices(game)? {
            let asked = Asked {
                book,
                decks: game.decks,
                state: states[states.len() / 2],
            };
            self.decision(kind, &asked).map_err(|why| format!("`{kind}`, {why}"))?;
        }

        Ok(())
    }

    fn decision(&mut self, kind: &'static str, asked: &Asked) -> Result<(), String> {
        let (decision, others) = asked.held(PROVED, SEED)?;
        self.others += others;
        let mut took = [Duration::ZERO; TIMED.len()];
        for (took, playouts) in took.iter_mut().zip(TIMED) {
            let (spent, decision) = asked.read(asked.state, |input| {
                let started = Instant::now();
                let decision = search::decide(input, SearchSettings::of(playouts), SEED);
                let spent = started.elapsed();

                Ok((spent, decision.map_err(|interrupted| format!("{interrupted:?}"))?))
            })?;
            *took = spent;
            self.unfinished += decision.unfinished;
        }
        let actions = decision.tried.len();
        self.decisions.entry(kind).or_default().push(Timed { actions, took });

        Ok(())
    }
}

/// Les états d'une partie où un choix est demandé, par genre de demande.
fn choices<'g>(game: &'g Game) -> Result<BTreeMap<&'static str, Vec<&'g GameState>>, String> {
    let referee = Referee::new(Chance::Seeded);
    let mut choices: BTreeMap<_, Vec<_>> = BTreeMap::new();
    for state in &game.states {
        let offer = referee.offer(state).map_err(|guard| guard.to_string())?;
        if let Some(offer) = offer.filter(|offer| offer.actions().len() > 1) {
            choices.entry(offer.request().kind.as_str()).or_default().push(state);
        }
    }

    Ok(choices)
}

fn print(total: &Tally) {
    let all: Vec<&Timed> = total.decisions.values().flatten().collect();
    println!(
        "Les décisions de la recherche — {} demandes de {} parties, par partie et par genre celle du milieu",
        all.len(),
        total.games
    );
    println!(
        "Chacune décidée quatre fois à {PROVED} tirages : rejouée, et dans deux jumeaux, dont {} portent d'autres cartes",
        total.others
    );
    print!("| Demande | Décisions | Actions, médiane |");
    TIMED
        .iter()
        .for_each(|budget| print!(" {budget} tirages, médiane | la plus lente |"));
    println!("\n|---|---:|---:|{}", "---:|".repeat(2 * TIMED.len()));
    for (kind, decisions) in &total.decisions {
        row(&format!("`{kind}`"), &decisions.iter().collect::<Vec<_>>());
    }
    row("toutes", &all);
    let playouts: u32 = TIMED.iter().map(|budget| budget.get()).sum();
    println!(
        "Tirages sans fin : {} sur {}",
        total.unfinished,
        playouts as usize * all.len()
    );
}

fn row(name: &str, decisions: &[&Timed]) {
    let mut actions: Vec<usize> = decisions.iter().map(|one| one.actions).collect();
    actions.sort_unstable();
    print!(
        "| {name} | {} | {} |",
        decisions.len(),
        actions.get(actions.len() / 2).unwrap_or(&0)
    );
    for budget in 0..TIMED.len() {
        let mut took: Vec<Duration> = decisions.iter().map(|one| one.took[budget]).collect();
        took.sort_unstable();
        let ms = |took: Option<&Duration>| took.map_or(0.0, |took| took.as_secs_f64() * 1_000.0);
        print!(" {:.0} ms | {:.0} ms |", ms(took.get(took.len() / 2)), ms(took.last()));
    }
    println!();
}
