//! Les comptes d'une campagne, additionnés au fil des départs, puis écrits : `CampaignSynthesis.schema.json`, format `1.2`, ou
//! `1.1` sans siège qui cherche.
//! Chaque ligne est rangée sous son nom dans un `BTreeMap`, dont l'ordre est celui que `synthesis.md#comparer` demande.

use std::collections::BTreeMap;

use serde::{Serialize, Serializer};

use super::Campaign;
use super::configuration::{Behaviours, Configuration, Part, Variant};
use crate::count::{
    GameCount, Measures, OpeningHandCount, PositionCount, SearchCount, SeatSearch, TurnCount, ValueCount, add_rows,
};
use crate::policy::CpuBehaviour;
use crate::state::to_php_json;

/// Le format courant (`synthesis.md#versions`), écrit quand un siège cherche : sa part `search` est tout ce qu'il ajoute.
pub const FORMAT: &str = "1.2";

/// Le format d'une campagne où aucun siège ne cherche : la même synthèse, à l'octet, qu'avant le `1.2`.
pub const WITHOUT_SEARCH: &str = "1.1";

/// Si le deck étudié a joué premier.
#[derive(Debug, Clone, Copy, PartialEq, Eq, PartialOrd, Ord, Serialize)]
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

/// Une partie jouée : ses comptes, et ses values si la configuration les demande.
#[derive(Debug)]
pub(super) struct Played {
    pub(super) variant: Variant,
    pub(super) count: GameCount,
    pub(super) values: Option<ValueCount>,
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
}

impl Default for Against {
    fn default() -> Against {
        Against {
            first: PositionCount::empty(),
            second: PositionCount::empty(),
            results: BTreeMap::new(),
            gaps: BTreeMap::new(),
            values: BTreeMap::new(),
        }
    }
}

impl<'a> Tally<'a> {
    /// Un départ joué dans toutes ses variantes, dans leur ordre. Ce que la configuration ne demande pas est jeté ici, avant
    /// d'occuper de la mémoire.
    pub(super) fn take_in(&mut self, signature: &'a str, configuration: &Configuration, played: Vec<Played>) {
        let against = self.0.entry(signature).or_default();
        if configuration.asks(Part::Variants) {
            against.compare(&played);
        }
        for one in played {
            let side = one.side();
            if let Some(values) = one.values {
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

    fn add(&mut self, other: Tally<'a>) {
        add_rows(&mut self.0, other.0, |against, other| {
            against.first.add(other.first);
            against.second.add(other.second);
            add_rows(&mut against.results, other.results, Score::add);
            add_rows(&mut against.gaps, other.gaps, Gap::add);
            add_rows(&mut against.values, other.values, ValueCount::add);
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
}

impl<'a> Synthesis<'a> {
    pub(super) fn of(campaign: &'a Campaign, tallies: Vec<Tally<'a>>) -> Synthesis<'a> {
        let mut tally = Tally::default();
        for one in tallies {
            tally.add(one);
        }

        Synthesis { campaign, tally }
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
            first: Positioned::of(&against.first, configuration),
            second: Positioned::of(&against.second, configuration),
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
            format: if configuration.behaviours.searches() {
                FORMAT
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
    fn of(count: &'a PositionCount, configuration: &Configuration) -> Positioned<'a> {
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
