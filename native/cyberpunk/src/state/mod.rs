//! Le contrat d'état de Cyberpunk TCG (cyberpunk E11/1.2) : l'état d'une partie tel que le moteur PHP le sérialise,
//! relu en types Rust et réécrit À L'OCTET.
//!
//! Porté du moteur PHP retiré : `Game/State/GameState::toArray()` écrit le payload, `GameStateVersion::read()` le relit, le
//! contrat est `src/Plugin/CyberpunkTCG/document/engine/state.md`. Deux fonctions publiques, et rien d'autre :
//!
//! - [`read`] — l'équivalent de `GameStateVersion::read($version, json_decode($payload, true))` : la version doit être
//!   l'une de celles que le PHP relit (`1.0` à `1.15`) ou une plus récente (`1.16`, `1.17`), le payload est remonté à
//!   la forme courante ([`version`]), lu en `struct` typées (une clef manquante ou en trop, un type faux, une valeur hors vocabulaire : refus), vérifié
//!   comme les constructeurs PHP le vérifient ([`check`]), puis comparé à ce qu'il réécrirait — objets clefs triées,
//!   listes dans leur ordre — exactement comme le PHP le compare ;
//! - [`write`] — l'équivalent de `json_encode($state->toArray())` : l'ordre des clefs est celui des champs des
//!   `struct`, les chaînes échappées comme le PHP ([`php_json`]).
//!
//! Tout refus est un [`UnreadableState`], comme toute relecture refusée en PHP lève `UnreadableState`.

mod check;
mod effects;
mod model;
mod php_json;
mod version;

use std::fmt;

use serde_json::Value;

pub use effects::{
    Binding, DelayedTrigger, DepartedThief, EffectInstance, EffectSource, Effects, FoughtFight, LastingEffect,
    ReplacedMark, Resolution, TurnMark,
};
pub use model::{
    Attack, CardInstance, DieIdentity, GameResult, GameState, GigDie, PendingRequest, RandomDraws, SeatState, Zones,
};
pub use php_json::to_php_json;
pub use version::{CURRENT, READ};
pub use vocabulary::*;

mod vocabulary;

/// Un état que le moteur ne relit pas : une version qu'il ne connaît pas, ou un payload qui n'est pas de cette
/// version. Une seule erreur pour tous les refus, comme `UnreadableState` en PHP.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct UnreadableState {
    pub message: String,
}

impl fmt::Display for UnreadableState {
    fn fmt(&self, formatter: &mut fmt::Formatter<'_>) -> fmt::Result {
        formatter.write_str(&self.message)
    }
}

impl std::error::Error for UnreadableState {}

fn refused(message: String) -> UnreadableState {
    UnreadableState { message }
}

/// Relit un payload JSON de la version donnée — `GameStateVersion::read()`.
pub fn read(version: &str, payload: &str) -> Result<GameState, UnreadableState> {
    let decoded: Value =
        serde_json::from_str(payload).map_err(|error| refused(format!("Not a JSON state payload: {error}")))?;
    read_value(version, decoded)
}

/// Relit un payload déjà décodé — le tableau que `json_decode($payload, true)` rend en PHP.
pub fn read_value(version: &str, payload: Value) -> Result<GameState, UnreadableState> {
    let lifted = version::lift(version, payload).map_err(refused)?;
    let not_of = |reason: String| refused(format!("Not a {version} state payload: {reason}"));
    let state: GameState = serde_json::from_value(lifted.clone()).map_err(|error| not_of(error.to_string()))?;
    check::game_state(&state).map_err(not_of)?;
    // La seconde garde du PHP : ce qui est relu se réécrit à l'identique. `serde_json::Value` range les clefs d'un
    // objet triées (une `BTreeMap`) : l'égalité ci-dessous compare donc les objets clefs triées et les listes dans leur
    // ordre, ce que fait `GameStateVersion::canonical()`.
    if write_value(&state) != lifted {
        return Err(refused(format!(
            "A state payload carries a key or a value the state does not write: it is not a {version} payload."
        )));
    }
    Ok(state)
}

/// Écrit un état comme `json_encode($state->toArray())` du PHP, à l'octet.
pub fn write(state: &GameState) -> String {
    to_php_json(state)
}

/// L'état en JSON décodé, la forme que la comparaison de [`read_value`] emploie.
pub(crate) fn write_value<T: serde::Serialize>(value: &T) -> Value {
    serde_json::to_value(value).expect("un état se convertit toujours en JSON")
}
