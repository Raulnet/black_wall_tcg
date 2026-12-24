//! `CyberpunkLegendsAway` — une Legend hors de sa Legends area, et {Go Solo} : le badge du corps qu'un effet de sa propre
//! ligne {Go Solo} nomme encore (« It can attack this turn », 11.29.1), et ce que sa place vide dit de l'endroit où elle
//! est. Le même pour les deux sièges : le field et la pile retirée sont publics.

use serde::Serialize;

use super::card_type;
use crate::cards::ast::{CardType, Keyword};
use crate::effect::ability;
use crate::referee::NotPorted;
use crate::state::{CardInstance, LastingEffect};
use crate::view::Reading;

const SOLO: &str = "GO SOLO · PEUT ATTAQUER";
const FIELD: &str = "sur le field";
const FIELD_SOLO: &str = "sur le field · Go Solo";
const REMOVED: &str = "hors du jeu";

#[derive(Serialize)]
pub struct Badge {
    text: &'static str,
    rule: &'static str,
}

#[derive(Serialize)]
pub struct Away<'a> {
    card: &'a str,
    zone: &'static str,
    text: &'static str,
}

/// `CyberpunkLegendsAway::solo()`.
pub fn badge(reading: &Reading, card: &CardInstance) -> Result<Option<Badge>, NotPorted> {
    Ok(soloed(reading, &card.id)?.then_some(Badge {
        text: SOLO,
        rule: "11.29.1",
    }))
}

/// `CyberpunkLegendsAway::away()` : les Legends que `owner` possède, le field des deux sièges d'abord, puis leurs piles
/// retirées.
pub fn of<'a>(reading: &'a Reading, owner: i64) -> Result<Vec<Away<'a>>, NotPorted> {
    let seats = &reading.state().seats;
    let fields = seats.iter().map(|seat| ("field", &seat.zones.field));
    let removed = seats.iter().map(|seat| ("removed", &seat.zones.removed));
    let mut away = Vec::new();
    for (zone, area) in fields.chain(removed) {
        for card in area {
            let candidate = card.owner == owner && card.face_up && card.equipped_to.is_none();
            if !candidate || card_type(reading, card)? != CardType::Legend {
                continue;
            }
            let text = match zone {
                "removed" => REMOVED,
                _ if soloed(reading, &card.id)? => FIELD_SOLO,
                _ => FIELD,
            };
            away.push(Away {
                card: &card.id,
                zone,
                text,
            });
        }
    }

    Ok(away)
}

/// `CyberpunkLegendsAway::soloed()` : un effet à durée que la carte tient d'elle-même, à la place d'un {Go Solo}. Ce
/// n'est pas `Persistents::soloed()`, qui le lit d'une source quelconque.
fn soloed(reading: &Reading, id: &str) -> Result<bool, NotPorted> {
    for lasting in &reading.state().effects.lasting {
        let own = lasting.source.id == id && lasting.cards.iter().any(|card| card == id);
        if own && at_go_solo(reading, lasting)? {
            return Ok(true);
        }
    }

    Ok(false)
}

fn at_go_solo(reading: &Reading, lasting: &LastingEffect) -> Result<bool, NotPorted> {
    let Some(at) = lasting.at.strip_prefix("keywords.") else {
        return Ok(false);
    };
    let mut lines = ability::lines(reading.book(), &lasting.source.card)?.iter();
    let keywords = lines
        .find(|line| line.index == lasting.line)
        .and_then(|line| line.keywords.as_ref());
    let keyword = at.parse::<usize>().ok().and_then(|at| keywords?.get(at));

    Ok(keyword == Some(&Keyword::GoSolo))
}
