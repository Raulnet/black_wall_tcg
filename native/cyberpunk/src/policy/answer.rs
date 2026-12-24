//! `PolicyAnswer` — ce qu'un siège CPU répond : l'identifiant d'une action de l'offre, et le nom de CE QUI a répondu —
//! la valeur que la fiche 4.2 écrit dans `session_decisions.decided_by`.
//!
//! **Une demande à une seule action légale n'est pas une décision** (ADR 0663) : sa réponse dit `only_legal_action`,
//! jamais le nom d'une politique, pour qu'une mesure ne compte jamais un aveu là où rien n'a été choisi.

use super::PolicyName;

/// La valeur de `decided_by` quand l'offre ne tenait qu'une action.
pub const ONLY_LEGAL_ACTION: &str = "only_legal_action";

/// La valeur de `decided_by` quand `random` a tiré, quelle que soit la demande — `PolicyAnswer::RANDOM_LEGAL_ACTION`.
pub const RANDOM_LEGAL_ACTION: &str = "random_legal_action";

#[derive(Debug, Clone, PartialEq, Eq)]
pub struct PolicyAnswer {
    pub action_id: String,
    pub decided_by: String,
}

impl PolicyAnswer {
    /// Une politique a choisi parmi deux actions ou plus — `PolicyAnswer::decided()`.
    pub fn decided(policy: PolicyName, action_id: &str) -> PolicyAnswer {
        PolicyAnswer {
            action_id: action_id.to_owned(),
            decided_by: policy.as_str().to_owned(),
        }
    }

    /// `random` a tiré parmi deux actions ou plus — `PolicyAnswer::drawn()`.
    pub fn drawn(action_id: &str) -> PolicyAnswer {
        PolicyAnswer {
            action_id: action_id.to_owned(),
            decided_by: RANDOM_LEGAL_ACTION.to_owned(),
        }
    }

    /// L'offre ne tenait qu'une action : rien n'a été décidé — `PolicyAnswer::onlyLegalAction()`.
    pub fn only_legal_action(action_id: &str) -> PolicyAnswer {
        PolicyAnswer {
            action_id: action_id.to_owned(),
            decided_by: ONLY_LEGAL_ACTION.to_owned(),
        }
    }

    /// Si une politique a décidé, ou `random` tiré — `false` quand l'offre ne laissait aucun choix — `PolicyAnswer::isDecision()`.
    pub fn is_decision(&self) -> bool {
        self.decided_by != ONLY_LEGAL_ACTION
    }
}
