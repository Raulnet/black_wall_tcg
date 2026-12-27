//! `PolicyAnswer` — ce qu'un siège CPU répond : l'identifiant d'une action de l'offre, et le nom de CE QUI a répondu —
//! la valeur que la fiche 4.2 écrit dans `session_decisions.decided_by`.
//!
//! **Une demande à une seule action légale n'est pas une décision** (ADR 0663) : sa réponse dit `only_legal_action`,
//! jamais le nom d'une politique, pour qu'une mesure ne compte jamais un aveu là où rien n'a été choisi.

use std::num::NonZeroU32;

use super::PolicyName;
use crate::search::Count;

/// La valeur de `decided_by` quand l'offre ne tenait qu'une action.
pub const ONLY_LEGAL_ACTION: &str = "only_legal_action";

/// La valeur de `decided_by` quand `random` a tiré, quelle que soit la demande — `PolicyAnswer::RANDOM_LEGAL_ACTION`.
pub const RANDOM_LEGAL_ACTION: &str = "random_legal_action";

/// Ce que `decided_by` porte devant le budget quand `mcts` a cherché.
pub const MCTS: &str = "mcts";

#[derive(Debug, Clone, PartialEq, Eq)]
pub struct PolicyAnswer {
    pub action_id: String,
    pub decided_by: String,
    /// Une note par action offerte, dans l'ordre où la recherche les range ; `None` quand rien n'a été noté.
    pub scores: Option<Vec<Score>>,
    /// Combien de tirages [n'ont pas fini](crate::search::mcts#sans-fin) ; zéro quand rien n'a été cherché.
    pub unfinished: u32,
}

/// Ce que les tirages d'une recherche ont donné à une action de l'offre.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct Score {
    pub action_id: String,
    pub count: Count,
}

impl PolicyAnswer {
    /// Une politique a choisi parmi deux actions ou plus — `PolicyAnswer::decided()`.
    pub fn decided(policy: PolicyName, action_id: &str) -> PolicyAnswer {
        PolicyAnswer {
            action_id: action_id.to_owned(),
            decided_by: policy.as_str().to_owned(),
            scores: None,
            unfinished: 0,
        }
    }

    /// `random` a tiré parmi deux actions ou plus — `PolicyAnswer::drawn()`.
    pub fn drawn(action_id: &str) -> PolicyAnswer {
        PolicyAnswer {
            action_id: action_id.to_owned(),
            decided_by: RANDOM_LEGAL_ACTION.to_owned(),
            scores: None,
            unfinished: 0,
        }
    }

    /// L'offre ne tenait qu'une action : rien n'a été décidé — `PolicyAnswer::onlyLegalAction()`.
    pub fn only_legal_action(action_id: &str) -> PolicyAnswer {
        PolicyAnswer {
            action_id: action_id.to_owned(),
            decided_by: ONLY_LEGAL_ACTION.to_owned(),
            scores: None,
            unfinished: 0,
        }
    }

    /// `mcts` a cherché parmi deux actions ou plus : `mcts:{budget}`, et le compte de chacune (cyberpunk E15/3.1).
    pub fn searched(action_id: &str, playouts: NonZeroU32, scores: Vec<Score>, unfinished: u32) -> PolicyAnswer {
        PolicyAnswer {
            action_id: action_id.to_owned(),
            decided_by: format!("{MCTS}:{playouts}"),
            scores: Some(scores),
            unfinished,
        }
    }

    /// Si une politique a décidé, `random` tiré ou `mcts` cherché — `false` quand l'offre ne laissait aucun choix — `PolicyAnswer::isDecision()`.
    pub fn is_decision(&self) -> bool {
        self.decided_by != ONLY_LEGAL_ACTION
    }
}
