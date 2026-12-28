//! La mémoire du processus au plus haut pendant un travail (cyberpunk E17/2.7, ADR 0934).
//!
//! Le noyau tient le pic d'un processus depuis son démarrage (`VmHWM`) ; un service vit plus longtemps qu'une requête, donc
//! ce pic-là est celui du plus gros travail qu'il ait fait. [`watch`] fait d'abord rendre au système ce que l'allocateur garde
//! de libre ([`given_back_by`]), sans quoi un petit travail après un gros en rendrait presque le pic ; puis il remet le pic
//! à la mémoire du moment, et [`Watch::peak`] le relit. Rien n'est relevé entre les deux, donc rien ne ralentit le travail.
//!
//! <a id="ce-qui-est-compte"></a>
//! **Ce qui est compté** : la mémoire résidente de TOUT le processus, celle qu'il tenait avant comprise. Le peu que
//! l'allocateur ne sait pas rendre, des pages libres en partie seulement, y reste.
//!
//! **Plusieurs travaux à la fois** : un seul pic pour tous. Seul le premier le remet à zéro, tant qu'un autre court ; un
//! travail peut donc rendre le pic d'un voisin, jamais moins que le sien.
//!
//! Hors de Linux, ou si `/proc` ne se laisse pas écrire, il n'y a pas de mesure : `None`, jamais un pic d'un autre âge.

use std::fs;
use std::sync::{Mutex, MutexGuard, OnceLock, PoisonError};

/// Écrire `5` dans ce fichier ramène `VmHWM` à la mémoire du moment, et ne change rien d'autre (`proc(5)`, Linux 4.0).
const RESET: (&str, &str) = ("/proc/self/clear_refs", "5");
const STATUS: &str = "/proc/self/status";

/// Les travaux en cours, et si le premier d'entre eux a pu remettre le pic à zéro.
struct Running {
    works: usize,
    reset: bool,
}

/// Ce qui rend au système la mémoire libre que garde l'allocateur.
static GIVE_BACK: OnceLock<fn()> = OnceLock::new();

static RUNNING: Mutex<Running> = Mutex::new(Running { works: 0, reset: false });

/// Un travail dont on suit la mémoire ; il finit quand cette valeur disparaît, une panique comprise.
#[must_use]
pub struct Watch(());

/// Dit comment l'allocateur rend sa mémoire libre : c'est à l'exécutable, qui le choisit (ADR 0893), jamais au core. Sans
/// cet appel, un pic compte ce que l'allocateur garde du travail d'avant. Seul le premier appel compte.
pub fn given_back_by(give_back: fn()) {
    let _ = GIVE_BACK.set(give_back);
}

/// Commence à suivre un travail.
pub fn watch() -> Watch {
    let mut running = running();
    if running.works == 0 {
        if let Some(give_back) = GIVE_BACK.get() {
            give_back();
        }
        running.reset = fs::write(RESET.0, RESET.1).is_ok();
    }
    running.works += 1;

    Watch(())
}

impl Watch {
    /// La mémoire du processus au plus haut depuis [`watch`], en octets ; `None` si elle ne se mesure pas ici.
    pub fn peak(&self) -> Option<u64> {
        if !running().reset {
            return None;
        }
        high_water(&fs::read_to_string(STATUS).ok()?)
    }
}

impl Drop for Watch {
    fn drop(&mut self) {
        running().works -= 1;
    }
}

/// Rien ne panique sous ce verrou : empoisonné, il se lit quand même.
fn running() -> MutexGuard<'static, Running> {
    RUNNING.lock().unwrap_or_else(PoisonError::into_inner)
}

/// `VmHWM:     65432 kB`, en octets.
fn high_water(status: &str) -> Option<u64> {
    let line = status.lines().find_map(|line| line.strip_prefix("VmHWM:"))?;
    let kibibytes: u64 = line.trim().strip_suffix(" kB")?.parse().ok()?;

    Some(kibibytes * 1024)
}

#[cfg(test)]
mod tests {
    use super::*;

    const MIB: usize = 1024 * 1024;

    #[test]
    fn le_pic_se_lit_en_octets_et_son_absence_se_dit() {
        assert_eq!(
            high_water("VmPeak:\t 9 kB\nVmHWM:\t    1234 kB\nVmRSS:\t 7 kB\n"),
            Some(1_263_616)
        );
        assert_eq!(high_water("VmPeak:\t 9 kB\n"), None);
        assert_eq!(high_water("VmHWM:\t beaucoup\n"), None);
    }

    /// Un seul test pour les trois lectures : le pic est celui du processus, que les tests se partagent.
    #[cfg(target_os = "linux")]
    #[test]
    fn un_petit_travail_apres_un_gros_ne_rend_pas_le_pic_du_gros() {
        let taken = |mebibytes: usize| std::hint::black_box(vec![1_u8; mebibytes * MIB]).len();
        let big = watch();
        taken(256);
        let peak = big.peak().unwrap();
        assert!(peak >= (256 * MIB) as u64);

        // Un voisin commencé pendant ce travail ne lui retire rien, et peut rendre plus que le sien.
        let beside = watch();
        assert!(big.peak().unwrap() >= peak && beside.peak().unwrap() >= peak);
        drop((big, beside));

        let small = watch();
        taken(1);
        assert!(small.peak().unwrap() < peak / 2);
    }
}
