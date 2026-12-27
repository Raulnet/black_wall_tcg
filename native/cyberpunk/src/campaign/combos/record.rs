//! Ce qu'une position garde de chacune de ses parties en attendant le compte ([pourquoi](super#deux-temps)) : son rang, sa liste
//! adverse, son vainqueur et, pour chaque siège, l'avance, les mesures et les coups de chaque propre tour. Tout est à plat dans
//! trois tableaux : une partie y tient en 24 octets, plus 24 par tour et 2 par coup.

use super::Asked;
use crate::campaign::synthesis::Position;
use crate::count::{SeatPlays, ValueTurn};

/// Les parties d'une position contre une signature.
#[derive(Debug, Default)]
pub(in crate::campaign) struct Recorded {
    games: Vec<Game>,
    turns: Vec<Turn>,
    cards: Vec<u16>,
}

#[derive(Debug, Clone, Copy)]
struct Game {
    rank: usize,
    list: u16,
    winner: Option<u8>,
    /// Combien de tours chaque siège y a.
    turns: [u8; 2],
    /// Où commencent ses tours, ceux du siège 0 puis ceux du siège 1.
    at: u32,
}

#[derive(Debug, Clone, Copy)]
struct Turn {
    lead: i32,
    measures: [i32; 4],
    /// Où finissent ses coups ; ils commencent où finissent ceux du tour d'avant.
    end: u32,
}

/// Une partie qui vient d'être jouée, telle que la campagne la connaît.
#[derive(Debug)]
pub(in crate::campaign) struct Ended<'a> {
    pub(in crate::campaign) rank: usize,
    pub(in crate::campaign) list: usize,
    pub(in crate::campaign) winner: Option<u8>,
    /// La position du deck étudié, donc du siège 0.
    pub(in crate::campaign) position: Position,
    pub(in crate::campaign) turns: &'a [SeatPlays; 2],
}

/// Une partie vue d'un siège.
pub(super) struct Seen<'a> {
    pub(super) rank: usize,
    pub(super) list: u16,
    pub(super) won: bool,
    /// S'il joue premier.
    pub(super) first: bool,
    own: &'a [Turn],
    rival: &'a [Turn],
    cards: &'a [u16],
    /// Où commencent les coups de son premier tour.
    start: usize,
}

fn narrow<T: TryFrom<i64>>(value: i64) -> T {
    // Un relevé de plusieurs milliards serait un défaut du moteur : la campagne s'arrête plutôt que d'en perdre un morceau.
    T::try_from(value).unwrap_or_else(|_| panic!("un relevé de {value} dans une partie"))
}

impl Recorded {
    pub(in crate::campaign) fn take_in(&mut self, asked: &Asked, game: &Ended<'_>) {
        let at = narrow(self.turns.len() as i64);
        let positions = match game.position {
            Position::First => [Position::First, Position::Second],
            Position::Second => [Position::Second, Position::First],
        };
        for (turns, position) in game.turns.iter().zip(positions) {
            for (index, turn) in turns.iter().enumerate() {
                self.cards.extend(&turn.cards);
                let reading: &ValueTurn = &turn.reading;
                self.turns.push(Turn {
                    lead: narrow(asked.lead(reading, position, index as i64 + 1)),
                    measures: turn.measures.map(narrow),
                    end: narrow(self.cards.len() as i64),
                });
            }
        }
        self.games.push(Game {
            rank: game.rank,
            list: narrow(game.list as i64),
            winner: game.winner,
            turns: [0, 1].map(|seat: usize| narrow(game.turns[seat].len() as i64)),
            at,
        });
    }

    /// Ajoute les parties d'un autre fil à la suite.
    pub(in crate::campaign) fn add(&mut self, other: Recorded) {
        let (turns, cards) = (self.turns.len() as i64, self.cards.len() as i64);
        self.games.extend(other.games.into_iter().map(|game| Game {
            at: narrow(i64::from(game.at) + turns),
            ..game
        }));
        self.turns.extend(other.turns.into_iter().map(|turn| Turn {
            end: narrow(i64::from(turn.end) + cards),
            ..turn
        }));
        self.cards.extend(other.cards);
    }

    pub(super) fn len(&self) -> usize {
        self.games.len()
    }

    /// La partie de ce numéro, vue de `seat` ; `position` est celle du deck étudié.
    pub(super) fn seen(&self, number: usize, seat: usize, position: Position) -> Seen<'_> {
        let game = &self.games[number];
        let at = game.at as usize;
        let [zero, one] = game.turns.map(usize::from);
        let turns = [&self.turns[at..at + zero], &self.turns[at + zero..at + zero + one]];
        let begins = at + if seat == 0 { 0 } else { zero };

        Seen {
            rank: game.rank,
            list: game.list,
            won: game.winner == Some(seat as u8),
            first: (position == Position::First) == (seat == 0),
            own: turns[seat],
            rival: turns[1 - seat],
            cards: &self.cards,
            start: begins
                .checked_sub(1)
                .map_or(0, |before| self.turns[before].end as usize),
        }
    }
}

impl Seen<'_> {
    /// Combien de propres tours il a joués.
    pub(super) fn turns(&self) -> usize {
        self.own.len()
    }

    /// Les coups de son tour `turn`, compté de 1.
    pub(super) fn cards(&self, turn: usize) -> &[u16] {
        let start = if turn == 1 {
            self.start
        } else {
            self.own[turn - 2].end as usize
        };

        &self.cards[start..self.own[turn - 1].end as usize]
    }

    /// La value de la fenêtre des tours `from` à `to` (`combos.md#moments`) : l'adversaire est relevé après sa réponse, et sa
    /// dernière avance connue vaut pour les tours qu'il n'a pas joués.
    pub(super) fn value(&self, from: usize, to: usize) -> i64 {
        let lead = |turns: &[Turn], turn: usize| {
            let read = turn.min(turns.len());
            read.checked_sub(1).map_or(0, |at| i64::from(turns[at].lead))
        };
        let shift = usize::from(!self.first);
        let own = lead(self.own, to) - lead(self.own, from - 1);

        own - (lead(self.rival, to + shift) - lead(self.rival, from - 1 + shift))
    }

    /// Ses quatre mesures sur cette fenêtre, tours sautés compris.
    pub(super) fn measures(&self, from: usize, to: usize) -> [i64; 4] {
        let mut sums = [0; 4];
        for turn in &self.own[from - 1..to] {
            for (sum, measure) in sums.iter_mut().zip(turn.measures) {
                *sum += i64::from(measure);
            }
        }

        sums
    }
}
