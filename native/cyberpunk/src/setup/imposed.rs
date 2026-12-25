//! Ce qu'une campagne impose à une partie, dit à son origine (cyberpunk E14/2.3, ADR 0900) : garder ou changer la main de
//! chaque siège (7.9.2, 7.9.3), et qui joue premier (7.5). Tout le reste vient de la graine et des comportements.
//!
//! <a id="qui-joue-premier"></a>
//! **Qui joue premier s'impose en deux fois**, parce que la règle le décide en deux fois : le hasard désigne un joueur
//! (7.5.1), et ce joueur dit s'il joue premier ou second (7.5.2). Le siège voulu est donc désigné — la source `chooser`
//! n'est pas tirée ([`Chance::ChooserImposed`]) — puis sa réponse est `go_first`.
//!
//! **Rien n'en entre dans l'état**, dont la forme ne change pas : l'état dit ce qui est arrivé, jamais que c'était voulu.
//! Rejouer une telle partie depuis son origine demande donc de redire ce qui lui est imposé ; une campagne le sait de sa
//! configuration et du rang de la partie. Après la mise en place, l'état seul suffit.

use serde::{Deserialize, Serialize};

use crate::chance::{Chance, ChanceError};
use crate::request::ActionKind;
use crate::state::{PendingRequest, RequestKind};

/// Le sort imposé d'une main de départ, écrit `keep` ou `mulligan`.
#[derive(Debug, Clone, Copy, PartialEq, Eq, PartialOrd, Ord, Serialize, Deserialize)]
#[serde(rename_all = "lowercase")]
pub enum OpeningHand {
    /// Elle est gardée (7.9.2).
    Keep,
    /// Elle est rendue et changée (7.9.3).
    Mulligan,
}

/// Ce qui est imposé ; `None` laisse la graine et le comportement du siège en décider.
#[derive(Debug, Clone, Copy, Default, PartialEq, Eq)]
pub struct Imposed {
    /// Siège 0 puis siège 1.
    pub hands: [Option<OpeningHand>; 2],
    /// Le siège qui joue premier, 0 ou 1.
    pub first: Option<i64>,
}

impl Imposed {
    /// Une partie dont rien n'est imposé.
    pub const NOTHING: Imposed = Imposed {
        hands: [None, None],
        first: None,
    };

    /// Le hasard d'une partie à graine, son tirage de qui choisit remplacé s'il est imposé.
    pub(crate) fn chance(&self, chance: Chance) -> Result<Chance, ChanceError> {
        match self.first {
            Some(seat) => chance.with_chooser(seat),
            None => Ok(chance),
        }
    }

    /// La réponse imposée à cette demande, `None` quand le siège en décide.
    pub(crate) fn answer(&self, request: &PendingRequest) -> Option<ActionKind> {
        match request.kind {
            RequestKind::FirstOrSecond => self.first.map(|first| {
                if first == request.seat {
                    ActionKind::GoFirst
                } else {
                    ActionKind::GoSecond
                }
            }),
            RequestKind::Mulligan => self.hands[usize::from(request.seat == 1)].map(|hand| match hand {
                OpeningHand::Keep => ActionKind::KeepHand,
                OpeningHand::Mulligan => ActionKind::UseMulligan,
            }),
            _ => None,
        }
    }
}
