//! Les issues des débuts d'un siège (cyberpunk E17/2.1, `document/engine/combos.md#issues`) : ce que chaque début d'une chaîne écrite, la
//! racine seule comprise, est devenu dans chaque partie qui l'a joué. Il est suivi d'une carte liée à une des siennes, interrompu, ou
//! fini avec la partie.
//!
//! <a id="memoire"></a>
//! **Rien n'est tenu par partie** : chaque partie s'ajoute à la ligne de ses débuts et s'oublie. Ce qui grandit est le nombre de
//! branches différentes d'un début, et de couples de ses branches jouées dans une même partie ([`Followed::then`]).

use std::collections::{BTreeMap, BTreeSet, HashMap};

use serde::{Serialize, Serializer};

use super::record::Seen;
use super::suites::{self, Board, Hashing, LONGEST, Suite, WIDEST};
use crate::count::{Measure, catalogue};

/// `starts[]`.
#[derive(Debug, Serialize)]
#[serde(rename_all = "camelCase")]
pub(super) struct Start {
    #[serde(serialize_with = "slugs")]
    cards: Suite,
    links: Vec<suites::Row>,
    #[serde(flatten)]
    games: Games,
    /// Par branche : la carte qui suit et ce qui la lie, dans l'ordre des chaînes.
    #[serde(serialize_with = "followed")]
    followed: BTreeMap<Suite, Followed>,
    interrupted: Games,
    game_over: Games,
}

#[derive(Debug, Clone, Copy, Default, Serialize)]
struct Games {
    games: i64,
    wins: i64,
}

/// Des parties, et la value de la branche suivie.
#[derive(Debug, Clone, Copy, Default, Serialize)]
struct Valued {
    #[serde(flatten)]
    games: Games,
    value: Measure,
}

/// Les parties d'une branche, et celles d'entre elles où la carte qui suit a été jouée pendant le tour adverse.
#[derive(Debug, Clone, Copy, Default, Serialize)]
#[serde(rename_all = "camelCase")]
struct Split {
    #[serde(flatten)]
    all: Valued,
    /// Aucune, la clef n'est pas écrite.
    #[serde(skip_serializing_if = "Valued::is_empty")]
    rival_turn: Valued,
}

#[derive(Debug, Default)]
struct Followed {
    split: Split,
    /// Les mêmes parties, par autre branche du début qu'elles ont aussi jouée : à quelque fois du début que ce soit, pour que la
    /// chaîne de cette branche ait dans `suites` ses propres parties et celles d'ici.
    then: BTreeMap<Suite, Split>,
}

/// `followed[]` et `then[]` : la branche dite sans répéter son début.
#[derive(Serialize)]
struct Branch<'a> {
    card: &'static str,
    links: Vec<suites::Row>,
    #[serde(flatten)]
    split: &'a Split,
    #[serde(skip_serializing_if = "Option::is_none")]
    then: Option<Vec<Branch<'a>>>,
}

/// La carte qui a suivi un début, à la fois lue.
#[derive(Debug, Clone, Copy)]
struct Next {
    branch: Suite,
    value: i64,
    rival: bool,
}

/// Ce qu'une partie dit d'un début.
#[derive(Debug, Default)]
struct Met {
    played: bool,
    /// À sa première fois tout court, la fenêtre s'est fermée avant la fin de la partie.
    closed: bool,
    /// À sa première fois suivie.
    next: Option<Next>,
    /// Toutes les branches jouées, à toutes ses fois.
    branches: BTreeSet<Suite>,
}

/// Les issues des débuts de ces chaînes, dans l'ordre des débuts ; `written` porte aussi ceux d'au moins deux cartes.
pub(super) fn count<'a>(written: impl Iterator<Item = Suite>, games: impl Iterator<Item = Seen<'a>>) -> Vec<Start> {
    let starts: BTreeSet<Suite> = written.filter_map(Suite::start).collect();
    let at: HashMap<Suite, usize, Hashing> = starts.iter().enumerate().map(|(at, &start)| (start, at)).collect();
    let mut rows: Vec<Start> = starts.into_iter().map(Start::of).collect();
    let mut met: Vec<Met> = rows.iter().map(|_| Met::default()).collect();
    let mut board = Board::default();
    for game in games {
        board.read(&game);
        let mut reading = Reading {
            game: &game,
            board: &board,
            at: &at,
            met: &mut met,
        };
        for (rank, &(_, card)) in board.plays.iter().enumerate() {
            let root = Suite::starting(card);
            if let Some(&start) = at.get(&root) {
                reading.met(&mut [rank, 0, 0, 0], 1, root, start);
            }
        }
        for (row, met) in rows.iter_mut().zip(&mut met).filter(|(_, met)| met.played) {
            row.take_in(std::mem::take(met), game.won);
        }
    }

    rows
}

struct Reading<'a> {
    game: &'a Seen<'a>,
    board: &'a Board,
    at: &'a HashMap<Suite, usize, Hashing>,
    met: &'a mut [Met],
}

impl Reading<'_> {
    /// Une fois du début `suite`, le numéro `start`. Ses fois arrivent dans l'ordre de `combos.md#fois-suivie` : la place de leur
    /// première carte, puis de la deuxième, puis de la troisième.
    fn met(&mut self, ranks: &mut [usize; LONGEST], length: usize, suite: Suite, start: usize) {
        let (board, game) = (self.board, self.game);
        let from = board.plays[ranks[0]].0;
        if !self.met[start].played {
            self.met[start].played = true;
            self.met[start].closed = game.finished(from + WIDEST);
        }
        for (next, &(to, card)) in board.plays.iter().enumerate().skip(ranks[length - 1] + 1) {
            if to - from > WIDEST {
                return;
            }
            let Some(masks) = board.linked(&ranks[..length], next) else {
                continue;
            };
            let branch = suite.then(length, card, masks);
            let met = &mut self.met[start];
            met.branches.insert(branch);
            met.next.get_or_insert_with(|| Next {
                branch,
                value: game.value(from, to),
                rival: board.plays[..next].iter().rev().take_while(|play| play.0 == to).count() < game.ahead(to),
            });
            if let Some(&longer) = self.at.get(&branch) {
                ranks[length] = next;
                self.met(ranks, length + 1, branch, longer);
            }
        }
    }
}

impl Start {
    fn of(cards: Suite) -> Start {
        Start {
            cards,
            links: cards.links(),
            games: Games::default(),
            followed: BTreeMap::new(),
            interrupted: Games::default(),
            game_over: Games::default(),
        }
    }

    fn take_in(&mut self, met: Met, won: bool) {
        self.games.add(won);
        let Some(next) = met.next else {
            let issue = if met.closed {
                &mut self.interrupted
            } else {
                &mut self.game_over
            };
            return issue.add(won);
        };
        let followed = self.followed.entry(next.branch).or_default();
        followed.split.add(&next, won);
        for branch in met.branches.into_iter().filter(|&branch| branch != next.branch) {
            followed.then.entry(branch).or_default().add(&next, won);
        }
    }
}

impl Games {
    fn add(&mut self, won: bool) {
        self.games += 1;
        self.wins += i64::from(won);
    }
}

impl Valued {
    fn add(&mut self, value: i64, won: bool) {
        self.games.add(won);
        self.value.add(Measure::of(value, won));
    }

    fn is_empty(&self) -> bool {
        self.games.games == 0
    }
}

impl Split {
    fn add(&mut self, next: &Next, won: bool) {
        self.all.add(next.value, won);
        if next.rival {
            self.rival_turn.add(next.value, won);
        }
    }
}

impl<'a> Branch<'a> {
    fn of(suite: Suite, split: &'a Split, then: Option<Vec<Branch<'a>>>) -> Branch<'a> {
        let last = suite.length() - 1;
        let card = suite.cards().last().expect("une branche a deux cartes au moins");
        let mut links = suite.links();
        links.retain(|link| link.touches(last));

        Branch {
            card: catalogue()[usize::from(card)],
            links,
            split,
            then,
        }
    }
}

fn slugs<S: Serializer>(suite: &Suite, serializer: S) -> Result<S::Ok, S::Error> {
    serializer.collect_seq(suite.cards().map(|card| catalogue()[usize::from(card)]))
}

fn followed<S: Serializer>(followed: &BTreeMap<Suite, Followed>, serializer: S) -> Result<S::Ok, S::Error> {
    serializer.collect_seq(followed.iter().map(|(&branch, one)| {
        let then = one.then.iter().map(|(&other, split)| Branch::of(other, split, None));

        Branch::of(branch, &one.split, Some(then.collect()))
    }))
}
