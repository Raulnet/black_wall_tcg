//! `CyberpunkOfferPrices` — les €$ qu'une action offerte paie (`cost`) et ceux qu'elle donne (`gain`), par les lectures
//! mêmes qui jugent son paiement dans l'offre. `None` pour une action qui n'en paie, ou n'en donne, aucun :
//!
//! | Action | `cost` |
//! |---|---|
//! | `play_unit`, `play_gear`, `play_program`, `react_play_program` | le coût imprimé, changé par les coûts en vigueur (11.1.2.1) |
//! | `play_legend` | le coût imprimé (4.5) |
//! | `go_solo` | le même, plus ce que les lignes du Rival ajoutent (11.29.1) |
//! | `call_legend`, `react_call_legend` | 1 €$ (11.14.1), 0 sous « for free » |
//! | `activate`, `react_activate` | les €$ de son coût d'activation (10.19.3), `{Spend}` n'en étant pas |
//! | `apply_effect` | le N de « You may pay N €$ » (2.7) |

use super::Reading;
use crate::cards::ast::{LineGenre, Node, Verb};
use crate::effect::asked::Asked;
use crate::effect::{ability, persistent};
use crate::referee::NotPorted;
use crate::request::{ActionKind, LegalAction, designation};
use crate::state::{CardInstance, SeatState};
use crate::turn::{activate_rules, call_rules, go_solo_rules};

/// 11.12.1.1, 5.8.1.2, 5.8.1.3 : la carte vendue est un Eddie prêt, qui paie 1 €$.
const SELL_GAIN: i64 = 1;

/// `CyberpunkOfferPrices::of()`, `action` telle que le moteur la juge : ses identités, jamais des places.
pub fn cost(reading: &Reading, seat: i64, action: &LegalAction) -> Result<Option<i64>, NotPorted> {
    use ActionKind::*;

    if action.kind() == ApplyEffect {
        return optional_payment(reading);
    }
    let Some(id) = action.designates().first() else {
        return Ok(None);
    };
    let owner = &reading.state().seats[seat as usize];

    match action.kind() {
        PlayUnit | PlayGear | PlayProgram | ReactPlayProgram => match held(&owner.zones.hand, id) {
            Some(card) => in_hand(reading, seat, card),
            None => Ok(None),
        },
        PlayLegend => printed_legend(reading, owner, id),
        GoSolo => match printed_legend(reading, owner, id)? {
            Some(printed) => go_solo_rules::cost(reading.question(), seat, id, printed).map(Some),
            None => Ok(None),
        },
        CallLegend | ReactCallLegend => call_rules::cost(reading.question(), seat).map(Some),
        Activate | ReactActivate => activated(reading, owner, action),
        _ => Ok(None),
    }
}

/// `CyberpunkOfferPrices::gain()`.
pub fn gain(kind: ActionKind) -> Option<i64> {
    (kind == ActionKind::SellForTurn).then_some(SELL_GAIN)
}

/// `CyberpunkOfferPrices::ofHand()` : ce qu'une carte de la main du siège demande, `None` pour un coût imprimé `null`.
pub fn in_hand(reading: &Reading, seat: i64, card: &CardInstance) -> Result<Option<i64>, NotPorted> {
    let printed = persistent::characteristics(reading.book(), &card.card)?.cost;
    let price = |printed| persistent::program_cost(reading.question(), seat, &card.card, printed);

    printed.map(price).transpose()
}

fn printed_legend(reading: &Reading, owner: &SeatState, id: &str) -> Result<Option<i64>, NotPorted> {
    let Some(legend) = held(&owner.zones.legends, id) else {
        return Ok(None);
    };

    persistent::characteristics(reading.book(), &legend.card).map(|read| read.cost)
}

fn activated(reading: &Reading, owner: &SeatState, action: &LegalAction) -> Result<Option<i64>, NotPorted> {
    let [id, line, ..] = action.designates() else {
        return Ok(None);
    };
    let card = held(&owner.zones.field, id).or_else(|| held(&owner.zones.legends, id));
    let (Some(card), Some(index)) = (card, designation::index_of("l", line)) else {
        return Ok(None);
    };
    let lines = ability::lines(reading.book(), &card.card)?.iter();
    let ability = lines
        .filter(|line| line.index == index && line.genre == LineGenre::Activated)
        .find_map(|line| line.ability.as_ref());

    ability
        .map(|ability| activate_rules::eddies(ability, owner))
        .transpose()
}

/// 2.7 : `None` pour toute autre instruction facultative, qui ne paie rien.
fn optional_payment(reading: &Reading) -> Result<Option<i64>, NotPorted> {
    let state = reading.state();
    if state.effects.resolving.is_none() {
        return Ok(None);
    }

    Ok(match Asked::of(state, reading.book())?.node {
        Node::Instruction(asked) if asked.verb == Verb::Pay => asked.amount.as_ref().and_then(|amount| amount.value),
        _ => None,
    })
}

/// `Board::card()`.
fn held<'a>(cards: &'a [CardInstance], id: &str) -> Option<&'a CardInstance> {
    cards.iter().find(|card| card.id == id)
}
