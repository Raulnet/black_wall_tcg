//! `Effect\Event\Occurrence` — un événement de la partie qu'un déclencheur écrit en mots peut attendre (10.16,
//! 10.17) : son verbe, le siège qui le fait, la pièce qui agit, celle qui le subit, les Gigs qu'il a déplacés et le
//! mot-clef qu'une pièce utilise. Construit une fois, là où le moteur fait la chose, et entendu par chaque ligne qui
//! l'attend ([`Hearing`](super::Hearing)).

use crate::cards::ast::{Keyword, Verb};
use crate::state::DieIdentity;

use super::Seen;

/// `Occurrence::VERBS` — ce que le moteur émet aujourd'hui, chaque verbe à une place (E8/2.18).
pub const VERBS: [Verb; 13] = [
    Verb::Adjust,
    Verb::Attack,
    Verb::Defeat,
    Verb::Fight,
    Verb::LoseFight,
    Verb::Play,
    Verb::Roll,
    Verb::RollIn,
    Verb::Spend,
    Verb::Steal,
    Verb::Swap,
    Verb::Use,
    Verb::WinFight,
];

/// Un Gig qu'un événement a déplacé ou changé : sa désignation, sa valeur APRÈS et le siège qui le controlled
/// AVANT (11.5.1.6.2 : deux Gigs volés ensemble sont deux Gigs volés).
#[derive(Debug, Clone, PartialEq)]
pub struct EventDie {
    pub die: DieIdentity,
    pub value: i64,
    pub seat: i64,
}

/// `Effect\Event\Occurrence` — l'événement lui-même.
#[derive(Debug, Clone, PartialEq)]
pub struct Occurrence {
    /// `verb` — l'un de [`VERBS`].
    pub verb: Verb,
    /// `seat` — le siège qui le fait : le contrôleur de l'acteur, ou le joueur.
    pub seat: i64,
    /// `actor` — la pièce qui le fait, `None` pour un joueur.
    pub actor: Option<Seen>,
    /// `target` — la pièce qui le subit (la carte jouée, l'Unit adverse d'un combat).
    pub target: Option<Seen>,
    /// `dice` — les Gigs qu'il a déplacés ou changés.
    pub dice: Vec<EventDie>,
    /// `keyword` — le mot-clef qu'une pièce utilise (`use`), `None` sinon.
    pub keyword: Option<Keyword>,
}

impl Occurrence {
    /// Une occurrence sans acteur, sans cible, sans dé et sans mot-clef.
    pub fn of(verb: Verb, seat: i64) -> Occurrence {
        Occurrence {
            verb,
            seat,
            actor: None,
            target: None,
            dice: Vec::new(),
            keyword: None,
        }
    }
}
