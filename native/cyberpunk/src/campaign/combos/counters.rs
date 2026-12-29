//! Les counters d'un siège (cyberpunk E17/2.9, `document/engine/counters.md`) : ceux d'une seule carte, dans [leur liste à
//! part](SeatCounters), et ceux que les cartes d'une chaîne ont faits, [sur la ligne de cette chaîne](Marks).
//!
//! **Les actes sont déjà jugés** ([`crate::count`]) : dans la fenêtre de leur carte, à un propre tour qui a eu lieu, la chaîne
//! adverse cassée ou non. Il reste à les mettre ensemble, à choisir une fois par partie, à compter et à couper.
//!
//! **Un seul passage suffit** : un counter est nommé par une carte, une forme et des cibles, et une liste n'a que quelques dizaines
//! de cartes différentes. Il n'y a rien à couper avant d'avoir tout compté.

use std::cmp::Reverse;
use std::collections::{BTreeMap, BTreeSet, HashSet};

use serde::{Serialize, Serializer};

use super::count::{example, number};
use super::record::Seen;
use super::suites::Found;
use super::{Asked, Points};
use crate::count::{Acted, Amounts, Lost, Measure, Stance, Target, catalogue};

/// `counters`, à côté de `chains`.
#[derive(Debug, Serialize)]
pub(super) struct SeatCounters {
    lines: Vec<Line>,
    others: Others,
}

/// Ce qui a été joué et n'est pas écrit.
#[derive(Debug, Default, Serialize)]
struct Others {
    distinct: i64,
    plays: i64,
    taken: i64,
}

/// `lines[]`.
#[derive(Debug, Serialize)]
#[serde(rename_all = "camelCase")]
struct Line {
    #[serde(serialize_with = "slug")]
    card: u16,
    #[serde(flatten)]
    what: What,
    value: Measure,
    start_turn: Measure,
    gap: Measure,
    #[serde(serialize_with = "number")]
    opponent_lists: BTreeSet<u16>,
    examples: Vec<usize>,
}

/// Ce qu'un counter a pris, sur toutes ses parties : ce qu'une ligne et une chaîne disent de même.
#[derive(Debug, Serialize)]
struct What {
    form: Stance,
    #[serde(serialize_with = "reduced")]
    reduced: [Measure; 6],
    games: i64,
    wins: i64,
    taken: Measure,
    /// Non demandés, leurs clefs ne sont pas écrites.
    #[serde(flatten)]
    lost: Option<Removed>,
}

/// Les Units adverses retirées ou retenues, et ce qu'elles pouvaient voler (`counters.md#units`) : ni dans `taken`, ni dans le nom.
#[derive(Debug, Default, Serialize)]
#[serde(rename_all = "camelCase")]
struct Removed {
    units_removed: Measure,
    steals_removed: Measure,
}

#[derive(Serialize)]
struct Reduced {
    target: Target,
    #[serde(flatten)]
    amount: Measure,
}

/// La forme et les cibles, dans l'ordre des lignes : celui de leurs noms.
pub(super) type Named = (Stance, Vec<&'static str>);

/// `counters[]` d'une chaîne.
#[derive(Debug, Default)]
pub(super) struct Marks(BTreeMap<Named, What>);

/// Une fois d'un counter : un play et tous ses actes de même forme.
struct Once {
    play: u16,
    card: u16,
    form: Stance,
    start: u16,
    end: u16,
    reduced: Amounts,
    lost: Lost,
}

pub(super) fn add(sum: &mut Amounts, reduced: Amounts) {
    for (sum, amount) in sum.iter_mut().zip(reduced) {
        *sum = sum.saturating_add(amount);
    }
}

pub(super) fn name(form: Stance, reduced: &Amounts) -> Named {
    let targets = Target::ALL.into_iter().zip(reduced);

    (
        form,
        targets
            .filter(|&(_, &amount)| amount > 0)
            .map(|(target, _)| target.name())
            .collect(),
    )
}

impl Points {
    /// Ce que ces montants valent (`counters.md#pris`) : une chaîne cassée rien, la Power empêchée d'attaquer autant que la Power.
    fn taken(self, reduced: &Amounts) -> i64 {
        let worth = |target| match target {
            Target::Chain => 0,
            Target::Power | Target::Tempo => self.power,
            Target::Gigs => self.gigs,
            Target::Eddies => self.eddies,
            Target::Cards => self.cards,
        };
        let targets = Target::ALL.into_iter().zip(reduced);

        targets
            .map(|(target, &amount)| i64::from(worth(target)) * i64::from(amount))
            .sum()
    }
}

impl What {
    fn of(form: Stance, units: bool) -> What {
        What {
            form,
            reduced: [Measure::default(); 6],
            games: 0,
            wins: 0,
            taken: Measure::default(),
            lost: units.then(Removed::default),
        }
    }

    fn take_in(&mut self, (reduced, lost): (&Amounts, Lost), taken: i64, won: bool) {
        self.games += 1;
        self.wins += i64::from(won);
        self.taken.add(Measure::of(taken, won));
        for (sum, &amount) in self.reduced.iter_mut().zip(reduced) {
            sum.add(Measure::of(i64::from(amount), won));
        }
        if let Some(removed) = &mut self.lost {
            removed.units_removed.add(Measure::of(i64::from(lost.units), won));
            removed.steals_removed.add(Measure::of(i64::from(lost.steals), won));
        }
    }
}

impl SeatCounters {
    /// Les `limit` counters qui ont le plus pris, dans l'ordre de leurs noms, et le reste.
    pub(super) fn count<'a>(asked: &Asked, limit: usize, games: impl Iterator<Item = Seen<'a>>) -> SeatCounters {
        let points = asked.points();
        let mut lines: BTreeMap<(u16, Named), Line> = BTreeMap::new();
        for game in games {
            for (named, (taken, once)) in met(game.taken.acts, points) {
                let line = lines
                    .entry(named)
                    .or_insert_with(|| Line::of(once.card, once.form, asked.units));
                line.take_in(&game, &once, taken);
            }
        }
        let mut ranked: Vec<(Reverse<i64>, &(u16, Named))> = lines
            .iter()
            .filter(|(_, line)| line.what.taken.total > 0)
            .map(|(named, line)| (Reverse(line.what.taken.total), named))
            .collect();
        ranked.sort_unstable();
        ranked.truncate(limit);
        let written: HashSet<(u16, Named)> = ranked.into_iter().map(|(_, named)| named.clone()).collect();
        let mut others = Others::default();
        lines.retain(|named, line| {
            let kept = written.contains(named);
            if !kept {
                others.distinct += 1;
                others.plays += line.what.games;
                others.taken += line.what.taken.total;
            }

            kept
        });

        SeatCounters {
            lines: lines.into_values().collect(),
            others,
        }
    }
}

/// Les counters d'une partie, chacun à la fois qui a le plus pris ; à égalité, la première.
fn met(acts: &[Acted], points: Points) -> BTreeMap<(u16, Named), (i64, Once)> {
    let mut times: Vec<Once> = Vec::new();
    for act in acts {
        match times
            .iter_mut()
            .find(|once| (once.play, once.form) == (act.play, act.stance))
        {
            Some(once) => {
                once.end = once.end.max(act.turn);
                add(&mut once.reduced, act.reduced);
                once.lost.add(act.lost);
            }
            None => times.push(Once {
                play: act.play,
                card: act.card,
                form: act.stance,
                start: act.start,
                end: act.turn,
                reduced: act.reduced,
                lost: act.lost,
            }),
        }
    }
    times.sort_by_key(|once| once.play);
    let mut met: BTreeMap<(u16, Named), (i64, Once)> = BTreeMap::new();
    for once in times {
        let (named, taken) = ((once.card, name(once.form, &once.reduced)), points.taken(&once.reduced));
        if met.get(&named).is_none_or(|(most, _)| taken > *most) {
            met.insert(named, (taken, once));
        }
    }

    met
}

impl Line {
    fn of(card: u16, form: Stance, units: bool) -> Line {
        Line {
            card,
            what: What::of(form, units),
            value: Measure::default(),
            start_turn: Measure::default(),
            gap: Measure::default(),
            opponent_lists: BTreeSet::new(),
            examples: Vec::new(),
        }
    }

    fn take_in(&mut self, game: &Seen<'_>, once: &Once, taken: i64) {
        let (start, end) = (usize::from(once.start), usize::from(once.end));
        self.what.take_in((&once.reduced, once.lost), taken, game.won);
        for (sum, amount) in [
            (&mut self.value, game.value(start, end)),
            (&mut self.start_turn, start as i64),
            (&mut self.gap, (end - start) as i64),
        ] {
            sum.add(Measure::of(amount, game.won));
        }
        self.opponent_lists.insert(game.list);
        example(&mut self.examples, game.rank);
    }
}

impl Marks {
    pub(super) fn is_empty(&self) -> bool {
        self.0.is_empty()
    }

    /// Ce que les cartes de cette chaîne ont pris entre son premier tour et son dernier. Un acte est à la carte : posée puis
    /// activée, elle a deux plays (`counters.md#deux-categories`).
    pub(super) fn take_in(&mut self, asked: &Asked, game: &Seen<'_>, one: &Found) {
        let body = |play: usize| game.taken.bodies[play];
        let mut forms: BTreeMap<Stance, (Amounts, Lost)> = BTreeMap::new();
        for act in game.taken.acts {
            let within = (one.from..=one.to).contains(&usize::from(act.turn));
            let of = body(usize::from(act.play));
            if within && one.ranks().any(|rank| body(rank) == of) {
                let (reduced, lost) = forms.entry(act.stance).or_default();
                add(reduced, act.reduced);
                lost.add(act.lost);
            }
        }
        for (form, (reduced, lost)) in forms {
            let mark = self
                .0
                .entry(name(form, &reduced))
                .or_insert_with(|| What::of(form, asked.units));
            mark.take_in((&reduced, lost), asked.points().taken(&reduced), game.won);
        }
    }
}

impl Serialize for Marks {
    fn serialize<S: Serializer>(&self, serializer: S) -> Result<S::Ok, S::Error> {
        serializer.collect_seq(self.0.values())
    }
}

fn slug<S: Serializer>(card: &u16, serializer: S) -> Result<S::Ok, S::Error> {
    serializer.serialize_str(catalogue()[usize::from(*card)])
}

fn reduced<S: Serializer>(reduced: &[Measure; 6], serializer: S) -> Result<S::Ok, S::Error> {
    let targets = Target::ALL.into_iter().zip(*reduced);

    serializer.collect_seq(
        targets
            .filter(|(_, amount)| amount.total > 0)
            .map(|(target, amount)| Reduced { target, amount }),
    )
}
