//! `Turn/OvertimeWin.php` (fiche 3.16) : la victoire d'overtime — 1.11, « *in overtime, if you have seven (7) or more
//! Gig dice in the friendly Gig area at any point, you immediately win the game* », et 1.13, aussitôt, même au milieu
//! d'une action ou de la résolution d'un effet. Lu là où un dé change de Gig area : le vol d'une attaque
//! ([`super::steal`], fiche 3.15) et, après chaque instruction qu'un effet résout, l'exécuteur (`Effect\Executor`,
//! fiches 3.18 et suivantes). Hors overtime rien n'est vérifié ici : 1.10 attend la Start Phase
//! ([`super::start`], fiche 3.3).
//!
//! Deux sièges ne peuvent pas tenir sept dés à eux deux (douze dés en jeu) : 1.13.1 n'a pas d'égalité à lire ici.

use crate::state::{GameEnd, GameResult, GameState};

/// 1.10, 1.11 : sept dés de Gig ou plus dans la Gig area amie.
pub const WINNING_GIGS: usize = 7;

/// `OvertimeWin::winner()` : le siège qui gagne en overtime maintenant, `None` quand aucun ne gagne (pas d'overtime,
/// ou la partie déjà finie).
pub fn winner(state: &GameState) -> Option<i64> {
    if !state.overtime || state.result.is_some() {
        return None;
    }
    state
        .seats
        .iter()
        .find(|seat| seat.zones.gig.len() >= WINNING_GIGS)
        .map(|seat| seat.seat)
}

/// `OvertimeWin::checked()` : l'état avec son résultat écrit quand un siège gagne en overtime, sa demande fermée
/// (1.17) ; tel quel sinon.
pub fn checked(state: GameState) -> GameState {
    let Some(winner) = winner(&state) else {
        return state;
    };
    let mut state = state;
    state.request = None;
    state.result = Some(GameResult {
        winner: Some(winner),
        cause: GameEnd::Overtime,
    });
    state
}

#[cfg(test)]
mod tests {
    use super::{checked, winner};
    use crate::state::{self, CURRENT, DieShape, GameEnd, GameResult, GameState, GigDie, PendingRequest, RequestKind};

    /// L'état suivi du premier tour, relu par le contrat d'état.
    fn base() -> GameState {
        let path = concat!(env!("CARGO_MANIFEST_DIR"), "/tests/states/setup-first-turn.json");
        let payload = std::fs::read_to_string(path).unwrap();
        state::read(CURRENT, &payload).unwrap()
    }

    /// `count` dés de Gig au siège `seat`, repris de sa Fixer area (six dés suivis) puis complétés.
    fn with_gigs(state: &mut GameState, seat: usize, count: usize) {
        let mut dice: Vec<GigDie> = state.seats[seat].zones.fixer.iter().take(count).cloned().collect();
        while dice.len() < count {
            dice.push(GigDie {
                owner: seat as i64,
                shape: DieShape::D20,
                value: 20,
            });
        }
        state.seats[seat].zones.gig = dice;
    }

    #[test]
    fn hors_overtime_rien_n_est_verifie() {
        let mut state = base();
        with_gigs(&mut state, 0, 7);
        assert_eq!(winner(&state), None);
        assert_eq!(checked(state.clone()), state);
    }

    #[test]
    fn six_gigs_ne_gagnent_pas() {
        let mut state = base();
        state.overtime = true;
        with_gigs(&mut state, 0, 6);
        assert_eq!(winner(&state), None);
        assert_eq!(checked(state.clone()), state);
    }

    #[test]
    fn sept_gigs_en_overtime_gagnent_aussitot() {
        let mut state = base();
        state.overtime = true;
        state.request = Some(PendingRequest {
            seat: 1,
            kind: RequestKind::MainPhase,
        });
        with_gigs(&mut state, 0, 7);
        assert_eq!(winner(&state), Some(0));
        let after = checked(state);
        assert_eq!(after.request, None);
        let result = after.result.unwrap();
        assert_eq!(result.winner, Some(0));
        assert_eq!(result.cause, GameEnd::Overtime);
    }

    #[test]
    fn une_partie_deja_finie_ne_gagne_pas_une_seconde_fois() {
        let mut state = base();
        state.overtime = true;
        with_gigs(&mut state, 0, 7);
        state.result = Some(GameResult {
            winner: Some(1),
            cause: GameEnd::Concession,
        });
        assert_eq!(winner(&state), None);
        assert_eq!(checked(state.clone()), state);
    }

    #[test]
    fn le_premier_siege_de_la_boucle_gagne() {
        // Les douze dés en jeu interdisent deux sièges à sept dés en partie ; dans un état écrit à la main, le PHP
        // rend le premier siège de sa boucle — le Rust le même.
        let mut state = base();
        state.overtime = true;
        with_gigs(&mut state, 0, 7);
        with_gigs(&mut state, 1, 7);
        assert_eq!(winner(&state), Some(0));
    }
}
