//! Les plays nommés à une campagne (cyberpunk E17/2.4, `document/engine/combos.md#nommer`) : des chaînes que sa configuration écrit
//! elle-même, et que la synthèse écrit quelle que soit leur value, avec leurs débuts et leurs issues.

use serde::Deserialize;

use super::suites::{LONGEST, Suite};
use crate::count::{Form, catalogue};

/// `plays[]` : [l'identité d'une chaîne](Suite), ses cartes dans leur ordre et tout ce qui les lie.
#[derive(Debug, Clone, PartialEq, Eq, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct NamedPlay {
    cards: Vec<String>,
    links: Vec<NamedLink>,
}

/// `links[]` : `from` et `to`, des places dans `cards`.
#[derive(Debug, Clone, Copy, PartialEq, Eq, Deserialize)]
#[serde(deny_unknown_fields)]
struct NamedLink {
    from: usize,
    to: usize,
    form: Form,
}

/// Les chaînes de ces plays ; `Err` dit laquelle n'en est pas une, ou est nommée deux fois. Les liens se lisent dans n'importe quel
/// ordre : ils ne changent pas la chaîne.
pub(super) fn chains(plays: &[NamedPlay]) -> Result<Vec<Suite>, String> {
    let mut chains = Vec::with_capacity(plays.len());
    for (at, play) in plays.iter().enumerate() {
        let chain = play.chain().map_err(|why| format!("« plays[{at}] » : {why}"))?;
        if chains.contains(&chain) {
            return Err(format!("« plays[{at}] » : la même chaîne est nommée deux fois"));
        }
        chains.push(chain);
    }

    Ok(chains)
}

impl NamedPlay {
    fn chain(&self) -> Result<Suite, String> {
        let length = self.cards.len();
        if !(2..=LONGEST).contains(&length) {
            return Err(format!("{length} carte(s), une chaîne en a de 2 à {LONGEST}"));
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
}

/// Le numéro d'une carte au catalogue, qui est trié.
fn number(slug: &str) -> Result<u16, String> {
    let at = catalogue()
        .binary_search(&slug)
        .map_err(|_| format!("la carte « {slug} » est inconnue"))?;

    Ok(u16::try_from(at).expect("le catalogue tient sur seize bits"))
}
