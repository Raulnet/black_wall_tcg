//! Ce que le comportement `mcts` répond (cyberpunk E15/3.1) : l'action que [la recherche](crate::search::mcts) a le plus
//! essayée, retraduite en identités, et ce que ses tirages ont donné à chacune.
//!
//! **Il ne lit que la vue de son siège et les deux listes** (ADR 0896) : l'état ne sert qu'à bâtir l'une et les autres.
//!
//! <a id="la-graine"></a>
//! **La graine d'une recherche** est une source de hasard de plus, comme le tirage de `random` : une fonction pure de la graine
//! de la partie et de ce que le siège lit, `sha256("search:{graine}:{entrée écrite}")`, dont les huit premiers octets font un
//! entier. Elle change donc à chaque décision, puisque la vue change ; elle ne dépend d'aucune carte cachée ; rien ne
//! s'écrit dans l'état et aucun compteur de `randomDraws` ne bouge.

use sha2::{Digest, Sha256};

use super::{PolicyAnswer, PolicyError, Score, error};
use crate::deck;
use crate::referee::Guard;
use crate::request::Offer;
use crate::search::{self, SearchInput, SearchSettings};
use crate::state::GameState;
use crate::turn;
use crate::view::Reading;
use crate::whole_game::Interrupted;

/// Une partie sans graine est refusée, comme par `random` : ses réponses sont déclarées (ADR 0665).
pub(super) fn answer(state: &GameState, offer: &Offer, settings: SearchSettings) -> Result<PolicyAnswer, PolicyError> {
    if let [only] = offer.actions() {
        return Ok(PolicyAnswer::only_legal_action(only.id()));
    }
    let game = state.seed.ok_or_else(|| {
        error("The behaviour `mcts` draws from the seed of the game, and this game has none (ADR 0665).".to_owned())
    })?;
    let book = turn::cards().ok_or_else(|| stopped(Guard::unreadable_cards()))?;
    let [first, second] = deck::of_state(state, book).map_err(stopped)?;
    let reading = Reading::of(state, book, Some(offer.request().seat), Some(offer)).map_err(stopped)?;
    let input = SearchInput::of(&reading, [&first, &second]).map_err(stopped)?;
    let decision = search::decide(&input, settings, seed(game, &input)).map_err(|why| match why {
        Interrupted::Guard(guard) => stopped(guard),
        Interrupted::Defect(message) => error(message),
    })?;
    let scores = decision.tried.iter().map(|tried| Score {
        action_id: reading.unmask(tried.action.id()),
        count: tried.count,
    });

    Ok(PolicyAnswer::searched(
        &reading.unmask(decision.action().id()),
        settings.playouts,
        scores.collect(),
        decision.unfinished,
    ))
}

/// [La graine d'une recherche](self#la-graine).
pub fn seed(game: i64, input: &SearchInput<'_>) -> i64 {
    let digest = Sha256::digest(format!("search:{game}:{}", input.write()));
    let high: [u8; 8] = digest[..8].try_into().expect("un SHA-256 a 32 octets");

    i64::from_be_bytes(high)
}

fn stopped(guard: Guard) -> PolicyError {
    error(format!("The behaviour `mcts` cannot search: {guard}"))
}
