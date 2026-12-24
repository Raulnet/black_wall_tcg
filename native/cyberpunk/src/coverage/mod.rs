//! `Coverage\EngineCoverage` — **le verdict de chaque ligne imprimée**, CALCULÉ du seul CardAst et de ce que les
//! gestionnaires du moteur déclarent exécuter (cyberpunk E12/3.6).
//!
//! Une ligne est exécutée quand deux questions ont la même réponse :
//!
//! 1. chaque capacité qu'elle porte ([`capabilities`]) est-elle déclarée ([`Handlers::capabilities`]) ?
//! 2. sa forme est-elle lue en entier ([`Handlers::unread`]) ? — posée seulement quand la première n'a rien trouvé.
//!
//! Sinon elle est sautée, sa cause la première de [`Cause`] parmi celles trouvées, avec ce qui lui manque. Une carte
//! n'a jamais de verdict écrit à la main : pour qu'une ligne change d'état, un gestionnaire change ce qu'il déclare.
//!
//! [`document`] est le fichier suivi `native/cyberpunk/data/coverage.json`, que l'exécutable `coverage` écrit et
//! vérifie, et que [`crate::cards::coverage`] lit en partie. [`register`] tire du même calcul le registre suivi par
//! carte et par Set, `resources/engine-coverage/cyberpunk_tcg.json`.

pub mod capabilities;
pub mod register;

use std::collections::BTreeSet;

use serde::{Deserialize, Serialize};

use crate::cards::ast::{BearerBy, Line, LineGenre};
use crate::cards::{CardAst, CardBook};
use crate::effect::handlers::Handlers;

use capabilities::Carried;

/// `SkipCause` : pourquoi une ligne est sautée, dans l'ordre où une cause passe avant une autre. De `genre` à
/// `duration`, ce sont aussi les dimensions d'une capacité.
#[derive(Debug, Clone, Copy, PartialEq, Eq, PartialOrd, Ord, Serialize, Deserialize)]
#[serde(rename_all = "snake_case")]
pub enum Cause {
    Unparsed,
    BearerUnsaid,
    Genre,
    Trigger,
    Event,
    Keyword,
    Node,
    Condition,
    Verb,
    Duration,
    Form,
}

impl Cause {
    pub const ALL: &'static [Cause] = &[
        Cause::Unparsed,
        Cause::BearerUnsaid,
        Cause::Genre,
        Cause::Trigger,
        Cause::Event,
        Cause::Keyword,
        Cause::Node,
        Cause::Condition,
        Cause::Verb,
        Cause::Duration,
        Cause::Form,
    ];
}

/// `LineVerdict::STATES`.
#[derive(Debug, Clone, Copy, PartialEq, Eq, Serialize, Deserialize)]
#[serde(rename_all = "snake_case")]
pub enum State {
    Executed,
    Skipped,
    NotAbility,
}

impl State {
    pub fn as_str(self) -> &'static str {
        match self {
            State::Executed => "executed",
            State::Skipped => "skipped",
            State::NotAbility => "not_ability",
        }
    }
}

/// `LineVerdict` : l'état d'une ligne et, sautée, sa cause et ce qui lui manque.
#[derive(Debug, Clone, PartialEq, Eq, Serialize, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct Verdict {
    pub index: i64,
    pub genre: LineGenre,
    pub state: State,
    #[serde(skip_serializing_if = "Option::is_none")]
    pub cause: Option<Cause>,
    /// Les capacités non déclarées (`dimension:valeur`), ou la forme non lue ; vide pour une ligne non compilée.
    #[serde(default, skip_serializing_if = "Vec::is_empty")]
    pub missing: Vec<String>,
}

/// Le calcul, sur un assemblage de gestionnaires.
pub struct Coverage {
    handlers: Handlers,
    declared: BTreeSet<String>,
}

impl Coverage {
    pub fn of(handlers: Handlers) -> Coverage {
        let declared = handlers.capabilities();
        Coverage { handlers, declared }
    }

    /// Celui du moteur : tous ses gestionnaires.
    pub fn standard() -> Coverage {
        Coverage::of(Handlers::standard())
    }

    /// `EngineCoverage::verdict()`.
    pub fn verdict(&self, line: &Line) -> Verdict {
        let verdict = |state, cause, missing| Verdict {
            index: line.index,
            genre: line.genre,
            state,
            cause,
            missing,
        };
        if !line.genre.is_ability() {
            return verdict(State::NotAbility, None, Vec::new());
        }
        let carried = Carried::of(line);
        let missing = self.undeclared(line, &carried);
        let unsaid = line.bearer.as_ref().is_some_and(|bearer| bearer.by == BearerBy::Unsaid);
        let cause = carried
            .unparsed
            .then_some(Cause::Unparsed)
            .or(unsaid.then_some(Cause::BearerUnsaid))
            .or(missing.iter().map(|(_, cause)| *cause).min());
        if cause.is_some() {
            let names = missing.into_iter().map(|(name, _)| name).collect();
            return verdict(State::Skipped, cause, names);
        }
        match self.handlers.unread(line) {
            Some(form) => verdict(State::Skipped, Some(Cause::Form), vec![form]),
            None => verdict(State::Executed, None, Vec::new()),
        }
    }

    /// Les capacités de la ligne que rien ne déclare, hors de celles que son genre lit autrement : les verbes et les
    /// durées d'une ligne persistante, l'événement « would » d'un remplacement.
    fn undeclared(&self, line: &Line, carried: &Carried) -> Vec<(String, Cause)> {
        let persistent = self.handlers.persistent_line(line);
        let elsewhere = |name: &str, dimension: Cause| {
            (persistent && matches!(dimension, Cause::Verb | Cause::Duration))
                || (line.genre == LineGenre::Replacement && name == "condition:event")
        };

        carried
            .names
            .iter()
            .filter(|(name, dimension)| !elsewhere(name, **dimension) && !self.declared.contains(*name))
            .map(|(name, dimension)| (name.clone(), *dimension))
            .collect()
    }

    fn lines(&self, ast: &CardAst) -> Vec<Verdict> {
        ast.lines.iter().map(|line| self.verdict(line)).collect()
    }
}

/// L'en-tête du fichier suivi, à l'octet celui que le PHP écrivait : la preuve de cette fiche est l'égalité des deux
/// fichiers, son texte compris. `writtenBy` y nomme donc encore l'ancienne commande, et `read` la méthode PHP que
/// [`Coverage::verdict`] reproduit ; ils se corrigent avec le retrait du moteur PHP (E12/5.3).
#[derive(Serialize)]
#[serde(rename_all = "camelCase")]
struct Header {
    written_by: &'static str,
    export: &'static str,
    count: usize,
    read: &'static str,
}

#[derive(Serialize)]
struct Entry<'a> {
    card: &'a str,
    lines: Vec<Verdict>,
}

/// Le chemin du fichier suivi, depuis la racine du dépôt.
pub const PATH: &str = "native/cyberpunk/data/coverage.json";

/// Le fichier suivi, une carte par ligne : le verdict de chaque ligne de chaque carte de l'export.
pub fn document(coverage: &Coverage, book: &CardBook) -> Result<String, serde_json::Error> {
    let header = Header {
        written_by: "php bin/console cyberpunk:cards:native",
        export: PATH,
        count: book.cards().len(),
        read: r"EngineCoverage::verdict(), the raw verdict Effect\Triggered reads",
    };
    let entries = book
        .cards()
        .iter()
        .map(|card| {
            let entry = Entry {
                card: &card.printed.slug,
                lines: coverage.lines(&card.ast),
            };
            Ok(format!("    {}", serde_json::to_string(&entry)?))
        })
        .collect::<Result<Vec<String>, serde_json::Error>>()?;

    Ok(format!(
        "{{\"header\": {},\n  \"cards\": [\n{}\n  ]\n}}\n",
        serde_json::to_string(&header)?,
        entries.join(",\n")
    ))
}

#[cfg(test)]
mod tests;
