//! `SetupAnswers::consequence()` : ce qu'une réponse ACCEPTÉE de la mise en place fait à l'état, et rien de plus — ni
//! hasard, ni pas imposé : ceux-là suivent (`next`). Le fait est légal : l'arbitre l'a jugé contre l'offre de l'état.

use crate::fact::Fact;
use crate::referee::NotPorted;
use crate::request::ActionKind;
use crate::state::GameState;

/// - `go_first` / `go_second` (7.5.2) — le premier joueur est fixé ; personne n'est demandé jusqu'aux mains de départ.
/// - `keep_hand`, `use_mulligan` (7.9.2, 7.9.3) — fiche 3.2 : « non porté ».
///
/// Une réponse d'une autre demande ne passe jamais ici en PHP (un `LogicException`) ; ici elle est « non portée »
/// aussi, l'arbitre ne l'envoyant pas.
pub fn consequence(state: &GameState, fact: &Fact) -> Result<GameState, NotPorted> {
    let seat = fact.seat();
    let first = match fact.option() {
        ActionKind::GoFirst => seat,
        ActionKind::GoSecond => 1 - seat,
        other => {
            return Err(NotPorted::new(format!(
                "la conséquence de `{}` (fiche 3.2)",
                other.as_str()
            )));
        }
    };
    // `$state->withFirstPlayer($first)->withRequest(null)` : une copie modifiée, l'état reçu restant intact.
    let mut after = state.clone();
    after.first_player = Some(first);
    after.request = None;

    Ok(after)
}
