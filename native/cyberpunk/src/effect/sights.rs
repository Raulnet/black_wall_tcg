//! `Effect\Sights` — les cartes qu'un effet EN COURS montre à un siège au-delà de leur zone et de leur face (cyberpunk
//! E8/2.14, porté par E12/2.4) : une carte regardée ou cherchée est vue du contrôleur de l'effet (11.17.1, 5.3.2.1), une
//! carte révélée des deux sièges (11.18.1, 11.18.3), jusqu'à ce qu'une instruction suivante du même effet la nomme
//! (11.18.4) ou que l'effet finisse (5.7.4.3).
//!
//! **Dérivé, jamais stocké** : les liaisons de `effects.resolving.done` et le verbe que le CardAst imprime à leur place.
//! La dernière instruction qui nomme une carte dit qui la voit.

use std::collections::HashMap;

use super::{ability, paths};
use crate::cards::CardBook;
use crate::cards::ast::{Node, Verb};
use crate::referee::NotPorted;
use crate::state::{Binding, GameState};

/// Qui voit une carte montrée.
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
pub enum Watcher {
    /// `search`, `look_at` : le contrôleur de l'effet.
    Seat(i64),
    /// `reveal` : les deux sièges.
    Both,
}

impl Watcher {
    pub fn is(self, seat: i64) -> bool {
        self == Watcher::Both || self == Watcher::Seat(seat)
    }
}

/// `Sights::of()` : par identité de carte, qui la voit. La table se consulte ; elle ne se parcourt pas pour écrire.
pub fn of<'a>(state: &'a GameState, book: &CardBook) -> Result<HashMap<&'a str, Watcher>, NotPorted> {
    let mut seen = HashMap::new();
    let Some(resolution) = &state.effects.resolving else {
        return Ok(seen);
    };
    let effect = &resolution.effect;
    // Le PHP garde la DERNIÈRE ligne de cet index, et ne montre rien si elle ne porte pas de capacité.
    let lines = ability::lines(book, &effect.source.card)?;
    let line = lines.iter().rfind(|line| line.index == effect.line);
    let Some(ability) = line.and_then(|line| line.ability.as_ref()) else {
        return Ok(seen);
    };
    for binding in resolution.done.iter().filter(|binding| of_instruction(binding)) {
        let watcher = match paths::node_or_raise(ability, &binding.at)? {
            Some(Node::Instruction(instruction)) => match instruction.verb {
                Verb::Search | Verb::LookAt => Some(Watcher::Seat(effect.controller)),
                Verb::Reveal => Some(Watcher::Both),
                _ => None,
            },
            _ => None,
        };
        for card in &binding.cards {
            match watcher {
                Some(watcher) => seen.insert(card.as_str(), watcher),
                None => seen.remove(card.as_str()),
            };
        }
    }

    Ok(seen)
}

/// `/effects\.\d+$/` : la liaison d'une instruction — ni un choix, ni une modalité, ni un montant.
fn of_instruction(binding: &Binding) -> bool {
    binding.at.rsplit_once('.').is_some_and(|(list, index)| {
        list.ends_with("effects") && !index.is_empty() && index.bytes().all(|byte| byte.is_ascii_digit())
    })
}
