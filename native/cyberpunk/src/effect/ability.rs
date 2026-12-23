//! La lecture des capacités d'une carte — `Ability\Abilities`, `ArtifactReader` et `CardAbilities` du PHP (cyberpunk
//! E8/1.6, E11/1.4) : les lignes de son CardAst, jamais son texte recompilé. Le Rust lit l'export suivi
//! (`cards::CardBook`, fiche 1.4) ; ici se trouvent les lectures que le socle des effets fait dans ces lignes : la
//! ligne d'un effet (`Resolving::of()`, `Asked::of()`), sa capacité, et le nœud à une place.
//!
//! Le PHP lève une `LogicException` quand la carte n'a pas de capacité à la ligne de l'effet (« The card %s has no
//! ability at line %d: effect %d cannot resolve it. ») : une partie jouée ne rencontre pas ce cas. Ici il rend un
//! « non porté » défensif, qui nomme le manque.

use crate::cards::ast::Line;
use crate::cards::{Card, CardBook, CardKey};
use crate::referee::NotPorted;

/// La ligne de la carte à cet index, celle que `Resolving::of()` et `Asked::of()` cherchent : son index est celui de
/// l'effet et elle porte une capacité. L'erreur porte le message du `LogicException` du PHP.
pub fn line<'a>(book: &'a CardBook, card: &str, index: i64, effect: i64) -> Result<&'a Line, NotPorted> {
    let Some(ast) = book.card_of(card).map(|card| &card.ast) else {
        return Err(NotPorted::new(format!(
            "la carte {card} n'a pas de CardAst lisible : l'effet {effect} ne peut résoudre sa ligne {index}"
        )));
    };
    ast.lines
        .iter()
        .find(|line| line.index == index && line.ability.is_some())
        .ok_or_else(|| {
            NotPorted::new(format!(
                "The card {card} has no ability at line {index}: effect {effect} cannot resolve it."
            ))
        })
}

/// Toutes les lignes de la carte, dans l'ordre imprimé — ce que `Held::afterPlayed()` parcourt.
pub fn lines<'a, K: CardKey + ?Sized>(book: &'a CardBook, card: &K) -> Result<&'a [Line], NotPorted> {
    self::card(book, card).map(|card| card.ast.lines.as_slice())
}

/// La carte elle-même, ses champs imprimés et son CardAst.
pub fn card<'a, K: CardKey + ?Sized>(book: &'a CardBook, card: &K) -> Result<&'a Card, NotPorted> {
    book.card_of(card)
        .ok_or_else(|| NotPorted::new(format!("la carte {} n'a pas de CardAst lisible", card.slug())))
}
