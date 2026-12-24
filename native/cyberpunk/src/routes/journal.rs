//! La route `journal` (cyberpunk E12/2.8) : les lignes demandées d'une partie, masquées pour un siège, et celles des pas
//! imposés demandés.
//!
//! <a id="la-fenetre"></a>
//! **La route ne rejoue pas la partie** : une ligne se lit contre l'état de son rang et celui d'avant, un pas imposé de
//! même. L'appelant envoie les lignes qu'il veut et ces états-là, chacun une fois ; la route n'en cherche aucun autre.

use std::collections::BTreeMap;

use engine_core::{Outcome, RawJson};
use serde::Serialize;
use serde_json::{Map, Value};

use super::{Read, bad_request, chance, declaration, exact_keys, integer, reader, served, string, wrapped_state};
use crate::cards::CardBook;
use crate::chance::{Chance, DrawList};
use crate::fact;
use crate::journal::sight::Sight;
use crate::journal::steps::{self, StepLine};
use crate::journal::{self, Alternative, Row, Served};
use crate::ordered::Ordered;
use crate::referee::{NotPorted, Referee, Unserved};
use crate::request;
use crate::setup;
use crate::state::{GameState, to_php_json};

/// `journal` : les états par rang, les lignes et les pas à lire, la déclaration et le siège qui lit.
#[derive(Debug, Clone, PartialEq)]
pub struct JournalRequest {
    pub states: BTreeMap<i64, GameState>,
    pub rows: Vec<Row>,
    pub steps: Vec<i64>,
    pub declared: Option<Map<String, Value>>,
    /// `None` : un appelant du serveur, à qui rien n'est caché.
    pub seat: Option<i64>,
}

#[derive(Serialize)]
struct Payload {
    rows: Vec<Served>,
    steps: Vec<StepLine>,
}

/// `Ok(None)` : une carte ou un pas que le moteur ne porte pas, donc `501`, comme partout ailleurs.
pub fn serve(read: &JournalRequest) -> Read<Option<Outcome>> {
    let book = CardBook::shared()
        .ok_or_else(|| NotPorted::new("le journal quand l'export suivi des cartes ne se lit pas".to_owned()));
    let book = match book {
        Ok(book) => book,
        Err(not_ported) => return served(Err(not_ported)),
    };
    let mut rows = Vec::new();
    for row in read.rows.iter().filter(|row| journal::reads(row, read.seat)) {
        let after = read.state(row.sequence)?;
        let before = if row.accepted {
            read.state(row.sequence - 1)?
        } else {
            after
        };
        match Sight::of(before, after, read.seat, book) {
            Ok(sight) => rows.push(journal::line(row, &sight, read.seat)),
            Err(not_ported) => return served(Err(not_ported)),
        }
    }
    let mut steps = Vec::new();
    for sequence in &read.steps {
        let (before, after) = (read.state(sequence - 1)?, read.state(*sequence)?);
        // Une partie sans graine dont la déclaration manque ou est refusée ne donne aucun tirage : aucun pas ne se reprend.
        let Ok(chance) = chance(before, read.declared.as_ref()) else {
            continue;
        };
        match steps::of(*sequence, before, after, &Referee::new(chance)) {
            Ok(lines) => steps.extend(lines),
            Err(Unserved::NotPorted(_)) => return Ok(None),
            Err(Unserved::Chance(error)) => return Err(bad_request(error.to_string())),
            Err(Unserved::Raised(raised)) => return Err(bad_request(raised.message)),
        }
    }

    Ok(Some(Outcome::Answered(RawJson::new(to_php_json(&Payload {
        rows,
        steps,
    })))))
}

impl JournalRequest {
    fn state(&self, sequence: i64) -> Read<&GameState> {
        self.states
            .get(&sequence)
            .ok_or_else(|| bad_request(format!("l'état du rang {sequence} manque à « states »")))
    }
}

pub fn read(body: &Map<String, Value>) -> Read<JournalRequest> {
    exact_keys(body, &["states", "rows", "steps", "declared", "seat"])?;
    let states = states(&body["states"])?;
    let rows = list(&body["rows"], "rows")?
        .iter()
        .map(row)
        .collect::<Read<Vec<Row>>>()?;
    let whole = |step: &Value| step.as_i64();
    let steps = list(&body["steps"], "steps")?
        .iter()
        .map(whole)
        .collect::<Option<Vec<i64>>>();
    let steps = steps.ok_or_else(|| bad_request("« steps » est une liste de rangs".to_owned()))?;
    let declared = declaration(body)?;
    if let Some(declared) = &declared {
        for state in states.values() {
            Chance::for_game(state.seed, Some(DrawList::default())).map_err(|error| bad_request(error.to_string()))?;
        }
        setup::check_declaration(declared).map_err(bad_request)?;
    }

    Ok(JournalRequest {
        states,
        rows,
        steps,
        declared,
        seat: reader(body)?,
    })
}

fn states(value: &Value) -> Read<BTreeMap<i64, GameState>> {
    let mut states = BTreeMap::new();
    for entry in list(value, "states")? {
        let entry = object(entry, "states[]")?;
        exact_keys(entry, &["sequence", "state"])?;
        let sequence = integer(entry, "sequence")?;
        if states.insert(sequence, wrapped_state(entry, "state")?).is_some() {
            return Err(bad_request(format!(
                "l'état du rang {sequence} est deux fois dans « states »"
            )));
        }
    }

    Ok(states)
}

fn row(value: &Value) -> Read<Row> {
    let row = object(value, "rows[]")?;
    exact_keys(
        row,
        &[
            "sequence",
            "seat",
            "kind",
            "rule",
            "actionId",
            "alternatives",
            "detail",
            "outcome",
        ],
    )?;
    let seat = match integer(row, "seat")? {
        seat @ (0 | 1) => seat,
        other => return Err(bad_request(format!("A seat is 0 or 1, not {other}."))),
    };
    let accepted = match row["outcome"].as_str() {
        Some("accepted") => true,
        Some("refused") => false,
        _ => return Err(bad_request("« rows[].outcome » vaut accepted ou refused".to_owned())),
    };
    let detail = arranged(&row["detail"], "detail")?;
    if !matches!(&detail, Ordered::Object(_)) && detail != Ordered::List(Vec::new()) {
        return Err(bad_request(
            "« rows[].detail » est un objet, ou une liste vide".to_owned(),
        ));
    }

    Ok(Row {
        sequence: integer(row, "sequence")?,
        seat,
        kind: string(&row["kind"], "rows[].kind")?,
        rule: string(&row["rule"], "rows[].rule")?,
        action_id: string(&row["actionId"], "rows[].actionId")?,
        alternatives: list(&row["alternatives"], "rows[].alternatives")?
            .iter()
            .map(alternative)
            .collect::<Read<Vec<Alternative>>>()?,
        detail,
        accepted,
    })
}

fn alternative(value: &Value) -> Read<Alternative> {
    let action = object(value, "rows[].alternatives[]")?;
    let designates = action.get("designates").and_then(Value::as_array).map(|designates| {
        let identities = designates.iter().map(|piece| piece.as_str().map(str::to_owned));
        identities.collect::<Option<Vec<String>>>()
    });
    let (Some(id), Some(Some(designates))) = (action.get("id").and_then(Value::as_str), designates) else {
        return Err(bad_request(
            "une action de « rows[].alternatives » porte « id », une chaîne, et « designates », une liste de chaînes"
                .to_owned(),
        ));
    };

    Ok(Alternative {
        id: id.to_owned(),
        designates,
        action: arranged(value, "action")?,
    })
}

/// <a id="l-ordre-des-clefs"></a>
/// Ce qui a été stocké, remis dans l'ordre où le PHP l'écrit : le corps d'une requête n'en a pas. `parent` est la clef qui
/// porte `value` ; une clef que ce moteur ne connaît pas est gardée, après les autres. Un objet vide est la liste vide du
/// PHP.
fn arranged(value: &Value, parent: &str) -> Read<Ordered> {
    Ok(match value {
        Value::Null => Ordered::Null,
        Value::Bool(value) => Ordered::Bool(*value),
        Value::Number(number) => Ordered::Integer(
            number
                .as_i64()
                .ok_or_else(|| bad_request(format!("« {parent} » porte {number}, qui n'est pas un entier")))?,
        ),
        Value::String(text) => Ordered::Text(text.clone()),
        Value::Array(values) => {
            let values = values.iter().map(|value| arranged(value, parent));
            Ordered::List(values.collect::<Read<Vec<Ordered>>>()?)
        }
        Value::Object(entries) if entries.is_empty() => Ordered::List(Vec::new()),
        Value::Object(entries) => {
            let order = written_order(parent);
            let place = |key: &str| order.iter().position(|known| *known == key).unwrap_or(order.len());
            let mut keys: Vec<&String> = entries.keys().collect();
            keys.sort_by_key(|key| place(key));
            let written = keys
                .into_iter()
                .map(|key| Ok((key.clone(), arranged(&entries[key], key)?)));
            Ordered::Object(written.collect::<Read<Vec<(String, Ordered)>>>()?)
        }
    })
}

/// Les clefs de chaque objet qu'une ligne stocke, `CyberpunkDecisionRow` en tête.
fn written_order(parent: &str) -> &'static [&'static str] {
    match parent {
        "detail" => &["fact", "effect", "asked", "conceded"],
        "fact" => &fact::KEYS,
        "effect" => &request::EFFECT_ASK_KEYS,
        "action" => &request::LEGAL_ACTION_KEYS,
        _ => &[],
    }
}

fn list<'a>(value: &'a Value, key: &str) -> Read<&'a Vec<Value>> {
    value
        .as_array()
        .ok_or_else(|| bad_request(format!("« {key} » est une liste")))
}

fn object<'a>(value: &'a Value, key: &str) -> Read<&'a Map<String, Value>> {
    value
        .as_object()
        .ok_or_else(|| bad_request(format!("« {key} » est un objet")))
}
