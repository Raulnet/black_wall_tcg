//! Les comptes d'une campagne, additionnés au fil des départs, puis écrits : `CampaignSynthesis.schema.json`, au plus petit format
//! qui porte ce qu'elle a compté (`synthesis.md#versions`).
//! Chaque ligne est rangée sous son nom dans un `BTreeMap`, dont l'ordre est celui que `synthesis.md#comparer` demande.

use std::collections::BTreeMap;
use std::convert::Infallible;
use std::num::NonZeroUsize;

use serde::{Deserialize, Serialize, Serializer};

use engine_core::threads;

use super::Campaign;
use super::combos::count::{Combos, SeatCombos};
use super::combos::record::{Ended, Recorded};
use super::configuration::{Behaviours, Configuration, Part, Variant};
use crate::count::{
    GameCount, Measures, OpeningHandCount, PositionCount, SearchCount, SeatPlays, SeatSearch, TurnCount, ValueCount,
    add_rows,
};
use crate::policy::CpuBehaviour;
use crate::state::to_php_json;

/// Le format courant, écrit quand la configuration demande `gains`, quoi qu'elle demande d'autre : ce que chaque chaîne rapporte, relevé par
/// relevé.
pub const FORMAT: &str = "3.8";

/// Le format d'une campagne qui demande `after` sans `gains`, et `journeys` avec elle : la suite d'un BREAK, sur les parcours et sur les
/// débuts des chaînes.
pub const WITH_AFTER: &str = "3.7";

/// Le format d'une campagne qui demande `journeys` sans `after` ni `gains` : le parcours de chaque siège, à côté des chaînes.
pub const WITH_JOURNEYS: &str = "3.6";

/// Le format d'une campagne qui demande `units` sans `journeys` ni `gains` : le nombre d'Units et les vols possibles, à côté de la Power.
pub const WITH_UNITS: &str = "3.5";

/// Le format d'une campagne qui nomme des plays sans demander `gains`, `journeys` ni `units` : leurs lignes, marquées `named`, et leurs débuts, même
/// à zéro partie.
pub const WITH_NAMED_PLAYS: &str = "3.4";

/// Le format d'une campagne qui demande `rival_plays` sans nommer de play : ce que l'adversaire a joué pendant chaque issue d'un début,
/// rien d'autre.
pub const WITH_RIVAL_PLAYS: &str = "3.3";

/// Le format d'une campagne qui demande `counters` sans `rival_plays` : ce que les cartes ont pris à l'adversaire, à côté des chaînes et
/// sur leurs lignes.
pub const WITH_COUNTERS: &str = "3.2";

/// Le format d'une campagne qui demande `starts` sans `counters` : les issues des débuts à côté des chaînes.
pub const WITH_STARTS: &str = "3.1";

/// Le format d'une campagne qui demande `combos` sans l'une ni l'autre. Une version majeure (ADR 0911, 0936) : ses lignes sont des chaînes,
/// des cartes liées par un fait de la partie, et non plus des cartes liées sur le papier.
pub const WITH_COMBOS: &str = "3.0";

/// Le format d'une campagne où un siège cherche, et qui ne demande pas ses combos : la part `search` en plus.
pub const WITH_SEARCH: &str = "1.2";

/// Le format d'une campagne qui n'a ni l'un ni l'autre : la même synthèse, à l'octet, qu'avant le `1.2`.
pub const WITHOUT_SEARCH: &str = "1.1";

/// Si le deck étudié a joué premier.
#[derive(Debug, Clone, Copy, PartialEq, Eq, PartialOrd, Ord, Serialize, Deserialize)]
#[serde(rename_all = "lowercase")]
pub enum Position {
    First,
    Second,
}

/// Une variante à la position que le deck étudié y a eue : le nom d'une ligne de `variants`.
#[derive(Debug, Clone, Copy, PartialEq, Eq, PartialOrd, Ord, Serialize)]
pub struct Side {
    #[serde(flatten)]
    pub variant: Variant,
    pub position: Position,
}

/// `results[]`, sans sa variante.
#[derive(Debug, Clone, Copy, Default, PartialEq, Eq, Serialize)]
pub struct Score {
    pub games: i64,
    pub wins: i64,
    pub draws: i64,
}

/// `gaps[]`, sans ses deux variantes.
#[derive(Debug, Clone, Copy, Default, PartialEq, Eq, Serialize)]
#[serde(rename_all = "camelCase")]
pub struct Gap {
    pub pairs: i64,
    pub both_won: i64,
    pub from_only: i64,
    pub to_only: i64,
    pub neither_won: i64,
}

/// Une partie jouée : ses comptes, et ses values ou ses tours si la configuration les demande.
#[derive(Debug)]
pub(super) struct Played {
    pub(super) rank: usize,
    pub(super) variant: Variant,
    pub(super) count: GameCount,
    pub(super) values: Option<ValueCount>,
    /// Ce dont se comptent les chaînes.
    pub(super) turns: Option<[SeatPlays; 2]>,
}

/// Ce qu'un fil a compté, par signature adverse.
#[derive(Debug, Default)]
pub(super) struct Tally<'a>(BTreeMap<&'a str, Against>);

/// Les comptes contre une signature.
#[derive(Debug)]
struct Against {
    first: PositionCount,
    second: PositionCount,
    results: BTreeMap<Side, Score>,
    gaps: BTreeMap<(Side, Side), Gap>,
    values: BTreeMap<Side, ValueCount>,
    /// Les parties dont se comptent les chaînes, par position du deck étudié ; vides sans elles.
    recorded: [Recorded; 2],
}

impl Default for Against {
    fn default() -> Against {
        Against {
            first: PositionCount::empty(),
            second: PositionCount::empty(),
            results: BTreeMap::new(),
            gaps: BTreeMap::new(),
            values: BTreeMap::new(),
            recorded: Default::default(),
        }
    }
}

impl<'a> Tally<'a> {
    /// Un départ joué dans toutes ses variantes, dans leur ordre. Ce que la configuration ne demande pas est jeté ici, avant
    /// d'occuper de la mémoire.
    pub(super) fn take_in(&mut self, signature: &'a str, list: usize, campaign: &Campaign, played: Vec<Played>) {
        let configuration = &campaign.configuration;
        let against = self.0.entry(signature).or_default();
        if configuration.asks(Part::Variants) {
            against.compare(&played);
        }
        for one in played {
            let side = one.side();
            if let (Some(asked), Some(turns)) = (&campaign.combos, &one.turns) {
                let game = Ended {
                    rank: one.rank,
                    list,
                    winner: one.winner(),
                    position: side.position,
                    turns,
                };
                against.recorded[side.position as usize].take_in(asked, &game);
            }
            if let Some(values) = one.values {
                let values = if configuration.asks(Part::Units) {
                    values
                } else {
                    values.without_field()
                };
                against.values.entry(side).or_default().add(values);
            }
            let GameCount { first, mut position } = one.count;
            if !configuration.asks(Part::Actions) {
                position.actions.clear();
            }
            if !configuration.asks(Part::OpeningHand) {
                position.opening_hand = None;
            }
            let of = if first { &mut against.first } else { &mut against.second };
            of.add(position);
        }
    }

    /// Les chaînes de chaque signature, comptées une fois toutes les parties jouées : un siège d'une position par tâche.
    fn combos(&self, campaign: &Campaign, threads: NonZeroUsize) -> BTreeMap<&'a str, [Combos; 2]> {
        let Some(asked) = &campaign.combos else {
            return BTreeMap::new();
        };
        let starts = campaign.configuration.asks(Part::Starts);
        let tasks: Vec<(&'a str, &Recorded, Position, usize)> = self
            .0
            .iter()
            .flat_map(|(&signature, against)| {
                let [first, second] = &against.recorded;
                [(first, Position::First), (second, Position::Second)]
                    .into_iter()
                    .flat_map(move |(recorded, position)| [0, 1].map(|seat| (signature, recorded, position, seat)))
            })
            .collect();
        let counted = threads::fold(threads, tasks.len(), BTreeMap::new, |counted, task| {
            let (signature, recorded, position, seat) = tasks[task];
            let combos = SeatCombos::count(asked, recorded, seat, position, starts);
            counted.insert((signature, position, seat), combos);
            Ok::<(), Infallible>(())
        });
        let Ok(counted) = counted;
        let mut counted: BTreeMap<_, SeatCombos> = counted.into_iter().flatten().collect();
        let mut of = |signature, position| {
            let mut seat = |seat| {
                counted
                    .remove(&(signature, position, seat))
                    .expect("chaque siège a sa tâche")
            };
            Combos::of(asked, seat(0), seat(1))
        };

        self.0
            .keys()
            .map(|&signature| {
                (
                    signature,
                    [Position::First, Position::Second].map(|position| of(signature, position)),
                )
            })
            .collect()
    }

    fn add(&mut self, other: Tally<'a>) {
        add_rows(&mut self.0, other.0, |against, other| {
            against.first.add(other.first);
            against.second.add(other.second);
            add_rows(&mut against.results, other.results, Score::add);
            add_rows(&mut against.gaps, other.gaps, Gap::add);
            add_rows(&mut against.values, other.values, ValueCount::add);
            for (recorded, others) in against.recorded.iter_mut().zip(other.recorded) {
                recorded.add(others);
            }
        });
    }
}

impl Played {
    fn side(&self) -> Side {
        Side {
            variant: self.variant,
            position: if self.count.first {
                Position::First
            } else {
                Position::Second
            },
        }
    }
}

impl Played {
    /// Le siège qui a gagné : le deck étudié est au siège 0.
    fn winner(&self) -> Option<u8> {
        let PositionCount { wins, draws, .. } = self.count.position;

        (draws == 0).then_some(if wins == 1 { 0 } else { 1 })
    }
}

impl Against {
    /// Le résultat de chaque variante du départ, et chaque paire : `from` est la première dans l'ordre des lignes.
    fn compare(&mut self, played: &[Played]) {
        let sides: Vec<(Side, bool)> = played
            .iter()
            .map(|one| {
                let (side, count) = (one.side(), &one.count);
                self.results.entry(side).or_default().add(Score {
                    games: count.position.games,
                    wins: count.position.wins,
                    draws: count.position.draws,
                });

                (side, count.position.wins == 1)
            })
            .collect();
        for (at, &(from, from_won)) in sides.iter().enumerate() {
            for &(to, to_won) in &sides[at + 1..] {
                let gap = self.gaps.entry((from, to)).or_default();
                gap.pairs += 1;
                *match (from_won, to_won) {
                    (true, true) => &mut gap.both_won,
                    (true, false) => &mut gap.from_only,
                    (false, true) => &mut gap.to_only,
                    (false, false) => &mut gap.neither_won,
                } += 1;
            }
        }
    }
}

impl Score {
    fn add(&mut self, other: Score) {
        self.games += other.games;
        self.wins += other.wins;
        self.draws += other.draws;
    }
}

impl Gap {
    fn add(&mut self, other: Gap) {
        self.pairs += other.pairs;
        self.both_won += other.both_won;
        self.from_only += other.from_only;
        self.to_only += other.to_only;
        self.neither_won += other.neither_won;
    }
}

/// La synthèse d'une campagne jouée.
#[derive(Debug)]
pub struct Synthesis<'a> {
    campaign: &'a Campaign,
    tally: Tally<'a>,
    /// Par signature, `first` puis `second` ; vide quand la configuration ne les demande pas.
    combos: BTreeMap<&'a str, [Combos; 2]>,
}

impl<'a> Synthesis<'a> {
    pub(super) fn of(campaign: &'a Campaign, tallies: Vec<Tally<'a>>, threads: NonZeroUsize) -> Synthesis<'a> {
        let mut tally = Tally::default();
        for one in tallies {
            tally.add(one);
        }
        let combos = tally.combos(campaign, threads);

        Synthesis {
            campaign,
            tally,
            combos,
        }
    }

    /// Le JSON de la synthèse, à la forme de `json_encode()`.
    pub fn write(&self) -> String {
        let configuration = &self.campaign.configuration;
        let opponents = self.tally.0.iter().map(|(&signature, against)| Opponent {
            signature,
            lists: self
                .campaign
                .opponents
                .iter()
                .filter(|list| list.signature == signature)
                .map(|list| list.name.as_str())
                .collect(),
            first: Positioned::of(
                &against.first,
                configuration,
                self.combos.get(signature).map(|both| &both[0]),
            ),
            second: Positioned::of(
                &against.second,
                configuration,
                self.combos.get(signature).map(|both| &both[1]),
            ),
            variants: configuration.asks(Part::Variants).then_some(Variants {
                results: &against.results,
                gaps: &against.gaps,
            }),
            values: configuration.asks(Part::Values).then(|| {
                against
                    .values
                    .iter()
                    .map(|(variant, count)| Valued { variant, count })
                    .collect()
            }),
        });

        to_php_json(&Written {
            format: if configuration.asks(Part::Gains) {
                FORMAT
            } else if configuration.asks(Part::After) {
                WITH_AFTER
            } else if configuration.asks(Part::Journeys) {
                WITH_JOURNEYS
            } else if configuration.asks(Part::Units) {
                WITH_UNITS
            } else if configuration.plays.is_some() {
                WITH_NAMED_PLAYS
            } else if configuration.asks(Part::RivalPlays) {
                WITH_RIVAL_PLAYS
            } else if configuration.asks(Part::Counters) {
                WITH_COUNTERS
            } else if configuration.asks(Part::Starts) {
                WITH_STARTS
            } else if configuration.asks(Part::Combos) {
                WITH_COMBOS
            } else if configuration.behaviours.searches() {
                WITH_SEARCH
            } else {
                WITHOUT_SEARCH
            },
            games: self.campaign.games,
            opponents: opponents.collect(),
        })
    }
}

#[derive(Serialize)]
struct Written<'a> {
    format: &'a str,
    games: usize,
    opponents: Vec<Opponent<'a>>,
}

/// `opponents[]`.
#[derive(Serialize)]
struct Opponent<'a> {
    signature: &'a str,
    lists: Vec<&'a str>,
    first: Positioned<'a>,
    second: Positioned<'a>,
    variants: Option<Variants<'a>>,
    /// Née au format `1.1` : non demandée, sa clef n'est pas écrite, comme en `1.0`.
    #[serde(skip_serializing_if = "Option::is_none")]
    values: Option<Vec<Valued<'a>>>,
}

/// `values[]`.
#[derive(Serialize)]
struct Valued<'a> {
    variant: &'a Side,
    #[serde(flatten)]
    count: &'a ValueCount,
}

/// Une position, `null` à la place de ce que la configuration ne demande pas.
#[derive(Serialize)]
#[serde(rename_all = "camelCase")]
struct Positioned<'a> {
    games: i64,
    wins: i64,
    draws: i64,
    actions: Option<&'a [TurnCount]>,
    measures: Option<&'a Measures>,
    opening_hand: Option<&'a OpeningHandCount>,
    /// Née au format `1.2` : sans siège qui cherche, sa clef n'est pas écrite.
    #[serde(skip_serializing_if = "Option::is_none")]
    search: Option<Searched<'a>>,
    /// Non demandée, sa clef n'est pas écrite.
    #[serde(skip_serializing_if = "Option::is_none")]
    combos: Option<&'a Combos>,
}

/// `search`, `null` à la place d'un siège qui ne cherche pas.
#[derive(Serialize)]
struct Searched<'a> {
    deck: Option<&'a SeatSearch>,
    opponent: Option<&'a SeatSearch>,
}

impl<'a> Searched<'a> {
    fn of(count: &'a SearchCount, behaviours: Behaviours) -> Searched<'a> {
        Searched {
            deck: (behaviours.deck == CpuBehaviour::Mcts).then_some(&count.deck),
            opponent: (behaviours.opponent == CpuBehaviour::Mcts).then_some(&count.opponent),
        }
    }
}

impl<'a> Positioned<'a> {
    fn of(count: &'a PositionCount, configuration: &Configuration, combos: Option<&'a Combos>) -> Positioned<'a> {
        Positioned {
            games: count.games,
            wins: count.wins,
            draws: count.draws,
            actions: configuration.asks(Part::Actions).then_some(&count.actions),
            measures: configuration.asks(Part::Measures).then_some(&count.measures),
            opening_hand: count
                .opening_hand
                .as_ref()
                .filter(|_| configuration.asks(Part::OpeningHand)),
            search: configuration
                .behaviours
                .searches()
                .then(|| Searched::of(&count.search, configuration.behaviours)),
            combos,
        }
    }
}

#[derive(Serialize)]
struct Variants<'a> {
    #[serde(serialize_with = "results")]
    results: &'a BTreeMap<Side, Score>,
    #[serde(serialize_with = "gaps")]
    gaps: &'a BTreeMap<(Side, Side), Gap>,
}

#[derive(Serialize)]
struct ResultRow<'a> {
    variant: &'a Side,
    #[serde(flatten)]
    score: Score,
}

#[derive(Serialize)]
struct GapRow<'a> {
    from: &'a Side,
    to: &'a Side,
    #[serde(flatten)]
    gap: Gap,
}

fn results<S: Serializer>(results: &BTreeMap<Side, Score>, serializer: S) -> Result<S::Ok, S::Error> {
    serializer.collect_seq(results.iter().map(|(variant, &score)| ResultRow { variant, score }))
}

fn gaps<S: Serializer>(gaps: &BTreeMap<(Side, Side), Gap>, serializer: S) -> Result<S::Ok, S::Error> {
    serializer.collect_seq(gaps.iter().map(|((from, to), &gap)| GapRow { from, to, gap }))
}
