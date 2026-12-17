//! `Request\Turn\RollInRules` et l'offre de la demande `roll_in` que `Request\Turn\TurnOffer` en tire (fiche 3.4).
//!
//! `roll_gig` — 8.6.5.1 : « Choose a Gig from your fixer area », et 8.6.5.1.1 : « You may only choose the d20 if there
//! are no other Gigs in your fixer area ». Le siège choisit le dé, jamais sa valeur : elle se tire à la conséquence
//! ([`super::roll_in`]).
//!
//! **Une seule définition de « légal »**, comme en PHP : les candidats (un `roll_gig` par dé de la Fixer area du siège
//! demandé, dans l'ordre de la liste) que la règle ne refuse pas forment l'offre ; la même règle dit pourquoi une
//! action de la demande hors de l'offre est refusée ([`Reading`], la `\Closure` que `TurnOffer` donne à `Offer`).

use crate::request::{ActionKind, ActionVerdict, LegalAction, Offer, PendingRequest, RefusalReading, designation};
use crate::state::{DieIdentity, DieShape, GameState, GigDie};

use super::index;

/// `TurnOffer::offer()` pour `roll_in` : les candidats que `refusal()` laisse passer, triés par identifiant par
/// [`Offer::new`]. `None` pour une offre vide (une Fixer area vide), que le PHP refuse en levant — l'invariant
/// `roll_in_empty_fixer` dit qu'aucun état relu ne la porte.
pub(crate) fn offer(state: &GameState, request: &PendingRequest) -> Option<Offer> {
    let seat = request.seat;
    let legal = candidates(state, seat)
        .into_iter()
        .filter(|action| refusal(state, seat, action).is_none())
        .collect();

    Offer::new(request.clone(), legal, None).ok()
}

/// `RollInRules::candidates()` : un `roll_gig` par dé de la Fixer area du siège, désigné `s{propriétaire}-{forme}`.
fn candidates(state: &GameState, seat: i64) -> Vec<LegalAction> {
    fixer(state, seat)
        .iter()
        .map(|die| {
            let designation = designation::die(&DieIdentity {
                owner: die.owner,
                shape: die.shape,
            });
            // Une désignation de dé est une identité valide : `LegalAction::new` ne la refuse pas.
            LegalAction::new(ActionKind::RollGig, vec![designation]).expect("un dé désigné")
        })
        .collect()
}

/// `RollInRules::refusal()` : la première condition qui échoue, dans l'ordre du PHP, avec sa règle et son message mot
/// pour mot — une seule pièce désignée (`Board::arity`), un dé de la Fixer area du siège (8.6.5.1), le d20 seulement
/// s'il y est seul (8.6.5.1.1) ; `None` quand rien ne refuse.
pub(crate) fn refusal(state: &GameState, seat: i64, action: &LegalAction) -> Option<ActionVerdict> {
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
    let fixer = fixer(state, seat);
    let die = designation::die_of(&designates[0]);
    let held = die.as_ref().is_some_and(|die| fixer.iter().any(|one| names(die, one)));
    let Some(die) = die.filter(|_| held) else {
        return Some(ActionVerdict::refuse(
            "8.6.5.1",
            format!("{} is not a Gig of the fixer area of seat {seat}.", designates[0]),
        ));
    };
    if die.shape == DieShape::D20 && fixer.len() > 1 {
        return Some(ActionVerdict::refuse(
            "8.6.5.1.1",
            format!(
                "The d20 is chosen only when no other Gig is left in the fixer area; seat {seat} has {}.",
                fixer.len()
            ),
        ));
    }

    None
}

/// `DieIdentity::names()` : le même propriétaire et la même forme ; la valeur ne compte pas.
pub(crate) fn names(die: &DieIdentity, one: &GigDie) -> bool {
    die.owner == one.owner && die.shape == one.shape
}

/// `$state->seat($seat)->dice(ZoneKind::Fixer)`.
fn fixer(state: &GameState, seat: i64) -> &[GigDie] {
    &state.seats[index(seat)].zones.fixer
}

/// La lecture des règles que l'offre de `roll_in` porte : pour une action `roll_gig` hors de l'offre, le refus de
/// [`refusal`] sur l'état et le siège DEMANDÉ (`$request->seat`, comme `TurnOffer`).
pub(crate) struct Reading<'a> {
    pub state: &'a GameState,
    pub seat: i64,
}

impl RefusalReading for Reading<'_> {
    fn refusal(&self, action: &LegalAction) -> Option<ActionVerdict> {
        // `in_array($action->kind, $rule->kinds())` : seule `roll_gig` est une action de ces règles.
        if action.kind() != ActionKind::RollGig {
            return None;
        }
        refusal(self.state, self.seat, action)
    }
}
