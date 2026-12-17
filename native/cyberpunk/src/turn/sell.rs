//! `Turn\SellForTurn::consequence()` (fiche 3.6) : la conséquence de `sell_for_turn` — 8.11, 11.12.
//!
//! La carte révélée quitte la main et entre à l'Eddies area PRÊTE (11.12.1.1) et FACE VISIBLE (ADR 0667, et non face
//! cachée comme l'imprime 11.12.1.1), dernière de sa liste ; `soldThisTurn` la retient (8.11.1) — c'est par elle que
//! le paiement la fait payer en dernier (ADR 0761) et que `reset_turn_actions` la retourne à la fin du tour. Rien n'est
//! payé, aucun évènement n'est émis (aucune carte n'entend une vente : le PHP ne crée aucune `Occurrence` ici), et la
//! demande `main_phase` reste ouverte, telle quelle.

use super::index;
use crate::state::{GameState, Readiness};

/// L'état après la vente de la carte `card_id` par le siège `seat`, ou `None` si elle n'est pas dans sa main (le PHP
/// lève : l'offre ne nomme qu'une carte de la main, et le jugement l'a vérifié).
pub(crate) fn consequence(state: &GameState, seat: i64, card_id: &str) -> Option<GameState> {
    let mut after = state.clone();
    let owner = &mut after.seats[index(seat)];
    let at = owner.zones.hand.iter().position(|card| card.id == card_id)?;
    // `array_filter` sur l'identité, puis `withFaceUp(true)->withReadiness(Ready)`.
    let mut sold = owner.zones.hand.remove(at);
    owner.zones.hand.retain(|card| card.id != card_id);
    sold.face_up = true;
    sold.state = Some(Readiness::Ready);
    owner.zones.eddies.push(sold);
    // `withTurnActions($cardId, $owner->calledThisTurn)`.
    owner.sold_this_turn = Some(card_id.to_owned());

    Some(after)
}
