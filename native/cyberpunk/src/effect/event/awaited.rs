//! `Effect\Event\Awaited` — ce que les déclencheurs que les effets ont CRÉÉS attendent, entendu là où le moteur émet
//! un événement (E8/2.23.3), lu par [`Hearing`](super::Hearing) sur chaque événement.
//!
//! - **« The next time a friendly Unit wins a fight by 3+ power this turn »** (`next_time_this_turn`, 10.16,
//!   ADR 0573) : l'Unit est choisie quand l'effet se résout, liée à `{at}.trigger.event.actor` ; le premier
//!   événement de ses verbes que cette Unit fait ce tour — à la marge imprimée, sa Power contre celle de l'Unit
//!   adverse — rend les effets du déclencheur en attente, l'Unit adverse liée à `{at}.trigger.event.target`, et le
//!   déclencheur s'en va (FAQ Q42 : il ne tire qu'une fois).
//! - **« If that Unit steals or fights, defeat it at the end of this turn »** (`since: resolution`) : un événement
//!   de ses verbes fait par la pièce que le déclencheur créé a liée écrit la marque que sa condition lira quand il
//!   tire. La lecture syntaxique de cette condition (`EventCondition::since()`) est portée ici avec l'audition qui
//!   l'appelle ; son ÉVALUATION est la fiche 3.19.

use std::collections::HashSet;

use crate::cards::CardBook;
use crate::cards::ast::{ConditionNode, EventNode, Node, OnlyEvent, OnlyText, Ref, Resolution, Verb};
use crate::referee::NotPorted;
use crate::state::{Binding, DelayedTiming, DelayedTrigger, EffectInstance, GameState, TurnMark};

use super::hearing::{push_mark, turn_mark_key};
use super::occurrence::{Occurrence, VERBS};

/// `Effect\Event\Awaited`.
pub struct Awaited<'a> {
    book: &'a CardBook,
}

impl<'a> Awaited<'a> {
    pub fn new(book: &'a CardBook) -> Awaited<'a> {
        Awaited { book }
    }

    /// `Awaited::heard()` — l'état avec les effets rendus en attente, les déclencheurs tirés partis et les marques
    /// écrites, et combien sont devenus en attente.
    pub fn heard(
        &self,
        state: &GameState,
        event: &Occurrence,
        read: &GameState,
    ) -> Result<(GameState, i64), NotPorted> {
        let effects = &state.effects;
        let mut pending = effects.pending.clone();
        let mut sequence = effects.sequence;
        let mut kept: Vec<DelayedTrigger> = Vec::new();
        let mut marks: Vec<TurnMark> = Vec::new();
        for trigger in &effects.delayed {
            let node = self.node(trigger)?;
            let mark = match node {
                Some(node) => self.mark(trigger, node, event, state.turn),
                None => None,
            };
            if let Some(mark) = mark {
                push_mark(&mut marks, mark);
            }
            let met = match node {
                Some(node) if trigger.timing == DelayedTiming::NextTimeThisTurn => {
                    self.met(trigger, node, event, read)?
                }
                _ => None,
            };
            match met {
                None => kept.push(trigger.clone()),
                Some(met) => {
                    sequence += 1;
                    let mut bound = trigger.bound.clone();
                    bound.extend(met);
                    pending.push(EffectInstance {
                        id: sequence,
                        controller: trigger.controller,
                        source: trigger.source.clone(),
                        line: trigger.line,
                        trigger: None,
                        node: Some(trigger.at.clone()),
                        bound,
                    });
                }
            }
        }
        let count = pending.len() as i64 - effects.pending.len() as i64;
        if count == 0 && marks.is_empty() {
            return Ok((state.clone(), 0));
        }
        let known: HashSet<String> = effects.once_per_turn.iter().map(turn_mark_key).collect();
        let mut after = state.clone();
        after.effects.pending = pending;
        after.effects.sequence = sequence;
        after.effects.delayed = kept;
        after
            .effects
            .once_per_turn
            .extend(marks.into_iter().filter(|mark| !known.contains(&turn_mark_key(mark))));

        Ok((after, count))
    }

    /// `Awaited::node()` — le nœud du déclencheur créé, lu à sa place dans la ligne de sa carte source.
    fn node(&self, trigger: &DelayedTrigger) -> Result<Option<&'a Node>, NotPorted> {
        let book = self.book;
        let card = book
            .card_of(&trigger.source.card)
            .ok_or_else(|| NotPorted::new(format!("la carte `{}`, absente du corpus suivi", trigger.source.card)))?;
        for line in &card.ast.lines {
            if line.index == trigger.line
                && let Some(ability) = &line.ability
            {
                return Ok(crate::effect::paths::node(ability, &trigger.at));
            }
        }

        Ok(None)
    }

    /// `Awaited::met()` — les liaisons que l'événement apporte quand il rencontre le déclencheur, `None` quand il ne
    /// le rencontre pas.
    fn met(
        &self,
        trigger: &DelayedTrigger,
        node: &Node,
        event: &Occurrence,
        read: &GameState,
    ) -> Result<Option<Vec<Binding>>, NotPorted> {
        let Node::Delayed(delayed) = node else {
            // Un nœud qui n'est pas un `delayed` n'a pas de déclencheur : `eventVerbs()` vide, aucune rencontre.
            return Ok(None);
        };
        let OnlyText::Text(text) = &delayed.trigger;
        let verbs: &[Verb] = match &text.event {
            Some(EventNode::Event(event)) => &event.verbs,
            _ => &[],
        };
        let Some(actor) = event.actor.as_ref() else {
            return Ok(None);
        };
        if !verbs.contains(&event.verb)
            || !bound(trigger, &format!("{}.trigger.event.actor", trigger.at))
                .iter()
                .any(|id| id == &actor.id)
        {
            return Ok(None);
        }
        // « wins a fight by 3+ power » : sa Power contre celle de l'Unit adverse, telles que le combat les a lues.
        let margin = match &text.event {
            Some(EventNode::Event(awaited)) => awaited.margin.as_ref().and_then(|margin| margin.value),
            _ => None,
        };
        if let Some(margin) = margin {
            // « wins a fight by 3+ power » : sa Power contre celle de l'Unit adverse, lues PARESSEUSEMENT sur
            // `read` (l'état où elles ont été vues), telles que le combat les a lues.
            let Some(target) = event.target.as_ref() else {
                return Ok(None);
            };
            let power = actor.power(read)?.unwrap_or(0) - target.power(read)?.unwrap_or(0);
            if power < margin {
                return Ok(None);
            }
        }
        let Some(opposing) = event.target.as_ref() else {
            // Aucune cible : l'événement rencontre le déclencheur sans rien lier de plus.
            return Ok(Some(Vec::new()));
        };

        Ok(Some(vec![Binding {
            at: format!("{}.trigger.event.target", trigger.at),
            cards: vec![opposing.id.clone()],
            dice: Vec::new(),
            seats: Vec::new(),
            amount: None,
            option: None,
        }]))
    }

    /// `Awaited::mark()` — la marque qu'un événement de les verbes « depuis la résolution » écrit pour la pièce que
    /// le déclencheur créé a liée.
    fn mark(&self, trigger: &DelayedTrigger, node: &Node, event: &Occurrence, turn: i64) -> Option<TurnMark> {
        let condition = node_condition(node)?;
        let (verbs, at) = since(condition)?;
        let actor = event.actor.as_ref()?;
        if !verbs.contains(&event.verb) || !bound(trigger, &at).iter().any(|id| id == &actor.id) {
            return None;
        }

        Some(TurnMark {
            card: trigger.source.card.clone(),
            line: trigger.line,
            seat: trigger.controller,
            about: Some(actor.id.clone()),
            turn,
        })
    }
}

/// `Awaited::bound()` — les cartes liées à cette place par le déclencheur créé, `[]` quand aucune.
fn bound(trigger: &DelayedTrigger, at: &str) -> Vec<String> {
    trigger
        .bound
        .iter()
        .find(|binding| binding.at == at)
        .map(|binding| binding.cards.clone())
        .unwrap_or_default()
}

/// La condition d'un nœud, telle que `Awaited::mark()` la lit (`$node->fields['condition']`).
fn node_condition(node: &Node) -> Option<&ConditionNode> {
    match node {
        Node::Instruction(instruction) => instruction.condition.as_ref(),
        Node::Choice(choice) => choice.condition.as_ref(),
        Node::Delayed(delayed) => delayed.condition.as_ref(),
        Node::Unparsed(_) => None,
    }
}

/// `EventCondition::since()` — les verbes attendus et la place qui désigne la pièce, pour une condition `event`
/// `since: resolution` lue en entier ; `None` pour toute autre forme. Lecture syntaxique portée avec l'audition.
fn since(condition: &ConditionNode) -> Option<(Vec<Verb>, String)> {
    let ConditionNode::Condition(condition) = condition else {
        return None;
    };
    if condition.test != crate::cards::ast::ConditionTest::Event || condition.since != Some(Resolution::Resolution) {
        return None;
    }
    let Some(OnlyEvent::Event(event)) = &condition.event else {
        return None;
    };
    if event.verbs.is_empty() || event.verbs.iter().any(|verb| !VERBS.contains(verb)) {
        return None;
    }
    let actor = event.actor.as_ref()?;
    if !matches!(actor.reference, Some(Ref::It) | Some(Ref::That)) {
        return None;
    }
    let at = actor.antecedent.as_ref()?.at.clone();
    if !is_effect_target(&at) {
        return None;
    }
    // Les clefs que le PHP autorise : kind, verbs, actor, text.
    if event.target.is_some()
        || event.object.is_some()
        || event.keyword.is_some()
        || event.passive.is_some()
        || event.would.is_some()
        || event.margin.is_some()
        || event.duration.is_some()
    {
        return None;
    }

    Some((event.verbs.clone(), at))
}

/// `preg_match('/^effects\.\d+\.target$/', $at)` — une place `effects.N.target`.
fn is_effect_target(at: &str) -> bool {
    let Some(rest) = at.strip_prefix("effects.") else {
        return false;
    };
    let Some((index, last)) = rest.split_once('.') else {
        return false;
    };
    last == "target" && !index.is_empty() && index.bytes().all(|byte| byte.is_ascii_digit())
}
