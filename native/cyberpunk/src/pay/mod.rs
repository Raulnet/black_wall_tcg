//! Le paiement (cyberpunk E11/2.4) : ce qu'un siège peut payer et comment il paie — la première RÈGLE portée en Rust.
//!
//! Porté du moteur PHP retiré, deux classes de `Game/` que ce module recopie sans rien changer à leur lecture des règles :
//!
//! - `Request\Turn\Payment` → [`Payment`] : les €$ payables (11.11.1), les cartes qui paient dans l'ordre où elles
//!   paient, et le refus d'un coût qui ne se paie pas en entier (11.1.2) ;
//! - `Turn\Pay` → [`spend`] : le geste, dépenser autant de cartes que le coût, tout ou rien ;
//! - `Card\CharacteristicsReader` → [`SellTags`] : ce que le paiement lit d'une carte, sa Sell Tag (5.7.2.2, 3.12.2),
//!   et rien d'autre.
//!
//! **Une fonction pure, branchée par personne encore.** Un paiement n'est jamais une réponse à lui seul : c'est un
//! morceau de la conséquence d'une action (appeler une Legend, jouer une carte, activer un effet) ou d'une instruction
//! `pay`. Les fiches 3.x qui portent ces actions appelleront [`spend`] ; le coût, lui, est calculé AVANT par l'appelant
//! (les effets qui le modifient, `ProgramCost`, `ActivationCost`, `GoSoloRules::cost()`) et arrive ici en donnée,
//! exactement comme en PHP.

mod payment;
mod spend;

pub use payment::Payment;
pub use spend::{Spent, pay, spend};

use crate::cards::{CardBook, CardName};

/// Ce que le paiement lit d'une carte : sa Sell Tag. En PHP, `Payment` reçoit un `CharacteristicsReader` (une
/// interface) et n'en lit que `->sellTag` ; un `trait` Rust est l'équivalent d'une interface PHP. Le moteur le lit des
/// cartes suivies ([`CardBook`]) ; un test le lit d'un vecteur écrit par le PHP, comme `SlugCharacteristics` des tests
/// PHP lit le slug.
pub trait SellTags {
    /// La Sell Tag de la carte ; `Err` avec le message du lecteur quand il ne sait pas décrire la carte (le PHP lève).
    fn sell_tag(&self, card: &CardName) -> Result<bool, String>;
}

impl SellTags for CardBook {
    fn sell_tag(&self, card: &CardName) -> Result<bool, String> {
        let known = self
            .card_of(card)
            .ok_or_else(|| format!("No card {card} in the tracked corpus."))?;
        Ok(known.characteristics().map_err(str::to_owned)?.sell_tag)
    }
}
