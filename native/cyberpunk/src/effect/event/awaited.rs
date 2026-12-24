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
//!   tire. La lecture syntaxique de cette condition (`EventCondition::since()`) comme son évaluation sont la fiche
//!   3.19 ([`condition`](crate::effect::condition)) ; l'audition n'écrit que la marque qu'elle lira.

use std::collections::HashSet;

use crate::cards::CardBook;
use crate::cards::ast::{
    Allegiance, Comparison, ConditionNode, Event, EventNode, Filter, Node, OnlyText, Property, Quantifier, Resolution,
    Target, TargetType, Timing, Verb,
};
use crate::cards::keys::Keyed;
use crate::effect::forms::Unread;
use crate::referee::NotPorted;
use crate::state::{Binding, DelayedTiming, DelayedTrigger, EffectInstance, GameState, TurnMark};

use super::hearing::{push_mark, turn_mark_key};
use super::occurrence::Occurrence;

/// `Effect\Event\Awaited`.
pub struct Awaited<'a> {
    book: &'a CardBook,
}

impl<'a> Awaited<'a> {
    pub fn new(book: &'a CardBook) -> Awaited<'a> {
        Awaited { book }
    }

    /// `Awaited::heard()`, sa moitié qui LIT : les déclencheurs que l'événement rencontre et les marques à écrire.
    /// [`Met::pended`] est celle qui écrit (E13/2.3) : entre les deux, l'audition écrit ses propres marques, que `read`
    /// ne doit pas porter.
    pub fn heard(&self, state: &GameState, event: &Occurrence, read: &GameState) -> Result<Met, NotPorted> {
        let mut triggers: Vec<(usize, Vec<Binding>)> = Vec::new();
        let mut marks: Vec<TurnMark> = Vec::new();
        for (rank, trigger) in state.effects.delayed.iter().enumerate() {
            let Some(node) = self.node(trigger)? else {
                continue;
            };
            if let Some(mark) = self.mark(trigger, node, event, state.turn) {
                push_mark(&mut marks, mark);
            }
            if trigger.timing == DelayedTiming::NextTimeThisTurn
                && let Some(bound) = self.met(trigger, node, event, read)?
            {
                triggers.push((rank, bound));
            }
        }

        Ok(Met { triggers, marks })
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
        let Some(ConditionNode::Condition(condition)) = crate::effect::asked::node_condition(node) else {
            return None;
        };
        let (verbs, at) = crate::effect::condition::since(condition)?;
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

/// Ce que [`Awaited::heard`] a lu, encore à écrire : le rang de chaque déclencheur rencontré avec ce que l'événement y
/// lie, et les marques.
pub struct Met {
    triggers: Vec<(usize, Vec<Binding>)>,
    marks: Vec<TurnMark>,
}

impl Met {
    /// Les effets rendus en attente, les déclencheurs tirés partis et les marques écrites ; combien sont devenus en
    /// attente.
    pub fn pended(self, state: &mut GameState) -> i64 {
        if self.triggers.is_empty() && self.marks.is_empty() {
            return 0;
        }
        let count = self.triggers.len() as i64;
        let effects = &mut state.effects;
        let known: HashSet<String> = effects.once_per_turn.iter().map(turn_mark_key).collect();
        let mut met = self.triggers.into_iter().peekable();
        for (rank, trigger) in std::mem::take(&mut effects.delayed).into_iter().enumerate() {
            let Some((_, found)) = met.next_if(|(at, _)| *at == rank) else {
                effects.delayed.push(trigger);
                continue;
            };
            effects.sequence += 1;
            let mut bound = trigger.bound;
            bound.extend(found);
            effects.pending.push(EffectInstance {
                id: effects.sequence,
                controller: trigger.controller,
                source: trigger.source,
                line: trigger.line,
                trigger: None,
                node: Some(trigger.at),
                bound,
            });
        }
        let marks = self.marks.into_iter();
        effects
            .once_per_turn
            .extend(marks.filter(|mark| !known.contains(&turn_mark_key(mark))));

        count
    }
}

/// `Awaited::unread()` : « the next time » cette Unit choisie combat, gagne ou perd un combat, à une marge de power au
/// moins — le moment d'un déclencheur créé, `None` quand il est lu.
pub fn unread(timing: Timing, event: &Event) -> Unread {
    let fights = |verb: &Verb| matches!(verb, Verb::Fight | Verb::WinFight | Verb::LoseFight);
    let by_power = |margin: &Filter| {
        margin.value.is_some() && margin.property == Some(Property::Power) && margin.comparison == Some(Comparison::Ge)
    };
    let read = timing == Timing::NextTimeThisTurn
        && !event.verbs.is_empty()
        && event.verbs.iter().all(fights)
        && event.only(&["actor", "margin"])
        && event.actor.as_ref().and_then(chosen).is_some()
        && event.margin.as_ref().is_none_or(by_power);

    (!read).then(|| format!("the moment « {} »", event.text))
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

/// `Awaited::awaited()` — la pièce qu'un « the next time … this turn » attend, choisie quand l'effet se
/// résout : le nœud acteur SANS sa clef `chosenAt`, `None` quand le nœud n'en attend aucune. Lecture syntaxique
/// câblée dans l'[exécuteur](crate::effect::executor), qui ouvre le `choose_targets` du PHP (fiche 3.20) quand
/// elle est rendue et que la pièce n'est pas encore liée à `{at}.trigger.event.actor` ; le nœud rendu est aussi
/// ce que `Asked::role('trigger.event.actor')` lie à la réponse ([`crate::effect::targets`]).
pub fn awaited(delayed: &crate::cards::ast::Delayed) -> Option<Target> {
    let OnlyText::Text(trigger) = &delayed.trigger;
    if trigger.timing != Timing::NextTimeThisTurn {
        return None;
    }
    let Some(EventNode::Event(event)) = &trigger.event else {
        return None;
    };
    chosen(event.actor.as_ref()?)
}

/// `Awaited::chosen()` — le nœud acteur d'une pièce choisie à la résolution (`chosenAt: resolution`,
/// quantifieur `a`, types `[unit]`, allégeance `friendly` ou `rival`, aucune autre clef que `text`), rendu
/// SANS sa clef `chosenAt` comme le PHP le rend, `None` pour toute autre forme.
fn chosen(actor: &Target) -> Option<Target> {
    // Les clefs que le PHP autorise : quantifier, allegiance, types, chosenAt, text.
    let others_absent = actor.reference.is_none()
        && actor.other.is_none()
        && actor.count.is_none()
        && actor.players.is_none()
        && actor.owner.is_none()
        && actor.states.is_none()
        && actor.tags.is_none()
        && actor.colors.is_none()
        && actor.dice.is_none()
        && actor.keyword.is_none()
        && actor.verb.is_none()
        && actor.name.is_none()
        && actor.filters.is_none()
        && actor.zone.is_none()
        && actor.position.is_none()
        && actor.designates.is_none()
        && actor.antecedent.is_none()
        && actor.allegiance_by_rule.is_none();
    let read = actor.chosen_at == Some(Resolution::Resolution)
        && actor.quantifier == Some(Quantifier::A)
        && actor.types.as_deref() == Some([TargetType::Unit].as_slice())
        && matches!(actor.allegiance, Some(Allegiance::Friendly) | Some(Allegiance::Rival))
        && others_absent;
    if !read {
        return None;
    }
    let mut node = actor.clone();
    node.chosen_at = None;
    Some(node)
}
