//! Ce que les CONSTRUCTEURS PHP refusent, et que la forme seule ne dit pas : un siège vaut 0 ou 1, un dé montre une
//! face de 1 à son nombre de faces, une place de capacité a la forme `effects.0.target`… En PHP, `fromArray()` appelle
//! le constructeur, qui lève ; ici la lecture `serde` construit la `struct`, puis [`game_state`] repasse chaque
//! vérification, une fonction par classe PHP, dans le même ordre.
//!
//! Ce ne sont PAS les invariants de `GameStateInvariants` (qu'une règle permette un état) : ceux-là ne disent pas si un
//! état se relit, et le PHP ne les vérifie pas à la relecture non plus.

use super::ZoneKind;
use super::effects::{
    Binding, DelayedTrigger, EffectInstance, EffectSource, Effects, LastingEffect, ReplacedMark, Resolution, TurnMark,
};
use super::model::{
    Attack, CardInstance, DieIdentity, GameResult, GameState, GigDie, PendingRequest, RandomDraws, SeatState,
};

/// Le refus d'une vérification : le message, en anglais comme ceux du PHP.
pub type Checked = Result<(), String>;

/// `GameState::__construct()` et tout ce qu'il contient.
pub fn game_state(state: &GameState) -> Checked {
    if state.seats.len() != 2 {
        return Err("A game state carries exactly two seats.".to_owned());
    }
    for seat in &state.seats {
        seat_state(seat)?;
    }
    if let Some(request) = &state.request {
        pending_request(request)?;
    }
    if let Some(attack) = &state.attack {
        self::attack(attack)?;
    }
    if let Some(result) = &state.result {
        game_result(result)?;
    }
    effects(&state.effects)?;
    let RandomDraws { chooser, decks, dice } = state.random_draws;
    if chooser.min(decks[0]).min(decks[1]).min(dice) < 0 || state.turn < 0 || state.empty_fixer_turns < 0 {
        return Err("The turn, the draws and the empty fixer turns are not negative.".to_owned());
    }
    for seat in [state.first_player, state.active_seat].into_iter().flatten() {
        is_seat(seat, "seat")?;
    }
    if state.seats[0].seat != 0 || state.seats[1].seat != 1 {
        return Err("A game has two seats, indexed 0 and 1, in that order.".to_owned());
    }
    Ok(())
}

/// Un siège vaut 0 ou 1 — la vérification la plus répétée du PHP (`AbilityPath::seat()` et ses copies).
fn is_seat(seat: i64, what: &str) -> Checked {
    if seat == 0 || seat == 1 {
        Ok(())
    } else {
        Err(format!("The {what} is seat 0 or 1, not {seat}."))
    }
}

fn seat_state(seat: &SeatState) -> Checked {
    let zones = &seat.zones;
    for card in [
        &zones.hand,
        &zones.deck,
        &zones.field,
        &zones.legends,
        &zones.eddies,
        &zones.trash,
        &zones.removed,
    ]
    .into_iter()
    .flatten()
    {
        card_instance(card)?;
    }
    for die in zones.fixer.iter().chain(&zones.gig) {
        gig_die(die)?;
    }
    is_seat(seat.seat, "seat")
}

fn card_instance(card: &CardInstance) -> Checked {
    is_seat(card.owner, "owner of a card")
}

fn gig_die(die: &GigDie) -> Checked {
    is_seat(die.owner, "owner of a Gig die")?;
    let sides = die.shape.sides();
    if die.value < 1 || die.value > sides {
        return Err(format!(
            "A die shows a value from 1 to {sides} (6.3.3), not {}.",
            die.value
        ));
    }
    Ok(())
}

fn die_identity(die: &DieIdentity) -> Checked {
    is_seat(die.owner, "owner of a Gig die")
}

fn pending_request(request: &PendingRequest) -> Checked {
    is_seat(request.seat, "seat of a request")
}

fn attack(attack: &Attack) -> Checked {
    attack.chosen.iter().try_for_each(die_identity)
}

fn game_result(result: &GameResult) -> Checked {
    match result.winner {
        Some(winner) => is_seat(winner, "winner"),
        None => Ok(()),
    }
}

fn effects(effects: &Effects) -> Checked {
    effects.pending.iter().try_for_each(effect_instance)?;
    if let Some(resolving) = &effects.resolving {
        resolution(resolving)?;
    }
    effects.lasting.iter().try_for_each(lasting_effect)?;
    effects.delayed.iter().try_for_each(delayed_trigger)?;
    effects.once_per_turn.iter().try_for_each(turn_mark)?;
    effects.replaced.iter().try_for_each(replaced_mark)?;
    if let Some(suspended) = &effects.suspended {
        resolution(suspended)?;
    }
    if effects.suspended.is_some() && effects.resolving.is_none() {
        return Err("An effect is suspended only by a replacement resolving (10.25).".to_owned());
    }
    if effects.sequence < 0 {
        return Err(format!("Effects are counted from 0, not {}.", effects.sequence));
    }
    match effects.resolver {
        Some(seat) => is_seat(seat, "seat resolving its pending effects"),
        None => Ok(()),
    }
}

fn effect_instance(effect: &EffectInstance) -> Checked {
    effect_source(&effect.source)?;
    effect.bound.iter().try_for_each(binding)?;
    if effect.id < 1 {
        return Err(format!("An effect is ranked from 1, not {}.", effect.id));
    }
    is_seat(effect.controller, "controller of an effect")?;
    line(effect.line)?;
    if let Some(trigger) = effect.trigger
        && trigger < 0
    {
        return Err(format!("A trigger is indexed from 0, not {trigger}."));
    }
    if let Some(node) = &effect.node {
        ability_path(node, "delayed node")?;
    }
    if effect.trigger.is_some() && effect.node.is_some() {
        return Err("An effect is brought by a trigger of its line or by a created one.".to_owned());
    }
    if let Some(thief) = &effect.thief
        && (!matches!(thief.zone, ZoneKind::Field | ZoneKind::Legends) || thief.power < 0)
    {
        return Err("A thief left the field or the Legends area, with a Power that is not negative.".to_owned());
    }
    Ok(())
}

fn effect_source(source: &EffectSource) -> Checked {
    if source.id.is_empty() || source.card.is_empty() {
        return Err("The source of an effect has an identity and a card.".to_owned());
    }
    is_seat(source.owner, "owner of a source")?;
    if let Some(seat) = source.seat {
        is_seat(seat, "seat holding a source")?;
    }
    if source.seat.is_none() != source.zone.is_none() {
        return Err("A source is in an area of a seat, or in no area: both or neither.".to_owned());
    }
    if let Some(zone) = source.zone
        && zone.holds_dice()
    {
        return Err("A source is a card: the area holds dice.".to_owned());
    }
    Ok(())
}

fn binding(binding: &Binding) -> Checked {
    identities(&binding.cards, "cards")?;
    binding.dice.iter().try_for_each(die_identity)?;
    ability_path(&binding.at, "place of a binding")?;
    for &seat in &binding.seats {
        is_seat(seat, "player a binding names")?;
    }
    if binding.amount.is_some_and(|n| n < 0) || binding.option.is_some_and(|n| n < 0) {
        return Err("A number chosen and an option are not negative (10.31.3).".to_owned());
    }
    Ok(())
}

fn resolution(resolution: &Resolution) -> Checked {
    effect_instance(&resolution.effect)?;
    resolution.done.iter().try_for_each(binding)?;
    ability_path(&resolution.next, "next instruction")
}

fn lasting_effect(effect: &LastingEffect) -> Checked {
    effect_source(&effect.source)?;
    identities(&effect.cards, "cards")?;
    is_seat(effect.controller, "controller of an effect")?;
    line(effect.line)?;
    ability_path(&effect.at, "instruction of a lasting effect")?;
    turn_from_one(effect.turn, "An effect begins in a turn")
}

fn delayed_trigger(trigger: &DelayedTrigger) -> Checked {
    effect_source(&trigger.source)?;
    trigger.bound.iter().try_for_each(binding)?;
    is_seat(trigger.controller, "controller of an effect")?;
    line(trigger.line)?;
    ability_path(&trigger.at, "delayed node")?;
    turn_from_one(trigger.turn, "A trigger is created in a turn")
}

fn turn_mark(mark: &TurnMark) -> Checked {
    if mark.card.is_empty() || mark.about.as_deref() == Some("") {
        return Err("A mark names a card, and its piece by an identity or by nothing.".to_owned());
    }
    line(mark.line)?;
    is_seat(mark.seat, "seat of a mark")?;
    turn_from_one(mark.turn, "A mark is made in a turn")
}

fn replaced_mark(mark: &ReplacedMark) -> Checked {
    identities(&mark.cards, "cards")?;
    mark.dice.iter().try_for_each(die_identity)?;
    if mark.card.is_empty() {
        return Err("A replacement is the line of a piece, named by its identity.".to_owned());
    }
    line(mark.line)?;
    if mark.cards.len() + mark.dice.len() != 1 {
        return Err("A replaced action names one piece or one die.".to_owned());
    }
    Ok(())
}

/// `AbilityPath::line()` : une ligne de CardAst s'indexe à partir de 0.
fn line(line: i64) -> Checked {
    if line < 0 {
        return Err(format!("A line of a CardAst is indexed from 0, not {line}."));
    }
    Ok(())
}

fn turn_from_one(turn: i64, what: &str) -> Checked {
    if turn < 1 {
        return Err(format!("{what}, from 1, not {turn}."));
    }
    Ok(())
}

/// `AbilityPath::identities()` : une liste d'identités de carte, chacune une chaîne non vide.
fn identities(cards: &[String], key: &str) -> Checked {
    if cards.iter().any(String::is_empty) {
        return Err(format!("State key \"{key}\" lists card identities."));
    }
    Ok(())
}

/// `AbilityPath::check()` : une place dans une capacité, `effects.0.target`.
fn ability_path(path: &str, what: &str) -> Checked {
    if is_ability_path(path) {
        Ok(())
    } else {
        Err(format!(
            "The {what} \"{path}\" is not a place in an ability (`effects.0.target`)."
        ))
    }
}

/// La forme `/^[a-z][A-Za-z]*(\.([a-z][A-Za-z]*|0|[1-9]\d*))*$/` du PHP, écrite à la main (aucune dépendance
/// d'expressions régulières pour une seule forme).
///
/// **Le `$` de PCRE, sans le modificateur `D`, accepte aussi un `\n` final** : `preg_match` tient `"effects.0\n"`
/// pour une place, et le PHP relit puis réécrit une telle chaîne telle quelle. Le Rust reproduit le PHP tel qu'il est
/// (ADR 0709) : [`dollar`] porte cette tolérance, ici et dans les formes de la relecture des versions.
pub(crate) fn is_ability_path(path: &str) -> bool {
    dollar(path, |path| {
        let mut segments = path.split('.');
        let first = segments.next().unwrap_or("");
        is_word(first) && segments.all(|segment| is_word(segment) || is_index(segment))
    })
}

/// `[a-z][A-Za-z]*`
fn is_word(segment: &str) -> bool {
    let mut chars = segment.chars();
    chars.next().is_some_and(|c| c.is_ascii_lowercase()) && chars.all(|c| c.is_ascii_alphabetic())
}

/// `0|[1-9]\d*` — `\d` sans le modificateur `u` : les seuls chiffres ASCII.
fn is_index(segment: &str) -> bool {
    segment == "0"
        || (segment.starts_with(|c: char| ('1'..='9').contains(&c)) && segment.chars().all(|c| c.is_ascii_digit()))
}

/// Un motif terminé par `$` : vrai pour la chaîne, ou pour la chaîne privée d'UN `\n` final (PCRE sans `D`).
pub(crate) fn dollar(subject: &str, matches: impl Fn(&str) -> bool) -> bool {
    matches(subject) || subject.strip_suffix('\n').is_some_and(matches)
}
