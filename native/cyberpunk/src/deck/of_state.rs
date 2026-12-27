//! Les deux listes d'une partie, relues de son état (cyberpunk E15/3.1) : la route `decide` ne reçoit que lui, et la recherche
//! demande les listes ([`crate::search::SearchInput::of`]).
//!
//! <a id="l-identite-suit-la-liste"></a>
//! **L'identité d'une carte dit sa place dans sa liste** : [`crate::setup::origin`] nomme `s{siège}-l{n}` la énième Legend et
//! `s{siège}-m{nn}` la énième carte du main deck, et rien ne les renomme. Chaque carte de la partie est dans une des sept zones
//! de cartes d'un siège, ou la source d'un effet : un Program en train d'être joué n'est dans aucune zone (4.14.2). L'état
//! ne porte donc rien de plus pour cela, et le titre du deck, qu'il ne garde pas, reste vide.

use std::collections::BTreeMap;

use super::GameDeck;
use crate::cards::{Card, CardBook};
use crate::referee::Guard;
use crate::state::{Effects, GameState};
use crate::view::hidden::card_zones;

/// Les listes du siège 0 puis du siège 1 ; un état dont les identités ne se suivent pas, ou dont une carte n'est pas du
/// corpus, est refusé.
pub fn of_state<'a>(state: &GameState, book: &'a CardBook) -> Result<[GameDeck<'a>; 2], Guard> {
    let zones = state.seats.iter().flat_map(card_zones);
    let mut slugs: BTreeMap<&str, &str> = zones
        .flat_map(|(_, _, cards)| cards.iter().map(|card| (card.id.as_str(), card.card.slug())))
        .collect();
    slugs.extend(sources(&state.effects));

    Ok([deck(0, &slugs, book)?, deck(1, &slugs, book)?])
}

/// La source de chaque effet, son identité et sa carte.
fn sources(effects: &Effects) -> impl Iterator<Item = (&str, &str)> {
    let resolutions = effects.resolving.iter().chain(&effects.suspended);
    let instances = effects.pending.iter().chain(resolutions.map(|one| &one.effect));

    instances.map(|effect| (effect.source.id.as_str(), effect.source.card.as_str()))
}

fn deck<'a>(seat: i64, slugs: &BTreeMap<&str, &str>, book: &'a CardBook) -> Result<GameDeck<'a>, Guard> {
    Ok(GameDeck {
        title: String::new(),
        legends: section(&format!("s{seat}-l"), slugs, book)?,
        main: section(&format!("s{seat}-m"), slugs, book)?,
    })
}

/// Les cartes dont l'identité commence par `prefix`, dans l'ordre de leur numéro, compté de 1 sans trou.
fn section<'a>(prefix: &str, slugs: &BTreeMap<&str, &str>, book: &'a CardBook) -> Result<Vec<&'a Card>, Guard> {
    let refused = |id: &str| Guard::invalid("no_list_in_state", format!("{id} ne dit pas sa place dans une liste"));
    let mut numbered = BTreeMap::new();
    for (id, slug) in slugs.iter().filter(|(id, _)| id.starts_with(prefix)) {
        let number: usize = id[prefix.len()..].parse().map_err(|_| refused(id))?;
        let card = book.card_of(*slug).ok_or_else(|| refused(id))?;
        numbered.insert(number, card);
    }
    if let Some(missing) = (1..=numbered.len()).find(|number| !numbered.contains_key(number)) {
        return Err(refused(&format!("{prefix}{missing}")));
    }

    Ok(numbered.into_values().collect())
}
