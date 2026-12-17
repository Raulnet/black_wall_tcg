//! `TurnInvariants` : ce que le contrat 1.1 ajoute à l'état — le Lag, les Gears équipés, les deux actions d'une fois
//! par tour, l'attaque, l'overtime, le résultat — et le pas de la phase (contrat 1.3).

use super::{Invariant, Violation, all_cards, broken, card_zones, seat, value, zone_of};
use crate::state::{Attack, AttackStep, CardInstance, GameEnd, GameState, Phase, PhaseStep, SeatState};

/// `TurnInvariants::violations()` : par siège ses cartes puis ses actions du tour ; ensuite l'attaque, l'overtime, le
/// résultat et le pas de la phase.
pub(super) fn violations(state: &GameState) -> Vec<Violation> {
    let mut found = Vec::new();
    for one in &state.seats {
        found.extend(cards(state, one));
        found.extend(turn_actions(state, one));
    }
    found.extend(attack(state));
    found.extend(overtime(state));
    found.extend(result(state));
    found.extend(phase_step(state));
    found
}

fn cards(state: &GameState, one: &SeatState) -> Vec<Violation> {
    let mut found = Vec::new();
    for (zone, zone_cards) in card_zones(one) {
        for card in zone_cards {
            let place = format!("Card {} in the {zone} area of seat {}", card.id, one.seat);
            if card.lag && (zone != "field" || state.turn == 0) {
                found.push(broken(
                    Invariant::LagOutside,
                    format!("{place} lags outside the field or before the first turn (5.6.4, 11.3.1)."),
                ));
            }
            if let Some(holder_id) = &card.equipped_to {
                // `$byId[$id]` : la DERNIÈRE carte de la zone qui porte cette identité.
                let holder = zone_cards.iter().rev().find(|other| other.id == *holder_id);
                found.extend(equipped(&place, zone, card, holder));
            }
        }
    }
    found
}

/// `TurnInvariants::equipped()` : un Gear équipé est au field ou au Legends area, dans la zone de son porteur.
fn equipped(place: &str, zone: &str, gear: &CardInstance, holder: Option<&CardInstance>) -> Vec<Violation> {
    let mut found = Vec::new();
    if !matches!(zone, "field" | "legends") {
        found.push(broken(
            Invariant::EquippedOutside,
            format!("{place} is equipped outside the field and the Legends area (4.10.2, 4.12.1)."),
        ));
    }
    match holder {
        None => found.push(broken(
            Invariant::EquippedHolderMissing,
            format!(
                "{place} is equipped to {}, not in its area (11.9.1.3).",
                gear.equipped_to.as_deref().unwrap_or_default()
            ),
        )),
        Some(holder) if holder.id == gear.id || holder.equipped_to.is_some() => found.push(broken(
            Invariant::EquippedToEquipped,
            format!("{place} is equipped to itself or to an equipped Gear (11.9.1)."),
        )),
        Some(holder) if zone == "legends" && !holder.face_up => found.push(broken(
            Invariant::EquippedFaceDownLegend,
            format!("{place} is equipped to a face-down Legend (4.10.1)."),
        )),
        Some(_) => {}
    }
    if gear.lag {
        found.push(broken(
            Invariant::EquippedLags,
            format!("{place} lags: an equipped Gear is no Unit (11.3.1)."),
        ));
    }
    found
}

/// `TurnInvariants::turnActions()` : la carte vendue pour le tour et la Legend appelée.
fn turn_actions(state: &GameState, one: &SeatState) -> Vec<Violation> {
    let sold = one.sold_this_turn.as_deref();
    let called = one.called_this_turn.as_deref();
    let mut found = Vec::new();
    if state.turn == 0 && (sold.is_some() || called.is_some()) {
        found.push(broken(
            Invariant::ActionsBeforeFirstTurn,
            format!("Seat {} sold or called before the first turn (7.4).", one.seat),
        ));
    }
    if let Some(sold) = sold
        && (Some(one.seat) != state.active_seat || !owns(state, one.seat, sold))
    {
        found.push(broken(
            Invariant::SoldNotOwn,
            format!(
                "Seat {} sold {sold} for turn: only the turn player sells its own card (8.11, 11.12.2).",
                one.seat
            ),
        ));
    }
    for card in &one.zones.eddies {
        if card.face_up && Some(card.id.as_str()) != sold {
            found.push(broken(
                Invariant::EddiesFaceUp,
                format!(
                    "Card {} is face up in the Eddies area of seat {} without being sold for turn this turn \
                     (ADR 0667, ADR 0690).",
                    card.id, one.seat
                ),
            ));
        }
    }
    if let Some(called) = called
        && !owns(state, one.seat, called)
    {
        found.push(broken(
            Invariant::CalledNotOwn,
            format!(
                "Seat {} called {called}, not a Legend of its own (11.14.1.1).",
                one.seat
            ),
        ));
    }
    found
}

/// `TurnInvariants::attack()`.
fn attack(state: &GameState) -> Vec<Violation> {
    let Some(attack) = &state.attack else {
        return Vec::new();
    };
    let Some(active) = state.active_seat.filter(|_| state.phase == Some(Phase::Main)) else {
        return vec![broken(
            Invariant::AttackOutsideMain,
            "An attack is a Main Phase action of the turn player (9.2).".to_owned(),
        )];
    };
    let attacking = seat(state, active);
    let defending = seat(state, 1 - active);
    let mut found = Vec::new();
    if zone_of(attacking, &attack.attacker) != Some("field") {
        found.push(broken(
            Invariant::AttackerNotInField,
            format!(
                "The attacker {} is not in the turn player's field (9.4.3, 9.13).",
                attack.attacker
            ),
        ));
    }
    if let Some(target) = &attack.target
        && zone_of(defending, target) != Some("field")
    {
        found.push(broken(
            Invariant::TargetNotInField,
            format!("The defending Unit {target} is not in the Rival's field (9.4.4, 9.13)."),
        ));
    }
    if (attack.step == AttackStep::Fight && attack.target.is_none())
        || (attack.step == AttackStep::Steal && attack.target.is_some())
    {
        found.push(broken(
            Invariant::FightOrSteal,
            "A Unit is fought and a Gig area stolen from, never the other way (9.15, 9.18).".to_owned(),
        ));
    }
    found.extend(chosen(attack, defending));
    found
}

/// `TurnInvariants::chosen()` : les dés choisis au Steal Step, chacun dans le Gig area défendant, une fois.
fn chosen(attack: &Attack, defending: &SeatState) -> Vec<Violation> {
    if attack.chosen.is_empty() {
        return Vec::new();
    }
    if attack.step != AttackStep::Steal {
        return vec![broken(
            Invariant::ChosenOutsideSteal,
            "Gig dice are chosen to steal in the Steal Step only (11.5.1.4).".to_owned(),
        )];
    }
    let mut found = Vec::new();
    let mut seen = Vec::new();
    for die in &attack.chosen {
        let key = (die.owner, die.shape);
        let there = defending
            .zones
            .gig
            .iter()
            .any(|gig| gig.owner == die.owner && gig.shape == die.shape);
        if seen.contains(&key) || !there {
            found.push(broken(
                Invariant::ChosenTwice,
                format!(
                    "The {} of seat {} is chosen twice or is not in the defending Gig area (11.5.1.4).",
                    value(&die.shape),
                    die.owner
                ),
            ));
        }
        seen.push(key);
    }
    found
}

/// `TurnInvariants::overtime()` (1.11.1).
fn overtime(state: &GameState) -> Vec<Violation> {
    let mut found = Vec::new();
    if state.empty_fixer_turns > state.turn {
        found.push(broken(
            Invariant::EmptyFixerTurns,
            format!(
                "{} turns begun with both fixer areas empty, in {} turns (1.11.1).",
                state.empty_fixer_turns, state.turn
            ),
        ));
    }
    if state.overtime && state.empty_fixer_turns < 2 {
        found.push(broken(
            Invariant::OvertimeTooSoon,
            "Overtime begins after two turns begun with both fixer areas empty (1.11.1).".to_owned(),
        ));
    }
    found
}

/// `TurnInvariants::result()`.
fn result(state: &GameState) -> Vec<Violation> {
    let Some(result) = &state.result else {
        return Vec::new();
    };
    let mut found = Vec::new();
    if state.request.is_some() {
        found.push(broken(
            Invariant::EndedAsks,
            "A game that has ended asks nothing any more (1.13, 1.17).".to_owned(),
        ));
    }
    if result.cause == GameEnd::Overtime && !state.overtime {
        found.push(broken(
            Invariant::OvertimeWin,
            "An overtime win happens in overtime (1.11).".to_owned(),
        ));
    }
    // `GameResult::isTie()` : aucun vainqueur.
    if result.winner.is_none() && result.cause != GameEnd::EmptyDeck {
        found.push(broken(
            Invariant::TieNotEmptyDeck,
            format!(
                "A tie by {}: only two empty decks end in one (1.17.1).",
                value(&result.cause)
            ),
        ));
    }
    found
}

/// `PhaseStep::phase()` : la phase à laquelle appartient un pas imposé.
fn phase_of(step: PhaseStep) -> Phase {
    match step {
        PhaseStep::CheckSevenGigs | PhaseStep::StartOfTurnEffects | PhaseStep::Ready | PhaseStep::Draw => Phase::Start,
        _ => Phase::End,
    }
}

/// `TurnInvariants::phaseStep()` : le pas de la phase n'est pris que dans sa phase (8.4.1).
fn phase_step(state: &GameState) -> Vec<Violation> {
    let Some(step) = state.phase_step else {
        return Vec::new();
    };
    if Some(phase_of(step)) == state.phase {
        return Vec::new();
    }
    let now = state
        .phase
        .map_or_else(|| "the pre-game setup".to_owned(), |phase| value(&phase));
    vec![broken(
        Invariant::StepOutsidePhase,
        format!(
            "The step `{}` is taken in the {} phase, not in {now} (8.4.1).",
            value(&step),
            value(&phase_of(step))
        ),
    )]
}

/// `TurnInvariants::owns()` : la première carte de la partie qui porte cette identité appartient à ce siège.
fn owns(state: &GameState, seat: i64, card_id: &str) -> bool {
    state
        .seats
        .iter()
        .flat_map(all_cards)
        .find(|card| card.id == card_id)
        .is_some_and(|card| card.owner == seat)
}
