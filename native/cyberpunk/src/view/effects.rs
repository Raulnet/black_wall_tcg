//! `CyberpunkEffectsView` — ce que le panneau des effets peint et que l'état n'ordonne pas : la file dans l'ordre où elle
//! est servie, l'effet en cours et celui qu'un remplacement a suspendu, les remplacements qu'une action attend, et les
//! cartes que l'effet en cours montre au lecteur.
//!
//! Une source ou une pièce que le lecteur ne voit pas est nommée par sa place, sa carte du corpus et le texte de sa ligne
//! à `null` : ces mots diraient laquelle c'est. `name` reste au PHP.

use serde::Serialize;

use super::Reading;
use super::hidden::card_zones;
use crate::effect::sights::{self, Watcher};
use crate::effect::{ability, queue};
use crate::referee::NotPorted;
use crate::state::{DieIdentity, EffectInstance, GameState, ReplacedMark, ReplacedVerb, Resolution};

#[derive(Serialize)]
pub struct Panel<'a> {
    queue: Vec<Instance<'a>>,
    resolving: Option<Resolving<'a>>,
    suspended: Option<Resolving<'a>>,
    replaced: Vec<Replaced<'a>>,
    sights: Vec<Sight<'a>>,
}

#[derive(Serialize)]
struct Instance<'a> {
    effect: i64,
    seat: i64,
    source: &'a str,
    card: Option<&'a str>,
    line: i64,
    text: Option<&'a str>,
}

#[derive(Serialize)]
struct Resolving<'a> {
    #[serde(flatten)]
    effect: Instance<'a>,
    next: &'a str,
}

#[derive(Serialize)]
struct Replaced<'a> {
    card: &'a str,
    /// `null` aussi pour une pièce qu'aucune zone ne tient.
    printed: Option<&'a str>,
    line: i64,
    text: Option<&'a str>,
    verb: ReplacedVerb,
    cards: Vec<&'a str>,
    dice: &'a [DieIdentity],
    applied: Option<bool>,
}

#[derive(Serialize)]
struct Sight<'a> {
    card: &'a str,
    printed: &'a str,
    owner: i64,
    zone: &'static str,
    seats: Vec<i64>,
}

pub fn of<'a>(reading: &'a Reading) -> Result<Panel<'a>, NotPorted> {
    let state = reading.state();
    let queued = queue::order(state).into_iter();
    let resolution = |one: &'a Option<Resolution>| one.as_ref().map(|one| resolving(reading, one)).transpose();
    let replaced_marks = state.effects.replaced.iter();

    Ok(Panel {
        queue: queued.map(|one| instance(reading, one)).collect::<Result<_, _>>()?,
        resolving: resolution(&state.effects.resolving)?,
        suspended: resolution(&state.effects.suspended)?,
        replaced: replaced_marks
            .map(|mark| replaced(reading, mark))
            .collect::<Result<_, _>>()?,
        sights: shown(reading)?,
    })
}

fn resolving<'a>(reading: &'a Reading, resolution: &'a Resolution) -> Result<Resolving<'a>, NotPorted> {
    Ok(Resolving {
        effect: instance(reading, &resolution.effect)?,
        next: &resolution.next,
    })
}

fn instance<'a>(reading: &'a Reading, effect: &'a EffectInstance) -> Result<Instance<'a>, NotPorted> {
    let source = &effect.source;
    let card = (!reading.hidden().hides(&source.id)).then_some(source.card.as_str());

    Ok(Instance {
        effect: effect.id,
        seat: effect.controller,
        source: reading.hidden().name(&source.id),
        card,
        line: effect.line,
        text: line_text(reading, card, effect.line)?,
    })
}

fn replaced<'a>(reading: &'a Reading, mark: &'a ReplacedMark) -> Result<Replaced<'a>, NotPorted> {
    let hidden = reading.hidden();
    let printed = if hidden.hides(&mark.card) {
        None
    } else {
        printed(reading.state(), &mark.card)
    };

    Ok(Replaced {
        card: hidden.name(&mark.card),
        printed,
        line: mark.line,
        text: line_text(reading, printed, mark.line)?,
        verb: mark.verb,
        cards: mark.cards.iter().map(|card| hidden.name(card)).collect(),
        dice: &mark.dice,
        applied: mark.applied,
    })
}

/// La carte du corpus d'une instance, où qu'elle soit.
fn printed<'a>(state: &'a GameState, id: &str) -> Option<&'a str> {
    let zones = state.seats.iter().flat_map(card_zones);
    let mut cards = zones.flat_map(|(_, _, cards)| cards);

    cards.find(|card| card.id == id).map(|card| card.card.slug())
}

/// Le texte imprimé d'une ligne d'une carte, `None` sans carte ou sans cette ligne.
fn line_text<'a>(reading: &Reading<'a>, card: Option<&str>, index: i64) -> Result<Option<&'a str>, NotPorted> {
    let Some(card) = card else {
        return Ok(None);
    };
    let mut lines = ability::lines(reading.book(), card)?.iter();

    Ok(lines.find(|line| line.index == index).map(|line| line.text.as_str()))
}

/// Les cartes montrées au lecteur, dans l'ordre des zones ; toutes sans siège.
fn shown<'a>(reading: &'a Reading) -> Result<Vec<Sight<'a>>, NotPorted> {
    let state = reading.state();
    let sights = sights::of(state, reading.book())?;
    if sights.is_empty() {
        return Ok(Vec::new());
    }
    let mut shown = Vec::new();
    for (_, zone, cards) in state.seats.iter().flat_map(card_zones) {
        for card in cards {
            let Some(watcher) = sights.get(card.id.as_str()) else {
                continue;
            };
            if reading.viewer().is_none_or(|viewer| watcher.is(viewer)) {
                shown.push(Sight {
                    card: &card.id,
                    printed: card.card.slug(),
                    owner: card.owner,
                    zone,
                    seats: match watcher {
                        Watcher::Seat(seat) => vec![*seat],
                        Watcher::Both => vec![0, 1],
                    },
                });
            }
        }
    }

    Ok(shown)
}
