//! `HighestNumber` — `highest_number`, la réponse de `baseline` à `choose_number` (10.31.3) : le PLUS GRAND nombre
//! offert, lu de sa désignation (`n3`, `n-1`, `Designation::indexOf('n', …)`), jamais de sa place. « Jusqu'à N » se
//! choisit à N (ADR 0698).
//!
//! **« À N » est `n{N}` pour un ajustement aussi** : l'offre d'un ajustement (6.4) est signée, `n{N}`, `n-{N}`, …,
//! `n0`, et N en est la plus grande valeur — la borne que le « by up to N » imprimé nomme. C'est aussi le premier
//! nombre que le moteur sert : le plus grand et le premier s'accordent sur toute offre que le moteur construit ; la
//! politique lit la valeur pour ne pas dépendre de cet accord.

use super::{PolicyAnswer, PolicyError, PolicyName, RankKey, SeatPolicy, ordered};
use crate::request::{ActionKind, Offer, designation};

#[derive(Debug)]
pub struct HighestNumber;

impl SeatPolicy for HighestNumber {
    fn name(&self) -> PolicyName {
        PolicyName::HighestNumber
    }

    fn choose(&self, offer: &Offer) -> Result<PolicyAnswer, PolicyError> {
        let name = self.name();
        ordered::check(name, offer)?;
        let numbers: Vec<_> = offer
            .actions()
            .iter()
            .filter(|action| {
                action.kind() == ActionKind::ChooseNumber
                    && action
                        .designates()
                        .first()
                        .and_then(|d| designation::index_of("n", d))
                        .is_some()
            })
            .cloned()
            .collect();
        let first = ordered::first(&numbers, |action| {
            let value = action
                .designates()
                .first()
                .and_then(|d| designation::index_of("n", d))
                .unwrap_or(0);
            vec![RankKey::Int(-value)]
        });
        match first {
            None => Err(ordered::none(name, offer)),
            Some(action) => Ok(PolicyAnswer::decided(name, action.id())),
        }
    }
}
