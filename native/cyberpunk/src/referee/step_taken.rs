//! `Engine\StepTaken` : un pas imposé pris — son nom, le siège dont il parle (`null` pour les deux), l'état qu'il
//! laisse, et ce que l'état ne garde pas (`revealed`, les rangs des tirages `draws`).
//!
//! Écrit comme la route `advance` le rend (`document/engine/http.md#advance`) : `{"step": StepTaken::toArray(),
//! "skipped": [...], "state": {"version", "payload"}}`, à l'octet de `json_encode()`.

use serde::ser::{SerializeMap, SerializeSeq};
use serde::{Serialize, Serializer};

use crate::setup::SetupStep;
use crate::state::{CURRENT, GameState, to_php_json};
use crate::turn::TurnStep;

/// L'interface PHP `ImposedStep` : un pas de la mise en place, du tour ou d'un effet. En Rust, un `enum` dont chaque
/// variante porte l'`enum` de sa famille : `Setup` (3.1), `Turn` (3.3) ; celle des effets (3.18) ajoutera `Effect`.
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
pub enum ImposedStep {
    Setup(SetupStep),
    Turn(TurnStep),
}

impl ImposedStep {
    pub fn as_str(self) -> &'static str {
        match self {
            ImposedStep::Setup(step) => step.as_str(),
            ImposedStep::Turn(step) => step.as_str(),
        }
    }

    pub fn rules(self) -> &'static [&'static str] {
        match self {
            ImposedStep::Setup(step) => step.rules(),
            ImposedStep::Turn(step) => step.rules(),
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
    /// `['gigs' => $gigs]` : le nombre de Gigs du joueur du tour, `check_seven_gigs` (8.6.1).
    Gigs(i64),
    /// `['gigs' => [siège 0, siège 1]]` : le nombre de Gigs de chaque siège, `begin_overtime` (1.11.2).
    GigsBySeat([i64; 2]),
    /// `['kept' => [identités]]` : les cartes qu'une interdiction a gardées dépensées, `ready` (8.6.3, E8/2.23.2).
    Kept(Vec<String>),
    /// `['ended' => '9.6']` : l'attaque a pris fin au lieu d'ouvrir la React Step, `open_react_step` (9.6, fiche 3.12).
    Ended(&'static str),
    /// `['powers' => ['attacker' => int, 'defender' => int], 'losers' => [identités], 'defeated' => [{card, zone,
    /// gears}]]` : le pas `fight` (11.4, fiche 3.14) — les powers comparées, les perdants dans l'ordre des côtés,
    /// chaque pièce vaincue avec la zone où elle est allée et les Gears qui l'ont suivie.
    Fight {
        powers: Powers,
        losers: Vec<String>,
        defeated: Vec<FightDefeated>,
    },
    /// `['power' => int, 'steals' => int, 'toChoose' => int]` : l'ouverture du Steal Step (9.20.1, fiche 3.15).
    /// `steals` est la formule brute ; `toChoose` tient compte des Gigs volables et des effets qui réduisent le compte.
    OpenSteal { power: i64, steals: i64, to_choose: i64 },
    /// `['stolen' => [{die, owner, value}], 'prevented' => [{owner, shape}]]` : le pas `steal` (11.5.1.6, fiche 3.15).
    /// `prevented` est absente quand aucun remplacement décidé n'a empêché un dé de bouger, comme le tableau PHP.
    Steal {
        stolen: Vec<StolenDie>,
        prevented: Vec<PreventedDie>,
    },
}

/// `revealed.powers` du pas `fight` : `{attacker, defender}`.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct Powers {
    pub attacker: i64,
    pub defender: i64,
}

/// Une pièce vaincue du pas `fight` : `{card, zone, gears}` — la zone où elle est allée (`trash` ou `removed`) et
/// les Gears qui l'ont suivie, dans leur ordre.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct FightDefeated {
    pub card: String,
    pub zone: &'static str,
    pub gears: Vec<String>,
}

/// Un Gig déplacé par le pas `steal` : sa désignation, son propriétaire inchangé et sa valeur conservée.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct StolenDie {
    pub die: String,
    pub owner: i64,
    pub value: i64,
}

/// Un Gig choisi dont un remplacement déjà appliqué a empêché le vol : `{owner, shape}`.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct PreventedDie {
    pub owner: i64,
    pub shape: String,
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
            Revealed::Gigs(gigs) => {
                let mut map = serializer.serialize_map(Some(1))?;
                map.serialize_entry("gigs", gigs)?;
                map.end()
            }
            Revealed::GigsBySeat(gigs) => {
                let mut map = serializer.serialize_map(Some(1))?;
                map.serialize_entry("gigs", gigs)?;
                map.end()
            }
            Revealed::Kept(cards) => {
                let mut map = serializer.serialize_map(Some(1))?;
                map.serialize_entry("kept", cards)?;
                map.end()
            }
            Revealed::Ended(rule) => {
                let mut map = serializer.serialize_map(Some(1))?;
                map.serialize_entry("ended", rule)?;
                map.end()
            }
            Revealed::Fight {
                powers,
                losers,
                defeated,
            } => {
                // Les clefs dans l'ordre du tableau PHP : `powers`, `losers`, `defeated`.
                let mut map = serializer.serialize_map(Some(3))?;
                map.serialize_entry("powers", powers)?;
                map.serialize_entry("losers", losers)?;
                map.serialize_entry("defeated", defeated)?;
                map.end()
            }
            Revealed::OpenSteal {
                power,
                steals,
                to_choose,
            } => {
                // Les clefs dans l'ordre du tableau PHP : `power`, `steals`, `toChoose`.
                let mut map = serializer.serialize_map(Some(3))?;
                map.serialize_entry("power", power)?;
                map.serialize_entry("steals", steals)?;
                map.serialize_entry("toChoose", to_choose)?;
                map.end()
            }
            Revealed::Steal { stolen, prevented } => {
                // `stolen` toujours, `prevented` seulement quand le PHP l'écrit (non vide).
                let mut map = serializer.serialize_map(Some(if prevented.is_empty() { 1 } else { 2 }))?;
                map.serialize_entry("stolen", stolen)?;
                if !prevented.is_empty() {
                    map.serialize_entry("prevented", prevented)?;
                }
                map.end()
            }
        }
    }
}

impl Serialize for Powers {
    fn serialize<S: Serializer>(&self, serializer: S) -> Result<S::Ok, S::Error> {
        let mut map = serializer.serialize_map(Some(2))?;
        map.serialize_entry("attacker", &self.attacker)?;
        map.serialize_entry("defender", &self.defender)?;
        map.end()
    }
}

impl Serialize for FightDefeated {
    fn serialize<S: Serializer>(&self, serializer: S) -> Result<S::Ok, S::Error> {
        let mut map = serializer.serialize_map(Some(3))?;
        map.serialize_entry("card", &self.card)?;
        map.serialize_entry("zone", &self.zone)?;
        map.serialize_entry("gears", &self.gears)?;
        map.end()
    }
}

impl Serialize for StolenDie {
    fn serialize<S: Serializer>(&self, serializer: S) -> Result<S::Ok, S::Error> {
        let mut map = serializer.serialize_map(Some(3))?;
        map.serialize_entry("die", &self.die)?;
        map.serialize_entry("owner", &self.owner)?;
        map.serialize_entry("value", &self.value)?;
        map.end()
    }
}

impl Serialize for PreventedDie {
    fn serialize<S: Serializer>(&self, serializer: S) -> Result<S::Ok, S::Error> {
        let mut map = serializer.serialize_map(Some(2))?;
        map.serialize_entry("owner", &self.owner)?;
        map.serialize_entry("shape", &self.shape)?;
        map.end()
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
    /// `$skipped`, les effets que le pas a atteints sans les résoudre : le chemin servi de chaque pas porté n'en
    /// saute aucun — une rencontre qui en sauterait un rend « non porté » (fiches 3.29). Le champ prendra son type
    /// (`SkippedEffect`) avec la première fiche dont un pas servi en saute une (3.29).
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
