//! La route `decide` (cyberpunk E12/2.2) : ce qu'un siège CPU répond à la demande ouverte, sans l'appliquer — le choix de
//! `CyberpunkSessionAdvance::choose()` du PHP.
//!
//! **Deux sources, jamais mêlées** : une partie à graine est répondue par le comportement nommé
//! ([`CpuBehaviour::respondent`]), une partie déclarée par sa déclaration, au rang que `answered` donne
//! (`DeclaredAnswers::at()`). Une clef qui ne sert pas à la source vaut `null` : un comportement nommé sur une partie
//! déclarée, où rien ne le lirait, est refusé plutôt qu'ignoré.
//!
//! **L'offre d'abord, comme en PHP**, dans les deux cas : un état dont l'offre lève est refusé même quand la déclaration
//! répondrait. Une réponse déclarée n'y est pas cherchée : c'est `answer` qui la juge.

use engine_core::{Outcome, RawJson, Refusal};
use serde::Serialize;
use serde_json::{Map, Value};

use super::{Read, bad_request, declared, exact_keys, game_state, integer, resting, served, string};
use crate::policy::CpuBehaviour;
use crate::request::ActionVerdict;
use crate::setup;
use crate::state::{GameState, to_php_json};

/// `DeclaredAnswers::DECIDED_BY`.
const DECLARED: &str = "declared";

/// `decide` : l'état, le siège qui répond, et ce qui répond pour lui.
#[derive(Debug, Clone, PartialEq)]
pub struct DecideRequest {
    pub state: GameState,
    pub seat: i64,
    pub decider: Decider,
}

/// Ce qui répond pour un siège.
#[derive(Debug, Clone, PartialEq)]
pub enum Decider {
    /// Une partie à graine : un comportement de la liste fermée.
    Behaviour(CpuBehaviour),
    /// Une partie déclarée : la réponse déclarée à ce rang, `None` quand la déclaration n'en a plus.
    Declared(Option<String>),
}

#[derive(Serialize)]
struct Decided<'a> {
    decision: Option<Decision<'a>>,
}

#[derive(Serialize)]
#[serde(rename_all = "camelCase")]
struct Decision<'a> {
    action_id: &'a str,
    decided_by: &'a str,
}

/// Le corps, jugé dans cet ordre : les clefs, l'état, la déclaration (la graine OU elle, puis ce qu'elle porte), le
/// siège, puis `behaviour` et `answered`.
pub fn read(body: &Map<String, Value>) -> Read<DecideRequest> {
    exact_keys(body, &["state", "declared", "seat", "behaviour", "answered"])?;
    let state = game_state(body)?;
    let declared = declared(body, &state)?;
    let seat = integer(body, "seat")?;
    if !(0..=1).contains(&seat) {
        return Err(bad_request(format!("A seat is 0 or 1, not {seat}.")));
    }
    let decider = match declared {
        Some(declared) => Decider::Declared(declared_answer(body, &declared, seat)?),
        None => Decider::Behaviour(behaviour(body)?),
    };

    Ok(DecideRequest { state, seat, decider })
}

/// `200 {"decision": …}` ; un siège qui n'est pas demandé, ou aucune demande ouverte → `422 action_refused` ; un état que
/// l'arbitre ne sert pas, comme pour `legal-actions` ; un comportement qui ne peut pas répondre → `400 bad_request`.
pub fn serve(read: &DecideRequest) -> Read<Option<Outcome>> {
    let offer = match resting(&read.state)?.offer(&read.state) {
        Ok(offer) => offer,
        Err(not_ported) => return served(Err(not_ported)),
    };
    let Some(offer) = offer else {
        return Ok(Some(refused(&ActionVerdict::nothing_to_decide(
            read.state.turn,
            read.seat,
        ))));
    };
    if let Some(refusal) = offer.not_asked(read.seat) {
        return Ok(Some(refused(&refusal)));
    }

    let written = match &read.decider {
        Decider::Declared(answer) => write(answer.as_deref().map(|action_id| (action_id, DECLARED))),
        Decider::Behaviour(behaviour) => {
            let answer = behaviour
                .respondent()
                .and_then(|respondent| respondent.answer(&read.state, &offer))
                .map_err(|error| bad_request(error.message))?;
            write(Some((&answer.action_id, &answer.decided_by)))
        }
    };

    Ok(Some(Outcome::Answered(RawJson::new(written))))
}

fn write(decision: Option<(&str, &str)>) -> String {
    to_php_json(&Decided {
        decision: decision.map(|(action_id, decided_by)| Decision { action_id, decided_by }),
    })
}

fn refused(verdict: &ActionVerdict) -> Outcome {
    Outcome::Refused(Refusal {
        code: "action_refused".to_owned(),
        rule: verdict.rule().map(str::to_owned),
        message: verdict.reason().unwrap_or_default().to_owned(),
    })
}

/// Le comportement d'une partie à graine, `answered` valant `null`.
fn behaviour(body: &Map<String, Value>) -> Read<CpuBehaviour> {
    if body["behaviour"].is_null() {
        return Err(bad_request(
            "« behaviour » nomme un comportement : la partie a une graine".to_owned(),
        ));
    }
    let name = string(&body["behaviour"], "behaviour")?;
    if !body["answered"].is_null() {
        return Err(bad_request(
            "« answered » vaut null : la partie a une graine, aucune réponse n'y est déclarée".to_owned(),
        ));
    }

    CpuBehaviour::from_name(&name).map_err(|unknown| bad_request(unknown.message))
}

/// La réponse que la déclaration donne au siège, au rang `answered`, `behaviour` valant `null`.
fn declared_answer(body: &Map<String, Value>, declared: &Map<String, Value>, seat: i64) -> Read<Option<String>> {
    if !body["behaviour"].is_null() {
        return Err(bad_request(
            "« behaviour » vaut null : la partie est déclarée, aucun comportement n'y répond".to_owned(),
        ));
    }
    let rank = body["answered"].as_u64().ok_or_else(|| {
        bad_request("« answered » est le nombre de réponses que le siège a données, un entier d'au moins 0".to_owned())
    })?;

    setup::declared_answer(declared, seat, rank).map_err(bad_request)
}
