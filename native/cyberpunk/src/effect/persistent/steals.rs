//! `Effect\Persistent\StealsFewer` — « A rival Unit steals 1 fewer Gig this turn » (cyberpunk E8/2.23.1, Take
//! Control) : un effet à durée (`effects.lasting`, 10.23) qui nomme l'Unit choisie, son nœud l'instruction
//! `steal` avec `amount.fewer` (lue là, jamais copiée, `amount` nul : il ne donne pas de power). L'Unit vole
//! autant de Gigs de moins quelle que soit sa façon de voler — par son attaque (9.20.1,
//! `Turn\AttackReading::toSteal()`) ou par un effet dont elle est l'acteur (FAQ A254, `StealHandler`) —, jamais
//! moins de 0 ; voler 0, elle n'a pas volé (FAQ A255).
//!
//! Le cas « un jeu sans le CardAst » (le palier B) rend 0 au PHP : le moteur Rust lit toujours l'export suivi,
//! il n'a pas de palier B.

use crate::cards::CardBook;
use crate::cards::ast::Node;
use crate::effect::{ability, paths};
use crate::referee::NotPorted;
use crate::state::GameState;

/// `StealsFewer::of()` : combien de Gigs la carte vole en moins maintenant.
pub fn of(state: &GameState, book: &CardBook, card_id: &str) -> Result<i64, NotPorted> {
    let mut fewer = 0;
    for lasting in &state.effects.lasting {
        if lasting.amount.is_some() || !lasting.cards.iter().any(|card| card == card_id) {
            continue;
        }
        for line in ability::lines(book, &lasting.source.card)? {
            if line.index != lasting.line || lasting.at.starts_with("keywords.") {
                continue;
            }
            let Some(ability) = line.ability.as_ref() else {
                continue;
            };
            // `Paths::node()` du PHP : une place mal formée lève (le message de la `LogicException`, mot
            // pour mot), une place après la dernière instruction de sa liste ne nomme rien — `$node?->verb`
            // nul, le PHP ne compte rien.
            let node = paths::node_or_raise(ability, &lasting.at)?;
            let Some(node) = node else {
                continue;
            };
            let Node::Instruction(instruction) = node else {
                continue;
            };
            if instruction.verb == crate::cards::ast::Verb::Steal
                && instruction
                    .amount
                    .as_ref()
                    .is_some_and(|amount| amount.fewer == Some(true))
            {
                fewer += instruction.amount.as_ref().and_then(|amount| amount.value).unwrap_or(0);
            }
        }
    }

    Ok(fewer)
}
