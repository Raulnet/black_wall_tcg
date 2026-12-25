//! `CyberpunkBoard::bodies()`, et ce que `CyberpunkBoardAttack` dit de chacun : les Units et les Legends face visible du
//! field, puis de la Legends area, dans l'ordre de leur zone. Une carte face cachée n'est pas un corps : personne ne la
//! voit (5.3.1.2, 5.7.4.1).
//!
//! <a id="ne-peut-pas-attaquer"></a>
//! **`cannotAttack`** est la règle qui interdit à cette Unit d'attaquer quelle que soit la cible — `2.6` sous une
//! interdiction en vigueur, `9.3.1.1` quand elle a Lag et que rien ne le lève pour aucune cible —, et
//! **`cannotAttackReason`** la même en mots, sans la carte ni son nom quand le siège ne la voit plus (un Program remis
//! sous un deck, 5.5.4), comme un modificateur. `null` pour un corps de la Legends area, qui n'attaque jamais de là.

use serde::Serialize;

use super::{card_type, legends_away};
use crate::cards::ast::CardType;
use crate::effect::persistent;
use crate::referee::Guard;
use crate::state::{CardInstance, Readiness, SeatState};
use crate::turn::{attack_rules, power};
use crate::view::Reading;

const LAG: &str = "LAG";
const PROHIBITED: &str = "ne peut pas attaquer";
/// La `duration` d'un modificateur persistant : aucun pas ne la termine.
const PERSISTENT: &str = "persistent";
/// `CyberpunkBoardAttack::LIFTS` : ce qui lève Lag, pour une cible au moins.
const LIFTS: [&str; 3] = [
    attack_rules::LAGGING,
    attack_rules::LAGGING_UNITS,
    attack_rules::LAGGING_GIG_AREA,
];

#[derive(Serialize)]
#[serde(rename_all = "camelCase")]
pub struct Body<'a> {
    id: &'a str,
    zone: &'static str,
    power: i64,
    modifiers: Vec<Modifier<'a>>,
    state: Option<Readiness>,
    lag: bool,
    gears: Vec<&'a str>,
    cannot_attack: Option<&'static str>,
    cannot_attack_reason: Option<Reason<'a>>,
    go_solo: Option<legends_away::Badge>,
}

/// `CurrentPower::modifiers()` : ce qui change la power au-delà des Gears, la source nommée pour le lecteur.
#[derive(Serialize)]
struct Modifier<'a> {
    source: &'a str,
    card: Option<&'a str>,
    amount: i64,
    duration: &'static str,
}

#[derive(Serialize)]
struct Reason<'a> {
    cause: &'static str,
    card: Option<&'a str>,
    text: String,
}

pub fn of<'a>(reading: &'a Reading, seat: &'a SeatState) -> Result<Vec<Body<'a>>, Guard> {
    let mut bodies = Vec::new();
    for (zone, area) in [("field", &seat.zones.field), ("legends", &seat.zones.legends)] {
        for card in area {
            if !card.face_up || card.equipped_to.is_some() || !is_body(card_type(reading, card)?) {
                continue;
            }
            let on_field = zone == "field";
            let barred = if on_field {
                barred(reading, seat.seat, card)?
            } else {
                None
            };
            let (cannot_attack, cannot_attack_reason) = barred.unzip();
            let gears = area.iter().filter(|gear| gear.equipped_to.as_ref() == Some(&card.id));
            bodies.push(Body {
                id: &card.id,
                zone,
                power: power::asked(reading.question(), &card.id)?,
                modifiers: modifiers(reading, &card.id)?,
                state: card.state,
                lag: card.lag,
                gears: gears.map(|gear| reading.hidden().name(&gear.id)).collect(),
                go_solo: if on_field && cannot_attack.is_none() {
                    legends_away::badge(reading, card)?
                } else {
                    None
                },
                cannot_attack,
                cannot_attack_reason,
            });
        }
    }

    Ok(bodies)
}

fn is_body(card_type: CardType) -> bool {
    matches!(card_type, CardType::Unit | CardType::Legend)
}

/// Les effets à durée dans l'ordre où ils ont commencé, puis les persistants.
fn modifiers<'a>(reading: &'a Reading, id: &str) -> Result<Vec<Modifier<'a>>, Guard> {
    let state = reading.state();
    let named = |source: &'a str, card: &'a str, amount: i64, duration: &'static str| Modifier {
        source: reading.hidden().name(source),
        card: (!reading.hidden().hides(source)).then_some(card),
        amount,
        duration,
    };
    let mut modifiers = Vec::new();
    for lasting in &state.effects.lasting {
        if let Some(amount) = power::given(state, lasting, id) {
            let source = &lasting.source;
            modifiers.push(named(&source.id, &source.card, amount, lasting.duration.as_str()));
        }
    }
    for standing in persistent::modifiers(reading.question(), id)? {
        modifiers.push(named(
            standing.source_id,
            standing.source_card,
            standing.amount,
            PERSISTENT,
        ));
    }

    Ok(modifiers)
}

/// `CyberpunkBoardAttack::why()` : [la règle](#ne-peut-pas-attaquer) et sa raison. Une interdiction gagne sur toute
/// permission (2.6).
fn barred<'a>(
    reading: &'a Reading,
    seat: i64,
    unit: &CardInstance,
) -> Result<Option<(&'static str, Reason<'a>)>, Guard> {
    let question = reading.question();
    if let Some(forbidding) = attack_rules::forbidding(question, seat, unit)? {
        let shown = !reading.hidden().hides(forbidding.source);
        let text = if shown {
            let name = &persistent::characteristics(reading.book(), forbidding.card)?.name;
            format!("{PROHIBITED} · {name}")
        } else {
            PROHIBITED.to_owned()
        };

        return Ok(Some((
            "2.6",
            Reason {
                cause: "prohibition",
                card: shown.then_some(forbidding.card),
                text,
            },
        )));
    }
    if !unit.lag {
        return Ok(None);
    }
    let grants = attack_rules::grants(question, seat, unit)?;
    let lifted = grants.iter().any(|grant| LIFTS.contains(&grant.as_str()));

    Ok((!lifted).then(|| {
        let lag = Reason {
            cause: "lag",
            card: None,
            text: LAG.to_owned(),
        };

        ("9.3.1.1", lag)
    }))
}
