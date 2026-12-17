//! `Request\RequestKind` — ce que le moteur demande à un siège. L'`enum` est celui de l'état (fiche 1.2,
//! [`crate::state::RequestKind`]) : un `enum` Rust peut recevoir des méthodes dans n'importe quel module de son crate,
//! comme si l'on ajoutait des méthodes à un `enum` PHP depuis un autre fichier — ce que le PHP ne permet pas, mais qui
//! garde ici un seul type pour l'état, le fait et l'offre.

use super::action_kind::{ActionKind, REQUEST_KINDS, request_from_str, request_rule, request_str};
use crate::state::RequestKind;

impl RequestKind {
    /// Les douze genres, dans l'ordre des `case` du PHP — `RequestKind::cases()`.
    pub const ALL: [RequestKind; 12] = REQUEST_KINDS;

    /// `$kind->value`.
    pub fn as_str(self) -> &'static str {
        request_str(self)
    }

    /// `RequestKind::tryFrom()` : `None` hors de la liste.
    pub fn parse(value: &str) -> Option<RequestKind> {
        request_from_str(value)
    }

    /// La règle qui donne le choix — `RequestKind::rule()`, celle que cite un refus quand aucune règle d'action n'en
    /// dit plus.
    pub fn rule(self) -> &'static str {
        request_rule(self)
    }

    /// Le nom que l'écran donne à la demande — `RequestKind::label()`, mot pour mot.
    pub fn label(self) -> &'static str {
        match self {
            RequestKind::FirstOrSecond => "Premier ou second",
            RequestKind::Mulligan => "Mulligan ou garder",
            RequestKind::RollIn => "Roll in : choisissez un dé",
            RequestKind::MainPhase => "Main Phase · à vous",
            RequestKind::React => "React Step",
            RequestKind::Steal => "Choisissez les Gigs à voler",
            RequestKind::OptionalEffect => "Appliquer l'effet ?",
            RequestKind::ChooseTargets => "Choisissez les cibles",
            RequestKind::ChooseOption => "Choisissez un effet",
            RequestKind::ChooseNumber => "Choisissez un nombre",
            RequestKind::OrderEffects => "Choisissez l'effet à résoudre",
            RequestKind::OrderReplacements => "Choisissez le remplacement à appliquer",
        }
    }

    /// `isSetup()` : les deux demandes d'avant le premier tour.
    pub fn is_setup(self) -> bool {
        matches!(self, RequestKind::FirstOrSecond | RequestKind::Mulligan)
    }

    /// `isEffect()` : les six demandes d'un effet, dont l'offre garde l'ordre servi.
    pub fn is_effect(self) -> bool {
        matches!(
            self,
            RequestKind::OptionalEffect
                | RequestKind::ChooseTargets
                | RequestKind::ChooseOption
                | RequestKind::ChooseNumber
                | RequestKind::OrderEffects
                | RequestKind::OrderReplacements
        )
    }

    /// `answers()` : chaque genre de réponse que cette demande admet, dans l'ordre de l'`enum`. Pour les deux demandes
    /// de la mise en place, c'est l'offre elle-même ; pour les autres, le seul vocabulaire.
    pub fn answers(self) -> Vec<ActionKind> {
        ActionKind::ALL
            .iter()
            .copied()
            .filter(|action| action.request() == self)
            .collect()
    }
}
