//! Le hasard du moteur (cyberpunk E11/1.3), reproduit de `src/Plugin/CyberpunkTCG/Game/Chance/` : la seule place
//! d'où une partie tire un mélange ou un entier entre deux bornes (fiche E8/2.1, ADR 0665).
//!
//! **Deux sources derrière une même porte**, comme en PHP :
//!
//! - [`Chance::Seeded`] — une partie avec graine : chaque tirage construit son propre générateur depuis
//!   `sha256("{seed}:{rang}")` ([`seeded`]), exactement comme `SeededChance` ;
//! - [`Chance::Declared`] — une partie sans graine (une fixture) : ce que sa déclaration dit, rang par rang
//!   ([`declared`]), exactement comme `DeclaredChance` ; une partie de fixture ne tire rien.
//!
//! En PHP, `Chance` est une interface à deux classes ; ici c'est une `enum` à deux variantes — la forme courante en
//! Rust quand la liste des implémentations est fermée, et qui permet une méthode générique (`shuffle<T>`) qu'un objet
//! d'interface Rust (`dyn Trait`) refuserait.
//!
//! **Le rang** est `GameState::$randomDraws` avant le tirage. Le contrat d'état est la fiche 1.2 : ce module ne lit que
//! les moitiés du hasard que l'appelant lui donne ([`Draw`], et [`GigRoll`] pour les jets d'une partie déclarée en cours
//! de tour), et c'est l'appelant qui avance le compteur d'un cran, comme `Drawn::at`.

mod declared;
mod randomizer;
mod seeded;
mod xoshiro;

pub use declared::{Declared, DrawList, GigRoll, GigRolls};
pub use randomizer::Randomizer;
pub use xoshiro::Xoshiro256StarStar;

use std::fmt;

/// Les deux moitiés du hasard d'un état : sa graine (`null` pour une partie déclarée) et le rang du tirage à faire.
#[derive(Clone, Copy, Debug, PartialEq, Eq)]
pub struct Draw {
    pub seed: Option<i64>,
    pub rank: u64,
}

/// Les trois façons dont un tirage échoue, chacune avec le message mot pour mot de son exception PHP.
#[derive(Clone, Debug, PartialEq, Eq)]
pub enum ChanceError {
    /// `UndeclaredDraw` : rien ne donne ce tirage (une partie sans graine tirée au hasard, un rang non déclaré).
    Undeclared { rank: u64, message: String },
    /// `RefusedDraw` : ce que la déclaration donne ne peut pas être ce tirage.
    Refused { rank: u64, message: String },
    /// `\InvalidArgumentException` (un intervalle vide, une source mal composée) ou l'abandon du générateur de PHP.
    Invalid(String),
}

impl ChanceError {
    /// `new RefusedDraw($rank, $why)`.
    pub(crate) fn refused(rank: u64, why: String) -> Self {
        ChanceError::Refused {
            rank,
            message: format!("Draw {rank}: {why}"),
        }
    }
}

impl fmt::Display for ChanceError {
    fn fmt(&self, f: &mut fmt::Formatter<'_>) -> fmt::Result {
        match self {
            ChanceError::Undeclared { message, .. } | ChanceError::Refused { message, .. } => f.write_str(message),
            ChanceError::Invalid(message) => f.write_str(message),
        }
    }
}

/// La source du hasard d'une partie, choisie UNE fois quand la partie est composée (`ChanceSource::for`).
///
/// Une partie déclarée porte deux lectures de sa déclaration : par rang ([`DrawList`], la mise en place) et, pour les
/// jets du tour, à l'état ([`GigRolls`], vide tant que [`Chance::with_gig_rolls`] ne les donne pas).
pub enum Chance {
    Seeded,
    Declared(DrawList, GigRolls),
}

impl Chance {
    /// `ChanceSource::for(?int $seed, ?DeclaredDraws $declared)` : une graine OU une déclaration, jamais les deux ni
    /// aucune.
    pub fn for_game(seed: Option<i64>, declared: Option<DrawList>) -> Result<Self, ChanceError> {
        match (seed, declared) {
            (Some(_), None) => Ok(Chance::Seeded),
            (None, Some(draws)) => Ok(Chance::Declared(draws, GigRolls::default())),
            (None, None) => Err(ChanceError::Invalid(
                "A game without a seed draws from its declaration, and none is given (ADR 0665).".to_owned(),
            )),
            (Some(seed), Some(_)) => Err(ChanceError::Invalid(format!(
                "A game with the seed {seed} draws from it; it takes no declaration (ADR 0665)."
            ))),
        }
    }

    /// `Chance::shuffle()` : la liste dans un nouvel ordre, le sommet d'abord quand c'est une pile.
    ///
    /// `roll` est la lecture à l'état d'une partie déclarée EN COURS DE TOUR ([`GigRoll`] — `DeclaredSetupDraws::at()`
    /// au tour 1 ou plus ne lit que les jets de Gig, jamais au rang) ; `None` à la mise en place, où la déclaration se
    /// lit par rang. Une partie à graine l'ignore dans les deux cas.
    pub fn shuffle<T: Clone>(&self, draw: Draw, roll: Option<GigRoll>, items: &[T]) -> Result<Vec<T>, ChanceError> {
        match self {
            Chance::Seeded => seeded::shuffle(draw, items),
            Chance::Declared(draws, rolls) => declared::shuffle(draws, rolls, draw, roll, items, None),
        }
    }

    /// `Chance::shuffle()` d'une liste de CARTES : `identity` rend l'identité de chacune (`$card->id`), qu'un ordre
    /// déclaré par cartes lit ([`Declared::Pile`]) ; une partie à graine l'ignore. Le même tirage que
    /// [`Chance::shuffle`], avec la même lecture `roll`.
    pub fn shuffle_identified<T: Clone>(
        &self,
        draw: Draw,
        roll: Option<GigRoll>,
        items: &[T],
        identity: impl Fn(&T) -> &str,
    ) -> Result<Vec<T>, ChanceError> {
        match self {
            Chance::Seeded => seeded::shuffle(draw, items),
            Chance::Declared(draws, rolls) => {
                let ids: Vec<&str> = items.iter().map(identity).collect();
                declared::shuffle(draws, rolls, draw, roll, items, Some(&ids))
            }
        }
    }

    /// Les jets du tour d'une partie déclarée (`DeclaredGigRolls`) ; une partie à graine n'en a pas et les ignore.
    pub fn with_gig_rolls(self, rolls: GigRolls) -> Chance {
        match self {
            Chance::Declared(draws, _) => Chance::Declared(draws, rolls),
            Chance::Seeded => Chance::Seeded,
        }
    }

    /// `Chance::between($state, 1, $sides)` d'une Roll In (8.6.5.2, ADR 0688) : à graine, le même tirage que
    /// [`Chance::between`] au rang de l'état ; déclarée, la valeur que `gigs` donne au siège actif pour son
    /// `rolled`-ième jet ([`GigRoll`]), lue à l'état et non au rang.
    pub fn roll_in(&self, draw: Draw, roll: GigRoll, sides: i64) -> Result<i64, ChanceError> {
        match self {
            Chance::Seeded => self.between(draw, 1, sides),
            Chance::Declared(_, rolls) => declared::roll_in(rolls, draw, roll, sides),
        }
    }

    /// `Chance::between()` : un entier dans `[min, max]`, les deux bornes comprises.
    pub fn between(&self, draw: Draw, min: i64, max: i64) -> Result<i64, ChanceError> {
        if max < min {
            return Err(ChanceError::Invalid(format!("No integer between {min} and {max}.")));
        }
        match self {
            Chance::Seeded => seeded::between(draw, min, max),
            Chance::Declared(draws, _) => declared::between(draws, draw, min, max),
        }
    }
}
