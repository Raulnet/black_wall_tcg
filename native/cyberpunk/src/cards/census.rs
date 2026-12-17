//! Le recensement des CardAst LUS (fiche 1.4) : chaque genre de nœud, chaque verbe et chaque mot-clef compté en
//! parcourant les types Rust, à comparer au recensement aveugle du PHP (`Service/Native/CardAstCensus.php`), qui
//! compte les clefs `kind`, `verb(s)` et `keyword(s)` du JSON sans rien en comprendre.
//!
//! Les deux comptes sont égaux seulement si la lecture Rust a visité chaque nœud : un champ oublié ici, ou un type qui
//! perdrait un sous-nœud, se voit comme un écart. `BTreeMap` est un tableau associatif trié par clef, comme un
//! `ksort` : les deux recensements s'impriment dans le même ordre.

use std::collections::BTreeMap;

use serde::Serialize;

use super::ast::{
    Ability, CardAst, ChoiceOption, Condition, ConditionNode, Event, EventNode, Filter, Instruction, Node,
    OnlyCondition, OnlyEvent, OnlyInstruction, OnlyText, Quantity, Target, TextTrigger, Trigger,
};

/// Les genres de nœud que le schéma déclare (chaque `kind` de ses définitions), triés — confrontés à l'en-tête de
/// l'export par un test : un genre que le schéma ajouterait le fait rougir tant que ce fichier ne le lit pas.
pub const NODE_KINDS: &[&str] = &[
    "choice",
    "condition",
    "delayed",
    "event",
    "instruction",
    "keyword",
    "text",
    "unparsed",
];

/// Les comptes, sous les noms du PHP (`cardStatus`, `nodeKinds`…).
#[derive(Debug, Default, Clone, PartialEq, Eq, Serialize)]
#[serde(rename_all = "camelCase")]
pub struct Census {
    pub artifacts: u64,
    pub lines: u64,
    pub card_status: BTreeMap<String, u64>,
    pub line_genre: BTreeMap<String, u64>,
    pub line_status: BTreeMap<String, u64>,
    pub node_kinds: BTreeMap<String, u64>,
    pub verbs: BTreeMap<String, u64>,
    pub keywords: BTreeMap<String, u64>,
}

/// Le nom JSON d'une valeur d'`enum` (`Verb::LookAt` → `look_at`), tel que `serde` l'écrit.
fn name<T: Serialize>(value: &T) -> String {
    match serde_json::to_value(value) {
        Ok(serde_json::Value::String(name)) => name,
        other => panic!("une valeur d'enum s'écrit comme une chaîne, pas {other:?}"),
    }
}

fn add(counts: &mut BTreeMap<String, u64>, key: String) {
    *counts.entry(key).or_insert(0) += 1;
}

impl Census {
    /// Compte les artefacts donnés.
    pub fn of<'a>(artifacts: impl IntoIterator<Item = &'a CardAst>) -> Census {
        let mut census = Census::default();
        for artifact in artifacts {
            census.artifacts += 1;
            add(&mut census.card_status, name(&artifact.status));
            for line in &artifact.lines {
                census.lines += 1;
                add(&mut census.line_genre, name(&line.genre));
                add(&mut census.line_status, name(&line.status));
                for keyword in line.keywords.iter().flatten() {
                    add(&mut census.keywords, name(keyword));
                }
                census.options(line.options.iter().flatten());
                if let Some(ability) = &line.ability {
                    census.ability(ability);
                }
            }
        }
        census
    }

    fn kind(&mut self, kind: &str) {
        add(&mut self.node_kinds, kind.to_owned());
    }

    fn ability(&mut self, ability: &Ability) {
        for trigger in &ability.triggers {
            match trigger {
                Trigger::Keyword(keyword) => {
                    self.kind("keyword");
                    add(&mut self.keywords, name(&keyword.keyword));
                }
                Trigger::Text(text) => self.text(text),
                Trigger::Unparsed(_) => self.kind("unparsed"),
            }
        }
        for OnlyInstruction::Instruction(instruction) in ability.cost_changes.iter().flatten() {
            self.instruction(instruction);
        }
        self.condition_node(ability.condition.as_ref());
        self.nodes(&ability.effects);
    }

    fn text(&mut self, text: &TextTrigger) {
        self.kind("text");
        match &text.event {
            Some(EventNode::Event(event)) => self.event(event),
            Some(EventNode::Unparsed(_)) => self.kind("unparsed"),
            None => {}
        }
    }

    fn event(&mut self, event: &Event) {
        self.kind("event");
        for verb in &event.verbs {
            add(&mut self.verbs, name(verb));
        }
        self.targets([&event.actor, &event.target, &event.object]);
        if let Some(keyword) = &event.keyword {
            add(&mut self.keywords, name(keyword));
        }
        if let Some(margin) = &event.margin {
            self.filter(margin);
        }
    }

    fn nodes(&mut self, nodes: &[Node]) {
        for node in nodes {
            match node {
                Node::Instruction(instruction) => self.instruction(instruction),
                Node::Choice(choice) => {
                    self.kind("choice");
                    self.targets([&choice.chooser]);
                    self.options(&choice.options);
                    self.condition_node(choice.condition.as_ref());
                }
                Node::Delayed(delayed) => {
                    self.kind("delayed");
                    let OnlyText::Text(trigger) = &delayed.trigger;
                    self.text(trigger);
                    self.nodes(&delayed.effects);
                    self.condition_node(delayed.condition.as_ref());
                }
                Node::Unparsed(_) => self.kind("unparsed"),
            }
        }
    }

    fn options<'a>(&mut self, options: impl IntoIterator<Item = &'a ChoiceOption>) {
        for option in options {
            self.nodes(&option.effects);
        }
    }

    fn instruction(&mut self, instruction: &Instruction) {
        self.kind("instruction");
        add(&mut self.verbs, name(&instruction.verb));
        self.targets([
            &instruction.actor,
            &instruction.target,
            &instruction.object,
            &instruction.source,
            &instruction.for_each,
        ]);
        for amount in [&instruction.amount, &instruction.power, &instruction.cost_change]
            .into_iter()
            .flatten()
        {
            self.quantity(amount.equal_to.as_ref());
        }
        if let Some(keyword) = &instruction.keyword {
            add(&mut self.keywords, name(keyword));
        }
        self.condition_node(instruction.condition.as_ref());
        if let Some(bound) = &instruction.bound {
            let OnlyEvent::Event(event) = &bound.event;
            self.event(event);
        }
        self.options(instruction.options.iter().flatten());
    }

    fn condition_node(&mut self, node: Option<&ConditionNode>) {
        match node {
            Some(ConditionNode::Condition(condition)) => self.condition(condition),
            Some(ConditionNode::Unparsed(_)) => self.kind("unparsed"),
            None => {}
        }
    }

    fn condition(&mut self, condition: &Condition) {
        self.kind("condition");
        self.targets([&condition.subject, &condition.object, &condition.than]);
        self.quantity(condition.left.as_ref());
        self.quantity(condition.right.as_ref());
        if let Some(keyword) = &condition.keyword {
            add(&mut self.keywords, name(keyword));
        }
        if let Some(OnlyEvent::Event(event)) = &condition.event {
            self.event(event);
        }
        for OnlyCondition::Condition(member) in condition.conditions.iter().flatten() {
            self.condition(member);
        }
    }

    fn targets<const N: usize>(&mut self, targets: [&Option<Target>; N]) {
        for target in targets.into_iter().flatten() {
            self.target(target);
        }
    }

    fn target(&mut self, target: &Target) {
        if let Some(keyword) = &target.keyword {
            add(&mut self.keywords, name(keyword));
        }
        if let Some(verb) = &target.verb {
            add(&mut self.verbs, name(verb));
        }
        for filter in target.filters.iter().flatten() {
            self.filter(filter);
        }
        if let Some(antecedent) = &target.antecedent {
            for verb in antecedent.verbs.iter().flatten() {
                add(&mut self.verbs, name(verb));
            }
        }
    }

    fn filter(&mut self, filter: &Filter) {
        if let Some(keyword) = &filter.keyword {
            add(&mut self.keywords, name(keyword));
        }
        self.quantity(filter.reference.as_ref());
    }

    fn quantity(&mut self, quantity: Option<&Quantity>) {
        if let Some(of) = quantity.and_then(|quantity| quantity.of.as_deref()) {
            self.target(of);
        }
    }
}
