//! `Card\CurrentPower::of()` (3.17.2, fiche 3.14) : la power COURANTE d'une pièce, relue de l'état à chaque lecture,
//! jamais stockée — la power imprimée (3.17.4), plus celle de chaque Gear équipé dans la même zone (3.17.3.1,
//! 3.17.3.2), plus chaque modificateur qui la nomme et s'applique maintenant, le total planché à zéro (2.10.1 :
//! la somme d'abord, le plancher ensuite).
//!
//! **Ce que ce port lit** : les modificateurs des effets à durée (`effects.lasting`) — un montant figé qui nomme la
//! carte, comptant tant que son `while` tient (10.23 : `while_attacking`, la carte est l'attaquant ; `while_fighting`,
//! le pas `fight` et la carte parmi les deux combattants — [`Attack::fought`](crate::state), l'attaque en cours ou,
//! un perdant en attente, le combat retenu sur la marque de sa défaite, ADR 0880) — et, depuis la fiche 3.25, les
//! modificateurs des effets PERSISTANTS ([`crate::effect::persistent::modifiers`], `PersistentPower::modifiers()` :
//! « This Unit has +2 power while fighting a Legend », « Friendly ARASAKA Units have +1 power while attacking »,
//! « During your turn… », « Other friendly Units… »), lus dans le CardAst des cartes en jeu, conditions comprises
//! (`Persistents::active()`, `Standing::holds()`).
//!
//! **Ce que ce port ne lit pas** : rien ne reste « non porté » ici — le combat gagné par un effet
//! (`Gestures::winsFight()`), qui ne change pas la power mais le perdant, est lu par [`super::fight`] depuis la
//! fiche 3.25 ; le combat retenu sur la marque d'une défaite est lu depuis la fiche 3.26
//! ([`crate::state::Attack::fought`]), modificateurs persistants compris.

use crate::cards::ast::CardType;
use crate::effect::persistent::Question;
use crate::referee::NotPorted;
use crate::state::{EffectWhile, GameState, LastingEffect};

use super::play_rules::characteristics;

/// `CurrentPower::of($state, $cardId)` sur le chemin servi : la pièce trouvée dans une zone d'un siège ou de
/// l'autre (le PHP la cherche partout et lève si nulle part), jamais un Program (une power n'en a pas, 3.17.2).
///
/// Les lecteurs PERSISTANTS que le PHP lirait aussi y sont lus depuis la fiche 3.25
/// ([`crate::effect::persistent::modifiers`]) ; le combat retenu sur une marque y est lu depuis la fiche 3.26
/// (via [`applies`], qui appelle [`crate::state::Attack::fought`]).
pub(crate) fn of(state: &GameState, id: &str) -> Result<i64, NotPorted> {
    asked(&Question::of(state, super::play_rules::book()?), id)
}

/// La même, les effets persistants lus par la question de l'appelant : qui lit plusieurs powers du même état n'en fait
/// qu'une lecture (le plateau d'une vue, cyberpunk E12/2.5).
pub(crate) fn asked(question: &Question, id: &str) -> Result<i64, NotPorted> {
    let state = question.state();
    for seat in &state.seats {
        for area in [
            &seat.zones.hand,
            &seat.zones.deck,
            &seat.zones.field,
            &seat.zones.legends,
            &seat.zones.eddies,
            &seat.zones.trash,
            &seat.zones.removed,
        ] {
            let Some(card) = area.iter().find(|card| card.id == id) else {
                continue;
            };
            let read = characteristics(&card.card)?;
            if read.card_type == CardType::Program {
                return Err(NotPorted::new(format!(
                    "la power de `{id}`, un Program : une power n'en a pas (3.17.2, le PHP lève)"
                )));
            }
            let mut total = read.power.unwrap_or(0);
            if read.card_type != CardType::Gear {
                // 3.17.3.1 : la power imprimée de chaque Gear équipé à la pièce, dans la même zone (11.9.1.3).
                for gear in area.iter().filter(|gear| gear.equipped_to.as_deref() == Some(id)) {
                    total += characteristics(&gear.card)?.power.unwrap_or(0);
                }
            }
            // Les modificateurs des effets à durée qui nomment la carte et s'appliquent maintenant (10.23).
            for lasting in &state.effects.lasting {
                total += given(state, lasting, id).unwrap_or(0);
            }
            // Les modificateurs des effets PERSISTANTS qui s'appliquent maintenant (fiche 3.25, 10.22) —
            // `CurrentPower::modifiers()` les lit après ceux des effets à durée, la somme ne dépend pas de l'ordre.
            for modifier in crate::effect::persistent::modifiers(question, id)? {
                total += modifier.amount;
            }

            return Ok(total.max(0));
        }
    }

    Err(NotPorted::new(format!(
        "la power de `{id}`, dans aucune zone des deux sièges (le PHP lève)"
    )))
}

/// Le montant qu'un effet à durée donne à la carte maintenant, `None` quand il ne lui en donne pas : un effet sans
/// montant, un montant qui ne nomme aucune carte (celui d'un siège, E8/2.23.4), une autre carte, ou son moment passé.
pub(crate) fn given(state: &GameState, lasting: &LastingEffect, id: &str) -> Option<i64> {
    let named = lasting.amount.filter(|_| lasting.cards.iter().any(|card| card == id));

    named.filter(|_| applies(state, lasting.while_, id))
}

/// `CurrentPower::applies()` (10.23) sur le chemin servi : le moment dans la durée où l'effet s'applique — toujours,
/// tant que la carte attaque, tant qu'elle combat. L'attaque lue est [`Attack::fought`](crate::state::Attack::fought)
/// : l'attaque en cours, ou — l'attaque finie pendant qu'un perdant attend son remplacement — le combat retenu sur
/// la marque de sa défaite (1.15, ADR 0880, fiche 3.26).
fn applies(state: &GameState, while_: Option<EffectWhile>, id: &str) -> bool {
    let attack = crate::state::Attack::fought(state, id);
    match while_ {
        None => true,
        Some(EffectWhile::WhileAttacking) => attack.as_ref().is_some_and(|attack| attack.attacker == id),
        Some(EffectWhile::WhileFighting) => attack.as_ref().is_some_and(|attack| {
            attack.step == crate::state::AttackStep::Fight
                && (attack.attacker == id || attack.target.as_deref() == Some(id))
        }),
    }
}
