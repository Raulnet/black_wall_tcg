//! `RandomLegalAction` — ce que le comportement `random` répond à TOUTE demande (cyberpunk E12/2.3, ADR 0898) : une action
//! légale de l'offre, toutes de même chance. Aucune préférence : il joue ce que `baseline` ne joue jamais — bloquer,
//! réagir, refuser un effet, prendre un mulligan.
//!
//! **Son hasard est le sien, jamais celui de la partie** : le tirage est une fonction pure de la graine et de l'état où la
//! demande est posée — `sha256("random:{seed}:{sha256 du JSON de l'état}")`, dont les 32 octets bruts amorcent le même
//! générateur que `SeededChance`, qui tire la place de l'action dans l'offre. Le préfixe sépare les deux : un tirage de
//! la partie hache `{seed}:{source}:{rank}`. Rien ne s'écrit dans l'état et aucun compteur de `randomDraws` ne bouge.
//!
//! **La seule politique qui reçoit l'état** (ADR 0065) : elle le hache entier et n'en lit que la graine.

use sha2::{Digest, Sha256};

use super::{PolicyAnswer, PolicyError, error};
use crate::chance::{Randomizer, Xoshiro256StarStar};
use crate::request::Offer;
use crate::state::{GameState, to_php_json};

/// `RandomLegalAction::answer()` ; une partie sans graine est refusée, ses réponses sont déclarées (ADR 0665).
pub(super) fn answer(state: &GameState, offer: &Offer) -> Result<PolicyAnswer, PolicyError> {
    let actions = offer.actions();
    if let [only] = actions {
        return Ok(PolicyAnswer::only_legal_action(only.id()));
    }
    let seed = state.seed.ok_or_else(|| {
        error("The behaviour `random` draws from the seed of the game, and this game has none (ADR 0665).".to_owned())
    })?;
    let print: String = Sha256::digest(to_php_json(state))
        .iter()
        .map(|byte| format!("{byte:02x}"))
        .collect();
    let key: [u8; 32] = Sha256::digest(format!("random:{seed}:{print}")).into();
    let place = random_place(actions.len(), &mut Randomizer::new(Xoshiro256StarStar::from_seed(key)))
        .map_err(|message| error(message.to_owned()))?;

    Ok(PolicyAnswer::drawn(actions[place].id()))
}

/// Une place parmi `count`, au moins une, toutes de même chance. La recherche joue la fin de ses tirages par elle, avec un
/// hasard à elle ([`crate::search::mcts`]).
pub(crate) fn random_place(count: usize, chance: &mut Randomizer) -> Result<usize, &'static str> {
    let last = i64::try_from(count - 1).expect("une offre tient dans un i64");
    let place = chance.get_int(0, last)?;

    Ok(usize::try_from(place).expect("le tirage est entre 0 et la dernière place"))
}
