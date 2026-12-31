//! La suite d'un BREAK (cyberpunk E18/2.2, `document/playbook/README.md#suite-break`) : ce qu'un siège a joué, jusqu'à la fin de la
//! partie, après avoir laissé se fermer la fenêtre d'un [parcours](super::journeys) ou d'un [début de chaîne](super::issues).
//!
//! **Deux faits, qui ne s'excluent pas** : le nouveau plan qu'il a ouvert, et l'ancien, s'il l'a rejoint. Chacun compte à lui seul toutes
//! les parties interrompues.
//!
//! <a id="taille"></a>
//! **Rien n'est tenu par partie** : ce qui grandit est le nombre de plans, de cartes et d'écarts différents, que bornent les noms donnés
//! à la campagne, les cartes de la liste et les tours d'une partie.

use std::collections::{BTreeMap, BTreeSet};

use serde::{Serialize, Serializer};

use super::issues::{Games, Valued};
use super::journeys::{Once, Step, Steps};
use super::record::Seen;
use super::suites::Board;
use crate::count::catalogue;

/// `interrupted.after`.
#[derive(Debug, Default, Serialize)]
#[serde(rename_all = "camelCase")]
pub(super) struct After {
    /// Par numéro du pas ouvert.
    #[serde(serialize_with = "values")]
    opened: BTreeMap<u16, Opened>,
    not_opened: Games,
    #[serde(serialize_with = "rejoined")]
    rejoined: BTreeMap<Way, Rejoined>,
    not_rejoined: Games,
}

/// `opened[]`.
#[derive(Debug, Serialize)]
struct Opened {
    #[serde(flatten)]
    step: Step,
    #[serde(flatten)]
    sequel: Sequel,
}

/// Comment l'ancien plan est rejoint, dans l'ordre des lignes.
#[derive(Debug, Clone, Copy, PartialEq, Eq, PartialOrd, Ord)]
enum Way {
    /// Depuis sa première carte.
    Start,
    /// Là où il a été quitté, par cette carte.
    Left(u16),
}

/// `rejoined[]`, sans sa façon.
#[derive(Debug, Default, Serialize)]
#[serde(rename_all = "camelCase")]
struct Rejoined {
    #[serde(flatten)]
    sequel: Sequel,
    after_opened: Games,
    bridge: Bridge,
}

/// Des parties, leur value depuis le BREAK, et leurs écarts en tours.
#[derive(Debug, Default, Serialize)]
struct Sequel {
    #[serde(flatten)]
    valued: Valued,
    #[serde(serialize_with = "gaps")]
    gaps: BTreeMap<usize, Games>,
}

/// `bridge` : les parties sans rien entre le BREAK et le retour, et celles de chaque carte jouée entre les deux.
#[derive(Debug, Default, Serialize)]
struct Bridge {
    none: i64,
    #[serde(serialize_with = "cards")]
    cards: BTreeMap<u16, i64>,
}

/// L'ancien plan rejoué tout entier après le BREAK, ou son dernier pas : le rang de sa première carte, et son dernier tour.
#[derive(Debug, Clone, Copy)]
pub(super) struct Replay {
    pub(super) rank: usize,
    pub(super) to: usize,
}

/// Une partie où un plan a eu son BREAK.
pub(super) struct Break<'a> {
    pub(super) game: &'a Seen<'a>,
    pub(super) board: &'a Board,
    /// Le tour à la fin duquel la fenêtre s'est fermée.
    pub(super) closing: usize,
    /// Les rangs des cartes où le plan a été quitté.
    pub(super) left: &'a [usize],
    /// Le premier pas nouveau commencé après.
    pub(super) new: Option<&'a Once>,
    /// Le premier retour depuis sa première carte.
    pub(super) start: Option<Replay>,
    /// La première fois où son dernier pas est rejoué, s'il n'est pas aussi le premier.
    pub(super) last: Option<Replay>,
}

impl Break<'_> {
    /// Le premier retour, par la place de sa première carte. La même carte peut en faire plusieurs : depuis la première carte d'abord,
    /// puis la carte qui se lie, puis le dernier pas rejoué.
    fn rejoined(&self) -> Option<(Way, Replay)> {
        let plays = &self.board.plays;
        let linked = (0..plays.len())
            .skip_while(|&rank| plays[rank].0 <= self.closing)
            .find(|&rank| self.board.linked(self.left, rank).is_some())
            .map(|rank| Replay {
                rank,
                to: plays[rank].0,
            });
        let left = |again: Replay| (Way::Left(plays[again.rank].1), again);

        // `min_by_key` rend le premier de deux égaux.
        [
            self.start.map(|again| (Way::Start, again)),
            linked.map(left),
            self.last.map(left),
        ]
        .into_iter()
        .flatten()
        .min_by_key(|(_, again)| again.rank)
    }
}

impl After {
    pub(super) fn take_in(&mut self, steps: &Steps, one: &Break<'_>) {
        let (won, plays) = (one.game.won, &one.board.plays);
        let value = |to: usize| one.game.value(one.closing + 1, to);
        match one.new {
            Some(new) => {
                let row = self.opened.entry(new.step).or_insert_with(|| Opened {
                    step: steps.step(new.step).clone(),
                    sequel: Sequel::default(),
                });
                row.sequel.add(new.from - one.closing, value(new.to), won);
            }
            None => self.not_opened.add(won),
        }
        let Some((way, again)) = one.rejoined() else {
            return self.not_rejoined.add(won);
        };
        let row = self.rejoined.entry(way).or_default();
        row.sequel.add(plays[again.rank].0 - one.closing, value(again.to), won);
        if one.new.is_some_and(|new| new.root() < again.rank) {
            row.after_opened.add(won);
        }
        let between = plays[..again.rank].iter().rev();
        row.bridge.add(
            between
                .take_while(|play| play.0 > one.closing)
                .map(|play| play.1)
                .collect(),
        );
    }
}

impl Sequel {
    fn add(&mut self, gap: usize, value: i64, won: bool) {
        self.valued.add(value, won);
        self.gaps.entry(gap).or_default().add(won);
    }
}

impl Bridge {
    /// Les cartes différentes jouées dans une partie.
    fn add(&mut self, played: BTreeSet<u16>) {
        self.none += i64::from(played.is_empty());
        for card in played {
            *self.cards.entry(card).or_default() += 1;
        }
    }
}

fn values<S: Serializer>(opened: &BTreeMap<u16, Opened>, serializer: S) -> Result<S::Ok, S::Error> {
    serializer.collect_seq(opened.values())
}

fn rejoined<S: Serializer>(rejoined: &BTreeMap<Way, Rejoined>, serializer: S) -> Result<S::Ok, S::Error> {
    #[derive(Serialize)]
    struct Row<'a> {
        from: &'static str,
        #[serde(skip_serializing_if = "Option::is_none")]
        card: Option<&'static str>,
        #[serde(flatten)]
        rejoined: &'a Rejoined,
    }

    serializer.collect_seq(rejoined.iter().map(|(way, rejoined)| match *way {
        Way::Start => Row {
            from: "start",
            card: None,
            rejoined,
        },
        Way::Left(card) => Row {
            from: "left",
            card: Some(catalogue()[usize::from(card)]),
            rejoined,
        },
    }))
}

fn gaps<S: Serializer>(gaps: &BTreeMap<usize, Games>, serializer: S) -> Result<S::Ok, S::Error> {
    #[derive(Serialize)]
    struct Gap {
        turns: usize,
        #[serde(flatten)]
        games: Games,
    }

    serializer.collect_seq(gaps.iter().map(|(&turns, &games)| Gap { turns, games }))
}

fn cards<S: Serializer>(cards: &BTreeMap<u16, i64>, serializer: S) -> Result<S::Ok, S::Error> {
    #[derive(Serialize)]
    struct Card {
        card: &'static str,
        games: i64,
    }

    serializer.collect_seq(cards.iter().map(|(&card, &games)| Card {
        card: catalogue()[usize::from(card)],
        games,
    }))
}
