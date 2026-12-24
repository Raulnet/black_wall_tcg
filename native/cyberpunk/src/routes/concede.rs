//! La route `concede` (cyberpunk E12/3.4) : un siège concède (1.16), qu'il soit demandé ou non, à tout moment d'une partie
//! qui n'est pas finie, mise en place comprise. La règle est [`concession::of`] ; la route n'écrit que sa réponse.
//!
//! Aucun fait : une concession n'est pas une réponse à une demande, et le PHP n'en écrit pas. Refuser une partie pas
//! commencée est une règle de la session (`CyberpunkSessionConcede`), jamais du moteur.

use engine_core::{Outcome, RawJson, Refusal};
use serde::Serialize;
use serde_json::{Map, Value};

use super::{Read, bad_request, exact_keys, game_state, integer};
use crate::referee::Versioned;
use crate::referee::concession::{self, Refused};
use crate::state::{GameState, to_php_json};
use crate::view::readings::{self, Ending};

/// `concede` : l'état, et le siège qui concède.
#[derive(Debug, Clone, PartialEq)]
pub struct ConcedeRequest {
    pub state: GameState,
    /// Un entier quelconque : la règle refuse elle-même ce qui n'est pas un siège, avec le message du PHP.
    pub seat: i64,
}

#[derive(Serialize)]
struct Conceded<'a> {
    result: Option<Ending>,
    state: Versioned<'a>,
}

pub fn read(body: &Map<String, Value>) -> Read<ConcedeRequest> {
    exact_keys(body, &["state", "seat"])?;

    Ok(ConcedeRequest {
        state: game_state(body)?,
        seat: integer(body, "seat")?,
    })
}

/// `200 {"result": …, "state": …}`, la fin écrite comme `view` l'écrit ; une partie déjà finie → `422 game_over`, la
/// règle de sa fin et le message du PHP ; un siège qui n'est pas 0 ou 1 → `400 bad_request`.
pub fn serve(read: &ConcedeRequest) -> Read<Outcome> {
    match concession::of(&read.state, read.seat) {
        Ok(over) => Ok(Outcome::Answered(RawJson::new(to_php_json(&Conceded {
            result: readings::result(&over),
            state: Versioned::of(&over),
        })))),
        Err(refused @ Refused::Seat(_)) => Err(bad_request(refused.to_string())),
        Err(refused @ Refused::AlreadyEnded { cause, .. }) => Ok(Outcome::Refused(Refusal {
            code: "game_over".to_owned(),
            rule: Some(cause.rule().to_owned()),
            message: refused.to_string(),
        })),
    }
}
