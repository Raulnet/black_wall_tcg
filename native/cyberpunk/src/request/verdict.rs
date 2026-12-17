//! `ActionVerdict` — la réponse à « ce siège peut-il faire cela maintenant ? » : acceptée avec l'action de l'offre, ou
//! refusée avec la règle qui refuse et la raison, mot pour mot.
//!
//! En PHP, une classe à trois champs nullables dont deux combinaisons seulement existent ; en Rust, un `enum` à deux
//! variantes qui portent leurs données : la combinaison impossible ne s'écrit pas.

use super::LegalAction;

#[derive(Debug, Clone, PartialEq, Eq)]
pub enum ActionVerdict {
    /// `ActionVerdict::accept($action)`.
    Accepted(LegalAction),
    /// `ActionVerdict::refuse($rule, $reason)`.
    Refused { rule: String, reason: String },
}

impl ActionVerdict {
    pub fn accept(action: LegalAction) -> ActionVerdict {
        ActionVerdict::Accepted(action)
    }

    pub fn refuse(rule: &str, reason: String) -> ActionVerdict {
        ActionVerdict::Refused {
            rule: rule.to_owned(),
            reason,
        }
    }

    /// Le refus de `Referee::answer()` quand AUCUNE demande n'est ouverte (pas d'offre) : 7.4 pendant la mise en place
    /// (tour 0, ses pas viennent dans l'ordre listé), 8.1 ensuite — une partie finie comprise. Ce n'est pas une règle
    /// d'action : seul le tour de l'état en décide.
    pub fn nothing_asked(turn: i64, seat: i64, action_id: &str) -> ActionVerdict {
        ActionVerdict::refuse(
            if turn == 0 { "7.4" } else { "8.1" },
            format!("No seat is asked anything: \"{action_id}\" from seat {seat} answers nothing."),
        )
    }

    /// `isAccepted()`.
    pub fn is_accepted(&self) -> bool {
        matches!(self, ActionVerdict::Accepted(_))
    }

    /// `$verdict->action` : l'action de l'offre, `None` pour un refus.
    pub fn action(&self) -> Option<&LegalAction> {
        match self {
            ActionVerdict::Accepted(action) => Some(action),
            ActionVerdict::Refused { .. } => None,
        }
    }

    /// `$verdict->rule` : `None` pour une action acceptée.
    pub fn rule(&self) -> Option<&str> {
        match self {
            ActionVerdict::Accepted(_) => None,
            ActionVerdict::Refused { rule, .. } => Some(rule),
        }
    }

    /// `$verdict->reason` : `None` pour une action acceptée.
    pub fn reason(&self) -> Option<&str> {
        match self {
            ActionVerdict::Accepted(_) => None,
            ActionVerdict::Refused { reason, .. } => Some(reason),
        }
    }
}
