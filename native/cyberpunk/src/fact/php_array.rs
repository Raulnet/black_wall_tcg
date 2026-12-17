//! Les lectures de `State\StateReader` qu'emploient `Fact::fromArray()` et `FactLog::fromArray()`, sur un JSON décodé
//! (`serde_json::Value`, l'équivalent du tableau de `json_decode($payload, true)`), avec leurs messages mot pour mot.
//!
//! Deux différences de nature entre un tableau PHP et un `Value`, sans effet sur un payload que le PHP écrit :
//! un objet JSON `{}` ou `{"0": …}` est un tableau PHP qu'`array_is_list()` peut accepter, alors qu'ici un objet
//! n'est jamais une liste (l'écart que la fiche 1.2 nomme déjà pour l'état) ; et `exactKeys()` trie les clefs par
//! `sort()`, qui compare numériquement deux clefs numériques, quand ce message les trie octet par octet — seul le
//! texte d'un refus en dépend, jamais ce qui est refusé.

use serde_json::{Map, Value};

use super::{InvalidFact, invalid};

/// Le payload doit être un objet : le PHP reçoit un `array`, un scalaire n'y arrive pas.
pub(super) fn object<'a>(value: &'a Value, what: &str) -> Result<&'a Map<String, Value>, InvalidFact> {
    value
        .as_object()
        .ok_or_else(|| invalid(format!("A {what} payload is a JSON object.")))
}

/// `StateReader::exactKeys()` — exactement ces clefs, ni plus ni moins.
pub(super) fn exact_keys(data: &Map<String, Value>, keys: &[&str], what: &str) -> Result<(), InvalidFact> {
    let mut actual: Vec<&str> = data.keys().map(String::as_str).collect();
    actual.sort_unstable();
    let mut expected = keys.to_vec();
    expected.sort_unstable();
    if actual == expected {
        return Ok(());
    }
    Err(invalid(format!(
        "A {what} carries exactly the keys [{}], not [{}].",
        expected.join(", "),
        actual.join(", ")
    )))
}

/// `StateReader::int()` — un entier JSON ; `1.0` est un `float` pour le PHP (`is_int()` faux), et ici aussi.
pub(super) fn int(data: &Map<String, Value>, key: &str) -> Result<i64, InvalidFact> {
    data.get(key)
        .and_then(Value::as_i64)
        .ok_or_else(|| invalid(format!("State key \"{key}\" must be an integer.")))
}

/// `StateReader::string()`.
pub(super) fn string<'a>(data: &'a Map<String, Value>, key: &str) -> Result<&'a str, InvalidFact> {
    data.get(key)
        .and_then(Value::as_str)
        .ok_or_else(|| invalid(format!("State key \"{key}\" must be a string.")))
}

/// `StateReader::array()` — un tableau PHP : une liste ou un objet JSON.
pub(super) fn array<'a>(data: &'a Map<String, Value>, key: &str) -> Result<&'a Value, InvalidFact> {
    match data.get(key) {
        Some(value @ (Value::Array(_) | Value::Object(_))) => Ok(value),
        _ => Err(invalid(format!("State key \"{key}\" must be an array."))),
    }
}

/// `StateReader::listOfArrays()` — une liste dont chaque élément est un tableau.
pub(super) fn list_of_arrays<'a>(data: &'a Map<String, Value>, key: &str) -> Result<&'a Vec<Value>, InvalidFact> {
    let Value::Array(list) = array(data, key)? else {
        return Err(invalid(format!("State key \"{key}\" must be a list.")));
    };
    if list
        .iter()
        .any(|item| !matches!(item, Value::Array(_) | Value::Object(_)))
    {
        return Err(invalid(format!("State key \"{key}\" must list arrays.")));
    }
    Ok(list)
}
