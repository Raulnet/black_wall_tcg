//! <a id="les-gardes"></a>
//! **Ce qui est servi répond, une garde nomme le reste** (cyberpunk E12/3.3, ADR 0898 point 6). Une garde s'arrête là où
//! le moteur ne peut pas continuer, et dit laquelle des deux erreurs du contrat elle rend, en `400`
//! ([la forme](../../../core/CONTRACT.md#erreurs-nommees)) :
//!
//! | La cause est | Erreur | Elle nomme |
//! |---|---|---|
//! | dans l'état, la réponse, ou l'ordre des appels : aucune carte, même nouvelle, ne la ferait parler dans une partie | `invalid_state` | la garde |
//! | dans ce qu'une carte imprime, ou dans l'export des cartes : une carte nouvelle suffirait | `unserved_form` | la forme |
//!
//! Le troisième cas n'est pas une garde nommée : [`Raised`] porte mot pour mot l'exception que le PHP lève sur le même
//! état (fiche E11/4.1), rendue en `400 bad_request`.

use std::fmt;

use engine_core::Outcome;

use crate::chance::ChanceError;
use crate::pay::Spent;

/// Une garde du moteur : pourquoi il ne continue pas.
#[derive(Debug, Clone, PartialEq, Eq)]
pub enum Guard {
    /// Aucune partie ne produit cet état : l'appelant n'aurait pas dû l'envoyer.
    InvalidState { guard: &'static str, message: String },
    /// Aucune carte du corpus n'imprime cette forme : le moteur ne la sert pas.
    UnservedForm { form: String, message: String },
    /// Le PHP lève sur le même état.
    Raised(Raised),
}

/// L'exception que le PHP lève sur le même état (fiche 4.1) : sa classe et son message, mot pour mot.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct Raised {
    pub class: String,
    pub message: String,
}

impl Guard {
    pub fn invalid(guard: &'static str, message: impl Into<String>) -> Guard {
        Guard::InvalidState {
            guard,
            message: message.into(),
        }
    }

    pub fn unserved(form: impl Into<String>, message: impl Into<String>) -> Guard {
        Guard::UnservedForm {
            form: form.into(),
            message: message.into(),
        }
    }

    pub fn raised(class: &str, message: String) -> Guard {
        Guard::Raised(Raised {
            class: class.to_owned(),
            message,
        })
    }

    /// L'état nomme une carte que le corpus suivi n'a pas.
    pub fn unknown_card(slug: &str) -> Guard {
        Guard::invalid("unknown_card", format!("la carte `{slug}` est absente du corpus suivi"))
    }

    /// Le corpus a la carte, le moteur ne sait pas la décrire.
    pub fn undescribed_card(slug: &str, why: &str) -> Guard {
        Guard::unserved(format!("card:{slug}"), why)
    }

    /// Un payeur que le lecteur des cartes ne décrit pas. Les cartes du corpus se décrivent toutes au chargement : il
    /// ne reste qu'une carte inconnue.
    pub fn undescribed_payer(why: String) -> Guard {
        Guard::invalid("undescribed_payer", why)
    }

    /// L'export suivi des cartes, compilé dans l'exécutable, ne se lit pas.
    pub fn unreadable_cards() -> Guard {
        Guard::unserved("cards", "l'export suivi des cartes ne se lit pas")
    }

    /// Un nœud d'un autre genre là où l'exécuteur n'appelle que pour une instruction.
    pub fn not_an_instruction(what: &str) -> Guard {
        Guard::invalid("not_an_instruction", format!("{what} n'est pas une instruction"))
    }

    /// La ligne que l'état nomme ne porte aucune capacité.
    pub fn no_ability(card: &str, line: i64) -> Guard {
        Guard::invalid(
            "no_ability_at_line",
            format!("The card {card} has no ability at line {line}."),
        )
    }
}

impl From<Spent> for Guard {
    fn from(spent: Spent) -> Guard {
        match spent {
            Spent::Short(message) => Guard::invalid("cost_not_payable", message),
            Spent::Unreadable(message) => Guard::undescribed_payer(message),
        }
    }
}

impl From<Guard> for Outcome {
    fn from(guard: Guard) -> Outcome {
        match guard {
            Guard::InvalidState { guard, message } => Outcome::InvalidState {
                guard: guard.to_owned(),
                message,
            },
            Guard::UnservedForm { form, message } => Outcome::UnservedForm { form, message },
            Guard::Raised(raised) => Outcome::BadRequest {
                message: raised.message,
            },
        }
    }
}

impl fmt::Display for Guard {
    fn fmt(&self, formatter: &mut fmt::Formatter<'_>) -> fmt::Result {
        match self {
            Guard::InvalidState { guard, message } => write!(formatter, "{guard} : {message}"),
            Guard::UnservedForm { form, message } => write!(formatter, "{form} : {message}"),
            Guard::Raised(raised) => formatter.write_str(&raised.message),
        }
    }
}

/// Pourquoi l'arbitre ne sert pas un état : une garde, ou le hasard qui refuse le tirage (une partie déclarée dont la
/// déclaration ne donne pas ce tirage — en PHP, `UndeclaredDraw` ou `RefusedDraw`, levées).
#[derive(Debug, Clone, PartialEq, Eq)]
pub enum Unserved {
    Guard(Guard),
    Chance(ChanceError),
}

impl From<Guard> for Unserved {
    fn from(guard: Guard) -> Unserved {
        Unserved::Guard(guard)
    }
}

impl From<ChanceError> for Unserved {
    fn from(error: ChanceError) -> Unserved {
        Unserved::Chance(error)
    }
}

/// `400` dans tous les cas ; un tirage refusé garde le message du PHP, comme [`Raised`].
impl From<Unserved> for Outcome {
    fn from(unserved: Unserved) -> Outcome {
        match unserved {
            Unserved::Guard(guard) => guard.into(),
            Unserved::Chance(error) => Outcome::BadRequest {
                message: error.to_string(),
            },
        }
    }
}

impl fmt::Display for Unserved {
    fn fmt(&self, formatter: &mut fmt::Formatter<'_>) -> fmt::Result {
        match self {
            Unserved::Guard(guard) => guard.fmt(formatter),
            Unserved::Chance(error) => error.fmt(formatter),
        }
    }
}
