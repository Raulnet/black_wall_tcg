//! Le parcours d'un siège (cyberpunk E18/2.1, `document/playbook/README.md#parcours`) : la suite des [plays nommés](super::named) qu'il a
//! joués dans une partie, chacun lu comme un PAS, un pool de cartes et une intention.
//!
//! <a id="deux-temps"></a>
//! **Reconnaître d'abord, compter ensuite** : les pas de chaque partie se lisent une fois et se gardent, quatre octets chacun ; un premier
//! passage additionne les parties et la value de chaque parcours et de chacun de ses débuts, la coupe garde les `limit` plus joués, et un
//! second ne compte que ceux-là.
//!
//! Demandée, [la suite d'un BREAK](super::after) relit les cartes de chaque partie au second passage : elle en veut les rangs, et toutes les
//! fois où un play nommé a été joué, que rien ne garde d'un passage à l'autre.
//!
//! **La coupe garde les débuts sans les chercher** : un début est au moins aussi joué que ses suites, et plus court qu'elles.

use std::cmp::Reverse;
use std::collections::{BTreeMap, BTreeSet, HashMap, HashSet};

use serde::{Serialize, Serializer};

use super::after::{After, Break, Replay};
use super::count::{example, number};
use super::issues::{Games, Valued};
use super::named::{Intention, Named};
use super::record::Seen;
use super::suites::{Board, Hashing, LONGEST, Suite};
use crate::count::{Measure, WIDEST, catalogue};

/// Ce que les plays nommés donnent à reconnaître.
#[derive(Debug, Clone)]
pub(super) struct Steps {
    /// Combien de plays sont nommés.
    named: usize,
    /// Les pas différents, dans l'ordre des lignes : le pool carte par carte, le plus court d'abord, puis l'intention. Le numéro d'un pas
    /// est donc son rang, et deux parcours se rangent par leurs numéros.
    steps: Vec<Step>,
    /// Le pas de chaque play.
    plays: HashMap<Suite, u16, Hashing>,
    /// Les plays et chacun de leurs débuts, la première carte seule comprise : ce que la recherche a le droit de suivre.
    among: HashSet<Suite, Hashing>,
}

/// Un pas.
#[derive(Debug, Clone, PartialEq, Eq, PartialOrd, Ord, Serialize)]
pub(super) struct Step {
    #[serde(serialize_with = "slugs")]
    pool: Vec<u16>,
    intention: Option<Intention>,
}

/// `journeys`.
#[derive(Debug, Serialize)]
pub(super) struct Journeys {
    named: usize,
    /// Les parties où aucun play nommé n'a été reconnu.
    none: Games,
    rows: Vec<Row>,
    others: Vec<Others>,
}

/// `rows[]` : un parcours, ou un début de parcours.
#[derive(Debug, Serialize)]
#[serde(rename_all = "camelCase")]
struct Row {
    steps: Vec<Started>,
    #[serde(flatten)]
    games: Games,
    value: Measure,
    gap: Measure,
    #[serde(serialize_with = "number")]
    opponent_lists: BTreeSet<u16>,
    examples: Vec<usize>,
    /// Par numéro du pas qui suit.
    #[serde(serialize_with = "followed")]
    followed: BTreeMap<u16, Followed>,
    interrupted: Interrupted,
    game_over: Games,
}

/// `rows[].interrupted`.
#[derive(Debug, Default, Serialize)]
struct Interrupted {
    #[serde(flatten)]
    games: Games,
    /// Non demandée, ou sans partie, sa clef n'est pas écrite.
    #[serde(skip_serializing_if = "Option::is_none")]
    after: Option<After>,
}

/// `rows[].steps[]`.
#[derive(Debug, Serialize)]
#[serde(rename_all = "camelCase")]
struct Started {
    #[serde(flatten)]
    step: Step,
    start_turn: Measure,
}

/// `rows[].followed[]`.
#[derive(Debug, Serialize)]
struct Followed {
    #[serde(flatten)]
    step: Step,
    #[serde(flatten)]
    valued: Valued,
}

/// `others[]` : ce qui a été joué et n'est pas écrit, par nombre de pas.
#[derive(Debug, Serialize)]
struct Others {
    length: usize,
    distinct: i64,
    plays: i64,
    value: i64,
}

/// Un pas d'une partie : son numéro, le tour de sa première carte et son dernier tour.
#[derive(Debug, Clone, Copy)]
struct Time {
    step: u16,
    from: u8,
    to: u8,
}

/// Une fois où un play nommé a été joué.
#[derive(Debug, Clone, Copy)]
pub(super) struct Once {
    pub(super) step: u16,
    suite: Suite,
    length: usize,
    value: i64,
    pub(super) from: usize,
    pub(super) to: usize,
    /// Les rangs de ses cartes, zéro après la dernière.
    ranks: [usize; LONGEST],
}

/// Ce que les plays nommés disent d'une partie.
#[derive(Debug, Default)]
pub(super) struct Told {
    /// Ses pas, dans l'ordre de leur première carte : son parcours.
    steps: Vec<Once>,
    /// Toutes les fois où un play nommé a été joué, celles que le parcours ne garde pas comprises.
    times: Vec<Once>,
}

/// Ce que le premier passage tient d'un parcours.
#[derive(Debug, Clone, Copy, Default)]
struct Total {
    games: i64,
    value: i64,
}

impl Steps {
    pub(super) fn of<'a>(plays: impl Iterator<Item = &'a Named>) -> Steps {
        let read: Vec<(Suite, Step)> = plays.map(|play| (play.suite, Step::of(play))).collect();
        let sorted: BTreeSet<&Step> = read.iter().map(|(_, step)| step).collect();
        let steps: Vec<Step> = sorted.into_iter().cloned().collect();
        let at = |step: &Step| steps.binary_search(step).expect("chaque pas y est") as u16;
        let starts = |suite: Suite| std::iter::successors(Some(suite), |one| one.start());

        Steps {
            named: read.len(),
            plays: read.iter().map(|(suite, step)| (*suite, at(step))).collect(),
            among: read.iter().flat_map(|&(suite, _)| starts(suite)).collect(),
            steps,
        }
    }

    pub(super) fn step(&self, number: u16) -> &Step {
        &self.steps[usize::from(number)]
    }

    /// Les pas de cette partie (`README.md#pas`), et toutes les fois de ses plays ; `board` la tient ensuite.
    pub(super) fn told(&self, board: &mut Board, game: &Seen<'_>) -> Told {
        board.read(game);
        // Le tour du dernier acte de chaque play : une carte seule n'est un play que si elle en a un.
        let mut acted: Vec<Option<usize>> = vec![None; board.plays.len()];
        for act in game.taken.acts {
            if let Some(last) = acted.get_mut(usize::from(act.play)) {
                *last = (*last).max(Some(usize::from(act.turn)));
            }
        }
        let mut told = Told::default();
        let mut longest: Vec<Once> = Vec::new();
        for (rank, &(from, card)) in board.plays.iter().enumerate() {
            let root = Suite::starting(card);
            if !self.among.contains(&root) {
                continue;
            }
            let mut reading = Reading {
                steps: self,
                game,
                board,
                times: &mut told.times,
            };
            let before = reading.times.len();
            let mut ranks = [rank, 0, 0, 0];
            if let Some(to) = acted[rank] {
                reading.met(root, 1, (from, to), ranks);
            }
            reading.after(&mut ranks, 1, root);
            longest.extend(told.times[before..].iter().min_by_key(|once| once.order()));
        }
        for once in &longest {
            // Un numéro de pas une seule fois, à sa première.
            if longest.iter().any(|other| once.is_within(other))
                || told.steps.iter().any(|step| step.step == once.step)
            {
                continue;
            }
            told.steps.push(*once);
        }

        told
    }
}

impl Told {
    fn times(&self) -> Vec<Time> {
        let time = |once: &Once| Time {
            step: once.step,
            from: once.from as u8,
            to: once.to as u8,
        };

        self.steps.iter().map(time).collect()
    }

    /// Le premier pas commencé après ce tour, qui n'est pas `start` rejoué.
    pub(super) fn opened(&self, closing: usize, start: Suite) -> Option<&Once> {
        self.steps
            .iter()
            .find(|once| once.from > closing && once.suite != start)
    }

    /// La première fois où ce pas est rejoué après ce tour ; de deux qui partent de la même carte, celle que le parcours lirait.
    fn replayed(&self, step: u16, closing: usize) -> Option<Replay> {
        let again = self
            .times
            .iter()
            .filter(|once| once.step == step && once.from > closing);
        let first = again.min_by_key(|once| (once.root(), once.order()))?;

        Some(Replay {
            rank: first.root(),
            to: first.to,
        })
    }
}

struct Reading<'a> {
    steps: &'a Steps,
    game: &'a Seen<'a>,
    board: &'a Board,
    times: &'a mut Vec<Once>,
}

impl Reading<'_> {
    /// Chaque suite de cartes nommée, ou début d'une, qui prolonge `ranks[..length]` dans la fenêtre.
    fn after(&mut self, ranks: &mut [usize; LONGEST], length: usize, suite: Suite) {
        let board = self.board;
        let from = board.plays[ranks[0]].0;
        for (next, &(to, card)) in board.plays.iter().enumerate().skip(ranks[length - 1] + 1) {
            if to - from > WIDEST {
                return;
            }
            let Some(masks) = board.linked(&ranks[..length], next) else {
                continue;
            };
            let longer = suite.then(length, card, masks);
            if !self.steps.among.contains(&longer) {
                continue;
            }
            ranks[length] = next;
            self.met(longer, length + 1, (from, to), *ranks);
            if length + 1 < LONGEST {
                self.after(ranks, length + 1, longer);
            }
            ranks[length] = 0;
        }
    }

    fn met(&mut self, suite: Suite, length: usize, (from, to): (usize, usize), ranks: [usize; LONGEST]) {
        let Some(&step) = self.steps.plays.get(&suite) else {
            return;
        };
        self.times.push(Once {
            step,
            suite,
            length,
            value: self.game.value(from, to),
            from,
            to,
            ranks,
        });
    }
}

impl Once {
    /// Le plus long, puis la plus grande value, puis la fenêtre la plus courte, puis les cartes jouées le plus tôt.
    fn order(&self) -> (Reverse<usize>, Reverse<i64>, usize, [usize; LONGEST]) {
        (Reverse(self.length), Reverse(self.value), self.to, self.ranks)
    }

    /// Le rang de sa première carte.
    pub(super) fn root(&self) -> usize {
        self.ranks[0]
    }

    fn cards(&self) -> &[usize] {
        &self.ranks[..self.length]
    }

    /// Si toutes ses cartes servent à ce play plus long.
    fn is_within(&self, other: &Once) -> bool {
        other.length > self.length && self.cards().iter().all(|rank| other.cards().contains(rank))
    }
}

impl Step {
    fn of(play: &Named) -> Step {
        let pool: BTreeSet<u16> = play.suite.cards().collect();

        Step {
            pool: pool.into_iter().collect(),
            intention: play.intention.clone(),
        }
    }
}

impl Journeys {
    /// Les parcours de ces parties, `limit` lignes au plus ; `games` les rend deux fois, dans le même ordre. `after` : avec
    /// [la suite](super::after) de chaque BREAK.
    pub(super) fn count<'a, I: Iterator<Item = Seen<'a>>>(
        steps: &Steps,
        limit: usize,
        after: bool,
        games: impl Fn() -> I,
    ) -> Journeys {
        let mut board = Board::default();
        let mut none = Games::default();
        let mut totals: HashMap<Vec<u16>, Total> = HashMap::new();
        let mut told: Vec<Vec<Time>> = Vec::new();
        for game in games() {
            let times = steps.told(&mut board, &game).times();
            if times.is_empty() {
                none.add(game.won);
            }
            let name: Vec<u16> = times.iter().map(|time| time.step).collect();
            for length in 1..=times.len() {
                let (from, to) = window(&times[..length]);
                let value = game.value(from, to);
                match totals.get_mut(&name[..length]) {
                    Some(total) => total.add(value),
                    None => totals.entry(name[..length].to_vec()).or_default().add(value),
                }
            }
            told.push(times);
        }
        let (mut rows, others) = cut(steps, limit, totals);
        for (game, times) in games().zip(&told) {
            let name: Vec<u16> = times.iter().map(|time| time.step).collect();
            let read = after.then(|| steps.told(&mut board, &game));
            for length in 1..=times.len() {
                // Ses suites sont plus longues et pas plus jouées : elles n'y sont pas non plus.
                let Some(row) = rows.get_mut(&name[..length]) else {
                    break;
                };
                row.take_in(steps, &game, times, length, read.as_ref().map(|told| (told, &board)));
            }
        }

        Journeys {
            named: steps.named,
            none,
            rows: rows.into_values().collect(),
            others,
        }
    }
}

/// Les `limit` parcours les plus joués, puis les plus courts, puis ceux de plus grande value, puis dans l'ordre des lignes ; et le reste.
fn cut(steps: &Steps, limit: usize, totals: HashMap<Vec<u16>, Total>) -> (BTreeMap<Vec<u16>, Row>, Vec<Others>) {
    let mut ranked: Vec<(Vec<u16>, Total)> = totals.into_iter().collect();
    ranked.sort_unstable_by(|(one, first), (other, second)| {
        let key = |name: &Vec<u16>, total: &Total| (Reverse(total.games), name.len(), Reverse(total.value));
        key(one, first).cmp(&key(other, second)).then_with(|| one.cmp(other))
    });
    let aside = ranked.split_off(limit.min(ranked.len()));
    let mut others: BTreeMap<usize, Others> = BTreeMap::new();
    for (name, total) in aside {
        let row = others.entry(name.len()).or_insert(Others {
            length: name.len(),
            distinct: 0,
            plays: 0,
            value: 0,
        });
        row.distinct += 1;
        row.plays += total.games;
        row.value += total.value;
    }
    let rows = ranked.into_iter().map(|(name, _)| {
        let row = Row::of(steps, &name);
        (name, row)
    });

    (rows.collect(), others.into_values().collect())
}

/// Du tour où le premier commence au dernier tour de l'un d'eux.
fn window(times: &[Time]) -> (usize, usize) {
    let to = times.iter().map(|time| time.to).max().unwrap_or_default();

    (usize::from(times[0].from), usize::from(to))
}

impl Total {
    fn add(&mut self, value: i64) {
        self.games += 1;
        self.value += value;
    }
}

impl Row {
    fn of(steps: &Steps, name: &[u16]) -> Row {
        let started = name.iter().map(|&step| Started {
            step: steps.steps[usize::from(step)].clone(),
            start_turn: Measure::default(),
        });

        Row {
            steps: started.collect(),
            games: Games::default(),
            value: Measure::default(),
            gap: Measure::default(),
            opponent_lists: BTreeSet::new(),
            examples: Vec::new(),
            followed: BTreeMap::new(),
            interrupted: Interrupted::default(),
            game_over: Games::default(),
        }
    }

    /// Une partie dont le parcours, `times`, commence par ces `length` pas ; `read`, ses cartes, quand la suite d'un BREAK est demandée.
    fn take_in(
        &mut self,
        steps: &Steps,
        game: &Seen<'_>,
        times: &[Time],
        length: usize,
        read: Option<(&Told, &Board)>,
    ) {
        let won = game.won;
        let (from, to) = window(&times[..length]);
        self.games.add(won);
        self.value.add(Measure::of(game.value(from, to), won));
        self.gap.add(Measure::of((to - from) as i64, won));
        for (started, time) in self.steps.iter_mut().zip(times) {
            started.start_turn.add(Measure::of(i64::from(time.from), won));
        }
        self.opponent_lists.insert(game.list);
        example(&mut self.examples, game.rank);

        let closing = usize::from(times[length - 1].from) + WIDEST;
        match times.get(length).filter(|next| usize::from(next.from) <= closing) {
            Some(next) => {
                let (from, to) = window(&times[..=length]);
                let followed = self.followed.entry(next.step).or_insert_with(|| Followed {
                    step: steps.steps[usize::from(next.step)].clone(),
                    valued: Valued::default(),
                });
                followed.valued.add(game.value(from, to), won);
            }
            None if game.finished(closing) => {
                self.interrupted.games.add(won);
                if let Some((told, board)) = read {
                    let (first, last) = (&told.steps[0], &told.steps[length - 1]);
                    let broken = Break {
                        game,
                        board,
                        closing,
                        left: last.cards(),
                        new: told.steps.get(length),
                        start: told.replayed(first.step, closing),
                        last: (length > 1).then(|| told.replayed(last.step, closing)).flatten(),
                    };
                    self.interrupted.after.get_or_insert_default().take_in(steps, &broken);
                }
            }
            None => self.game_over.add(won),
        }
    }
}

fn slugs<S: Serializer>(pool: &[u16], serializer: S) -> Result<S::Ok, S::Error> {
    serializer.collect_seq(pool.iter().map(|&card| catalogue()[usize::from(card)]))
}

fn followed<S: Serializer>(followed: &BTreeMap<u16, Followed>, serializer: S) -> Result<S::Ok, S::Error> {
    serializer.collect_seq(followed.values())
}
