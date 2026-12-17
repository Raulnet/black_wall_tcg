//! `Request\ActionKind` — la liste FERMÉE des réponses du moteur, chacune avec l'unique demande à laquelle elle répond.
//!
//! Un `enum` Rust à variantes sans donnée est l'équivalent d'un *backed enum* PHP à valeurs `string` : sa chaîne est
//! son nom en `snake_case` (`GoFirst` ↔ `go_first`). Une chaîne hors de la liste ne se convertit pas ([`ActionKind::parse`]
//! rend `None`), comme `ActionKind::from()` lève une `ValueError` en PHP.
//!
//! Né avec les faits (fiche 2.1, qui n'en portait que la chaîne et [`ActionKind::request`]), déplacé ici par la fiche
//! 2.3 avec ce que l'offre lit en plus : la règle d'une action ([`ActionKind::rule`]) et ses mots
//! ([`ActionKind::label`]). Les fonctions `request_*` sont celles de `Request\RequestKind`, écrites en fonctions
//! libres parce que l'`enum` [`RequestKind`] est celui de l'état (fiche 1.2) ; [`super::request_kind`] les reprend en
//! méthodes.

use crate::state::RequestKind;

/// Déclare l'`enum` et sa liste [`ActionKind::ALL`] en une fois, dans l'ordre des `case` du PHP, chaque variante avec
/// sa chaîne : la chaîne est écrite en clair pour qu'un `grep` la retrouve des deux côtés.
macro_rules! action_kinds {
    ($($variant:ident = $value:literal,)+) => {
        /// `Request\ActionKind` — ce que fait une réponse (29 genres).
        #[derive(Debug, Clone, Copy, PartialEq, Eq, Hash, PartialOrd, Ord)]
        pub enum ActionKind {
            $($variant,)+
        }

        impl ActionKind {
            /// Tous les genres, dans l'ordre des `case` du PHP (`ActionKind::cases()`).
            pub const ALL: &'static [ActionKind] = &[$(ActionKind::$variant,)+];

            /// La chaîne du genre — `$kind->value`.
            pub fn as_str(self) -> &'static str {
                match self {
                    $(ActionKind::$variant => $value,)+
                }
            }

            /// Le genre que nomme une chaîne — `ActionKind::tryFrom()` : `None` hors de la liste.
            pub fn parse(value: &str) -> Option<ActionKind> {
                match value {
                    $($value => Some(ActionKind::$variant),)+
                    _ => None,
                }
            }
        }
    };
}

action_kinds! {
    GoFirst = "go_first",
    GoSecond = "go_second",
    KeepHand = "keep_hand",
    UseMulligan = "use_mulligan",
    RollGig = "roll_gig",
    SellForTurn = "sell_for_turn",
    CallLegend = "call_legend",
    PlayUnit = "play_unit",
    PlayGear = "play_gear",
    PlayProgram = "play_program",
    PlayLegend = "play_legend",
    Attack = "attack",
    PassTurn = "pass_turn",
    Activate = "activate",
    GoSolo = "go_solo",
    ReactCallLegend = "react_call_legend",
    EndReactStep = "end_react_step",
    Block = "block",
    ReactPlayProgram = "react_play_program",
    ReactActivate = "react_activate",
    StealGig = "steal_gig",
    ApplyEffect = "apply_effect",
    DeclineEffect = "decline_effect",
    ChooseTargets = "choose_targets",
    ChooseNoTarget = "choose_no_target",
    ChooseOption = "choose_option",
    ChooseNumber = "choose_number",
    ResolveEffect = "resolve_effect",
    ApplyReplacement = "apply_replacement",
}

impl ActionKind {
    /// La règle qui fonde cette réponse — `ActionKind::rule()`, celle que cite son refus quand aucune condition plus
    /// étroite ne le dit.
    pub fn rule(self) -> &'static str {
        use ActionKind::*;
        match self {
            GoFirst | GoSecond => "7.5.2",
            KeepHand => "7.9.2",
            UseMulligan => "7.9.3",
            RollGig => "8.6.5.1",
            SellForTurn => "8.11.1",
            CallLegend => "11.14.2.1",
            PlayUnit => "4.6",
            PlayGear => "4.10",
            PlayProgram => "4.14",
            PlayLegend => "4.5",
            Attack => "9.3",
            PassTurn => "8.9",
            ReactCallLegend => "11.14.2.2",
            EndReactStep => "9.12",
            GoSolo => "11.29.1",
            Block => "9.9",
            ReactPlayProgram => "9.10.1",
            ReactActivate => "9.10",
            StealGig => "11.5.1.4.2",
            Activate => "10.18",
            ApplyEffect | DeclineEffect => "2.1.1",
            ChooseTargets => "10.31.2",
            ChooseNoTarget => "2.8",
            ChooseOption => "10.31",
            ChooseNumber => "10.31.3",
            ResolveEffect => "10.12",
            ApplyReplacement => "10.28.1",
        }
    }

    /// Les mots d'un bouton — `ActionKind::label()`, recopiés mot pour mot (accents compris : le PHP les écrit en
    /// `\uXXXX`, [`crate::state::to_php_json`] aussi).
    pub fn label(self) -> &'static str {
        use ActionKind::*;
        match self {
            GoFirst => "Jouer premier",
            GoSecond => "Jouer second",
            KeepHand => "Garder sa main",
            UseMulligan => "Mulligan",
            RollGig => "Lancer ce dé",
            SellForTurn => "Sell for Turn",
            CallLegend | ReactCallLegend => "Call a Legend",
            PlayUnit => "Jouer sur le field",
            PlayGear => "Équiper",
            PlayProgram => "Jouer",
            PlayLegend => "Jouer la Legend au field",
            Attack => "Attaquer",
            PassTurn => "Passer le tour",
            EndReactStep => "Clore le React Step",
            GoSolo => "Go Solo",
            Block => "Bloquer",
            ReactPlayProgram => "Jouer en réaction",
            ReactActivate => "Activer en réaction",
            StealGig => "Voler",
            Activate => "Activer",
            ApplyEffect => "Appliquer",
            DeclineEffect => "Ne pas appliquer",
            ChooseTargets => "Choisir",
            ChooseNoTarget => "Ne choisir aucune cible",
            ChooseOption => "Choisir cet effet",
            ChooseNumber => "Choisir ce nombre",
            ResolveEffect => "Résoudre cet effet",
            ApplyReplacement => "Appliquer ce remplacement",
        }
    }

    /// L'unique demande à laquelle cette réponse répond — `ActionKind::request()`, recopié `match` pour `match`.
    pub fn request(self) -> RequestKind {
        use ActionKind::*;
        match self {
            GoFirst | GoSecond => RequestKind::FirstOrSecond,
            KeepHand | UseMulligan => RequestKind::Mulligan,
            RollGig => RequestKind::RollIn,
            SellForTurn | CallLegend | PlayUnit | PlayGear | PlayProgram | PlayLegend | Attack | PassTurn
            | Activate | GoSolo => RequestKind::MainPhase,
            ReactCallLegend | EndReactStep | Block | ReactPlayProgram | ReactActivate => RequestKind::React,
            StealGig => RequestKind::Steal,
            ApplyEffect | DeclineEffect => RequestKind::OptionalEffect,
            ChooseTargets | ChooseNoTarget => RequestKind::ChooseTargets,
            ChooseOption => RequestKind::ChooseOption,
            ChooseNumber => RequestKind::ChooseNumber,
            ResolveEffect => RequestKind::OrderEffects,
            ApplyReplacement => RequestKind::OrderReplacements,
        }
    }
}

/// Les douze genres de demande, dans l'ordre des `case` de `Request\RequestKind` (`RequestKind::cases()`). L'`enum`
/// lui-même est celui de l'état (fiche 1.2) : un fait nomme la demande qu'il répond avec la même valeur que l'état
/// nomme la demande ouverte.
pub const REQUEST_KINDS: [RequestKind; 12] = [
    RequestKind::FirstOrSecond,
    RequestKind::Mulligan,
    RequestKind::RollIn,
    RequestKind::MainPhase,
    RequestKind::React,
    RequestKind::Steal,
    RequestKind::OptionalEffect,
    RequestKind::ChooseTargets,
    RequestKind::ChooseOption,
    RequestKind::ChooseNumber,
    RequestKind::OrderEffects,
    RequestKind::OrderReplacements,
];

/// La chaîne d'un genre de demande, `$kind->value` — celle que `serde` écrit pour l'état.
pub fn request_str(kind: RequestKind) -> &'static str {
    match kind {
        RequestKind::FirstOrSecond => "first_or_second",
        RequestKind::Mulligan => "mulligan",
        RequestKind::RollIn => "roll_in",
        RequestKind::MainPhase => "main_phase",
        RequestKind::React => "react",
        RequestKind::Steal => "steal",
        RequestKind::OptionalEffect => "optional_effect",
        RequestKind::ChooseTargets => "choose_targets",
        RequestKind::ChooseOption => "choose_option",
        RequestKind::ChooseNumber => "choose_number",
        RequestKind::OrderEffects => "order_effects",
        RequestKind::OrderReplacements => "order_replacements",
    }
}

/// Le genre de demande que nomme une chaîne — `RequestKind::tryFrom()`.
pub fn request_from_str(value: &str) -> Option<RequestKind> {
    REQUEST_KINDS.into_iter().find(|kind| request_str(*kind) == value)
}

/// La règle d'une demande — `RequestKind::rule()`, la `rule` de la ligne `session_decisions` d'un fait.
pub fn request_rule(kind: RequestKind) -> &'static str {
    match kind {
        RequestKind::FirstOrSecond => "7.5.2",
        RequestKind::Mulligan => "7.9.2",
        RequestKind::RollIn => "8.6.5.1",
        RequestKind::MainPhase => "8.10",
        RequestKind::React => "9.7",
        RequestKind::Steal => "11.5.1.4",
        RequestKind::OptionalEffect => "2.1.1",
        RequestKind::ChooseTargets => "10.31.2",
        RequestKind::ChooseOption => "10.31",
        RequestKind::ChooseNumber => "10.31.3",
        RequestKind::OrderEffects => "10.12",
        RequestKind::OrderReplacements => "10.28.1",
    }
}
