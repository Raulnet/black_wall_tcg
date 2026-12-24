//! Les faits d'une partie (cyberpunk E11/2.1) : ce qu'une réponse ACCEPTÉE laisse, le journal des faits depuis
//! l'origine, et le contrat de leur application — `src/Plugin/CyberpunkTCG/Game/Fact/` porté.
//!
//! | Rust | PHP |
//! |---|---|
//! | [`Fact`] | `Fact` : le siège qui a répondu, la demande répondue, l'option choisie, ce qu'elle désigne, l'identifiant |
//! | [`FactLog`] | `FactLog` : l'origine et les faits dans leur ordre, ce qui suffit à rejouer une partie |
//! | [`FactApplier`] | `FactApplier` : l'interface qu'implémente `Engine\Referee` |
//! | [`ActionKind`], [`REQUEST_KINDS`] | `Request\ActionKind`, `Request\RequestKind` : les deux listes fermées qu'un fait nomme, portées par [`crate::request`] (fiche 2.3) et reprises ici |
//! | [`InvalidFact`] | l'`InvalidArgumentException` (ou la `ValueError`) que lève la construction ou la relecture d'un fait |
//!
//! **Aucune implémentation de [`FactApplier`] n'est livrée ici** : en PHP, appliquer un fait est `Referee::apply()`
//! — les pas imposés jusqu'au repos, le fait jugé contre l'offre, sa conséquence par la règle de son genre, puis de
//! nouveau les pas imposés —, c'est-à-dire le moteur entier. Chaque fiche qui porte une règle (2.3, 2.4, 3.x)
//! l'apporte, et le harnais de parité (1.6) prouve l'état après à l'octet. Ce module porte la FORME : un fait se lit,
//! se vérifie et se réécrit exactement comme le PHP le fait.
//!
//! La lecture suit l'ordre de `Fact::fromArray()` et lève les mêmes refus, au même texte (une `ValueError` du PHP
//! comprise) ; l'écriture est celle de `json_encode($fact->toArray())`, à l'octet ([`crate::state::to_php_json`]).

mod answer;
mod log;

use std::fmt;

pub use crate::request::{ActionKind, REQUEST_KINDS, request_from_str, request_rule, request_str};
pub use answer::Fact;
pub(crate) use answer::{FactPayload, KEYS};
pub use log::{FactApplier, FactLog, FactNotApplied};

/// Un fait que le PHP refuse de construire ou de relire. Le message est celui que le PHP lève.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct InvalidFact {
    pub message: String,
}

impl fmt::Display for InvalidFact {
    fn fmt(&self, formatter: &mut fmt::Formatter<'_>) -> fmt::Result {
        formatter.write_str(&self.message)
    }
}

impl std::error::Error for InvalidFact {}

/// Un refus des lectures communes ([`crate::php_array`]) devient un `InvalidFact` par `?`.
impl From<String> for InvalidFact {
    fn from(message: String) -> InvalidFact {
        InvalidFact { message }
    }
}

fn invalid(message: String) -> InvalidFact {
    InvalidFact { message }
}
