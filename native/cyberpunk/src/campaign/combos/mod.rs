//! Les combos d'une campagne (cyberpunk E15/3.3) : la partie `combos` d'une position, dont `document/engine/combos.md` est le
//! contrat.
//!
//! <a id="deux-temps"></a>
//! **Rien n'est compté pendant que les parties se jouent.** Classer par value demande d'avoir tout compté avant de couper : une
//! suite peu jouée peut monter. Chaque partie ne laisse donc que ses tours ([`record`]), environ 3 Ko avec le compte qui suit, et le
//! compte se fait après, un siège à la fois ([`count`]) :
//!
//! 1. un premier passage sur les parties additionne, pour CHAQUE suite, sa value et ses parties — deux nombres ;
//! 2. la coupe garde les `limit` premières de la famille, toutes longueurs confondues et chacune à value positive, et leurs débuts ;
//! 3. un second passage ne cherche que celles-là, et en compte tout : les façons ne le sont donc que des combos gardées.
//!
//! Les suites hors du graphe ne passent par là que si la configuration demande `outside` ; elles ont alors leur propre coupe, et n'en
//! changent aucune aux combos.
//!
//! **Le partage des fils n'y change rien** : un siège d'une position est compté par un seul fil, sur toutes ses parties, et ce
//! qu'il additionne ne dépend pas de leur ordre.

pub(super) mod count;
pub(super) mod record;
mod suites;
#[cfg(test)]
mod tests;

use serde::{Deserialize, Serialize};
use serde_json::Value;

use super::synthesis::Position;
use crate::count::{ValueTurn, catalogue};
use crate::whole_game::MAX_TURNS;

/// Ce que PHP envoie pour compter les combos : le service n'a ni l'index des interactions, ni `values.json`.
#[derive(Debug, Clone)]
pub struct Asked {
    limit: usize,
    links: Links,
    readings: Readings,
}

/// Quelles cartes sont liées : une case par couple de cartes du corpus, dans les deux sens.
#[derive(Debug, Clone)]
struct Links {
    linked: Vec<bool>,
    cards: usize,
}

/// L'échelle d'une value, dans l'ordre des clefs de `points`.
#[derive(Debug, Clone, Deserialize)]
#[serde(deny_unknown_fields)]
struct Readings {
    eddies: Scale,
    cards: Scale,
    power: Scale,
    gigs: Scale,
}

/// Ce que vaut une unité d'un relevé, et ce que la règle en donne : aucune ligne, rien.
#[derive(Debug, Clone, Deserialize)]
#[serde(deny_unknown_fields)]
struct Scale {
    points: u32,
    lines: Vec<Line>,
}

/// Au tour `t` du joueur, `constant + perTurn × t`, `maximum` au plus.
#[derive(Debug, Clone, Deserialize)]
#[serde(deny_unknown_fields, rename_all = "camelCase")]
struct Line {
    position: Position,
    from_turn: i64,
    #[serde(default)]
    to_turn: Option<i64>,
    constant: u32,
    per_turn: u32,
    #[serde(default)]
    maximum: Option<u32>,
}

/// La clef `points`.
#[derive(Debug, Clone, Copy, Serialize)]
struct Points {
    eddies: u32,
    cards: u32,
    power: u32,
    gigs: u32,
}

#[derive(Deserialize)]
#[serde(deny_unknown_fields)]
struct Body {
    limit: usize,
    links: Vec<(String, String)>,
    readings: Readings,
}

impl Asked {
    /// Lit la clef `combos` d'une requête ; `Err` dit ce qui n'y tient pas.
    pub fn read(value: &Value) -> Result<Asked, String> {
        let Body { limit, links, readings } = Body::deserialize(value).map_err(|error| error.to_string())?;
        if limit == 0 {
            return Err("« limit » est un entier d'au moins 1".to_owned());
        }
        for (name, scale) in [
            ("eddies", &readings.eddies),
            ("cards", &readings.cards),
            ("power", &readings.power),
            ("gigs", &readings.gigs),
        ] {
            scale.covers().map_err(|why| format!("« readings.{name} » : {why}"))?;
        }

        Ok(Asked {
            limit,
            links: Links::of(&links)?,
            readings,
        })
    }

    /// L'avance d'un joueur à la fin de son tour `turn` (`combos.md#chiffrer`), en points.
    fn lead(&self, reading: &ValueTurn, position: Position, turn: i64) -> i64 {
        let Readings {
            eddies,
            cards,
            power,
            gigs,
        } = &self.readings;

        [
            (eddies, reading.eddies),
            (cards, reading.cards_received),
            (power, reading.attack_power),
            (gigs, reading.gigs),
        ]
        .into_iter()
        .map(|(scale, read)| i64::from(scale.points) * (read.sum - scale.given(position, turn)))
        .sum()
    }

    fn points(&self) -> Points {
        Points {
            eddies: self.readings.eddies.points,
            cards: self.readings.cards.points,
            power: self.readings.power.points,
            gigs: self.readings.gigs.points,
        }
    }
}

impl Scale {
    /// Des lignes disent chaque tour des deux positions une fois ; un tour sans ligne vaudrait zéro en silence.
    fn covers(&self) -> Result<(), String> {
        if self.lines.is_empty() {
            return Ok(());
        }
        for position in [Position::First, Position::Second] {
            for turn in 1..=MAX_TURNS {
                let lines = self.lines.iter().filter(|line| line.holds(position, turn)).count();
                if lines != 1 {
                    return Err(format!(
                        "{lines} ligne(s) au tour {turn}, position {position:?}, il en faut une"
                    ));
                }
            }
        }

        Ok(())
    }

    fn given(&self, position: Position, turn: i64) -> i64 {
        let line = self.lines.iter().find(|line| line.holds(position, turn));

        line.map_or(0, |line| {
            let amount = i64::from(line.constant) + i64::from(line.per_turn) * turn;
            line.maximum.map_or(amount, |maximum| amount.min(i64::from(maximum)))
        })
    }
}

impl Line {
    fn holds(&self, position: Position, turn: i64) -> bool {
        self.position == position && self.from_turn <= turn && self.to_turn.is_none_or(|last| turn <= last)
    }
}

impl Links {
    fn of(pairs: &[(String, String)]) -> Result<Links, String> {
        let cards = catalogue().len();
        let number = |slug: &str| {
            let found = catalogue().binary_search(&slug);
            found.map_err(|_| format!("« links » nomme {slug}, qui n'est pas une carte du corpus"))
        };
        let mut linked = vec![false; cards * cards];
        for (one, other) in pairs {
            let (one, other) = (number(one)?, number(other)?);
            linked[one * cards + other] = true;
            linked[other * cards + one] = true;
        }

        Ok(Links { linked, cards })
    }

    fn between(&self, one: u16, other: u16) -> bool {
        self.linked[usize::from(one) * self.cards + usize::from(other)]
    }
}
