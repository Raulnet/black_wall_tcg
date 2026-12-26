//! Le bonus de Power que le {Attack} d'une Unit lui donne, lu sous sa condition DU MOMENT (cyberpunk E16/2.4, ADR 0910,
//! points 19 et 20) : « {Attack} If all friendly Legends are face-up, this Unit has +5 power this turn ». Seul le relevé des
//! values le demande ([`crate::count`]) ; aucun coup, aucune offre, aucun pas n'en dépend.
//!
//! **Aucune règle n'est rejugée ici** : la ligne est mise en attente, ouverte et résolue par le code d'une vraie attaque
//! ([`Triggered::pend`], [`queue::open`] qui lit la condition de tête, [`executor::next`]), sur une copie de l'état que
//! l'appelant interroge puis jette.
//!
//! <a id="le-bonus-recu"></a>
//! **Un bonus déjà reçu est retiré de la copie avant l'essai** : il ne compte ni deux fois, ni quand sa condition est
//! tombée. Rien n'est à deviner pour le reconnaître : un effet à durée porte la carte qui l'a donné et l'index de sa ligne
//! (`LastingEffect::source`, `line`), et une ligne de [cette forme](self#la-forme) n'a que {Attack} pour déclencheur.
//!
//! <a id="la-forme"></a>
//! **Une seule forme est essayée** ([`given_to_itself`]) : une instruction unique, qui donne de la Power à « this Unit »,
//! pour ce tour, d'un montant imprimé, multiplié ou non par ce que l'état compte. Rien n'y est choisi, visé, payé, tiré
//! ni révélé : l'essai ne peut donc ni poser une question, ni montrer une carte. Les autres lignes {Attack} qui changent
//! la Power de l'attaquant sont nommées par le test de ce module : elles comptent une fois l'effet reçu, comme tout bonus.

use super::event::triggered::Triggered;
use super::persistent::Question;
use super::{ability, executor, queue};
use crate::cards::ast::{Duration, Line, Node, Ref, Trigger, TriggerKeyword, Verb};
use crate::cards::keys::Keyed;
use crate::referee::{Guard, Unserved};
use crate::state::GameState;

/// L'état où cette Unit a les bonus {Attack} que leur condition lui donne maintenant, et eux seuls ; `None` quand sa
/// carte n'en porte pas, sans rien copier.
pub(crate) fn now(question: &Question, id: &str) -> Result<Option<GameState>, Guard> {
    let (state, book) = (question.state(), question.book());
    let unit = state
        .seats
        .iter()
        .flat_map(|seat| &seat.zones.field)
        .find(|card| card.id == id);
    let Some(unit) = unit else {
        return Ok(None);
    };
    let lines = ability::lines(book, &unit.card)?;
    let own = |index: i64| lines.iter().any(|line| line.index == index && given_to_itself(line));
    if !lines.iter().any(given_to_itself) {
        return Ok(None);
    }
    let mut tried = state.clone();
    // Ce que la vraie partie est en train de résoudre ou de demander n'appartient pas à l'essai.
    tried.request = None;
    tried.effects.resolving = None;
    tried.effects.pending.clear();
    tried
        .effects
        .lasting
        .retain(|given| given.source.id != id || !own(given.line));
    let mut tried = Triggered::new(book)
        .pend(tried, TriggerKeyword::Attack, id, None, None, None)?
        .state;
    for effect in std::mem::take(&mut tried.effects.pending) {
        if !own(effect.line) {
            continue;
        }
        let (opened, _) = queue::open(tried, &effect, book, None)?;
        // La forme n'a qu'une instruction : un pas la résout, ou finit l'effet dont la condition ne tient pas.
        tried = match executor::next(opened, book, None) {
            Ok(step) => step.state,
            Err(Unserved::Guard(guard)) => return Err(guard),
            Err(Unserved::Chance(error)) => return Err(Guard::invalid("drawn_attack_bonus", error.to_string())),
        };
    }

    Ok(Some(tried))
}

/// [La forme](self#la-forme) : `have` (« this Unit has +5 power ») ou `give` (« Give this Unit +2 power »), et aucune clef
/// de plus que celles lues. Un `while` en est exclu : « while fighting » tient à l'Unit combattue (ADR 0910, point 18).
fn given_to_itself(line: &Line) -> bool {
    let Some(ability) = line.ability.as_ref().filter(|ability| ability.cost.is_none()) else {
        return false;
    };
    let attack = |trigger: &Trigger| matches!(trigger, Trigger::Keyword(one) if one.keyword == TriggerKeyword::Attack);
    let [Node::Instruction(given)] = ability.effects.as_slice() else {
        return false;
    };
    let piece = match given.verb {
        Verb::Have if given.target.is_none() => given.actor.as_ref(),
        Verb::Give if given.actor.is_none() => given.target.as_ref(),
        _ => None,
    };

    ability.triggers.iter().all(attack)
        && !ability.triggers.is_empty()
        && piece.is_some_and(|piece| piece.reference == Some(Ref::This))
        && given.only(&["actor", "target", "power", "duration", "forEach", "countedAt"])
        && given.duration == Some(Duration::ThisTurn)
        && given
            .power
            .as_ref()
            .is_some_and(|power| power.value.is_some() && power.only(&["value"]))
}

#[cfg(test)]
mod tests {
    use super::*;
    use crate::cards::CardBook;

    /// L'un de ces nœuds change-t-il une Power, ceux d'un choix et d'un déclencheur créé compris ?
    fn power(nodes: &[Node]) -> bool {
        nodes.iter().any(|node| match node {
            Node::Instruction(one) => {
                one.power.is_some()
                    || matches!(one.verb, Verb::GainPower | Verb::LosePower)
                    || one.options.iter().flatten().any(|option| power(&option.effects))
            }
            Node::Choice(choice) => choice.options.iter().any(|option| power(&option.effects)),
            Node::Delayed(delayed) => power(&delayed.effects),
            Node::Unparsed(_) => true,
        })
    }

    /// Le recensement de la fiche : chaque carte dont une ligne {Attack} change une Power, et celles que l'essai lit. Une
    /// carte ajoutée au corpus fait rougir ce test ; une forme nouvelle se décide, elle ne se devine pas.
    #[test]
    fn les_lignes_attack_qui_changent_la_power_sont_recensees() {
        let book = CardBook::shared().unwrap();
        let attack = |line: &&Line| {
            line.ability.as_ref().is_some_and(|ability| {
                ability
                    .triggers
                    .iter()
                    .any(|one| matches!(one, Trigger::Keyword(one) if one.keyword == TriggerKeyword::Attack))
            })
        };
        let powers = |line: &Line| line.ability.as_ref().is_some_and(|ability| power(&ability.effects));
        let mut read = Vec::new();
        let mut left = Vec::new();
        for card in book.cards() {
            for line in card.ast.lines.iter().filter(attack).filter(|line| powers(line)) {
                let slug = card.ast.card.slug.as_str();
                if given_to_itself(line) { &mut read } else { &mut left }.push(slug);
            }
        }
        assert_eq!(
            read,
            ["goro-takemura-losing-his-way", "jackie-welles-ride-or-die-choom"]
        );
        // Un « may » et un coût, avec un Gig choisi ; une carte révélée du deck. Laissées à Raulnet (E16/2.4).
        assert_eq!(
            left,
            ["el-sombrero-n-la-venganza-lenta", "sasha-yakovleva-won-t-let-you-down"]
        );
    }
}
