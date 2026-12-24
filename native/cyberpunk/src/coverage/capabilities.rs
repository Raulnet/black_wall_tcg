//! `Ability\LineCapabilities` — **ce qu'une ligne demande au moteur** : chaque capacité que son CardAst porte, à toute
//! profondeur, `dimension:valeur` (cyberpunk E12/3.6).
//!
//! Le parcours suit les nœuds qui ont un `kind` : un déclencheur, un événement, une instruction, une condition, un choix,
//! un déclencheur créé. Un groupe nominal n'en est pas un : le mot-clef ou le verbe qu'il porte (« the discarded card »)
//! est lu par la forme, pas compté ici.

use std::collections::BTreeMap;

use serde::Serialize;

use crate::cards::ast::{
    Ability, Condition, ConditionNode, Event, EventNode, Instruction, Line, LineStatus, Node, OnlyCondition,
    OnlyEvent, OnlyInstruction, OnlyText, Trigger,
};
use crate::cards::keys::id;

use super::Cause;

/// Ce qu'une ligne porte : ses capacités par nom, chacune avec la cause qu'elle donne quand rien ne l'exécute, et si
/// l'un de ses nœuds n'a pas été compilé.
#[derive(Default)]
pub struct Carried {
    pub names: BTreeMap<String, Cause>,
    pub unparsed: bool,
}

impl Carried {
    /// `LineCapabilities::of()`.
    pub fn of(line: &Line) -> Carried {
        let mut carried = Carried::default();
        carried.add(Cause::Genre, &line.genre);
        for keyword in line.keywords.iter().flatten() {
            carried.add(Cause::Keyword, keyword);
        }
        carried.unparsed = line.status == LineStatus::Unparsed;
        if let Some(ability) = line.ability.as_ref() {
            carried.ability(ability);
        }

        carried
    }

    fn add<T: Serialize>(&mut self, dimension: Cause, value: &T) {
        self.names
            .insert(format!("{}:{}", id(&dimension), id(value)), dimension);
    }

    fn ability(&mut self, ability: &Ability) {
        if ability.quick {
            self.add(Cause::Keyword, &"quick");
        }
        for trigger in &ability.triggers {
            self.trigger(trigger);
        }
        for OnlyInstruction::Instruction(change) in ability.cost_changes.iter().flatten() {
            self.instruction(change);
        }
        self.condition_node(ability.condition.as_ref());
        self.nodes(&ability.effects);
    }

    fn trigger(&mut self, trigger: &Trigger) {
        match trigger {
            Trigger::Keyword(printed) => self.add(Cause::Trigger, &printed.keyword),
            Trigger::Text(worded) => {
                self.add(Cause::Trigger, &worded.timing);
                self.event_node(worded.event.as_ref());
            }
            Trigger::Unparsed(_) => self.unparsed = true,
        }
    }

    fn event_node(&mut self, node: Option<&EventNode>) {
        match node {
            Some(EventNode::Event(event)) => self.event(event),
            Some(EventNode::Unparsed(_)) => self.unparsed = true,
            None => {}
        }
    }

    fn event(&mut self, event: &Event) {
        for verb in &event.verbs {
            self.add(Cause::Event, verb);
        }
        if let Some(keyword) = &event.keyword {
            self.add(Cause::Keyword, keyword);
        }
        if let Some(duration) = &event.duration {
            self.add(Cause::Duration, duration);
        }
    }

    fn nodes(&mut self, nodes: &[Node]) {
        for node in nodes {
            match node {
                Node::Instruction(instruction) => self.instruction(instruction),
                Node::Choice(choice) => {
                    self.add(Cause::Node, &"choice");
                    self.condition_node(choice.condition.as_ref());
                    for option in &choice.options {
                        self.nodes(&option.effects);
                    }
                }
                Node::Delayed(delayed) => {
                    // Son moment n'est pas un déclencheur de la ligne : seul l'événement qu'il attend est porté.
                    let OnlyText::Text(moment) = &delayed.trigger;
                    self.add(Cause::Node, &"delayed");
                    self.event_node(moment.event.as_ref());
                    self.condition_node(delayed.condition.as_ref());
                    self.nodes(&delayed.effects);
                }
                Node::Unparsed(_) => self.unparsed = true,
            }
        }
    }

    fn instruction(&mut self, instruction: &Instruction) {
        self.add(Cause::Verb, &instruction.verb);
        if let Some(keyword) = &instruction.keyword {
            self.add(Cause::Keyword, keyword);
        }
        if let Some(duration) = &instruction.duration {
            self.add(Cause::Duration, duration);
        }
        if let Some(during) = &instruction.during {
            self.add(Cause::Duration, during);
        }
        self.condition_node(instruction.condition.as_ref());
        if let Some(bound) = &instruction.bound {
            let OnlyEvent::Event(event) = &bound.event;
            self.event(event);
        }
        for option in instruction.options.iter().flatten() {
            self.nodes(&option.effects);
        }
    }

    fn condition_node(&mut self, node: Option<&ConditionNode>) {
        match node {
            Some(ConditionNode::Condition(condition)) => self.condition(condition),
            Some(ConditionNode::Unparsed(_)) => self.unparsed = true,
            None => {}
        }
    }

    fn condition(&mut self, condition: &Condition) {
        self.add(Cause::Condition, &condition.test);
        if let Some(OnlyEvent::Event(event)) = &condition.event {
            self.event(event);
        }
        for OnlyCondition::Condition(member) in condition.conditions.iter().flatten() {
            self.condition(member);
        }
    }
}
