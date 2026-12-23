//! Les vocabulaires fermés de l'état : un `enum` Rust par `enum` PHP de `Game/State/` (et `Game/Request/RequestKind`).
//!
//! Un `enum` Rust à variantes sans donnée est l'équivalent exact d'un *backed enum* PHP à valeurs `string` : `serde`
//! l'écrit et le lit par sa chaîne (`rename_all = "snake_case"` fait de `FirstOrSecond` la chaîne `first_or_second`,
//! comme `case FirstOrSecond = 'first_or_second'`). Une chaîne hors de la liste fait échouer la lecture, comme
//! `RequestKind::from()` lève une `ValueError` en PHP : aucune valeur inconnue ne traverse.

use serde::{Deserialize, Serialize};

/// `Phase` — la phase du tour (`start`, `main`, `end`).
#[derive(Debug, Clone, Copy, PartialEq, Eq, Serialize, Deserialize)]
#[serde(rename_all = "snake_case")]
pub enum Phase {
    Start,
    Main,
    End,
}

/// `PhaseStep` — le dernier pas imposé pris dans la phase en cours.
#[derive(Debug, Clone, Copy, PartialEq, Eq, Serialize, Deserialize)]
#[serde(rename_all = "snake_case")]
pub enum PhaseStep {
    CheckSevenGigs,
    StartOfTurnEffects,
    Ready,
    Draw,
    EndOfTurnTriggers,
    EndOfTurnEffects,
    LoseLag,
    ResetTurnActions,
    BeginOvertime,
}

/// `Request\RequestKind` — ce qu'une demande ouverte demande.
#[derive(Debug, Clone, Copy, PartialEq, Eq, Hash, Serialize, Deserialize)]
#[serde(rename_all = "snake_case")]
pub enum RequestKind {
    FirstOrSecond,
    Mulligan,
    RollIn,
    MainPhase,
    React,
    Steal,
    OptionalEffect,
    ChooseTargets,
    ChooseOption,
    ChooseNumber,
    OrderEffects,
    OrderReplacements,
}

/// `AttackStep` — le pas de l'attaque en cours.
#[derive(Debug, Clone, Copy, PartialEq, Eq, Serialize, Deserialize)]
#[serde(rename_all = "snake_case")]
pub enum AttackStep {
    Declare,
    React,
    Fight,
    Steal,
}

/// `GameEnd` — la cause d'une fin de partie.
#[derive(Debug, Clone, Copy, PartialEq, Eq, Serialize, Deserialize)]
#[serde(rename_all = "snake_case")]
pub enum GameEnd {
    SevenGigs,
    Overtime,
    EmptyDeck,
    Concession,
}

impl GameEnd {
    /// `GameEnd::rule()` : la règle de cette fin.
    pub fn rule(self) -> &'static str {
        match self {
            GameEnd::SevenGigs => "1.10",
            GameEnd::Overtime => "1.11",
            GameEnd::EmptyDeck => "1.14",
            GameEnd::Concession => "1.16",
        }
    }
}

/// `Readiness` — `ready` ou `spent`, la clef `state` d'une carte.
#[derive(Debug, Clone, Copy, PartialEq, Eq, Serialize, Deserialize)]
#[serde(rename_all = "snake_case")]
pub enum Readiness {
    Ready,
    Spent,
}

/// `DieShape` — la forme d'un dé de Gig. Les chaînes `d4`… ne suivent aucune règle de casse : chacune est nommée.
#[derive(Debug, Clone, Copy, PartialEq, Eq, Serialize, Deserialize)]
pub enum DieShape {
    #[serde(rename = "d4")]
    D4,
    #[serde(rename = "d6")]
    D6,
    #[serde(rename = "d8")]
    D8,
    #[serde(rename = "d10")]
    D10,
    #[serde(rename = "d12")]
    D12,
    #[serde(rename = "d20")]
    D20,
}

impl DieShape {
    /// Le nombre de faces, `DieShape::sides()`.
    pub fn sides(self) -> i64 {
        match self {
            DieShape::D4 => 4,
            DieShape::D6 => 6,
            DieShape::D8 => 8,
            DieShape::D10 => 10,
            DieShape::D12 => 12,
            DieShape::D20 => 20,
        }
    }

    /// `DieShape::allows()` (6.3.3) : une valeur est de 1 à ses faces — un nombre qui sortirait des faces
    /// n'est pas offert (fiche 3.20, `Adjustment::numbers()`).
    pub fn allows(self, value: i64) -> bool {
        1 <= value && value <= self.sides()
    }
}

/// `ZoneKind` — une zone d'un siège. Ici seulement pour la zone d'une source d'effet (`EffectSource::$zone`) : les
/// zones d'un siège sont les neuf champs nommés de [`Zones`](super::model::Zones).
#[derive(Debug, Clone, Copy, PartialEq, Eq, Serialize, Deserialize)]
#[serde(rename_all = "snake_case")]
pub enum ZoneKind {
    Hand,
    Deck,
    Field,
    Legends,
    Eddies,
    Trash,
    Fixer,
    Gig,
    Removed,
}

impl ZoneKind {
    /// `ZoneKind::holdsDice()` : le Fixer et le Gig area tiennent des dés, pas des cartes.
    pub fn holds_dice(self) -> bool {
        matches!(self, ZoneKind::Fixer | ZoneKind::Gig)
    }

    /// `ZoneKind::isControlled()` (1.7.2) : le field, les Legends, les Eddies et la zone de Gig sont contrôlés ;
    /// la main, le deck, le trash et le hors-jeu ne le sont pas.
    pub fn is_controlled(self) -> bool {
        matches!(
            self,
            ZoneKind::Field | ZoneKind::Legends | ZoneKind::Eddies | ZoneKind::Gig
        )
    }
}

/// `Effect\EffectDuration` — la durée d'un effet à durée.
#[derive(Debug, Clone, Copy, PartialEq, Eq, Serialize, Deserialize)]
#[serde(rename_all = "snake_case")]
pub enum EffectDuration {
    ThisTurn,
    UntilYourNextTurn,
    TurnPlayed,
    DuringYourTurn,
    NextTurn,
    NextTimeThisTurn,
}

impl EffectDuration {
    /// La `value` du `case` PHP.
    pub fn as_str(self) -> &'static str {
        match self {
            EffectDuration::ThisTurn => "this_turn",
            EffectDuration::UntilYourNextTurn => "until_your_next_turn",
            EffectDuration::TurnPlayed => "turn_played",
            EffectDuration::DuringYourTurn => "during_your_turn",
            EffectDuration::NextTurn => "next_turn",
            EffectDuration::NextTimeThisTurn => "next_time_this_turn",
        }
    }
}

/// `Effect\EffectWhile` — la condition `while` d'un effet à durée.
#[derive(Debug, Clone, Copy, PartialEq, Eq, Serialize, Deserialize)]
#[serde(rename_all = "snake_case")]
pub enum EffectWhile {
    WhileAttacking,
    WhileFighting,
}

/// `Effect\DelayedTiming` — l'échéance d'un déclencheur créé.
#[derive(Debug, Clone, Copy, PartialEq, Eq, Serialize, Deserialize)]
#[serde(rename_all = "snake_case")]
pub enum DelayedTiming {
    NextTimeThisTurn,
    EndOfThisTurn,
    EndOfYourTurn,
}

impl DelayedTiming {
    /// La `value` du `case` PHP.
    pub fn as_str(self) -> &'static str {
        match self {
            DelayedTiming::NextTimeThisTurn => "next_time_this_turn",
            DelayedTiming::EndOfThisTurn => "end_of_this_turn",
            DelayedTiming::EndOfYourTurn => "end_of_your_turn",
        }
    }

    /// `DelayedTiming::turnsAtMost()` — les tours que le déclencheur peut encore attendre.
    pub fn turns_at_most(self) -> i64 {
        match self {
            DelayedTiming::EndOfYourTurn => 2,
            _ => 0,
        }
    }
}

/// `ReplacedMark::VERBS` — l'action qu'un remplacement attend. Une liste de chaînes en PHP, un `enum` ici : la
/// lecture refuse la même chose (« no action a replacement waits for »).
#[derive(Debug, Clone, Copy, PartialEq, Eq, Serialize, Deserialize)]
#[serde(rename_all = "snake_case")]
pub enum ReplacedVerb {
    Defeat,
    Steal,
}
