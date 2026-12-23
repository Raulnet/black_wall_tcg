//! `Engine/Concession.php` (fiche 3.16) : un siège concède — 1.16, « *at any point, you may concede. When you concede,
//! you lose immediately* » (1.17), son Rival gagnant (1.16.1).
//!
//! **Pas une réponse** : aucune demande ne l'offre, et elle est ouverte aux deux sièges, qui que soit le siège demandé,
//! pendant la mise en place comme pendant un tour. L'état gèle où il en est — la phase, une attaque en cours, le pas de
//! la phase restent tels quels, comme toute fin instantanée (1.13, 1.17) — avec `result` écrit et la demande ouverte
//! fermée : plus rien n'est demandé et plus aucun pas n'est pris (`Referee::advance()`). Une partie déjà finie ne se
//! concède pas une seconde fois.
//!
//! Portée comme fonction pure, servie par aucune route : le contrat HTTP (fiche 1.5) n'a pas de route de concession, et
//! le harnais de parité ne la rencontre jamais — aucune des parties rejouées ne concède. Sa parité est prouvée par le
//! vecteur déclaré `tests/concession-vector.json`, écrit par le moteur PHP et relu à l'octet par `tests/concession.rs`.
//! Le PHP ne la branche pas non plus : elle porte sur une session, et aucune session ne passe par le Rust (fiche 4.3).
//! Son branchement est à cadrer avec l'étape E12.

use std::fmt;

use crate::invariants::value;
use crate::state::{GameEnd, GameResult, GameState};

/// Pourquoi une concession est refusée : les deux exceptions du PHP, avec leur message.
#[derive(Debug, Clone, PartialEq, Eq)]
pub enum Refused {
    /// `InvalidArgumentException` : un siège est 0 ou 1.
    Seat(i64),
    /// `LogicException` : la partie a déjà une fin, sa cause et le siège qui voulait concéder.
    AlreadyEnded { cause: GameEnd, seat: i64 },
}

impl fmt::Display for Refused {
    fn fmt(&self, formatter: &mut fmt::Formatter<'_>) -> fmt::Result {
        match self {
            Refused::Seat(seat) => write!(formatter, "A seat is 0 or 1, not {seat}."),
            Refused::AlreadyEnded { cause, seat } => write!(
                formatter,
                "The game has already ended ({}): seat {seat} has nothing to concede (1.16).",
                value(cause)
            ),
        }
    }
}

/// `Concession::of()` : l'état avec sa fin écrite — le Rival du siège qui concède gagnant, cause `concession` — et sa
/// demande fermée, le reste gelé tel quel.
pub fn of(state: &GameState, seat: i64) -> Result<GameState, Refused> {
    if seat != 0 && seat != 1 {
        return Err(Refused::Seat(seat));
    }
    if let Some(result) = &state.result {
        return Err(Refused::AlreadyEnded {
            cause: result.cause,
            seat,
        });
    }
    let mut state = state.clone();
    state.result = Some(GameResult {
        winner: Some(1 - seat),
        cause: GameEnd::Concession,
    });
    state.request = None;

    Ok(state)
}
