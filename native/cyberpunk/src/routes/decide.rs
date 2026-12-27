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
//!
//! **`mcts` lit `search`** ([`super::search`]) et rend `scores` : une note par action offerte, clef tue par tout autre.

use engine_core::{Outcome, Refusal};
use serde::Serialize;
use serde_json::{Map, Value};

use super::{Read, answered, bad_request, declared, game_state, integer, keys, resting, search, string};
use crate::ordered::Ordered;
use crate::policy::{CpuBehaviour, PolicyAnswer, Score};
use crate::request::ActionVerdict;
use crate::search::SearchSettings;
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
    /// Une partie à graine : un comportement de la liste fermée, et les réglages de sa recherche s'il cherche.
    Behaviour(CpuBehaviour, Option<SearchSettings>),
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
    #[serde(skip_serializing_if = "Option::is_none")]
    scores: Option<Ordered>,
}

/// Le corps, jugé dans cet ordre : les clefs, l'état, la déclaration (la graine OU elle, puis ce qu'elle porte), le
/// siège, puis `behaviour`, `answered` et `search`.
pub fn read(body: &Map<String, Value>) -> Read<DecideRequest> {
    keys(
        body,
        &["state", "declared", "seat", "behaviour", "answered"],
        &["search"],
    )?;
    let state = game_state(body)?;
    let declared = declared(body, &state)?;
    let seat = integer(body, "seat")?;
    if !(0..=1).contains(&seat) {
        return Err(bad_request(format!("A seat is 0 or 1, not {seat}.")));
    }
    let decider = match declared {
        Some(declared) => Decider::Declared(declared_answer(body, &declared, seat)?),
        None => behaviour(body)?,
    };

    Ok(DecideRequest { state, seat, decider })
}

/// `200 {"decision": …}` ; un siège qui n'est pas demandé, ou aucune demande ouverte → `422 action_refused` ; un état que
/// l'arbitre ne sert pas, comme pour `legal-actions` ; un comportement qui ne peut pas répondre → `400 bad_request`.
pub fn serve(read: &DecideRequest) -> Read<Outcome> {
    let Some(offer) = resting(&read.state)?.offer(&read.state)? else {
        return Ok(refused(&ActionVerdict::nothing_to_decide(read.state.turn, read.seat)));
    };
    if let Some(refusal) = offer.not_asked(read.seat) {
        return Ok(refused(&refusal));
    }

    let written = match &read.decider {
        Decider::Declared(answer) => write(answer.as_deref().map(|action_id| Decision {
            action_id,
            decided_by: DECLARED,
            scores: None,
        })),
        Decider::Behaviour(behaviour, search) => {
            let answer = behaviour
                .respondent(*search)
                .and_then(|respondent| respondent.answer(&read.state, &offer))
                .map_err(|error| bad_request(error.message))?;
            write(Some(decision(&answer)))
        }
    };

    Ok(answered(written))
}

fn decision(answer: &PolicyAnswer) -> Decision<'_> {
    Decision {
        action_id: &answer.action_id,
        decided_by: &answer.decided_by,
        scores: answer.scores.as_deref().map(scores),
    }
}

/// `detail.scores` d'une ligne de décision : par action offerte, combien de tirages l'ont essayée — l'action rendue a la plus
/// haute note — et leurs issues pour le siège ; des exemplaires réunis, la première les porte toutes. Aucune lecture n'y est décisive : une recherche n'en pondère aucune.
fn scores(scores: &[Score]) -> Ordered {
    let entry = |score: &Score| {
        let count = score.count;
        Ordered::object([
            ("score", i64::from(count.playouts()).into()),
            ("decisive", Ordered::Null),
            ("wins", i64::from(count.wins).into()),
            ("draws", i64::from(count.draws).into()),
            ("losses", i64::from(count.losses).into()),
        ])
    };

    Ordered::Object(
        scores
            .iter()
            .map(|score| (score.action_id.clone(), entry(score)))
            .collect(),
    )
}

fn write(decision: Option<Decision<'_>>) -> String {
    to_php_json(&Decided { decision })
}

fn refused(verdict: &ActionVerdict) -> Outcome {
    Outcome::Refused(Refusal {
        code: "action_refused".to_owned(),
        rule: verdict.rule().map(str::to_owned),
        message: verdict.reason().unwrap_or_default().to_owned(),
    })
}

/// Le comportement d'une partie à graine, `answered` valant `null`, et `search`, que `mcts` exige et qu'aucun autre ne lit.
fn behaviour(body: &Map<String, Value>) -> Read<Decider> {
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

    let behaviour = CpuBehaviour::from_name(&name).map_err(|unknown| bad_request(unknown.message))?;
    let search = search(body)?;
    if search.is_some() && behaviour != CpuBehaviour::Mcts {
        return Err(bad_request(format!(
            "« search » se tait : le comportement {name} ne cherche pas"
        )));
    }
    behaviour
        .respondent(search)
        .map_err(|error| bad_request(error.message))?;

    Ok(Decider::Behaviour(behaviour, search))
}

/// La réponse que la déclaration donne au siège, au rang `answered`, `behaviour` valant `null`.
fn declared_answer(body: &Map<String, Value>, declared: &Map<String, Value>, seat: i64) -> Read<Option<String>> {
    if !body["behaviour"].is_null() {
        return Err(bad_request(
            "« behaviour » vaut null : la partie est déclarée, aucun comportement n'y répond".to_owned(),
        ));
    }
    if body.contains_key("search") {
        return Err(bad_request(
            "« search » se tait : la partie est déclarée, rien n'y cherche".to_owned(),
        ));
    }
    let rank = body["answered"].as_u64().ok_or_else(|| {
        bad_request("« answered » est le nombre de réponses que le siège a données, un entier d'au moins 0".to_owned())
    })?;

    setup::declared_answer(declared, seat, rank).map_err(bad_request)
}
