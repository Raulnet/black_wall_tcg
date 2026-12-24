//! `CyberpunkLegendCall` — ce que dit le bouton « Call a Legend » d'une Legend face cachée (E9/5.6.1), toujours là :
//! son prix, et la raison quand l'appel n'est pas offert. `None` sans siège, la partie finie, ou quand le siège n'a pas
//! de Legend face cachée (11.14.1.1).
//!
//! <a id="la-raison"></a>
//! **Interrogé en Main Phase ou en React Step**, la raison est le refus de l'offre elle-même
//! ([`call_rules::refusal`]). Sinon, la première qui tient : déjà appelée ce tour, un effet qui attend une réponse, le
//! tour de l'autre, une autre phase, puis un effet ou une attaque en cours. Aucune ne nomme une carte.

use serde::Serialize;

use super::Reading;
use crate::referee::Guard;
use crate::request::{ActionKind, ActionVerdict, LegalAction};
use crate::state::{Phase, RequestKind};
use crate::turn::call_rules;

const CALLED: Reason = Reason::of("called", "11.14.2", "une Legend a déjà été appelée ce tour");
const EDDIES: Reason = Reason::of("eddies", "11.1.2", "pas assez d'€$ payables");
const TURN: Reason = Reason::of("turn", "11.14.2.1", "ce n'est pas votre tour");
const PHASE: Reason = Reason::of("phase", "11.14.2.1", "hors de la Main Phase");
const EFFECT_PENDING: Reason = Reason::of("pending", "10.11.1", "une demande est en cours");
const ATTACK_PENDING: Reason = Reason::of("pending", "9.1", "une demande est en cours");

#[derive(Serialize)]
pub struct LegendCall {
    label: &'static str,
    cost: i64,
    reason: Option<Reason>,
}

#[derive(Serialize)]
struct Reason {
    cause: &'static str,
    rule: &'static str,
    text: &'static str,
}

impl Reason {
    const fn of(cause: &'static str, rule: &'static str, text: &'static str) -> Reason {
        Reason { cause, rule, text }
    }
}

pub fn of(reading: &Reading) -> Result<Option<LegendCall>, Guard> {
    let state = reading.state();
    let Some(viewer) = reading.viewer().filter(|_| state.result.is_none()) else {
        return Ok(None);
    };
    let mut legends = state.seats[viewer as usize].zones.legends.iter();
    let Some(legend) = legends.find(|card| !card.face_up && card.equipped_to.is_none()) else {
        return Ok(None);
    };

    Ok(Some(LegendCall {
        label: ActionKind::CallLegend.label(),
        cost: call_rules::cost(reading.question(), viewer)?,
        reason: reason(reading, viewer, &legend.id)?,
    }))
}

/// [La raison](self#la-raison), `None` quand l'appel est offert.
fn reason(reading: &Reading, viewer: i64, legend: &str) -> Result<Option<Reason>, Guard> {
    let state = reading.state();
    let request = state.request.as_ref();
    let asked = request
        .filter(|request| request.seat == viewer)
        .map(|request| request.kind);
    match asked {
        Some(RequestKind::MainPhase) => return refused(reading, viewer, ActionKind::CallLegend, legend),
        Some(RequestKind::React) => return refused(reading, viewer, ActionKind::ReactCallLegend, legend),
        _ => {}
    }

    Ok(Some(if state.seats[viewer as usize].called_this_turn.is_some() {
        CALLED
    } else if request.is_some_and(|request| request.kind.is_effect()) {
        EFFECT_PENDING
    } else if state.active_seat != Some(viewer) {
        TURN
    } else if state.phase != Some(Phase::Main) {
        PHASE
    } else if request.is_none() {
        EFFECT_PENDING
    } else {
        ATTACK_PENDING
    }))
}

fn refused(reading: &Reading, viewer: i64, kind: ActionKind, legend: &str) -> Result<Option<Reason>, Guard> {
    let action = LegalAction::new(kind, vec![legend.to_owned()])
        .map_err(|error| Guard::invalid("inconsistent_action", error.to_string()))?;
    let Some(ActionVerdict::Refused { rule, .. }) = call_rules::refusal(reading.question(), viewer, &action)? else {
        return Ok(None);
    };

    match rule.as_str() {
        "11.14.2" => Ok(Some(CALLED)),
        "11.1.2" => Ok(Some(EDDIES)),
        _ => Err(Guard::raised(
            "LogicException",
            format!("An unread refusal of a call: {rule}."),
        )),
    }
}
