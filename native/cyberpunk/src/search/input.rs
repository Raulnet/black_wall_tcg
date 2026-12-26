//! `SearchInput` — ce que la recherche reçoit d'une partie en cours (cyberpunk E15/1.1).
//!
//! | Champ | Ce qu'il dit |
//! |---|---|
//! | `state` | la clef `state` de la vue : l'état masqué pour ce siège ([ce qu'il en retire](crate::view::mask#etat)) |
//! | `actions` | l'offre faite à ce siège, une carte cachée nommée par sa place ; vide quand un autre est demandé |
//! | `unseen` | par joueur, ses places cachées et les cartes de sa liste qui les remplissent |
//!
//! <a id="les-non-vues"></a>
//! **Une carte non vue est une carte des listes qu'aucune zone visible ne montre.** Les identités suivent la liste
//! ([`setup::origin`]) : les non-vues sont donc les cartes de l'origine moins celles que la vue nomme. Dire qu'une identité
//! est non vue ne dit pas où elle est ; seule sa place le dirait, et la vue ne la donne pas.
//!
//! **Deux ensembles par joueur, jamais mêlés** : le dos d'une carte dit si elle est une Legend (3.4.1), et une Legend ne va
//! qu'au Legends area ou au field, sinon hors du jeu (4.4, 4.4.1). Une carte cachée du Legends area est donc une de ses
//! Legends ; une carte cachée de la main, du deck ou de l'Eddies area est de son main deck. Il y a toujours autant de
//! places que de cartes non vues.
//!
//! <a id="sans-memoire"></a>
//! **Aucune mémoire** : ce qu'un siège a vu et ne voit plus — une carte regardée, révélée ou remise en main — est non vu
//! comme le reste.

use std::collections::HashSet;

use serde::Serialize;

use crate::deck::GameDeck;
use crate::referee::Guard;
use crate::request::LegalAction;
use crate::setup;
use crate::state::{ZoneKind, to_php_json};
use crate::view::mask::{self, MaskedCard, MaskedSource, MaskedState, MaskedZones};
use crate::view::{HiddenCards, Reading};

/// Ce que la recherche lit. Elle ne se bâtit que d'une vue de siège ([`SearchInput::of`]).
#[derive(Serialize)]
pub struct SearchInput<'a> {
    viewer: i64,
    pub(crate) state: MaskedState<'a>,
    #[serde(serialize_with = "ids")]
    actions: Vec<LegalAction>,
    unseen: [Unseen; 2],
}

/// Ce que le siège ne voit pas des cartes d'UN joueur.
#[derive(Debug, Clone, Default, PartialEq, Serialize)]
pub struct Unseen {
    pub legends: UnseenPool,
    pub main: UnseenPool,
}

/// Des places cachées, et les cartes parmi lesquelles elles se tirent : autant des unes que des autres.
#[derive(Debug, Clone, Default, PartialEq, Serialize)]
pub struct UnseenPool {
    /// Zone après zone, chacune dans son ordre : l'index 0 du deck est sa carte du dessus.
    pub places: Vec<HiddenPlace>,
    /// Dans l'ordre de la liste, qui ne dit rien de celui des places.
    pub cards: Vec<UnseenCard>,
}

impl UnseenPool {
    /// Combien de cartes cette zone cache.
    pub fn hidden_in(&self, zone: ZoneKind) -> usize {
        self.places.iter().filter(|place| place.zone == zone).count()
    }
}

/// Une place cachée : sa zone, et [son nom](crate::view::hidden#nom-de-place), celui que `state` et `actions` emploient.
#[derive(Debug, Clone, PartialEq, Serialize)]
pub struct HiddenPlace {
    pub zone: ZoneKind,
    pub name: String,
}

/// Un exemplaire non vu : l'identité que l'origine lui donne, et sa carte.
#[derive(Debug, Clone, PartialEq, Serialize)]
pub struct UnseenCard {
    pub id: String,
    pub card: String,
}

impl<'a> SearchInput<'a> {
    /// `decks` : les deux listes de la partie, celle du siège 0 puis celle du siège 1. Refuse une lecture sans siège, et des
    /// listes qui ne sont pas celles de la partie.
    pub fn of(reading: &'a Reading<'_>, decks: [&GameDeck<'_>; 2]) -> Result<SearchInput<'a>, Guard> {
        let Some(viewer) = reading.viewer() else {
            return Err(Guard::invalid(
                "search_without_seat",
                "la recherche lit la vue d'un siège, jamais l'état sans masque",
            ));
        };
        let state = masked(reading);
        let unseen = unseen(&state, decks)?;

        Ok(SearchInput {
            viewer,
            state,
            actions: actions(reading, viewer)?,
            unseen,
        })
    }

    /// Le siège qui cherche.
    pub fn viewer(&self) -> i64 {
        self.viewer
    }

    /// Son offre : ce que la recherche doit départager.
    pub fn actions(&self) -> &[LegalAction] {
        &self.actions
    }

    /// Ce qu'il ne voit pas des cartes du joueur `owner`, son propre deck compris.
    pub fn unseen(&self, owner: i64) -> &Unseen {
        &self.unseen[owner as usize]
    }

    /// L'entrée écrite : deux entrées égales à l'octet sont la même pour la recherche.
    pub fn write(&self) -> String {
        to_php_json(self)
    }
}

/// L'état masqué de la vue, la vente et l'appel du tour nommés comme le reste. La vue sert ces deux identités telles
/// quelles ; une carte vendue ou appelée qu'un effet aurait remise en zone cachée s'y suivrait, et son identité dit sa
/// carte à qui a la liste.
fn masked<'a>(reading: &'a Reading<'_>) -> MaskedState<'a> {
    let hidden: &'a HiddenCards = reading.hidden();
    let mut state = MaskedState::of(reading.state(), hidden);
    for seat in &mut state.seats {
        seat.sold_this_turn = seat.sold_this_turn.map(|id| hidden.name(id));
        seat.called_this_turn = seat.called_this_turn.map(|id| hidden.name(id));
    }

    state
}

/// L'offre du siège, ses pièces nommées pour lui ; l'action que le moteur juge, à côté de chacune, ne passe pas.
fn actions(reading: &Reading, viewer: i64) -> Result<Vec<LegalAction>, Guard> {
    let Some(offer) = reading.offer().filter(|offer| offer.request().seat == viewer) else {
        return Ok(Vec::new());
    };
    let named = mask::actions(offer, reading.hidden())
        .map_err(|error| Guard::invalid("inconsistent_action", error.to_string()))?;

    Ok(named.into_iter().map(|(action, _judged)| action).collect())
}

/// Les places cachées et les cartes [non vues](self#les-non-vues), lues de l'état MASQUÉ et des listes.
fn unseen(state: &MaskedState, decks: [&GameDeck<'_>; 2]) -> Result<[Unseen; 2], Guard> {
    let mut unseen = [Unseen::default(), Unseen::default()];
    let mut seen: HashSet<&str> = held(state).collect();
    for (one, seat) in unseen.iter_mut().zip(&state.seats) {
        for (zone, cards) in card_zones(&seat.zones) {
            for card in cards {
                match card {
                    MaskedCard::Seen(card) => {
                        seen.insert(&card.id);
                    }
                    MaskedCard::Hidden { id, .. } => one.pool(zone).places.push(HiddenPlace {
                        zone,
                        name: (*id).to_owned(),
                    }),
                }
            }
        }
    }
    let mut listed = HashSet::new();
    let origin = setup::origin(decks[0], decks[1], None);
    for (one, seat) in unseen.iter_mut().zip(origin.seats) {
        for (zone, cards) in [
            (ZoneKind::Legends, seat.zones.legends),
            (ZoneKind::Deck, seat.zones.deck),
        ] {
            for card in cards {
                if !seen.contains(card.id.as_str()) {
                    one.pool(zone).cards.push(UnseenCard {
                        id: card.id.clone(),
                        card: card.card.slug().to_owned(),
                    });
                }
                listed.insert((card.id, card.card.slug().to_owned()));
            }
        }
    }
    check(state, &unseen, &listed)?;

    Ok(unseen)
}

impl Unseen {
    /// L'ensemble d'une carte cachée dans cette zone.
    fn pool(&mut self, zone: ZoneKind) -> &mut UnseenPool {
        match zone {
            ZoneKind::Legends => &mut self.legends,
            _ => &mut self.main,
        }
    }
}

/// Les listes sont celles de la partie : chaque carte vue y est, et les non-vues remplissent exactement les places.
fn check(state: &MaskedState, unseen: &[Unseen; 2], listed: &HashSet<(String, String)>) -> Result<(), Guard> {
    let zones = state.seats.iter().flat_map(|seat| card_zones(&seat.zones));
    let stranger = zones.flat_map(|(_, cards)| cards).find_map(|card| match card {
        MaskedCard::Seen(card) if !listed.contains(&(card.id.clone(), card.card.slug().to_owned())) => Some(*card),
        _ => None,
    });
    if let Some(card) = stranger {
        return Err(Guard::invalid(
            "not_these_lists",
            format!("{} ({}) n'est dans aucune des deux listes", card.id, card.card),
        ));
    }
    for (owner, one) in unseen.iter().enumerate() {
        for (what, pool) in [("Legends", &one.legends), ("cartes du main deck", &one.main)] {
            let (places, cards) = (pool.places.len(), pool.cards.len());
            if places != cards {
                return Err(Guard::invalid(
                    "not_these_lists",
                    format!("siège {owner} : {places} places cachées pour {cards} {what} non vues"),
                ));
            }
        }
    }

    Ok(())
}

/// Les cartes que les effets montrent : la source d'un effet, dont le Program en cours de jeu, qui n'est dans aucune zone
/// (4.14.2).
fn held<'a>(state: &MaskedState<'a>) -> impl Iterator<Item = &'a str> {
    let effects = &state.effects;
    let pending = effects.pending.iter().map(|one| &one.source);
    let resolutions = effects.resolving.iter().chain(&effects.suspended);

    pending
        .chain(resolutions.map(|one| &one.effect.source))
        .filter_map(|source| match source {
            MaskedSource::Seen(source) => Some(source.id.as_str()),
            MaskedSource::Hidden { .. } => None,
        })
}

/// Les sept zones de cartes, dans l'ordre de [`crate::view::hidden`].
fn card_zones<'b, 'a>(zones: &'b MaskedZones<'a>) -> [(ZoneKind, &'b [MaskedCard<'a>]); 7] {
    [
        (ZoneKind::Hand, &zones.hand),
        (ZoneKind::Deck, &zones.deck),
        (ZoneKind::Field, &zones.field),
        (ZoneKind::Legends, &zones.legends),
        (ZoneKind::Eddies, &zones.eddies),
        (ZoneKind::Trash, &zones.trash),
        (ZoneKind::Removed, &zones.removed),
    ]
}

/// Une action s'écrit par son identifiant, qui porte son genre et ce qu'elle désigne.
fn ids<S: serde::Serializer>(actions: &[LegalAction], serializer: S) -> Result<S::Ok, S::Error> {
    serializer.collect_seq(actions.iter().map(LegalAction::id))
}
