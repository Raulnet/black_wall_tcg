//! `CyberpunkGigArrivals` — où chaque nombre offert pour un Gig le mène (6.4, 10.31.3) : `{value, streetCred}` par
//! désignation, la valeur que le dé montrerait et le Street Cred du siège qui le tient. `None`, la clef absente, quand le
//! nombre demandé n'ajuste pas un Gig (« draw up to N »). Publique : les dés le sont (5.11.2).
//!
//! Le nombre devient le changement que la réponse lie, puis celui que le verbe fait ; un changement nul, ou qui
//! sortirait des faces (6.4.3, 6.3.3), laisse la valeur. Les déclencheurs qu'il ferait partir ne sont pas joués.

use serde::ser::SerializeMap;
use serde::{Serialize, Serializer};

use super::Reading;
use crate::cards::ast::{Node, Verb};
use crate::effect::asked::Asked;
use crate::effect::gig_values::{self, adjustment};
use crate::effect::targets;
use crate::referee::NotPorted;
use crate::request::{ActionKind, Offer, designation};

/// Une table PHP à clefs `string`, dans l'ordre de l'offre.
pub struct Arrivals<'a>(Vec<(&'a str, Arrival)>);

#[derive(Serialize)]
#[serde(rename_all = "camelCase")]
struct Arrival {
    value: i64,
    street_cred: i64,
}

impl Serialize for Arrivals<'_> {
    fn serialize<S: Serializer>(&self, serializer: S) -> Result<S::Ok, S::Error> {
        let mut map = serializer.serialize_map(Some(self.0.len()))?;
        for (number, arrival) in &self.0 {
            map.serialize_entry(number, arrival)?;
        }

        map.end()
    }
}

pub fn of<'a>(reading: &Reading, offer: &'a Offer) -> Result<Option<Arrivals<'a>>, NotPorted> {
    let (state, book) = (reading.state(), reading.book());
    if state.effects.resolving.is_none() {
        return Ok(None);
    }
    let asked = Asked::of(state, book)?;
    let verb = match asked.node {
        Node::Instruction(node) if matches!(node.verb, Verb::Adjust | Verb::Increase | Verb::Decrease) => node.verb,
        _ => return Ok(None),
    };
    let chosen = gig_values::chosen(&targets::Reading::of(state, book, &asked)?, "target")?;
    let Some((seat, die)) = chosen.and_then(|die| gig_values::located(state, &die)) else {
        return Ok(None);
    };
    // Son propre dé compte pour sa valeur d'arrivée (`GigMoves::valued()`, 11.2.1).
    let gigs = &state.seats[seat as usize].zones.gig;
    let others: i64 = gigs.iter().map(|gig| gig.value).sum::<i64>() - die.value;
    let mut arrivals = Vec::new();
    for action in offer
        .actions()
        .iter()
        .filter(|one| one.kind() == ActionKind::ChooseNumber)
    {
        let Some(designated) = action.designates().first() else {
            continue;
        };
        let Some(number) = designation::index_of("n", designated) else {
            continue;
        };
        let direction = (number < 0).then_some(adjustment::DECREASE);
        let moved = die.value + adjustment::delta(verb, number.abs(), direction);
        let value = if die.shape.allows(moved) { moved } else { die.value };
        arrivals.push((
            designated.as_str(),
            Arrival {
                value,
                street_cred: others + value,
            },
        ));
    }

    Ok((!arrivals.is_empty()).then_some(Arrivals(arrivals)))
}
