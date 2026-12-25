//! Le banc joué sur un moteur factice, que le core ne connaît que par le trait : ce qu'il chronomètre, ce qu'il laisse
//! hors du chronomètre, et chaque raison de ne rendre aucun temps.

use std::sync::Arc;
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

    /// Seules les parties nommées `a` se comptent, sans durée : le chronomètre dit donc laquelle des deux a été jouée.
    fn play_counted(&self) -> Option<Verdict<'_>> {
        (self.name == "a").then(|| Box::new(|| Ok(())) as Verdict<'_>)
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
            "one" => Ok(vec![game("a", true)]),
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
    let (report, played) = run(&["fake_game", "two", "3", "1"]);
    let report = report.unwrap();

    assert_eq!((report.games, report.passes.len(), played), (2, 3, 6));
    // Deux parties par passage : au moins leur durée. Et jamais celle d'un verdict : le plus rapide des trois passages
    // reste sous un seul d'entre eux, une machine chargée allongeant un passage, pas les trois.
    assert!(report.passes.iter().all(|pass| pass.elapsed >= 2 * PLAYED));
    assert!(report.passes.iter().map(|pass| pass.elapsed).min().unwrap() < JUDGED);
    assert!(
        report.passes.iter().all(|pass| pass.elapsed == pass.played),
        "un seul fil"
    );
}

#[test]
fn a_plusieurs_fils_un_passage_joue_les_parties_une_fois_par_fil_en_meme_temps() {
    let (report, played) = run(&["fake_game", "two", "2", "4"]);
    let report = report.unwrap();

    assert_eq!((report.games, report.passes.len(), played), (8, 2, 16));
    // Les huit parties d'un passage durent au moins huit fois la leur, et le passage pas davantage que son fil le plus
    // occupé : les verdicts (40 ms) tiennent chaque fil assez longtemps pour que tous aient à jouer.
    assert!(report.passes.iter().all(|pass| pass.played >= 8 * PLAYED));
    assert!(report.passes.iter().all(|pass| pass.elapsed < pass.played));

    let (report, _) = run(&["fake_game", "wrong", "1", "4"]);
    let error = report.unwrap_err();
    assert!(
        matches!(&error, BenchError::WrongEnd { game, .. } if game == "b"),
        "{error}"
    );
}

#[test]
fn une_partie_qui_finit_autrement_arrete_le_banc() {
    let (report, played) = run(&["fake_game", "wrong", "3", "1"]);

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
fn le_banc_joue_les_parties_comptees_quand_on_le_lui_demande() {
    let (report, played) = run(&["fake_game", "one", "2", "1", "count"]);
    let report = report.unwrap();

    assert!(report.counted && report.passes.iter().all(|pass| pass.elapsed < PLAYED));
    assert_eq!((report.passes.len(), played), (2, 0), "aucune partie sans ses comptes");
    let written = report.to_string();
    assert!(
        written.contains("chaque partie a fini comme attendu, ses comptes tenus"),
        "{written}"
    );

    let (report, _) = run(&["fake_game", "two", "1", "1", "count"]);
    let error = report.unwrap_err();
    assert_eq!(error, BenchError::NoCount("fake_game".to_owned()));
    assert_eq!(
        error.to_string(),
        "le moteur de « fake_game » ne compte pas ses parties"
    );
}

#[test]
fn chaque_absence_de_temps_a_sa_raison() {
    let slug = |name: &str| name.to_owned();
    for (args, expected) in [
        (vec!["unknown", "two", "1", "1"], BenchError::NoEngine(slug("unknown"))),
        (
            vec!["unmeasured", "two", "1", "1"],
            BenchError::NoReferenceGames(slug("unmeasured")),
        ),
        (
            vec!["fake_game", "nowhere", "1", "1"],
            BenchError::Unreadable(slug("nowhere n'existe pas")),
        ),
        (
            vec!["fake_game", "empty", "1", "1"],
            BenchError::Unreadable(slug("le moteur n'en rend aucune")),
        ),
        (vec!["fake_game", "two", "0", "1"], BenchError::NoPass),
        (vec!["fake_game", "two", "many", "1"], BenchError::Usage),
        (vec!["fake_game", "two", "1", "0"], BenchError::Usage),
        (vec!["fake_game", "two", "1"], BenchError::Usage),
        (vec!["fake_game", "two"], BenchError::Usage),
    ] {
        assert_eq!(run(&args), (Err(expected), 0), "{args:?}");
    }
}

#[test]
fn le_rapport_rend_chaque_passage_puis_mediane_minimum_maximum() {
    let pass = |elapsed, played| Pass {
        elapsed: Duration::from_millis(elapsed),
        played: Duration::from_millis(played),
    };
    let mut report = Report {
        slug: "fake_game".to_owned(),
        games: 2,
        counted: false,
        threads: NonZeroUsize::MIN,
        passes: [40, 10, 20].map(|spent| pass(spent, spent)).to_vec(),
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

    report.passes.push(pass(30, 30));
    assert_eq!(report.per_game(), spread(12.5, 5.0, 20.0));

    // À plusieurs fils, une colonne de plus : ce qu'une partie prend à son fil.
    let shared = Report {
        threads: NonZeroUsize::new(4).unwrap(),
        passes: vec![pass(10, 30)],
        ..report
    };
    assert_eq!(shared.on_its_thread(), spread(15.0, 15.0, 15.0));
    assert_eq!(
        shared.to_string(),
        "fake_game : 2 parties par passage, 1 passage(s), 4 fils\n\
         chaque partie a fini comme attendu\n\
         \n   \
         passage    ms/partie    parties/s       ms/fil\n         \
         1         5.00       200.00        15.00\n   \
         médiane         5.00       200.00        15.00\n   \
         minimum         5.00       200.00        15.00\n   \
         maximum         5.00       200.00        15.00"
    );
}
