//! Une partie jouée une fois, de son origine à son dernier coup, et ce que chaque corpus en note : chaque pas imposé,
//! chaque demande à son repos avec la réponse donnée, l'arrivée.

use engine_cyberpunk::policy::Respondent;
use engine_cyberpunk::referee::{Answer, Referee, StepTaken};
use engine_cyberpunk::request::Offer;
use engine_cyberpunk::setup;
use engine_cyberpunk::state::GameState;
use serde_json::{Map, Value};

/// Plus de coups qu'aucune partie n'en a : au-delà, elle ne finit pas (la borne de `DeclaredGame` en PHP).
const BOUND: usize = 50_000;

/// Ce qu'un corpus note d'une partie.
pub trait Recorder {
    /// L'état avant chaque pas et chaque réponse, l'origine comprise.
    fn at(&mut self, _state: &GameState) -> Result<(), String> {
        Ok(())
    }

    /// Un pas imposé pris depuis `before`.
    fn step(&mut self, _before: &GameState, _step: &StepTaken) -> Result<(), String> {
        Ok(())
    }

    /// Une demande ouverte au repos `state`, et la réponse acceptée.
    fn answer(&mut self, _state: &GameState, _offer: &Offer, _answer: &Answer) -> Result<(), String> {
        Ok(())
    }

    /// L'arrivée, quand la partie finit sans demande ouverte.
    fn end(&mut self, _state: &GameState) -> Result<(), String> {
        Ok(())
    }
}

/// Qui répond : le comportement des parties mesurées, ou la déclaration d'une fixture — qui peut n'avoir plus rien à
/// dire, et la partie s'arrête sur sa demande.
pub enum Answerer<'a> {
    Behaviour(Respondent),
    Declared(&'a Map<String, Value>),
}

impl Answerer<'_> {
    /// `ranks` : combien de réponses chaque siège a déjà données.
    fn next(&self, state: &GameState, offer: &Offer, ranks: [u64; 2]) -> Result<Option<String>, String> {
        match self {
            Answerer::Behaviour(respondent) => respondent
                .answer(state, offer)
                .map(|answer| Some(answer.action_id))
                .map_err(|error| error.message),
            Answerer::Declared(declaration) => {
                let seat = offer.request().seat;
                setup::declared_answer(declaration, seat, ranks[seat as usize])
            }
        }
    }
}

pub fn walk(
    referee: &Referee,
    origin: &GameState,
    answerer: &Answerer<'_>,
    recorders: &mut [&mut dyn Recorder],
) -> Result<(), String> {
    let mut state = origin.clone();
    let mut ranks = [0; 2];
    for _ in 0..BOUND {
        for recorder in &mut *recorders {
            recorder.at(&state)?;
        }
        if let Some(step) = referee.advance(&state).map_err(|refused| refused.to_string())? {
            for recorder in &mut *recorders {
                recorder.step(&state, &step)?;
            }
            state = step.state;
            continue;
        }
        let Some(offer) = referee.offer(&state).map_err(|refused| refused.to_string())? else {
            for recorder in &mut *recorders {
                recorder.end(&state)?;
            }
            return Ok(());
        };
        let Some(action) = answerer.next(&state, &offer, ranks)? else {
            return Ok(());
        };
        let seat = offer.request().seat;
        let answer = referee
            .answer(&state, seat, &action)
            .map_err(|refused| refused.to_string())?;
        if answer.fact.is_none() {
            let reason = answer.verdict.reason().unwrap_or_default();
            return Err(format!("« {action} » refusé : {reason}"));
        }
        for recorder in &mut *recorders {
            recorder.answer(&state, &offer, &answer)?;
        }
        ranks[seat as usize] += 1;
        state = answer.state;
    }

    Err(format!("aucune fin après {BOUND} coups"))
}
