//! Les plays nommés à une campagne (cyberpunk E17/2.4, E18/2.1, `document/engine/combos.md#nommer`), que sa configuration écrit
//! elle-même. Ceux de `plays` sont des chaînes que la synthèse écrit quelle que soit leur value, avec leurs débuts et leurs issues ;
//! ceux de `journeyPlays` ne servent qu'au [parcours](super::journeys), et un counter d'une seule carte en est un.

use std::collections::HashSet;

use serde::{Deserialize, Deserializer, Serialize};

use super::suites::{Hashing, LONGEST, Suite};
use crate::count::{Form, Stance, Target, catalogue};

/// `plays[]` et `journeyPlays[]` : [l'identité d'une chaîne](Suite), ses cartes dans leur ordre et tout ce qui les lie.
#[derive(Debug, Clone, PartialEq, Eq, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct NamedPlay {
    cards: Vec<String>,
    links: Vec<NamedLink>,
    /// Absente quand rien ne demande le parcours ; `Some(None)` : la bibliothèque ne dit rien de ce play.
    #[serde(default, deserialize_with = "written")]
    intention: Option<Option<Intention>>,
}

/// `links[]` : `from` et `to`, des places dans `cards`.
#[derive(Debug, Clone, Copy, PartialEq, Eq, Deserialize)]
#[serde(deny_unknown_fields)]
struct NamedLink {
    from: usize,
    to: usize,
    form: Form,
}

/// L'intention d'un play, telle que l'index des plays l'écrit : reçue et recopiée. Son ordre range les pas d'un même pool : les
/// catégories, puis les counters, chacun par sa forme puis ses cibles.
#[derive(Debug, Clone, PartialEq, Eq, PartialOrd, Ord, Deserialize, Serialize)]
#[serde(deny_unknown_fields)]
pub(super) struct Intention {
    categories: Vec<Category>,
    #[serde(default, skip_serializing_if = "Vec::is_empty")]
    counters: Vec<Countering>,
}

#[derive(Debug, Clone, Copy, PartialEq, Eq, PartialOrd, Ord, Deserialize, Serialize)]
#[serde(rename_all = "lowercase")]
enum Category {
    Chain,
    Counter,
}

#[derive(Debug, Clone, PartialEq, Eq, PartialOrd, Ord, Deserialize, Serialize)]
#[serde(deny_unknown_fields)]
struct Countering {
    form: Stance,
    targets: Vec<Target>,
}

/// Un play lu.
#[derive(Debug, Clone)]
pub(super) struct Named {
    pub(super) suite: Suite,
    pub(super) intention: Option<Intention>,
}

/// Ce qu'une configuration nomme.
#[derive(Debug, Default)]
pub(super) struct Names {
    /// Ceux de `plays`, dont la ligne s'écrit.
    pub(super) lines: Vec<Named>,
    /// Ceux de `journeyPlays`.
    pub(super) others: Vec<Named>,
}

/// Lit les deux clefs ; `Err` dit quel play ne tient pas, ou est nommé deux fois. Les liens se lisent dans n'importe quel ordre : ils ne
/// changent pas la chaîne. `journeys` et `counters` : ce que la synthèse demande.
pub(super) fn read(
    plays: &[NamedPlay],
    journey_plays: &[NamedPlay],
    journeys: bool,
    counters: bool,
) -> Result<Names, String> {
    let mut names = Names::default();
    let mut read: HashSet<Suite, Hashing> = HashSet::default();
    for (key, plays, into) in [
        ("plays", plays, &mut names.lines),
        ("journeyPlays", journey_plays, &mut names.others),
    ] {
        for (at, play) in plays.iter().enumerate() {
            let refused = |why: String| format!("« {key}[{at}] » : {why}");
            let suite = play.chain().map_err(refused)?;
            let intention = play.intention(journeys).map_err(refused)?;
            if play.cards.len() == 1 {
                if key == "plays" {
                    return Err(refused(
                        "une carte seule n'a pas de ligne de chaîne, elle se nomme dans « journeyPlays »".to_owned(),
                    ));
                }
                if !intention.as_ref().is_some_and(Intention::counters) {
                    return Err(refused(
                        "une carte seule n'est un play que si son intention est « counter »".to_owned(),
                    ));
                }
                if !counters {
                    return Err(refused(
                        "un counter d'une seule carte se nomme avec « counters », qui relève s'il a agi".to_owned(),
                    ));
                }
            }
            if !read.insert(suite) {
                return Err(refused("la même chaîne est nommée deux fois".to_owned()));
            }
            into.push(Named { suite, intention });
        }
    }

    Ok(names)
}

impl NamedPlay {
    fn chain(&self) -> Result<Suite, String> {
        let length = self.cards.len();
        if !(1..=LONGEST).contains(&length) {
            return Err(format!("{length} carte(s), un play en a de 1 à {LONGEST}"));
        }
        let masks = self.masks()?;
        let mut chain = Suite::starting(number(&self.cards[0])?);
        for (place, card) in self.cards.iter().enumerate().skip(1) {
            if masks[place] == [0; LONGEST] {
                return Err(format!("rien ne lie la carte {place} à une carte d'avant"));
            }
            chain = chain.then(place, number(card)?, masks[place]);
        }

        Ok(chain)
    }

    /// Ce qui lie chaque place à chacune de celles d'avant.
    fn masks(&self) -> Result<[[u8; LONGEST]; LONGEST], String> {
        let mut masks = [[0; LONGEST]; LONGEST];
        for &NamedLink { from, to, form } in &self.links {
            if from == to || from.max(to) >= self.cards.len() {
                return Err(format!("un lien de {from} à {to}, qui ne sont pas deux de ses cartes"));
            }
            let mask = &mut masks[from.max(to)][from.min(to)];
            let bit = form.bit(from > to);
            if *mask & bit != 0 {
                return Err(format!("le même lien de {from} à {to} deux fois"));
            }
            *mask |= bit;
        }

        Ok(masks)
    }

    /// Demandée par le parcours, qui en fait [un pas](super::journeys), et par lui seul.
    fn intention(&self, journeys: bool) -> Result<Option<Intention>, String> {
        match (&self.intention, journeys) {
            (None, false) => Ok(None),
            (None, true) => Err("sans « intention », que « journeys » demande".to_owned()),
            (Some(_), false) => Err("« intention » ne se lit qu'avec « journeys »".to_owned()),
            (Some(None), true) => Ok(None),
            (Some(Some(intention)), true) => {
                if intention.categories.is_empty() || intention.counters() == intention.counters.is_empty() {
                    return Err(
                        "une intention a une catégorie au moins, et des counters avec « counter » seulement"
                            .to_owned(),
                    );
                }

                Ok(Some(intention.clone()))
            }
        }
    }
}

impl Intention {
    fn counters(&self) -> bool {
        self.categories.contains(&Category::Counter)
    }
}

/// Une clef qui peut manquer et se lire `null`, sans que l'un se prenne pour l'autre.
fn written<'de, D: Deserializer<'de>>(deserializer: D) -> Result<Option<Option<Intention>>, D::Error> {
    Option::deserialize(deserializer).map(Some)
}

/// Le numéro d'une carte au catalogue, qui est trié.
fn number(slug: &str) -> Result<u16, String> {
    let at = catalogue()
        .binary_search(&slug)
        .map_err(|_| format!("la carte « {slug} » est inconnue"))?;

    Ok(u16::try_from(at).expect("le catalogue tient sur seize bits"))
}
