//! `CyberpunkBoardDice` — les dés et les Eddies d'un siège. L'identifiant d'un dé est celui que les offres désignent
//! (7.2), pour que l'écran ne le compose jamais ; ses Eddies se comptent par leur orientation, publique quelle que soit
//! leur face (ADR 0689).

use serde::Serialize;

use crate::request::designation;
use crate::state::{DieIdentity, DieShape, GigDie, Readiness, SeatState};

#[derive(Serialize)]
pub struct Dice {
    fixer: Vec<Die>,
    gig: Vec<Die>,
}

/// `min` et `max` : le dé montre sa plus basse ou sa plus haute valeur (6.3.1, 6.3.2).
#[derive(Serialize)]
struct Die {
    id: String,
    owner: i64,
    shape: DieShape,
    value: i64,
    min: bool,
    max: bool,
}

#[derive(Serialize)]
pub struct Eddies {
    ready: usize,
    total: usize,
}

pub fn of(seat: &SeatState) -> Dice {
    Dice {
        fixer: seat.zones.fixer.iter().map(die).collect(),
        gig: seat.zones.gig.iter().map(die).collect(),
    }
}

pub fn eddies(seat: &SeatState) -> Eddies {
    let eddies = &seat.zones.eddies;

    Eddies {
        ready: eddies
            .iter()
            .filter(|card| card.state == Some(Readiness::Ready))
            .count(),
        total: eddies.len(),
    }
}

fn die(die: &GigDie) -> Die {
    let GigDie { owner, shape, value } = *die;

    Die {
        id: designation::die(&DieIdentity { owner, shape }),
        owner,
        shape,
        value,
        min: value == 1,
        max: value == shape.sides(),
    }
}
