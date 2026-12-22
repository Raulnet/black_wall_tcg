//! `Effect\Handler\GigMoves` (fiche 3.23) — les deux gestes que les verbes des Gigs font sur un dé en jeu,
//! communs à `adjust`, `increase`, `decrease`, `set`, `reroll` (une nouvelle valeur, sur place) et à `swap`,
//! `steal` (une autre zone de Gig, dernier de sa liste, comme le vol d'une attaque le déplace, 11.5.1.6.1).
//! **Le propriétaire d'un dé ne change jamais (1.7.3)** ; son contrôleur est le siège dont la zone de Gig le
//! tient (6.1.2), si bien que le déplacer est changer son contrôleur, et le Street Cred des deux sièges suit
//! (11.2.1), jamais stocké.
//!
//! Le vol d'une attaque (`turn/steal.rs`, fiche 3.15) a écrit ses propres déplacements avant que ce geste
//! commun n'existe : ce module est la lecture des verbes de CETTE fiche, calquée sur le PHP.

use crate::referee::InstructionGig;
use crate::request::designation;
use crate::state::{DieIdentity, GameState, GigDie};

/// `GigMoves::identity()` : l'identité d'un dé — son propriétaire et sa forme, jamais sa valeur.
pub fn identity(die: &GigDie) -> DieIdentity {
    DieIdentity {
        owner: die.owner,
        shape: die.shape,
    }
}

/// `GigMoves::valued()` : l'état avec le dé d'identité `identity` de la zone de Gig du siège `seat`
/// montrant `value`, à sa place.
pub fn valued(state: &GameState, seat: i64, identity: &DieIdentity, value: i64) -> GameState {
    let mut after = state.clone();
    for die in after.seats[seat as usize].zones.gig.iter_mut() {
        if identity.owner == die.owner && identity.shape == die.shape {
            die.value = value;
        }
    }
    after
}

/// `GigMoves::moved()` : l'état avec le dé déplacé de la zone de Gig de `from` à la fin de celle de `to`,
/// sa valeur et son propriétaire conservés.
pub fn moved(state: &GameState, from: i64, to: i64, die: &GigDie) -> GameState {
    let identity = identity(die);
    let mut after = state.clone();
    after.seats[from as usize]
        .zones
        .gig
        .retain(|one| !(identity.owner == one.owner && identity.shape == one.shape));
    after.seats[to as usize].zones.gig.push(die.clone());
    after
}

/// `GigMoves::seen()` : ce que le pas montre d'un dé changé ou déplacé — `{die, owner, from, to, before,
/// after}`, la désignation du dé, le propriétaire inchangé, les zones de Gig quittée et atteinte (la même
/// pour une nouvelle valeur), sa valeur avant et après.
pub fn seen(die: &GigDie, from: i64, to: i64, after: i64) -> InstructionGig {
    InstructionGig {
        die: designation::die(&identity(die)),
        owner: die.owner,
        from: designation::gig_area(from),
        to: designation::gig_area(to),
        before: die.value,
        after,
    }
}
