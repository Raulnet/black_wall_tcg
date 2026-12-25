//! Le hasard d'une partie avec graine, fonction pure de la graine, de la source du tirage et de son rang dans elle.
//!
//! Chaque tirage construit son générateur : les 32 octets bruts de `sha256("{seed}:{source}:{rank}")` — `7:dice:0`,
//! `7:deck1:2` — amorcent un `Xoshiro256StarStar`, derrière un `Randomizer`.

use sha2::{Digest, Sha256};

use super::randomizer::Randomizer;
use super::xoshiro::Xoshiro256StarStar;
use super::{ChanceError, Draw};

pub(super) fn shuffle<T: Clone>(draw: Draw, items: &[T]) -> Result<Vec<T>, ChanceError> {
    randomizer(draw)?
        .shuffle(items)
        .map_err(|message| ChanceError::Invalid(message.to_owned()))
}

pub(super) fn between(draw: Draw, min: i64, max: i64) -> Result<i64, ChanceError> {
    randomizer(draw)?
        .get_int(min, max)
        .map_err(|message| ChanceError::Invalid(message.to_owned()))
}

/// Le `Randomizer` du tirage de ce rang ; une partie sans graine n'en a pas (`UndeclaredDraw::seedless`).
fn randomizer(draw: Draw) -> Result<Randomizer, ChanceError> {
    let Some(seed) = draw.seed else {
        return Err(ChanceError::Undeclared {
            rank: draw.rank,
            message: format!(
                "Draw {} of {}: the game has no seed, its draws are declared, and nothing draws them from a seed (ADR 0665).",
                draw.rank, draw.source
            ),
        });
    };
    let digest = Sha256::digest(format!("{seed}:{}:{}", draw.source, draw.rank).as_bytes());
    let mut bytes = [0u8; 32];
    bytes.copy_from_slice(&digest);

    Ok(Randomizer::new(Xoshiro256StarStar::from_seed(bytes)))
}

#[cfg(test)]
mod tests {
    use super::super::Source;
    use super::*;

    fn at(source: Source, rank: u64) -> Draw {
        Draw {
            seed: Some(7),
            source,
            rank,
        }
    }

    fn ten(draw: Draw) -> Vec<i64> {
        shuffle(draw, &(0..10).collect::<Vec<i64>>()).unwrap()
    }

    /// Épinglé : changer ce qui amorce un tirage changerait chaque partie à graine.
    #[test]
    fn chaque_source_a_ses_tirages_epingles() {
        assert_eq!(ten(at(Source::Deck(0), 0)), [7, 9, 2, 5, 8, 6, 4, 1, 3, 0]);
        assert_eq!(ten(at(Source::Deck(1), 0)), [1, 7, 3, 9, 4, 8, 6, 2, 5, 0]);
        assert_eq!(between(at(Source::Dice, 0), 1, 20).unwrap(), 10);
        assert_eq!(between(at(Source::Chooser, 0), 1, 20).unwrap(), 14);
    }

    #[test]
    fn une_partie_sans_graine_ne_tire_rien() {
        let draw = Draw {
            seed: None,
            source: Source::Dice,
            rank: 3,
        };
        let error = between(draw, 0, 1).unwrap_err();
        assert!(matches!(error, ChanceError::Undeclared { rank: 3, .. }));
        assert!(error.to_string().starts_with("Draw 3 of dice: the game has no seed"));
    }
}
