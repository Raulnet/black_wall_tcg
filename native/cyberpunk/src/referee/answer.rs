//! `Engine\Answer` : ce que la réponse d'un siège rend — le verdict de l'offre, et, acceptée, le fait qu'elle laisse
//! et l'état que sa conséquence laisse, AVANT les pas imposés qui suivent. Refusée, pas de fait, l'état reçu tel quel.
//!
//! Écrite comme la route `answer` la rend (`document/engine/http.md#answer`) : `{"fact", "paid", "skipped",
//! "state"}` pour une réponse acceptée ; un refus est la forme `422 refusal` de la route, écrite par elle.

use serde::Serialize;

use super::step_taken::Versioned;
use crate::fact::{Fact, FactPayload};
use crate::request::ActionVerdict;
use crate::state::{GameState, to_php_json};

#[derive(Debug, Clone, PartialEq)]
pub struct Answer {
    pub verdict: ActionVerdict,
    pub fact: Option<Fact>,
    pub state: GameState,
    /// `$paid` : les identités dépensées pour payer, dans l'ordre (`Pay::spend()`). Ni une réponse de la mise en place,
    /// ni `roll_gig`, ni `pass_turn`, ni `sell_for_turn` ne paie ; `play_unit` (fiche 3.7), `play_gear` (fiche 3.8) et
    /// `call_legend` (fiche 3.10) le remplissent.
    pub paid: Vec<String>,
}

#[derive(Serialize)]
struct AnsweredPayload<'a> {
    fact: FactPayload<'a>,
    paid: &'a [String],
    /// `$skipped` : aucune réponse de la mise en place ne saute d'effet (voir `StepTaken`) ; `roll_gig` n'est servie
    /// que quand aucune carte n'entend le jet (`turn::heard`), donc sans rien sauter ; `play_unit`, `play_gear`
    /// (`turn::play`) et `call_legend` (`turn::call`) que quand rien ne serait sauté.
    skipped: [(); 0],
    state: Versioned<'a>,
}

impl Answer {
    pub(super) fn refused(verdict: ActionVerdict, state: GameState) -> Answer {
        Answer {
            verdict,
            fact: None,
            state,
            paid: Vec::new(),
        }
    }

    pub(super) fn accepted(verdict: ActionVerdict, fact: Fact, state: GameState) -> Answer {
        Answer {
            verdict,
            fact: Some(fact),
            state,
            paid: Vec::new(),
        }
    }

    /// `json_encode()` du `result` d'`answer`, à l'octet ; `None` pour une réponse refusée, qui n'a pas de `result`.
    pub fn write(&self) -> Option<String> {
        let fact = self.fact.as_ref()?;

        Some(to_php_json(&AnsweredPayload {
            fact: fact.payload(),
            paid: &self.paid,
            skipped: [],
            state: Versioned::of(&self.state),
        }))
    }
}
