//! Ce que le moteur relit d'une carte à chaque question, calculé UNE FOIS au chargement du livre (cyberpunk E13/2.2) :
//! rien ici ne dépend d'un état. Le calcul reste dans le module qui possède la règle — [`printed`] pour les
//! caractéristiques, [`persistent`] pour les lignes persistantes, [`hearing`] pour les déclencheurs en mots — ; ce module
//! n'en garde que le résultat, que [`Card`](super::Card) rend par référence.
//!
//! **Un refus se prépare, il ne se lève pas au chargement.** Une carte que le moteur ne sait pas décrire, ou dont une
//! forme n'est pas servie, garde son `Err` : il est rendu à la première lecture qui le rencontre, comme avant, et une
//! partie sans cette carte n'en sait rien.
//!
//! Une ligne se désigne par sa POSITION dans `ast.lines`, jamais par une référence : le livre se construit et se copie
//! sans se référencer lui-même.

use super::ast::CardAst;
use super::printed::{self, Characteristics, PrintedFields};
use crate::effect::event::hearing::{self, LookedBack, WordedTrigger};
use crate::effect::persistent::{self, PersistentLine};
use crate::referee::NotPorted;

/// Les lectures préparées d'une carte.
#[derive(Debug, Clone)]
pub(super) struct Prepared {
    /// Ce qu'un tour lit de la carte, ou le message que le PHP lève.
    pub characteristics: Result<Characteristics, String>,
    /// Ses lignes persistantes exécutées, le verdict de chaque forme avec elles.
    pub persistents: Result<Vec<PersistentLine>, NotPorted>,
    /// Ses déclencheurs écrits en mots et lus en entier.
    pub worded: Vec<WordedTrigger>,
    /// Ses conditions qui regardent ce tour en arrière.
    pub looked_back: Vec<LookedBack>,
}

impl Prepared {
    pub fn of(printed: &PrintedFields, ast: &CardAst) -> Prepared {
        Prepared {
            characteristics: printed::characteristics(printed, ast),
            persistents: persistent::prepared(&printed.slug, ast),
            worded: hearing::worded(ast),
            looked_back: hearing::looked_back(ast),
        }
    }
}
