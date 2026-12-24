//! `Effect\Handlers` — **ce que le moteur exécute**, assemblé de ce que chaque gestionnaire déclare à côté de son code
//! (cyberpunk E12/3.6).
//!
//! Un gestionnaire de verbe est une entrée de la table `HANDLERS` de son module : son verbe, ce qu'il lit d'un nœud
//! (`unread`) et ce qu'il fait (`resolve`). L'exécuteur ne connaît que ces tables : un verbe retiré n'est plus déclaré
//! NI exécuté, et un verbe ne se déclare pas sans la fonction qui l'exécute. Les conditions et les mots-clefs de
//! déclencheur suivent la même forme.
//!
//! | Déclaré | Où |
//! |---|---|
//! | les verbes | [`zone_verbs`], [`verbs`], [`gigs`], [`choice_verbs`] — `HANDLERS` |
//! | une instruction que sa modalité confie à la restriction | [`choice_verbs::restriction_unread`] |
//! | les conditions | [`condition::HANDLERS`] |
//! | les mots-clefs de déclencheur, les moments et les événements | [`triggered::HANDLERS`], [`matching`], [`VERBS`] |
//! | un déclencheur créé | [`awaited::unread`], [`TIMINGS`] |
//! | les durées | [`lasting::ENDED`] |
//! | une ligne persistante | [`persistent::unread`], [`persistent::cost_unread`] |
//! | un remplacement | [`replacement::event_unread`] |
//! | le coût d'une activation | [`crate::turn::unread_cost_change`] |
//!
//! [`Handlers::unread`] répond d'une ligne entière : la première forme qu'aucun d'eux ne lit, dans les mots du PHP.

use std::collections::BTreeSet;

use crate::cards::ast::{
    Ability, BearerBy, Choice, Condition, ConditionNode, ConditionTest, Delayed, EventNode, Instruction, Keyword,
    Line, LineGenre, Link, Modality, Node, OnlyInstruction, OnlyText, Resolution, Timing, Trigger, Verb, While,
};
use crate::cards::keys::id;
use crate::referee::{NotPorted, Unserved};
use crate::state::GameState;

use super::condition::{Frame, Resolving};
use super::event::triggered::{self, TriggerHandler};
use super::event::{EventMatch, VERBS, awaited, hearing, matching};
use super::forms::Unread;
use super::verbs::Outcome;
use super::{
    asked, choice_verbs, condition, executor, gigs, lasting, paths, persistent, replacement, targets, verbs,
    zone_verbs,
};

/// `VerbHandler` : un verbe, ce que son gestionnaire ne lit pas d'une instruction, et ce qu'il en fait.
pub struct VerbHandler {
    pub verb: Verb,
    pub unread: fn(&Instruction) -> Unread,
    pub resolve: fn(GameState, &Frame, &Instruction, &Node, &str) -> Result<Outcome, Unserved>,
}

/// `ConditionHandler` : un test, ce que son gestionnaire ne lit pas d'une condition, et son verdict.
pub struct ConditionHandler {
    pub test: ConditionTest,
    pub unread: fn(&Condition) -> Unread,
    pub holds: fn(&Resolving, &Condition) -> Result<bool, NotPorted>,
}

/// `Handlers::KEYWORDS` : les mots-clefs d'effet que le moteur applique (E8/2.22).
pub const KEYWORDS: [Keyword; 4] = [Keyword::Adrenaline, Keyword::Blocker, Keyword::GoSolo, Keyword::Quick];

/// `Handlers::TIMINGS` : les moments d'un déclencheur créé qui n'attend aucun événement (E8/2.17).
pub const TIMINGS: [Timing; 2] = [Timing::EndOfThisTurn, Timing::EndOfYourTurn];

/// Les genres de ligne que le moteur exécute.
const GENRES: [LineGenre; 7] = [
    LineGenre::Triggered,
    LineGenre::ChoiceOptions,
    LineGenre::ProgramEffect,
    LineGenre::Activated,
    LineGenre::Persistent,
    LineGenre::Replacement,
    LineGenre::Keyword,
];

/// Les nœuds qui ne sont pas une instruction, résolus par l'[exécuteur](executor).
const NODES: [&str; 2] = ["choice", "delayed"];

/// Deux verbes sans gestionnaire : `attack` n'est qu'une restriction ou une ligne persistante, `cost` qu'un coût
/// d'activation changé.
const ELSEWHERE: [Verb; 2] = [Verb::Attack, Verb::Cost];

/// Les tables de verbes, dans l'ordre où l'exécuteur les parcourt.
const TABLES: [&[VerbHandler]; 4] = [
    zone_verbs::HANDLERS,
    verbs::HANDLERS,
    gigs::HANDLERS,
    choice_verbs::HANDLERS,
];

/// Le gestionnaire d'un verbe, `None` pour un verbe que rien n'exécute.
pub fn verb(verb: Verb) -> Option<&'static VerbHandler> {
    TABLES.iter().copied().flatten().find(|handler| handler.verb == verb)
}

/// L'assemblage : les gestionnaires tenus, et les réponses qu'ils donnent ensemble. [`Handlers::standard`] les tient
/// tous ; un test en retire un pour voir la ligne qui le lit cesser d'être exécutée.
pub struct Handlers {
    verbs: Vec<&'static VerbHandler>,
    conditions: Vec<&'static ConditionHandler>,
    triggers: Vec<&'static TriggerHandler>,
}

impl Handlers {
    pub fn standard() -> Handlers {
        Handlers {
            verbs: TABLES.iter().copied().flatten().collect(),
            conditions: condition::HANDLERS.iter().collect(),
            triggers: triggered::HANDLERS.iter().collect(),
        }
    }

    /// `Handlers::capabilities()` : chaque capacité exécutée, `dimension:valeur` — l'autre moitié de la question que
    /// [`crate::coverage`] pose à une ligne.
    pub fn capabilities(&self) -> BTreeSet<String> {
        fn named<T: serde::Serialize>(dimension: &str, values: impl IntoIterator<Item = T>) -> Vec<String> {
            let name = |value| format!("{dimension}:{}", id(&value));
            values.into_iter().map(name).collect()
        }

        [
            named("genre", GENRES),
            named("trigger", self.triggers.iter().map(|handler| handler.keyword)),
            named("trigger", matching::EVENTS.into_iter().chain(matching::MOMENTS)),
            named("event", VERBS.into_iter().chain(condition::DONE)),
            named("keyword", KEYWORDS),
            named("node", NODES),
            named("verb", self.verbs.iter().map(|handler| handler.verb).chain(ELSEWHERE)),
            named("condition", self.conditions.iter().map(|handler| handler.test)),
            named("duration", lasting::ENDED),
            named("duration", While::ALL),
        ]
        .into_iter()
        .flatten()
        .collect()
    }

    /// `Handlers::unread()` : la première forme de la ligne qu'aucun gestionnaire ne lit, `None` quand tout est lu.
    pub fn unread(&self, line: &Line) -> Unread {
        let Some(ability) = line.ability.as_ref() else {
            let keywords = line.keywords.as_deref().unwrap_or_default();
            let read = match line.genre {
                LineGenre::Keyword => keywords.iter().all(|keyword| KEYWORDS.contains(keyword)),
                LineGenre::ChoiceOptions => line.of_line.is_some(),
                _ => false,
            };
            return (!read).then(|| "no ability".to_owned());
        };
        if ability.quick && !matches!(line.genre, LineGenre::ProgramEffect | LineGenre::Activated) {
            return Some("{Quick}".to_owned());
        }
        match line.genre {
            LineGenre::Persistent => self.persistent_unread(ability),
            LineGenre::Replacement => self.replacement_unread(line, ability),
            _ => cost_unread(line, ability)
                .or_else(|| ability.triggers.iter().find_map(|trigger| self.trigger_unread(trigger)))
                .or_else(|| self.optional_condition_unread(ability.condition.as_ref()))
                .or_else(|| self.first_unread(&ability.effects)),
        }
    }

    /// `Handlers::persistentLine()` : une ligne persistante lue en entier. Elle se relit à chaque lecture de l'état :
    /// ses verbes et ses durées ne passent par aucun gestionnaire de verbe.
    pub fn persistent_line(&self, line: &Line) -> bool {
        let ability = line.ability.as_ref().filter(|_| line.genre == LineGenre::Persistent);

        ability.is_some_and(|ability| self.persistent_unread(ability).is_none())
    }

    fn trigger_unread(&self, trigger: &Trigger) -> Unread {
        if let Trigger::Keyword(printed) = trigger {
            let read = self.triggers.iter().any(|handler| handler.keyword == printed.keyword);
            return (!read).then(|| format!("the trigger « {} »", id(&printed.keyword)));
        }
        match hearing::worded_trigger(trigger) {
            Some(worded) => EventMatch::unread(&worded),
            None => Some("the moment «  »".to_owned()),
        }
    }

    /// `Handlers::persistentUnread()`.
    fn persistent_unread(&self, ability: &Ability) -> Unread {
        let changes = ability.cost_changes.as_deref().unwrap_or_default();
        let empty = ability.effects.is_empty() && changes.is_empty();
        if !ability.triggers.is_empty() || ability.cost.is_some() || empty {
            return Some("a persistent line of another form".to_owned());
        }

        self.optional_condition_unread(ability.condition.as_ref())
            .or_else(|| {
                changes.iter().find_map(|OnlyInstruction::Instruction(change)| {
                    persistent::cost_unread(change)
                        .or_else(|| self.optional_condition_unread(change.condition.as_ref()))
                })
            })
            .or_else(|| {
                ability.effects.iter().find_map(|effect| {
                    persistent::unread(effect)
                        .or_else(|| self.optional_condition_unread(asked::node_condition(effect)))
                })
            })
    }

    /// `Handlers::replacementUnread()` : l'événement remplacé, puis ce qui est fait à sa place.
    fn replacement_unread(&self, line: &Line, ability: &Ability) -> Unread {
        let changes = ability.cost_changes.as_deref().unwrap_or_default();
        let headed = ability.cost.is_some() || !changes.is_empty() || ability.condition.is_some();
        let Some((_, event)) = replacement::event(line).filter(|_| !headed) else {
            return Some("a replacement of another form".to_owned());
        };

        replacement::event_unread(event).or_else(|| {
            ability.effects.iter().find_map(|effect| {
                if replacement::prevents(effect, line) {
                    let link = asked::node_link(effect);
                    return (!linked(link)).then(|| format!("« {} »: its link", asked::node_text(effect)));
                }
                self.effect_unread(&replacement::done_instead(effect))
            })
        })
    }

    fn first_unread(&self, effects: &[Node]) -> Unread {
        effects.iter().find_map(|effect| self.effect_unread(effect))
    }

    fn optional_condition_unread(&self, condition: Option<&ConditionNode>) -> Unread {
        condition.and_then(|condition| self.condition_unread(condition))
    }

    /// `Handlers::conditionUnread()`.
    fn condition_unread(&self, node: &ConditionNode) -> Unread {
        let ConditionNode::Condition(condition) = node else {
            return Some("the condition « ? »".to_owned());
        };
        match self.conditions.iter().find(|handler| handler.test == condition.test) {
            Some(handler) => (handler.unread)(condition),
            None => Some(format!("the condition « {} »", id(&condition.test))),
        }
    }

    /// `Handlers::instructionUnread()` : un nœud des effets, son lien et sa modalité d'abord.
    fn effect_unread(&self, node: &Node) -> Unread {
        let text = asked::node_text(node);
        let link = linked(asked::node_link(node));
        if let Node::Instruction(instruction) = node
            && executor::restriction_applies(node)
        {
            return (!link)
                .then(|| format!("« {text} »: its link"))
                .or_else(|| self.optional_condition_unread(instruction.condition.as_ref()))
                .or_else(|| choice_verbs::restriction_unread(instruction));
        }
        let (after, narrows) = match node {
            Node::Instruction(instruction) => {
                (zone_verbs::after_play(instruction), targets::equip_narrows(instruction))
            }
            _ => (false, false),
        };
        let modal = matches!(asked::node_modality(node), None | Some(Modality::May | Modality::Must));
        if !(link || after) || !(modal || narrows) {
            return Some(format!("« {text} »: its link or its modality"));
        }
        match node {
            Node::Choice(choice) => self.choice_unread(choice),
            Node::Delayed(delayed) => self.delayed_unread(delayed),
            Node::Unparsed(_) => Some("the node « unparsed »".to_owned()),
            Node::Instruction(instruction) => self.instruction_unread(node, instruction),
        }
    }

    fn instruction_unread(&self, node: &Node, instruction: &Instruction) -> Unread {
        let Some(handler) = self.verbs.iter().find(|handler| handler.verb == instruction.verb) else {
            return Some(format!("the verb « {} »", id(&instruction.verb)));
        };
        let given = if paths::given_effects(node) {
            paths::node_options(node)
        } else {
            &[]
        };

        self.optional_condition_unread(instruction.condition.as_ref())
            .or_else(|| (handler.unread)(instruction))
            .or_else(|| given.iter().find_map(|option| self.first_unread(&option.effects)))
    }

    /// `Handlers::choiceUnread()` : ses trois modes sont lus — l'`enum` fermée du CardAst n'en a pas d'autre.
    fn choice_unread(&self, choice: &Choice) -> Unread {
        self.optional_condition_unread(choice.condition.as_ref()).or_else(|| {
            choice
                .options
                .iter()
                .find_map(|option| self.first_unread(&option.effects))
        })
    }

    /// `Handlers::delayedUnread()` : son moment, puis quand sa condition se vérifie, puis ses effets.
    fn delayed_unread(&self, delayed: &Delayed) -> Unread {
        let OnlyText::Text(trigger) = &delayed.trigger;
        let timed = TIMINGS.contains(&trigger.timing) && trigger.event.is_none();
        let awaited = || match trigger.event.as_ref() {
            Some(EventNode::Event(event)) => awaited::unread(trigger.timing, event).is_none(),
            _ => false,
        };
        if !timed && !awaited() {
            return Some(format!("« {} »: its moment", delayed.text));
        }
        let checked = match delayed.condition.as_ref() {
            None => true,
            Some(ConditionNode::Unparsed(_)) => false,
            Some(ConditionNode::Condition(one)) => {
                one.checked_at == Some(Resolution::Resolution) || condition::since(one).is_some()
            }
        };
        if !checked {
            return Some(format!("« {} »: a condition checked when it fires", delayed.text));
        }

        self.optional_condition_unread(delayed.condition.as_ref())
            .or_else(|| self.first_unread(&delayed.effects))
    }
}

/// `Handlers::LINKS` : les liens que l'exécuteur suit d'une instruction à la suivante.
fn linked(link: Option<Link>) -> bool {
    match link {
        None | Some(Link::Then | Link::Also | Link::IfYouDo | Link::Otherwise | Link::Instead) => true,
        Some(Link::After) => false,
    }
}

/// `Handlers::cost()` : une ligne activée paie en se dépensant ; aucune autre n'a de coût.
fn cost_unread(line: &Line, ability: &Ability) -> Unread {
    let activated = line.genre == LineGenre::Activated;
    if ability.cost.is_none() && !activated {
        return None;
    }
    let changes = ability.cost_changes.as_deref().unwrap_or_default();
    let by_equipped = line
        .bearer
        .as_ref()
        .is_some_and(|bearer| bearer.by == BearerBy::EquippedCard);
    let read = activated
        && ability.cost.as_ref().is_some_and(|cost| {
            cost.spend && cost.eddies.is_none_or(|eddies| eddies >= 0) && (cost.spends.is_none() || by_equipped)
        })
        && changes
            .iter()
            .all(|OnlyInstruction::Instruction(change)| crate::turn::unread_cost_change(change).is_none());
    let text = ability.cost.as_ref().map_or("?", |cost| cost.text.as_str());

    (!read).then(|| format!("the activation cost « {text} »"))
}

#[cfg(test)]
impl Handlers {
    /// L'assemblage sans le gestionnaire de ce verbe.
    pub fn without_verb(mut self, verb: Verb) -> Handlers {
        self.verbs.retain(|handler| handler.verb != verb);
        self
    }

    /// L'assemblage sans le gestionnaire de ce test.
    pub fn without_condition(mut self, test: ConditionTest) -> Handlers {
        self.conditions.retain(|handler| handler.test != test);
        self
    }

    /// L'assemblage où ce gestionnaire remplace celui du même verbe.
    pub fn with_verb(mut self, handler: &'static VerbHandler) -> Handlers {
        self = self.without_verb(handler.verb);
        self.verbs.push(handler);
        self
    }
}
