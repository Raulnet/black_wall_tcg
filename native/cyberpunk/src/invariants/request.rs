//! `RequestInvariants` : la demande ouverte, contre le moment de la partie — la mise en place, les quatre demandes du
//! tour, celles des effets.

use super::{Invariant, Violation, broken, seat, value};
use crate::state::{AttackStep, Effects, GameState, PendingRequest, Phase, PhaseStep, ReplacedMark, RequestKind};

/// `RequestInvariants::violations()`.
pub(super) fn violations(state: &GameState) -> Vec<Violation> {
    let Some(request) = &state.request else {
        return Vec::new();
    };
    // `RequestKind::isSetup()`.
    if matches!(request.kind, RequestKind::FirstOrSecond | RequestKind::Mulligan) {
        return setup(state, request);
    }
    if state.turn == 0 {
        return vec![broken(
            Invariant::TurnRequestBeforeTurn,
            format!(
                "The `{}` request is asked during a turn only (8.1).",
                value(&request.kind)
            ),
        )];
    }
    match request.kind {
        RequestKind::RollIn => roll_in(state, request),
        RequestKind::MainPhase => main_phase(state, request),
        RequestKind::React => react(state, request),
        RequestKind::Steal => steal(state, request),
        _ => effect(state, request),
    }
}

fn setup(state: &GameState, request: &PendingRequest) -> Vec<Violation> {
    let mut found = Vec::new();
    if state.turn != 0 {
        found.push(broken(
            Invariant::SetupRequestInTurn,
            format!(
                "The `{}` request is asked during the pre-game setup only (7.4).",
                value(&request.kind)
            ),
        ));
    }
    let decided = state.first_player.is_some();
    if request.kind == RequestKind::FirstOrSecond && decided {
        found.push(broken(
            Invariant::FirstOrSecondDecided,
            "Who goes first is asked while nobody has said it (7.5.2).".to_owned(),
        ));
    }
    if request.kind == RequestKind::Mulligan && !decided {
        found.push(broken(
            Invariant::MulliganUndecided,
            "The mulligan is asked once the player going first is known (7.9.2).".to_owned(),
        ));
    }
    found
}

fn roll_in(state: &GameState, request: &PendingRequest) -> Vec<Violation> {
    let mut found = turn_player(state, request, Phase::Start, "8.6.5");
    if seat(state, request.seat).zones.fixer.is_empty() {
        found.push(broken(
            Invariant::RollInEmptyFixer,
            format!(
                "Seat {} is asked to roll in from an empty fixer area (8.6.5.1).",
                request.seat
            ),
        ));
    }
    if state.phase_step != Some(PhaseStep::Draw) {
        found.push(broken(
            Invariant::RollInBeforeDraw,
            "A Gig is rolled in after the draw of the Start Phase (8.6, 8.6.4, 8.6.5).".to_owned(),
        ));
    }
    found
}

fn main_phase(state: &GameState, request: &PendingRequest) -> Vec<Violation> {
    let mut found = turn_player(state, request, Phase::Main, "8.10");
    if state.attack.is_some() {
        found.push(broken(
            Invariant::MainPhaseInAttack,
            "The Main Phase is open only once the attack has ended (8.9, 9.24).".to_owned(),
        ));
    }
    found
}

fn react(state: &GameState, request: &PendingRequest) -> Vec<Violation> {
    let mut found = Vec::new();
    if state.attack.as_ref().map(|attack| attack.step) != Some(AttackStep::React) {
        found.push(broken(
            Invariant::ReactOutsideStep,
            "The `react` request is asked in the React Step of an attack only (9.7).".to_owned(),
        ));
    }
    if Some(request.seat) == state.active_seat {
        found.push(broken(
            Invariant::ReactToAttacker,
            "The `react` request is asked to the defending player (9.7.1).".to_owned(),
        ));
    }
    found
}

fn steal(state: &GameState, request: &PendingRequest) -> Vec<Violation> {
    let Some(attack) = state.attack.as_ref().filter(|attack| attack.step == AttackStep::Steal) else {
        return vec![broken(
            Invariant::StealOutsideStep,
            "The `steal` request is asked in the Steal Step of an attack only (11.5.1.4).".to_owned(),
        )];
    };
    let mut found = Vec::new();
    if Some(request.seat) != state.active_seat {
        found.push(broken(
            Invariant::StealToDefender,
            "The `steal` request is asked to the attacking player (11.5.1.1.1).".to_owned(),
        ));
    }
    let left = seat(state, 1 - request.seat).zones.gig.len() as i64 - attack.chosen.len() as i64;
    if left <= 0 {
        found.push(broken(
            Invariant::StealNothingLeft,
            "The `steal` request is asked while a Gig is left to choose (9.20.1.3).".to_owned(),
        ));
    }
    found
}

/// `RequestInvariants::effect()` : les six demandes des effets.
fn effect(state: &GameState, request: &PendingRequest) -> Vec<Violation> {
    let effects = &state.effects;
    if request.kind == RequestKind::OrderReplacements {
        return replacements(effects);
    }
    if request.kind != RequestKind::OrderEffects {
        return if effects.resolving.is_none() {
            vec![broken(
                Invariant::ChoiceWithoutResolution,
                format!(
                    "The `{}` request is asked while an effect resolves (10.31).",
                    value(&request.kind)
                ),
            )]
        } else {
            Vec::new()
        };
    }
    let own = effects
        .pending
        .iter()
        .filter(|one| one.controller == request.seat)
        .count();
    let mut found = Vec::new();
    if effects.resolving.is_some() {
        found.push(broken(
            Invariant::OrderWhileResolving,
            "No pending effect is chosen while one resolves (10.2.3).".to_owned(),
        ));
    }
    if own < 2 {
        found.push(broken(
            Invariant::OrderFewerThanTwo,
            format!(
                "Seat {} chooses among its pending effects only when it has several (10.12).",
                request.seat
            ),
        ));
    }
    found
}

/// `ReplacedMark::about()` : deux remplacements attendent la même action — même verbe, mêmes cartes, mêmes dés.
fn about(one: &ReplacedMark, other: &ReplacedMark) -> bool {
    one.verb == other.verb && one.cards == other.cards && one.dice == other.dice
}

/// `RequestInvariants::replacements()` (10.28.1, 10.28.2) : deux remplacements non décidés attendent la même action.
fn replacements(effects: &Effects) -> Vec<Violation> {
    for one in &effects.replaced {
        let same = effects
            .replaced
            .iter()
            .filter(|other| other.applied.is_none() && about(other, one))
            .count();
        if one.applied.is_none() && same > 1 {
            return Vec::new();
        }
    }
    vec![broken(
        Invariant::ReplacementsNotSeveral,
        "The affected player chooses among the replacements one action meets only when it meets several (10.28.1)."
            .to_owned(),
    )]
}

/// `RequestInvariants::turnPlayer()` : la demande est posée au joueur du tour, dans sa phase.
fn turn_player(state: &GameState, request: &PendingRequest, phase: Phase, rule: &str) -> Vec<Violation> {
    let kind = value(&request.kind);
    let mut found = Vec::new();
    if Some(phase) != state.phase {
        found.push(broken(
            Invariant::RequestOutsidePhase,
            format!(
                "The `{kind}` request is asked in the {} phase only ({rule}).",
                value(&phase)
            ),
        ));
    }
    if Some(request.seat) != state.active_seat {
        found.push(broken(
            Invariant::RequestToNonTurnPlayer,
            format!("The `{kind}` request is asked to the turn player ({rule})."),
        ));
    }
    found
}
