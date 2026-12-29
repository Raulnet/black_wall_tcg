//! Les chaînes d'une partie, pour un siège : chaque choix de deux à quatre de ses plays, dans leur ordre, dans une fenêtre de quatre
//! tours, où chaque carte après la première est liée à une d'avant ; et de chaque chaîne, la seule fois où elle creuse le plus
//! (`combos.md#depart`).

use std::cmp::{Ordering, Reverse};
use std::collections::HashSet;
use std::hash::{BuildHasherDefault, Hasher};

use serde::Serialize;

use super::record::{Linked, Seen};
use crate::count::{Form, WIDEST};

pub(super) const LENGTHS: [usize; 3] = [2, 3, 4];

pub(super) const LONGEST: usize = 4;

/// Les couples de places d'une chaîne, dans l'ordre de ses liens : la plus tardive des deux cartes, puis l'autre.
const PAIRS: [(usize, usize); 6] = [(0, 1), (0, 2), (1, 2), (0, 3), (1, 3), (2, 3)];

/// L'identité d'une chaîne : ses cartes, et tout ce qui les lie.
#[derive(Debug, Clone, Copy, PartialEq, Eq, PartialOrd, Ord, Hash)]
pub(super) struct Suite {
    cards: Cards,
    links: Between,
}

/// Les cartes en un seul nombre : seize bits chacune, la première au plus fort, `numéro + 1`, zéro où il n'y en a plus. Comparer deux
/// de ces nombres range donc les chaînes comme la synthèse range ses lignes : carte par carte, la plus courte d'abord.
#[derive(Debug, Clone, Copy, PartialEq, Eq, PartialOrd, Ord, Hash)]
struct Cards(u64);

/// Les liens en un seul nombre : huit bits par couple de [`PAIRS`], ceux de [`Linked::bit`]. Un bit plus faible est donc un lien plus tôt.
#[derive(Debug, Clone, Copy, PartialEq, Eq, Hash)]
struct Between(u64);

/// Un lien d'une ligne : `from` et `to`, des places dans `cards`.
#[derive(Debug, Clone, Copy, PartialEq, Eq, Serialize)]
pub(super) struct Row {
    from: usize,
    to: usize,
    form: Form,
}

impl Row {
    pub(super) fn touches(&self, place: usize) -> bool {
        self.from == place || self.to == place
    }
}

/// Une chaîne jouée dans une partie, et sa fenêtre.
#[derive(Debug, Clone, Copy)]
pub(super) struct Found {
    pub(super) suite: Suite,
    pub(super) value: i64,
    pub(super) from: usize,
    pub(super) to: usize,
    /// Les rangs de ses plays, zéro après le dernier : le premier seul peut valoir zéro.
    ranks: [u16; LONGEST],
}

impl Found {
    /// Les rangs de ses plays dans la partie.
    pub(super) fn ranks(&self) -> impl Iterator<Item = usize> {
        let rank = |(at, &rank): (usize, &u16)| (at == 0 || rank > 0).then_some(usize::from(rank));

        self.ranks.iter().enumerate().map_while(rank)
    }
}

/// Le hachage d'une chaîne, qui est déjà deux nombres : une multiplication pour chacun, là où celui de la bibliothèque standard se
/// protège de clefs qu'un adversaire choisirait.
#[derive(Default)]
pub(super) struct SuiteHasher(u64);

pub(super) type Hashing = BuildHasherDefault<SuiteHasher>;

impl Hasher for SuiteHasher {
    fn finish(&self) -> u64 {
        self.0
    }

    fn write(&mut self, _bytes: &[u8]) {
        unreachable!("une chaîne est faite de u64")
    }

    fn write_u64(&mut self, part: u64) {
        let mixed = (self.0.rotate_left(23) ^ part).wrapping_mul(0x9E37_79B9_7F4A_7C15);
        self.0 = mixed ^ (mixed >> 32);
    }
}

impl PartialOrd for Between {
    fn partial_cmp(&self, other: &Between) -> Option<Ordering> {
        Some(self.cmp(other))
    }
}

/// Lien par lien, la plus courte liste d'abord quand l'une commence l'autre.
impl Ord for Between {
    fn cmp(&self, other: &Between) -> Ordering {
        let differ = self.0 ^ other.0;
        if differ == 0 {
            return Ordering::Equal;
        }
        // Le premier lien que l'une a et pas l'autre : l'autre a ensuite un lien plus tardif, ou rien.
        let first = differ.isolate_lowest_one();
        let after = |links: u64| links & !(first | (first - 1)) != 0;
        if self.0 & first != 0 {
            if after(other.0) {
                Ordering::Less
            } else {
                Ordering::Greater
            }
        } else if after(self.0) {
            Ordering::Greater
        } else {
            Ordering::Less
        }
    }
}

impl Suite {
    pub(super) fn starting(card: u16) -> Suite {
        Suite {
            cards: Cards((u64::from(card) + 1) << (16 * (LONGEST - 1))),
            links: Between(0),
        }
    }

    /// La même, `card` ajoutée à la place `length`, liée par `masks[place]` à chaque carte d'avant.
    pub(super) fn then(self, length: usize, card: u16, masks: [u8; LONGEST]) -> Suite {
        let mut links = self.links.0;
        for (at, _) in PAIRS.iter().enumerate().filter(|(_, pair)| pair.1 == length) {
            links |= u64::from(masks[PAIRS[at].0]) << (8 * at);
        }

        Suite {
            cards: Cards(self.cards.0 | (u64::from(card) + 1) << (16 * (LONGEST - 1 - length))),
            links: Between(links),
        }
    }

    pub(super) fn cards(self) -> impl Iterator<Item = u16> {
        let at = move |place: usize| (self.cards.0 >> (16 * (LONGEST - 1 - place))) as u16;

        (0..LONGEST).map(at).take_while(|&card| card > 0).map(|card| card - 1)
    }

    pub(super) fn links(self) -> Vec<Row> {
        let mut rows = Vec::new();
        for (at, &(earlier, later)) in PAIRS.iter().enumerate() {
            let mask = (self.links.0 >> (8 * at)) as u8;
            for (rank, form) in Form::ALL.into_iter().enumerate() {
                for (backwards, from, to) in [(0, earlier, later), (1, later, earlier)] {
                    if mask & (1 << (2 * rank + backwards)) != 0 {
                        rows.push(Row { from, to, form });
                    }
                }
            }
        }

        rows
    }

    pub(super) fn length(self) -> usize {
        self.cards().count()
    }

    /// Son [début](super), sans sa dernière carte ni ce qui la lie ; deux cartes n'en ont pas.
    pub(super) fn beginning(self) -> Option<Suite> {
        self.start().filter(|start| start.length() > 1)
    }

    /// Le même, la racine seule comprise : le début dont se lisent [les issues](super::issues). Une carte n'en a pas.
    pub(super) fn start(self) -> Option<Suite> {
        let length = self.length();
        let cards = u64::MAX << (16 * (LONGEST + 1 - length));
        let pairs = PAIRS.iter().filter(|pair| pair.1 < length - 1).count();

        (length > 1).then(|| Suite {
            cards: Cards(self.cards.0 & cards),
            links: Between(self.links.0 & ((1 << (8 * pairs)) - 1)),
        })
    }
}

/// Les plays d'une partie, et ce qui les lie.
#[derive(Default)]
pub(super) struct Board {
    /// Le tour et la carte de chacun, dans leur ordre.
    pub(super) plays: Vec<(usize, u16)>,
    /// Ce qui lie chaque play à un plus tardif : la place `avant × plays + après`.
    masks: Vec<u8>,
}

impl Board {
    pub(super) fn read(&mut self, game: &Seen<'_>) {
        self.plays.clear();
        for turn in 1..=game.turns() {
            self.plays.extend(game.cards(turn).iter().map(|&card| (turn, card)));
        }
        let count = self.plays.len();
        self.masks.clear();
        self.masks.resize(count * count, 0);
        for link in game.links {
            let (one, other) = link.plays();
            self.masks[one * count + other] |= link.bit();
        }
    }

    fn between(&self, one: usize, other: usize) -> u8 {
        self.masks[one * self.plays.len() + other]
    }

    /// Ce qui lie `next` à chacun de ces plays, qui le précèdent ; `None` si rien ne le lie à aucun.
    pub(super) fn linked(&self, ranks: &[usize], next: usize) -> Option<[u8; LONGEST]> {
        let mut masks = [0; LONGEST];
        for (mask, &before) in masks.iter_mut().zip(ranks) {
            *mask = self.between(before, next);
        }

        (masks != [0; LONGEST]).then_some(masks)
    }
}

/// Ce que la recherche tient d'une partie à l'autre, pour ne pas le réallouer.
#[derive(Default)]
pub(super) struct Finder {
    board: Board,
    /// Les plays qui sont la racine d'une chaîne de la partie.
    roots: Vec<bool>,
    pub(super) found: Vec<Found>,
    /// Les racines que chaque chaîne a ouvertes dans la partie, une fois par carte, quelle que soit sa fois retenue.
    pub(super) opened: Vec<(Suite, u16)>,
}

impl Finder {
    /// Remplit [`Finder::found`], une ligne par chaîne, dans leur ordre. `among` borne la recherche à ces chaînes, dont chaque début
    /// doit être ; seule une recherche bornée remplit [`Finder::opened`].
    pub(super) fn find(&mut self, game: &Seen<'_>, among: Option<&HashSet<Suite, Hashing>>) {
        self.found.clear();
        self.opened.clear();
        if game.links.is_empty() {
            return;
        }
        self.board.read(game);
        let plays = &self.board.plays;
        self.roots.clear();
        self.roots.resize(plays.len(), false);
        for link in game.links {
            let (one, other) = link.plays();
            self.roots[one] |= plays[other].0 - plays[one].0 <= WIDEST;
        }
        let mut search = Search {
            game,
            among,
            board: &self.board,
            roots: &self.roots,
            found: &mut self.found,
            opened: &mut self.opened,
        };
        for (at, &(_, card)) in plays.iter().enumerate() {
            if self.roots[at] {
                search.after(&mut [at, 0, 0, 0], 1, Suite::starting(card));
            }
        }
        // À value égale, la fenêtre qui commence le plus tôt, puis la plus courte, puis les premiers plays.
        self.found
            .sort_unstable_by_key(|one| (one.suite, Reverse(one.value), one.from, one.to, one.ranks));
        self.found.dedup_by_key(|one| one.suite);
        self.opened.sort_unstable();
        self.opened.dedup();
    }
}

struct Search<'a> {
    game: &'a Seen<'a>,
    among: Option<&'a HashSet<Suite, Hashing>>,
    board: &'a Board,
    roots: &'a [bool],
    found: &'a mut Vec<Found>,
    opened: &'a mut Vec<(Suite, u16)>,
}

impl Search<'_> {
    /// Chaque play d'après le dernier de `ranks[..length]` qui prolonge cette chaîne.
    fn after(&mut self, ranks: &mut [usize; LONGEST], length: usize, suite: Suite) {
        let plays = &self.board.plays;
        let from = plays[ranks[0]].0;
        for (next, &(to, card)) in plays.iter().enumerate().skip(ranks[length - 1] + 1) {
            if to - from > WIDEST {
                return;
            }
            let Some(masks) = self.board.linked(&ranks[..length], next) else {
                continue;
            };
            let longer = suite.then(length, card, masks);
            if self.among.is_some_and(|among| !among.contains(&longer)) {
                continue;
            }
            self.found.push(Found {
                suite: longer,
                value: self.game.value(from, to),
                from,
                to,
                ranks: std::array::from_fn(|at| match at.cmp(&length) {
                    Ordering::Less => ranks[at] as u16,
                    Ordering::Equal => next as u16,
                    Ordering::Greater => 0,
                }),
            });
            ranks[length] = next;
            if self.among.is_some() {
                self.opens(&ranks[..=length], longer);
            }
            if length + 1 < LONGEST {
                self.after(ranks, length + 1, longer);
            }
        }
    }

    /// Les racines que ces plays ont ouvertes (`combos.md#ouvre`) : une carte que l'effet de l'un d'eux a mise en main, le dernier
    /// l'ayant fait ou déclenché, au plus tard à son tour ; jouée ensuite, trois tours après au plus, et liée à aucun d'eux.
    fn opens(&mut self, ranks: &[usize], suite: Suite) {
        let last = ranks[ranks.len() - 1];
        let plays = &self.board.plays;
        for one in self.game.brought {
            let play = usize::from(one.play);
            let (by, with) = (usize::from(one.by), one.with.map(usize::from));
            if self.roots[play]
                && play > last
                && ranks.contains(&by)
                && (by == last || with == Some(last))
                && usize::from(one.turn) <= plays[last].0
                && plays[play].0 - usize::from(one.turn) <= WIDEST
                && ranks.iter().all(|&rank| self.board.between(rank, play) == 0)
            {
                self.opened.push((suite, plays[play].1));
            }
        }
    }
}

impl Linked {
    /// Les deux plays, le premier joué d'abord.
    fn plays(self) -> (usize, usize) {
        (usize::from(self.from.min(self.to)), usize::from(self.from.max(self.to)))
    }

    /// Un bit par forme et par sens, dans l'ordre des formes.
    fn bit(self) -> u8 {
        1 << (2 * self.form as u8 + u8::from(self.from > self.to))
    }
}
