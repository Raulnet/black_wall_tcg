//! Ce que la phrase d'une ligne nomme, en données : une entrée par désignation du fait, puis la source de l'effet qui a
//! demandé. Le PHP lit ces mêmes choses dans les deux états (`CyberpunkJournalSight::words()`,
//! `CyberpunkDesignationNames`) ; ici elles sont rendues, et l'appelant écrit les mots.
//!
//! <a id="quel-etat"></a>
//! **Chaque pièce se lit dans l'état où le PHP la lit** : une carte, un dé, dans l'état que la ligne laisse ; un effet, un
//! remplacement, une ligne de texte, dans celui où elle a été donnée, sauf si la réponse révèle leur carte
//! ([`Sight::state_of`]).
//!
//! <a id="option-cachee"></a>
//! **Une option est cachée avec la source de l'effet qui la demande** : son texte est imprimé sur cette carte, et
//! `detail.effect.text` est tu dans la même ligne. L'appelant n'en dit que le rang.

use serde::Serialize;

use super::Row;
use super::sight::Sight;
use crate::invariants::{held_cards, instances};
use crate::ordered::Ordered;
use crate::request::designation;
use crate::state::{DieShape, GameState};
use crate::view::hidden::card_zones;

/// Une pièce, chaque clef sans objet `null`.
#[derive(Debug, Default, PartialEq, Serialize)]
pub struct Piece {
    id: String,
    hidden: bool,
    card: Option<String>,
    seat: Option<i64>,
    zone: Option<String>,
    die: Option<Die>,
}

/// `value` est `null` quand aucune zone ne tient plus le dé : la phrase ne dit alors que sa forme.
#[derive(Debug, PartialEq, Serialize)]
struct Die {
    shape: DieShape,
    value: Option<i64>,
}

/// Une carte dans une zone.
struct Placed {
    seat: i64,
    zone: String,
    card: String,
}

pub fn of(row: &Row, sight: &Sight) -> Vec<Piece> {
    let fact = row.detail.get("fact").and_then(|fact| fact.get("designates"));
    let designates: Vec<&str> = match fact {
        Some(Ordered::List(designates)) => designates.iter().filter_map(Ordered::text).collect(),
        _ => Vec::new(),
    };
    let effect = row.detail.get("effect");
    let source = effect.and_then(|effect| effect.get("source")).and_then(Ordered::text);
    let mut pieces: Vec<Piece> = Vec::with_capacity(designates.len() + 1);
    for (rank, id) in designates.iter().enumerate() {
        let of = rank.checked_sub(1).map(|rank| designates[rank]);
        let mut named = piece(id, of, sight);
        if designation::index_of("o", id).is_some() {
            named.hidden = source.is_some_and(|source| sight.hides(source));
        }
        pieces.push(named);
    }
    if let Some(source) = source {
        let card = effect.and_then(|effect| effect.get("card")).and_then(Ordered::text);
        pieces.push(asking(source, card, sight));
    }

    pieces
}

/// La source de l'effet qui a demandé. Un Program qui se résout n'est dans aucune zone (4.14.2) : sa carte est celle que
/// la demande porte, révélée depuis qu'il a été joué.
fn asking(source: &str, card: Option<&str>, sight: &Sight) -> Piece {
    match (card, placed(source, sight)) {
        (Some(card), None) => Piece {
            id: source.to_owned(),
            card: Some(card.to_owned()),
            ..Piece::default()
        },
        _ => piece(source, None, sight),
    }
}

/// `CyberpunkJournalSight::words()` sans les mots ; `of` est la désignation qui précède, la carte d'une ligne `l{n}`.
fn piece(id: &str, of: Option<&str>, sight: &Sight) -> Piece {
    if let Some(placed) = placed(id, sight) {
        let hidden = sight.hides(id);
        return Piece {
            id: sight.name(id),
            hidden,
            card: (!hidden).then_some(placed.card),
            seat: Some(placed.seat),
            zone: Some(placed.zone),
            die: None,
        };
    }
    if let Some(identity) = designation::die_of(id) {
        return die(id, identity.shape, sight.after());
    }
    if let Some(seat) = designation::gig_area_of(id) {
        return Piece {
            id: id.to_owned(),
            seat: Some(seat),
            zone: Some("gig".to_owned()),
            ..Piece::default()
        };
    }

    given(id, of, sight)
}

/// Où est la carte : dans l'état que la ligne laisse, sinon dans celui où elle a été donnée.
fn placed(id: &str, sight: &Sight) -> Option<Placed> {
    place(sight.after(), id).or_else(|| place(sight.before(), id))
}

fn place(state: &GameState, id: &str) -> Option<Placed> {
    state.seats.iter().find_map(|seat| {
        card_zones(seat).into_iter().find_map(|(_, zone, cards)| {
            cards.iter().find(|card| card.id == id).map(|card| Placed {
                seat: seat.seat,
                zone: zone.to_owned(),
                card: card.card.to_string(),
            })
        })
    })
}

/// `CyberpunkDesignationNames::die()` : la première zone, Fixer area puis Gig area, qui tient ce dé.
fn die(id: &str, shape: DieShape, after: &GameState) -> Piece {
    let held = after.seats.iter().find_map(|seat| {
        [("fixer", &seat.zones.fixer), ("gig", &seat.zones.gig)]
            .into_iter()
            .find_map(|(zone, dice)| {
                let owned = |owner| {
                    designation::die(&crate::state::DieIdentity { owner, shape })
                        == id.strip_suffix('\n').unwrap_or(id)
                };
                let die = dice.iter().find(|die| die.shape == shape && owned(die.owner));
                die.map(|die| (seat.seat, zone.to_owned(), die.value))
            })
    });

    Piece {
        id: id.to_owned(),
        seat: held.as_ref().map(|(seat, _, _)| *seat),
        die: Some(Die {
            shape,
            value: held.as_ref().map(|(_, _, value)| *value),
        }),
        zone: held.map(|(_, zone, _)| zone),
        ..Piece::default()
    }
}

/// Ce qui se nomme par les effets de l'état d'avant (`CyberpunkDesignationNames::name()`) : une carte tenue par ses
/// seuls effets, un effet et un remplacement par leur carte, une ligne par celle dont elle est le texte. Une option, un
/// nombre ou un type de carte n'ont que leur identifiant.
fn given(id: &str, of: Option<&str>, sight: &Sight) -> Piece {
    let before = sight.before();
    let bare = || Piece {
        id: id.to_owned(),
        ..Piece::default()
    };
    if let Some(card) = held(before, id) {
        return Piece {
            card: Some(card),
            ..bare()
        };
    }
    if let Some(index) = designation::index_of("e", id) {
        let effect = instances(before).into_iter().find(|effect| effect.id == index);
        return effect.map_or_else(bare, |effect| Piece {
            id: id.to_owned(),
            ..source(&effect.source.id, Some(&effect.source.card), sight)
        });
    }
    if let Some(index) = designation::index_of("r", id) {
        let replaced = &before.effects.replaced;
        let mark = usize::try_from(index).ok().and_then(|index| replaced.get(index));
        return mark.map_or_else(bare, |mark| Piece {
            id: id.to_owned(),
            ..source(&mark.card, None, sight)
        });
    }
    if designation::index_of("l", id).is_some() {
        return of.map_or_else(bare, |of| Piece {
            id: id.to_owned(),
            seat: None,
            zone: None,
            ..source(of, None, sight)
        });
    }

    bare()
}

/// La carte `id` dans l'état où elle se lit ([`Sight::state_of`]), cachée si le siège ne la voit ni avant ni après ;
/// `known` est sa carte du corpus quand aucune zone ni aucun effet ne la tient plus.
fn source(id: &str, known: Option<&str>, sight: &Sight) -> Piece {
    let state = sight.state_of(id);
    let placed = place(state, id);
    let hidden = sight.hides(id);
    let (seat, zone) = placed.as_ref().map(|placed| (placed.seat, placed.zone.clone())).unzip();
    let card = placed.map(|placed| placed.card).or_else(|| held(state, id));

    Piece {
        id: id.to_owned(),
        hidden,
        card: card.or_else(|| known.map(str::to_owned)).filter(|_| !hidden),
        seat,
        zone,
        die: None,
    }
}

/// `HeldCards::of()` : la carte d'un Program qui se résout, tenue par ses seuls effets.
fn held(state: &GameState, id: &str) -> Option<String> {
    let held = held_cards(state).into_iter().find(|card| card.id == id);

    held.map(|card| card.card.to_string())
}
