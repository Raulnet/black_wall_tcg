//! `SearchInput` — ce que la recherche reçoit d'une partie en cours (cyberpunk E15/1.1).
//!
//! | Champ | Ce qu'il dit |
//! |---|---|
//! | `state` | la clef `state` de la vue : l'état masqué pour ce siège ([ce qu'il en retire](crate::view::mask#etat)), plus [ce qui est public](self#les-faits-publics) |
//! | `actions` | l'offre faite à ce siège, une carte cachée nommée par sa place ; vide quand un autre est demandé |
//! | `departed` | la zone et la Power qu'avait un voleur parti, par effet : la vue ne la sert pas |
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
//! <a id="la-carte-d-un-effet"></a>
//! **La carte d'un effet en cours se lit**, où qu'elle soit partie : l'effet est public, et les deux joueurs l'ont vue
//! le produire. Tant qu'il attend, se résout ou dure, sa source garde sa carte dans `state`, et sa place est rangée dans
//! [`Unseen::known`], hors des ensembles à tirer. L'effet éteint, elle redevient non vue (ADR 0913).
//!
//! <a id="les-faits-publics"></a>
//! **Deux faits que les deux joueurs ont vus entrent aussi**, que la vue du plateau ne sert pas : la dernière Power d'un
//! voleur parti (`departed`), et chaque « première fois ce tour » passée, qu'un exemplaire de sa carte soit visible ou
//! non. Une telle marque ne montre aucune carte : le moteur l'écrit pour chaque exemplaire de la partie, où qu'il
//! soit ([`crate::effect::event::hearing`]), si bien qu'elle se déduit des listes et de l'événement. **Une seule n'entre
//! pas** : celle qui parle d'une pièce que le siège ne voit plus, parce que la pièce est le plus souvent l'exemplaire même
//! dont la marque dit la carte.
//!
//! <a id="sans-memoire"></a>
//! **Aucune autre mémoire** : ce qu'un siège a vu et ne voit plus — une carte regardée, révélée ou remise en main — est
//! non vu comme le reste.

use std::collections::HashSet;

use serde::Serialize;

use crate::deck::GameDeck;
use crate::referee::Guard;
use crate::request::LegalAction;
use crate::setup;
use crate::state::{EffectInstance, Effects, GameState, ZoneKind, to_php_json};
use crate::view::hidden;
use crate::view::mask::{self, MaskedCard, MaskedEffects, MaskedMark, MaskedSource, MaskedState, MaskedZones};
use crate::view::{HiddenCards, Reading};

/// Ce que la recherche lit. Elle ne se bâtit que d'une vue de siège ([`SearchInput::of`]).
#[derive(Serialize)]
pub struct SearchInput<'a> {
    viewer: i64,
    pub(crate) state: MaskedState<'a>,
    #[serde(serialize_with = "ids")]
    actions: Vec<LegalAction>,
    pub(crate) departed: Vec<Departed>,
    unseen: [Unseen; 2],
}

/// Ce que le siège ne voit pas des cartes d'UN joueur.
#[derive(Debug, Clone, Default, PartialEq, Serialize)]
pub struct Unseen {
    pub legends: UnseenPool,
    pub main: UnseenPool,
    /// Ses places cachées dont la carte se sait : [la source d'un effet en cours](self#la-carte-d-un-effet).
    pub known: Vec<KnownCard>,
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

/// Une place cachée, et la carte qui s'y trouve.
#[derive(Debug, Clone, PartialEq, Serialize)]
pub struct KnownCard {
    pub place: HiddenPlace,
    pub card: UnseenCard,
}

/// Le voleur que l'effet `effect` nomme a quitté le plateau avant de voler : ce qu'il était alors
/// ([`crate::state::DepartedThief`]). Laquelle c'est se lit des liaisons de l'effet, par sa place si elle est cachée.
#[derive(Debug, Clone, PartialEq, Serialize)]
pub(crate) struct Departed {
    pub(crate) effect: i64,
    pub(crate) zone: ZoneKind,
    pub(crate) power: i64,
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
        let unseen = unseen(&state, known(reading), decks)?;

        Ok(SearchInput {
            viewer,
            state,
            actions: actions(reading, viewer)?,
            departed: departed(&reading.state().effects),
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
    show(&mut state.effects, &reading.state().effects, hidden);

    state
}

/// Les sources des effets et les premières fois passées, dites en entier : [la carte](self#la-carte-d-un-effet) et
/// [les faits](self#les-faits-publics) que la vue du plateau tait.
fn show<'a>(masked: &mut MaskedEffects<'a>, effects: &'a Effects, hidden: &'a HiddenCards) {
    let resolutions = masked.resolving.iter_mut().chain(&mut masked.suspended);
    let shown = masked.pending.iter_mut().chain(resolutions.map(|one| &mut one.effect));
    for (one, effect) in shown.zip(instances(effects)) {
        one.source = MaskedSource::Seen(&effect.source);
    }
    for (one, effect) in masked.lasting.iter_mut().zip(&effects.lasting) {
        one.source = MaskedSource::Seen(&effect.source);
    }
    for (one, effect) in masked.delayed.iter_mut().zip(&effects.delayed) {
        one.source = MaskedSource::Seen(&effect.source);
    }
    let sources = sources(effects);
    let told = |about: &str| !hidden.hides(about) || sources.contains(about);
    let marks = effects.once_per_turn.iter();
    masked.once_per_turn = marks
        .filter(|mark| mark.about.as_deref().is_none_or(told))
        .map(|mark| MaskedMark::of(mark, hidden))
        .collect();
}

/// Les effets en attente, puis celui qui se résout, puis celui qu'un remplacement a suspendu.
fn instances(effects: &Effects) -> impl Iterator<Item = &EffectInstance> {
    let resolutions = effects.resolving.iter().chain(&effects.suspended);

    effects.pending.iter().chain(resolutions.map(|one| &one.effect))
}

/// Les identités des sources de tous les effets, celles des remplacements qu'une action attend comprises.
fn sources(effects: &Effects) -> HashSet<&str> {
    let lasting = effects.lasting.iter().map(|effect| &effect.source);
    let delayed = effects.delayed.iter().map(|effect| &effect.source);
    let sources = instances(effects)
        .map(|effect| &effect.source)
        .chain(lasting)
        .chain(delayed);

    sources
        .map(|source| source.id.as_str())
        .chain(effects.replaced.iter().map(|mark| mark.card.as_str()))
        .collect()
}

/// Par joueur, les places cachées où se trouve la source d'un effet, et leur carte.
fn known(reading: &Reading) -> [Vec<KnownCard>; 2] {
    let state: &GameState = reading.state();
    let sources = sources(&state.effects);
    let of = |seat: usize| {
        let cards = hidden::card_zones(&state.seats[seat]).into_iter();
        let cards = cards.flat_map(|(zone, _, cards)| cards.iter().map(move |card| (zone, card)));

        cards
            .filter(|(_, card)| sources.contains(card.id.as_str()) && reading.hidden().hides(&card.id))
            .map(|(zone, card)| KnownCard {
                place: HiddenPlace {
                    zone,
                    name: reading.hidden().name(&card.id).to_owned(),
                },
                card: UnseenCard {
                    id: card.id.clone(),
                    card: card.card.slug().to_owned(),
                },
            })
            .collect()
    };

    [of(0), of(1)]
}

/// Les voleurs partis, effet par effet.
fn departed(effects: &Effects) -> Vec<Departed> {
    let departed = instances(effects).filter_map(|effect| {
        effect.thief.as_ref().map(|thief| Departed {
            effect: effect.id,
            zone: thief.zone,
            power: thief.power,
        })
    });

    departed.collect()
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

/// Les places cachées et les cartes [non vues](self#les-non-vues), lues de l'état MASQUÉ, des places dont la carte se sait
/// et des listes.
fn unseen(state: &MaskedState, known: [Vec<KnownCard>; 2], decks: [&GameDeck<'_>; 2]) -> Result<[Unseen; 2], Guard> {
    let mut unseen = known.map(|known| Unseen {
        known,
        ..Unseen::default()
    });
    // La source d'un effet est vue, dans une zone cachée ou dans aucune (4.14.2).
    let mut seen: HashSet<&str> = held(state).collect();
    let told: Vec<KnownCard> = unseen.iter().flat_map(|one| one.known.clone()).collect();
    seen.extend(told.iter().map(|one| one.card.id.as_str()));
    for (one, seat) in unseen.iter_mut().zip(&state.seats) {
        for (zone, cards) in card_zones(&seat.zones) {
            for card in cards {
                match card {
                    MaskedCard::Seen(card) => {
                        seen.insert(&card.id);
                    }
                    MaskedCard::Hidden { id, .. } if told.iter().any(|one| one.place.name == *id) => {}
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
