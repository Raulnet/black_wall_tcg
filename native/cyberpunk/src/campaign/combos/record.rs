//! Ce qu'une position garde de chacune de ses parties en attendant le compte ([pourquoi](super#deux-temps)) : son rang, sa liste
//! adverse, son vainqueur et, pour chaque siège, l'avance, les mesures et les plays de chaque propre tour, les liens faits à temps
//! (`combos.md#grace-a-elle`) et les cartes mises en main. Tout est à plat dans cinq tableaux : une partie y tient en 40 octets, plus
//! 28 par tour, 2 par play, 6 par lien et 10 par carte mise en main. Les actes des counters, demandés, ont leurs trois tableaux à
//! eux ([`Counted`]) : 24 octets par partie, 2 par play et 30 par acte de plus. Le contre, demandé, y ajoute 8 octets par play et par
//! {Blocker} utilisé. Le nombre d'Units et les vols possibles, demandés, tiennent en 4 octets par tour, à part ; ce dont l'avance est
//! faite, demandé, en 8.

use std::ops::Range;

use super::Asked;
use crate::campaign::synthesis::Position;
use crate::count::{Acted, Fielded, Form, Link, Reply, SeatPlays, ValueTurn};

/// Les parties d'une position contre une signature.
#[derive(Debug, Default)]
pub(in crate::campaign) struct Recorded {
    games: Vec<Game>,
    turns: Vec<Turn>,
    /// Pour chacun de ces tours, combien d'Units pouvaient attaquer et combien de Gigs voler ; vide quand ce n'est pas demandé.
    fielded: Vec<[u16; 2]>,
    /// Et ce dont son avance est faite : €$, cartes, Gigs et Power au-dessus de la règle ; vide de même.
    above: Vec<[i16; 4]>,
    cards: Vec<u16>,
    links: Vec<Linked>,
    brought: Vec<Fetched>,
    counted: Counted,
}

/// Ce que les cartes de chaque partie ont pris à l'adversaire ; vide quand les counters ne sont pas demandés.
#[derive(Debug, Default)]
struct Counted {
    /// Où finissent les actes de chaque siège, ses plays, puis ce que lit le contre, une ligne par partie.
    ends: Vec<[[u32; 2]; 3]>,
    acts: Vec<Acted>,
    /// Pour chaque play, celui où la même carte est entrée en jeu.
    bodies: Vec<u16>,
    /// Vide quand le contre n'est pas demandé.
    replies: Vec<Reply>,
}

/// Ce que les cartes d'un siège ont pris à l'autre dans une partie, et quand elles ont été jouées.
#[derive(Debug, Clone, Copy, Default)]
pub(super) struct Taken<'a> {
    pub(super) acts: &'a [Acted],
    /// Pour chacun de ses plays, celui où la même carte est entrée en jeu.
    pub(super) bodies: &'a [u16],
    pub(super) replies: &'a [Reply],
}

#[derive(Debug, Clone, Copy)]
struct Game {
    rank: usize,
    list: u16,
    winner: Option<u8>,
    /// Le siège dont la fin de la partie a coupé le dernier tour.
    cut: Option<u8>,
    /// Combien de tours chaque siège y a.
    turns: [u8; 2],
    /// Où commencent ses tours, ceux du siège 0 puis ceux du siège 1.
    at: u32,
    /// Où finissent les liens de chaque siège, et ses cartes mises en main ; ils commencent où finissent ceux d'avant.
    links: [u32; 2],
    brought: [u32; 2],
}

/// Un lien fait au plus tard au tour de la seconde carte, chacune par le rang de son play dans la partie.
#[derive(Debug, Clone, Copy)]
pub(super) struct Linked {
    pub(super) from: u16,
    pub(super) to: u16,
    pub(super) form: Form,
}

/// Une carte mise en main au tour `turn`, par qui et grâce à qui, puis jouée.
#[derive(Debug, Clone, Copy)]
pub(super) struct Fetched {
    pub(super) play: u16,
    pub(super) by: u16,
    pub(super) with: Option<u16>,
    pub(super) turn: u16,
}

#[derive(Debug, Clone, Copy)]
struct Turn {
    lead: i32,
    measures: [i32; 4],
    /// Où finissent ses plays ; ils commencent où finissent ceux du tour d'avant.
    end: u32,
    /// Combien de ses premiers plays l'ont été pendant le tour adverse d'avant.
    ahead: u8,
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
    /// Les deux nombres du field, à chacun de leurs tours ; vides quand ce n'est pas demandé.
    fielded: [&'a [[u16; 2]]; 2],
    /// Ce dont leur avance est faite, de même.
    above: [&'a [[i16; 4]]; 2],
    /// La partie a fini pendant son dernier tour.
    cut: bool,
    cards: &'a [u16],
    pub(super) links: &'a [Linked],
    pub(super) brought: &'a [Fetched],
    pub(super) taken: Taken<'a>,
    /// La même chose de l'adversaire.
    pub(super) against: Taken<'a>,
    /// Où commencent les plays de son premier tour.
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
        let (mut links, mut brought) = ([0; 2], [0; 2]);
        for (seat, (plays, position)) in game.turns.iter().zip(positions).enumerate() {
            let first = self.cards.len();
            let before = self.turns.len();
            for (index, turn) in plays.turns.iter().enumerate() {
                self.cards.extend(&turn.cards);
                let reading: &ValueTurn = &turn.reading;
                let (lead, above) = asked.lead(reading, position, index as i64 + 1);
                self.turns.push(Turn {
                    lead: narrow(lead),
                    measures: turn.measures.map(narrow),
                    end: narrow(self.cards.len() as i64),
                    ahead: narrow(turn.ahead as i64),
                });
                if asked.units {
                    let Fielded {
                        attack_units,
                        possible_steals,
                    } = reading.field.unwrap_or_default();
                    self.fielded.push([attack_units.sum, possible_steals.sum].map(narrow));
                }
                if asked.gains {
                    self.above.push(above.map(narrow));
                }
            }
            // Le tour d'un play : le premier qui finit après lui.
            let turns = &self.turns[before..];
            let turn_of = |play: u16| 1 + turns.partition_point(|turn| turn.end as usize <= first + usize::from(play));
            let timely = |link: &&Link| usize::from(link.turn) == turn_of(link.from.max(link.to));
            self.links
                .extend(plays.links.links.iter().filter(timely).map(|link| Linked {
                    from: link.from,
                    to: link.to,
                    form: link.form,
                }));
            self.brought.extend(plays.links.brought.iter().map(|one| Fetched {
                play: one.play,
                by: one.by,
                with: one.with,
                turn: one.turn,
            }));
            links[seat] = narrow(self.links.len() as i64);
            brought[seat] = narrow(self.brought.len() as i64);
        }
        if asked.counters.is_some() {
            self.counted.take_in(game.turns, asked.rival_plays);
        }
        self.games.push(Game {
            rank: game.rank,
            list: narrow(game.list as i64),
            winner: game.winner,
            cut: game.turns.iter().position(|plays| plays.cut).map(|seat| seat as u8),
            turns: [0, 1].map(|seat: usize| narrow(game.turns[seat].turns.len() as i64)),
            at,
            links,
            brought,
        });
    }

    /// Ajoute les parties d'un autre fil à la suite.
    pub(in crate::campaign) fn add(&mut self, other: Recorded) {
        let (turns, cards) = (self.turns.len() as i64, self.cards.len() as i64);
        let (links, brought) = (self.links.len() as i64, self.brought.len() as i64);
        self.games.extend(other.games.into_iter().map(|game| Game {
            at: narrow(i64::from(game.at) + turns),
            links: game.links.map(|end| narrow(i64::from(end) + links)),
            brought: game.brought.map(|end| narrow(i64::from(end) + brought)),
            ..game
        }));
        self.turns.extend(other.turns.into_iter().map(|turn| Turn {
            end: narrow(i64::from(turn.end) + cards),
            ..turn
        }));
        self.fielded.extend(other.fielded);
        self.above.extend(other.above);
        self.cards.extend(other.cards);
        self.links.extend(other.links);
        self.brought.extend(other.brought);
        self.counted.add(other.counted);
    }

    pub(super) fn len(&self) -> usize {
        self.games.len()
    }

    /// La partie de ce numéro, vue de `seat` ; `position` est celle du deck étudié.
    pub(super) fn seen(&self, number: usize, seat: usize, position: Position) -> Seen<'_> {
        let game = &self.games[number];
        let at = game.at as usize;
        let [zero, one] = game.turns.map(usize::from);
        let spans = [at..at + zero, at + zero..at + zero + one];
        let turns = spans.clone().map(|span| &self.turns[span]);
        let fielded = spans.clone().map(|span| self.fielded.get(span).unwrap_or_default());
        let above = spans.map(|span| self.above.get(span).unwrap_or_default());
        // Ce qui finit à `ends[seat]` commence où finit le siège d'avant, celui de la partie d'avant pour le siège 0.
        let span = |of: fn(&Game) -> [u32; 2]| ends(number, seat, |number| of(&self.games[number]));
        let begins = at + if seat == 0 { 0 } else { zero };

        Seen {
            rank: game.rank,
            list: game.list,
            won: game.winner == Some(seat as u8),
            first: (position == Position::First) == (seat == 0),
            own: turns[seat],
            rival: turns[1 - seat],
            fielded: [fielded[seat], fielded[1 - seat]],
            above: [above[seat], above[1 - seat]],
            cut: game.cut == Some(seat as u8),
            cards: &self.cards,
            links: &self.links[span(|game| game.links)],
            brought: &self.brought[span(|game| game.brought)],
            taken: self.counted.seen(number, seat),
            against: self.counted.seen(number, 1 - seat),
            start: begins
                .checked_sub(1)
                .map_or(0, |before| self.turns[before].end as usize),
        }
    }
}

/// Ce qui est à `seat` dans la partie `number`, `of` disant où chaque partie finit.
fn ends(number: usize, seat: usize, of: impl Fn(usize) -> [u32; 2]) -> Range<usize> {
    let start = if seat == 1 {
        of(number)[0]
    } else {
        number.checked_sub(1).map_or(0, |before| of(before)[1])
    };

    start as usize..of(number)[seat] as usize
}

impl Counted {
    fn take_in(&mut self, turns: &[SeatPlays; 2], replies: bool) {
        let ends = [0, 1].map(|seat: usize| {
            let acts = &turns[seat].acts;
            self.acts.extend(&acts.acts);
            self.bodies.extend(&acts.bodies);
            if replies {
                self.replies.extend(&acts.replies);
            }

            self.lengths().map(|end| narrow(end as i64))
        });
        self.ends.push([0, 1, 2].map(|of| ends.map(|end| end[of])));
    }

    fn add(&mut self, other: Counted) {
        let before = self.lengths();
        self.ends.extend(other.ends.into_iter().map(|ends| {
            let mut before = before.into_iter();
            ends.map(|ends| {
                let before = before.next().unwrap_or_default() as i64;
                ends.map(|end| narrow(i64::from(end) + before))
            })
        }));
        self.acts.extend(other.acts);
        self.bodies.extend(other.bodies);
        self.replies.extend(other.replies);
    }

    fn lengths(&self) -> [usize; 3] {
        [self.acts.len(), self.bodies.len(), self.replies.len()]
    }

    fn seen(&self, number: usize, seat: usize) -> Taken<'_> {
        if self.ends.is_empty() {
            return Taken::default();
        }
        let span = |of: usize| ends(number, seat, |number| self.ends[number][of]);

        Taken {
            acts: &self.acts[span(0)],
            bodies: &self.bodies[span(1)],
            replies: &self.replies[span(2)],
        }
    }
}

impl Seen<'_> {
    /// Combien de propres tours il a joués.
    pub(super) fn turns(&self) -> usize {
        self.own.len()
    }

    /// Les plays de son tour `turn`, compté de 1.
    pub(super) fn cards(&self, turn: usize) -> &[u16] {
        let start = if turn == 1 {
            self.start
        } else {
            self.own[turn - 2].end as usize
        };

        &self.cards[start..self.own[turn - 1].end as usize]
    }

    /// Combien des premiers plays de son tour `turn` l'ont été pendant le tour adverse d'avant.
    pub(super) fn ahead(&self, turn: usize) -> usize {
        usize::from(self.own[turn - 1].ahead)
    }

    /// Si son tour `turn` a eu lieu jusqu'au bout : la partie continuait quand il a fini.
    pub(super) fn finished(&self, turn: usize) -> bool {
        turn < self.own.len() || (turn == self.own.len() && !self.cut)
    }

    /// La value de la fenêtre des tours `from` à `to` (`combos.md#moments`) : l'adversaire est relevé après sa réponse, et sa
    /// dernière avance connue vaut pour les tours qu'il n'a pas joués.
    pub(super) fn value(&self, from: usize, to: usize) -> i64 {
        let [own, rival] = self.gains(from, to, [self.own, self.rival], |turn| i64::from(turn.lead));

        own - rival
    }

    /// Ce que son field y gagne et ce qu'y gagne celui de l'adversaire, aux moments de [`Seen::value`] : Units qui peuvent attaquer, puis
    /// vols possibles (`combos.md#units`).
    pub(super) fn fielded(&self, from: usize, to: usize) -> [[i64; 2]; 2] {
        [0, 1].map(|of: usize| self.gains(from, to, self.fielded, |read| i64::from(read[of])))
    }

    /// Ce que chaque joueur y gagne de chacun des quatre relevés dont la value est faite, aux mêmes moments (`combos.md#gains`) : pesés
    /// par leurs points, ils la redonnent.
    pub(super) fn gained(&self, from: usize, to: usize) -> [[i64; 2]; 4] {
        [0, 1, 2, 3].map(|of: usize| self.gains(from, to, self.above, |read| i64::from(read[of])))
    }

    /// Le gain de chaque joueur, le sien puis celui de l'adversaire, sur cette fenêtre.
    fn gains<T>(&self, from: usize, to: usize, turns: [&[T]; 2], read: impl Fn(&T) -> i64) -> [i64; 2] {
        let known = |turns: &[T], turn: usize| turn.min(turns.len()).checked_sub(1).map_or(0, |at| read(&turns[at]));
        let shift = usize::from(!self.first);
        let [own, rival] = turns;

        [
            known(own, to) - known(own, from - 1),
            known(rival, to + shift) - known(rival, from - 1 + shift),
        ]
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
