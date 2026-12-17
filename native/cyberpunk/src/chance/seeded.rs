//! `SeededChance` : le hasard d'une partie avec graine, fonction pure de la graine et du rang du tirage.
//!
//! Chaque tirage construit son générateur : `hash('sha256', sprintf('%d:%d', $seed, $rank), true)` — les 32 octets
//! bruts du hachage, pas sa forme hexadécimale — amorce un `Xoshiro256StarStar`, derrière un `Random\Randomizer`.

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
                "Draw {}: the game has no seed, its draws are declared, and nothing draws them from a seed (ADR 0665).",
                draw.rank
            ),
        });
    };
    // `format!("{seed}:{rank}")` écrit un entier comme `sprintf('%d')` : en base dix, le signe moins seul.
    let digest = Sha256::digest(format!("{seed}:{}", draw.rank).as_bytes());
    let mut bytes = [0u8; 32];
    bytes.copy_from_slice(&digest);

    Ok(Randomizer::new(Xoshiro256StarStar::from_seed(bytes)))
}

#[cfg(test)]
mod tests {
    use super::*;

    /// Le résultat épinglé par `SeededChanceTest::test_the_result_is_pinned_byte_for_byte` : graine 7, rang 0 puis 1.
    #[test]
    fn le_tirage_epingle_du_php() {
        let first = shuffle(Draw { seed: Some(7), rank: 0 }, &(0..10).collect::<Vec<i64>>()).unwrap();
        assert_eq!(first, vec![0, 8, 6, 2, 1, 7, 4, 9, 3, 5]);
        assert_eq!(between(Draw { seed: Some(7), rank: 1 }, 1, 20).unwrap(), 10);
    }

    #[test]
    fn une_partie_sans_graine_ne_tire_rien() {
        let error = between(Draw { seed: None, rank: 3 }, 0, 1).unwrap_err();
        assert!(matches!(error, ChanceError::Undeclared { rank: 3, .. }));
        assert!(error.to_string().starts_with("Draw 3: the game has no seed"));
    }
}
