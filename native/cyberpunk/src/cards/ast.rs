//! Le CardAst d'une carte, en types Rust FERMÉS (fiche 1.4) — le schéma
//! `src/Plugin/CyberpunkTCG/Resources/Schema/CardAst.schema.json`, version 1.6, recopié type par type.
//!
//! Pour un lecteur qui vient de PHP :
//!
//! - une `struct` est une classe sans méthode, ses champs publics ; une `enum` Rust est un `enum` PHP dont la liste est
//!   fermée par le compilateur ;
//! - `#[derive(Deserialize)]` demande à la bibliothèque `serde` d'écrire le code qui lit le JSON dans le type — comme un
//!   dénormaliseur Symfony, mais généré à la compilation et sans réflexion ;
//! - `#[serde(deny_unknown_fields)]` refuse une clef que le type ne déclare pas (le `additionalProperties: false` du
//!   schéma), et une valeur d'`enum` inconnue est refusée d'office : un verbe, un genre, un mot-clef ou une forme que
//!   ce fichier ne connaît pas fait échouer la lecture, jamais un repli silencieux ;
//! - un nœud volumineux est rangé dans une `Box` quand il est une variante d'`enum` : une `enum` Rust a la taille de
//!   sa plus grande variante, et `clippy` refuse qu'un nœud non lu de quelques octets en occupe sept mille ;
//! - `Option<T>` est un champ facultatif (`?T` en PHP) : absent → `None` ; `Vec<T>` est une `list<T>` ;
//!   `Box<T>` range une valeur sur le tas, nécessaire quand un type se contient lui-même (une cible porte un filtre,
//!   qui porte une quantité, qui porte une cible) ;
//! - `#[serde(tag = "kind")]` lit une `enum` dont la variante est nommée par le champ `kind` du JSON : c'est le
//!   `anyOf` du schéma, et `ArtifactNodes::effect()` du PHP qui fait `match ($node['kind'])`.
//!
//! Là où le schéma n'admet QU'UN genre de nœud (le déclencheur d'un `delayed`, l'événement d'une condition…), une
//! `enum` à une seule variante tient le même rôle : elle exige le `kind` attendu et refuse tout autre.

use serde::{Deserialize, Serialize};

/// Déclare une `enum` d'identifiants fermée, écrits en `snake_case` dans le JSON (`GoSolo` ↔ `"go_solo"`), et sa liste
/// `ALL` : la liste sert au test qui la confronte aux énumérations du schéma, dans les deux sens. Une `macro_rules!`
/// est un gabarit de code développé à la compilation — ici, pour ne pas écrire deux fois chaque liste.
macro_rules! closed {
    ($(#[$meta:meta])* $name:ident { $($variant:ident),+ $(,)? }) => {
        $(#[$meta])*
        #[derive(Debug, Clone, Copy, PartialEq, Eq, Hash, PartialOrd, Ord, Serialize, Deserialize)]
        #[serde(rename_all = "snake_case")]
        pub enum $name { $($variant),+ }

        impl $name {
            /// Toutes les valeurs, dans l'ordre du schéma.
            pub const ALL: &'static [$name] = &[$($name::$variant),+];
        }
    };
}

closed!(
    /// `VerbId` : les verbes du vocabulaire (`Resources/Dictionary/verbs.json`).
    Verb {
        Draw,
        Defeat,
        Discard,
        Give,
        Ready,
        Spend,
        Add,
        BottomDeck,
        Trash,
        Reveal,
        Search,
        Play,
        Steal,
        Increase,
        Decrease,
        Adjust,
        Set,
        Swap,
        LookAt,
        Call,
        Equip,
        Move,
        Return,
        Sell,
        Pay,
        Choose,
        Attack,
        Fight,
        WinFight,
        LoseFight,
        RollIn,
        Roll,
        Reroll,
        Ignore,
        Use,
        Control,
        Have,
        GainPower,
        LosePower,
        Cost,
        Become,
        Block,
        Name,
    }
);
closed!(
    /// `KeywordId` : les mots-clefs entre accolades (`Resources/Dictionary/keywords.json`).
    Keyword {
        Spend,
        Call,
        Defeated,
        Play,
        Attack,
        Adrenaline,
        Blocker,
        GoSolo,
        Quick
    }
);
closed!(
    /// Le mot-clef d'un déclencheur en tête (10.17.1) : quatre seulement.
    TriggerKeyword {
        Play,
        Attack,
        Call,
        Defeated
    }
);
closed!(
    /// `Line.genre` : le genre d'une ligne (10.4, 4.10, 4.14, 11.26, 10.31).
    LineGenre {
        Triggered,
        Activated,
        Persistent,
        Replacement,
        ProgramEffect,
        Keyword,
        ChoiceOptions,
        EquipReminder,
        RulesReminder,
        Flavour,
    }
);
closed!(
    /// Le statut d'un artefact.
    CardStatus {
        Complete,
        Partial,
        Unparsed,
        Empty
    }
);
closed!(
    /// Le statut d'une ligne.
    LineStatus {
        Read,
        Unparsed,
        NotAbility
    }
);
closed!(BearerBy {
    Gear,
    EquippedCard,
    Unsaid
});
closed!(BearerBecause {
    ThisGear,
    ThisUnit,
    HeadKeyword,
    Passive
});
closed!(Spends { EquippedCardAndGear });
closed!(Modality {
    May,
    Can,
    Cannot,
    Must,
    Only
});
closed!(ZoneOwner { Owner, Their });
closed!(Resolution { Resolution });
closed!(Order { Random });
closed!(Frequency { Once, EachTurn });
closed!(While {
    WhileAttacking,
    WhileFighting
});
closed!(InsteadOf { Event });
closed!(BoundTiming { NextTimeThisTurn });
closed!(ChoiceMode { One, Both, Whether });
closed!(Link {
    Then,
    IfYouDo,
    Otherwise,
    Instead,
    Also,
    After
});
closed!(ConditionTest {
    Control,
    ControlMore,
    Compare,
    Is,
    Becomes,
    Has,
    Event,
    Named,
    Empty,
    Any,
    All
});
closed!(Ref {
    This,
    That,
    It,
    Them,
    They,
    Its,
    Their,
    You,
    Your,
    TheRest,
    AmongThem,
    Chosen,
    Opposing
});
closed!(Quantifier {
    A,
    Another,
    Each,
    All,
    Any,
    AnyNumber,
    UpTo,
    AtLeast,
    First,
    Next,
    OneOf,
    The
});
closed!(Owner {
    You,
    Rival,
    Player,
    AnotherPlayer,
    Owner,
    Their
});
closed!(Player { Player, Rival });
closed!(Allegiance { Friendly, Rival });
closed!(RuledSide { Rival });
closed!(TargetType {
    Unit,
    Legend,
    Gear,
    Program,
    Card,
    Gig,
    Eddie,
    ValuePair,
    CardType,
    Effect,
    Result
});
closed!(State {
    Ready,
    Spent,
    Equipped,
    Unequipped,
    FaceUp,
    FaceDown,
    Min,
    Max,
    LowestPower
});
closed!(Color { Blue });
closed!(Die { D4, D6, D20 });
closed!(Position { Top });
closed!(Designates { EquippedCard });
closed!(AntecedentRef { This });
closed!(Role {
    Actor,
    Target,
    Subject,
    Object,
    Source,
    Chooser,
    Of,
    ForEach,
    Amount
});
closed!(Property {
    Cost,
    Power,
    Value,
    StreetCred,
    Count
});
closed!(Comparison {
    Le,
    Ge,
    Lt,
    Gt,
    Eq,
    Even,
    Odd,
    Different,
    NotShared
});
closed!(Duration {
    ThisTurn,
    UntilYourNextTurn,
    TurnPlayed,
    DuringYourTurn,
    NextTurn
});
closed!(Timing {
    When,
    FirstTimeEachTurn,
    NextTimeThisTurn,
    EndOfThisTurn,
    EndOfYourTurn,
    StartOfYourTurn
});
closed!(Zone {
    Hand,
    Deck,
    Trash,
    Field,
    LegendsArea,
    FixerArea,
    GigArea
});

/// Le type imprimé d'une carte (4.1), écrit comme le corpus l'écrit (`Unit`, pas `unit`).
#[derive(Debug, Clone, Copy, PartialEq, Eq, Serialize, Deserialize)]
pub enum CardType {
    Unit,
    Legend,
    Gear,
    Program,
}

/// Un artefact entier : une carte compilée.
#[derive(Debug, Clone, Deserialize)]
#[serde(deny_unknown_fields, rename_all = "camelCase")]
pub struct CardAst {
    pub schema_version: String,
    pub computed_from: ComputedFrom,
    pub card: AstCardHead,
    pub text: Option<String>,
    pub status: CardStatus,
    pub lines: Vec<Line>,
}

#[derive(Debug, Clone, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct ComputedFrom {
    pub corpus: String,
    pub rulebook: String,
    pub keywords: String,
    pub vocabulary: String,
}

/// `Card` : la carte compilée, une fois par carte (jamais par impression).
#[derive(Debug, Clone, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct AstCardHead {
    pub slug: String,
    pub number: String,
    pub name: String,
    #[serde(rename = "type")]
    pub card_type: CardType,
    pub sets: Vec<String>,
}

/// Une ligne imprimée — un paragraphe, donc un effet (10.1.2).
#[derive(Debug, Clone, Deserialize)]
#[serde(deny_unknown_fields, rename_all = "camelCase")]
pub struct Line {
    pub index: i64,
    pub text: String,
    pub genre: LineGenre,
    pub rule: Option<String>,
    pub status: LineStatus,
    pub keywords: Option<Vec<Keyword>>,
    pub reminders: Option<Vec<String>>,
    pub bearer: Option<Bearer>,
    pub of_line: Option<i64>,
    pub options: Option<Vec<ChoiceOption>>,
    pub ability: Option<Ability>,
}

impl LineGenre {
    /// Le `LineGenre::isAbility()` du PHP : un rappel d'équipement, un rappel de règle et l'ambiance n'en sont pas.
    pub fn is_ability(self) -> bool {
        !matches!(
            self,
            LineGenre::EquipReminder | LineGenre::RulesReminder | LineGenre::Flavour
        )
    }
}

#[derive(Debug, Clone, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct Bearer {
    pub by: BearerBy,
    pub rule: Option<String>,
    pub because: Option<BearerBecause>,
    pub question: Option<String>,
}

#[derive(Debug, Clone, Deserialize)]
#[serde(deny_unknown_fields, rename_all = "camelCase")]
pub struct Ability {
    pub triggers: Vec<Trigger>,
    pub quick: bool,
    pub cost: Option<Cost>,
    pub cost_changes: Option<Vec<OnlyInstruction>>,
    pub condition: Option<ConditionNode>,
    pub effects: Vec<Node>,
}

/// Un déclencheur d'une capacité : un mot-clef, un déclencheur écrit en clair, ou non lu.
#[derive(Debug, Clone, Deserialize)]
#[serde(tag = "kind", rename_all = "snake_case")]
pub enum Trigger {
    Keyword(KeywordTrigger),
    Text(Box<TextTrigger>),
    Unparsed(Unparsed),
}

#[derive(Debug, Clone, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct KeywordTrigger {
    pub keyword: TriggerKeyword,
}

#[derive(Debug, Clone, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct TextTrigger {
    pub timing: Timing,
    pub event: Option<EventNode>,
    pub text: String,
}

/// L'événement d'un déclencheur en clair : un événement, ou non lu.
#[derive(Debug, Clone, Deserialize)]
#[serde(tag = "kind", rename_all = "snake_case")]
pub enum EventNode {
    Event(Box<Event>),
    Unparsed(Unparsed),
}

/// Là où le schéma n'admet qu'un déclencheur en clair (celui d'un `delayed`).
#[derive(Debug, Clone, Deserialize)]
#[serde(tag = "kind", rename_all = "snake_case")]
pub enum OnlyText {
    Text(TextTrigger),
}

/// Là où le schéma n'admet qu'un événement (celui d'une condition, d'une borne).
#[derive(Debug, Clone, Deserialize)]
#[serde(tag = "kind", rename_all = "snake_case")]
pub enum OnlyEvent {
    Event(Event),
}

/// Là où le schéma n'admet qu'une instruction (un coût modifié, `costChanges`).
#[derive(Debug, Clone, Deserialize)]
#[serde(tag = "kind", rename_all = "snake_case")]
pub enum OnlyInstruction {
    Instruction(Instruction),
}

/// Là où le schéma n'admet qu'une condition (les membres d'un `any` ou d'un `all`).
#[derive(Debug, Clone, Deserialize)]
#[serde(tag = "kind", rename_all = "snake_case")]
pub enum OnlyCondition {
    Condition(Condition),
}

#[derive(Debug, Clone, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct Event {
    pub verbs: Vec<Verb>,
    pub actor: Option<Target>,
    pub target: Option<Target>,
    pub object: Option<Target>,
    pub keyword: Option<Keyword>,
    pub passive: Option<bool>,
    pub would: Option<bool>,
    pub margin: Option<Filter>,
    pub duration: Option<Duration>,
    pub text: String,
}

#[derive(Debug, Clone, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct Cost {
    pub eddies: Option<i64>,
    pub spend: bool,
    pub spends: Option<Spends>,
    pub text: String,
}

/// Un nœud des effets (10.2) : une instruction, un choix, un déclencheur qu'un effet crée, ou un nœud non lu.
#[derive(Debug, Clone, Deserialize)]
#[serde(tag = "kind", rename_all = "snake_case")]
pub enum Node {
    Instruction(Box<Instruction>),
    Choice(Box<Choice>),
    Delayed(Box<Delayed>),
    Unparsed(Unparsed),
}

#[derive(Debug, Clone, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct Delayed {
    pub trigger: OnlyText,
    pub effects: Vec<Node>,
    pub condition: Option<ConditionNode>,
    pub link: Option<Link>,
    pub text: String,
}

#[derive(Debug, Clone, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct Bound {
    pub timing: BoundTiming,
    pub event: OnlyEvent,
    pub text: String,
}

/// Une instruction : un verbe du vocabulaire et ce qui le précise.
#[derive(Debug, Clone, Deserialize)]
#[serde(deny_unknown_fields, rename_all = "camelCase")]
pub struct Instruction {
    pub verb: Verb,
    pub modality: Option<Modality>,
    pub actor: Option<Target>,
    pub target: Option<Target>,
    pub object: Option<Target>,
    pub amount: Option<Amount>,
    pub power: Option<Amount>,
    pub cost_change: Option<Amount>,
    pub keyword: Option<Keyword>,
    pub source: Option<Target>,
    pub from: Option<Vec<Zone>>,
    pub to: Option<Zone>,
    pub zone_owner: Option<ZoneOwner>,
    pub passive: Option<bool>,
    pub in_fight: Option<bool>,
    pub duration: Option<Duration>,
    pub for_each: Option<Target>,
    pub counted_at: Option<Resolution>,
    pub minimum: Option<i64>,
    pub free: Option<bool>,
    pub order: Option<Order>,
    pub frequency: Option<Frequency>,
    #[serde(rename = "while")]
    pub during: Option<While>,
    pub condition: Option<ConditionNode>,
    pub link: Option<Link>,
    pub instead_of: Option<InsteadOf>,
    pub bound: Option<Bound>,
    pub options: Option<Vec<ChoiceOption>>,
    pub text: String,
}

#[derive(Debug, Clone, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct Choice {
    pub mode: ChoiceMode,
    pub chooser: Option<Target>,
    pub options: Vec<ChoiceOption>,
    pub condition: Option<ConditionNode>,
    pub link: Option<Link>,
    pub text: String,
}

/// `Option` du schéma : une option `//` d'un choix. Nommée `ChoiceOption` pour ne pas masquer l'`Option` de Rust.
#[derive(Debug, Clone, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct ChoiceOption {
    pub text: String,
    pub effects: Vec<Node>,
}

#[derive(Debug, Clone, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct Unparsed {
    pub text: String,
    pub question: Option<String>,
}

/// Une condition, ou une condition non lue.
#[derive(Debug, Clone, Deserialize)]
#[serde(tag = "kind", rename_all = "snake_case")]
pub enum ConditionNode {
    Condition(Box<Condition>),
    Unparsed(Unparsed),
}

#[derive(Debug, Clone, Deserialize)]
#[serde(deny_unknown_fields, rename_all = "camelCase")]
pub struct Condition {
    pub test: ConditionTest,
    pub negated: Option<bool>,
    pub subject: Option<Target>,
    pub object: Option<Target>,
    pub than: Option<Target>,
    pub margin: Option<i64>,
    pub left: Option<Quantity>,
    pub right: Option<Quantity>,
    pub comparison: Option<Comparison>,
    pub difference: Option<bool>,
    pub checked_at: Option<Resolution>,
    pub when_none: Option<bool>,
    pub since: Option<Resolution>,
    pub value: Option<i64>,
    pub keyword: Option<Keyword>,
    pub event: Option<OnlyEvent>,
    pub name: Option<String>,
    pub zone: Option<Zone>,
    pub conditions: Option<Vec<OnlyCondition>>,
    pub text: String,
}

/// Un groupe nominal : ce qu'une instruction vise, qui agit, ce qu'une condition lit.
#[derive(Debug, Clone, PartialEq, Default, Deserialize)]
#[serde(deny_unknown_fields, rename_all = "camelCase")]
pub struct Target {
    #[serde(rename = "ref")]
    pub reference: Option<Ref>,
    pub quantifier: Option<Quantifier>,
    pub other: Option<bool>,
    pub count: Option<i64>,
    pub players: Option<Vec<Player>>,
    pub owner: Option<Owner>,
    pub allegiance: Option<Allegiance>,
    pub types: Option<Vec<TargetType>>,
    pub states: Option<Vec<State>>,
    pub tags: Option<Vec<String>>,
    pub colors: Option<Vec<Color>>,
    pub dice: Option<Vec<Die>>,
    pub keyword: Option<Keyword>,
    pub verb: Option<Verb>,
    pub name: Option<String>,
    pub filters: Option<Vec<Filter>>,
    pub zone: Option<Zone>,
    pub position: Option<Position>,
    pub chosen_at: Option<Resolution>,
    pub designates: Option<Designates>,
    pub antecedent: Option<Antecedent>,
    pub allegiance_by_rule: Option<RuledAllegiance>,
    pub text: String,
}

#[derive(Debug, Clone, PartialEq, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct Antecedent {
    pub at: String,
    pub role: Role,
    pub verbs: Option<Vec<Verb>>,
    #[serde(rename = "ref")]
    pub reference: Option<AntecedentRef>,
    pub designates: Option<Designates>,
    pub quantifier: Option<Quantifier>,
    pub count: Option<i64>,
    pub allegiance: Option<Allegiance>,
    pub owner: Option<Owner>,
    pub players: Option<Vec<Player>>,
    pub types: Option<Vec<TargetType>>,
    pub text: String,
}

#[derive(Debug, Clone, PartialEq, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct RuledAllegiance {
    pub allegiance: RuledSide,
    pub rule: String,
    pub faq: String,
}

#[derive(Debug, Clone, PartialEq, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct Filter {
    pub property: Option<Property>,
    pub comparison: Option<Comparison>,
    pub value: Option<i64>,
    pub reference: Option<Quantity>,
    pub keyword: Option<Keyword>,
    pub text: String,
}

#[derive(Debug, Clone, PartialEq, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct Quantity {
    pub property: Property,
    pub of: Option<Box<Target>>,
    pub text: String,
}

#[derive(Debug, Clone, PartialEq, Deserialize)]
#[serde(deny_unknown_fields, rename_all = "camelCase")]
pub struct Amount {
    pub value: Option<i64>,
    pub up_to: Option<bool>,
    pub more: Option<bool>,
    pub fewer: Option<bool>,
    pub equal_to: Option<Quantity>,
}
