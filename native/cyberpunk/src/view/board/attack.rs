//! `CyberpunkBoardAttack::of()` — l'attaque en cours : la power de l'Unit qui attaque et de celle qui défend, les Gigs
//! déjà choisis (11.5.1.4), et combien l'attaque en vole quand elle vise le Gig area, lu comme le Steal Step le lira.

use serde::Serialize;

use super::card_type;
use crate::cards::ast::CardType;
use crate::invariants::card_zones;
use crate::referee::NotPorted;
use crate::request::designation;
use crate::turn::{power, steal};
use crate::view::Reading;

#[derive(Serialize)]
#[serde(rename_all = "camelCase")]
pub struct Fought {
    attacker: i64,
    /// `null` contre le Gig area (9.4.4, 9.4.5).
    target: Option<i64>,
    chosen: Vec<String>,
    /// `null` contre une Unit.
    to_steal: Option<i64>,
}

/// `None` hors d'une attaque.
pub fn of(reading: &Reading) -> Result<Option<Fought>, NotPorted> {
    let state = reading.state();
    let Some(attack) = &state.attack else {
        return Ok(None);
    };

    Ok(Some(Fought {
        attacker: fighter(reading, &attack.attacker)?,
        target: match &attack.target {
            Some(target) => Some(fighter(reading, target)?),
            None => None,
        },
        chosen: attack.chosen.iter().map(designation::die).collect(),
        to_steal: match attack.target {
            Some(_) => None,
            None => Some(steal::to_steal(state, attack)?),
        },
    }))
}

/// La power d'un des deux corps, dans quelque zone qu'il soit. Le PHP lève sur une carte qu'aucune zone ne tient et sur
/// un Program : cet état n'a pas de vue.
fn fighter(reading: &Reading, id: &str) -> Result<i64, NotPorted> {
    let raised = |message: String| NotPorted::raised("InvalidArgumentException", message);
    let areas = reading.state().seats.iter().flat_map(card_zones);
    let Some(card) = areas.flat_map(|(_, area)| area).find(|card| card.id == id) else {
        return Err(raised(format!("No area of either seat holds the card {id}.")));
    };
    if card_type(reading, card)? == CardType::Program {
        return Err(raised(format!(
            "The card {id} is a Program: a Program has no power (3.17.2, 3.17.3)."
        )));
    }

    power::asked(reading.question(), id)
}
