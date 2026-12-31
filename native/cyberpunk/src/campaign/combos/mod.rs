//! Les chaînes d'une campagne (cyberpunk E17/2.8) : la partie `combos` d'une position, dont `document/engine/combos.md` est le
//! contrat.
//!
//! <a id="deux-temps"></a>
//! **Rien n'est compté pendant que les parties se jouent.** Classer par value demande d'avoir tout compté avant de couper : une
//! chaîne peu jouée peut monter. Chaque partie ne laisse donc que ses tours et ses liens ([`record`]), et le compte se fait après, un
//! siège à la fois ([`count`]) :
//!
//! 1. un premier passage sur les parties additionne, pour CHAQUE chaîne, sa value et ses parties — deux nombres ;
//! 2. la coupe garde les `limit` premières, toutes longueurs confondues et chacune à value positive, et leurs débuts ;
//! 3. un second passage ne cherche que celles-là, et en compte tout : les façons et les racines ouvertes ne le sont donc que des
//!    chaînes gardées.
//!
//! Les [issues des débuts](issues), demandées, sont un passage de plus entre la coupe et le second : elle dit quels débuts lire, et
//! chacun se lit sur toutes les cartes liées de la partie, écrites ou non.
//!
//! [Le contre](replies), demandé avec elles, se lit au même passage : ce que l'adversaire a joué pendant chaque issue.
//!
//! [Les counters](counters), demandés, sont un passage à part, et une ligne de plus sur les chaînes gardées.
//!
//! [Les plays nommés](named) s'ajoutent à ce que la coupe garde, pour le deck étudié seul : la suite les compte comme elle.
//!
//! [Le parcours](journeys), demandé, est un passage à part : les plays nommés que chaque siège a joués dans une partie, à la suite.
//!
//! [La suite d'un BREAK](after), demandée avec lui, complète ses lignes et les issues des débuts : le nouveau plan ouvert, l'ancien rejoint.
//!
//! **Le partage des fils n'y change rien** : un siège d'une position est compté par un seul fil, sur toutes ses parties, et ce
//! qu'il additionne ne dépend pas de leur ordre.

mod after;
pub(super) mod count;
mod counters;
mod issues;
mod journeys;
mod named;
pub(super) mod record;
mod replies;
mod suites;
#[cfg(test)]
mod tests;

pub use named::NamedPlay;

use serde::{Deserialize, Serialize};
use serde_json::Value;

use super::synthesis::Position;
use crate::count::ValueTurn;
use crate::whole_game::MAX_TURNS;

/// Ce que PHP envoie pour compter les chaînes : le service n'a pas `values.json`.
#[derive(Debug, Clone)]
pub struct Asked {
    limit: usize,
    /// Combien de counters d'une seule carte écrire ; `None` : ils ne sont pas demandés.
    pub(super) counters: Option<usize>,
    /// Si la configuration demande [le contre](replies) : elle seule le dit, la requête n'en règle rien.
    pub(super) rival_plays: bool,
    /// Si elle demande le nombre d'Units et les vols possibles : aucune value ne les lit.
    pub(super) units: bool,
    /// Si elle demande [ce que chaque chaîne rapporte](count) : ces sommes redisent la value relevé par relevé, elle ne les lit pas.
    pub(super) gains: bool,
    /// Les chaînes que la configuration [nomme](named), écrites quelle que soit leur value.
    named: Vec<suites::Suite>,
    /// Ce que [le parcours](journeys) reconnaît ; `None` : il n'est pas demandé.
    journeys: Option<journeys::Steps>,
    /// Si elle demande [la suite d'un BREAK](after), que ces pas font lire.
    pub(super) after: bool,
    readings: Readings,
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
#[serde(deny_unknown_fields, rename_all = "camelCase")]
struct Body {
    limit: usize,
    #[serde(default)]
    counters_limit: Option<usize>,
    readings: Readings,
}

impl Asked {
    /// Lit la clef `combos` d'une requête ; `Err` dit ce qui n'y tient pas.
    pub fn read(value: &Value) -> Result<Asked, String> {
        let Body {
            limit,
            counters_limit: counters,
            readings,
        } = Body::deserialize(value).map_err(|error| error.to_string())?;
        for (name, limit) in [("limit", Some(limit)), ("countersLimit", counters)] {
            if limit == Some(0) {
                return Err(format!("« {name} » est un entier d'au moins 1"));
            }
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
            counters,
            rival_plays: false,
            units: false,
            gains: false,
            named: Vec::new(),
            journeys: None,
            after: false,
            readings,
        })
    }

    /// Nomme les plays de la configuration, ceux dont la ligne s'écrit et ceux du seul parcours ; `Err` dit lequel n'en est pas un.
    /// `journeys` : si le parcours est demandé, même sans play nommé.
    pub(super) fn name(
        &mut self,
        plays: &[NamedPlay],
        journey_plays: &[NamedPlay],
        journeys: bool,
    ) -> Result<(), String> {
        let names = named::read(plays, journey_plays, journeys, self.counters.is_some())?;
        self.journeys = journeys.then(|| journeys::Steps::of(names.lines.iter().chain(&names.others)));
        self.named = names.lines.into_iter().map(|play| play.suite).collect();

        Ok(())
    }

    /// L'avance d'un joueur à la fin de son tour `turn` (`combos.md#chiffrer`), en points, et ce dont elle est faite : chacun des quatre
    /// relevés, moins ce que la règle en donne, dans l'ordre des huit sommes (`combos.md#gains`).
    fn lead(&self, reading: &ValueTurn, position: Position, turn: i64) -> (i64, [i64; 4]) {
        let Readings {
            eddies,
            cards,
            power,
            gigs,
        } = &self.readings;
        let read = [
            (eddies, reading.eddies),
            (cards, reading.cards_received),
            (gigs, reading.gigs),
            (power, reading.attack_power),
        ];
        let above = read.map(|(scale, read)| read.sum - scale.given(position, turn));
        let points = read
            .iter()
            .zip(above)
            .map(|((scale, _), one)| i64::from(scale.points) * one);

        (points.sum(), above)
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
