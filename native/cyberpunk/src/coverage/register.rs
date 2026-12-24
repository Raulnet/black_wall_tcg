//! **Le registre du moteur** — `resources/engine-coverage/cyberpunk_tcg.json`, suivi : ce que le moteur exécute de
//! chaque ligne de chaque carte, et un total par Set (cyberpunk E12/3.5).
//!
//! Il se tire du verdict de [`Coverage`], à un ajustement près ([`filled`]) : les options d'un choix ont l'état de la
//! ligne dont elles remplissent le choix. Le fichier `data/coverage.json`, que le moteur lit, garde le verdict brut.
//!
//! Une carte compte dans chaque Set de ses impressions. L'exécutable `engine-coverage` l'écrit et le vérifie ; le
//! backlog des mécaniques (PHP) le lit, et ne lit que lui.

use std::collections::BTreeMap;

use serde::Serialize;
use serde_json::Value;
use serde_json::ser::{PrettyFormatter, Serializer};

use super::{Cause, Coverage, State, Verdict};
use crate::cards::ast::{Line, LineGenre};
use crate::cards::{CardAst, CardBook, SCHEMA_VERSIONS};

/// Le chemin du fichier suivi, depuis la racine du dépôt.
pub const PATH: &str = "resources/engine-coverage/cyberpunk_tcg.json";

/// Le registre, ses clefs dans l'ordre du fichier.
#[derive(Debug, Serialize)]
#[serde(rename_all = "camelCase")]
pub struct Register {
    game: &'static str,
    card_ast: &'static [&'static str],
    causes: &'static [Cause],
    executes: Vec<String>,
    pub total: Counts,
    pub sets: BTreeMap<String, Counts>,
    cards: Vec<Entry>,
}

#[derive(Debug, Serialize)]
struct Entry {
    card: String,
    sets: Vec<String>,
    lines: Vec<Verdict>,
}

/// Les comptes d'un Set, ou du corpus entier. `lines` ne compte que les lignes de capacité.
#[derive(Debug, Clone, PartialEq, Eq, Serialize)]
#[serde(rename_all = "camelCase")]
pub struct Counts {
    pub cards: u32,
    pub cards_executed: u32,
    pub cards_without_ability: u32,
    pub lines: u32,
    pub executed: u32,
    pub skipped: u32,
    pub not_ability: u32,
    pub by_cause: BTreeMap<Cause, u32>,
}

impl Counts {
    fn empty() -> Counts {
        Counts {
            cards: 0,
            cards_executed: 0,
            cards_without_ability: 0,
            lines: 0,
            executed: 0,
            skipped: 0,
            not_ability: 0,
            by_cause: Cause::ALL.iter().map(|cause| (*cause, 0)).collect(),
        }
    }

    fn add(&mut self, verdicts: &[Verdict]) {
        let (mut executed, mut skipped) = (0, 0);
        for verdict in verdicts {
            match verdict.state {
                State::Executed => executed += 1,
                State::Skipped => skipped += 1,
                State::NotAbility => self.not_ability += 1,
            }
            if let Some(cause) = verdict.cause {
                *self.by_cause.entry(cause).or_default() += 1;
            }
        }
        self.cards += 1;
        self.cards_without_ability += u32::from(executed + skipped == 0);
        self.cards_executed += u32::from(executed > 0 && skipped == 0);
        self.lines += executed + skipped;
        self.executed += executed;
        self.skipped += skipped;
    }
}

impl Register {
    pub fn of(coverage: &Coverage, book: &CardBook) -> Register {
        Register::of_cards(coverage, book.cards().iter().map(|card| &card.ast))
    }

    fn of_cards<'a>(coverage: &Coverage, cards: impl Iterator<Item = &'a CardAst>) -> Register {
        let mut register = Register {
            game: "cyberpunk_tcg",
            card_ast: SCHEMA_VERSIONS,
            causes: Cause::ALL,
            executes: coverage.declared.iter().cloned().collect(),
            total: Counts::empty(),
            sets: BTreeMap::new(),
            cards: Vec::new(),
        };
        for ast in cards {
            let lines = filled(&ast.lines, coverage.lines(ast));
            register.total.add(&lines);
            for set in &ast.card.sets {
                let counts = register.sets.entry(set.clone()).or_insert_with(Counts::empty);
                counts.add(&lines);
            }
            register.cards.push(Entry {
                card: ast.card.slug.clone(),
                sets: ast.card.sets.clone(),
                lines,
            });
        }

        register
    }

    /// Le texte du fichier suivi : du JSON indenté de quatre espaces, un saut de ligne à la fin.
    pub fn document(&self) -> Result<String, serde_json::Error> {
        let mut bytes = Vec::new();
        let formatter = PrettyFormatter::with_indent(b"    ");
        self.serialize(&mut Serializer::with_formatter(&mut bytes, formatter))?;
        bytes.push(b'\n');

        String::from_utf8(bytes).map_err(serde::ser::Error::custom)
    }

    /// Le total et chaque Set, ou ce seul Set, en tableau markdown ; `None` quand le registre n'a pas ce Set.
    pub fn table(&self, set: Option<&str>) -> Option<String> {
        let rows: Vec<(&str, &Counts)> = match set {
            Some(code) => vec![(code, self.sets.get(code)?)],
            None => std::iter::once(("total", &self.total))
                .chain(self.sets.iter().map(|(code, counts)| (code.as_str(), counts)))
                .collect(),
        };
        let mut table = String::from(
            "| Set | cards | cards executed | ability lines | executed | skipped | not ability |\n\
             |---|---|---|---|---|---|---|\n",
        );
        for (code, one) in rows {
            table += &format!(
                "| {code} | {} | {} | {} | {} | {} | {} |\n",
                one.cards, one.cards_executed, one.lines, one.executed, one.skipped, one.not_ability
            );
        }

        Some(table)
    }
}

/// `EngineCoverage::options()` (10.31) : les options d'un choix sont exécutées ou sautées avec la ligne dont elles
/// remplissent le choix (`ofLine`), sa cause et ce qui lui manque devenant les leurs.
fn filled(lines: &[Line], verdicts: Vec<Verdict>) -> Vec<Verdict> {
    let of = |line: &Line| {
        let chosen = line.of_line.filter(|_| line.genre == LineGenre::ChoiceOptions)?;
        verdicts.iter().find(|verdict| verdict.index == chosen)
    };

    lines
        .iter()
        .zip(&verdicts)
        .map(|(line, own)| Verdict {
            index: own.index,
            genre: own.genre,
            ..of(line).unwrap_or(own).clone()
        })
        .collect()
}

/// Ce qui diffère entre deux registres : chaque carte par son slug, sinon la clef de tête.
pub fn differences(tracked: &str, computed: &str) -> Result<Vec<String>, serde_json::Error> {
    let (old, new): (Value, Value) = (serde_json::from_str(tracked)?, serde_json::from_str(computed)?);
    let cards = |register: &Value| -> BTreeMap<String, Value> {
        let cards = register["cards"].as_array().into_iter().flatten();
        cards
            .map(|card| (card["card"].as_str().unwrap_or("?").to_owned(), card.clone()))
            .collect()
    };
    let (before, after) = (cards(&old), cards(&new));
    let mut differing: Vec<String> = ["game", "cardAst", "causes", "executes", "total", "sets"]
        .into_iter()
        .filter(|key| old[*key] != new[*key])
        .map(str::to_owned)
        .collect();
    for slug in before
        .keys()
        .chain(after.keys().filter(|slug| !before.contains_key(*slug)))
    {
        if before.get(slug) != after.get(slug) {
            let written = |card: Option<&Value>| card.map_or("absente".to_owned(), |card| card["lines"].to_string());
            differing.push(format!(
                "{slug} : {} → {}",
                written(before.get(slug)),
                written(after.get(slug))
            ));
        }
    }

    Ok(differing)
}

#[cfg(test)]
mod tests;
