//! `Effect\Delayed` — les déclencheurs que les effets ont CRÉÉS, à la fin d'un tour (E8/2.17, 8.16.1, 10.16.1,
//! fiche E11/3.29) :
//!
//! - **ils tirent** ([`fired`]) à `end_of_turn_triggers` (8.16.1, avant 8.16.2) : « at the end of this turn » à la
//!   fin du tour où il a été créé, « at the end of your turn » à la fin du tour de son contrôleur. Chacun devient un
//!   effet de son contrôleur, son `node` la place du nœud `delayed`, son `bound` ce que l'effet qui l'a créé a lié —
//!   dans l'ordre de création, en attente comme les autres (10.13, 10.12) — et quitte `effects.delayed` : il ne tire
//!   qu'une fois ;
//! - **ils périment** ([`lapsed`]) sans tirer quand leur échéance est passée : « the next time … this turn » à la fin
//!   de ce tour, et tout déclencheur dont le moment ne peut plus venir.

use crate::referee::{FiredTrigger, LapsedTrigger};
use crate::state::{DelayedTiming, DelayedTrigger, EffectInstance, GameState};

/// `Delayed::fired()` — les déclencheurs dont le moment est la fin de ce tour, rendus en attente. Rend l'état et
/// chacun tiré avec l'effet qu'il apporte.
pub fn fired(state: &GameState) -> (GameState, Vec<FiredTrigger>) {
    let seat = state.active_seat.unwrap_or_default();
    let mut pending = state.effects.pending.clone();
    let mut sequence = state.effects.sequence;
    let mut kept = Vec::new();
    let mut fired = Vec::new();
    for trigger in &state.effects.delayed {
        if !due(trigger, state.turn, seat) {
            kept.push(trigger.clone());
            continue;
        }
        sequence += 1;
        pending.push(EffectInstance {
            id: sequence,
            controller: trigger.controller,
            source: trigger.source.clone(),
            line: trigger.line,
            trigger: None,
            node: Some(trigger.at.clone()),
            bound: trigger.bound.clone(),
        });
        fired.push(FiredTrigger {
            card: trigger.source.id.clone(),
            printed: trigger.source.card.clone(),
            at: trigger.at.clone(),
            timing: trigger.timing.as_str(),
            controller: trigger.controller,
            effect: sequence,
        });
    }
    if fired.is_empty() {
        return (state.clone(), fired);
    }
    let mut after = state.clone();
    after.effects.pending = pending;
    after.effects.sequence = sequence;
    after.effects.delayed = kept;

    (after, fired)
}

/// `Delayed::lapsed()` — les déclencheurs dont le moment ne peut plus venir, partis sans tirer. Rend l'état et
/// chacun périmé.
pub fn lapsed(state: &GameState) -> (GameState, Vec<LapsedTrigger>) {
    let mut kept = Vec::new();
    let mut lapsed = Vec::new();
    for trigger in &state.effects.delayed {
        let last = trigger.turn + trigger.timing.turns_at_most();
        if state.turn >= last {
            lapsed.push(LapsedTrigger {
                card: trigger.source.id.clone(),
                printed: trigger.source.card.clone(),
                at: trigger.at.clone(),
                timing: trigger.timing.as_str(),
                controller: trigger.controller,
            });
            continue;
        }
        kept.push(trigger.clone());
    }
    if lapsed.is_empty() {
        return (state.clone(), lapsed);
    }
    let mut after = state.clone();
    after.effects.delayed = kept;

    (after, lapsed)
}

/// `Delayed::due()` — le moment du déclencheur est-il la fin de ce tour.
fn due(trigger: &DelayedTrigger, turn: i64, seat: i64) -> bool {
    match trigger.timing {
        DelayedTiming::EndOfThisTurn => trigger.turn == turn,
        DelayedTiming::EndOfYourTurn => trigger.controller == seat,
        DelayedTiming::NextTimeThisTurn => false,
    }
}
