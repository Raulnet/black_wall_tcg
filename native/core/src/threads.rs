//! Les fils d'exécution (*threads*) du core : combien, et comment ils se partagent un travail. Le service
//! ([`crate::Service::run`]) et le banc ([`crate::bench`]) s'en servent ; un moteur n'en sait rien, il est joué dessus.
//!
//! Un fil est ce que PHP n'a pas : plusieurs fonctions qui tournent en même temps dans UN processus et y voient la même
//! mémoire. Ce que deux parties pourraient s'y prendre est interdit à la compilation : [`crate::GameEngine`] est
//! `Send + Sync`, donc un moteur qui garderait un état modifiable sans verrou ne se compile pas.

use std::num::NonZeroUsize;
use std::panic;
use std::sync::atomic::{AtomicUsize, Ordering::Relaxed};
use std::sync::mpsc::{self, RecvTimeoutError};
use std::thread;
use std::time::Duration;

/// La variable d'environnement qui règle le nombre de fils du service.
pub const VARIABLE: &str = "ENGINE_THREADS";

/// La pile d'un fil : les 8 Mio que Linux donne au fil principal, et non les 2 Mio que Rust donne aux autres. Le même
/// moteur a la même place sur chacun. La mémoire n'est prise qu'à mesure qu'une pile s'en sert.
const STACK: usize = 8 << 20;

/// Le nombre de fils demandé, ou UN si rien ne l'est (variable absente ou vide) : plusieurs fils ne servent que les
/// simulations, et celui qui en lance une le demande (ADR 0895). Un texte qui n'est pas un nombre d'au moins 1 est
/// refusé, jamais remplacé par le défaut.
pub fn requested(asked: Option<&str>) -> Result<NonZeroUsize, String> {
    match asked {
        None | Some("") => Ok(NonZeroUsize::MIN),
        Some(text) => text
            .parse()
            .map_err(|_| format!("{VARIABLE} vaut « {text} », il faut un nombre de fils d'au moins 1")),
    }
}

/// Le nombre de fils accordé : celui qui est demandé, ramené au plafond de la machine ([`crate::config`]) s'il le
/// dépasse. Le plafond borne et ne lance rien : une demande plus petite reste ce qu'elle est.
pub fn granted(asked: NonZeroUsize, ceiling: NonZeroUsize) -> NonZeroUsize {
    asked.min(ceiling)
}

/// La part du plafond qu'une requête peut prendre pour elle seule, quand `serving` fils en servent chacun une : au moins un
/// fil, et jamais plus que le plafond à elles toutes. Un service à un fil la laisse tout prendre.
pub fn share(ceiling: NonZeroUsize, serving: NonZeroUsize) -> NonZeroUsize {
    NonZeroUsize::new(ceiling.get() / serving).unwrap_or(NonZeroUsize::MIN)
}

/// Réduit les tâches `0..count` sur `threads` fils : chacun part d'un compte vide (`start`), prend la tâche suivante dès qu'il
/// a fini la sienne et l'y ajoute (`take`). Rend un compte par fil, à additionner ; quelle tâche est dans lequel dépend
/// de la machine, donc l'addition ne doit dépendre ni de l'ordre ni du partage.
///
/// Une tâche qui échoue arrête la distribution, et de deux échecs c'est celui de la plus petite tâche qui est rendu : les tâches
/// partent dans l'ordre, toutes celles d'avant sont donc finies. Le même travail échoue ainsi pareil sur un fil ou sur douze.
pub fn fold<A: Send, E: Send>(
    threads: NonZeroUsize,
    count: usize,
    start: impl Fn() -> A + Sync,
    take: impl Fn(&mut A, usize) -> Result<(), E> + Sync,
) -> Result<Vec<A>, E> {
    let next = AtomicUsize::new(0);
    let folded = on_each(threads, || {
        let _stop = StopOnPanic { next: &next, count };
        let mut account = start();
        loop {
            let task = next.fetch_add(1, Relaxed);
            if task >= count {
                return Ok(account);
            }
            if let Err(error) = take(&mut account, task) {
                next.store(count, Relaxed);
                return Err((task, error));
            }
        }
    });
    let mut accounts = Vec::with_capacity(folded.len());
    let mut failed: Option<(usize, E)> = None;
    for one in folded {
        match one {
            Ok(account) => accounts.push(account),
            Err(error) if failed.as_ref().is_none_or(|first| error.0 < first.0) => failed = Some(error),
            Err(_) => {}
        }
    }

    failed.map_or(Ok(accounts), |(_, error)| Err(error))
}

/// Exécute `work`, et appelle `beat` tout de suite puis toutes les `every`, d'un fil à elle qui dort entre deux appels et finit
/// avec `work`. Un appel qui dure retarde le suivant, jamais `work`.
pub fn beating<T>(every: Duration, beat: impl Fn() + Sync, work: impl FnOnce() -> T) -> T {
    thread::scope(|scope| {
        // Rien n'y est envoyé : `working` détruit, à la fin de `work` ou à sa panique, réveille le fil.
        let (working, over) = mpsc::channel::<()>();
        let beat = &beat;
        scope.spawn(move || {
            beat();
            while over.recv_timeout(every) == Err(RecvTimeoutError::Timeout) {
                beat();
            }
        });
        let done = work();
        drop(working);

        done
    })
}

/// Une tâche qui panique arrête aussi la distribution : sans cela, les autres fils finiraient tout le travail avant que la
/// panique n'arrive à l'appelant. `drop` est le `finally` de PHP, appelé quand le fil quitte sa fonction.
struct StopOnPanic<'a> {
    next: &'a AtomicUsize,
    count: usize,
}

impl Drop for StopOnPanic<'_> {
    fn drop(&mut self) {
        if thread::panicking() {
            self.next.store(self.count, Relaxed);
        }
    }
}

/// Exécute `work` sur `threads` fils à la fois et rend ce que chacun a rendu, une fois tous finis. Le fil appelant est
/// l'un d'eux : à un seul fil, rien n'est créé, et `work` est un appel ordinaire. Une panique de `work` se propage.
pub(crate) fn on_each<T: Send>(threads: NonZeroUsize, work: impl Fn() -> T + Sync) -> Vec<T> {
    // `scope` garantit que les fils créés ici finissent avant elle : ils peuvent donc emprunter `work` sans le copier.
    thread::scope(|scope| {
        let others: Vec<_> = (1..threads.get())
            .map(|_| {
                thread::Builder::new()
                    .stack_size(STACK)
                    .spawn_scoped(scope, &work)
                    .expect("le système refuse un fil de plus")
            })
            .collect();
        let mut done = vec![work()];
        done.extend(
            others
                .into_iter()
                .map(|other| other.join().unwrap_or_else(|panicked| panic::resume_unwind(panicked))),
        );

        done
    })
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn un_nombre_se_lit_rien_donne_un_fil_et_le_reste_est_refuse() {
        let threads = |asked| requested(asked).map(NonZeroUsize::get);

        assert_eq!(threads(Some("1")), Ok(1));
        assert_eq!(threads(Some("16")), Ok(16));
        assert_eq!(threads(None), Ok(1));
        assert_eq!(threads(Some("")), Ok(1));
        for wrong in ["0", "-1", "deux", "1.5", " 4"] {
            let refused = threads(Some(wrong)).unwrap_err();
            assert!(
                refused.contains(&format!("ENGINE_THREADS vaut « {wrong} »")),
                "{refused}"
            );
        }
    }

    #[test]
    fn une_demande_au_dessus_du_plafond_y_est_ramenee_les_autres_ne_changent_pas() {
        let count = |threads| NonZeroUsize::new(threads).unwrap();

        for (asked, ceiling, expected) in [(16, 12, 12), (12, 12, 12), (4, 12, 4), (1, 12, 1), (16, 1, 1)] {
            assert_eq!(granted(count(asked), count(ceiling)), count(expected));
        }
    }

    #[test]
    fn la_part_d_une_requete_ne_fait_jamais_depasser_le_plafond() {
        let count = |threads| NonZeroUsize::new(threads).unwrap();

        for (ceiling, serving, expected) in [(12, 1, 12), (12, 4, 3), (12, 5, 2), (12, 12, 1), (4, 12, 1), (1, 1, 1)] {
            assert_eq!(share(count(ceiling), count(serving)), count(expected));
        }
    }

    #[test]
    fn chaque_tache_est_prise_une_fois_et_chaque_fil_rend_son_compte() {
        for threads in [1, 3, 12] {
            let taken = fold(NonZeroUsize::new(threads).unwrap(), 100, Vec::new, |taken, task| {
                taken.push(task);
                Ok::<(), ()>(())
            })
            .unwrap();

            assert_eq!(taken.len(), threads);
            let mut all = taken.concat();
            all.sort_unstable();
            assert_eq!(all, (0..100).collect::<Vec<_>>());
        }
    }

    #[test]
    fn de_plusieurs_echecs_celui_de_la_plus_petite_tache_est_rendu_quel_que_soit_le_nombre_de_fils() {
        for threads in [1, 2, 12] {
            let failed = fold(
                NonZeroUsize::new(threads).unwrap(),
                1000,
                || (),
                |(), task| if task < 7 { Ok(()) } else { Err(task) },
            );

            assert_eq!(failed, Err(7));
        }
    }

    #[test]
    fn une_panique_arrete_la_distribution_et_arrive_a_l_appelant() {
        let taken = AtomicUsize::new(0);
        let panicked = panic::catch_unwind(panic::AssertUnwindSafe(|| {
            fold(
                NonZeroUsize::new(2).unwrap(),
                1_000_000,
                || (),
                |(), task| {
                    taken.fetch_add(1, Relaxed);
                    assert_ne!(task, 3, "la tâche 3 panique");
                    thread::sleep(std::time::Duration::from_micros(50));
                    Ok::<(), ()>(())
                },
            )
        }));

        assert!(panicked.is_err());
        assert!(taken.load(Relaxed) < 1_000_000);
    }

    #[test]
    fn le_battement_commence_tout_de_suite_se_repete_et_finit_avec_le_travail() {
        let beats = AtomicUsize::new(0);
        let beat = || {
            beats.fetch_add(1, Relaxed);
        };

        let done = beating(Duration::from_millis(1), beat, || {
            while beats.load(Relaxed) < 3 {
                thread::yield_now();
            }
            7
        });

        assert_eq!(done, 7);
        let after = beats.load(Relaxed);
        thread::sleep(Duration::from_millis(20));
        assert_eq!(beats.load(Relaxed), after);
        // Une heure à attendre : la fin du travail réveille le fil, une panique aussi.
        beating(Duration::from_secs(3600), beat, || ());
        let panicked = panic::catch_unwind(panic::AssertUnwindSafe(|| {
            beating(Duration::from_secs(3600), beat, || panic!("le travail panique"))
        }));
        assert!(panicked.is_err());
    }

    #[test]
    fn un_seul_fil_est_le_fil_appelant_et_chacun_rend_son_travail() {
        let ids = |threads| on_each(NonZeroUsize::new(threads).unwrap(), || thread::current().id());

        assert_eq!(ids(1), [thread::current().id()]);
        let mut four = ids(4);
        assert_eq!(four[0], thread::current().id());
        four.dedup();
        assert_eq!(four.len(), 4);
    }
}
