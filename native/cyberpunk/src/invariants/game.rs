//! `GameStateInvariants` hors de ses trois appels : les cartes et les dés de chaque siège, les identités, les six dés,
//! les champs du tour (`violations()`), et la conservation des cartes entre deux états (`conservation()`).

use std::collections::{HashMap, HashSet};

use super::{Invariant, Violation, all_cards, broken, card_zones, held_cards, value};
use crate::state::{CardInstance, DieShape, GameState, SeatState};

/// Les six formes, dans l'ordre des `case` de `DieShape` (`DieShape::cases()`).
const SHAPES: [DieShape; 6] = [
    DieShape::D4,
    DieShape::D6,
    DieShape::D8,
    DieShape::D10,
    DieShape::D12,
    DieShape::D20,
];

/// La première moitié de `GameStateInvariants::violations()` : par siège ses cartes, ses dés fixés, puis les identités
/// vues deux fois ; ensuite les six dés et les champs du tour.
pub(super) fn violations(state: &GameState) -> Vec<Violation> {
    let mut found = Vec::new();
    let mut seen: HashSet<&str> = HashSet::new();
    for seat in &state.seats {
        found.extend(cards(seat));
        found.extend(fixed_dice(seat));
        for card in all_cards(seat) {
            if !seen.insert(card.id.as_str()) {
                found.push(broken(
                    Invariant::IdentityTwice,
                    format!("Identity {} appears twice in the game.", card.id),
                ));
            }
        }
    }
    found.extend(six_dice(state));
    found.extend(turn(state));
    found
}

fn cards(seat: &SeatState) -> Vec<Violation> {
    let mut found = Vec::new();
    for (zone, zone_cards) in card_zones(seat) {
        for card in zone_cards {
            found.extend(card_holds(seat.seat, zone, card));
        }
    }
    found
}

/// `GameStateInvariants::card()` : l'orientation, la face cachée du deck et de la main, la face visible et le
/// propriétaire des deux piles.
fn card_holds(seat: i64, zone: &str, card: &CardInstance) -> Vec<Violation> {
    let place = format!("Card {} in the {zone} area of seat {seat}", card.id);
    let mut found = Vec::new();
    // `ZoneKind::isOriented()` : le field, le Legends area et l'Eddies area, et pas un Gear équipé.
    let oriented = matches!(zone, "field" | "legends" | "eddies") && card.equipped_to.is_none();
    if oriented != card.state.is_some() {
        let what = if oriented {
            " is neither ready nor spent"
        } else {
            " is ready or spent"
        };
        let why = if card.equipped_to.is_none() {
            " (8.6.3)."
        } else {
            ": an equipped Gear follows its holder (11.9.1)."
        };
        found.push(broken(Invariant::CardReadiness, format!("{place}{what}{why}")));
    }
    if card.face_up && matches!(zone, "deck" | "hand") {
        found.push(broken(
            Invariant::CardFaceUpHidden,
            format!("{place} is face up (5.5.3, 5.3.2.1)."),
        ));
    }
    let pile = match zone {
        "trash" => Some(("5.9.3", "5.9.4.1")),
        "removed" => Some(("5.13.2.1", "5.13.2.1")),
        _ => None,
    };
    if let Some((face_rule, owner_rule)) = pile {
        if !card.face_up {
            found.push(broken(
                Invariant::PileFaceDown,
                format!("{place} is face down ({face_rule})."),
            ));
        }
        if card.owner != seat {
            found.push(broken(
                Invariant::PileOwner,
                format!("{place} is owned by seat {} ({owner_rule}).", card.owner),
            ));
        }
    }
    found
}

/// `GameStateInvariants::fixedDice()` : un dé du fixer area appartient au siège et montre sa plus haute valeur.
fn fixed_dice(seat: &SeatState) -> Vec<Violation> {
    let mut found = Vec::new();
    for die in &seat.zones.fixer {
        let place = format!(
            "The {} of seat {} in the fixer area of seat {}",
            value(&die.shape),
            die.owner,
            seat.seat
        );
        if die.owner != seat.seat {
            found.push(broken(
                Invariant::FixedDieOwner,
                format!("{place} is not its owner's (5.10.1)."),
            ));
        }
        if die.value != die.shape.sides() {
            found.push(broken(
                Invariant::FixedDieValue,
                format!(
                    "{place} shows {}, not its highest value {} (ADR 0666).",
                    die.value,
                    die.shape.sides()
                ),
            ));
        }
    }
    found
}

/// `GameStateInvariants::sixDice()` : chaque siège possède un dé de chaque forme, dans le fixer area ou un Gig area.
fn six_dice(state: &GameState) -> Vec<Violation> {
    // La clef `owner:shape` du PHP ; une forme se reconnaît à son nombre de faces, propre à chacune.
    let mut count: HashMap<(i64, i64), i64> = HashMap::new();
    for seat in &state.seats {
        for die in seat.zones.fixer.iter().chain(&seat.zones.gig) {
            *count.entry((die.owner, die.shape.sides())).or_insert(0) += 1;
        }
    }
    let mut found = Vec::new();
    for owner in [0, 1] {
        for shape in SHAPES {
            let present = count.get(&(owner, shape.sides())).copied().unwrap_or(0);
            if present != 1 {
                found.push(broken(
                    Invariant::SixDice,
                    format!("Seat {owner} owns {present} {}, not one (6.1.1, 7.2).", value(&shape)),
                ));
            }
        }
    }
    found
}

/// `GameStateInvariants::turn()` : avant le premier tour rien n'est actif ; ensuite une phase, un siège actif et un
/// premier joueur, et le premier tour est le sien.
fn turn(state: &GameState) -> Vec<Violation> {
    if state.turn == 0 {
        return if state.phase.is_none() && state.active_seat.is_none() {
            Vec::new()
        } else {
            vec![broken(
                Invariant::BeforeFirstTurn,
                "Before the first turn no seat is active and no phase runs (7.4).".to_owned(),
            )]
        };
    }
    let mut found = Vec::new();
    if state.phase.is_none() || state.active_seat.is_none() || state.first_player.is_none() {
        found.push(broken(
            Invariant::TurnFields,
            format!(
                "Turn {} has a phase, an active seat and a first player (8.1, 7.5.2).",
                state.turn
            ),
        ));
    }
    if state.turn == 1 && state.first_player.is_some() && state.active_seat != state.first_player {
        found.push(broken(
            Invariant::FirstTurnFirstPlayer,
            "The first turn is the first player's (7.5.2).".to_owned(),
        ));
    }
    found
}

/// `GameStateInvariants::conservation()`.
pub(super) fn conservation(origin: &GameState, state: &GameState) -> Vec<Violation> {
    let before = identities(origin);
    let after = identities(state);
    let after_of = |id: &str| after.iter().find(|(one, _)| one == id).map(|(_, card)| card);
    let mut found = Vec::new();
    for (id, card) in &before {
        match after_of(id) {
            None => found.push(broken(Invariant::CardLeft, format!("Card {id} left the game's areas."))),
            Some(now) if now != card => found.push(broken(
                Invariant::CardChanged,
                format!("Card {id} changed its card or its owner (1.7.3)."),
            )),
            Some(_) => {}
        }
    }
    for (id, _) in &after {
        if !before.iter().any(|(one, _)| one == id) {
            found.push(broken(
                Invariant::CardFromNowhere,
                format!("Card {id} entered the game from nowhere."),
            ));
        }
    }
    found
}

/// `GameStateInvariants::identities()` : chaque identité de la partie avec sa carte et son propriétaire — d'abord les
/// cartes tenues par leurs effets, puis celles des zones.
///
/// Un tableau PHP garde l'ordre d'insertion, et réécrire une clef déjà là garde sa place : d'où une liste de couples
/// plutôt qu'une `HashMap`, dont l'ordre d'itération ne dit rien. L'ordre décide de celui des messages.
fn identities(state: &GameState) -> Vec<(String, (String, i64))> {
    let mut found: Vec<(String, (String, i64))> = Vec::new();
    let held = held_cards(state);
    let cards = held.iter().chain(state.seats.iter().flat_map(all_cards));
    for card in cards {
        let entry = (card.card.slug().to_owned(), card.owner);
        match found.iter_mut().find(|(id, _)| *id == card.id) {
            Some(slot) => slot.1 = entry,
            None => found.push((card.id.clone(), entry)),
        }
    }
    found
}
