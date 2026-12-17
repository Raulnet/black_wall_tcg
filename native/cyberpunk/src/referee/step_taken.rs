//! `Engine\StepTaken` : un pas imposé pris — son nom, le siège dont il parle (`null` pour les deux), l'état qu'il
//! laisse, et ce que l'état ne garde pas (`revealed`, les rangs des tirages `draws`).
//!
//! Écrit comme la route `advance` le rend (`document/engine/http.md#advance`) : `{"step": StepTaken::toArray(),
//! "skipped": [...], "state": {"version", "payload"}}`, à l'octet de `json_encode()`.

use serde::ser::{SerializeMap, SerializeSeq};
use serde::{Serialize, Serializer};

use crate::setup::SetupStep;
use crate::state::{CURRENT, GameState, to_php_json};

/// L'interface PHP `ImposedStep` : un pas de la mise en place, du tour ou d'un effet. En Rust, un `enum` dont chaque
/// variante porte l'`enum` de sa famille ; la fiche qui porte le premier pas du tour (3.3) ajoute `Turn`, celle des
/// effets (3.18) `Effect`.
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
pub enum ImposedStep {
    Setup(SetupStep),
}

impl ImposedStep {
    pub fn as_str(self) -> &'static str {
        match self {
            ImposedStep::Setup(step) => step.as_str(),
        }
    }

    pub fn rules(self) -> &'static [&'static str] {
        match self {
            ImposedStep::Setup(step) => step.rules(),
        }
    }
}

/// `$revealed` : ce que le pas a montré et que l'état oublie. Un `array` PHP, donc un objet quand il a des clefs et
/// `[]` quand il est vide — `json_encode([])` écrit une liste, jamais `{}`.
#[derive(Debug, Clone, PartialEq, Eq)]
pub enum Revealed {
    /// `[]` : un pas qui ne montre rien (un mélange, 7.6.1).
    Nothing,
    /// `['rolls' => [d20 du siège 0, d20 du siège 1], 'chooser' => siège ou null]` : un jet de 7.5.1.
    Throw { rolls: [i64; 2], chooser: Option<i64> },
}

impl Serialize for Revealed {
    fn serialize<S: Serializer>(&self, serializer: S) -> Result<S::Ok, S::Error> {
        match self {
            Revealed::Nothing => serializer.serialize_seq(Some(0))?.end(),
            Revealed::Throw { rolls, chooser } => {
                // Les clefs dans l'ordre du tableau PHP : `rolls` puis `chooser`.
                let mut map = serializer.serialize_map(Some(2))?;
                map.serialize_entry("rolls", rolls)?;
                map.serialize_entry("chooser", chooser)?;
                map.end()
            }
        }
    }
}

#[derive(Debug, Clone, PartialEq)]
pub struct StepTaken {
    pub step: ImposedStep,
    pub seat: Option<i64>,
    pub state: GameState,
    pub revealed: Revealed,
    /// Les rangs des tirages pris au hasard de la partie, dans l'ordre (`$draws`).
    pub draws: Vec<i64>,
}

/// `StepTaken::toArray()`, ses clefs dans l'ordre PHP.
#[derive(Serialize)]
struct StepPayload<'a> {
    step: &'static str,
    rules: &'static [&'static str],
    seat: Option<i64>,
    revealed: &'a Revealed,
    draws: &'a [i64],
}

/// Un état tel qu'il voyage : sa version à côté de son payload.
#[derive(Serialize)]
pub(super) struct Versioned<'a> {
    version: &'static str,
    payload: &'a GameState,
}

impl<'a> Versioned<'a> {
    pub(super) fn of(payload: &'a GameState) -> Versioned<'a> {
        Versioned {
            version: CURRENT,
            payload,
        }
    }
}

/// Le `result` de la route `advance`.
#[derive(Serialize)]
struct AdvancePayload<'a> {
    step: StepPayload<'a>,
    /// `$skipped`, les effets que le pas a atteints sans les résoudre : aucun pas de la mise en place n'en saute. Le
    /// champ prendra son type (`SkippedEffect`) avec la première fiche dont un pas en saute (3.14).
    skipped: [(); 0],
    state: Versioned<'a>,
}

impl StepTaken {
    /// `json_encode()` du `result` d'`advance`, à l'octet.
    pub fn write(&self) -> String {
        let imposed = self.step;
        to_php_json(&AdvancePayload {
            step: StepPayload {
                step: imposed.as_str(),
                rules: imposed.rules(),
                seat: self.seat,
                revealed: &self.revealed,
                draws: &self.draws,
            },
            skipped: [],
            state: Versioned::of(&self.state),
        })
    }
}
