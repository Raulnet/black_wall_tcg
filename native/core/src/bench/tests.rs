//! Le banc joué sur un moteur factice, que le core ne connaît que par le trait : ce qu'il chronomètre, ce qu'il laisse
//! hors du chronomètre, et chaque raison de ne rendre aucun temps.

use std::sync::Arc;
use std::sync::atomic::{AtomicUsize, Ordering::Relaxed};
use std::thread::sleep;

use super::*;
use crate::engine::{EngineRequest, Outcome};

const PLAYED: Duration = Duration::from_millis(2);
const JUDGED: Duration = Duration::from_millis(40);

/// Une partie factice : elle dure [`PLAYED`], son verdict [`JUDGED`], et `ends` dit si elle finit comme attendu.
struct FakeGame {
    name: String,
    ends: bool,
    played: Arc<AtomicUsize>,
}

impl ReferenceGame for FakeGame {
    fn name(&self) -> &str {
        &self.name
    }

    fn play(&self) -> Verdict<'_> {
        self.played.fetch_add(1, Relaxed);
        sleep(PLAYED);

        Box::new(|| {
            sleep(JUDGED);
            if self.ends {
                Ok(())
            } else {
                Err("une autre fin".to_owned())
            }
        })
    }
}

/// Un moteur factice, dont le dossier reçu nomme ce qu'il rend.
#[derive(Default)]
struct FakeEngine {
    played: Arc<AtomicUsize>,
}

impl GameEngine for FakeEngine {
    fn slug(&self) -> &str {
        "fake_game"
    }

    fn content(&self) -> &str {
        "1.0"
    }

    fn handle(&self, _request: &EngineRequest) -> Outcome {
        unreachable!("le banc ne passe par aucune route")
    }

    fn reference_games(&self, plugins: &Path) -> Option<ReferenceGames> {
        let game = |name: &str, ends| -> Box<dyn ReferenceGame> {
            Box::new(FakeGame {
                name: name.to_owned(),
                ends,
                played: Arc::clone(&self.played),
            })
        };

        Some(match plugins.to_str().unwrap() {
            "two" => Ok(vec![game("a", true), game("b", true)]),
            "wrong" => Ok(vec![game("a", true), game("b", false)]),
            "empty" => Ok(Vec::new()),
            other => Err(format!("{other} n'existe pas")),
        })
    }
}

/// Un moteur qui n'écrit rien pour le banc : l'implémentation par défaut du trait.
struct Unmeasured;

impl GameEngine for Unmeasured {
    fn slug(&self) -> &str {
        "unmeasured"
    }

    fn content(&self) -> &str {
        "1.0"
    }

    fn handle(&self, _request: &EngineRequest) -> Outcome {
        unreachable!("le banc ne passe par aucune route")
    }
}

fn run(args: &[&str]) -> (Result<Report, BenchError>, usize) {
    let engine = FakeEngine::default();
    let played = Arc::clone(&engine.played);
    let mut registry = Registry::new();
    registry.register(Box::new(engine)).unwrap();
    registry.register(Box::new(Unmeasured)).unwrap();
    let args: Vec<String> = args.iter().map(|&arg| arg.to_owned()).collect();

    (command(&registry, &args), played.load(Relaxed))
}

#[test]
fn chaque_passage_joue_chaque_partie_et_ne_compte_que_le_jeu() {
    let (report, played) = run(&["fake_game", "two", "3"]);
    let report = report.unwrap();

    assert_eq!((report.games, report.passes.len(), played), (2, 3, 6));
    // Deux parties par passage : au moins leur durée. Et jamais celle d'un verdict : le plus rapide des trois passages
    // reste sous un seul d'entre eux, une machine chargée allongeant un passage, pas les trois.
    assert!(report.passes.iter().all(|&pass| pass >= 2 * PLAYED));
    assert!(*report.passes.iter().min().unwrap() < JUDGED);
}

#[test]
fn une_partie_qui_finit_autrement_arrete_le_banc() {
    let (report, played) = run(&["fake_game", "wrong", "3"]);

    let error = report.unwrap_err();
    assert_eq!(
        error,
        BenchError::WrongEnd {
            game: "b".to_owned(),
            reason: "une autre fin".to_owned()
        }
    );
    assert_eq!(error.to_string(), "b n'a pas fini comme attendu : une autre fin");
    assert_eq!(played, 2, "aucun passage de plus");
}

#[test]
fn chaque_absence_de_temps_a_sa_raison() {
    let slug = |name: &str| name.to_owned();
    for (args, expected) in [
        (vec!["unknown", "two", "1"], BenchError::NoEngine(slug("unknown"))),
        (
            vec!["unmeasured", "two", "1"],
            BenchError::NoReferenceGames(slug("unmeasured")),
        ),
        (
            vec!["fake_game", "nowhere", "1"],
            BenchError::Unreadable(slug("nowhere n'existe pas")),
        ),
        (
            vec!["fake_game", "empty", "1"],
            BenchError::Unreadable(slug("le moteur n'en rend aucune")),
        ),
        (vec!["fake_game", "two", "0"], BenchError::NoPass),
        (vec!["fake_game", "two", "many"], BenchError::Usage),
        (vec!["fake_game", "two"], BenchError::Usage),
    ] {
        assert_eq!(run(&args), (Err(expected), 0), "{args:?}");
    }
}

#[test]
fn le_rapport_rend_chaque_passage_puis_mediane_minimum_maximum() {
    let mut report = Report {
        slug: "fake_game".to_owned(),
        games: 2,
        passes: [40, 10, 20].map(Duration::from_millis).to_vec(),
    };
    let spread = |median, min, max| Spread { median, min, max };

    assert_eq!(report.per_game(), spread(10.0, 5.0, 20.0));
    assert_eq!(report.per_second(), spread(100.0, 50.0, 200.0));
    assert_eq!(
        report.to_string(),
        "fake_game : 2 parties par passage, 3 passage(s), un fil\n\
         chaque partie a fini comme attendu\n\
         \n   \
         passage    ms/partie    parties/s\n         \
         1        20.00        50.00\n         \
         2         5.00       200.00\n         \
         3        10.00       100.00\n   \
         médiane        10.00       100.00\n   \
         minimum         5.00        50.00\n   \
         maximum        20.00       200.00"
    );

    report.passes.push(Duration::from_millis(30));
    assert_eq!(report.per_game(), spread(12.5, 5.0, 20.0));
}
