//! Le voleur d'un `steal` par un effet, resté sur le plateau ou parti (cyberpunk E14/4.3, ADR 0906 et 0907).
//!
//! **Qui vole** : la pièce que l'instruction nomme (« *it also steals a Gig* », Appetite for Destruction), l'Unit que
//! le déclencheur d'un Gear a vue voler (« *the first time this Unit steals…* », Gorilla Arms, 4.11.3), le porteur d'un
//! Gear, la source elle-même ; sinon le joueur ([`of`]). L'offre des Gigs et la résolution le lisent ici toutes deux.
//!
//! <a id="parti"></a>
//! **Parti avant la résolution, il reste le voleur**, lu comme il était quand il était encore valide (10.10.1).
//! L'identité est dans les liaisons de l'effet ; sa Power et sa zone, elles, ne se relisent plus une fois ses Gears
//! détachés (11.6.3), ses effets à durée finis et la pièce au trash ou retirée du jeu. [`leaving`] les écrit donc sur
//! chaque effet qui attend et la nomme voleur (`thief`, état 1.17), juste avant le départ — la même lecture que celle
//! de la Power d'une pièce {DEFEATED} (11.23.3). Un état d'avant la 1.17 dont le voleur est déjà parti ne porte pas la
//! clef : le voleur y est lu là où il est, sa Power imprimée.

use crate::cards::CardBook;
use crate::cards::ast::{CardType, Designates, EventNode, Node, Ref, Trigger, Verb};
use crate::referee::Guard;
use crate::state::{Binding, DepartedThief, EffectInstance, GameState, ZoneKind};
use crate::turn::play_rules;

use super::condition::Resolving;
use super::event::seen::{self, Seen};
use super::{ability, designated, paths, targets};

/// La pièce qui vole.
pub(crate) struct Thief {
    pub id: String,
    /// Ce qu'elle était juste avant de quitter le plateau, `None` tant qu'elle y est.
    pub departed: Option<DepartedThief>,
}

impl Thief {
    /// Une pièce du plateau : l'attaquant (11.5.1.1.1).
    pub(crate) fn in_play(id: &str) -> Thief {
        Thief {
            id: id.to_owned(),
            departed: None,
        }
    }

    /// La pièce telle que l'événement du vol la montre : partie, dans la zone et avec la Power qu'elle avait, du côté du
    /// siège `controller` de l'effet, qui la contrôlait.
    pub(super) fn seen(&self, state: &GameState, controller: i64) -> Result<Option<Seen>, Guard> {
        let seen = Seen::of(state, &self.id)?;

        Ok(match &self.departed {
            None => seen,
            Some(departed) => seen.map(|seen| Seen {
                seat: controller,
                zone: Some(departed.zone),
                departed_power: Some(departed.power),
                ..seen
            }),
        })
    }
}

/// `StealHandler::actor()` : la pièce qui vole par l'instruction `node`, à la place `at` — `None`, le joueur.
pub(super) fn of(context: &Resolving, node: &Node, at: &str) -> Result<Option<Thief>, Guard> {
    let id = identity(context, node, at)?;

    Ok(id.map(|id| Thief {
        id,
        departed: context.effect.thief.clone(),
    }))
}

/// La même, lue par la demande qui offre les Gigs ([`targets::Reading::candidates`]).
pub(super) fn asked(reading: &targets::Reading) -> Result<Option<Thief>, Guard> {
    let Some(node) = paths::at(reading.ability, reading.next) else {
        return Ok(None);
    };
    let context = Resolving {
        state: reading.state,
        book: reading.book,
        effect: reading.effect,
        ability: reading.ability,
        line_index: reading.effect.line,
        line_bearer: reading.line.bearer.is_some(),
        next: reading.next,
        done: reading.done,
        chance: None,
    };

    of(&context, node, reading.next)
}

fn identity(context: &Resolving, node: &Node, at: &str) -> Result<Option<String>, Guard> {
    if designated::role_of(node, "actor").is_some() {
        return Ok(designated::cards(context, node, at, "actor")?.into_iter().next());
    }
    let source = &context.effect.source;
    let Some(seat) = source.seat else {
        return Ok(None);
    };
    let printed = targets::characteristics(context.book, &source.card)?.card_type;
    // Le Gear part avec son porteur (11.6.3), ou seul : l'Unit que son déclencheur a vue voler reste le voleur.
    if printed == CardType::Gear
        && let Some(bearer) = triggering_bearer(context)
    {
        return Ok(Some(bearer));
    }
    let zone = crate::invariants::zone_of(&context.state.seats[seat as usize], &source.id);
    if !matches!(zone, Some("field") | Some("legends")) {
        return Ok(None);
    }
    match printed {
        CardType::Gear => Ok(designated::holder(context)),
        CardType::Program => Ok(None),
        // Une Unit ou une Legend vole elle-même. Aucune carte du corpus ne l'imprime : prouvé par les cas de scénario
        // de `GigVerbsTest` (cyberpunk E12/3.3).
        CardType::Unit | CardType::Legend => Ok(Some(source.id.clone())),
    }
}

/// « *this Unit* » du déclencheur d'un Gear, quand c'est elle qui agit : l'Unit que l'événement a liée.
fn triggering_bearer(context: &Resolving) -> Option<String> {
    let index = context.effect.trigger?;
    let Trigger::Text(trigger) = context.ability.triggers.get(usize::try_from(index).ok()?)? else {
        return None;
    };
    let Some(EventNode::Event(event)) = &trigger.event else {
        return None;
    };
    event
        .actor
        .as_ref()
        .filter(|actor| actor.reference == Some(Ref::This) && actor.designates == Some(Designates::EquippedCard))?;

    context
        .bound(&format!("triggers.{index}.event.actor"))
        .and_then(|binding| binding.cards.first().cloned())
}

/// La pièce `id` va quitter le plateau : chaque effet en attente, en cours ou suspendu dont elle est le voleur garde sa
/// zone et sa Power de maintenant. Appelée AVANT le déplacement, par les deux chemins qui en font quitter une
/// ([`crate::turn::defeat::of`], `zone_verbs::moves`).
pub(crate) fn leaving(state: &mut GameState, id: &str) -> Result<(), Guard> {
    let effects = &state.effects;
    if effects.pending.is_empty() && effects.resolving.is_none() && effects.suspended.is_none() {
        return Ok(());
    }
    let zones = (0..state.seats.len()).find_map(|seat| seen::zone_of(state, seat, id));
    let Some(zone @ (ZoneKind::Field | ZoneKind::Legends)) = zones else {
        return Ok(());
    };
    let book = play_rules::book()?;
    let mut waiting: Vec<(&EffectInstance, String, &[Binding])> = effects
        .pending
        .iter()
        .map(|effect| (effect, paths::first(effect), [].as_slice()))
        .collect();
    for resolution in effects.resolving.iter().chain(&effects.suspended) {
        waiting.push((&resolution.effect, resolution.next.clone(), &resolution.done));
    }
    let mut stealing = Vec::new();
    for (effect, next, done) in waiting {
        if effect.thief.is_none() && steals_by(state, book, effect, next, done, id)? {
            stealing.push(effect.id);
        }
    }
    if stealing.is_empty() {
        return Ok(());
    }
    let thief = DepartedThief {
        zone,
        power: seen::current_power(state, id)?,
    };
    let effects = &mut state.effects;
    let resolutions = effects.resolving.iter_mut().chain(&mut effects.suspended);
    for effect in effects
        .pending
        .iter_mut()
        .chain(resolutions.map(|resolution| &mut resolution.effect))
    {
        if stealing.contains(&effect.id) {
            effect.thief = Some(thief.clone());
        }
    }

    Ok(())
}

/// L'effet a-t-il encore, à `next` ou après, un vol dont la pièce `id` est le voleur ? « *steals N fewer Gig* » n'en est
/// pas un.
fn steals_by(
    state: &GameState,
    book: &CardBook,
    effect: &EffectInstance,
    mut next: String,
    done: &[Binding],
    id: &str,
) -> Result<bool, Guard> {
    let line = ability::line(book, &effect.source.card, effect.line, effect.id)?;
    let Some(ability) = &line.ability else {
        return Ok(false);
    };
    while let Some(node) = paths::node(ability, &next) {
        let steals = matches!(node, Node::Instruction(instruction) if instruction.verb == Verb::Steal
            && instruction.amount.as_ref().and_then(|amount| amount.fewer) != Some(true));
        if steals {
            let context = Resolving {
                state,
                book,
                effect,
                ability,
                line_index: effect.line,
                line_bearer: line.bearer.is_some(),
                next: &next,
                done,
                chance: None,
            };
            if identity(&context, node, &next)?.as_deref() == Some(id) {
                return Ok(true);
            }
        }
        next = paths::after(&next);
    }

    Ok(false)
}
