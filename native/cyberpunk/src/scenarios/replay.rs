//! Un cas rejoué par les routes du moteur ([`crate::routes::handle`]), exactement comme le service les sert : chaque
//! geste est une requête, bâtie de l'état que le geste précédent a laissé, et sa réponse se compare à l'octet à celle
//! du PHP.

use engine_core::{EngineRequest, GameRoute, Outcome};
use serde_json::{Map, Value, json};
use sha2::{Digest, Sha256};

use super::book::{self, Book};
use super::register::{Cause, Difference, Found};
use crate::chance::{Chance, DrawList};
use crate::ordered::Ordered;
use crate::referee::{Referee, Unserved};
use crate::routes;
use crate::state::{self, to_php_json};

/// Le PHP lève sur l'offre d'un tour demandée sans lecteur de cartes, et le Rust y rend sa garde « non portée » : les
/// deux refusent de bâtir une offre sans cartes. Le service a toujours ses cartes, il ne peut pas rencontrer ce cas.
/// Les autres exceptions attendues se comparent par leur message, que la route rend en `400`.
const RAISED_AS_A_GUARD: &[(&str, &str)] = &[(
    "The offer of the `main_phase` request reads the cards: give it a CharacteristicsReader (fiche E8/1.5).",
    "le jeu quand l'export suivi des cartes ne se lit pas",
)];

/// Les livres d'un cas : celui de ses pas imposés et de ses réponses, celui de ses offres. `None` : l'export suivi.
#[derive(Clone, Copy)]
pub struct Books {
    pub played: Option<&'static Book>,
    pub offered: Option<&'static Book>,
}

/// Où l'état commence dans une réponse : il en est la dernière clef.
const STATE: &str = "\"state\":{\"version\":\"1.15\",\"payload\":";

/// Joue le cas ; le premier geste qui ne rend pas l'attendu l'arrête.
pub fn play(case: &Ordered, books: Books) -> Result<Found, String> {
    let value = |key: &str| -> Result<Value, String> {
        serde_json::to_value(case.get(key).ok_or(format!("« {key} » manque"))?).map_err(|error| error.to_string())
    };
    let declared = value("declared")?;
    let mut state = value("start")?;
    let Some(Ordered::List(gestures)) = case.get("gestures") else {
        return Err("« gestures » manque".to_owned());
    };
    for (rank, gesture) in gestures.iter().enumerate() {
        let route = gesture.get("route").and_then(Ordered::text).ok_or("« route » manque")?;
        let expected = gesture.get("expected").ok_or("« expected » manque")?;
        let request = request(route, gesture, &state, &declared)?;
        let book = if route == "legal-actions" {
            books.offered
        } else {
            books.played
        };
        let outcome = book::playing(book, || routes::handle(&request));
        if let Outcome::NotMigrated { message } = &outcome {
            let guard = book::playing(book, || why(&request));
            let says = guard.clone().unwrap_or_else(|| message.clone());
            if message_raised(expected).is_some_and(|php| RAISED_AS_A_GUARD.contains(&(php, &says))) {
                continue;
            }
            return Ok(Found::Unplayable {
                gesture: rank,
                of: gestures.len(),
                route: route.to_owned(),
                cause: guard.map_or(Ok(Cause::RouteNotServed), |guard| Cause::of(&guard))?,
                says,
            });
        }
        match judged(&outcome, expected)? {
            Judged::Same(next) => state = next.unwrap_or(state),
            Judged::Differs(rust) => {
                return Ok(Found::Differs {
                    gesture: rank,
                    route: route.to_owned(),
                    of: gestures.len(),
                    difference: Difference::between(&to_php_json(expected), &rust),
                });
            }
        }
    }

    Ok(Found::Replayed {
        gestures: gestures.len(),
    })
}

enum Judged {
    /// La réponse du PHP, à l'octet ; l'état qu'elle laisse quand elle en porte un.
    Same(Option<Value>),
    Differs(String),
}

fn request(route: &str, gesture: &Ordered, state: &Value, declared: &Value) -> Result<EngineRequest, String> {
    let mut body = Map::from_iter([("state".to_owned(), state.clone())]);
    if route == "advance" || route == "answer" {
        body.insert("declared".to_owned(), declared.clone());
    }
    if let Some(Ordered::Object(asked)) = gesture.get("request") {
        for (key, value) in asked {
            body.insert(
                key.clone(),
                serde_json::to_value(value).map_err(|error| error.to_string())?,
            );
        }
    }
    let route = match route {
        "advance" => GameRoute::Advance,
        "answer" => GameRoute::Answer,
        "legal-actions" => GameRoute::LegalActions,
        "concede" => GameRoute::Concede,
        other => return Err(format!("route inconnue : {other}")),
    };

    Ok(EngineRequest { route, body })
}

fn judged(outcome: &Outcome, expected: &Ordered) -> Result<Judged, String> {
    let given = match outcome {
        Outcome::Answered(result) => format!("{{\"result\":{}}}", result.as_str()),
        Outcome::Refused(refusal) => {
            let refusal = Ordered::Object(vec![
                ("code".to_owned(), Ordered::Text(refusal.code.clone())),
                (
                    "rule".to_owned(),
                    refusal.rule.clone().map_or(Ordered::Null, Ordered::Text),
                ),
                ("message".to_owned(), Ordered::Text(refusal.message.clone())),
            ]);
            to_php_json(&Ordered::Object(vec![("refusal".to_owned(), refusal)]))
        }
        Outcome::BadRequest { message } if message_raised(expected) == Some(message) => return Ok(Judged::Same(None)),
        other => return Ok(Judged::Differs(format!("{other:?}"))),
    };
    let left = given
        .split_once(STATE)
        .map(|(_, payload)| &payload[..payload.len() - 3]);
    let hashed = expected
        .get("result")
        .and_then(|result| result.get("state"))
        .and_then(|state| state.get("sha256"));
    let compared = match (left, hashed) {
        (Some(payload), Some(_)) => given.replace(
            &format!("\"payload\":{payload}}}"),
            &format!("\"sha256\":\"{}\"}}", sha256(payload)),
        ),
        _ => given.clone(),
    };
    if compared != to_php_json(expected) {
        return Ok(Judged::Differs(compared));
    }
    let next = left.map(|payload| -> Result<Value, String> {
        let payload: Value = serde_json::from_str(payload).map_err(|error| error.to_string())?;
        Ok(json!({"version": state::CURRENT, "payload": payload}))
    });

    Ok(Judged::Same(next.transpose()?))
}

/// Le message de l'exception que le PHP a levée sur ce geste.
fn message_raised(expected: &Ordered) -> Option<&str> {
    expected.get("raises")?.get("message")?.text()
}

fn sha256(payload: &str) -> String {
    Sha256::digest(payload.as_bytes())
        .iter()
        .map(|byte| format!("{byte:02x}"))
        .collect()
}

/// Ce que la garde non portée dit : la route la tait, l'arbitre la nomme. `None` quand la route entière n'est pas
/// servie.
fn why(request: &EngineRequest) -> Option<String> {
    let not_ported = match request.route {
        GameRoute::Advance => {
            let read = routes::advance(&request.body).ok()?;
            let referee = Referee::new(routes::chance(&read.state, read.declared.as_ref()).ok()?);
            match referee.advance(&read.state).err()? {
                Unserved::NotPorted(not_ported) => not_ported,
                _ => return None,
            }
        }
        GameRoute::Answer => {
            let read = routes::answer(&request.body).ok()?;
            let referee = Referee::new(routes::chance(&read.state, read.declared.as_ref()).ok()?);
            match referee.answer(&read.state, read.seat, &read.action).err()? {
                Unserved::NotPorted(not_ported) => not_ported,
                _ => return None,
            }
        }
        GameRoute::LegalActions => {
            let state = routes::legal_actions(&request.body).ok()?;
            let source = Chance::for_game(state.seed, state.seed.is_none().then(DrawList::default)).ok()?;
            Referee::new(source).offer(&state).err()?
        }
        _ => return None,
    };

    Some(not_ported.what)
}
