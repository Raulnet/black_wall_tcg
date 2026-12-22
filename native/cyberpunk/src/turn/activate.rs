//! `Turn\ActivateAnEffect::consequence()` (fiche 3.28) — la conséquence d'`activate` et de `react_activate`
//! (8.14, 10.18 à 10.21) : les coûts payés dans l'ordre imprimé (10.20.4), la carte dépensée, les déclencheurs
//! `spend` entendus, et l'effet OUVERT AussitÔt (10.20.6) par [`crate::effect::engine::activate`], avant ceux que le
//! paiement a pu rendre en attente (11.19.3.1, FAQ A191, A261, A309). La demande est fermée jusqu'à ce que tout se
//! résolve (10.18.1, 10.11.1) — `resume_main_phase` ou `resume_react_step` la rouvre (10.20.7).
//!
//! Le jugement a déjà vérifié la carte, la ligne, le registre et le coût ([`super::activate_rules`]) : les
//! `LogicException` du PHP que ce geste lèverait encore sont rendues « non porté » défensives, en nommant le manque.

use crate::cards::ast::LineGenre;
use crate::effect::event::seen::zone_of_seat;
use crate::effect::{ability, engine};
use crate::fact::Fact;
use crate::pay::{Payment, Spent, spend};
use crate::referee::NotPorted;
use crate::request::designation;
use crate::state::{CardInstance, GameState, Readiness, SeatState, ZoneKind};

use super::activate_rules::eddies;
use super::index;
use super::play::Played;
use super::play_rules::book;
use super::triggering::Triggering;

/// `ActivateAnEffect::consequence()` d'un fait accepté `activate` ou `react_activate` — jugée avant par
/// [`super::activate_rules`]. Rend l'état ouvert, les cartes dépensées dans l'ordre (`$spent`, rendu sous `paid`)
/// et les effets rencontrés sans être résolus (`$skipped`).
pub(crate) fn consequence(state: &GameState, fact: &Fact) -> Result<Played, NotPorted> {
    let seat = fact.seat();
    let book = book()?;
    let designates = fact.designates();
    let owner = &state.seats[index(seat)];
    // `self::card($owner, $action->designates[0] ?? '')` : le field puis le Legends area (8.14).
    let id = designates.first().map(String::as_str).unwrap_or("");
    let card = [ZoneKind::Field, ZoneKind::Legends]
        .iter()
        .find_map(|zone| zone_cards(owner, *zone).iter().find(|card| card.id == id))
        .ok_or_else(|| {
            NotPorted::new(format!(
                "{id} is on neither the field nor the Legends area of its seat."
            ))
        })?
        .clone();
    // `Designation::indexOf('l', …) ?? -1`, puis `EffectEngine::activatedLine()` — le jugement l'a déjà lue.
    let line_index = designation::index_of("l", designates.get(1).map(String::as_str).unwrap_or("")).unwrap_or(-1);
    let line = ability::lines(book, &card.card)?
        .iter()
        .find(|line| line.index == line_index && line.genre == LineGenre::Activated && line.ability.is_some())
        .ok_or_else(|| NotPorted::new(format!("{} has no activated line {line_index} (10.18).", card.card)))?;
    let printed = line.ability.as_ref().expect("la ligne lue porte une capacité");
    let cost = printed.cost.as_ref();
    let spend_flag = cost.is_some_and(|cost| cost.spend);
    // 11.19.1 : la carte dépensée — le porteur d'un Gear, dépensé avec lui (ADR 0559).
    let spender = spend_flag.then(|| spender(owner, &card).clone());
    // E8/2.23.2 : les €$ demandés, lus sur le siège AVANT le paiement.
    let eddies = eddies(printed, owner)?;
    // 10.19.3 : `{Spend}` imprimé avant `N €$` est payé d'abord ; « 1 €$, {Spend} » paie €$ d'abord.
    let spend_first = spender.is_some() && cost.is_some_and(|cost| spend_first(&cost.text));
    let mut spent: Vec<String> = match &spender {
        Some(spender) if spend_first => vec![spender.id.clone()],
        _ => Vec::new(),
    };
    let mut owner = owner.clone();
    if eddies > 0 {
        let except = spender.as_ref().map(|spender| spender.id.as_str());
        let (after, paid) = spend(&Payment::new(book), &owner, eddies, except).map_err(|spent| match spent {
            Spent::Short(message) | Spent::Unreadable(message) => NotPorted::new(format!("le paiement ({message})")),
        })?;
        owner = after;
        spent.extend(paid);
    }
    if let Some(spender) = &spender {
        owner = mark_spent(&owner, &spender.id)?;
        if !spend_first {
            spent.push(spender.id.clone());
        }
    }
    let mut paid_state = state.clone();
    paid_state.seats[index(seat)] = owner;
    // Chaque carte dépensée est un évènement `spend` (« When this Unit or Legend is spent », E8/2.18) : ce
    // qu'il fait rendre en attente attend (fiche 3.29).
    let paying = Triggering::new(book).spent(&paid_state, &spent)?;
    // 10.20.6 : l'effet s'ouvre aussitôt, avant ceux-ci ; la demande fermée (`withRequest(null)`).
    let mut opened = engine::activate(&paying.state, &card.id, line_index, seat, book)?;
    opened.request = None;

    Ok(Played {
        state: opened,
        paid: spent,
        skipped: paying.skipped,
    })
}

/// `ActivateAnEffect::spender()` (11.19.1) : la carte dépensée — le porteur d'un Gear, dépensé avec lui
/// (ADR 0559) ; le Gear lui-même quand son porteur n'est nulle part.
fn spender<'a>(owner: &'a SeatState, card: &'a CardInstance) -> &'a CardInstance {
    let Some(equipped_to) = &card.equipped_to else {
        return card;
    };
    let Some(zone) = zone_of_seat(owner, equipped_to) else {
        return card;
    };

    zone_cards(owner, zone)
        .iter()
        .find(|one| one.id == *equipped_to)
        .unwrap_or(card)
}

/// `ActivateAnEffect::spendFirst()` (10.19.3) : `{Spend}` imprimé avant `N €$` est payé d'abord.
fn spend_first(text: &str) -> bool {
    match (text.find("{Spend}"), text.find("€$")) {
        (Some(spend), Some(eddies)) => spend < eddies,
        (Some(_), None) => true,
        _ => false,
    }
}

/// `ActivateAnEffect::spent()` : la carte marquée dépensée dans sa zone — le `LogicException` du PHP (« is in no
/// area of its seat ») rendu « non porté » défensif.
fn mark_spent(owner: &SeatState, id: &str) -> Result<SeatState, NotPorted> {
    let zone = zone_of_seat(owner, id).ok_or_else(|| NotPorted::new(format!("{id} is in no area of its seat.")))?;
    let mut after = owner.clone();
    for card in zone_cards_mut(&mut after, zone) {
        if card.id == id {
            card.state = Some(Readiness::Spent);
        }
    }

    Ok(after)
}

/// Les cartes d'une zone du siège — `SeatState::cards($zone)`.
fn zone_cards(seat: &SeatState, zone: ZoneKind) -> &Vec<CardInstance> {
    match zone {
        ZoneKind::Hand => &seat.zones.hand,
        ZoneKind::Deck => &seat.zones.deck,
        ZoneKind::Field => &seat.zones.field,
        ZoneKind::Legends => &seat.zones.legends,
        ZoneKind::Eddies => &seat.zones.eddies,
        ZoneKind::Trash => &seat.zones.trash,
        ZoneKind::Removed => &seat.zones.removed,
        ZoneKind::Fixer | ZoneKind::Gig => unreachable!("une zone de dés ne tient pas de carte"),
    }
}

/// Les cartes d'une zone du siège, modifiables.
fn zone_cards_mut(seat: &mut SeatState, zone: ZoneKind) -> &mut Vec<CardInstance> {
    match zone {
        ZoneKind::Hand => &mut seat.zones.hand,
        ZoneKind::Deck => &mut seat.zones.deck,
        ZoneKind::Field => &mut seat.zones.field,
        ZoneKind::Legends => &mut seat.zones.legends,
        ZoneKind::Eddies => &mut seat.zones.eddies,
        ZoneKind::Trash => &mut seat.zones.trash,
        ZoneKind::Removed => &mut seat.zones.removed,
        ZoneKind::Fixer | ZoneKind::Gig => unreachable!("une zone de dés ne tient pas de carte"),
    }
}
