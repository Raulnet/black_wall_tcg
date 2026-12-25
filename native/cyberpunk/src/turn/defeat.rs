//! `Turn\Defeat::of()` (11.6, fiche 3.14) : une Unit, une Legend ou un Gear du terrain ou du Legends area le quitte
//! pour le trash de son propriétaire — une Unit ou une Legend avec les Gears qui lui sont équipés (11.6.3), chacun
//! détaché (`equippedTo` nul, plus d'orientation, plus de Lag, face visible, 5.9.3) ; la pièce vaincue au sommet du
//! trash, ses Gears dessous dans leur ordre (5.9.4, 5.9.4.1). **Une Legend vaincue est retirée du jeu** (4.4, 4.4.1 :
//! le trash est une zone invalide pour une Legend) : elle rejoint la pile `removed` de son propriétaire, en dernier,
//! face visible ; ses Gears vont au trash (4.12.2, FAQ A225, A234).
//!
//! Un effet en attente dont la pièce est le voleur garde d'abord sa zone et sa Power (10.10.1,
//! [`thief::leaving`](crate::effect::thief::leaving)).
//!
//! Le siège lu est celui qui contrôlait la pièce (le terrain ou le Legends area qui la tenait), la pile qui la
//! reçoit est celle de son PROPRIÉTAIRE (`$body->owner`).

use crate::cards::ast::CardType;
use crate::referee::Guard;
use crate::state::{CardInstance, GameState};

use super::index;
use super::play_rules::characteristics;

/// Le résultat d'une défaite : l'état, la zone où la pièce est allée (`trash` ou `removed`), les Gears qui l'ont
/// suivie dans leur ordre.
pub(crate) struct Defeated {
    pub state: GameState,
    pub zone: &'static str,
    pub gears: Vec<String>,
}

/// `Defeat::of($state, $seat, $id)` : la pièce `id` du siège `seat`, au terrain ou au Legends area, vaincue.
pub(crate) fn of(mut state: GameState, seat: i64, id: &str) -> Result<Defeated, Guard> {
    let area = crate::invariants::zone_of(&state.seats[index(seat)], id);
    if !matches!(area, Some("field") | Some("legends")) {
        return Err(Guard::invalid(
            "card_in_no_area",
            format!(
                "la défaite de `{id}`, qui n'est ni au terrain ni au Legends area du siège {seat} (11.6.1, le PHP lève)"
            ),
        ));
    }
    let zone = area.unwrap();
    crate::effect::thief::leaving(&mut state, id)?;
    let seat_state = &mut state.seats[index(seat)];
    let cards = match zone {
        "field" => &mut seat_state.zones.field,
        _ => &mut seat_state.zones.legends,
    };
    let mut body: Option<CardInstance> = None;
    let mut gears: Vec<CardInstance> = Vec::new();
    let mut gear_ids: Vec<String> = Vec::new();
    let mut kept: Vec<CardInstance> = Vec::new();
    for card in cards.drain(..) {
        if card.id == id {
            body = Some(card);
        } else if card.equipped_to.as_deref() == Some(id) {
            gear_ids.push(card.id.clone());
            gears.push(loose(card));
        } else {
            kept.push(card);
        }
    }
    let Some(body) = body else {
        return Err(Guard::invalid(
            "card_in_no_area",
            format!("la défaite de `{id}`, absente de la zone du siège {seat} (11.6.1, le PHP lève)"),
        ));
    };
    *cards = kept;
    let legend = characteristics(&body.card)?.card_type == CardType::Legend;
    let owner = &mut state.seats[index(body.owner)];
    let body = loose(body);
    // 5.9.4 : la pièce au sommet de la pile qui la reçoit, ses Gears dessous dans leur ordre ; 4.4.1 : une Legend
    // vaincue est retirée du jeu, en dernier de `removed`, ses Gears au trash devant l'ancien (4.12.2).
    let mut received = vec![body];
    received.append(&mut gears);
    if legend {
        owner.zones.removed.push(received.remove(0));
        let mut trash = std::mem::take(&mut owner.zones.trash);
        received.append(&mut trash);
        owner.zones.trash = received;
    } else {
        let mut trash = std::mem::take(&mut owner.zones.trash);
        received.append(&mut trash);
        owner.zones.trash = received;
    }

    Ok(Defeated {
        state,
        zone: if legend { "removed" } else { "trash" },
        gears: gear_ids,
    })
}

/// `Defeat::loose()` : détacher une carte — plus de porteur, plus d'orientation, plus de Lag, face visible (5.9.3).
fn loose(mut card: CardInstance) -> CardInstance {
    card.equipped_to = None;
    card.state = None;
    card.lag = false;
    card.face_up = true;
    card
}
