//! `Request\Effect\Asked`, `Chooser` et `TargetSpan` — l'instruction qu'une demande d'effet demande (cyberpunk
//! E8/1.8) : l'effet qui se résout, la ligne de son CardAst, le nœud à son `next`, ce que l'effet a déjà lié, et de
//! quel siège on lit les « their ». Lus de l'état et du CardAst, jamais stockés à côté de la demande.
//!
//! Ne sont portés ici que ce que le socle des effets lit : la place d'une réponse (`placeOf`, avec le `.by.{seat}`
//! d'un « each player »), les sièges qui choisissent (`Chooser::seats`), le nombre de pièces qu'un rôle demande
//! (`TargetSpan::of`) — de quoi décider si une instruction « may » PEUT avoir lieu (`EffectOffer::possible()`). La
//! lecture des candidats eux-mêmes est la fiche 3.20 ([`super::targets`]).

use crate::cards::CardBook;
use crate::cards::ast::{Ability, Line, Link, Modality, Node, Player, Quantifier, Target};
use crate::referee::NotPorted;
use crate::state::{Binding, EffectInstance, GameState};

use super::{ability, paths};

/// `Asked` — l'instruction demandée, lue une fois par offre.
pub struct Asked<'a> {
    pub effect: &'a EffectInstance,
    pub line: &'a Line,
    pub ability: &'a Ability,
    pub next: &'a str,
    pub node: &'a Node,
    pub done: &'a [Binding],
    /// Ce que l'événement de l'effet a lié (`EffectInstance::$bound`) — lu après `done`, comme le
    /// `[...$resolution->done, ...$effect->bound]` de `Designated::asked()` ; `Asked::of()` ne le remplit pas,
    /// comme le PHP.
    pub received: &'a [Binding],
    /// Le siège dont on lit la question (`forSeat()`), `None` pour la lecture générale.
    pub seat: Option<i64>,
}

impl<'a> Asked<'a> {
    /// `Asked::of()` : l'effet qui se résout, sa ligne et le nœud à `next`. Le PHP lève quand aucun effet ne se
    /// résout ou que la place ne nomme pas de nœud ; ici, un « non porté » défensif.
    pub fn of(state: &'a GameState, book: &'a CardBook) -> Result<Asked<'a>, NotPorted> {
        let Some(resolution) = &state.effects.resolving else {
            return Err(NotPorted::new(
                "An effect request is asked while an effect resolves (10.31): no effect resolves.".to_owned(),
            ));
        };
        let effect = &resolution.effect;
        let line = ability::line(book, &effect.source.card, effect.line, effect.id)?;
        let ability = line.ability.as_ref().ok_or_else(|| {
            NotPorted::new(format!(
                "The card {} has no ability at line {}: effect {} cannot resolve it.",
                effect.source.card, effect.line, effect.id
            ))
        })?;
        let node = paths::at(ability, &resolution.next).ok_or_else(|| {
            NotPorted::raised(
                "LogicException",
                format!("The place \"{}\" names no node of the ability.", resolution.next),
            )
        })?;
        Ok(Asked {
            effect,
            line,
            ability,
            next: &resolution.next,
            node,
            done: &resolution.done,
            received: &[],
            seat: None,
        })
    }

    /// `Designated::asked()` (fiche 3.20) : l'`Asked` d'une instruction lue À SA RÉSOLUTION — sa place `at` pour
    /// `next`, le nœud sous les yeux, et ce que l'effet a fait PUIS ce que son événement a lié.
    pub fn at_resolution(
        effect: &'a EffectInstance,
        line: &'a Line,
        ability: &'a Ability,
        next: &'a str,
        node: &'a Node,
        done: &'a [Binding],
    ) -> Asked<'a> {
        Asked {
            effect,
            line,
            ability,
            next,
            node,
            done,
            received: &effect.bound,
            seat: None,
        }
    }

    /// `Asked::forSeat()` : la question d'un siège — dont les « their » il lit, et où sa réponse se lie.
    pub fn for_seat(mut self, seat: i64) -> Asked<'a> {
        self.seat = Some(seat);
        self
    }

    /// `Asked::bound()` : la liaison écrite à cette place, `None` quand aucune ne l'est — dans ce que l'effet a
    /// fait, puis dans ce que son événement a lié (`Resolving::bound()` du PHP).
    pub fn bound(&self, at: &str) -> Option<&'a Binding> {
        self.done
            .iter()
            .chain(self.received.iter())
            .find(|binding| binding.at == at)
    }

    /// `Asked::place()` : la place de la réponse d'un rôle — `effects.0.target`, ou `effects.0.target.by.1` pour le
    /// siège demandé quand chaque joueur agit.
    pub fn place(&self, role: &str) -> String {
        place_of(self.next, role, self.node, self.seat)
    }

    /// `Asked::role()` : le nœud d'un rôle (`actor`, `target`, `object`) — les rôles implicites (`holder`,
    /// `measured`, `trigger.event.actor`) sont la fiche 3.20.
    pub fn role(&self, role: &str) -> Option<&'a Target> {
        let Node::Instruction(instruction) = self.node else {
            return None;
        };
        match role {
            "actor" => instruction.actor.as_ref(),
            "target" => instruction.target.as_ref(),
            "object" => instruction.object.as_ref(),
            _ => None,
        }
    }

    /// `Asked::ask()` : ce que la demande demande — l'effet, sa source, la place, le texte imprimé, la règle de CE
    /// choix, et combien de pièces ou quels nombres la réponse peut nommer.
    pub fn ask(
        &self,
        at: String,
        rule: &'static str,
        min: Option<i64>,
        max: Option<i64>,
    ) -> crate::request::EffectAsk {
        crate::request::EffectAsk {
            effect: self.effect.id,
            source: self.effect.source.id.clone(),
            card: self.effect.source.card.clone(),
            line: self.effect.line,
            at,
            text: node_text(self.node).to_owned(),
            rule: rule.to_owned(),
            min,
            max,
        }
    }
}

/// `Asked::placeOf()` : la place d'un rôle, avec le `.by.{seat}` d'un « each player » pour le siège demandé.
pub fn place_of(next: &str, role: &str, node: &Node, seat: Option<i64>) -> String {
    let place = format!("{next}.{role}");
    match seat {
        Some(seat) if each_acts(node) => format!("{place}.by.{seat}"),
        _ => place,
    }
}

/// `Asked::eachActs()` : « Each player … » — un acteur `players: [player]` avec `quantifier: each` (E8/2.23.1,
/// 10.2.2, 10.33).
pub fn each_acts(node: &Node) -> bool {
    let Node::Instruction(instruction) = node else {
        return false;
    };
    matches!(
        &instruction.actor,
        Some(actor)
            if actor.players.as_deref() == Some([Player::Player].as_slice())
                && actor.quantifier == Some(Quantifier::Each)
    )
}

/// `Chooser::seats()` : qui est demandé — le contrôleur, le rival acteur, ou les deux joueurs dans l'ordre où ils
/// agissent (10.1.6, 10.2.2, 10.33).
pub fn chooser_seats(actor: Option<&Target>, controller: i64, turn_player: i64) -> Vec<i64> {
    let players: Vec<Player> = match actor {
        Some(actor) => match &actor.players {
            Some(players) => players.clone(),
            None => actor
                .antecedent
                .as_ref()
                .and_then(|antecedent| antecedent.players.clone())
                .unwrap_or_default(),
        },
        None => Vec::new(),
    };
    let each = actor.is_some_and(|actor| actor.quantifier == Some(Quantifier::Each));
    if players.contains(&Player::Player) && each {
        return vec![turn_player, 1 - turn_player];
    }
    if players.contains(&Player::Rival) {
        return vec![1 - controller];
    }
    vec![controller]
}

/// `Designated::actors()` / `EffectOffer::actors()` : qui agit dans l'instruction, et donc choisit pour elle.
pub fn actors(state: &GameState, effect: &EffectInstance, node: &Node) -> Vec<i64> {
    let actor = match node {
        Node::Instruction(instruction) => instruction.actor.as_ref(),
        _ => None,
    };
    let turn_player = state.active_seat.unwrap_or(effect.controller);
    chooser_seats(actor, effect.controller, turn_player)
}

/// Le `link` d'un nœud (`Effect::$link` du PHP, typé sur les instructions, choix et déclencheurs créés).
pub fn node_link(node: &Node) -> Option<Link> {
    match node {
        Node::Instruction(instruction) => instruction.link,
        Node::Choice(choice) => choice.link,
        Node::Delayed(delayed) => delayed.link,
        Node::Unparsed(_) => None,
    }
}

/// La `modality` d'un nœud — portée par les seules instructions.
pub fn node_modality(node: &Node) -> Option<Modality> {
    match node {
        Node::Instruction(instruction) => instruction.modality,
        _ => None,
    }
}

/// La condition d'un nœud (`fields['condition']` du PHP), typée par le schéma.
pub fn node_condition(node: &Node) -> Option<&crate::cards::ast::ConditionNode> {
    match node {
        Node::Instruction(instruction) => instruction.condition.as_ref(),
        Node::Choice(choice) => choice.condition.as_ref(),
        Node::Delayed(delayed) => delayed.condition.as_ref(),
        Node::Unparsed(_) => None,
    }
}

/// Le texte imprimé d'un nœud (`Effect::$text`).
pub fn node_text(node: &Node) -> &str {
    match node {
        Node::Instruction(instruction) => &instruction.text,
        Node::Choice(choice) => &choice.text,
        Node::Delayed(delayed) => &delayed.text,
        Node::Unparsed(unparsed) => &unparsed.text,
    }
}

/// Le verbe d'un nœud — porté par les seules instructions.
pub fn node_verb(node: &Node) -> Option<crate::cards::ast::Verb> {
    match node {
        Node::Instruction(instruction) => Some(instruction.verb),
        _ => None,
    }
}
