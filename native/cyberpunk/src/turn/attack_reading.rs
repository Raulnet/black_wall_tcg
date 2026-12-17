//! `Turn\AttackReading::left()` (9.13, E11/2.2.2) : une attaque dont l'attaquant, ou l'Unit qui défend, a quitté le
//! terrain prend fin aussitôt, quel que soit son pas. L'arbitre PHP l'applique après chaque pas et chaque réponse
//! (`Referee::kept()`) ; le reste d'`AttackReading` (ce qu'une attaque lit des cartes) arrive avec l'attaque (3.12).

use crate::invariants::zone_of;
use crate::state::GameState;

/// L'état sans son attaque quand l'une de ses cartes a quitté le terrain ; l'état tel quel sinon (aucune attaque, ou
/// aucun siège actif).
pub fn left(mut state: GameState) -> GameState {
    let (Some(attack), Some(active)) = (&state.attack, state.active_seat) else {
        return state;
    };
    let on_field = |seat: i64, id: &str| zone_of(&state.seats[usize::from(seat == 1)], id) == Some("field");
    let gone = !on_field(active, &attack.attacker)
        || attack
            .target
            .as_deref()
            .is_some_and(|target| !on_field(1 - active, target));
    if gone {
        state.attack = None;
    }

    state
}
