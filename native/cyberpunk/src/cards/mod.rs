//! Le contrat des cartes (cyberpunk E11/1.4, ADR 0813) : le moteur Rust lit les CardAst que le compilateur PHP produit
//! et les champs imprimés que le moteur PHP lit, dans des types FERMÉS.
//!
//! **D'où viennent les cartes.** De `native/cyberpunk/data/cards.json`, suivi dans git, écrit par
//! `php bin/console cyberpunk:cards:native` (`make cyberpunk-cards-native`) : un en-tête, puis une ligne par carte,
//! `{"printed": …, "ast": …}`. Le fichier est **compilé dans l'exécutable** (`include_str!`, comme un `require` d'un
//! fichier de données résolu à la compilation) : l'image `engine` porte les cartes du commit dont elle est construite,
//! sans volume ni fichier à monter, et la même révision du dépôt donne les mêmes octets aux deux moteurs.
//!
//! **Ce qui est refusé**, chaque fois en nommant la carte : un fichier dont l'en-tête ne nomme pas le schéma lu
//! ([`SCHEMA_VERSIONS`]), un artefact d'une autre version, d'une autre carte, une carte en double, et — par les types
//! de [`ast`] — tout genre de nœud, verbe, mot-clef, valeur ou clef que le schéma 1.6 ne déclare pas.
//!
//! **Ce qui ne dépend que de la carte est calculé au chargement** ([`prepared`], E13/2.2) et rendu par référence : une
//! règle ne redécrit jamais une carte.

pub mod ast;
pub mod census;
pub mod coverage;
pub mod keys;
mod name;
mod prepared;
pub mod printed;
pub mod vector;

use std::collections::{BTreeMap, HashMap};
use std::fmt;
use std::sync::LazyLock;

use serde::Deserialize;
use serde_json::Value;

pub use ast::CardAst;
pub use census::Census;
pub use name::{CardKey, CardName};
pub use printed::{AttackTrigger, Characteristics, PrintedFields};

use crate::effect::event::hearing::{LookedBack, WordedTrigger};
use crate::effect::persistent::PersistentLine;
use crate::referee::NotPorted;
use prepared::Prepared;

/// Les versions du schéma CardAst que ce moteur lit — `ArtifactReader::SCHEMAS` du PHP.
pub const SCHEMA_VERSIONS: &[&str] = &["1.6"];

/// L'export suivi, lu à la compilation.
pub const TRACKED: &str = include_str!("../../data/cards.json");

/// L'export suivi, lu une fois par processus au premier usage ; `None` s'il ne se lit pas (`cards_contract.rs` le tient
/// lisible).
static SHARED: LazyLock<Option<CardBook>> = LazyLock::new(|| CardBook::tracked().ok());

/// Une carte : ses champs imprimés, son CardAst, et ce que le chargement en a préparé. Elle ne se construit que par
/// [`CardBook::read`], et rien ne la modifie ensuite : ses lectures préparées suivraient une carte qui n'est plus.
#[derive(Debug, Clone)]
pub struct Card {
    pub printed: PrintedFields,
    pub ast: CardAst,
    prepared: Prepared,
}

impl Card {
    /// Ce qu'un tour lit de la carte, ou le message que le PHP lève pour une carte qu'il ne sait pas décrire.
    pub fn characteristics(&self) -> Result<&Characteristics, &str> {
        self.prepared.characteristics.as_ref().map_err(String::as_str)
    }

    /// Ses lignes persistantes exécutées ([`persistent::prepared`](crate::effect::persistent)), ou le refus que
    /// leur verdict rend à qui les lit.
    pub(crate) fn persistents(&self) -> Result<&[PersistentLine], NotPorted> {
        self.prepared
            .persistents
            .as_ref()
            .map(Vec::as_slice)
            .map_err(NotPorted::clone)
    }

    /// Ses déclencheurs écrits en mots, dans l'ordre imprimé — `Hearing::worded()`.
    pub(crate) fn worded(&self) -> &[WordedTrigger] {
        &self.prepared.worded
    }

    /// Ses conditions qui regardent ce tour en arrière, dans l'ordre imprimé — `Hearing::lookedBack()`.
    pub(crate) fn looked_back(&self) -> &[LookedBack] {
        &self.prepared.looked_back
    }
}

/// Les cartes chargées, dans l'ordre du corpus, et leur index par slug.
#[derive(Debug, Clone)]
pub struct CardBook {
    pub header: Header,
    cards: Vec<Card>,
    /// Si ces cartes sont celles de l'export suivi, dans son ordre : le numéro d'un [`CardName`] y est une position.
    tracked: bool,
    by_slug: HashMap<String, u32>,
    /// Par nom affiché en minuscules — `TrackedPrintedCorpus::$byName`, ce qu'une ligne de liste nomme.
    by_name: BTreeMap<String, usize>,
}

/// L'en-tête de l'export : la version du schéma, et les vocabulaires fermés que le schéma déclare.
#[derive(Debug, Clone, Deserialize)]
#[serde(rename_all = "camelCase")]
pub struct Header {
    pub schema_version: String,
    pub count: usize,
    pub vocabulary: Vocabulary,
}

/// Les énumérations du schéma, recopiées par le PHP dans l'en-tête — confrontées aux `enum` Rust par un test.
#[derive(Debug, Clone, Deserialize)]
#[serde(rename_all = "camelCase")]
pub struct Vocabulary {
    pub genres: Vec<String>,
    pub node_kinds: Vec<String>,
    pub verbs: Vec<String>,
    pub keywords: Vec<String>,
}

/// Le refus d'un chargement : la carte, quand elle est connue, et la raison.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct UnreadableCards {
    pub card: Option<String>,
    pub reason: String,
}

impl fmt::Display for UnreadableCards {
    fn fmt(&self, formatter: &mut fmt::Formatter<'_>) -> fmt::Result {
        match &self.card {
            Some(card) => write!(formatter, "la carte {card} est illisible : {}", self.reason),
            None => write!(formatter, "l'export des cartes est illisible : {}", self.reason),
        }
    }
}

impl std::error::Error for UnreadableCards {}

fn refused(card: Option<&str>, reason: impl Into<String>) -> UnreadableCards {
    UnreadableCards {
        card: card.map(str::to_owned),
        reason: reason.into(),
    }
}

/// Une ligne de l'export, telle qu'elle est écrite.
#[derive(Deserialize)]
#[serde(deny_unknown_fields)]
struct Entry {
    printed: PrintedFields,
    ast: CardAst,
}

/// Une carte du livre d'un cas ([`CardBook::of_scenario`]).
#[cfg(test)]
pub(crate) struct ScenarioCard {
    /// `{"printed": …, "ast": …}`, la ligne de l'export.
    pub entry: Value,
    pub characteristics: Option<Characteristics>,
    pub refusal: Option<NotPorted>,
}

impl CardBook {
    /// L'export suivi, compilé dans l'exécutable.
    pub fn tracked() -> Result<CardBook, UnreadableCards> {
        CardBook::read(TRACKED)
    }

    /// Le livre de l'export suivi que tout le processus partage, celui qui numérote les cartes en jeu ([`CardName`]).
    pub fn shared() -> Option<&'static CardBook> {
        SHARED.as_ref()
    }

    /// Lit un export ; le premier refus arrête la lecture.
    pub fn read(json: &str) -> Result<CardBook, UnreadableCards> {
        #[derive(Deserialize)]
        #[serde(deny_unknown_fields)]
        struct Document {
            header: Header,
            cards: Vec<Value>,
        }
        let document: Document = serde_json::from_str(json).map_err(|error| refused(None, error.to_string()))?;
        let header = document.header;
        if !SCHEMA_VERSIONS.contains(&header.schema_version.as_str()) {
            return Err(refused(
                None,
                format!(
                    "son schéma est {}, le moteur lit {}",
                    header.schema_version,
                    SCHEMA_VERSIONS.join(", ")
                ),
            ));
        }
        if header.count != document.cards.len() {
            return Err(refused(
                None,
                format!(
                    "l'en-tête annonce {} cartes, il en porte {}",
                    header.count,
                    document.cards.len()
                ),
            ));
        }
        let mut book = CardBook {
            header,
            cards: Vec::new(),
            tracked: json == TRACKED,
            by_slug: HashMap::new(),
            by_name: BTreeMap::new(),
        };
        for (number, entry) in (0u32..).zip(document.cards) {
            let card = Self::card(entry)?;
            let slug = card.printed.slug.clone();
            if book.by_slug.insert(slug.clone(), number).is_some() {
                return Err(refused(Some(&slug), "elle est deux fois dans l'export"));
            }
            let name = card.printed.display_name().to_lowercase();
            if book.by_name.insert(name, book.cards.len()).is_some() {
                return Err(refused(Some(&slug), "une autre carte porte le même nom affiché"));
            }
            book.cards.push(card);
        }
        Ok(book)
    }

    /// Le livre d'un cas de scénario (cyberpunk E12/3.2), dans les tests seulement : chaque carte avec les caractéristiques
    /// que son test écrivait à la main, quand il en écrivait, et le refus de lire son CardAst quand il la refusait.
    #[cfg(test)]
    pub(crate) fn of_scenario(cards: Vec<ScenarioCard>) -> Result<CardBook, UnreadableCards> {
        let mut book = CardBook {
            header: Header {
                schema_version: SCHEMA_VERSIONS[0].to_owned(),
                count: cards.len(),
                vocabulary: Vocabulary {
                    genres: Vec::new(),
                    node_kinds: Vec::new(),
                    verbs: Vec::new(),
                    keywords: Vec::new(),
                },
            },
            cards: Vec::new(),
            tracked: false,
            by_slug: HashMap::new(),
            by_name: BTreeMap::new(),
        };
        for (number, one) in (0u32..).zip(cards) {
            let mut card = Self::card(one.entry)?;
            if let Some(written) = one.characteristics {
                card.prepared.characteristics = Ok(written);
            }
            if let Some(refusal) = one.refusal {
                card.prepared.persistents = Err(refusal);
            }
            book.by_slug.insert(card.printed.slug.clone(), number);
            book.cards.push(card);
        }

        Ok(book)
    }

    /// Une entrée de l'export : la version et la carte vérifiées d'abord, pour un refus qui dit ce qui ne va pas.
    fn card(entry: Value) -> Result<Card, UnreadableCards> {
        let slug = entry["printed"]["slug"].as_str().map(str::to_owned);
        let slug = slug.as_deref();
        let version = entry["ast"]["schemaVersion"].as_str().unwrap_or("aucun");
        if !SCHEMA_VERSIONS.contains(&version) {
            let reason = format!("son schéma est {version}, le moteur lit {}", SCHEMA_VERSIONS.join(", "));
            return Err(refused(slug, reason));
        }
        if entry["ast"]["card"]["slug"].as_str() != slug {
            return Err(refused(slug, "son artefact n'est pas celui de cette carte"));
        }
        let Entry { printed, ast } =
            serde_json::from_value(entry).map_err(|error| refused(slug, error.to_string()))?;
        let prepared = Prepared::of(&printed, &ast);
        Ok(Card { printed, ast, prepared })
    }

    /// La carte de ce slug ou de ce nom, s'il y en a une. Un [`CardName`] y mène par son numéro, sans recherche.
    pub fn card_of<K: CardKey + ?Sized>(&self, card: &K) -> Option<&Card> {
        card.find(self)
    }

    fn by_slug(&self, slug: &str) -> Option<&Card> {
        self.number_of(slug).map(|number| &self.cards[number as usize])
    }

    fn number_of(&self, slug: &str) -> Option<u32> {
        self.by_slug.get(slug).copied()
    }

    /// La carte de ce nom affiché (`Name: Subtitle`), la casse ignorée — `PrintedCorpus::named()`.
    pub fn named(&self, display_name: &str) -> Option<&Card> {
        self.by_name
            .get(&display_name.to_lowercase())
            .map(|&index| &self.cards[index])
    }

    /// Toutes les cartes, dans l'ordre du corpus.
    pub fn cards(&self) -> &[Card] {
        &self.cards
    }

    /// Le recensement des CardAst chargés.
    pub fn census(&self) -> Census {
        Census::of(self.cards.iter().map(|card| &card.ast))
    }
}
