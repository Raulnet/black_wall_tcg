//! `FirstServed` — la première action dans L'ORDRE QUE LE MOTEUR SERT (ADR 0698) : une demande d'effet garde l'ordre
//! que ses règles écrivent, et cet ordre fait partie du contrat de la demande. Trois politiques le suivent :
//!
//! - `first_targets` — à `choose_targets` (10.31.2) : la première sélection servie, la plus grande, des premiers
//!   candidats dans leur ordre écrit — autant de cibles que demandé ; `choose_no_target` est servi en dernier ;
//! - `first_option` — à `choose_option` (10.31) : l'option imprimée en premier, `o0`, ou le premier type de carte
//!   servi ;
//! - `first_arrived_effect` — à `order_effects` (10.12) : l'effet en attente arrivé en premier ;
//! - `first_met_replacement` — à `order_replacements` (10.28.1, 10.28.2, E8/2.23.4) : le remplacement rencontré en
//!   premier, dans l'ordre des zones où le moteur les lit — le même ordre d'arrivée, pour les remplacements.
//!
//! **Ici, et ici seulement, la place dans l'offre EST l'ordre** : l'offre de la mise en place et du tour est triée par
//! identifiant, un ordre qui ne signifie rien (`FirstDie`, `SellCallPlayActivateAttackPass`) ; l'offre d'un effet ne
//! l'est pas. Une offre qui n'est pas servie dans un ordre écrit lève — la politique ne prend pas le premier
//! identifiant pour un choix.

use super::{PolicyAnswer, PolicyError, PolicyName, SeatPolicy, error, ordered};
use crate::request::Offer;

#[derive(Debug)]
pub struct FirstServed {
    name: PolicyName,
}

impl FirstServed {
    /// Refuse un nom qui ne suit pas l'ordre servi — le `LogicException` du constructeur PHP.
    pub fn new(name: PolicyName) -> Result<FirstServed, PolicyError> {
        let served = [
            PolicyName::FirstTargets,
            PolicyName::FirstOption,
            PolicyName::FirstArrivedEffect,
            PolicyName::FirstMetReplacement,
        ];
        if !served.contains(&name) {
            return Err(error(format!(
                "The policy `{}` does not take the first served.",
                name.as_str()
            )));
        }
        Ok(FirstServed { name })
    }
}

impl SeatPolicy for FirstServed {
    fn name(&self) -> PolicyName {
        self.name
    }

    fn choose(&self, offer: &Offer) -> Result<PolicyAnswer, PolicyError> {
        ordered::check(self.name, offer)?;
        if !offer.served() {
            return Err(error(format!(
                "The policy `{}` takes the first served, and the `{}` offer is not served in a written order.",
                self.name.as_str(),
                offer.request().kind.as_str()
            )));
        }
        let Some(first) = offer.actions().first() else {
            return Err(ordered::none(self.name, offer));
        };
        Ok(PolicyAnswer::decided(self.name, first.id()))
    }
}
