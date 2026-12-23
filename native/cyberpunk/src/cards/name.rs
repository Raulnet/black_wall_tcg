//! Le nom d'une carte en jeu (cyberpunk E13/2.5) : son slug, et le NUMÉRO de la carte dans l'export suivi — sa position
//! dans le tableau du livre. Le slug est la seule identité : lui seul s'écrit, se lit et se compare. Le numéro est un
//! raccourci que le moteur suit au lieu de chercher le slug.
//!
//! **Un numéro ne s'oublie pas.** Les deux champs sont privés et un nom ne se bâtit que d'un slug
//! ([`From`], par où passe aussi la lecture du JSON) : le numéro s'y calcule, et rien ne modifie un nom ensuite.
//!
//! **Il est connu ou inconnu, jamais garanti.** Un slug hors de l'export garde `None` : l'état qui le porte se lit et
//! s'écrit comme un autre, le refus reste à qui cherche la carte ([`CardBook::card_of`]).
//!
//! **Il ne vaut que pour l'export suivi.** Tout nom est numéroté sur le même livre ([`CardBook::shared`]) ; un livre lu
//! d'un autre texte ignore les numéros et cherche le slug.

use std::fmt;
use std::ops::Deref;

use serde::{Deserialize, Deserializer, Serialize, Serializer};

use super::{Card, CardBook};

/// Le slug d'une carte et son numéro dans l'export suivi. Il se lit comme un `&str`.
#[derive(Debug, Clone)]
pub struct CardName {
    slug: String,
    number: Option<u32>,
}

impl CardName {
    pub fn slug(&self) -> &str {
        &self.slug
    }

    /// La position de la carte dans l'export suivi, `None` quand il ne la porte pas.
    pub fn number(&self) -> Option<usize> {
        self.number.map(|number| number as usize)
    }
}

impl From<String> for CardName {
    fn from(slug: String) -> CardName {
        let number = CardBook::shared().and_then(|book| book.number_of(&slug));
        CardName { slug, number }
    }
}

impl From<&str> for CardName {
    fn from(slug: &str) -> CardName {
        CardName::from(slug.to_owned())
    }
}

impl Deref for CardName {
    type Target = str;

    fn deref(&self) -> &str {
        &self.slug
    }
}

impl fmt::Display for CardName {
    fn fmt(&self, formatter: &mut fmt::Formatter<'_>) -> fmt::Result {
        formatter.write_str(&self.slug)
    }
}

/// L'égalité est celle des slugs.
impl PartialEq for CardName {
    fn eq(&self, other: &CardName) -> bool {
        self.slug == other.slug
    }
}

impl Eq for CardName {}

/// Le slug seul, comme la chaîne qu'il était.
impl Serialize for CardName {
    fn serialize<S: Serializer>(&self, serializer: S) -> Result<S::Ok, S::Error> {
        self.slug.serialize(serializer)
    }
}

impl<'de> Deserialize<'de> for CardName {
    fn deserialize<D: Deserializer<'de>>(deserializer: D) -> Result<CardName, D::Error> {
        String::deserialize(deserializer).map(CardName::from)
    }
}

/// Ce par quoi une carte se cherche dans un livre : son slug, ou un nom qui en porte le numéro. Une fonction qui reçoit
/// l'un ou l'autre va donc droit à la carte chaque fois que l'appelant tient un nom.
pub trait CardKey {
    fn slug(&self) -> &str;

    fn find<'a>(&self, book: &'a CardBook) -> Option<&'a Card> {
        book.by_slug(self.slug())
    }
}

impl CardKey for str {
    fn slug(&self) -> &str {
        self
    }
}

impl CardKey for String {
    fn slug(&self) -> &str {
        self
    }
}

impl CardKey for CardName {
    fn slug(&self) -> &str {
        &self.slug
    }

    fn find<'a>(&self, book: &'a CardBook) -> Option<&'a Card> {
        if !book.tracked {
            return book.by_slug(&self.slug);
        }
        let card = self.number().map(|number| &book.cards[number]);
        debug_assert_eq!(
            card.map(|card| &card.printed.slug),
            book.by_slug(&self.slug).map(|_| &self.slug)
        );

        card
    }
}
