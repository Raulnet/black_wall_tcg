//! Le générateur `Xoshiro256StarStar` de PHP, écrit à la main (cyberpunk E11/1.3).
//!
//! Reproduit `ext/random/engine_xoshiro256starstar.c` de php-src, celui que `SeededChance` construit par
//! `new \Random\Engine\Xoshiro256StarStar($seed)` avec une chaîne de 32 octets :
//!
//! - **l'amorçage** (la branche « chaîne » du constructeur, `php_random_xoshiro256starstar_seed256`) lit les 32 octets
//!   comme quatre entiers de 64 bits **petit-boutistes** (`s[i] = octets[8i] | octets[8i+1] << 8 | …`) ;
//! - **un tirage** (`generate`) rend un entier de 64 bits — « 8 octets », ce que `php_random_range` compte —, puis
//!   avance l'état d'un pas.
//!
//! Aucune dépendance : l'algorithme tient en dix lignes, et un crate l'aurait amorcé à sa façon. Le vecteur suivi
//! (`tests/chance-vector.json`) prouve qu'il est celui de PHP.

/// L'état du générateur : quatre entiers de 64 bits, rien d'autre (`php_random_status_state_xoshiro256starstar`).
pub struct Xoshiro256StarStar {
    s: [u64; 4],
}

impl Xoshiro256StarStar {
    /// L'équivalent de `new \Random\Engine\Xoshiro256StarStar($seed)` pour une chaîne de 32 octets.
    ///
    /// PHP refuse une graine faite de 32 zéros (`ValueError`) : un SHA-256 ne la produit pas, elle n'est pas
    /// reproduite ici.
    pub fn from_seed(seed: [u8; 32]) -> Self {
        let mut s = [0u64; 4];
        for (i, word) in s.iter_mut().enumerate() {
            // `try_into` découpe 8 octets dans les 32 ; il ne peut pas échouer, les bornes étant fixes.
            let bytes: [u8; 8] = seed[i * 8..i * 8 + 8].try_into().expect("8 octets");
            *word = u64::from_le_bytes(bytes);
        }
        Self { s }
    }

    /// Un tirage de 64 bits (`generate` de php-src). En Rust, `*` et `<<` débordent en panique en mode test : les
    /// opérations du générateur, qui comptent modulo 2^64 comme le C, s'écrivent `wrapping_mul` et `rotate_left`.
    pub fn next_u64(&mut self) -> u64 {
        let s = &mut self.s;
        let result = s[1].wrapping_mul(5).rotate_left(7).wrapping_mul(9);
        let t = s[1] << 17;
        s[2] ^= s[0];
        s[3] ^= s[1];
        s[1] ^= s[2];
        s[0] ^= s[3];
        s[2] ^= t;
        s[3] = s[3].rotate_left(45);
        result
    }
}
