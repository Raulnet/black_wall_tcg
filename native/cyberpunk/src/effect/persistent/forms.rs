//! `Persistent\PersistentForms` — les formes d'instruction qu'une ligne persistante déclare lire (cyberpunk E12/3.6) :
//! une power ou un mot-clef qu'une pièce A, un coût changé, une attaque interdite, limitée ou permise, et les gestes du
//! tour ([`super::gestures`]).

use crate::cards::ast::{
    Allegiance, Duration, Instruction, Keyword, Modality, Node, Player, Ref, State, Target, TargetType, Verb, While,
};
use crate::cards::keys::Keyed;
use crate::effect::forms::{Unread, typed};
use crate::turn::{granted, rival_units};

use super::{gestures, self_form};

/// `PersistentForms::unread()` : `None` quand la forme est lue.
pub fn unread(node: &Node) -> Unread {
    let read = match node {
        Node::Instruction(effect) if effect.link.is_none() => match effect.verb {
            Verb::Have if effect.keyword.is_some() => has_keyword(effect),
            Verb::Have => have(effect),
            Verb::Use => use_cost(effect),
            Verb::Attack => attack(effect),
            _ => gestures::reads(effect),
        },
        _ => false,
    };

    (!read).then(|| {
        format!(
            "« {} »: a persistent form not read",
            crate::effect::asked::node_text(node)
        )
    })
}

/// « this Unit has {Adrenaline} ».
fn has_keyword(effect: &Instruction) -> bool {
    effect.only(&["actor", "keyword", "condition"])
        && effect.keyword == Some(Keyword::Adrenaline)
        && self_form(effect.actor.as_ref())
}

/// « Rivals must pay +2 €$ to use {Go Solo} ».
fn use_cost(effect: &Instruction) -> bool {
    let rivals = |actor: &Target| actor.players.as_deref() == Some([Player::Rival].as_slice());

    effect.only(&["actor", "costChange", "keyword"])
        && effect.keyword == Some(Keyword::GoSolo)
        && effect.cost_change.as_ref().is_some_and(|change| change.value.is_some())
        && effect.actor.as_ref().is_some_and(rivals)
}

/// « this Unit has +2 power … », « friendly Units have … », pendant un combat, par Gear équipé, pendant ton tour.
fn have(effect: &Instruction) -> bool {
    let fought = |object: &Target| effect.during == Some(While::WhileFighting) && typed(object, &[TargetType::Legend]);
    let per_gear = |each: &Target| {
        each.reference == Some(Ref::Its)
            && typed(each, &[TargetType::Gear])
            && each.states.as_deref() == Some([State::Equipped].as_slice())
    };

    effect.only(&["actor", "power", "while", "object", "forEach", "duration", "condition"])
        && effect.power.as_ref().is_some_and(|power| power.value.is_some())
        && (self_form(effect.actor.as_ref()) || effect.actor.as_ref().is_some_and(friendly_units))
        && effect.object.as_ref().is_none_or(fought)
        && effect.for_each.as_ref().is_none_or(per_gear)
        && matches!(effect.duration, None | Some(Duration::DuringYourTurn))
}

fn friendly_units(actor: &Target) -> bool {
    actor.allegiance == Some(Allegiance::Friendly)
        && typed(actor, &[TargetType::Unit])
        && actor.only(&["allegiance", "types", "tags", "other"])
}

/// « can't attack », « can only attack rival Units », « can attack … the turn it's played ».
fn attack(effect: &Instruction) -> bool {
    let this = self_form(effect.actor.as_ref());
    let read = match effect.modality {
        Some(Modality::Cannot) => {
            effect.target.is_none()
                && matches!(effect.duration, None | Some(Duration::TurnPlayed))
                && (this || effect.actor.as_ref().is_some_and(rival_units))
        }
        Some(Modality::Only) => this && effect.duration.is_none() && effect.target.as_ref().is_some_and(rival_units),
        Some(Modality::Can) => this && granted(effect).is_some(),
        _ => false,
    };

    read && effect.only(&["actor", "target", "modality", "duration", "condition"])
}
