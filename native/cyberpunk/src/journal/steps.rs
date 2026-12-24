//! `CyberpunkJournalSteps` — les lignes d'un rang qu'un pas imposé a écrit : les mélanges, les pioches, les d20 de la mise
//! en place et le Ready Step. Le pas est repris du rang d'avant et ne se lit que s'il laisse EXACTEMENT l'état du rang ;
//! sinon il n'a pas de ligne.
//!
//! **Une ligne est un compte, jamais une carte** : elle est la même pour les deux sièges et sans siège. Remonter la partie,
//! sauter un rang recopié par un retour arrière et nommer le siège restent à l'appelant.

use serde::Serialize;

use crate::ordered::Ordered;
use crate::referee::{Referee, Unserved};
use crate::state::GameState;
use crate::step::view::{self, TIE};

const SHUFFLED: &str = "Decks et Legends mélangés";
const DECK_SHUFFLED: &str = "Deck mélangé";
const CHOOSER: &str = "Gagne le d20";
const READY: &str = "Ready Step : tout se redresse";

/// `CyberpunkJournalSteps` sans `name`, dans l'ordre de ses clefs.
#[derive(Debug, PartialEq, Serialize)]
pub struct StepLine {
    sequence: i64,
    seat: Option<i64>,
    turn: i64,
    step: String,
    text: String,
}

/// `CyberpunkJournalSteps::lines()` : zéro, une ou plusieurs lignes d'un rang.
pub fn of(sequence: i64, before: &GameState, after: &GameState, referee: &Referee) -> Result<Vec<StepLine>, Unserved> {
    let Some(taken) = referee.advance(before)?.filter(|taken| taken.state == *after) else {
        return Ok(Vec::new());
    };
    let view = view::imposed(&taken, before);
    let step = view.get("step").and_then(Ordered::text).unwrap_or_default();
    let line = |seat: Option<i64>, text: &str| StepLine {
        sequence,
        seat,
        turn: after.turn,
        step: step.to_owned(),
        text: text.to_owned(),
    };
    let draws = || drawn(&view).map(|(seat, count)| line(Some(seat), &format!("Pioche {count}")));

    Ok(match step {
        "shuffle_and_draw" => std::iter::once(line(None, SHUFFLED)).chain(draws()).collect(),
        "mulligan_redraw" => std::iter::once(line(taken.seat, DECK_SHUFFLED))
            .chain(draws())
            .collect(),
        "roll_for_chooser" => match view.get("revealed").and_then(|revealed| revealed.get("chooser")) {
            Some(Ordered::Integer(chooser)) => vec![line(Some(*chooser), CHOOSER)],
            _ => vec![line(None, TIE)],
        },
        "ready" => match view.get("readied") {
            Some(Ordered::List(readied)) if !readied.is_empty() => {
                vec![line(taken.seat.or(after.active_seat), READY)]
            }
            _ => Vec::new(),
        },
        "draw" | "resolve_instruction" => draws().collect(),
        _ => Vec::new(),
    })
}

/// Chaque siège qui a pioché, et combien de cartes.
fn drawn(view: &Ordered) -> impl Iterator<Item = (i64, usize)> {
    let drawn = match view.get("drawn") {
        Some(Ordered::List(drawn)) => drawn.as_slice(),
        _ => &[],
    };

    drawn
        .iter()
        .filter_map(|one| match (one.get("seat"), one.get("cards")) {
            (Some(Ordered::Integer(seat)), Some(Ordered::List(cards))) => Some((*seat, cards.len())),
            _ => None,
        })
}
