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
pub fn fired(mut state: GameState) -> (GameState, Vec<FiredTrigger>) {
    let seat = state.active_seat.unwrap_or_default();
    let turn = state.turn;
    let effects = &mut state.effects;
    let mut fired = Vec::new();
    for trigger in std::mem::take(&mut effects.delayed) {
        if !due(&trigger, turn, seat) {
            effects.delayed.push(trigger);
            continue;
        }
        effects.sequence += 1;
        fired.push(FiredTrigger {
            card: trigger.source.id.clone(),
            printed: trigger.source.card.clone(),
            at: trigger.at.clone(),
            timing: trigger.timing.as_str(),
            controller: trigger.controller,
            effect: effects.sequence,
        });
        effects.pending.push(EffectInstance {
            id: effects.sequence,
            controller: trigger.controller,
            source: trigger.source,
            line: trigger.line,
            trigger: None,
            node: Some(trigger.at),
            bound: trigger.bound,
            thief: None,
        });
    }

    (state, fired)
}

/// `Delayed::lapsed()` — les déclencheurs dont le moment ne peut plus venir, partis sans tirer. Rend l'état et
/// chacun périmé.
pub fn lapsed(mut state: GameState) -> (GameState, Vec<LapsedTrigger>) {
    let turn = state.turn;
    let mut lapsed = Vec::new();
    state.effects.delayed.retain(|trigger| {
        let last = turn >= trigger.turn + trigger.timing.turns_at_most();
        if last {
            lapsed.push(LapsedTrigger {
                card: trigger.source.id.clone(),
                printed: trigger.source.card.clone(),
                at: trigger.at.clone(),
                timing: trigger.timing.as_str(),
                controller: trigger.controller,
            });
        }

        !last
    });

    (state, lapsed)
}

/// `Delayed::due()` — le moment du déclencheur est-il la fin de ce tour.
fn due(trigger: &DelayedTrigger, turn: i64, seat: i64) -> bool {
    match trigger.timing {
        DelayedTiming::EndOfThisTurn => trigger.turn == turn,
        DelayedTiming::EndOfYourTurn => trigger.controller == seat,
        DelayedTiming::NextTimeThisTurn => false,
    }
}
