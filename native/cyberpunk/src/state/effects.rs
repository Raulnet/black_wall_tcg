//! Les effets de la partie, la clef `effects` : une `struct` par classe PHP de `Game/State/Effect/`, ses champs dans
//! l'ordre de son `toArray()`. Mêmes attributs que [`model`](super::model) ; les vérifications des constructeurs PHP
//! sont dans [`check`](super::check).

use serde::{Deserialize, Serialize};

use super::model::DieIdentity;
use super::vocabulary::{DelayedTiming, EffectDuration, EffectWhile, ReplacedVerb, ZoneKind};

/// `Effect\Effects` — `{sequence, pending, resolving, lasting, delayed, oncePerTurn, resolver, replaced, suspended}`.
#[derive(Debug, Clone, PartialEq, Serialize, Deserialize)]
#[serde(deny_unknown_fields, rename_all = "camelCase")]
pub struct Effects {
    pub sequence: i64,
    pub pending: Vec<EffectInstance>,
    #[serde(deserialize_with = "Option::deserialize")]
    pub resolving: Option<Resolution>,
    pub lasting: Vec<LastingEffect>,
    pub delayed: Vec<DelayedTrigger>,
    pub once_per_turn: Vec<TurnMark>,
    #[serde(deserialize_with = "Option::deserialize")]
    pub resolver: Option<i64>,
    pub replaced: Vec<ReplacedMark>,
    #[serde(deserialize_with = "Option::deserialize")]
    pub suspended: Option<Resolution>,
}

/// `Effect\EffectInstance` — un effet en attente ou en cours.
#[derive(Debug, Clone, PartialEq, Serialize, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct EffectInstance {
    pub id: i64,
    pub controller: i64,
    pub source: EffectSource,
    pub line: i64,
    #[serde(deserialize_with = "Option::deserialize")]
    pub trigger: Option<i64>,
    #[serde(deserialize_with = "Option::deserialize")]
    pub node: Option<String>,
    pub bound: Vec<Binding>,
    /// La 1.17 (E14/4.3, ADR 0907) : ce qu'était la pièce que cet effet nomme voleur quand elle a quitté le plateau
    /// avant qu'il ne vole, écrit seulement alors. Laquelle c'est se lit de `bound` ([`crate::effect::thief`]).
    #[serde(default, skip_serializing_if = "Option::is_none")]
    pub thief: Option<DepartedThief>,
}

/// `EffectInstance::$thief` — la dernière zone et la dernière Power d'un voleur parti (10.10.1, 1.17).
#[derive(Debug, Clone, PartialEq, Serialize, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct DepartedThief {
    pub zone: ZoneKind,
    pub power: i64,
}

/// `Effect\EffectSource` — la source d'un effet, telle que connue en dernier.
#[derive(Debug, Clone, PartialEq, Serialize, Deserialize)]
#[serde(deny_unknown_fields, rename_all = "camelCase")]
pub struct EffectSource {
    pub id: String,
    pub card: String,
    pub owner: i64,
    #[serde(deserialize_with = "Option::deserialize")]
    pub seat: Option<i64>,
    #[serde(deserialize_with = "Option::deserialize")]
    pub zone: Option<ZoneKind>,
    pub face_up: bool,
    #[serde(deserialize_with = "Option::deserialize")]
    pub power: Option<i64>,
}

/// `Effect\Binding` — une liaison : une place de la capacité et ce qu'elle désigne.
#[derive(Debug, Clone, PartialEq, Serialize, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct Binding {
    pub at: String,
    pub cards: Vec<String>,
    pub dice: Vec<DieIdentity>,
    pub seats: Vec<i64>,
    #[serde(deserialize_with = "Option::deserialize")]
    pub amount: Option<i64>,
    #[serde(deserialize_with = "Option::deserialize")]
    pub option: Option<i64>,
}

/// `Effect\Resolution` — l'effet en cours (`resolving`) ou suspendu (`suspended`) : `{effect, next, done}`.
#[derive(Debug, Clone, PartialEq, Serialize, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct Resolution {
    pub effect: EffectInstance,
    pub next: String,
    pub done: Vec<Binding>,
}

/// `Effect\LastingEffect` — un effet à durée. `while` est un mot réservé de Rust : le champ s'appelle `while_` et
/// `serde` l'écrit sous la clef `while`.
#[derive(Debug, Clone, PartialEq, Serialize, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct LastingEffect {
    pub source: EffectSource,
    pub controller: i64,
    pub line: i64,
    pub at: String,
    pub cards: Vec<String>,
    #[serde(deserialize_with = "Option::deserialize")]
    pub amount: Option<i64>,
    pub duration: EffectDuration,
    #[serde(rename = "while", deserialize_with = "Option::deserialize")]
    pub while_: Option<EffectWhile>,
    pub turn: i64,
}

/// `Effect\DelayedTrigger` — un déclencheur créé, en attente de son moment.
#[derive(Debug, Clone, PartialEq, Serialize, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct DelayedTrigger {
    pub source: EffectSource,
    pub controller: i64,
    pub line: i64,
    pub at: String,
    pub timing: DelayedTiming,
    pub turn: i64,
    pub bound: Vec<Binding>,
}

/// `Effect\TurnMark` — une « first time … each turn » déjà passée.
#[derive(Debug, Clone, PartialEq, Serialize, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct TurnMark {
    pub card: String,
    pub line: i64,
    pub seat: i64,
    #[serde(deserialize_with = "Option::deserialize")]
    pub about: Option<String>,
    pub turn: i64,
}

/// `Effect\ReplacedMark` — un remplacement offert à une action qui n'a pas encore eu lieu.
#[derive(Debug, Clone, PartialEq, Serialize, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct ReplacedMark {
    pub card: String,
    pub line: i64,
    pub verb: ReplacedVerb,
    pub cards: Vec<String>,
    pub dice: Vec<DieIdentity>,
    #[serde(deserialize_with = "Option::deserialize")]
    pub applied: Option<bool>,
    /// La 1.15 (E11/2.2.2, ADR 0880) : sur la seule marque du perdant d'un fight, le fight qu'il a perdu, écrite
    /// seulement quand elle existe.
    #[serde(default, skip_serializing_if = "Option::is_none")]
    pub fight: Option<FoughtFight>,
}

/// `ReplacedMark::$fight` — l'attaquant et la cible du fight qu'un perdant en attente a perdu (1.15).
#[derive(Debug, Clone, PartialEq, Serialize, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct FoughtFight {
    pub attacker: String,
    pub target: String,
}

impl Effects {
    /// `Effects::none()` : aucun effet. Ce qu'un payload d'avant la 1.5 reçoit à la relecture.
    pub fn none() -> Self {
        Effects {
            sequence: 0,
            pending: Vec::new(),
            resolving: None,
            lasting: Vec::new(),
            delayed: Vec::new(),
            once_per_turn: Vec::new(),
            resolver: None,
            replaced: Vec::new(),
            suspended: None,
        }
    }
}
