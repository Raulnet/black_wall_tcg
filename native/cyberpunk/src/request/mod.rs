//! Les demandes, les offres et le verdict d'une action (cyberpunk E11/2.3) : la FORME de `Game/Request/` portée, sans
//! aucune règle d'action — comment une action légale se nomme, se désigne, s'offre, et se refuse avec sa règle et son
//! message.
//!
//! | Rust | PHP |
//! |---|---|
//! | [`ActionKind`], [`RequestKind`] (ses méthodes ici) | `Request\ActionKind`, `Request\RequestKind` : les deux listes fermées, leur règle, leurs mots |
//! | [`read_pending`], [`write_pending`] | `PendingRequest::fromArray()`, `toArray()` : la demande ouverte que l'état porte |
//! | [`LegalAction`] | `LegalAction` : un genre, ce qu'il désigne, l'identifiant DÉRIVÉ des deux |
//! | [`designation`] | `Designation` : comment une action nomme un dé, un Gig area, un effet, une option, un nombre… |
//! | [`EffectAsk`] | `Effect\EffectAsk` : ce sur quoi porte une demande d'effet |
//! | [`Offer`] | `Offer` : LA demande, le siège qui y répond, la liste COMPLÈTE de ses actions légales, et `judge()` |
//! | [`RefusalReading`] | la `\Closure` `$refusal` d'une offre : la lecture des règles qui dit pourquoi une action n'est pas offerte |
//! | [`ActionVerdict`] | `ActionVerdict` : acceptée avec l'action de l'offre, ou refusée avec une règle et une raison |
//!
//! <a id="ce-qui-n-est-pas-ici"></a>
//! **Ce que ce module ne fait pas : CALCULER l'offre d'un état.** En PHP, `LegalActions::offer()` lit l'état, les
//! caractéristiques des cartes et leur CardAst (`Turn\TurnOffer`, `Effect\EffectOffer`) : ce sont les règles de chaque
//! action, que portent les fiches 3.x. Ici, une offre se REÇOIT en données ([`Offer::new`], [`Offer::read`]) et se juge.
//! De même, la lecture des règles qui nomme la première condition qui refuse une action non offerte (`$refusal`) est
//! un trait sans implémentation, [`RefusalReading`] : sans elle, une offre refuse par la règle de sa demande, ce que
//! fait le PHP pour les deux demandes de la mise en place, et pour toute action d'une autre demande.

mod action_kind;
pub mod designation;
mod effect_ask;
mod legal_action;
mod offer;
mod pending;
mod request_kind;
mod verdict;

use std::fmt;

pub use action_kind::{ActionKind, REQUEST_KINDS, request_from_str, request_rule, request_str};
pub use effect_ask::EffectAsk;
pub(crate) use effect_ask::KEYS as EFFECT_ASK_KEYS;
pub(crate) use legal_action::KEYS as LEGAL_ACTION_KEYS;
pub use legal_action::LegalAction;
pub(crate) use legal_action::LegalActionPayload;
pub use offer::{Offer, RefusalReading};
pub use pending::{read_pending, write_pending};
pub use verdict::ActionVerdict;

pub use crate::state::{PendingRequest, RequestKind};

/// Ce que le PHP refuse de construire ou de relire du côté des demandes : l'`InvalidArgumentException` d'une identité
/// (`LegalAction`), d'un siège (`PendingRequest`), la `ValueError` d'un genre inconnu, le `LogicException` d'une offre
/// vide, en double ou d'une autre demande. Le message est celui du PHP quand le PHP a un chemin équivalent ; la
/// relecture d'une offre écrite ([`Offer::read`]) n'en a pas — le PHP ne relit jamais une offre, il la recalcule — et
/// ses messages sont ceux de ce module.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct InvalidRequest {
    pub message: String,
}

impl fmt::Display for InvalidRequest {
    fn fmt(&self, formatter: &mut fmt::Formatter<'_>) -> fmt::Result {
        formatter.write_str(&self.message)
    }
}

impl std::error::Error for InvalidRequest {}

/// Un refus des lectures communes ([`crate::php_array`]) devient un `InvalidRequest` par `?`.
impl From<String> for InvalidRequest {
    fn from(message: String) -> InvalidRequest {
        InvalidRequest { message }
    }
}

fn invalid(message: String) -> InvalidRequest {
    InvalidRequest { message }
}

/// Le nom que cite le message d'une valeur hors de la liste : celui d'une classe du moteur PHP retiré, gardé parce que le
/// message est un texte servi (`400`) que les vecteurs figés tiennent à l'octet.
pub(crate) const ACTION_KIND_CLASS: &str = "App\\Plugin\\CyberpunkTCG\\Game\\Request\\ActionKind";
pub(crate) const REQUEST_KIND_CLASS: &str = "App\\Plugin\\CyberpunkTCG\\Game\\Request\\RequestKind";
