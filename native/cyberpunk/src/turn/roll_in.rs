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
//! **Le jet est entendu** en PHP (`Triggering::heard()`, `roll_in` puis `roll`) : ce port ne le sert que quand
//! aucune carte ne peut l'entendre ([`super::heard`]) — l'état est alors celui du PHP, `skipped` vide. Sinon il est
//! « non porté » (fiche 3.29).

use super::heard::may_hear_a_roll;
use super::roll_in_rules::names;
use super::{index, not_ported};
use crate::chance::{Chance, Draw, GigRoll};
use crate::fact::Fact;
use crate::referee::Unserved;
use crate::request::designation;
use crate::state::{GameState, GigDie};

/// `count(DieShape::cases())` : les six dés de Gig qu'un joueur apporte (7.2).
const DICE: usize = 6;

/// `RollIn::consequence()` : l'état après le jet, la demande fermée, AVANT les pas imposés qui suivent. Le fait est
/// légal (l'arbitre l'a jugé contre l'offre) : ce que le PHP refuse en levant est « non porté » ici, sans occurrence.
pub(crate) fn consequence(state: &GameState, fact: &Fact, chance: &Chance) -> Result<GameState, Unserved> {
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
    let mut after = state.clone();
    after.random_draws += 1;
    let zones = &mut after.seats[index(seat)].zones;
    zones.fixer = kept;
    zones.gig.push(GigDie {
        owner: die.owner,
        shape: die.shape,
        value,
    });
    after.request = None;
    if may_hear_a_roll(&after, seat) {
        return Err(not_ported(
            "un jet de Gig qu'une carte entend (`roll_in`, `roll` : Kerry Eurodyne), les évènements entendus (fiche 3.29)",
        ));
    }

    Ok(after)
}
