//! La forme des comptes : une position de `CampaignSynthesis.schema.json` (format `1.0`), à la clef près. Une ligne est
//! rangée sous son NOM — `BTreeMap` est un tableau PHP trié par clef à chaque insertion —, donc deux positions
//! s'additionnent ligne à ligne et s'écrivent dans l'ordre que la synthèse demande (les octets du nom).

use std::collections::BTreeMap;

use serde::{Serialize, Serializer};

use super::hand::OpeningHandCount;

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

#[derive(Debug, Clone, PartialEq, Eq, Serialize)]
#[serde(rename_all = "camelCase")]
pub struct Measures {
    pub power_played: Measure,
    pub eddies_spent: Measure,
    pub rival_power_defeated: Measure,
    pub gigs_stolen: Measure,
}

/// Une mesure sur toutes les parties, et sa part dans les parties gagnées.
#[derive(Debug, Clone, Copy, PartialEq, Eq, Serialize)]
#[serde(rename_all = "camelCase")]
pub struct Measure {
    pub total: i64,
    pub in_wins: i64,
}

impl Measure {
    pub(super) fn of(total: i64, won: bool) -> Measure {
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
