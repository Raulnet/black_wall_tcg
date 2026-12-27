//! La clef d'une action, la même dans tous les mondes tirés (cyberpunk E15/2.2) : ce qui permet à un seul arbre de les
//! partager.
//!
//! <a id="la-clef"></a>
//! **Une clef dit qui répond, à quoi, par quel genre d'action et sur quoi**, telle que le siège DEMANDÉ le voit :
//!
//! | Ce que l'action désigne | Son nom dans la clef |
//! |---|---|
//! | une carte cachée au siège demandé | sa place, `s1-legends-02` : la nommer autrement lui dirait ce qu'il ne voit pas |
//! | une carte qu'il voit au field, au Legends area ou aux Eddies | son joueur, sa zone, sa carte, et son rang parmi les exemplaires qu'il y voit |
//! | une carte qu'il voit ailleurs (main, trash, deck montré par un effet) | son joueur, sa zone, sa carte ; et son rang parmi [celles qu'un effet nomme](self#les-exemplaires), si elle en est |
//! | un effet qui attend | la carte et la ligne qui l'ont produit, et son rang parmi les mêmes |
//! | un dé, un Gig area, une option, un nombre, une ligne, un remplacement | sa désignation, qui ne nomme aucune carte |
//!
//! Une demande d'effet porte en plus la carte, la ligne et l'endroit du texte qui la posent.
//!
//! <a id="ce-qu-elle-confond"></a>
//! **Ce qu'elle confond** : deux [exemplaires interchangeables](self#les-exemplaires), l'arbre jouant le premier de l'offre ; et,
//! d'un monde à l'autre, deux cartes de même nom et de même rang dans un même lieu, quels que soient leur état, leurs Gears ou
//! leur Power.
//!
//! <a id="les-exemplaires"></a>
//! **Deux exemplaires sont interchangeables** quand ils ont la même carte, dans la même main, le même trash ou le même deck, tous deux
//! vus du siège, et qu'aucun effet de l'état ne nomme l'un d'eux : ni sa source, ni une carte qu'il a liée ou qu'il modifie, ni celle
//! d'une « première fois ». Là, une carte n'a ni orientation, ni Lag, ni Gear : rien d'autre ne les distingue. Au field, au Legends
//! area et aux Eddies, un exemplaire garde toujours son rang. Deux ACTIONS n'en font qu'une quand elles ont en plus le même genre et,
//! hors de ces exemplaires, les mêmes pièces : jouer un Gear sur deux Units reste deux actions. Un ensemble de cibles n'a pas
//! d'ordre : ses cartes sans rang se rangent par leur nom.

use std::collections::{HashMap, HashSet};

use crate::cards::CardBook;
use crate::referee::Guard;
use crate::request::{LegalAction, Offer, designation};
use crate::state::{Binding, EffectInstance, EffectSource, Effects, GameState, ZoneKind};
use crate::view::HiddenCards;
use crate::view::hidden::card_zones;

/// La clef de chaque action de l'offre, dans son ordre.
pub(super) fn keys(state: &GameState, offer: &Offer, book: &CardBook) -> Result<Vec<String>, Guard> {
    let request = offer.request();
    let asking = offer
        .ask()
        .map(|ask| format!("{}/{}/{}", ask.card, ask.line, ask.at))
        .unwrap_or_default();
    let names = match offer.actions().iter().all(|action| action.designates().is_empty()) {
        true => HashMap::new(),
        false => names(state, request.seat, book)?,
    };
    let key = |action: &LegalAction| {
        let mut key = format!("{}:{asking}:{}", request.seat, action.kind().as_str());
        for name in unordered(action.designates(), &names) {
            key.push(',');
            key.push_str(name);
        }

        key
    };

    Ok(offer.actions().iter().map(key).collect())
}

/// Les noms de ces pièces, les [exemplaires](self#les-exemplaires) sans rang rangés entre leurs places.
fn unordered<'a>(pieces: &'a [String], names: &'a HashMap<String, String>) -> Vec<&'a str> {
    let mut named: Vec<&str> = pieces
        .iter()
        .map(|piece| names.get(piece).unwrap_or(piece).as_str())
        .collect();
    let places: Vec<usize> = (0..named.len()).filter(|at| named[*at].ends_with("#0")).collect();
    let mut loose: Vec<&str> = places.iter().map(|at| named[*at]).collect();
    loose.sort_unstable();
    for (at, name) in places.into_iter().zip(loose) {
        named[at] = name;
    }

    named
}

/// Les cartes qu'un effet de l'état nomme par leur identité.
fn marked(effects: &Effects) -> HashSet<&str> {
    let running = effects.resolving.iter().chain(&effects.suspended);
    let instances = effects.pending.iter().chain(running.clone().map(|one| &one.effect));
    let sources = instances.clone().map(|one| &one.source);
    let sources = sources.chain(effects.lasting.iter().map(|one| &one.source));
    let sources = sources.chain(effects.delayed.iter().map(|one| &one.source));
    let bound = instances.flat_map(|one| &one.bound);
    let bound = bound.chain(running.flat_map(|one| &one.done));
    let bound = bound.chain(effects.delayed.iter().flat_map(|one| &one.bound));
    let cards = bound.flat_map(|Binding { cards, .. }| cards);
    let cards = cards.chain(effects.lasting.iter().flat_map(|one| &one.cards));
    let cards = cards.chain(effects.replaced.iter().flat_map(|one| &one.cards));
    let cards = cards.chain(effects.once_per_turn.iter().filter_map(|one| one.about.as_ref()));

    sources
        .map(|EffectSource { id, .. }| id)
        .chain(cards)
        .map(String::as_str)
        .collect()
}

/// Le nom de chaque carte des zones et de chaque effet en attente, pour ce siège. La table se consulte, elle ne se parcourt
/// jamais.
fn names(state: &GameState, seat: i64, book: &CardBook) -> Result<HashMap<String, String>, Guard> {
    let hidden = HiddenCards::of(state, seat, book)?;
    let marked = marked(&state.effects);
    let mut names = HashMap::new();
    for holder in &state.seats {
        for (zone, place, cards) in card_zones(holder) {
            let ranked = matches!(zone, ZoneKind::Field | ZoneKind::Legends | ZoneKind::Eddies);
            let mut copies: HashMap<&str, usize> = HashMap::new();
            for card in cards {
                let name = if hidden.hides(&card.id) {
                    hidden.name(&card.id).to_owned()
                } else {
                    let slug = card.card.slug();
                    let rank = match ranked || marked.contains(card.id.as_str()) {
                        true => {
                            let rank = copies.entry(slug).or_default();
                            *rank += 1;
                            *rank
                        }
                        false => 0,
                    };
                    format!("s{}-{place}-{slug}#{rank}", holder.seat)
                };
                names.insert(card.id.clone(), name);
            }
        }
    }
    let mut same: HashMap<(&str, i64), usize> = HashMap::new();
    for EffectInstance { id, source, line, .. } in &state.effects.pending {
        let rank = same.entry((source.card.as_str(), *line)).or_default();
        *rank += 1;
        names.insert(designation::effect(*id), format!("{}/{line}#{rank}", source.card));
    }

    Ok(names)
}

#[cfg(test)]
mod tests {
    use serde_json::Value;

    use super::*;
    use crate::state::{EffectDuration, LastingEffect};
    use crate::{deck, setup};

    /// L'origine d'une partie, puis au siège 0 : deux exemplaires d'une carte en main, deux d'une autre au field, face visible.
    fn dealt(copies: [usize; 2]) -> GameState {
        let data: Value = serde_json::from_str(include_str!("../../tests/counted-games.json")).unwrap();
        let list = data["games"][0]["lists"][0].as_str().unwrap();
        let deck = deck::read(data["lists"][list].as_str().unwrap(), CardBook::shared().unwrap()).unwrap();
        let mut state = setup::origin(&deck, &deck, Some(1));
        let zones = &mut state.seats[0].zones;
        let mut slugs: Vec<String> = Vec::new();
        for card in &zones.deck {
            let same = zones.deck.iter().filter(|one| one.card == card.card).count();
            if same > 2 && !slugs.iter().any(|slug| slug == card.card.slug()) {
                slugs.push(card.card.slug().to_owned());
            }
        }
        let mut take = |slug: &str, copy: usize| {
            let places = zones.deck.iter().enumerate();
            let place = places.filter(|(_, card)| card.card.slug() == slug).nth(copy).unwrap().0;
            zones.deck.remove(place)
        };
        for copy in copies {
            zones.hand.push(take(&slugs[0], copy));
            let mut unit = take(&slugs[1], copy);
            unit.face_up = true;
            zones.field.push(unit);
        }

        state
    }

    fn named(state: &GameState, seat: i64) -> (Vec<String>, Vec<String>, String) {
        let names = names(state, seat, CardBook::shared().unwrap()).unwrap();
        let zones = &state.seats[0].zones;
        let of = |cards: &[crate::state::CardInstance]| cards.iter().map(|card| names[&card.id].clone()).collect();

        (of(&zones.hand), of(&zones.field), names[&zones.legends[1].id].clone())
    }

    #[test]
    fn une_carte_se_nomme_par_ce_que_le_siege_demande_en_voit() {
        let state = dealt([0, 0]);
        let (hand, field, legend) = named(&state, 0);
        assert_eq!(hand[0], hand[1]);
        assert!(hand[0].starts_with("s0-hand-") && hand[0].ends_with("#0"), "{hand:?}");
        assert!(field[0].ends_with("#1") && field[1].ends_with("#2"), "{field:?}");
        // Sa propre Legend face cachée, il ne la voit pas : sa place.
        assert_eq!(legend, "s0-legends-01");

        let (hand, seen, _) = named(&state, 1);
        assert_eq!(hand, ["s0-hand-00", "s0-hand-01"]);
        assert_eq!(seen, field);
    }

    #[test]
    fn un_exemplaire_qu_un_effet_nomme_se_distingue_de_l_autre() {
        let mut state = dealt([0, 0]);
        let held = state.seats[0].zones.hand[1].clone();
        state.effects.lasting.push(LastingEffect {
            source: EffectSource {
                id: "s1-m01".to_owned(),
                card: held.card.slug().to_owned(),
                owner: 1,
                seat: None,
                zone: None,
                face_up: true,
                power: None,
            },
            controller: 1,
            line: 0,
            at: "effects.0".to_owned(),
            cards: vec![held.id],
            amount: Some(1),
            duration: EffectDuration::ThisTurn,
            while_: None,
            turn: 0,
        });

        let (hand, _, _) = named(&state, 0);
        assert!(hand[0].ends_with("#0") && hand[1].ends_with("#1"), "{hand:?}");
    }

    #[test]
    fn un_ensemble_de_cibles_n_a_pas_d_ordre_et_une_carte_a_rang_garde_sa_place() {
        let names = [("a", "s0-hand-x#0"), ("b", "s0-hand-y#0"), ("c", "s0-field-z#1")];
        let names: HashMap<String, String> = names.map(|(id, name)| (id.to_owned(), name.to_owned())).into();
        let of = |pieces: &[&str]| {
            let pieces: Vec<String> = pieces.iter().map(|piece| (*piece).to_owned()).collect();
            unordered(&pieces, &names).join(",")
        };

        assert_eq!(of(&["b", "c", "a"]), "s0-hand-x#0,s0-field-z#1,s0-hand-y#0");
        assert_eq!(of(&["b", "c", "a"]), of(&["a", "c", "b"]));
        assert_ne!(of(&["c", "a"]), of(&["a", "c"]));
    }

    #[test]
    fn deux_mondes_aux_exemplaires_differents_donnent_les_memes_noms() {
        let (one, other) = (dealt([0, 0]), dealt([1, 1]));
        assert_ne!(one.seats[0].zones.hand[0].id, other.seats[0].zones.hand[0].id);
        assert_eq!(named(&one, 0), named(&other, 0));
    }
}
