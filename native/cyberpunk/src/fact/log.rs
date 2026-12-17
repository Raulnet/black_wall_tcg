//! [`FactLog`] et [`FactApplier`] — `Game/Fact/FactLog.php` et `Game/Fact/FactApplier.php`.
//!
//! **L'origine et les faits, rien d'autre** : chaque état après l'origine est l'application d'un fait à l'état
//! d'avant. Aucun état intermédiaire n'est gardé ici.

use std::fmt;

use serde::Serialize;
use serde_json::Value;

use super::answer::{Fact, FactPayload};
use super::{InvalidFact, invalid};
use crate::php_array::{exact_keys, list_of_arrays, object};
use crate::state::{self, GameState, to_php_json};

/// Les clefs d'un journal, dans l'ordre où `FactLog::toArray()` les écrit.
const KEYS: [&str; 2] = ["origin", "facts"];

/// Ce qui applique un fait à l'état sur lequel il a été enregistré et rend l'état suivant — l'interface PHP
/// `FactApplier`. Un `trait` Rust est l'équivalent d'une interface : un type l'implémente par `impl FactApplier for …`.
///
/// En PHP l'implémentation est `Engine\Referee` : une fonction pure de l'état et du fait (le hasard tiré de la graine
/// de l'état, ou de la déclaration d'une partie déclarée), qui lève quand le fait n'est pas légal sur cet état. Ici
/// la levée devient un `Err` : une erreur fait partie du type de retour en Rust, au lieu d'une exception.
pub trait FactApplier {
    fn apply(&self, state: &GameState, fact: &Fact) -> Result<GameState, FactNotApplied>;
}

/// Un fait que l'applicateur refuse d'appliquer — le `LogicException` de `Referee::apply()` : « a log that does not
/// replay is not a game ».
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct FactNotApplied {
    pub message: String,
}

impl fmt::Display for FactNotApplied {
    fn fmt(&self, formatter: &mut fmt::Formatter<'_>) -> fmt::Result {
        formatter.write_str(&self.message)
    }
}

impl std::error::Error for FactNotApplied {}

/// Les faits d'une partie depuis son origine, dans l'ordre où ils ont été acceptés — ce qui suffit à la rejouer.
///
/// Immuable comme en PHP : [`FactLog::append`] rend un NOUVEAU journal et laisse l'ancien intact.
#[derive(Debug, Clone, PartialEq)]
pub struct FactLog {
    origin: GameState,
    facts: Vec<Fact>,
}

/// La forme écrite : `{"origin": …, "facts": […]}`.
#[derive(Serialize)]
struct LogPayload<'a> {
    origin: &'a GameState,
    facts: Vec<FactPayload<'a>>,
}

impl FactLog {
    /// `new FactLog($origin, $facts)`.
    pub fn new(origin: GameState, facts: Vec<Fact>) -> FactLog {
        FactLog { origin, facts }
    }

    pub fn origin(&self) -> &GameState {
        &self.origin
    }

    pub fn facts(&self) -> &[Fact] {
        &self.facts
    }

    /// `$log->append($fact)` : un nouveau journal, ce fait ajouté à la fin.
    #[must_use]
    pub fn append(&self, fact: Fact) -> FactLog {
        let mut facts = self.facts.clone();
        facts.push(fact);
        FactLog {
            origin: self.origin.clone(),
            facts,
        }
    }

    /// `$log->count()` : le nombre de faits.
    pub fn count(&self) -> usize {
        self.facts.len()
    }

    /// `$log->replay($applier)` : l'état après chaque fait, chacun appliqué à l'état que le précédent a laissé ; sans
    /// fait, l'origine. Le premier refus de l'applicateur arrête le rejeu et remonte tel quel.
    pub fn replay(&self, applier: &dyn FactApplier) -> Result<GameState, FactNotApplied> {
        let mut state = self.origin.clone();
        for fact in &self.facts {
            state = applier.apply(&state, fact)?;
        }
        Ok(state)
    }

    /// `json_encode($log->toArray())`, à l'octet : l'origine écrite comme [`state::write`] l'écrit, puis les faits.
    pub fn write(&self) -> String {
        to_php_json(&LogPayload {
            origin: &self.origin,
            facts: self.facts.iter().map(Fact::payload).collect(),
        })
    }

    /// Relit un journal écrit en JSON — `FactLog::fromArray(json_decode($payload, true))`.
    pub fn read(payload: &str) -> Result<FactLog, InvalidFact> {
        let decoded: Value =
            serde_json::from_str(payload).map_err(|error| invalid(format!("Not a JSON fact log payload: {error}")))?;
        FactLog::read_value(&decoded)
    }

    /// `FactLog::fromArray()` : les clefs exactes, l'origine relue comme un état de la version courante (le PHP
    /// appelle `GameState::fromArray()`, sans remontée de version : un journal est toujours écrit par le code du
    /// jour), puis chaque fait.
    pub fn read_value(value: &Value) -> Result<FactLog, InvalidFact> {
        let data = object(value, "fact log")?;
        exact_keys(data, &KEYS, "fact log")?;
        let origin = match data.get("origin") {
            Some(origin @ (Value::Array(_) | Value::Object(_))) => origin,
            _ => return Err(invalid("State key \"origin\" must be an array.".to_owned())),
        };
        let origin = state::read_value(state::CURRENT, origin.clone()).map_err(|refusal| invalid(refusal.message))?;
        let facts = list_of_arrays(data, "facts")?
            .iter()
            .map(Fact::read_value)
            .collect::<Result<Vec<Fact>, InvalidFact>>()?;
        Ok(FactLog { origin, facts })
    }
}
