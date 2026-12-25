//! `DeclaredChance` : le hasard d'une partie sans graine, lu dans sa déclaration à la source et au rang du tirage.
//!
//! - un mélange lit un ordre de positions (`PositionOrder`) et ne le garde que s'il est une PERMUTATION de la liste ;
//! - un entier ne se garde que dans l'intervalle demandé.
//!
//! Un rang non déclaré, un tirage de l'autre genre, un ordre qui n'est pas une permutation, une partie avec graine :
//! chacun est refusé avec le message de PHP. Il n'y a aucun repli sur le hasard.
//!
//! La déclaration est lue **par source et par rang** (`DrawList`). Un ordre nommé par cartes (`Declared\PileOrder`, fiche 3.2) y
//! prend la place d'un rang ([`Declared::Pile`]) et lit les identités des cartes mélangées, que l'appelant donne
//! ([`super::Chance::shuffle_identified`]). Les jets du tour (`Declared\DeclaredGigRolls`) sont lus à l'état et non au
//! rang ([`GigRolls`], fiche 3.4).

use super::{ChanceError, Draw, Source};
use crate::setup::PileOrder;

/// Ce qu'une déclaration donne pour un rang : un ordre de positions (le sommet d'abord) ou un entier.
#[derive(Clone, Debug, PartialEq, Eq)]
pub enum Declared {
    /// `PositionOrder` : pour chaque place du nouvel ordre, l'indice dans la liste mélangée de l'élément qui y va.
    /// Des `i64` et non des `usize` : une déclaration fausse (un indice négatif) doit pouvoir s'écrire pour être
    /// refusée.
    Order(Vec<i64>),
    Int(i64),
    /// `Declared\PileOrder` (fiche 3.2) : un ordre qui reconnaît sa pile par les cartes mélangées et met le sommet
    /// déclaré dessus ; il ne se lit que sur un mélange de cartes, dont l'appelant donne les identités.
    Pile(PileOrder),
}

/// La déclaration de la mise en place, une liste par source : sa première entrée est le tirage 0 de cette source. Les dés
/// n'en ont pas : leurs valeurs se lisent à l'état ([`GigRolls`]).
#[derive(Clone, Debug, Default, PartialEq, Eq)]
pub struct DrawList {
    pub chooser: Vec<Declared>,
    pub decks: [Vec<Declared>; 2],
}

impl DrawList {
    fn at(&self, draw: Draw) -> Option<&Declared> {
        let list = match draw.source {
            Source::Chooser => &self.chooser,
            Source::Deck(seat) => self.decks.get(seat)?,
            Source::Dice => return None,
        };
        list.get(usize::try_from(draw.rank).ok()?)
    }
}

/// `Declared\DeclaredGigRolls` (fiche 3.4) : les `gigs` d'une déclaration, par siège, les valeurs de ses Roll In dans
/// l'ordre où il les roule. En PHP, `DeclaredSetupDraws::at()` les lit pour TOUT tirage d'un état du tour (au tour 1 ou
/// plus) ; au palier B le seul tirage du tour servi est une Roll In ([`super::Chance::roll_in`]) — un mélange y est
/// refusé avec l'erreur exacte du PHP ([`shuffle`], lecture à l'état, review 3.21).
#[derive(Clone, Debug, Default, PartialEq, Eq)]
pub struct GigRolls(pub [Vec<i64>; 2]);

/// Ce que `DeclaredGigRolls::at()` lit de l'état : le siège actif (`None` ne déclare rien, comme `null` en PHP) et
/// combien de Gigs il a déjà roulés — ses six dés (7.2) moins ceux encore dans sa Fixer area.
#[derive(Clone, Copy, Debug, PartialEq, Eq)]
pub struct GigRoll {
    pub seat: Option<i64>,
    pub rolled: usize,
}

impl GigRoll {
    /// `DeclaredGigRolls::at()` ce qu'il lit de l'état : le siège actif et combien de Gigs il a déjà roulés —
    /// `count(DieShape::cases())` (les six dés qu'un joueur apporte, 7.2) moins ceux encore dans sa Fixer area.
    pub fn of(seat: Option<i64>, fixer: usize) -> Self {
        const DICE: usize = 6;
        GigRoll {
            seat,
            rolled: DICE.saturating_sub(fixer),
        }
    }
}

/// `DeclaredChance::between($state, 1, $sides)` d'une Roll In : la valeur déclarée pour ce jet, gardée seulement dans
/// `[1, sides]` ; rien de déclaré est refusé avec le message d'`UndeclaredDraw::rank()`, comme un rang absent.
pub(super) fn roll_in(rolls: &GigRolls, draw: Draw, roll: GigRoll, sides: i64) -> Result<i64, ChanceError> {
    if let Some(error) = seed_refused(draw) {
        return Err(error);
    }
    // `$this->gigs[$seat][$rolled] ?? null` : un siège hors de 0 et 1, ou un rang au-delà de la liste, ne déclare rien.
    let Some(value) = gig_at(rolls, roll) else {
        return Err(undeclared(draw));
    };
    if !(1..=sides).contains(&value) {
        let why = format!("the declaration gives {value}; the game draws an integer in [1, {sides}].");
        return Err(ChanceError::refused(draw, why));
    }

    Ok(value)
}

/// `DeclaredChance::shuffle()` ; `ids` sont les identités des éléments mélangés quand ce sont des cartes, `None`
/// sinon — en PHP, `PileOrder::positions()` lit `$item->id` et refuse un élément qui n'est pas une `CardInstance`.
///
/// `roll` est la lecture À L'ÉTAT d'une partie déclarée en cours de tour : `DeclaredSetupDraws::at()` au tour 1 ou
/// plus ne lit QUE les jets de Gig (`DeclaredGigRolls`), jamais au rang — un jet y déclaré refuse le mélange avec
/// `RefusedDraw` (« the declaration gives the integer X; the game shuffles a list. »), rien de déclaré avec
/// `UndeclaredDraw::rank()`. `None` à la mise en place, où la déclaration se lit par rang.
pub(super) fn shuffle<T: Clone>(
    draws: &DrawList,
    rolls: &GigRolls,
    draw: Draw,
    roll: Option<GigRoll>,
    items: &[T],
    ids: Option<&[&str]>,
) -> Result<Vec<T>, ChanceError> {
    if let Some(error) = seed_refused(draw) {
        return Err(error);
    }
    let declared = match roll {
        Some(roll) => {
            return match gig_at(rolls, roll) {
                Some(value) => Err(ChanceError::refused(
                    draw,
                    format!("the declaration gives the integer {value}; the game shuffles a list."),
                )),
                None => Err(undeclared(draw)),
            };
        }
        None => draws.at(draw).ok_or_else(|| undeclared(draw))?,
    };
    let positions = match declared {
        Declared::Order(positions) => positions.clone(),
        Declared::Int(value) => {
            let why = format!("the declaration gives the integer {value}; the game shuffles a list.");
            return Err(ChanceError::refused(draw, why));
        }
        Declared::Pile(order) => {
            let Some(ids) = ids else {
                let why = "a declared pile orders cards, and this shuffle is not of cards.".to_owned();
                return Err(ChanceError::refused(draw, why));
            };
            order.positions(ids, draw)?
        }
    };
    check_permutation(&positions, items.len(), draw)?;

    // Après le contrôle, chaque position est un indice valide et distinct.
    Ok(positions
        .iter()
        .map(|&position| items[position as usize].clone())
        .collect())
}

pub(super) fn between(draws: &DrawList, draw: Draw, min: i64, max: i64) -> Result<i64, ChanceError> {
    match declared(draws, draw)? {
        Declared::Int(value) if (min..=max).contains(value) => Ok(*value),
        other => {
            let given = match other {
                Declared::Int(value) => value.to_string(),
                Declared::Order(_) | Declared::Pile(_) => "an order".to_owned(),
            };
            let why = format!("the declaration gives {given}; the game draws an integer in [{min}, {max}].");
            Err(ChanceError::refused(draw, why))
        }
    }
}

/// `DeclaredChance::declared()` pour une lecture par rang : une partie avec graine ne lit jamais une déclaration ;
/// un rang absent est refusé.
fn declared(draws: &DrawList, draw: Draw) -> Result<&Declared, ChanceError> {
    if let Some(error) = seed_refused(draw) {
        return Err(error);
    }
    draws.at(draw).ok_or_else(|| undeclared(draw))
}

/// `DeclaredChance::declared()` commun : une partie avec graine ne lit jamais une déclaration, à quelque tour
/// que ce soit — `RefusedDraw` nommant la graine.
fn seed_refused(draw: Draw) -> Option<ChanceError> {
    draw.seed.map(|seed| {
        ChanceError::refused(
            draw,
            format!("the game has the seed {seed} and draws from it, never from a declaration."),
        )
    })
}

/// `UndeclaredDraw::rank()` : rien ne donne ce tirage, au rang nommé.
fn undeclared(draw: Draw) -> ChanceError {
    ChanceError::Undeclared {
        rank: draw.rank,
        message: format!(
            "Draw {} of {}: the declaration of the game declares no draw at this rank.",
            draw.rank, draw.source
        ),
    }
}

/// `DeclaredGigRolls::at()` : la valeur déclarée pour ce jet, lue à l'état — `$this->gigs[$seat][$rolled] ?? null`,
/// un siège hors de 0 et 1 ou un index au-delà de la liste ne déclare rien.
fn gig_at(rolls: &GigRolls, roll: GigRoll) -> Option<i64> {
    roll.seat
        .and_then(|seat| usize::try_from(seat).ok())
        .and_then(|seat| rolls.0.get(seat))
        .and_then(|values| values.get(roll.rolled))
        .copied()
}

/// `checkPermutation` : les positions triées doivent être exactement `0, 1, …, count - 1`.
fn check_permutation(positions: &[i64], count: usize, draw: Draw) -> Result<(), ChanceError> {
    let mut sorted = positions.to_vec();
    sorted.sort_unstable();
    if sorted.iter().copied().eq(0..count as i64) {
        return Ok(());
    }
    let listed: Vec<String> = positions.iter().map(i64::to_string).collect();
    let why = format!(
        "the declared order [{}] is not a permutation of the {count} items shuffled.",
        listed.join(", ")
    );
    Err(ChanceError::refused(draw, why))
}

#[cfg(test)]
mod tests {
    use super::super::Chance;
    use super::*;

    fn at(rank: u64) -> Draw {
        Draw {
            seed: None,
            source: Source::Chooser,
            rank,
        }
    }

    fn seeded() -> Draw {
        Draw { seed: Some(7), ..at(0) }
    }

    /// Une seule source, qui porte les deux genres de tirage : ce que ces tests jugent n'en dépend pas.
    fn chance(chooser: Vec<Declared>) -> Chance {
        let decks = [vec![Declared::Int(5)], Vec::new()];
        Chance::for_game(None, Some(DrawList { chooser, decks })).unwrap()
    }

    #[test]
    fn chaque_source_a_sa_liste_et_les_des_n_en_ont_pas() {
        let chance = chance(vec![Declared::Int(1)]);
        let draw = |source| Draw { source, ..at(0) };

        assert_eq!(chance.between(draw(Source::Chooser), 1, 20).unwrap(), 1);
        assert_eq!(chance.between(draw(Source::Deck(0)), 1, 20).unwrap(), 5);
        for source in [Source::Deck(1), Source::Dice] {
            let error = chance.between(draw(source), 1, 20).unwrap_err();
            assert!(matches!(error, ChanceError::Undeclared { rank: 0, .. }), "{error}");
        }
    }

    #[test]
    fn il_rend_l_ordre_et_l_entier_declares() {
        let chance = chance(vec![
            Declared::Order(vec![2, 0, 1]),
            Declared::Int(1),
            Declared::Int(17),
        ]);

        assert_eq!(
            chance.shuffle(at(0), None, &["a", "b", "c"]).unwrap(),
            vec!["c", "a", "b"]
        );
        assert_eq!(chance.between(at(1), 0, 1).unwrap(), 1);
        assert_eq!(chance.between(at(2), 1, 20).unwrap(), 17);
    }

    #[test]
    fn un_rang_non_declare_leve_avec_son_rang() {
        let error = chance(vec![Declared::Int(1)]).between(at(2), 0, 1).unwrap_err();
        assert_eq!(
            error,
            ChanceError::Undeclared {
                rank: 2,
                message: "Draw 2 of chooser: the declaration of the game declares no draw at this rank.".to_owned(),
            }
        );
    }

    #[test]
    fn un_ordre_qui_n_est_pas_une_permutation_est_refuse() {
        for positions in [
            vec![0, 0, 1],
            vec![0, 1],
            vec![0, 1, 3],
            vec![-1, 0, 1],
            vec![0, 1, 2, 3],
        ] {
            let error = chance(vec![Declared::Order(positions)])
                .shuffle(at(0), None, &['x', 'y', 'z'])
                .unwrap_err();
            assert!(matches!(error, ChanceError::Refused { rank: 0, .. }), "{error}");
        }
        let error = chance(vec![Declared::Order(vec![0, 0])])
            .shuffle(at(0), None, &['x', 'y'])
            .unwrap_err();
        assert_eq!(
            error.to_string(),
            "Draw 0 of chooser: the declared order [0, 0] is not a permutation of the 2 items shuffled."
        );
    }

    #[test]
    fn un_entier_hors_bornes_ou_de_l_autre_genre_est_refuse() {
        let chance = chance(vec![Declared::Int(21), Declared::Order(vec![0]), Declared::Int(1)]);

        assert_eq!(
            chance.between(at(0), 1, 20).unwrap_err().to_string(),
            "Draw 0 of chooser: the declaration gives 21; the game draws an integer in [1, 20]."
        );
        assert_eq!(
            chance.between(at(1), 1, 20).unwrap_err().to_string(),
            "Draw 1 of chooser: the declaration gives an order; the game draws an integer in [1, 20]."
        );
        assert_eq!(
            chance.shuffle(at(2), None, &[1, 2]).unwrap_err().to_string(),
            "Draw 2 of chooser: the declaration gives the integer 1; the game shuffles a list."
        );
    }

    #[test]
    fn une_partie_avec_graine_ne_lit_pas_de_declaration() {
        let error = chance(vec![Declared::Int(1)]).between(seeded(), 0, 1).unwrap_err();
        assert!(error.to_string().contains("the game has the seed 7"));
    }

    #[test]
    fn la_source_est_une_graine_ou_une_declaration_jamais_les_deux() {
        assert!(Chance::for_game(Some(7), Some(DrawList::default())).is_err());
        assert!(Chance::for_game(None, None).is_err());
        assert!(matches!(Chance::for_game(Some(7), None), Ok(Chance::Seeded)));
        assert_eq!(
            Chance::Seeded.between(seeded(), 2, 1).unwrap_err(),
            ChanceError::Invalid("No integer between 2 and 1.".to_owned())
        );
    }

    /// Une partie déclarée sans tirages par rang (l'état du tour : `declared_draws` rend une liste vide).
    fn declared_turn(gigs: [Vec<i64>; 2]) -> Chance {
        Chance::for_game(None, Some(DrawList::default()))
            .unwrap()
            .with_gig_rolls(GigRolls(gigs))
    }

    #[test]
    fn un_melange_en_cours_de_tour_lit_les_jets_a_l_etat() {
        let chance = declared_turn([vec![17], vec![]]);
        // Le siège actif 0 a ses six dés en Fixer area : aucun Gig roulé, c'est `gigs[0][0]` que la lecture à
        // l'état donne — `DeclaredSetupDraws::at()` au tour 1 ou plus ne lit QUE les jets, jamais au rang.
        let roll = GigRoll::of(Some(0), 6);
        let error = chance
            .shuffle_identified(at(0), Some(roll), &["s0-k1", "s0-k2"], |card| *card)
            .unwrap_err();
        assert_eq!(
            error,
            ChanceError::Refused {
                rank: 0,
                message: "Draw 0 of chooser: the declaration gives the integer 17; the game shuffles a list."
                    .to_owned(),
            }
        );
        // Rien de déclaré à cet état (autre siège, ou index au-delà) : `UndeclaredDraw::rank()`.
        let error = chance
            .shuffle(at(0), Some(GigRoll::of(Some(1), 6)), &["a", "b"])
            .unwrap_err();
        assert_eq!(
            error,
            ChanceError::Undeclared {
                rank: 0,
                message: "Draw 0 of chooser: the declaration of the game declares no draw at this rank.".to_owned(),
            }
        );
        let error = chance
            .shuffle(at(0), Some(GigRoll::of(None, 6)), &["a", "b"])
            .unwrap_err();
        assert!(matches!(error, ChanceError::Undeclared { rank: 0, .. }));
        // Un Gig déjà roulé déplace l'index : `gigs[0][1]`, absent ici.
        let error = chance
            .shuffle(at(0), Some(GigRoll::of(Some(0), 5)), &["a", "b"])
            .unwrap_err();
        assert!(matches!(error, ChanceError::Undeclared { rank: 0, .. }));
    }

    #[test]
    fn un_melange_en_cours_de_tour_avec_graine_refuse_la_graine_d_abord() {
        let chance = declared_turn([vec![17], vec![]]);
        let error = chance
            .shuffle(seeded(), Some(GigRoll::of(Some(0), 6)), &["a", "b"])
            .unwrap_err();
        assert_eq!(
            error.to_string(),
            "Draw 0 of chooser: the game has the seed 7 and draws from it, never from a declaration."
        );
    }
}
