//! La configuration d'une campagne, format `1.0` : `document/engine/campaign.md` et son schéma
//! (`CampaignConfiguration.schema.json`). Le plugin PHP la valide contre ce schéma avant de l'envoyer ; elle est relue ici
//! entièrement, chaque clef exigée et aucune inconnue, parce qu'une clef ignorée serait une campagne qui ne joue pas ce
//! qu'elle dit.

use std::num::NonZeroUsize;

use serde::{Deserialize, Deserializer, Serialize};
use serde_json::Value;

use super::combos::NamedPlay;
use crate::policy::CpuBehaviour;
use crate::setup::{Imposed, OpeningHand};

/// Le format lu ; la synthèse a [le sien](super::synthesis::FORMAT).
const FORMAT: &str = "1.0";

#[derive(Debug, Clone, PartialEq, Eq, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct Configuration {
    format: String,
    /// Le nom du deck étudié.
    pub deck: String,
    pub opponents: Opponents,
    pub behaviours: Behaviours,
    /// Le nombre de graines jouées contre chaque liste adverse.
    pub seeds: NonZeroUsize,
    pub variants: Vec<Variant>,
    pub synthesis: Vec<Part>,
    /// Les plays du deck étudié à écrire quelle que soit leur value ; absents, aucun. Rien à nommer sans [`Part::Combos`].
    #[serde(default, deserialize_with = "named")]
    pub plays: Option<Vec<NamedPlay>>,
    /// Ceux qui ne servent qu'à [`Part::Journeys`], sans ligne écrite de force ; un counter d'une seule carte en est un.
    #[serde(default, rename = "journeyPlays", deserialize_with = "named")]
    pub journey_plays: Option<Vec<NamedPlay>>,
    /// Le nombre de fils demandé, que le plafond de la machine peut réduire.
    pub threads: NonZeroUsize,
}

/// Des listes nommées, ou toutes celles d'une signature : l'un ou l'autre.
#[derive(Debug, Clone, PartialEq, Eq, Deserialize)]
#[serde(rename_all = "lowercase")]
pub enum Opponents {
    Lists(Vec<String>),
    Signature(String),
}

#[derive(Debug, Clone, Copy, PartialEq, Eq, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct Behaviours {
    #[serde(deserialize_with = "behaviour")]
    pub deck: CpuBehaviour,
    #[serde(deserialize_with = "behaviour")]
    pub opponent: CpuBehaviour,
}

/// Ce que la campagne impose à une partie. Ses champs sont dans l'ordre qui range les lignes de la synthèse, `null` d'abord.
#[derive(Debug, Clone, Copy, PartialEq, Eq, PartialOrd, Ord, Deserialize, Serialize)]
#[serde(deny_unknown_fields, rename_all = "camelCase")]
pub struct Variant {
    #[serde(deserialize_with = "nullable")]
    pub deck_hand: Option<OpeningHand>,
    #[serde(deserialize_with = "nullable")]
    pub opponent_hand: Option<OpeningHand>,
    #[serde(deserialize_with = "nullable")]
    pub first: Option<Player>,
}

/// Le deck étudié, ou l'adversaire.
#[derive(Debug, Clone, Copy, PartialEq, Eq, PartialOrd, Ord, Deserialize, Serialize)]
#[serde(rename_all = "lowercase")]
pub enum Player {
    Deck,
    Opponent,
}

/// Une partie de la synthèse, comptée seulement si elle est demandée.
#[derive(Debug, Clone, Copy, PartialEq, Eq, Deserialize)]
#[serde(rename_all = "snake_case")]
pub enum Part {
    Actions,
    Measures,
    OpeningHand,
    Variants,
    Values,
    Combos,
    /// Les issues des débuts des chaînes ; rien à lire sans [`Part::Combos`].
    Starts,
    /// Ce que les cartes ont pris à l'adversaire ; rien à marquer sans [`Part::Combos`].
    Counters,
    /// Ce que l'adversaire a joué pendant chaque issue ; il lui faut [`Part::Starts`], dont ce sont les issues, et
    /// [`Part::Counters`], qui marque ses cartes.
    RivalPlays,
    /// Le nombre d'Units et les vols possibles, à côté de la Power ; il lui faut des lignes où s'écrire, celles de [`Part::Values`] ou
    /// de [`Part::Combos`].
    Units,
    /// Le parcours de chaque siège, la suite des plays nommés qu'il a joués dans une partie ; il est à côté des chaînes de
    /// [`Part::Combos`].
    Journeys,
    /// La suite d'un BREAK : le nouveau plan ouvert et l'ancien rejoint ; il lui faut [`Part::Journeys`], dont un pas est un plan.
    /// Elle complète aussi les issues de [`Part::Starts`], si elles sont demandées.
    After,
    /// Ce que chaque chaîne rapporte, relevé par relevé ; il lui faut [`Part::Combos`], dont ce sont les lignes.
    Gains,
}

impl Behaviours {
    /// Si l'un des deux joueurs cherche : la synthèse porte alors les comptes de sa recherche.
    pub fn searches(self) -> bool {
        [self.deck, self.opponent].contains(&CpuBehaviour::Mcts)
    }
}

impl Player {
    /// Le siège qu'il tient dans toute partie d'une campagne : le deck étudié est au siège 0.
    pub fn seat(self) -> i64 {
        match self {
            Player::Deck => 0,
            Player::Opponent => 1,
        }
    }
}

impl Variant {
    /// La variante dite en sièges, comme le moteur l'impose.
    pub fn imposed(self) -> Imposed {
        Imposed {
            hands: [self.deck_hand, self.opponent_hand],
            first: self.first.map(Player::seat),
        }
    }
}

impl Configuration {
    /// Lit la configuration ; `Err` dit ce qui n'y tient pas.
    pub fn read(value: &Value) -> Result<Configuration, String> {
        let read = Configuration::deserialize(value).map_err(|error| error.to_string())?;
        if read.format != FORMAT {
            return Err(format!("« format » vaut {}, ce moteur lit {FORMAT}", read.format));
        }
        if read.variants.is_empty() {
            return Err("« variants » est vide, une campagne en joue au moins une".to_owned());
        }
        if matches!(&read.opponents, Opponents::Lists(lists) if lists.is_empty()) {
            return Err("« opponents.lists » est vide".to_owned());
        }
        let twice = match &read.opponents {
            Opponents::Lists(lists) if repeated(lists) => Some("opponents.lists"),
            _ if repeated(&read.variants) => Some("variants"),
            _ if repeated(&read.synthesis) => Some("synthesis"),
            _ => None,
        };

        for (part, what) in [
            (Part::Starts, "« starts » sans « combos », dont ce sont les débuts"),
            (
                Part::Counters,
                "« counters » sans « combos », qui en porte l'échelle et la limite",
            ),
            (
                Part::Journeys,
                "« journeys » sans « combos », qui en porte l'échelle et la limite",
            ),
            (Part::Gains, "« gains » sans « combos », dont il complète les chaînes"),
        ] {
            if read.asks(part) && !read.asks(Part::Combos) {
                return Err(format!("« synthesis » demande {what}"));
            }
        }
        if read.asks(Part::RivalPlays) && !(read.asks(Part::Starts) && read.asks(Part::Counters)) {
            return Err(
                "« synthesis » demande « rival_plays » sans « starts », dont ce sont les issues, et « counters », \
                 qui en marque les cartes"
                    .to_owned(),
            );
        }

        if read.asks(Part::After) && !read.asks(Part::Journeys) {
            return Err(
                "« synthesis » demande « after » sans « journeys », dont un pas est le nouveau plan".to_owned(),
            );
        }

        if read.asks(Part::Units) && !(read.asks(Part::Values) || read.asks(Part::Combos)) {
            return Err(
                "« synthesis » demande « units » sans « values » ni « combos », dont il complète les lignes"
                    .to_owned(),
            );
        }

        for (key, plays, part, what) in [
            (
                "plays",
                &read.plays,
                Part::Combos,
                "« combos », qui en écrit les lignes",
            ),
            (
                "journeyPlays",
                &read.journey_plays,
                Part::Journeys,
                "« journeys », qui seul les lit",
            ),
        ] {
            match plays {
                Some(plays) if plays.is_empty() => {
                    return Err(format!(
                        "« {key} » est vide : une campagne qui ne nomme aucun play n'écrit pas la clef"
                    ));
                }
                Some(_) if !read.asks(part) => return Err(format!("« {key} » sans {what}")),
                _ => {}
            }
        }

        match twice {
            Some(key) => Err(format!("« {key} » porte deux fois la même valeur")),
            None => Ok(read),
        }
    }

    pub fn asks(&self, part: Part) -> bool {
        self.synthesis.contains(&part)
    }
}

fn repeated<T: PartialEq>(values: &[T]) -> bool {
    values
        .iter()
        .enumerate()
        .any(|(at, value)| values[..at].contains(value))
}

/// Un `Option` dont la clef doit être écrite : sans ce lecteur, `serde` lirait une clef absente comme `null`.
fn nullable<'de, D: Deserializer<'de>, T: Deserialize<'de>>(deserializer: D) -> Result<Option<T>, D::Error> {
    Option::deserialize(deserializer)
}

/// Une clef qui peut manquer et ne se lit pas `null`.
fn named<'de, D: Deserializer<'de>>(deserializer: D) -> Result<Option<Vec<NamedPlay>>, D::Error> {
    Vec::deserialize(deserializer).map(Some)
}

fn behaviour<'de, D: Deserializer<'de>>(deserializer: D) -> Result<CpuBehaviour, D::Error> {
    let name = String::deserialize(deserializer)?;

    CpuBehaviour::from_name(&name).map_err(|unknown| serde::de::Error::custom(unknown.message))
}
