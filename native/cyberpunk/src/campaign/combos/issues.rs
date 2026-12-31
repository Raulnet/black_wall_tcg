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
use super::replies::{Interval, Replies};
use super::suites::{self, Board, Hashing, LONGEST, Suite};
use crate::count::{Measure, WIDEST, catalogue};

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
    interrupted: Unfollowed,
    game_over: Unfollowed,
}

/// `interrupted` et `gameOver`, toujours écrites.
#[derive(Debug, Default, Serialize)]
struct Unfollowed {
    #[serde(flatten)]
    games: Games,
    /// Non demandé, sa clef n'est pas écrite ; comme celle d'une branche.
    #[serde(skip_serializing_if = "Option::is_none")]
    counter: Option<Replies>,
}

#[derive(Debug, Clone, Copy, Default, Serialize)]
pub(super) struct Games {
    games: i64,
    wins: i64,
}

/// Des parties, et la value de la branche suivie.
#[derive(Debug, Clone, Copy, Default, Serialize)]
pub(super) struct Valued {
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
    counter: Option<Replies>,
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
    counter: Option<&'a Replies>,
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
    /// Ce que l'adversaire a joué se lit dans cet intervalle : celui de la fois lue. Aucun, le début n'a pas été joué.
    read: Option<Interval>,
    /// À sa première fois tout court, la fenêtre s'est fermée avant la fin de la partie.
    closed: bool,
    /// À sa première fois suivie.
    next: Option<Next>,
    /// Toutes les branches jouées, à toutes ses fois.
    branches: BTreeSet<Suite>,
}

/// Les issues des débuts de ces chaînes, dans l'ordre des débuts ; `written` porte aussi ceux d'au moins deux cartes. `rival_plays` :
/// avec [le contre](super::replies) de chacune.
pub(super) fn count<'a>(
    written: impl Iterator<Item = Suite>,
    games: impl Iterator<Item = Seen<'a>>,
    rival_plays: bool,
) -> Vec<Start> {
    let starts: BTreeSet<Suite> = written.filter_map(Suite::start).collect();
    let at: HashMap<Suite, usize, Hashing> = starts.iter().enumerate().map(|(at, &start)| (start, at)).collect();
    let mut rows: Vec<Start> = starts.into_iter().map(|start| Start::of(start, rival_plays)).collect();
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
        for (row, met) in rows.iter_mut().zip(&mut met) {
            let met = std::mem::take(met);
            if let Some(read) = met.read {
                row.take_in(met, read, &game);
            }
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
        let after = ranks[length - 1];
        if self.met[start].read.is_none() {
            self.met[start].read = Some(Interval::closed(after, from + WIDEST));
            self.met[start].closed = game.finished(from + WIDEST);
        }
        for (next, &(to, card)) in board.plays.iter().enumerate().skip(after + 1) {
            if to - from > WIDEST {
                return;
            }
            let Some(masks) = board.linked(&ranks[..length], next) else {
                continue;
            };
            let branch = suite.then(length, card, masks);
            let met = &mut self.met[start];
            met.branches.insert(branch);
            if met.next.is_none() {
                met.read = Some(Interval::until(after, next, from + WIDEST));
                met.next = Some(Next {
                    branch,
                    value: game.value(from, to),
                    rival: board.plays[..next].iter().rev().take_while(|play| play.0 == to).count() < game.ahead(to),
                });
            }
            if let Some(&longer) = self.at.get(&branch) {
                ranks[length] = next;
                self.met(ranks, length + 1, branch, longer);
            }
        }
    }
}

impl Start {
    fn of(cards: Suite, rival_plays: bool) -> Start {
        let unfollowed = || Unfollowed {
            games: Games::default(),
            counter: rival_plays.then(Replies::default),
        };

        Start {
            cards,
            links: cards.links(),
            games: Games::default(),
            followed: BTreeMap::new(),
            interrupted: unfollowed(),
            game_over: unfollowed(),
        }
    }

    fn take_in(&mut self, met: Met, read: Interval, game: &Seen<'_>) {
        let won = game.won;
        // Demandé, il est sur les issues dès l'origine.
        let asked = self.interrupted.counter.is_some();
        self.games.add(won);
        let Some(next) = met.next else {
            let issue = if met.closed {
                &mut self.interrupted
            } else {
                &mut self.game_over
            };
            if let Some(counter) = &mut issue.counter {
                counter.take_in(&game.against, read);
            }
            return issue.games.add(won);
        };
        let followed = self.followed.entry(next.branch).or_default();
        followed.split.add(&next, won);
        if asked {
            let counter = followed.counter.get_or_insert_default();
            counter.take_in(&game.against, read);
        }
        for branch in met.branches.into_iter().filter(|&branch| branch != next.branch) {
            followed.then.entry(branch).or_default().add(&next, won);
        }
    }
}

impl Games {
    pub(super) fn add(&mut self, won: bool) {
        self.games += 1;
        self.wins += i64::from(won);
    }
}

impl Valued {
    pub(super) fn add(&mut self, value: i64, won: bool) {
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
    fn of(suite: Suite, split: &'a Split) -> Branch<'a> {
        let last = suite.length() - 1;
        let card = suite.cards().last().expect("une branche a deux cartes au moins");
        let mut links = suite.links();
        links.retain(|link| link.touches(last));

        Branch {
            card: catalogue()[usize::from(card)],
            links,
            split,
            counter: None,
            then: None,
        }
    }
}

fn slugs<S: Serializer>(suite: &Suite, serializer: S) -> Result<S::Ok, S::Error> {
    serializer.collect_seq(suite.cards().map(|card| catalogue()[usize::from(card)]))
}

fn followed<S: Serializer>(followed: &BTreeMap<Suite, Followed>, serializer: S) -> Result<S::Ok, S::Error> {
    serializer.collect_seq(followed.iter().map(|(&branch, one)| {
        let then = one.then.iter().map(|(&other, split)| Branch::of(other, split));

        Branch {
            counter: one.counter.as_ref(),
            then: Some(then.collect()),
            ..Branch::of(branch, &one.split)
        }
    }))
}
