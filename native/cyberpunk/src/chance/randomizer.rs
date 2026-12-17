//! Les deux méthodes de `Random\Randomizer` que `SeededChance` appelle, telles que PHP 8.4 les calcule pour un
//! moteur `Xoshiro256StarStar` (cyberpunk E11/1.3) :
//!
//! - `getInt($min, $max)` → [`Randomizer::get_int`] : `PHP_METHOD(Random_Randomizer, getInt)` dans
//!   `ext/random/randomizer.c` appelle le `range` du moteur, qui pour Xoshiro est `php_random_range`
//!   (`ext/random/random.c`) ;
//! - `shuffleArray($items)` → [`Randomizer::shuffle`] : `php_array_data_shuffle` (`ext/standard/array.c`), un
//!   Fisher-Yates qui part de la FIN de la liste et tire chaque position par le même `php_random_range`.
//!
//! Le vecteur suivi (`tests/chance-vector.json`) fait foi ; ces renvois disent d'où vient l'algorithme.

use super::xoshiro::Xoshiro256StarStar;

/// `PHP_RANDOM_RANGE_ATTEMPTS` : après 50 rejets d'affilée, PHP abandonne et lève une `Random\BrokenRandomEngineError`.
const RANGE_ATTEMPTS: u32 = 50;

/// Le message de PHP dans ce cas — inatteignable avec Xoshiro en pratique (probabilité ≤ 2^-50), reproduit pour que le
/// Rust ne boucle jamais là où le PHP s'arrête.
pub const BROKEN_ENGINE: &str = "Failed to generate an acceptable random number in 50 attempts";

/// Un `Random\Randomizer` sur un `Xoshiro256StarStar` : il possède son générateur et l'avance à chaque appel.
pub struct Randomizer {
    engine: Xoshiro256StarStar,
}

impl Randomizer {
    pub fn new(engine: Xoshiro256StarStar) -> Self {
        Self { engine }
    }

    /// `getInt($min, $max)`, `$min <= $max` vérifié par l'appelant. `Err` porte le message de PHP après 50 rejets.
    pub fn get_int(&mut self, min: i64, max: i64) -> Result<i64, &'static str> {
        self.range(min, max)
    }

    /// `shuffleArray($items)` : une copie mélangée, l'entrée intacte. Pour `n` éléments, `i` va de `n - 1` à `1` et
    /// échange `items[i]` avec `items[range(0, i)]` — le `while (--n_left)` de `php_array_data_shuffle`, qui
    /// n'échange rien quand le tirage tombe sur `i` lui-même. Une liste de 0 ou 1 élément ne tire rien.
    pub fn shuffle<T: Clone>(&mut self, items: &[T]) -> Result<Vec<T>, &'static str> {
        let mut out = items.to_vec();
        for n_left in (1..out.len()).rev() {
            // `as` convertit entre entiers sans contrôle ; `n_left` tient dans un i64 et le tirage dans [0, n_left].
            let j = self.range(0, n_left as i64)? as usize;
            if j != n_left {
                out.swap(n_left, j);
            }
        }
        Ok(out)
    }

    /// `php_random_range` : l'écart `max - min` calculé en non signé (un `zend_ulong`, qui déborde comme en C), puis
    /// la version 32 bits tant qu'il tient sur 32 bits, la version 64 bits au-delà ; le résultat est décalé de `min`.
    fn range(&mut self, min: i64, max: i64) -> Result<i64, &'static str> {
        let umax = (max as u64).wrapping_sub(min as u64);
        let offset = if umax > u64::from(u32::MAX) {
            self.range64(umax)?
        } else {
            u64::from(self.range32(umax as u32)?)
        };
        Ok((min as u64).wrapping_add(offset) as i64)
    }

    /// `rand_range32` : un tirage de 64 bits dont PHP garde les 32 bits de poids faible (`(uint32_t) r.result`, le
    /// moteur rendant 8 octets d'un coup, la boucle d'accumulation ne fait qu'un tour).
    fn range32(&mut self, umax: u32) -> Result<u32, &'static str> {
        let mut result = self.engine.next_u64() as u32;
        // Cas particulier : l'intervalle couvre les 2^32 valeurs, aucun modulo.
        if umax == u32::MAX {
            return Ok(result);
        }
        // `umax` devient le nombre de valeurs (l'intervalle est fermé).
        let umax = umax + 1;
        // Une puissance de deux n'introduit aucun biais : un masque suffit.
        if umax & (umax - 1) == 0 {
            return Ok(result & (umax - 1));
        }
        // Sinon, le plafond sous lequel `u32::MAX % umax == 0` ; au-dessus, le tirage est rejeté et refait.
        let limit = u32::MAX - (u32::MAX % umax) - 1;
        let mut count = 0;
        while result > limit {
            count += 1;
            if count > RANGE_ATTEMPTS {
                return Err(BROKEN_ENGINE);
            }
            result = self.engine.next_u64() as u32;
        }
        Ok(result % umax)
    }

    /// `rand_range64` : la même chose sur les 64 bits du tirage.
    fn range64(&mut self, umax: u64) -> Result<u64, &'static str> {
        let mut result = self.engine.next_u64();
        if umax == u64::MAX {
            return Ok(result);
        }
        let umax = umax + 1;
        if umax & (umax - 1) == 0 {
            return Ok(result & (umax - 1));
        }
        let limit = u64::MAX - (u64::MAX % umax) - 1;
        let mut count = 0;
        while result > limit {
            count += 1;
            if count > RANGE_ATTEMPTS {
                return Err(BROKEN_ENGINE);
            }
            result = self.engine.next_u64();
        }
        Ok(result % umax)
    }
}
