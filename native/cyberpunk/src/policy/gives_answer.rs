//! `GivesAnswer` — l'aveu qui rend toujours la même réponse — `go_first` (7.5.2) ou `keep_hand` (7.9.2), ADR 0663, et
//! `end_react_step` (9.12) : `baseline` ne réagit jamais (ADR 0693).
//!
//! **Il choisit par le GENRE de l'action, jamais par sa place** : l'offre est triée par identifiant, un ordre qui ne
//! signifie rien, donc la première action n'est pas une préférence. Aucun seuil, aucun nombre, aucune lecture de la
//! main : la réponse est celle que son nom dit.
//!
//! Une offre d'une autre demande, ou une offre qui ne tient pas la réponse, est un défaut de l'appelant et lève — la
//! politique ne se rabat pas sur une autre action.

use super::{PolicyAnswer, PolicyError, PolicyName, SeatPolicy, error};
use crate::request::{ActionKind, Offer};

#[derive(Debug)]
pub struct GivesAnswer {
    name: PolicyName,
    answer: ActionKind,
}

impl GivesAnswer {
    /// Le constructeur PHP refuse un nom qui suit un ordre — il donne plus d'une réponse.
    pub fn new(name: PolicyName) -> Result<GivesAnswer, PolicyError> {
        let answer = name.gives().ok_or_else(|| {
            error(format!(
                "The policy `{}` follows an order: it gives more than one answer.",
                name.as_str()
            ))
        })?;
        Ok(GivesAnswer { name, answer })
    }
}

impl SeatPolicy for GivesAnswer {
    fn name(&self) -> PolicyName {
        self.name
    }

    fn choose(&self, offer: &Offer) -> Result<PolicyAnswer, PolicyError> {
        if offer.request().kind != self.name.answers() {
            return Err(error(format!(
                "The policy `{}` answers a `{}` request, not `{}`.",
                self.name.as_str(),
                self.name.answers().as_str(),
                offer.request().kind.as_str()
            )));
        }
        for action in offer.actions() {
            if action.kind() == self.answer {
                return Ok(PolicyAnswer::decided(self.name, action.id()));
            }
        }
        Err(error(format!(
            "The policy `{}` finds no `{}` action in the `{}` offer.",
            self.name.as_str(),
            self.answer.as_str(),
            offer.request().kind.as_str()
        )))
    }
}
