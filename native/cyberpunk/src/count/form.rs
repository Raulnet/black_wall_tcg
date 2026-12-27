//! La forme des comptes : une position de `CampaignSynthesis.schema.json` (ses `first` et `second`), à la clef près. Une ligne est
//! rangée sous son NOM — `BTreeMap` est un tableau PHP trié par clef à chaque insertion —, donc deux positions
//! s'additionnent ligne à ligne ([`PositionCount::add`]) et s'écrivent dans l'ordre que la synthèse demande (les octets du nom).

use std::collections::BTreeMap;

use serde::{Serialize, Serializer};

use super::hand::OpeningHandCount;
use super::search::SearchCount;

/// Range chaque ligne de `rows` avec celle du même nom dans `into`, par `add` ; un nom nouveau part de zéro.
pub(crate) fn add_rows<K: Ord, V: Default>(into: &mut BTreeMap<K, V>, rows: BTreeMap<K, V>, add: impl Fn(&mut V, V)) {
    for (name, row) in rows {
        add(into.entry(name).or_default(), row);
    }
}

/// `opponents[].first` ou `.second`.
#[derive(Debug, Clone, PartialEq, Eq, Serialize)]
#[serde(rename_all = "camelCase")]
pub struct PositionCount {
    pub games: i64,
    pub wins: i64,
    pub draws: i64,
    /// Un tour par case, sa place étant son numéro.
    pub actions: Vec<TurnCount>,
    pub measures: Measures,
    /// `None`, écrit `null`, dans une partie dont la distribution (7.9.1) n'a pas été vue : elle n'est pas comptée.
    pub opening_hand: Option<OpeningHandCount>,
    /// Écrit par la campagne, qui sait quel siège cherche.
    #[serde(skip)]
    pub search: SearchCount,
}

impl PositionCount {
    /// La position qu'aucune partie n'a encore jouée : des comptes nuls et des listes vides, jamais `null`.
    pub fn empty() -> PositionCount {
        PositionCount {
            games: 0,
            wins: 0,
            draws: 0,
            actions: Vec::new(),
            measures: Measures::default(),
            opening_hand: Some(OpeningHandCount::default()),
            search: SearchCount::default(),
        }
    }

    /// Ajoute d'autres parties de la même position : chaque entier à celui de même ligne et de même nom. Le résultat ne dépend
    /// ni de l'ordre des additions, ni de leur regroupement.
    pub fn add(&mut self, other: PositionCount) {
        self.games += other.games;
        self.wins += other.wins;
        self.draws += other.draws;
        for (index, turn) in other.actions.into_iter().enumerate() {
            match self.actions.get_mut(index) {
                Some(same) => same.add(turn),
                None => self.actions.push(turn),
            }
        }
        self.measures.add(other.measures);
        match (&mut self.opening_hand, other.opening_hand) {
            (Some(hands), Some(others)) => hands.add(others),
            (none @ None, others) => *none = others,
            (Some(_), None) => {}
        }
        self.search.add(other.search);
    }
}

/// `actions[]`.
#[derive(Debug, Clone, PartialEq, Eq, Serialize)]
pub struct TurnCount {
    pub turn: i64,
    pub games: i64,
    pub wins: i64,
    #[serde(serialize_with = "kinds")]
    pub kinds: BTreeMap<&'static str, KindCount>,
}

/// `kinds[]`, sans son nom.
#[derive(Debug, Clone, Default, PartialEq, Eq)]
pub struct KindCount {
    pub acts: Acts,
    pub cards: BTreeMap<String, Acts>,
}

/// Les quatre comptes d'un genre, ou d'un genre avec une carte.
#[derive(Debug, Clone, Copy, Default, PartialEq, Eq, Serialize)]
pub struct Acts {
    pub offered: i64,
    pub chosen: i64,
    pub games: i64,
    pub wins: i64,
}

#[derive(Debug, Clone, Default, PartialEq, Eq, Serialize)]
#[serde(rename_all = "camelCase")]
pub struct Measures {
    pub power_played: Measure,
    pub eddies_spent: Measure,
    pub rival_power_defeated: Measure,
    pub gigs_stolen: Measure,
}

/// Une mesure sur toutes les parties, et sa part dans les parties gagnées.
#[derive(Debug, Clone, Copy, Default, PartialEq, Eq, Serialize)]
#[serde(rename_all = "camelCase")]
pub struct Measure {
    pub total: i64,
    pub in_wins: i64,
}

impl Measures {
    fn add(&mut self, other: Measures) {
        self.power_played.add(other.power_played);
        self.eddies_spent.add(other.eddies_spent);
        self.rival_power_defeated.add(other.rival_power_defeated);
        self.gigs_stolen.add(other.gigs_stolen);
    }
}

impl Measure {
    pub(crate) fn add(&mut self, other: Measure) {
        self.total += other.total;
        self.in_wins += other.in_wins;
    }

    pub(crate) fn of(total: i64, won: bool) -> Measure {
        Measure {
            total,
            in_wins: if won { total } else { 0 },
        }
    }
}

impl TurnCount {
    pub(super) fn of(turn: i64) -> TurnCount {
        TurnCount {
            turn,
            games: 0,
            wins: 0,
            kinds: BTreeMap::new(),
        }
    }

    fn add(&mut self, other: TurnCount) {
        self.games += other.games;
        self.wins += other.wins;
        add_rows(&mut self.kinds, other.kinds, |kind, other| {
            kind.acts.add(other.acts);
            add_rows(&mut kind.cards, other.cards, Acts::add);
        });
    }

    /// La partie est finie : elle a atteint ce tour, et compte une fois pour tout ce qui y a été pris.
    pub(super) fn settle(&mut self, won: bool) {
        self.games = 1;
        self.wins = i64::from(won);
        for kind in self.kinds.values_mut() {
            kind.acts.settle(won);
            kind.cards.values_mut().for_each(|card| card.settle(won));
        }
    }
}

impl KindCount {
    /// Le compte de cette carte. Son nom n'est copié que la première fois.
    pub(super) fn card(&mut self, card: &str) -> &mut Acts {
        if !self.cards.contains_key(card) {
            self.cards.insert(card.to_owned(), Acts::default());
        }

        self.cards.get_mut(card).expect("insérée juste au-dessus")
    }
}

impl Acts {
    /// Un choix l'offrait, et l'a pris ou non.
    pub(super) fn take_in(&mut self, chosen: bool) {
        self.offered += 1;
        self.chosen += i64::from(chosen);
    }

    fn add(&mut self, other: Acts) {
        self.offered += other.offered;
        self.chosen += other.chosen;
        self.games += other.games;
        self.wins += other.wins;
    }

    fn settle(&mut self, won: bool) {
        self.games = i64::from(self.chosen > 0);
        self.wins = i64::from(won && self.chosen > 0);
    }
}

/// `kinds[]`, dans l'ordre des clefs du schéma.
#[derive(Serialize)]
struct KindRow<'a> {
    kind: &'a str,
    #[serde(flatten)]
    acts: Acts,
    cards: Vec<ActedCard<'a>>,
}

/// `cards[]`.
#[derive(Serialize)]
struct ActedCard<'a> {
    card: &'a str,
    #[serde(flatten)]
    acts: Acts,
}

fn kinds<S: Serializer>(kinds: &BTreeMap<&'static str, KindCount>, serializer: S) -> Result<S::Ok, S::Error> {
    serializer.collect_seq(kinds.iter().map(|(kind, count)| {
        KindRow {
            kind,
            acts: count.acts,
            cards: count
                .cards
                .iter()
                .map(|(card, &acts)| ActedCard { card, acts })
                .collect(),
        }
    }))
}
