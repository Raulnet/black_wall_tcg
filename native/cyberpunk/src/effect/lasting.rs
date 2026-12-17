//! `Effect\Lasting::kept()` (E8/2.15, ancre `une-piece-partie`) : **une carte qui quitte le terrain et le Legends area
//! n'est plus modifiée**. Elle est retirée de chaque effet à durée qui la nommait, et un effet qui ne nomme plus aucune
//! carte prend fin. Une carte tenue par ses seuls effets (un Program en résolution, 4.14.2, `HeldCards`) n'est pas
//! partie. L'arbitre PHP l'applique après chaque pas et chaque réponse (`Referee::kept()`), et le Rust de même.
//!
//! Le reste de `Lasting` (les durées qui finissent, `ended()`, `attacked()`, `fought()`) est la fiche 3.25.

use crate::invariants::{held_cards, zone_of};
use crate::state::GameState;

/// L'état dont chaque effet à durée ne nomme plus que des cartes en jeu ou tenues ; l'état tel quel quand aucune
/// n'est partie — le PHP rend alors le MÊME objet, et l'écriture est donc la même.
pub fn kept(mut state: GameState) -> GameState {
    if state.effects.lasting.is_empty() {
        return state;
    }
    let held: Vec<String> = held_cards(&state).into_iter().map(|card| card.id).collect();
    let in_play = |id: &str| {
        state
            .seats
            .iter()
            .any(|seat| matches!(zone_of(seat, id), Some("field") | Some("legends")))
    };
    let kept_cards: Vec<Vec<String>> = state
        .effects
        .lasting
        .iter()
        .map(|effect| {
            let still = |id: &&String| in_play(id) || held.contains(id);
            effect.cards.iter().filter(still).cloned().collect()
        })
        .collect();

    // Un effet dont toutes les cartes sont parties prend fin ; un effet qui n'en nommait aucune (`cards: []`) reste.
    let lasting = std::mem::take(&mut state.effects.lasting);
    state.effects.lasting = lasting
        .into_iter()
        .zip(kept_cards)
        .filter_map(|(mut effect, cards)| {
            if cards == effect.cards {
                return Some(effect);
            }
            effect.cards = cards;
            (!effect.cards.is_empty()).then_some(effect)
        })
        .collect();

    state
}
