//! `Request\Turn\StealRules` et l'offre de la demande `steal` (fiche 3.15).
//!
//! `steal_gig` — 11.5.1.4 : l'attaquant choisit les Gigs UN à UN, dans la Gig area qui défend, quel que soit leur
//! propriétaire ou leur valeur, jamais deux fois le même (11.5.1.4.2). Aucun dé ne bouge pendant les choix ; c'est
//! [`super::steal`] qui les déplace ensemble quand la demande se ferme. Un Gig qu'une interdiction protège de l'attaquant
//! n'est pas offert : elles s'appliquent AVANT le choix (11.5.1.3, ADR 0904), par le lecteur que le vol d'un effet lit aussi
//! ([`StealBars`]).

use crate::effect::persistent::Question;
use crate::referee::Guard;
use crate::request::{ActionKind, ActionVerdict, LegalAction, Offer, PendingRequest, RequestKind, designation};
use crate::state::{DieIdentity, GameState, GigDie};

use super::index;
use super::play_rules::book;
use super::restrictions::StealBars;
use crate::effect::thief::Thief;

/// `TurnOffer::offer()` pour `steal` : un candidat par dé de la Gig area adverse, celui déjà choisi et celui interdit
/// refusés, trié par identifiant par [`Offer::new`]. Une offre vide est refusée par le PHP ; le Rust le nomme au lieu de lever.
pub(crate) fn offer(state: &GameState, request: &PendingRequest) -> Result<Offer, Guard> {
    let seat = request.seat;
    let question = Question::of(state, book()?);
    let bars = bars(&question, seat)?;
    let legal = candidates(state, seat)
        .into_iter()
        .filter(|action| refusal(state, seat, action, bars.as_ref()).is_none())
        .collect();

    Offer::new(request.clone(), legal, None)
        .map_err(|invalid| Guard::invalid("inconsistent_offer", format!("l'offre de `steal` ({invalid})")))
}

/// Le jugement d'une réponse à la demande `steal`, dans l'ordre d'`Offer::judge()` : le siège demandé, l'identifiant,
/// puis le refus de `StealRules` pour une action de cette demande qui n'est pas offerte.
pub(crate) fn judge(
    state: &GameState,
    request: &PendingRequest,
    seat: i64,
    action_id: &str,
) -> Result<ActionVerdict, Guard> {
    let kind = request.kind;
    if seat != request.seat {
        return Ok(ActionVerdict::refuse(
            kind.rule(),
            format!(
                "Seat {seat} is not asked: the `{}` request waits for seat {}.",
                kind.as_str(),
                request.seat
            ),
        ));
    }
    let action = match LegalAction::parse(action_id) {
        Some(action) if action.kind().request() == RequestKind::Steal => action,
        _ => {
            return Ok(ActionVerdict::refuse(
                kind.rule(),
                format!(
                    "\"{action_id}\" is not a legal action of the `{}` request.",
                    kind.as_str()
                ),
            ));
        }
    };
    let question = Question::of(state, book()?);
    let bars = bars(&question, seat)?;

    Ok(match refusal(state, seat, &action, bars.as_ref()) {
        Some(refused) => refused,
        None => ActionVerdict::accept(action),
    })
}

/// Les interdictions qui couvrent l'attaquant, `None` sans attaque en cours.
fn bars<'a>(question: &Question<'a>, seat: i64) -> Result<Option<StealBars<'a>>, Guard> {
    question
        .state()
        .attack
        .as_ref()
        .map(|attack| StealBars::of(question, &Thief::in_play(&attack.attacker), seat))
        .transpose()
}

/// `StealRules::candidates()` : tous les dés de la Gig area du siège adverse, dans l'ordre de la zone. Les dés déjà
/// choisis y figurent encore — c'est [`refusal`] qui les écarte de l'offre.
fn candidates(state: &GameState, seat: i64) -> Vec<LegalAction> {
    defending(state, seat)
        .iter()
        .map(|die| {
            let identity = DieIdentity {
                owner: die.owner,
                shape: die.shape,
            };
            LegalAction::new(ActionKind::StealGig, vec![designation::die(&identity)]).expect("un dé désigné")
        })
        .collect()
}

/// `StealRules::refusal()`, dans l'ordre du PHP : une seule désignation (`Board::arity`), un dé présent dans la Gig
/// area adverse (11.5.1.4), qu'aucune interdiction ne protège (11.5.1.3, ce que le PHP ne refusait pas), puis pas déjà
/// choisi (11.5.1.4.2). `None` quand rien ne refuse.
fn refusal(state: &GameState, seat: i64, action: &LegalAction, bars: Option<&StealBars>) -> Option<ActionVerdict> {
    let designates = action.designates();
    if designates.len() != 1 {
        return Some(ActionVerdict::refuse(
            action.kind().rule(),
            format!(
                "`{}` designates 1 piece(s), not {}.",
                action.kind().as_str(),
                designates.len()
            ),
        ));
    }
    let die = designation::die_of(&designates[0]);
    let held = die
        .as_ref()
        .and_then(|die| defending(state, seat).iter().find(|one| names(die, one)));
    let (Some(die), Some(held)) = (die, held) else {
        return Some(ActionVerdict::refuse(
            "11.5.1.4",
            format!(
                "{} is not a Gig of the defending Gig area of seat {}.",
                designates[0],
                1 - seat
            ),
        ));
    };
    if let Some(bar) = bars.and_then(|bars| bars.on(held)) {
        return Some(ActionVerdict::refuse(
            "11.5.1.3",
            format!(
                "{} can't be stolen: « {} » ({}) takes precedence.",
                designates[0], bar.node.text, bar.card
            ),
        ));
    }
    let already = state.attack.as_ref().is_some_and(|attack| {
        attack
            .chosen
            .iter()
            .any(|chosen| chosen.owner == die.owner && chosen.shape == die.shape)
    });
    if already {
        return Some(ActionVerdict::refuse(
            "11.5.1.4.2",
            format!("{} is already chosen: each Gig is chosen once.", designates[0]),
        ));
    }

    None
}

/// `DieIdentity::names()` : même propriétaire et même forme, la valeur ne compte pas.
fn names(die: &DieIdentity, one: &GigDie) -> bool {
    die.owner == one.owner && die.shape == one.shape
}

/// `$state->seat(1 - $seat)->dice(ZoneKind::Gig)`.
fn defending(state: &GameState, seat: i64) -> &[GigDie] {
    &state.seats[index(1 - seat)].zones.gig
}
