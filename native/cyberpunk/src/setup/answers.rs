//! `SetupAnswers::consequence()` : ce qu'une réponse ACCEPTÉE de la mise en place fait à l'état, et rien de plus — ni
//! hasard, ni pas imposé : ceux-là suivent (`next`). Le fait est légal : l'arbitre l'a jugé contre l'offre de l'état.

use crate::fact::Fact;
use crate::referee::NotPorted;
use crate::request::ActionKind;
use crate::state::{GameState, PendingRequest, RequestKind};

/// - `go_first` / `go_second` (7.5.2) — le premier joueur est fixé ; personne n'est demandé jusqu'aux mains de départ.
/// - `keep_hand` (7.9.2) — celui du premier joueur demande le second joueur ; celui du second clôt les questions.
/// - `use_mulligan` (7.9.3.1, 7.9.3.2) — toute la main de départ retourne au SOMMET du deck, dans son ordre, et
///   personne n'est demandé : le mélange et les six nouvelles cartes sont le pas imposé suivant (`mulligan_redraw`).
///   C'est cette main rendue qui dit à ce pas de qui est le mulligan : l'état ne garde aucune marque (fiche 1.2).
///
/// Une réponse d'une autre demande ne passe jamais ici en PHP (un `LogicException`) ; ici elle est « non portée »,
/// l'arbitre ne l'envoyant pas.
pub fn consequence(state: &GameState, fact: &Fact) -> Result<GameState, NotPorted> {
    let seat = fact.seat();
    // `$state->with…(…)` : une copie modifiée, l'état reçu restant intact.
    let mut after = state.clone();
    match fact.option() {
        ActionKind::GoFirst => after.first_player = Some(seat),
        ActionKind::GoSecond => after.first_player = Some(1 - seat),
        ActionKind::UseMulligan => {
            // `[...hand, ...deck]` : la main d'abord, donc sur le sommet.
            let zones = &mut after.seats[usize::from(seat == 1)].zones;
            let hand = std::mem::take(&mut zones.hand);
            zones.deck.splice(0..0, hand);
        }
        ActionKind::KeepHand => {}
        other => {
            return Err(NotPorted::new(format!(
                "la conséquence de `{}`, qui ne répond à aucune demande de la mise en place",
                other.as_str()
            )));
        }
    }
    // `keep_hand` du premier joueur demande le second (7.9.2) ; toute autre réponse de la mise en place ferme la demande.
    let asks_second = fact.option() == ActionKind::KeepHand && Some(seat) == state.first_player;
    after.request = asks_second.then_some(PendingRequest {
        seat: 1 - seat,
        kind: RequestKind::Mulligan,
    });

    Ok(after)
}
