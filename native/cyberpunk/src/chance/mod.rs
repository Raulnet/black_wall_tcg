//! Le hasard du moteur (cyberpunk E11/1.3), reproduit de `Game/Chance/` du moteur PHP retiré : la seule place
//! d'où une partie tire un mélange ou un entier entre deux bornes (fiche E8/2.1, ADR 0665).
//!
//! **Deux sources derrière une même porte**, comme en PHP, et une troisième lecture de la première :
//!
//! - [`Chance::Seeded`] — une partie avec graine : chaque tirage construit son propre générateur depuis
//!   `sha256("{seed}:{source}:{rang}")` ([`seeded`]) ;
//! - [`Chance::ChooserImposed`] — la même, dont les d20 de qui choisit (7.5.1) désignent le siège qu'une campagne impose :
//!   eux seuls ne se tirent pas (E14/2.3) ;
//! - [`Chance::Declared`] — une partie sans graine (une fixture) : ce que sa déclaration dit, source par source et rang
//!   par rang ([`declared`]) ; une partie de fixture ne tire rien.
//!
//! En PHP, `Chance` était une interface à deux classes ; ici c'est une `enum` — la forme courante en
//! Rust quand la liste des implémentations est fermée, et qui permet une méthode générique (`shuffle<T>`) qu'un objet
//! d'interface Rust (`dyn Trait`) refuserait.
//!
//! <a id="les-sources"></a>
//! **Chaque tirage a une source** ([`Source`], cyberpunk E14/0.1, ADR 0900) : qui choisit (7.5.1), le deck de chaque siège,
//! les dés. Chacune a son compteur dans l'état (`GameState::random_draws`), et **le rang** d'un tirage est celui de SA
//! source avant lui : un tirage de plus dans l'une ne déplace rien dans les autres. Une partie dont les sièges répondent
//! autrement garde donc les mêmes decks mélangés et les mêmes jets.
//!
//! Ce module ne lit que ce que l'appelant lui donne ([`Draw`], que `GameState::next_draw` compose, et [`GigRoll`] pour les
//! jets d'une partie déclarée en cours de tour) ; c'est l'appelant qui avance le compteur (`GameState::drawn`), que la
//! valeur vienne de la graine ou soit imposée : l'état a la même forme dans les deux cas.

mod declared;
mod randomizer;
mod seeded;
mod xoshiro;

pub use declared::{Declared, DrawList, GigRoll, GigRolls};
pub use randomizer::Randomizer;
pub use xoshiro::Xoshiro256StarStar;

use std::fmt;

/// D'où vient un tirage. Son nom écrit ([`fmt::Display`]) entre dans ce qui amorce le générateur : il ne change plus.
#[derive(Clone, Copy, Debug, PartialEq, Eq)]
pub enum Source {
    /// Les deux d20 qui désignent le joueur qui CHOISIT de commencer ou non (7.5.1, 7.5.2, ADR 0670) — pas le premier
    /// joueur, que sa réponse décide.
    Chooser,
    /// Les cartes d'un siège : ses mélanges (7.6.1, 7.7.1), celui de son mulligan (7.9.3.2) et ses cartes mises sous son
    /// deck dans un ordre au hasard (11.15.1.3).
    Deck(usize),
    /// Les dés de Gig des deux sièges : une Roll In (8.6.5.2), un dé relancé par un effet (6.2).
    Dice,
}

impl fmt::Display for Source {
    fn fmt(&self, f: &mut fmt::Formatter<'_>) -> fmt::Result {
        match self {
            Source::Chooser => f.write_str("chooser"),
            Source::Deck(seat) => write!(f, "deck{seat}"),
            Source::Dice => f.write_str("dice"),
        }
    }
}

/// Le tirage à faire : la graine de la partie (`null` pour une partie déclarée), sa source et son rang dans cette source.
#[derive(Clone, Copy, Debug, PartialEq, Eq)]
pub struct Draw {
    pub seed: Option<i64>,
    pub source: Source,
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
    /// `RefusedDraw`, le tirage nommé par son rang et sa source.
    pub(crate) fn refused(draw: Draw, why: String) -> Self {
        ChanceError::Refused {
            rank: draw.rank,
            message: format!("Draw {} of {}: {why}", draw.rank, draw.source),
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
    /// À graine, sauf la source `chooser` : le d20 de ce siège tombe sur 20, celui de l'autre sur 1. Le compteur de la
    /// source avance comme pour un jet tiré, sans égalité à relancer.
    ChooserImposed(i64),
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
            Chance::Seeded | Chance::ChooserImposed(_) => seeded::shuffle(draw, items),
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
            Chance::Seeded | Chance::ChooserImposed(_) => seeded::shuffle(draw, items),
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
            seeded => seeded,
        }
    }

    /// Le même hasard, ce siège (0 ou 1) désigné pour choisir de jouer premier ou second. Une partie déclarée dit déjà ses
    /// d20 : elle ne prend rien d'imposé.
    pub fn with_chooser(self, seat: i64) -> Result<Chance, ChanceError> {
        match (self, seat) {
            (Chance::Declared(..), _) => Err(ChanceError::Invalid(
                "A declared game declares its rolls; no chooser is imposed on it.".to_owned(),
            )),
            (_, 0 | 1) => Ok(Chance::ChooserImposed(seat)),
            (_, other) => Err(ChanceError::Invalid(format!("A seat is 0 or 1, not {other}."))),
        }
    }

    /// `Chance::between($state, 1, $sides)` d'une Roll In (8.6.5.2, ADR 0688) : à graine, le même tirage que
    /// [`Chance::between`] au rang de l'état ; déclarée, la valeur que `gigs` donne au siège actif pour son
    /// `rolled`-ième jet ([`GigRoll`]), lue à l'état et non au rang.
    pub fn roll_in(&self, draw: Draw, roll: GigRoll, sides: i64) -> Result<i64, ChanceError> {
        match self {
            Chance::Seeded | Chance::ChooserImposed(_) => self.between(draw, 1, sides),
            Chance::Declared(_, rolls) => declared::roll_in(rolls, draw, roll, sides),
        }
    }

    /// `Chance::between()` : un entier dans `[min, max]`, les deux bornes comprises.
    pub fn between(&self, draw: Draw, min: i64, max: i64) -> Result<i64, ChanceError> {
        if max < min {
            return Err(ChanceError::Invalid(format!("No integer between {min} and {max}.")));
        }
        match self {
            // Par jet, le d20 du siège 0 puis celui du siège 1 : le rang dit à qui est celui-ci (`setup::next`).
            Chance::ChooserImposed(seat) if draw.source == Source::Chooser => {
                Ok(if draw.rank % 2 == u64::from(*seat == 1) {
                    max
                } else {
                    min
                })
            }
            Chance::Seeded | Chance::ChooserImposed(_) => seeded::between(draw, min, max),
            Chance::Declared(draws, _) => declared::between(draws, draw, min, max),
        }
    }
}
