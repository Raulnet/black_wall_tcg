//! Les fils d'exécution (*threads*) du core : combien, et comment ils se partagent un travail. Le service
//! ([`crate::Service::run`]) et le banc ([`crate::bench`]) s'en servent ; un moteur n'en sait rien, il est joué dessus.
//!
//! Un fil est ce que PHP n'a pas : plusieurs fonctions qui tournent en même temps dans UN processus et y voient la même
//! mémoire. Ce que deux parties pourraient s'y prendre est interdit à la compilation : [`crate::GameEngine`] est
//! `Send + Sync`, donc un moteur qui garderait un état modifiable sans verrou ne se compile pas.

use std::num::NonZeroUsize;
use std::panic;
use std::thread;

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
    fn un_seul_fil_est_le_fil_appelant_et_chacun_rend_son_travail() {
        let ids = |threads| on_each(NonZeroUsize::new(threads).unwrap(), || thread::current().id());

        assert_eq!(ids(1), [thread::current().id()]);
        let mut four = ids(4);
        assert_eq!(four[0], thread::current().id());
        four.dedup();
        assert_eq!(four.len(), 4);
    }
}
