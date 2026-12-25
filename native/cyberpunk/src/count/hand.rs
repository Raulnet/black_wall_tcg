//! La main de départ d'une position (cyberpunk E14/2.4) : `openingHand` de `CampaignSynthesis.schema.json`, à trois grains,
//! chaque ligne avec ses trois sorts (`document/engine/synthesis.md#main`).
//!
//! <a id="la-forme"></a>
//! **Une forme est un nombre d'Units, de Gears et de Programs** (4.1, ADR 0904), et jamais de Legend : le deck d'où la main
//! est piochée (7.9.1) n'en contient aucune (7.3), les trois du joueur étant posées dans leur zone avant (7.7.3).

use std::collections::BTreeMap;

use serde::{Serialize, Serializer};

use super::form::add_rows;
use crate::cards::ast::CardType;
use crate::referee::Guard;
use crate::turn::play_rules;

/// `openingHand`.
#[derive(Debug, Clone, Default, PartialEq, Eq, Serialize)]
pub struct OpeningHandCount {
    /// Chaque main exacte, ses six cartes dans l'ordre de leurs clefs.
    #[serde(serialize_with = "hands")]
    pub hands: BTreeMap<Vec<String>, Fates>,
    /// Chaque carte présente, en un exemplaire ou plus.
    #[serde(serialize_with = "presence")]
    pub presence: BTreeMap<String, Fates>,
    #[serde(serialize_with = "shapes")]
    pub shapes: BTreeMap<Shape, Fates>,
}

/// La forme d'une main ([ce qui n'y est pas](self#la-forme)). Ses champs sont dans l'ordre qui range les lignes.
#[derive(Debug, Clone, Copy, Default, PartialEq, Eq, PartialOrd, Ord, Serialize)]
pub struct Shape {
    pub units: i64,
    pub gears: i64,
    pub programs: i64,
}

/// Les trois sorts d'une main.
#[derive(Debug, Clone, Copy, Default, PartialEq, Eq, Serialize)]
pub struct Fates {
    /// Distribuée et gardée (7.9.2).
    pub kept: Outcome,
    /// Distribuée et changée (7.9.3) : ses victoires sont celles d'une autre main.
    pub mulliganed: Outcome,
    /// Arrivée par le mulligan (7.9.3.3).
    pub received: Outcome,
}

/// Des parties, et celles gagnées.
#[derive(Debug, Clone, Copy, Default, PartialEq, Eq, Serialize)]
pub struct Outcome {
    pub games: i64,
    pub wins: i64,
}

impl OpeningHandCount {
    /// Une partie finie : la main distribuée, et celle du mulligan s'il y en a eu un. Chacune est dans l'ordre de ses clefs.
    pub(super) fn of(dealt: &[String], received: Option<&[String]>, won: bool) -> Result<OpeningHandCount, Guard> {
        let mut count = OpeningHandCount::default();
        match received {
            None => count.take_in(dealt, |fates| &mut fates.kept, won)?,
            Some(received) => {
                count.take_in(dealt, |fates| &mut fates.mulliganed, won)?;
                count.take_in(received, |fates| &mut fates.received, won)?;
            }
        }

        Ok(count)
    }

    pub(super) fn add(&mut self, other: OpeningHandCount) {
        add_rows(&mut self.hands, other.hands, Fates::add);
        add_rows(&mut self.presence, other.presence, Fates::add);
        add_rows(&mut self.shapes, other.shapes, Fates::add);
    }

    /// Le sort est écrit, pas ajouté : une carte en deux exemplaires n'est présente qu'une fois dans la partie.
    fn take_in(&mut self, hand: &[String], fate: fn(&mut Fates) -> &mut Outcome, won: bool) -> Result<(), Guard> {
        let one = Outcome {
            games: 1,
            wins: i64::from(won),
        };
        *fate(self.shapes.entry(Shape::of(hand)?).or_default()) = one;
        for card in hand {
            *fate(self.presence.entry(card.clone()).or_default()) = one;
        }
        *fate(self.hands.entry(hand.to_vec()).or_default()) = one;

        Ok(())
    }
}

impl Fates {
    fn add(&mut self, other: Fates) {
        self.kept.add(other.kept);
        self.mulliganed.add(other.mulliganed);
        self.received.add(other.received);
    }
}

impl Outcome {
    fn add(&mut self, other: Outcome) {
        self.games += other.games;
        self.wins += other.wins;
    }
}

impl Shape {
    fn of(hand: &[String]) -> Result<Shape, Guard> {
        let mut shape = Shape::default();
        for card in hand {
            match play_rules::characteristics(card.as_str())?.card_type {
                CardType::Unit => shape.units += 1,
                CardType::Gear => shape.gears += 1,
                CardType::Program => shape.programs += 1,
                CardType::Legend => {}
            }
        }
        if shape.units + shape.gears + shape.programs != 6 {
            return Err(Guard::invalid(
                "not_an_opening_hand",
                format!("{} : pas six cartes du deck principal (7.3, 7.9.1)", hand.join(", ")),
            ));
        }

        Ok(shape)
    }
}

/// `hands[]`, `presence[]` et `shapes[]`, dans l'ordre des clefs du schéma.
#[derive(Serialize)]
struct HandRow<'a> {
    hand: &'a [String],
    #[serde(flatten)]
    fates: Fates,
}

#[derive(Serialize)]
struct PresenceRow<'a> {
    card: &'a str,
    #[serde(flatten)]
    fates: Fates,
}

#[derive(Serialize)]
struct ShapeRow {
    #[serde(flatten)]
    shape: Shape,
    #[serde(flatten)]
    fates: Fates,
}

fn hands<S: Serializer>(hands: &BTreeMap<Vec<String>, Fates>, serializer: S) -> Result<S::Ok, S::Error> {
    serializer.collect_seq(hands.iter().map(|(hand, &fates)| HandRow { hand, fates }))
}

fn presence<S: Serializer>(presence: &BTreeMap<String, Fates>, serializer: S) -> Result<S::Ok, S::Error> {
    serializer.collect_seq(presence.iter().map(|(card, &fates)| PresenceRow { card, fates }))
}

fn shapes<S: Serializer>(shapes: &BTreeMap<Shape, Fates>, serializer: S) -> Result<S::Ok, S::Error> {
    serializer.collect_seq(shapes.iter().map(|(&shape, &fates)| ShapeRow { shape, fates }))
}
