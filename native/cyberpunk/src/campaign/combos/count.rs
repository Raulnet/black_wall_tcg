//! Le compte d'un siège sur toutes les parties d'une position, en [deux passages](super#deux-temps), et la forme qu'il écrit.
//!
//! <a id="la-memoire"></a>
//! **Ce que le compte tient en mémoire** : au premier passage, 32 octets par chaîne différente, toutes à la fois, puisque n'importe
//! laquelle peut monter. Au second, les seules chaînes gardées ; les parties dont chaque façon se lira y sont notées sur 8 octets, et
//! les chaînes se prennent par lots pour qu'il n'y en ait jamais plus de [`BATCH`].

use std::cmp::Reverse;
use std::collections::{BTreeMap, BTreeSet, HashMap, HashSet};

use serde::{Serialize, Serializer};

use super::counters::{Marks, SeatCounters};
use super::issues::{self, Start};
use super::journeys::Journeys;
use super::record::{Recorded, Seen};
use super::suites::{self, Finder, Found, Hashing, LENGTHS, Suite};
use super::{Asked, Points};
use crate::campaign::synthesis::Position;
use crate::count::{Measure, catalogue};

/// Combien de parties de chaînes gardées un lot note à la fois : 32 Mo.
const BATCH: usize = 4 << 20;

/// Les rangs en exemple, et les façons écrites.
const EXAMPLES: usize = 3;
const WAYS: usize = 3;

/// La partie `combos` d'une position.
#[derive(Debug, Serialize)]
#[serde(rename_all = "camelCase")]
pub(in crate::campaign) struct Combos {
    limit: usize,
    /// Non demandée, sa clef n'est pas écrite ; comme celles des sièges.
    #[serde(skip_serializing_if = "Option::is_none")]
    counters_limit: Option<usize>,
    points: Points,
    deck: SeatCombos,
    opponent: SeatCombos,
}

/// `deck` ou `opponent`.
#[derive(Debug, Serialize)]
pub(in crate::campaign) struct SeatCombos {
    chains: Counted,
    #[serde(skip_serializing_if = "Option::is_none")]
    counters: Option<SeatCounters>,
    #[serde(skip_serializing_if = "Option::is_none")]
    journeys: Option<Journeys>,
}

/// `chains`.
#[derive(Debug, Serialize)]
struct Counted {
    suites: Vec<Row>,
    others: [Others; 3],
    /// Non demandée, sa clef n'est pas écrite.
    #[serde(skip_serializing_if = "Option::is_none")]
    starts: Option<Vec<Start>>,
}

/// `suites[]`.
#[derive(Debug, Serialize)]
#[serde(rename_all = "camelCase")]
struct Row {
    #[serde(serialize_with = "slugs")]
    cards: Suite,
    links: Vec<suites::Row>,
    /// La configuration l'a [nommée](super::named) ; sinon, la clef n'est pas écrite.
    #[serde(skip_serializing_if = "std::ops::Not::not")]
    named: bool,
    games: i64,
    wins: i64,
    value: Measure,
    start_turn: Measure,
    gap: Measure,
    power_played: Measure,
    eddies_spent: Measure,
    rival_power_defeated: Measure,
    gigs_stolen: Measure,
    /// Non demandés, leurs clefs ne sont pas écrites.
    #[serde(flatten)]
    field: Option<Field>,
    #[serde(flatten)]
    gains: Option<Gains>,
    #[serde(serialize_with = "number")]
    opponent_lists: BTreeSet<u16>,
    examples: Vec<usize>,
    /// Par carte, dans l'ordre du catalogue.
    #[serde(serialize_with = "opens")]
    opens: BTreeMap<u16, (i64, i64)>,
    ways: Ways,
    /// Aucun, la clef n'est pas écrite.
    #[serde(skip_serializing_if = "Marks::is_empty")]
    counters: Marks,
}

/// Ce que la fenêtre a fait gagner à chaque field, positif ou négatif : des Units qui peuvent attaquer, et des vols possibles.
#[derive(Debug, Default, Serialize)]
#[serde(rename_all = "camelCase")]
struct Field {
    units_gained: Measure,
    rival_units_gained: Measure,
    steals_gained: Measure,
    rival_steals_gained: Measure,
}

/// Ce que la fenêtre a rapporté à chaque joueur, relevé par relevé, au-dessus de ce que la règle donne, positif ou négatif
/// (`combos.md#gains`) : des comptes, pas des points, qui pesés par `points` redonnent la value.
#[derive(Debug, Default, Serialize)]
#[serde(rename_all = "camelCase")]
struct Gains {
    eddies_gained: Measure,
    rival_eddies_gained: Measure,
    cards_gained: Measure,
    rival_cards_gained: Measure,
    gigs_gained: Measure,
    rival_gigs_gained: Measure,
    power_gained: Measure,
    rival_power_gained: Measure,
}

/// `opens[]` : une racine ouverte, et dans combien de parties.
#[derive(Debug, Serialize)]
struct Opened {
    card: &'static str,
    games: i64,
    wins: i64,
}

#[derive(Debug, Default, Serialize)]
struct Ways {
    distinct: usize,
    most: Vec<Way>,
}

#[derive(Debug, Serialize)]
struct Way {
    turns: Vec<Vec<&'static str>>,
    games: i64,
    wins: i64,
}

/// `others[]` : ce qui a été joué d'une longueur et n'est pas écrit, que la limite l'écarte ou qu'il n'ait pas de value.
#[derive(Debug, Clone, Copy, Serialize)]
struct Others {
    length: usize,
    distinct: i64,
    plays: i64,
    value: i64,
}

/// Ce que le premier passage tient d'une chaîne.
#[derive(Debug, Clone, Copy, Default)]
struct Total {
    value: i64,
    games: u32,
}

/// Où une chaîne gardée a été jouée : la partie, et sa fenêtre.
#[derive(Debug, Clone, Copy)]
struct Place {
    game: u32,
    from: u8,
    to: u8,
}

/// Les parties d'un siège à une position.
struct Table<'a> {
    asked: &'a Asked,
    recorded: &'a Recorded,
    seat: usize,
    position: Position,
    batch: usize,
    starts: bool,
}

impl Combos {
    pub(in crate::campaign) fn of(asked: &Asked, deck: SeatCombos, opponent: SeatCombos) -> Combos {
        Combos {
            limit: asked.limit,
            counters_limit: asked.counters,
            points: asked.points(),
            deck,
            opponent,
        }
    }
}

impl SeatCombos {
    /// Les chaînes de `seat` dans ces parties, et si `starts` les issues de leurs débuts ; `position` est celle du deck étudié.
    pub(in crate::campaign) fn count(
        asked: &Asked,
        recorded: &Recorded,
        seat: usize,
        position: Position,
        starts: bool,
    ) -> SeatCombos {
        SeatCombos::batched(asked, recorded, seat, position, starts, BATCH)
    }

    /// Le même compte, `batch` parties notées à la fois.
    pub(super) fn batched(
        asked: &Asked,
        recorded: &Recorded,
        seat: usize,
        position: Position,
        starts: bool,
        batch: usize,
    ) -> SeatCombos {
        let table = Table {
            asked,
            recorded,
            seat,
            position,
            batch,
            starts,
        };

        SeatCombos {
            chains: table.counted(),
            counters: asked
                .counters
                .map(|limit| SeatCounters::count(asked, limit, table.games().map(|(_, game)| game))),
            journeys: asked
                .journeys
                .as_ref()
                .map(|steps| Journeys::count(steps, asked.limit, asked.after, || table.games().map(|(_, game)| game))),
        }
    }
}

impl Table<'_> {
    fn counted(&self) -> Counted {
        let (kept, others) = self.cut();
        let starts = self.starts.then(|| {
            let games = self.games().map(|(_, game)| game);
            let sequels = self.asked.journeys.as_ref().filter(|_| self.asked.after);
            issues::count(
                kept.iter().map(|&(suite, _)| suite),
                games,
                self.asked.rival_plays,
                sequels,
            )
        });
        let mut suites = Vec::with_capacity(kept.len());
        let mut batch = Vec::new();
        let mut noted = 0;
        for (suite, games) in kept {
            if noted + games > self.batch && !batch.is_empty() {
                suites.extend(self.rows(&std::mem::take(&mut batch)));
                noted = 0;
            }
            batch.push(suite);
            noted += games;
        }
        suites.extend(self.rows(&batch));

        Counted { suites, others, starts }
    }

    fn games(&self) -> impl Iterator<Item = (usize, Seen<'_>)> {
        (0..self.recorded.len()).map(|number| (number, self.recorded.seen(number, self.seat, self.position)))
    }

    /// Les chaînes nommées de ce siège : la configuration nomme les plays du deck étudié, l'adversaire n'en a pas.
    fn named(&self) -> &[Suite] {
        if self.seat == 0 { &self.asked.named } else { &[] }
    }

    /// Le premier passage, et la coupe : les chaînes écrites dans leur ordre, chacune avec ses parties, et ce qui ne l'est pas.
    fn cut(&self) -> (Vec<(Suite, usize)>, [Others; 3]) {
        let mut totals: HashMap<Suite, Total, Hashing> = HashMap::default();
        let mut finder = Finder::default();
        for (_, game) in self.games() {
            finder.find(&game, None);
            for one in &finder.found {
                let total = totals.entry(one.suite).or_default();
                total.value += one.value;
                total.games += 1;
            }
        }
        // Une chaîne sans value, nulle ou négative, ne se classe pas : elle n'est écrite qu'en début d'une autre (ADR 0933).
        let mut ranked: Vec<(Reverse<i64>, Suite)> = totals
            .iter()
            .filter(|(_, total)| total.value > 0)
            .map(|(&suite, total)| (Reverse(total.value), suite))
            .collect();
        if ranked.len() > self.asked.limit {
            // Les `limit` premières, sans trier les autres : l'ordre des deux clefs est total.
            ranked.select_nth_unstable(self.asked.limit);
            ranked.truncate(self.asked.limit);
        }
        let written: HashSet<Suite> = ranked
            .into_iter()
            .map(|(_, suite)| suite)
            .chain(self.named().iter().copied())
            .flat_map(|suite| std::iter::successors(Some(suite), |one| one.beginning()))
            .collect();
        let mut others = LENGTHS.map(|length| Others {
            length,
            distinct: 0,
            plays: 0,
            value: 0,
        });
        for (suite, total) in totals.iter().filter(|(suite, _)| !written.contains(suite)) {
            let row = &mut others[suite.length() - LENGTHS[0]];
            row.distinct += 1;
            row.plays += i64::from(total.games);
            row.value += total.value;
        }
        let mut kept: Vec<(Suite, usize)> = written
            .into_iter()
            // Une chaîne nommée que personne n'a jouée n'a pas de total : elle s'écrit à zéro partie.
            .map(|suite| (suite, totals.get(&suite).map_or(0, |total| total.games as usize)))
            .collect();
        kept.sort_unstable();

        (kept, others)
    }

    /// Le second passage : tout ce qu'une ligne porte, pour ces chaînes seules, dans leur ordre.
    fn rows(&self, suites: &[Suite]) -> Vec<Row> {
        let at: HashMap<Suite, usize, Hashing> = suites.iter().enumerate().map(|(at, &suite)| (suite, at)).collect();
        // Une dérive se cherche par son début, qui peut être d'un autre lot.
        let among: HashSet<Suite, Hashing> = suites
            .iter()
            .flat_map(|&suite| std::iter::successors(Some(suite), |one| one.beginning()))
            .collect();
        let mut rows: Vec<Row> = suites
            .iter()
            .map(|&suite| Row::of(suite, self.named().contains(&suite), self.asked))
            .collect();
        let mut places: Vec<Vec<Place>> = vec![Vec::new(); suites.len()];
        let mut finder = Finder::default();
        for (number, game) in self.games() {
            finder.find(&game, Some(&among));
            for one in &finder.found {
                let Some(&row) = at.get(&one.suite) else { continue };
                rows[row].take_in(&game, one);
                rows[row].counters.take_in(self.asked, &game, one);
                places[row].push(Place {
                    game: number as u32,
                    from: one.from as u8,
                    to: one.to as u8,
                });
            }
            for (suite, card) in &finder.opened {
                let Some(&row) = at.get(suite) else { continue };
                let opened = rows[row].opens.entry(*card).or_default();
                opened.0 += 1;
                opened.1 += i64::from(game.won);
            }
        }
        for (row, places) in rows.iter_mut().zip(places) {
            row.ways = self.ways(&places);
        }

        rows
    }

    /// Les façons d'une chaîne. Une façon est comptée sous ses tours écrits à la suite, un zéro après chacun : l'ordre de ces
    /// nombres est celui de `turns`.
    fn ways(&self, places: &[Place]) -> Ways {
        let mut ways: HashMap<Vec<u16>, (i64, i64)> = HashMap::new();
        for place in places {
            let game = self.recorded.seen(place.game as usize, self.seat, self.position);
            let mut turns = Vec::new();
            for turn in usize::from(place.from)..=usize::from(place.to) {
                let start = turns.len();
                turns.extend(game.cards(turn).iter().map(|card| card + 1));
                turns[start..].sort_unstable();
                turns.push(0);
            }
            let way = ways.entry(turns).or_default();
            way.0 += 1;
            way.1 += i64::from(game.won);
        }
        let distinct = ways.len();
        let mut most: Vec<(Vec<u16>, (i64, i64))> = ways.into_iter().collect();
        most.sort_unstable_by(|(one, (games, _)), (other, (others, _))| {
            others.cmp(games).then_with(|| one.cmp(other))
        });
        most.truncate(WAYS);

        Ways {
            distinct,
            most: most.into_iter().map(|(turns, count)| Way::of(&turns, count)).collect(),
        }
    }
}

impl Row {
    fn of(cards: Suite, named: bool, asked: &Asked) -> Row {
        Row {
            cards,
            links: cards.links(),
            named,
            games: 0,
            wins: 0,
            value: Measure::default(),
            start_turn: Measure::default(),
            gap: Measure::default(),
            power_played: Measure::default(),
            eddies_spent: Measure::default(),
            rival_power_defeated: Measure::default(),
            gigs_stolen: Measure::default(),
            field: asked.units.then(Field::default),
            gains: asked.gains.then(Gains::default),
            opponent_lists: BTreeSet::new(),
            examples: Vec::new(),
            opens: BTreeMap::new(),
            ways: Ways::default(),
            counters: Marks::default(),
        }
    }

    fn take_in(&mut self, game: &Seen<'_>, one: &Found) {
        let measures = game.measures(one.from, one.to);
        self.games += 1;
        self.wins += i64::from(game.won);
        for (sum, amount) in [
            (&mut self.value, one.value),
            (&mut self.start_turn, one.from as i64),
            (&mut self.gap, (one.to - one.from) as i64),
            (&mut self.power_played, measures[0]),
            (&mut self.eddies_spent, measures[1]),
            (&mut self.rival_power_defeated, measures[2]),
            (&mut self.gigs_stolen, measures[3]),
        ] {
            sum.add(Measure::of(amount, game.won));
        }
        if let Some(field) = &mut self.field {
            let [units, steals] = game.fielded(one.from, one.to);
            for (sum, amount) in [
                (&mut field.units_gained, units[0]),
                (&mut field.rival_units_gained, units[1]),
                (&mut field.steals_gained, steals[0]),
                (&mut field.rival_steals_gained, steals[1]),
            ] {
                sum.add(Measure::of(amount, game.won));
            }
        }
        if let Some(gains) = &mut self.gains {
            let [eddies, cards, gigs, power] = game.gained(one.from, one.to);
            for (sum, amount) in [
                (&mut gains.eddies_gained, eddies[0]),
                (&mut gains.rival_eddies_gained, eddies[1]),
                (&mut gains.cards_gained, cards[0]),
                (&mut gains.rival_cards_gained, cards[1]),
                (&mut gains.gigs_gained, gigs[0]),
                (&mut gains.rival_gigs_gained, gigs[1]),
                (&mut gains.power_gained, power[0]),
                (&mut gains.rival_power_gained, power[1]),
            ] {
                sum.add(Measure::of(amount, game.won));
            }
        }
        self.opponent_lists.insert(game.list);
        example(&mut self.examples, game.rank);
    }
}

/// Les parties arrivent dans l'ordre où les fils les ont rendues : les plus petits rangs, pas les premiers vus.
pub(super) fn example(examples: &mut Vec<usize>, rank: usize) {
    let place = examples.partition_point(|&one| one < rank);
    examples.insert(place, rank);
    examples.truncate(EXAMPLES);
}

impl Way {
    fn of(turns: &[u16], (games, wins): (i64, i64)) -> Way {
        let turns = turns.split_inclusive(|&card| card == 0).map(|turn| {
            let cards = turn[..turn.len() - 1].iter();
            cards.map(|&card| catalogue()[usize::from(card) - 1]).collect()
        });

        Way {
            turns: turns.collect(),
            games,
            wins,
        }
    }
}

fn slugs<S: Serializer>(suite: &Suite, serializer: S) -> Result<S::Ok, S::Error> {
    serializer.collect_seq(suite.cards().map(|card| catalogue()[usize::from(card)]))
}

fn opens<S: Serializer>(opens: &BTreeMap<u16, (i64, i64)>, serializer: S) -> Result<S::Ok, S::Error> {
    serializer.collect_seq(opens.iter().map(|(&card, &(games, wins))| Opened {
        card: catalogue()[usize::from(card)],
        games,
        wins,
    }))
}

pub(super) fn number<S: Serializer>(lists: &BTreeSet<u16>, serializer: S) -> Result<S::Ok, S::Error> {
    lists.len().serialize(serializer)
}
