//! `CyberpunkActs` — ce que disent les boutons de gestes de la Main Phase, lu de l'offre TELLE QUE SERVIE au siège : une
//! carte qu'il ne voit pas y est une place, que l'état ne résout pas, donc rien de caché n'est nommé. `None` hors d'une
//! demande `main_phase` adressée au lecteur ; chaque geste est `None` quand l'offre n'en tient aucun de ses genres.

use serde::Serialize;

use super::Reading;
use super::offers::Offered;
use crate::cards::ast::{Line, LineGenre};
use crate::effect::ability;
use crate::referee::NotPorted;
use crate::request::{ActionKind, designation};
use crate::state::{CardInstance, RequestKind};

const CALL: &str = "retourner une Legend face cachée";

#[derive(Serialize)]
pub struct Acts<'a> {
    play: Option<Counted>,
    sell: Option<Counted>,
    call: Option<Call>,
    attack: Option<Attack<'a>>,
    effects: Vec<Activation<'a>>,
}

#[derive(Serialize)]
struct Counted {
    count: usize,
    text: String,
}

#[derive(Serialize)]
struct Call {
    cost: Option<i64>,
    text: String,
}

#[derive(Serialize)]
struct Attack<'a> {
    count: usize,
    cards: Vec<&'a str>,
    text: String,
}

#[derive(Serialize)]
struct Activation<'a> {
    id: &'a str,
    card: &'a str,
    line: i64,
    label: String,
    text: &'a str,
}

pub fn of<'a>(reading: &'a Reading, offered: &'a [Offered]) -> Result<Option<Acts<'a>>, NotPorted> {
    let request = reading.offer().map(|offer| offer.request());
    let Some(seat) = request
        .filter(|request| request.kind == RequestKind::MainPhase && reading.viewer() == Some(request.seat))
        .map(|request| request.seat)
    else {
        return Ok(None);
    };
    use ActionKind::{Attack, PlayGear, PlayLegend, PlayProgram, PlayUnit, SellForTurn};
    let play = firsts(offered, &[PlayUnit, PlayGear, PlayProgram, PlayLegend]);
    let sell = firsts(offered, &[SellForTurn]);

    Ok(Some(Acts {
        play: counted(play.len(), |count| {
            format!("{count} {} dans votre main", plural(count, "jouable"))
        }),
        sell: counted(sell.len(), |count| {
            format!("1 fois par tour · {count} {} à Sell Tag", plural(count, "carte"))
        }),
        call: call(offered),
        attack: attack(reading, seat, firsts(offered, &[Attack]))?,
        effects: activations(reading, seat, offered)?,
    }))
}

/// La première pièce que désigne chaque action de ces genres, une fois chacune, dans l'ordre servi.
fn firsts<'a>(offered: &'a [Offered], kinds: &[ActionKind]) -> Vec<&'a str> {
    let mut firsts: Vec<&str> = Vec::new();
    for one in offered.iter().filter(|one| kinds.contains(&one.action.kind())) {
        if let Some(first) = one.action.designates().first()
            && !firsts.contains(&first.as_str())
        {
            firsts.push(first);
        }
    }

    firsts
}

fn counted(count: usize, text: impl Fn(usize) -> String) -> Option<Counted> {
    (count > 0).then(|| Counted {
        count,
        text: text(count),
    })
}

/// Le prix que servent les appels offerts quand ils servent tous le même, `None` sinon.
fn call(offered: &[Offered]) -> Option<Call> {
    let mut costs = offered
        .iter()
        .filter(|one| one.action.kind() == ActionKind::CallLegend)
        .map(|one| one.cost);
    let first = costs.next()?;
    let cost = first.filter(|_| costs.all(|cost| cost == first));

    Some(Call {
        cost,
        text: cost.map_or_else(|| CALL.to_owned(), |cost| format!("{cost} €$ · {CALL}")),
    })
}

fn attack<'a>(reading: &Reading, seat: i64, cards: Vec<&'a str>) -> Result<Option<Attack<'a>>, NotPorted> {
    let seen = cards.iter().filter_map(|id| card(reading, seat, id));
    let names = seen.map(|card| name(reading, card)).collect::<Result<Vec<_>, _>>()?;
    let count = cards.len();

    Ok((count > 0).then(|| Attack {
        count,
        cards,
        text: format!("{count} {} sans Lag : {}", plural(count, "prête"), names.join(", ")),
    }))
}

fn activations<'a>(reading: &'a Reading, seat: i64, offered: &'a [Offered]) -> Result<Vec<Activation<'a>>, NotPorted> {
    let mut activations = Vec::new();
    for one in offered.iter().filter(|one| one.action.kind() == ActionKind::Activate) {
        let [id, designated] = one.action.designates() else {
            continue;
        };
        let Some(card) = card(reading, seat, id) else {
            continue;
        };
        let index = designation::index_of("l", designated);
        let mut lines = ability::lines(reading.book(), &card.card)?.iter();
        // Le PHP garde la dernière ligne de cet index.
        let Some(line) = lines.rfind(|line| Some(line.index) == index && line.genre == LineGenre::Activated) else {
            continue;
        };
        let (cost, text) = cost_and_text(line);
        let spaced = if cost.is_empty() { "" } else { " " };
        activations.push(Activation {
            id: one.action.id(),
            card: &card.id,
            line: line.index,
            label: format!("Effet{spaced}{cost} · {}", name(reading, card)?),
            text,
        });
    }

    Ok(activations)
}

/// Le coût imprimé d'une ligne activée, et son texte sans ce coût quand il commence par lui.
///
/// Le `ltrim()` du PHP retire des OCTETS, ceux de l'espace insécable compris : il couperait en deux un premier caractère
/// comme « « ». Aucune ligne du corpus n'en a, et le PHP n'écrirait alors aucune vue.
fn cost_and_text(line: &Line) -> (&str, &str) {
    let cost = line.ability.as_ref().and_then(|ability| ability.cost.as_ref());
    let cost = cost.map_or("", |cost| cost.text.as_str());
    let text = match line.text.strip_prefix(cost) {
        Some(rest) if !cost.is_empty() => rest.trim_start_matches([' ', ':', '\u{a0}']),
        _ => &line.text,
    };

    (cost, text)
}

/// `CyberpunkActs::card()` : une carte face visible du field ou de la Legends area du siège.
fn card<'a>(reading: &Reading<'a>, seat: i64, id: &str) -> Option<&'a CardInstance> {
    let zones = &reading.state().seats[seat as usize].zones;
    let mut cards = zones.field.iter().chain(&zones.legends);

    cards.find(|card| card.id == id && card.face_up)
}

fn name<'a>(reading: &Reading<'a>, card: &CardInstance) -> Result<&'a str, NotPorted> {
    ability::card(reading.book(), &card.card).map(|card| card.printed.name.as_str())
}

fn plural(count: usize, word: &str) -> String {
    format!("{word}{}", if count > 1 { "s" } else { "" })
}
