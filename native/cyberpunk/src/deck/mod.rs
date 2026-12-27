//! Un deck lu pour une partie (cyberpunk E11/4.2) — `Game/Deck/` du PHP : le texte d'une liste, les cartes suivies, et
//! un [`GameDeck`] ou un refus.
//!
//! | Rust | PHP |
//! |---|---|
//! | [`read`] | `Game\Deck\GameDeckReader::read()` |
//! | [`list`] | `Deck\CyberpunkDeckListParser` : le format de la liste |
//! | [`requirements`] | `Game\Deck\DeckRequirements`, `Deck\CyberpunkCopyLimit`, `Deck\CyberpunkRamLimits` : 7.3 |
//! | [`of_state()`] | aucun : les listes relues d'une partie en cours (E15/3.1) |
//! | [`DeckFault`], [`DeckRefused`] | `Game\Deck\DeckFault`, `Game\Deck\DeckRefused` |
//!
//! Trois étages, chacun n'étant lu que si le précédent n'a rien refusé : le format de la liste, les noms, puis 7.3. Un
//! refus porte TOUTES les fautes de son étage. Le `sideboard` ne compte que pour la limite d'exemplaires (7.3.3,
//! ADR 0676) : aucune de ses cartes n'entre dans le deck.

pub mod list;
mod of_state;
pub mod requirements;

use std::fmt;

pub use of_state::of_state;

use crate::cards::{Card, CardBook};

/// Une section d'une liste — `Deck\CyberpunkDeckSection`.
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
pub enum DeckSection {
    Legends,
    Main,
    Sideboard,
}

/// Un deck qui suit 7.3 — `GameDeck` : une entrée par EXEMPLAIRE, dans l'ordre de la liste, rien de mélangé.
#[derive(Debug, Clone)]
pub struct GameDeck<'a> {
    pub title: String,
    pub legends: Vec<&'a Card>,
    pub main: Vec<&'a Card>,
}

/// Une ligne résolue à sa carte — `DeckLine`.
#[derive(Debug, Clone, Copy)]
pub struct DeckLine<'a> {
    pub number: usize,
    pub section: DeckSection,
    pub quantity: i64,
    pub card: &'a Card,
}

/// Une raison de refuser — `DeckFault` : sa règle (`None` quand c'est le TEXTE qui ne dit pas un deck), les lignes
/// accusées, son message.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct DeckFault {
    pub rule: Option<&'static str>,
    pub lines: Vec<usize>,
    pub message: String,
}

impl fmt::Display for DeckFault {
    /// `DeckFault::describe()`.
    fn fmt(&self, formatter: &mut fmt::Formatter<'_>) -> fmt::Result {
        if let Some(rule) = self.rule {
            write!(formatter, "rule {rule}: ")?;
        }
        formatter.write_str(&self.message)?;
        if self.lines.is_empty() {
            return Ok(());
        }
        let lines: Vec<String> = self.lines.iter().map(usize::to_string).collect();
        write!(formatter, " (line {})", lines.join(", "))
    }
}

/// Un deck refusé — `DeckRefused` : son titre et toutes ses fautes, jamais aucune.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct DeckRefused {
    pub title: Option<String>,
    pub faults: Vec<DeckFault>,
}

impl DeckRefused {
    /// La première règle de `DeckRefused::rules()`, `None` quand aucune faute n'en a.
    pub fn rule(&self) -> Option<&'static str> {
        self.faults.iter().find_map(|fault| fault.rule)
    }
}

impl fmt::Display for DeckRefused {
    /// Le message de l'exception PHP.
    fn fmt(&self, formatter: &mut fmt::Formatter<'_>) -> fmt::Result {
        let faults: Vec<String> = self.faults.iter().map(DeckFault::to_string).collect();
        write!(
            formatter,
            "The deck « {} » is refused: {}.",
            self.title.as_deref().unwrap_or("?"),
            faults.join("; ")
        )
    }
}

impl std::error::Error for DeckRefused {}

/// `GameDeckReader::read()`.
pub fn read<'a>(text: &str, book: &'a CardBook) -> Result<GameDeck<'a>, DeckRefused> {
    let list = list::parse(text);
    let mut faults = Vec::new();
    if list.title.is_none() {
        faults.push(DeckFault {
            rule: None,
            lines: Vec::new(),
            message: "a list opens with its title `# name`".to_owned(),
        });
    }
    faults.extend(list.refusals.iter().map(|&(number, reason)| DeckFault {
        rule: None,
        lines: vec![number],
        message: reason.message().to_owned(),
    }));
    let (title, faults) = match list.title {
        Some(title) if faults.is_empty() => (title, faults),
        title => return Err(DeckRefused { title, faults }),
    };
    let (lines, faults) = resolve(&list.lines, book, faults);
    let faults = if faults.is_empty() {
        requirements::faults(&lines)
    } else {
        faults
    };
    if !faults.is_empty() {
        return Err(DeckRefused {
            title: Some(title),
            faults,
        });
    }

    Ok(GameDeck {
        title,
        legends: copies(&lines, DeckSection::Legends),
        main: copies(&lines, DeckSection::Main),
    })
}

/// Chaque ligne résolue par son nom affiché, la casse ignorée ; un nom qu'aucune carte ne porte est une faute, quelle
/// que soit sa section.
fn resolve<'a>(
    lines: &[list::ListLine],
    book: &'a CardBook,
    mut faults: Vec<DeckFault>,
) -> (Vec<DeckLine<'a>>, Vec<DeckFault>) {
    let mut resolved = Vec::new();
    for line in lines {
        match book.named(&line.display_name) {
            Some(card) => resolved.push(DeckLine {
                number: line.number,
                section: line.section,
                quantity: line.quantity,
                card,
            }),
            None => faults.push(DeckFault {
                rule: None,
                lines: vec![line.number],
                message: format!("« {} » names no card of the corpus", line.display_name),
            }),
        }
    }

    (resolved, faults)
}

/// Une entrée par exemplaire. Appelé sur un deck que 7.3 a borné à 3 Legends et 50 cartes.
fn copies<'a>(lines: &[DeckLine<'a>], section: DeckSection) -> Vec<&'a Card> {
    lines
        .iter()
        .filter(|line| line.section == section)
        .flat_map(|line| (0..line.quantity).map(|_| line.card))
        .collect()
}
