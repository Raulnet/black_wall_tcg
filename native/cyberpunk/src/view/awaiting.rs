//! `CyberpunkAwaiting` — la demande ouverte telle que le lecteur la lit. Publique quel que soit le siège interrogé
//! (ADR 0681), elle dit trois choses pour lui :
//!
//! - **`label`** : « … · à vous » au siège interrogé, « … · à l'adversaire » à l'autre, la forme nue sans siège ;
//! - **`effect`** : la source partie dans une zone qu'il ne voit pas est nommée par sa place, sa `card` à `null`, et son
//!   `text` à `null` pour le seul siège qui n'est pas interrogé ; `dice`, les dés déjà choisis pour le nombre demandé ;
//! - **`attack`** et **`question`** : l'attaque dont une React Step parle (9.7) ; un corps parti dans une zone que le
//!   lecteur ne voit pas y est nommé par sa place.
//!
//! `effect.arrivals` est à [`super::arrivals`] ; `effect.name` et `options` restent au PHP.

use std::borrow::Cow;

use serde::Serialize;

use super::{Reading, arrivals};
use crate::effect::ability;
use crate::referee::Guard;
use crate::request::{EffectAsk, Offer, designation};
use crate::state::{GameState, RequestKind};

const TO_THE_ASKED: &str = " · à vous";
const TO_THE_OTHER: &str = " · à l'adversaire";

#[derive(Serialize)]
pub struct Awaiting<'a> {
    seat: i64,
    kind: &'static str,
    label: Cow<'static, str>,
    rule: &'static str,
    /// La clef n'existe que pour une demande d'effet ; sa valeur est `null` pour `order_effects`.
    #[serde(skip_serializing_if = "Option::is_none")]
    effect: Option<Option<AskedEffect<'a>>>,
    #[serde(flatten, skip_serializing_if = "Option::is_none")]
    reaction: Option<Reaction<'a>>,
}

/// `EffectAsk::toArray()` vu du lecteur, puis `dice` et, pour un Gig, `arrivals` pour un nombre demandé.
#[derive(Serialize)]
struct AskedEffect<'a> {
    effect: i64,
    source: &'a str,
    card: Option<&'a str>,
    line: i64,
    at: &'a str,
    text: Option<&'a str>,
    rule: &'a str,
    min: Option<i64>,
    max: Option<i64>,
    #[serde(skip_serializing_if = "Option::is_none")]
    dice: Option<Vec<String>>,
    #[serde(skip_serializing_if = "Option::is_none")]
    arrivals: Option<arrivals::Arrivals<'a>>,
}

#[derive(Serialize)]
struct Reaction<'a> {
    attack: Aimed<'a>,
    question: String,
}

#[derive(Serialize)]
struct Aimed<'a> {
    attacker: &'a str,
    target: Cow<'a, str>,
}

/// `CyberpunkAwaiting::of()` ; `None` quand personne n'est interrogé.
pub fn of<'a>(reading: &'a Reading) -> Result<Option<Awaiting<'a>>, Guard> {
    let Some(offer) = reading.offer() else {
        return Ok(None);
    };
    let request = offer.request();
    let effect = offer.ask().map(|ask| asked(reading, offer, ask)).transpose()?;

    Ok(Some(Awaiting {
        seat: request.seat,
        kind: request.kind.as_str(),
        label: label(request.kind.label(), request.seat, reading.viewer()),
        rule: request.kind.rule(),
        effect: offer.served().then_some(effect),
        reaction: match request.kind {
            RequestKind::React => reaction(reading)?,
            _ => None,
        },
    }))
}

fn label(label: &'static str, asked: i64, viewer: Option<i64>) -> Cow<'static, str> {
    let Some(bare) = label.strip_suffix(TO_THE_ASKED).filter(|_| viewer != Some(asked)) else {
        return Cow::Borrowed(label);
    };

    match viewer {
        Some(_) => Cow::Owned(format!("{bare}{TO_THE_OTHER}")),
        None => Cow::Borrowed(bare),
    }
}

/// `CyberpunkAwaiting::source()`, puis les dés d'un nombre demandé et où chaque nombre mène.
fn asked<'a>(reading: &'a Reading, offer: &'a Offer, ask: &'a EffectAsk) -> Result<AskedEffect<'a>, Guard> {
    let hidden = reading.hidden().hides(&ask.source);
    let number = offer.request().kind == RequestKind::ChooseNumber;

    Ok(AskedEffect {
        effect: ask.effect,
        source: reading.hidden().name(&ask.source),
        card: (!hidden).then_some(ask.card.as_str()),
        line: ask.line,
        at: &ask.at,
        text: (!hidden || reading.viewer() == Some(offer.request().seat)).then_some(ask.text.as_str()),
        rule: &ask.rule,
        min: ask.min,
        max: ask.max,
        dice: number.then(|| chosen_dice(reading.state())),
        arrivals: if number { arrivals::of(reading, offer)? } else { None },
    })
}

/// `CyberpunkAwaiting::chosenDice()` : les dés déjà liés sous la prochaine place de l'effet en cours.
fn chosen_dice(state: &GameState) -> Vec<String> {
    let Some(resolving) = &state.effects.resolving else {
        return Vec::new();
    };
    let under = format!("{}.", resolving.next);
    let bound = resolving.done.iter().filter(|binding| binding.at.starts_with(&under));

    bound.flat_map(|binding| &binding.dice).map(designation::die).collect()
}

fn reaction<'a>(reading: &'a Reading) -> Result<Option<Reaction<'a>>, Guard> {
    let state = reading.state();
    let Some(attack) = &state.attack else {
        return Ok(None);
    };
    let attacker = printed_name(reading, &attack.attacker)?;
    let (target, defends) = match &attack.target {
        Some(target) => (
            Cow::Borrowed(reading.hidden().name(target)),
            printed_name(reading, target)?,
        ),
        // `1 - (int) $state->activeSeat` : un siège actif nul vaut 0.
        None => {
            let area = designation::gig_area(1 - state.active_seat.unwrap_or(0));
            (Cow::Owned(area), "le Gig area")
        }
    };

    Ok(Some(Reaction {
        attack: Aimed {
            attacker: reading.hidden().name(&attack.attacker),
            target,
        },
        question: format!("{attacker} attaque {defends}. Réagir ?"),
    }))
}

/// `CyberpunkAwaiting::name()` : le nom imprimé d'une carte d'un field, son identité quand aucun ne la porte, sa place
/// quand le lecteur ne la voit pas.
fn printed_name<'a>(reading: &'a Reading, id: &'a str) -> Result<&'a str, Guard> {
    let mut field = reading.state().seats.iter().flat_map(|seat| &seat.zones.field);
    let Some(card) = field.find(|card| card.id == id) else {
        return Ok(reading.hidden().name(id));
    };

    ability::card(reading.book(), &card.card).map(|card| card.printed.name.as_str())
}
