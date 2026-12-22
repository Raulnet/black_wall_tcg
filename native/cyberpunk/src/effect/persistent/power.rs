//! `Effect\Persistent\PersistentPower` — ce que les effets persistants ajoutent à la power d'une carte
//! maintenant (cyberpunk E8/2.20), lu par `Card\CurrentPower` à côté des modificateurs des effets à durée :
//! « this Unit has +2 power while fighting a Legend », « Friendly ARASAKA Units have +1 power while attacking »,
//! « During your turn, this Legend has +2 power for each of its equipped Gear » (`have`, 10.22, 10.23).
//!
//! - **while attacking** (10.23) : de la déclaration jusqu'à la fin de l'attaque — l'attaque que l'état tient,
//!   pas `fight` et `steal` compris (FAQ A236, A246) ;
//! - **while fighting a Legend** : au pas `fight`, la carte parmi les deux combattants et l'autre une Legend
//!   (4.2.1 : une Legend au terrain est une Unit et une Legend) ;
//! - **during your turn** (`during_your_turn`) : tant que son contrôleur est le joueur du tour — une condition
//!   de l'effet, jamais une durée avec une fin ;
//! - **for each of its equipped Gear** : les Gears qui lui sont équipés maintenant.
//!
//! Sa `duration` est `persistent` : aucun pas ne la termine, sa source qui quitte le fait.

use crate::cards::CardBook;
use crate::cards::ast::{CardType, Duration, Verb, While};
use crate::referee::NotPorted;
use crate::state::{Attack, AttackStep, GameState};

use super::reader::{Active, active, all_cards, characteristics, index, self_form};

/// Un modificateur de power persistant — `{source, card, amount, duration: 'persistent'}` du PHP, la durée
/// toujours `persistent` ici.
pub struct Modifier {
    /// L'identité de la carte source.
    pub source_id: String,
    /// Le slug de la carte source.
    pub source_card: String,
    /// Le montant signé.
    pub amount: i64,
}

/// `PersistentPower::modifiers()` : ce que les effets persistants ajoutent à la power de `card_id` maintenant.
pub fn modifiers(state: &GameState, book: &CardBook, card_id: &str) -> Result<Vec<Modifier>, NotPorted> {
    let mut found = Vec::new();
    for active in active(state, book)? {
        let effect = active.effect;
        if effect.verb != Verb::Have {
            continue;
        }
        let Some(power) = effect.power.as_ref() else {
            continue;
        };
        if !covers(state, book, &active, card_id)? || !applies(state, book, &active, card_id)? {
            continue;
        }
        let times = if effect.for_each.is_some() {
            gears(state, card_id)
        } else {
            1
        };
        found.push(Modifier {
            source_id: active.source_id.clone(),
            source_card: active.source_card.clone(),
            amount: power.value.unwrap_or(0) * times,
        });
    }

    Ok(found)
}

/// `PersistentPower::covers()` : l'acteur de l'instruction nomme-t-il la carte — « this », ou une classe
/// d'Units amicales (`tags`, `other`).
fn covers(state: &GameState, book: &CardBook, active: &Active, card_id: &str) -> Result<bool, NotPorted> {
    // `(array) ($fields['actor'] ?? [])` : un acteur absent se lit comme le groupe vide.
    let actor = active.effect.actor.clone().unwrap_or_default();
    if self_form(Some(&actor)) {
        return Ok(card_id == active.self_id());
    }
    // 4.2.1 : une Unit est au terrain — `Board::card($state->seat($active->controller), Field, $cardId)`.
    let unit = state.seats[index(active.controller)]
        .zones
        .field
        .iter()
        .find(|card| card.id == card_id);
    let Some(unit) = unit else {
        return Ok(false);
    };
    if unit.equipped_to.is_some() || (actor.other == Some(true) && card_id == active.source_id) {
        return Ok(false);
    }
    // Review E11/3.14, tranchée par Raulnet : la comparaison des tags est INSENSIBLE À LA CASSE — la ligne de
    // saburo-arasaka demande « ARASAKA » quand les classifications impriment « Arasaka ».
    let wanted: Vec<String> = actor
        .tags
        .as_deref()
        .unwrap_or_default()
        .iter()
        .map(|tag| tag.to_lowercase())
        .collect();
    let printed: Vec<String> = characteristics(book, &unit.card)?
        .tags
        .iter()
        .map(|tag| tag.to_lowercase())
        .collect();

    Ok(wanted.iter().all(|tag| printed.contains(tag)))
}

/// `PersistentPower::applies()` : le moment où l'effet s'applique — pendant le tour de son contrôleur
/// (`during_your_turn`), tant que la carte attaque, tant qu'elle combat une Legend.
fn applies(state: &GameState, book: &CardBook, active: &Active, card_id: &str) -> Result<bool, NotPorted> {
    if active.effect.duration == Some(Duration::DuringYourTurn) && state.active_seat != Some(active.controller) {
        return Ok(false);
    }
    // `Attack::fought($state, $cardId)` (ADR 0880 : un perdant en attente garde son combat) — la branche des
    // marques est la fiche 3.26, et ne se lit que si le `while` s'en sert.
    let attack = fought(state, card_id, active.effect.during.is_some())?;
    match active.effect.during {
        None => Ok(true),
        Some(While::WhileAttacking) => Ok(attack.as_ref().is_some_and(|attack| attack.attacker == card_id)),
        Some(While::WhileFighting) => {
            let Some(attack) = attack else {
                return Ok(false);
            };
            let opposing = if attack.attacker == card_id {
                attack.target.as_deref()
            } else {
                Some(attack.attacker.as_str())
            };
            Ok(attack.step == AttackStep::Fight
                && (attack.attacker == card_id || attack.target.as_deref() == Some(card_id))
                && legend(state, book, opposing)?)
        }
    }
}

/// `Attack::fought()` : l'attaque en cours, sinon le combat retenu sur la marque de défaite de la carte
/// (1.15, ADR 0880). La branche des marques est la fiche 3.26 : tant qu'elle n'est pas portée, la lire rend
/// « non porté » en la nommant — mais seulement quand un `while` s'en sert, sans quoi la lecture ne change
/// rien (le PHP lit l'attaque dans tous les cas, le `match` sur `null` ne s'en sert pas).
pub fn fought(state: &GameState, card_id: &str, while_matters: bool) -> Result<Option<Attack>, NotPorted> {
    if let Some(attack) = &state.attack {
        return Ok(Some(attack.clone()));
    }
    if while_matters
        && state
            .effects
            .replaced
            .iter()
            .any(|mark| mark.fight.is_some() && mark.cards.iter().any(|id| id == card_id))
    {
        return Err(NotPorted::new(format!(
            "le combat retenu sur la marque de défaite de `{card_id}` (`Attack::fought()`, fiche 3.26)"
        )));
    }

    Ok(None)
}

/// `PersistentPower::legend()` : le type IMPRIMÉ de la carte, pas `isUnitIn`.
fn legend(state: &GameState, book: &CardBook, card_id: Option<&str>) -> Result<bool, NotPorted> {
    let Some(card_id) = card_id else {
        return Ok(false);
    };
    for seat in &state.seats {
        for card in all_cards(seat) {
            if card.id == card_id {
                return Ok(characteristics(book, &card.card)?.card_type == CardType::Legend);
            }
        }
    }

    Ok(false)
}

/// `PersistentPower::gears()` : les Gears équipés à la carte maintenant, où qu'ils soient.
fn gears(state: &GameState, card_id: &str) -> i64 {
    let mut gears = 0;
    for seat in &state.seats {
        for card in all_cards(seat) {
            gears += i64::from(card.equipped_to.as_deref() == Some(card_id));
        }
    }

    gears
}
