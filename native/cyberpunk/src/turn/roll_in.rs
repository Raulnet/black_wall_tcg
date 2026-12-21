//! `Turn\RollIn` : la conséquence de `roll_gig` — 8.6.5 (fiche 3.4). Le Gig que le joueur du tour a choisi (8.6.5.1)
//! est roulé, sa valeur tirée du hasard de la partie (8.6.5.2, ADR 0688 : `between(1, faces)`, UN tirage), puis posé
//! dans son Gig area à cette valeur (8.6.5.3, 6.2.6), dernier de la liste. Personne n'est demandé ensuite : le pas
//! imposé suivant, `open_main_phase` (fiche 3.3), ouvre la Main Phase.
//!
//! **D'où vient la valeur** ([`Chance::roll_in`]) : une partie à graine la tire au rang `randomDraws` de l'état
//! (`sha256("{graine}:{rang}")`, fiche 1.3), comme `SeededChance::between` ; une partie déclarée la lit dans les `gigs`
//! de sa déclaration, au siège actif et au nombre de Gigs qu'il a déjà roulés (`DeclaredGigRolls`), jamais au rang.
//! Dans les deux cas, `randomDraws` compte un tirage de plus (`Drawn::at`), et le jet n'est pas montré à part : la
//! valeur est celle du dé posé dans l'état.
//!
//! **Le jet est entendu** (fiche 3.29, E8/2.23.3) : `roll_in` (« When you roll in a Gig from your fixer area ») puis
//! `roll` (« When you roll a min or max value on a Gig »), le Gig posé, sa valeur celle du jet — chaque ligne
//! rencontrée devient en attente ou reste sautée et nommée, sur l'état que l'évènement précédent a laissé. Le PHP
//! rend `Played($heard->state, [], $heard->skipped)` SANS `closed()` : la demande est déjà fermée.

use crate::cards::ast::Verb;
use crate::chance::{Chance, Draw, GigRoll};
use crate::effect::event::occurrence::{EventDie, Occurrence};
use crate::fact::Fact;
use crate::referee::Unserved;
use crate::request::designation;
use crate::state::{DieIdentity, GameState, GigDie};

use super::play::Played;
use super::play_rules::book;
use super::roll_in_rules::names;
use super::triggering::Triggering;
use super::{index, not_ported};

/// `count(DieShape::cases())` : les six dés de Gig qu'un joueur apporte (7.2).
const DICE: usize = 6;

/// `RollIn::consequence()` : l'état après le jet, la demande fermée, AVANT les pas imposés qui suivent. Le fait est
/// légal (l'arbitre l'a jugé contre l'offre) : ce que le PHP refuse en levant est « non porté » ici, sans occurrence.
pub(crate) fn consequence(state: &GameState, fact: &Fact, chance: &Chance) -> Result<Played, Unserved> {
    let seat = fact.seat();
    let Some(die) = fact.designates().first().and_then(|one| designation::die_of(one)) else {
        return Err(not_ported(
            "un `roll_gig` qui ne nomme aucun Gig, que le PHP refuse en levant",
        ));
    };
    let fixer = &state.seats[index(seat)].zones.fixer;
    let kept: Vec<GigDie> = fixer.iter().filter(|one| !names(&die, one)).cloned().collect();
    if kept.len() + 1 != fixer.len() {
        return Err(not_ported(
            "un Gig absent ou en double dans la Fixer area, que le PHP refuse en levant",
        ));
    }
    // `between()` lit l'état AVANT le jet : le dé choisi est encore dans la Fixer area (`DeclaredGigRolls`).
    let roll = GigRoll {
        seat: state.active_seat,
        rolled: DICE.saturating_sub(
            state.seats[index(state.active_seat.unwrap_or_default())]
                .zones
                .fixer
                .len(),
        ),
    };
    let draw = Draw {
        seed: state.seed,
        // Un rang négatif ne se relit pas (`check` de la 1.2 le refuse) : la conversion ne peut pas échouer ici.
        rank: u64::try_from(state.random_draws).unwrap_or_default(),
    };
    let value = chance
        .roll_in(draw, roll, die.shape.sides())
        .map_err(Unserved::Chance)?;

    // `$state->with…(…)` : une copie modifiée, l'état reçu restant intact.
    let placed = GigDie {
        owner: die.owner,
        shape: die.shape,
        value,
    };
    let mut after = state.clone();
    after.random_draws += 1;
    let zones = &mut after.seats[index(seat)].zones;
    zones.fixer = kept;
    zones.gig.push(placed.clone());
    after.request = None;

    // `$dice = [['die' => GigMoves::identity($placed), 'value' => $placed->value, 'seat' => $seat]]`.
    let dice = vec![EventDie {
        die: DieIdentity {
            owner: placed.owner,
            shape: placed.shape,
        },
        value: placed.value,
        seat,
    }];
    let book = book().map_err(Unserved::from)?;
    let triggering = Triggering::new(book);
    // `$heard = $this->triggering?->heard($rolledIn, new Occurrence('roll_in', $seat, dice: $dice))`.
    let roll_in = Occurrence {
        verb: Verb::RollIn,
        seat,
        actor: None,
        target: None,
        dice: dice.clone(),
        keyword: None,
    };
    let heard = triggering.heard(&after, &roll_in, None).map_err(Unserved::from)?;
    // `$heard?->then($this->triggering?->heard($heard->state, new Occurrence('roll', $seat, dice: $dice)))`.
    let roll = Occurrence {
        verb: Verb::Roll,
        seat,
        actor: None,
        target: None,
        dice,
        keyword: None,
    };
    let heard_on = heard.state.clone();
    let heard = heard.then(Some(triggering.heard(&heard_on, &roll, None).map_err(Unserved::from)?));
    let skipped = heard.skipped.clone();

    // `new Played($heard->state ?? $rolledIn, [], $heard->skipped ?? [])` — SANS `closed()`.
    Ok(Played {
        state: heard.state,
        paid: Vec::new(),
        skipped,
    })
}
