//! `Effect\ProgramCost` — ce qu'une carte de la main demande à être payée (cyberpunk E8/2.17 pour un Program,
//! E8/2.20 pour une Unit et un Gear — la classe garde le nom du premier) : son coût imprimé, changé par les
//! changements de coût qu'elle imprime (`Ability::$costChanges`, 10.19.1, 11.1, 11.1.2.1 — payés, jamais résolus),
//! puis par une ligne persistante d'une autre carte ([`super::gestures::play_cost`], E8/2.23.4). FAQ A56, A168,
//! A196, A270 : seuls les €$ à payer changent, jamais le coût de la carte.
//!
//! **Les formes lues** : « Play this Program / Unit / Gear for -1 €$ for each …, to a minimum of 1 €$
//! » (`verb: play`, `target.ref: this`, `costChange.value`, `minimum`) — « for each » compté par `Counting` ou
//! par les Gigs amicaux filtrés par valeur ([`gigs_by`]) — et « play this Program for N €$ » (`amount.value`), sous
//! une condition ou non, lue quand la carte est offerte et payée ([`super::reader::standing_holds`]). **Où c'est
//! actif (10.22.3)** : en main, la carte changée étant celle jouée. **Seule une ligne que le registre dit
//! exécutée change le coût** : une ligne sautée l'est entière (ADR 0692), son changement de coût avec elle.

use crate::cards::ast::{
    Allegiance, Comparison, Instruction, Line, OnlyInstruction, Property, Ref, Target, TargetType, Verb,
};
use crate::cards::{CardBook, CardName, coverage};
use crate::effect::forms::{self, Unread};
use crate::effect::{ability, condition, counting};
use crate::referee::NotPorted;
use crate::state::{CardInstance, GameState, GigDie, ZoneKind};

use super::Question;
use super::gestures;
use super::reader::{index, standing_effect, standing_holds};

/// `ProgramCost::of()` : les €$ à payer pour jouer `card` de la main du siège `seat`, coût imprimé `printed`
/// (11.1.2) — changé par les lignes de la carte elle-même, puis par une ligne persistante d'une autre carte.
pub fn of(question: &Question, seat: i64, card: &CardName, printed: i64) -> Result<i64, NotPorted> {
    let (state, book) = (question.state(), question.book());
    let mut cost = printed;
    // `new CardInstance('cost-of-' . $card, $card, $seat, true)` : la carte jouée, lue de la main.
    let hand = CardInstance {
        id: format!("cost-of-{card}"),
        card: card.clone(),
        owner: seat,
        face_up: true,
        state: None,
        lag: false,
        equipped_to: None,
    };
    for line in ability::lines(book, card)? {
        let Some(ability) = line.ability.as_ref() else {
            continue;
        };
        let Some(changes) = ability.cost_changes.as_ref() else {
            continue;
        };
        if changes.is_empty() || !coverage::executed(card, line.index)? {
            continue;
        }
        for (index, change) in changes.iter().enumerate() {
            let OnlyInstruction::Instruction(change) = change;
            // `'effects.' . $index` du PHP : l'index DANS les changements de coût, posé comme place de la
            // capacité — la lecture du PHP, coquille comprise.
            let at = format!("effects.{index}");
            if holds(state, book, &hand, seat, line, &at, change)? {
                cost = changed(state, book, &hand, seat, line, &at, change, cost)?;
            }
        }
    }

    gestures::play_cost(question, seat, card, cost)
}

/// `ProgramCost::holds()` : la condition du changement tient-elle maintenant — aucune condition, ou celle lue
/// par [`standing_holds`].
fn holds(
    state: &GameState,
    book: &CardBook,
    hand: &CardInstance,
    seat: i64,
    line: &Line,
    at: &str,
    change: &Instruction,
) -> Result<bool, NotPorted> {
    let Some(condition) = change.condition.as_ref() else {
        return Ok(true);
    };

    standing_holds(state, book, hand, seat, ZoneKind::Hand, line, at, condition)
}

/// `ProgramCost::changed()` : le coût changé par le changement — un `amount.value` le FIXE, sinon
/// `costChange.value` fois ce que « for each » compte, tenu à son `minimum`.
#[allow(clippy::too_many_arguments)]
fn changed(
    state: &GameState,
    book: &CardBook,
    hand: &CardInstance,
    seat: i64,
    line: &Line,
    at: &str,
    change: &Instruction,
    cost: i64,
) -> Result<i64, NotPorted> {
    if let Some(set) = change.amount.as_ref().and_then(|amount| amount.value) {
        return Ok(set);
    }
    let delta = change.cost_change.as_ref().and_then(|change| change.value).unwrap_or(0);
    let times = match change.for_each.as_ref() {
        Some(for_each) => times(state, book, hand, seat, line, at, for_each)?,
        None => 1,
    };
    let changed = cost + delta * times;

    Ok(match change.minimum {
        Some(minimum) => cost.min(minimum).max(changed),
        None => changed.max(0),
    })
}

/// `ProgramCost::times()` : ce que « for each » compte — les Gigs amicaux du siège filtrés par valeur
/// ([`gigs_by`]), ou `Counting::count()` sur le contexte debout de la ligne.
fn times(
    state: &GameState,
    book: &CardBook,
    hand: &CardInstance,
    seat: i64,
    line: &Line,
    at: &str,
    for_each: &Target,
) -> Result<i64, NotPorted> {
    if let Some(filters) = gigs_by(for_each) {
        return Ok(state.seats[index(seat)]
            .zones
            .gig
            .iter()
            .filter(|die| matches(die, &filters))
            .count() as i64);
    }
    let ability = line.ability.as_ref().ok_or_else(|| {
        NotPorted::new(format!(
            "The card {} has no ability at line {}: a standing line cannot count.",
            hand.card, line.index
        ))
    })?;
    let effect = standing_effect(state, hand, seat, ZoneKind::Hand, line);
    let context = condition::Resolving {
        state,
        book,
        effect: &effect,
        ability,
        line_index: line.index,
        line_bearer: line.bearer.is_some(),
        next: at,
        done: &[],
        chance: None,
    };

    counting::count(&context, for_each)
}

/// `ProgramCost::unread()` : le coût de CETTE carte, changé une fois ou par pièce comptée — `None` quand il est lu.
pub fn cost_unread(change: &Instruction) -> Unread {
    let this = |target: &Target| {
        target.reference == Some(Ref::This)
            && matches!(
                target.types.as_deref(),
                Some([TargetType::Program] | [TargetType::Unit] | [TargetType::Gear])
            )
    };
    if change.verb != Verb::Play || !change.target.as_ref().is_some_and(this) {
        return Some(format!(
            "« {} »: a cost change of another card than this one",
            change.text
        ));
    }
    let counted = |each: &Target| gigs_by(each).is_some() || forms::pieces(each).is_none();

    (!change.for_each.as_ref().is_none_or(counted)).then(|| format!("« {} »: its « for each »", change.text))
}

/// `ProgramCost::gigsBy()` : les filtres de valeur d'un `forEach` sur les Gigs amicaux — « each friendly Gig
/// with 8+ value » —, `None` pour une autre forme (lue par `Counting`).
pub fn gigs_by(for_each: &Target) -> Option<Vec<(Option<Comparison>, i64)>> {
    if for_each.types.as_deref() != Some([TargetType::Gig].as_slice())
        || for_each.allegiance != Some(Allegiance::Friendly)
        || for_each.states.is_some()
    {
        return None;
    }
    let mut filters = Vec::new();
    for filter in for_each.filters.as_deref().unwrap_or_default() {
        if filter.property != Some(Property::Value) {
            return None;
        }
        let value = filter.value?;
        filters.push((filter.comparison, value));
    }

    Some(filters)
}

/// `ProgramCost::matches()` : le dé porte-t-il chaque filtre — une comparaison absente ne matche rien
/// (`default => false` du PHP).
pub fn matches(die: &GigDie, filters: &[(Option<Comparison>, i64)]) -> bool {
    filters.iter().all(|(comparison, value)| match comparison {
        Some(Comparison::Ge) => die.value >= *value,
        Some(Comparison::Le) => die.value <= *value,
        Some(Comparison::Gt) => die.value > *value,
        Some(Comparison::Lt) => die.value < *value,
        Some(Comparison::Eq) => die.value == *value,
        _ => false,
    })
}
