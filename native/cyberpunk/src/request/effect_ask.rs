//! `Effect\EffectAsk` — ce sur quoi porte une demande d'effet, que son offre porte (`Offer::$ask`) : quel effet de
//! quelle carte demande, la place demandée, le texte imprimé, la règle de CE choix, et combien l'on peut nommer.
//! Une donnée de l'offre, jamais calculée ici.

use serde::Serialize;
use serde_json::{Map, Value};

use super::{InvalidRequest, invalid};
use crate::php_array::{exact_keys, int, object, string};

/// Les clefs, dans l'ordre où `EffectAsk::toArray()` les écrit.
pub(crate) const KEYS: [&str; 9] = ["effect", "source", "card", "line", "at", "text", "rule", "min", "max"];

/// Les champs, dans l'ordre de `toArray()` ; `min` et `max` s'écrivent `null` quand ils ne s'appliquent pas.
#[derive(Debug, Clone, PartialEq, Eq, Serialize)]
pub struct EffectAsk {
    pub effect: i64,
    pub source: String,
    pub card: String,
    pub line: i64,
    pub at: String,
    pub text: String,
    pub rule: String,
    pub min: Option<i64>,
    pub max: Option<i64>,
}

impl EffectAsk {
    /// Relit `toArray()` : les neuf clefs, chacune de son type (`min` et `max` un entier ou `null`).
    pub fn read_value(value: &Value) -> Result<EffectAsk, InvalidRequest> {
        let data = object(value, "effect ask")?;
        exact_keys(data, &KEYS, "effect ask")?;
        Ok(EffectAsk {
            effect: int(data, "effect")?,
            source: string(data, "source")?.to_owned(),
            card: string(data, "card")?.to_owned(),
            line: int(data, "line")?,
            at: string(data, "at")?.to_owned(),
            text: string(data, "text")?.to_owned(),
            rule: string(data, "rule")?.to_owned(),
            min: optional_int(data, "min")?,
            max: optional_int(data, "max")?,
        })
    }
}

fn optional_int(data: &Map<String, Value>, key: &str) -> Result<Option<i64>, InvalidRequest> {
    match &data[key] {
        Value::Null => Ok(None),
        _ => int(data, key)
            .map(Some)
            .map_err(|_| invalid(format!("Effect ask key \"{key}\" must be an integer or null."))),
    }
}
