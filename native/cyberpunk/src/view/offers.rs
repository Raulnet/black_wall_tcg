//! `legalActions` : l'offre au seul siège interrogé, `[]` pour tout autre lecteur. Chaque action est nommée pour lui
//! ([`mask::actions`]), son prix et son gain lus sur celle que le moteur juge ([`prices`]). `names` reste au PHP.

use serde::Serialize;

use super::{Reading, mask, prices};
use crate::referee::Guard;
use crate::request::{LegalAction, LegalActionPayload};

/// Une action telle que le siège la lit.
pub struct Offered {
    pub(super) action: LegalAction,
    pub(super) cost: Option<i64>,
    gain: Option<i64>,
}

#[derive(Serialize)]
struct OfferedPayload<'a> {
    #[serde(flatten)]
    action: LegalActionPayload<'a>,
    cost: Option<i64>,
    gain: Option<i64>,
}

impl Serialize for Offered {
    fn serialize<S: serde::Serializer>(&self, serializer: S) -> Result<S::Ok, S::Error> {
        let payload = OfferedPayload {
            action: self.action.payload(),
            cost: self.cost,
            gain: self.gain,
        };

        payload.serialize(serializer)
    }
}

pub fn of(reading: &Reading) -> Result<Vec<Offered>, Guard> {
    let Some(offer) = reading
        .offer()
        .filter(|offer| reading.viewer() == Some(offer.request().seat))
    else {
        return Ok(Vec::new());
    };
    let named = mask::actions(offer, reading.hidden())
        .map_err(|error| Guard::invalid("inconsistent_action", error.to_string()))?;
    let priced = named.into_iter().map(|(action, judged)| {
        Ok(Offered {
            cost: prices::cost(reading, offer.request().seat, judged)?,
            gain: prices::gain(action.kind()),
            action,
        })
    });

    priced.collect()
}
