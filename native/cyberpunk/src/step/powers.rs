//! `CyberpunkStepPowers::add()` — les powers courantes (3.17.2) qu'une réponse montre : celle de la carte jouée et du
//! porteur d'un Gear, avant et après lui ; celles des deux camps d'une attaque déclarée. Toutes se lisent de cartes face
//! visible, les mêmes pour les deux sièges.
//!
//! **Un pas imposé n'en porte aucune** : la classe PHP saurait y ajouter `powers.given` (une power donnée par un effet),
//! mais ni `CyberpunkStepReplay` ni `CyberpunkSessionAdvance` ne l'appellent sur un pas imposé. Reproduit tel quel.

use super::moved::Played;
use crate::cards::ast::CardType;
use crate::fact::Fact;
use crate::ordered::Ordered;
use crate::referee::NotPorted;
use crate::request::ActionKind;
use crate::state::GameState;
use crate::turn::{play_rules::characteristics, power};

pub fn of(fact: &Fact, before: &GameState, after: &GameState) -> Result<Option<Ordered>, NotPorted> {
    match fact.option() {
        ActionKind::PlayUnit
        | ActionKind::PlayGear
        | ActionKind::PlayProgram
        | ActionKind::PlayLegend
        | ActionKind::GoSolo
        | ActionKind::ReactPlayProgram => played(fact, before, after),
        ActionKind::Attack => attack(after),
        _ => Ok(None),
    }
}

fn played(fact: &Fact, before: &GameState, after: &GameState) -> Result<Option<Ordered>, NotPorted> {
    let id = fact.designates().first().map(String::as_str).unwrap_or_default();
    let played = Played::of(after, fact.seat(), id);
    let (Some(_), Some(card)) = (played.zone, &played.card) else {
        return Ok(None);
    };
    let body = matches!(
        characteristics(&card.card)?.card_type,
        CardType::Unit | CardType::Legend
    );
    let holder = |state| played.holder().map(|holder| power::of(state, holder)).transpose();

    Ok(Some(Ordered::object([
        ("played", body.then(|| power::of(after, id)).transpose()?.into()),
        ("holder", holder(after)?.into()),
        ("holderBefore", holder(before)?.into()),
    ])))
}

fn attack(after: &GameState) -> Result<Option<Ordered>, NotPorted> {
    let Some(attack) = &after.attack else {
        return Ok(None);
    };
    let target = attack.target.as_deref().map(|target| power::of(after, target));

    Ok(Some(Ordered::object([
        ("attacker", power::of(after, &attack.attacker)?.into()),
        ("target", target.transpose()?.into()),
    ])))
}
