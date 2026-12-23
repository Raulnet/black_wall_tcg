//! `EffectInvariants` : ce que le contrat 1.5 ajoute à l'état — les effets en attente, en cours, à durée, les
//! déclencheurs créés, les marques d'une fois par tour, les remplacements.

use std::collections::{HashMap, HashSet};

use super::{Invariant, Violation, all_cards, broken, busy, held_cards, instances, value};
use crate::state::{
    Binding, CardInstance, DelayedTiming, EffectDuration, EffectSource, Effects, GameState, RequestKind,
};

/// `EffectInvariants::violations()`.
pub(super) fn violations(state: &GameState) -> Vec<Violation> {
    if state.turn == 0 {
        // `$effects->toArray() === Effects::none()->toArray()` : l'égalité des deux `struct` dit la même chose.
        return if state.effects == Effects::none() {
            Vec::new()
        } else {
            vec![broken(
                Invariant::EffectBeforeFirstTurn,
                "No effect exists before the first turn (7.4).".to_owned(),
            )]
        };
    }
    let mut found = queue(state);
    found.extend(pieces(state));
    found.extend(actions(state));
    found.extend(durations(state));
    found.extend(marks(state));
    found
}

/// `EffectInvariants::queue()` : la file dans son ordre d'arrivée (10.11.3).
fn queue(state: &GameState) -> Vec<Violation> {
    let effects = &state.effects;
    let mut found = Vec::new();
    let mut last = 0;
    for effect in &effects.pending {
        if effect.id <= last {
            found.push(broken(
                Invariant::PendingOutOfOrder,
                format!("Pending effect {} arrives after {last} (10.11).", effect.id),
            ));
        }
        last = last.max(effect.id);
    }
    let ids: Vec<i64> = instances(state).iter().map(|effect| effect.id).collect();
    if ids.iter().collect::<HashSet<_>>().len() != ids.len() {
        found.push(broken(
            Invariant::ResolvingStillPending,
            "An effect resolving is no longer pending (10.11.3).".to_owned(),
        ));
    }
    if ids.iter().max().is_some_and(|max| *max > effects.sequence) {
        found.push(broken(
            Invariant::RankedBeyondSequence,
            format!("An effect is ranked beyond the {} counted.", effects.sequence),
        ));
    }
    if effects.resolver.is_some() && !busy(state) {
        found.push(broken(
            Invariant::ResolverIdle,
            "A seat resolves its pending effects while none is pending nor resolving (10.14.1).".to_owned(),
        ));
    }
    found
}

/// Les cartes que nomment des liaisons (`EffectInvariants::bound()`).
fn bound(bindings: &[Binding]) -> impl Iterator<Item = &String> {
    bindings.iter().flat_map(|binding| binding.cards.iter())
}

/// `EffectInvariants::pieces()` : chaque source est une carte de la partie, et chaque carte nommée y est.
fn pieces(state: &GameState) -> Vec<Violation> {
    // `$cards[$id] = $card` : la dernière carte qui porte une identité est celle que l'on relit.
    let held = held_cards(state);
    let mut cards: HashMap<&str, &CardInstance> = HashMap::new();
    for card in held.iter().chain(state.seats.iter().flat_map(all_cards)) {
        cards.insert(card.id.as_str(), card);
    }
    let effects = &state.effects;
    let mut sources: Vec<&EffectSource> = Vec::new();
    let mut named: Vec<&String> = Vec::new();
    for one in instances(state) {
        sources.push(&one.source);
        named.extend(bound(&one.bound));
    }
    sources.extend(effects.lasting.iter().map(|one| &one.source));
    sources.extend(effects.delayed.iter().map(|one| &one.source));
    for lasting in &effects.lasting {
        named.extend(&lasting.cards);
    }
    for delayed in &effects.delayed {
        named.extend(bound(&delayed.bound));
    }
    if let Some(resolving) = &effects.resolving {
        named.extend(bound(&resolving.done));
    }
    if let Some(suspended) = &effects.suspended {
        named.extend(bound(&suspended.done));
    }
    for replaced in &effects.replaced {
        named.push(&replaced.card);
        named.extend(&replaced.cards);
    }
    named.extend(effects.once_per_turn.iter().filter_map(|mark| mark.about.as_ref()));

    let mut found = Vec::new();
    for source in sources {
        let same = cards
            .get(source.id.as_str())
            .is_some_and(|card| card.card.slug() == source.card && card.owner == source.owner);
        if !same {
            found.push(broken(
                Invariant::SourceNotInGame,
                format!(
                    "The source {} is not that card of that owner in the game (1.7.3).",
                    source.id
                ),
            ));
        }
    }
    // `array_unique()` : la première occurrence de chaque identité, dans l'ordre.
    let mut seen: HashSet<&str> = HashSet::new();
    for id in named {
        if seen.insert(id.as_str()) && !cards.contains_key(id.as_str()) {
            found.push(broken(
                Invariant::NamedNotInGame,
                format!("An effect names {id}, no card of the game (10.10.1)."),
            ));
        }
    }
    found
}

/// `EffectInvariants::actions()` : aucune action du tour demandée pendant qu'un effet attend ou se résout (10.11.1).
fn actions(state: &GameState) -> Vec<Violation> {
    let Some(request) = &state.request else {
        return Vec::new();
    };
    let turn_action = matches!(
        request.kind,
        RequestKind::RollIn | RequestKind::MainPhase | RequestKind::React | RequestKind::Steal
    );
    if !busy(state) || !turn_action {
        return Vec::new();
    }
    vec![broken(
        Invariant::TurnActionWhileBusy,
        format!(
            "`{}` is asked while an effect is pending or resolving (10.11.1).",
            value(&request.kind)
        ),
    )]
}

/// `EffectDuration::turnsAtMost()` : combien de tours une durée peut couvrir après le sien ; `None` sans borne.
fn duration_turns(duration: EffectDuration) -> Option<i64> {
    match duration {
        EffectDuration::ThisTurn | EffectDuration::TurnPlayed | EffectDuration::NextTimeThisTurn => Some(0),
        EffectDuration::NextTurn => Some(1),
        EffectDuration::UntilYourNextTurn => Some(2),
        EffectDuration::DuringYourTurn => None,
    }
}

/// `DelayedTiming::turnsAtMost()`.
fn timing_turns(timing: DelayedTiming) -> i64 {
    if timing == DelayedTiming::EndOfYourTurn { 2 } else { 0 }
}

/// `EffectInvariants::durations()` : une durée ne survit pas à sa borne (10.23.1, 8.16.1).
fn durations(state: &GameState) -> Vec<Violation> {
    let mut found = Vec::new();
    for lasting in &state.effects.lasting {
        let most = duration_turns(lasting.duration);
        if lasting.turn > state.turn || most.is_some_and(|most| state.turn - lasting.turn > most) {
            found.push(broken(
                Invariant::LastingOutlived,
                format!(
                    "An effect `{}` begun on turn {} applies on turn {} (10.23.1).",
                    value(&lasting.duration),
                    lasting.turn,
                    state.turn
                ),
            ));
        }
    }
    for delayed in &state.effects.delayed {
        let most = timing_turns(delayed.timing);
        if delayed.turn > state.turn || state.turn - delayed.turn > most {
            found.push(broken(
                Invariant::DelayedOutlived,
                format!(
                    "A trigger `{}` created on turn {} waits on turn {} (8.16.1).",
                    value(&delayed.timing),
                    delayed.turn,
                    state.turn
                ),
            ));
        }
    }
    found
}

/// `EffectInvariants::marks()` : une première fois passée est de ce tour, une seule fois par carte, ligne, siège et
/// pièce.
fn marks(state: &GameState) -> Vec<Violation> {
    let mut found = Vec::new();
    let mut seen: HashSet<String> = HashSet::new();
    for mark in &state.effects.once_per_turn {
        // `TurnMark::key()` : `%s#%d@%d:%s`, la pièce absente écrite `-`.
        let key = format!(
            "{}#{}@{}:{}",
            mark.card,
            mark.line,
            mark.seat,
            mark.about.as_deref().unwrap_or("-")
        );
        if mark.turn != state.turn || seen.contains(&key) {
            found.push(broken(
                Invariant::MarkTwiceOrStale,
                format!(
                    "The first time of {} line {} is marked twice or not this turn.",
                    mark.card, mark.line
                ),
            ));
        }
        seen.insert(key);
    }
    found
}
