//! Les suites d'une partie, pour un siège : chaque choix de deux à quatre de ses coups, dans leur ordre, dans une fenêtre de quatre
//! tours, qui est d'une [`Family`] ; et de chaque suite, la seule fois où elle creuse le plus (`combos.md#depart`).

use std::cmp::Reverse;
use std::collections::HashSet;
use std::hash::{BuildHasherDefault, Hasher};

use super::Links;
use super::record::Seen;

pub(super) const LENGTHS: [usize; 3] = [2, 3, 4];

const LONGEST: usize = 4;

/// Le nombre de tours entre la première carte et la dernière, au plus.
const WIDEST: usize = 3;

/// Les cartes d'une suite en un seul nombre : seize bits chacune, la première au plus fort, `numéro + 1`, zéro où il n'y en a
/// plus. Comparer deux de ces nombres range donc les suites comme la synthèse range ses lignes : carte par carte, la plus
/// courte d'abord.
#[derive(Debug, Clone, Copy, PartialEq, Eq, PartialOrd, Ord, Hash)]
pub(super) struct Suite(u64);

#[derive(Debug, Clone, Copy, PartialEq, Eq)]
pub(super) enum Family {
    /// Une combo : chaque carte après la première est liée à une d'avant.
    Graph,
    /// Une candidate : aucune n'est liée à une autre.
    Outside,
}

/// Une suite jouée dans une partie, et sa fenêtre.
#[derive(Debug, Clone, Copy)]
pub(super) struct Found {
    pub(super) suite: Suite,
    pub(super) value: i64,
    pub(super) from: usize,
    pub(super) to: usize,
}

/// Le hachage d'une suite, qui est déjà un nombre : une multiplication, là où celui de la bibliothèque standard se protège de
/// clefs qu'un adversaire choisirait.
#[derive(Default)]
pub(super) struct SuiteHasher(u64);

pub(super) type Hashing = BuildHasherDefault<SuiteHasher>;

impl Hasher for SuiteHasher {
    fn finish(&self) -> u64 {
        self.0
    }

    fn write(&mut self, _bytes: &[u8]) {
        unreachable!("une suite est un u64")
    }

    fn write_u64(&mut self, suite: u64) {
        let mixed = suite.wrapping_mul(0x9E37_79B9_7F4A_7C15);
        self.0 = mixed ^ (mixed >> 32);
    }
}

impl Suite {
    const EMPTY: Suite = Suite(0);

    fn then(self, length: usize, card: u16) -> Suite {
        Suite(self.0 | (u64::from(card) + 1) << (16 * (LONGEST - 1 - length)))
    }

    pub(super) fn cards(self) -> impl Iterator<Item = u16> {
        let at = move |place: usize| (self.0 >> (16 * (LONGEST - 1 - place))) as u16;

        (0..LONGEST).map(at).take_while(|&card| card > 0).map(|card| card - 1)
    }

    pub(super) fn length(self) -> usize {
        self.cards().count()
    }

    /// Son [début](super), sans sa dernière carte ; deux cartes n'en ont pas.
    pub(super) fn beginning(self) -> Option<Suite> {
        let length = self.length();
        let kept = u64::MAX << (16 * (LONGEST + 1 - length));

        (length > 2).then_some(Suite(self.0 & kept))
    }
}

/// Ce que la recherche tient d'une partie à l'autre, pour ne pas le réallouer.
#[derive(Default)]
pub(super) struct Finder {
    plays: Vec<(usize, u16)>,
    pub(super) found: Vec<Found>,
}

impl Finder {
    /// Remplit [`Finder::found`], une ligne par suite, dans leur ordre. `among` borne la recherche à ces suites, dont chaque début doit
    /// être.
    pub(super) fn find(
        &mut self,
        game: &Seen<'_>,
        links: &Links,
        family: Family,
        among: Option<&HashSet<Suite, Hashing>>,
    ) {
        self.plays.clear();
        self.found.clear();
        for turn in 1..=game.turns() {
            self.plays.extend(game.cards(turn).iter().map(|&card| (turn, card)));
        }
        let search = Search {
            game,
            links,
            family,
            among,
            plays: &self.plays,
        };
        for (at, &(turn, card)) in self.plays.iter().enumerate() {
            search.after(
                at,
                turn,
                &mut [card, 0, 0, 0],
                1,
                Suite::EMPTY.then(0, card),
                &mut self.found,
            );
        }
        // À value égale, la fenêtre qui commence le plus tôt, puis la plus courte.
        self.found
            .sort_unstable_by_key(|one| (one.suite, Reverse(one.value), one.from, one.to));
        self.found.dedup_by_key(|one| one.suite);
    }
}

struct Search<'a> {
    game: &'a Seen<'a>,
    links: &'a Links,
    family: Family,
    among: Option<&'a HashSet<Suite, Hashing>>,
    plays: &'a [(usize, u16)],
}

impl Search<'_> {
    /// Chaque coup d'après `at` qui prolonge la suite `cards[..length]`, commencée au tour `from`.
    fn after(
        &self,
        at: usize,
        from: usize,
        cards: &mut [u16; LONGEST],
        length: usize,
        suite: Suite,
        found: &mut Vec<Found>,
    ) {
        for (next, &(to, card)) in self.plays.iter().enumerate().skip(at + 1) {
            if to - from > WIDEST {
                return;
            }
            let linked = cards[..length].iter().any(|&before| self.links.between(before, card));
            if linked != (self.family == Family::Graph) {
                continue;
            }
            let longer = suite.then(length, card);
            if self.among.is_some_and(|among| !among.contains(&longer)) {
                continue;
            }
            found.push(Found {
                suite: longer,
                value: self.game.value(from, to),
                from,
                to,
            });
            if length + 1 < LONGEST {
                cards[length] = card;
                self.after(next, from, cards, length + 1, longer, found);
            }
        }
    }
}
