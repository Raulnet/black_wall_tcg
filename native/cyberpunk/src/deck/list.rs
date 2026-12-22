//! Le texte d'une liste de deck — `Deck/CyberpunkDeckListParser.php`, `CyberpunkDeckListBuilder.php` et
//! `CyberpunkDeckListRefusalReason.php` ; le format est `document/deck/README.md` du plugin.
//!
//! Chaque ligne, rognée, est vide, un titre (`# nom`, la première ligne de contenu seulement), un en-tête
//! (`// Units (15)`), un commentaire (tout autre `//`) ou une carte (`quantité Nom: Sous-titre`). Le compte imprimé
//! d'un en-tête ne refuse jamais rien : le moteur ne le lit que pour savoir si l'en-tête est bien formé.
//!
//! Les expressions régulières du PHP qui lisent `\s`, `\R` et `\p{L}` portent le drapeau `/u` : ce sont ceux d'Unicode.
//! `trim()`, `ctype_digit()`, `strcasecmp()` et le `/^\d/` d'une quantité, sans `/u`, sont ceux de l'ASCII.

use unicode_general_category::{GeneralCategory, get_general_category};

use super::DeckSection;

/// Les mots d'en-tête d'une liste et la section que chacun ouvre — `CyberpunkDeckSection::headings()`.
const HEADINGS: [(&str, DeckSection); 5] = [
    ("Legends", DeckSection::Legends),
    ("Units", DeckSection::Main),
    ("Gears", DeckSection::Main),
    ("Programs", DeckSection::Main),
    ("Sideboard", DeckSection::Sideboard),
];

/// Pourquoi une ligne est refusée — la liste fermée de `CyberpunkDeckListRefusalReason`, son message mot pour mot.
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
pub enum RefusalReason {
    MisplacedTitle,
    EmptyTitle,
    UnknownHeading,
    MalformedHeading,
    CardBeforeHeading,
    MissingQuantity,
    ZeroQuantity,
    QuantityNotAnInteger,
    MissingName,
}

impl RefusalReason {
    pub fn message(self) -> &'static str {
        match self {
            RefusalReason::MisplacedTitle => "a title (`# name`) only opens the list",
            RefusalReason::EmptyTitle => "the title is empty",
            RefusalReason::UnknownHeading => "this heading opens no section of a Cyberpunk deck",
            RefusalReason::MalformedHeading => "a heading is `// Word (count)`, the count an integer",
            RefusalReason::CardBeforeHeading => "a card line needs a valid heading above it",
            RefusalReason::MissingQuantity => "a card line starts with its quantity",
            RefusalReason::ZeroQuantity => "a quantity is at least 1",
            RefusalReason::QuantityNotAnInteger => "a quantity is an integer",
            RefusalReason::MissingName => "a card line is `quantity Name` or `quantity Name: Subtitle`",
        }
    }
}

/// `CyberpunkDeckListLine` : une ligne de carte lue, son nom affiché tel qu'imprimé dans la liste.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct ListLine {
    pub number: usize,
    pub section: DeckSection,
    pub quantity: i64,
    pub display_name: String,
}

/// `CyberpunkDeckList`, réduite à ce que le moteur en lit : le titre, les cartes, les lignes refusées.
#[derive(Debug, Clone, Default, PartialEq, Eq)]
pub struct List {
    pub title: Option<String>,
    pub lines: Vec<ListLine>,
    pub refusals: Vec<(usize, RefusalReason)>,
}

/// L'accumulateur d'UNE lecture — `CyberpunkDeckListBuilder`.
#[derive(Default)]
struct Builder {
    list: List,
    /// Une ligne de contenu a été vue : un `#` n'est plus un titre.
    content: bool,
    /// La section de l'en-tête ouvert ; `None` avant le premier ou après un en-tête refusé.
    open: Option<DeckSection>,
}

/// `CyberpunkDeckListParser::parse()`.
pub fn parse(text: &str) -> List {
    let mut builder = Builder::default();
    for (index, raw) in lines(text).into_iter().enumerate() {
        builder.read(index + 1, php_trim(raw));
    }

    builder.list
}

impl Builder {
    fn read(&mut self, number: usize, line: &str) {
        if line.is_empty() {
            return;
        }
        if let Some(rest) = line.strip_prefix("//") {
            self.heading(number, php_trim(rest));
        } else if let Some(title) = line.strip_prefix('#') {
            self.title(number, php_trim(title));
        } else {
            self.card(number, line);
        }
    }

    fn refuse(&mut self, number: usize, reason: RefusalReason) {
        self.list.refusals.push((number, reason));
        self.content = true;
        if matches!(reason, RefusalReason::UnknownHeading | RefusalReason::MalformedHeading) {
            self.open = None;
        }
    }

    fn title(&mut self, number: usize, title: &str) {
        if self.content {
            self.refuse(number, RefusalReason::MisplacedTitle);
        } else if title.is_empty() {
            self.refuse(number, RefusalReason::EmptyTitle);
        } else {
            self.list.title = Some(title.to_owned());
            self.content = true;
        }
    }

    /// `/^(?<word>\p{L}+)\s*(?:\((?<count>[^)]*)\))?$/u` : un mot connu suivi d'autre chose que `(entier)` est refusé,
    /// un mot inconnu seul aussi ; tout le reste est un commentaire.
    fn heading(&mut self, number: usize, rest: &str) {
        let word_end = rest.find(|c| !is_letter(c)).unwrap_or(rest.len());
        let (word, after) = rest.split_at(word_end);
        if word.is_empty() {
            return; // un commentaire
        }
        let known = HEADINGS
            .iter()
            .find(|(heading, _)| heading.eq_ignore_ascii_case(word))
            .map(|&(_, section)| section);
        let after = after.trim_start_matches(is_space);
        let count = match after.strip_prefix('(').and_then(|inner| inner.split_once(')')) {
            _ if after.is_empty() => None,
            Some((count, "")) => Some(php_trim(count)),
            _ => {
                if known.is_some() {
                    self.refuse(number, RefusalReason::MalformedHeading);
                }
                return; // un mot inconnu suivi de texte : un commentaire
            }
        };
        match known {
            None => self.refuse(number, RefusalReason::UnknownHeading),
            Some(_) if count.is_some_and(|count| !is_digits(count)) => {
                self.refuse(number, RefusalReason::MalformedHeading);
            }
            Some(section) => {
                self.open = Some(section);
                self.content = true;
            }
        }
    }

    fn card(&mut self, number: usize, line: &str) {
        // `preg_split('/\s+/u', $line, 2)`
        let (quantity, rest) = match line.find(is_space) {
            Some(at) => (&line[..at], line[at..].trim_start_matches(is_space)),
            None => (line, ""),
        };
        let count = is_digits(quantity).then(|| saturating_integer(quantity));
        let name = display_name(rest);
        let read = match (count, name, self.open) {
            (Some(0), _, _) => Err(RefusalReason::ZeroQuantity),
            (None, _, _) if quantity.starts_with(|c: char| c.is_ascii_digit()) => {
                Err(RefusalReason::QuantityNotAnInteger)
            }
            (None, _, _) => Err(RefusalReason::MissingQuantity),
            (Some(_), None, _) => Err(RefusalReason::MissingName),
            (Some(_), Some(_), None) => Err(RefusalReason::CardBeforeHeading),
            (Some(quantity), Some(display_name), Some(section)) => Ok(ListLine {
                number,
                section,
                quantity,
                display_name,
            }),
        };
        match read {
            Ok(line) => self.list.lines.push(line),
            Err(reason) => self.refuse(number, reason),
        }
    }
}

/// `CyberpunkDeckListParser::name()` puis `CyberpunkDeckListLine::displayName()` : `Nom` ou `Nom: Sous-titre`, coupé
/// au premier deux-points ; `None` quand le nom, ou un côté du deux-points, est vide.
fn display_name(text: &str) -> Option<String> {
    let Some((name, subtitle)) = text.split_once(':') else {
        let name = php_trim(text);
        return (!name.is_empty()).then(|| name.to_owned());
    };
    let (name, subtitle) = (php_trim(name), php_trim(subtitle));

    (!name.is_empty() && !subtitle.is_empty()).then(|| format!("{name}: {subtitle}"))
}

/// `CyberpunkDeckListParser::lines()` : la marque d'ordre des octets retirée, les lignes coupées à `\R`, un saut de
/// ligne final non compté.
fn lines(text: &str) -> Vec<&str> {
    let mut rest = text.strip_prefix('\u{feff}').unwrap_or(text);
    if rest.is_empty() {
        return Vec::new();
    }
    let mut lines = Vec::new();
    while let Some(at) = rest.find(is_line_break) {
        lines.push(&rest[..at]);
        let after = &rest[at..];
        let width = if after.starts_with("\r\n") {
            2
        } else {
            after.chars().next().map_or(0, char::len_utf8)
        };
        rest = &after[width..];
    }
    if !rest.is_empty() || lines.is_empty() {
        lines.push(rest);
    }

    lines
}

/// Un caractère de `\R` (le couple `\r\n` est traité par l'appelant).
fn is_line_break(c: char) -> bool {
    matches!(c, '\n'..='\r' | '\u{85}' | '\u{2028}' | '\u{2029}')
}

/// `\s` sous `/u` : l'espace Unicode, et U+180E que PCRE2 y garde.
fn is_space(c: char) -> bool {
    c.is_whitespace() || c == '\u{180e}'
}

/// `\p{L}`.
fn is_letter(c: char) -> bool {
    use GeneralCategory::{LowercaseLetter, ModifierLetter, OtherLetter, TitlecaseLetter, UppercaseLetter};
    matches!(
        get_general_category(c),
        LowercaseLetter | ModifierLetter | OtherLetter | TitlecaseLetter | UppercaseLetter
    )
}

/// `ctype_digit()` : une chaîne non vide de chiffres ASCII.
fn is_digits(text: &str) -> bool {
    !text.is_empty() && text.bytes().all(|byte| byte.is_ascii_digit())
}

/// `(int) $digits` : le PHP sature à `PHP_INT_MAX`.
fn saturating_integer(digits: &str) -> i64 {
    digits.parse().unwrap_or(i64::MAX)
}

/// `trim()` du PHP : l'espace, `\t`, `\n`, `\r`, `\0` et `\x0B`, rien d'Unicode.
fn php_trim(text: &str) -> &str {
    text.trim_matches([' ', '\t', '\n', '\r', '\0', '\u{b}'])
}
