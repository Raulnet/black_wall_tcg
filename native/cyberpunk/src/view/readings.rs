//! `CyberpunkSeatReadings` — deux lectures que l'état n'écrit pas, refaites à chaque vue : `costs`, ce que chaque carte
//! de la main demande à être payée maintenant (11.1.2.1), et `result`, la fin avec sa règle. La troisième du fichier
//! PHP, `cards`, lit les définitions du règlement et reste au PHP.

use serde::Serialize;

use super::Reading;
use crate::effect::ability;
use crate::effect::persistent::program_cost;
use crate::referee::NotPorted;
use crate::state::{GameEnd, GameState};

#[derive(Serialize)]
pub struct Cost<'a> {
    id: &'a str,
    /// `null` pour un coût imprimé `null` (3.11.2).
    cost: Option<i64>,
}

/// La main du siège qui lit, dans son ordre ; les deux mains sans siège. Celle de l'autre n'est jamais lue : un coût
/// dirait la carte (5.4.4).
pub fn costs<'a>(reading: &'a Reading) -> Result<Vec<Cost<'a>>, NotPorted> {
    let mut costs = Vec::new();
    for seat in &reading.state().seats {
        if reading.viewer().is_some_and(|viewer| viewer != seat.seat) {
            continue;
        }
        for card in &seat.zones.hand {
            let printed = ability::card(reading.book(), &card.card)?
                .characteristics()
                .map_err(|error| NotPorted::new(format!("la carte `{}` ({error})", card.card)))?
                .cost;
            let price = |printed| program_cost(reading.question(), seat.seat, &card.card, printed);
            costs.push(Cost {
                id: &card.id,
                cost: printed.map(price).transpose()?,
            });
        }
    }

    Ok(costs)
}

/// `{winner, cause, rule}`, la règle celle de `GameEnd::rule()`.
#[derive(Serialize)]
pub struct Ending {
    winner: Option<i64>,
    cause: GameEnd,
    rule: &'static str,
}

pub fn result(state: &GameState) -> Option<Ending> {
    state.result.as_ref().map(|result| Ending {
        winner: result.winner,
        cause: result.cause,
        rule: result.cause.rule(),
    })
}
