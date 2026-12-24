//! `CyberpunkHiddenCards` — les cartes qu'un siège ne voit pas dans un état, et le nom sous lequel chacune est servie.
//!
//! <a id="qui-voit"></a>
//! **Qui voit une carte** se lit de sa zone et de sa face : la main (5.4.2) est vue de son seul joueur, le deck (5.5.4)
//! de personne ; ailleurs, une carte face visible est vue des deux sièges (5.3.1.1), une carte face cachée d'AUCUN
//! (5.3.1.2), son joueur compris. S'y ajoute ce qu'un effet en cours montre ([`sights`]).
//!
//! <a id="nom-de-place"></a>
//! **Une carte cachée est nommée par sa PLACE**, `s1-hand-03` — siège, zone, rang depuis l'index 0 —, jamais par son
//! identité, qui se suivrait d'une zone cachée à l'autre.

use std::collections::HashMap;

use crate::cards::CardBook;
use crate::effect::sights;
use crate::referee::NotPorted;
use crate::state::{CardInstance, GameState, SeatState, ZoneKind};

/// Les cartes cachées à un lecteur. La table se consulte et ne se parcourt jamais pour écrire : aucun octet ne dépend de
/// son ordre.
pub struct HiddenCards<'a> {
    names: HashMap<&'a str, String>,
}

impl<'a> HiddenCards<'a> {
    /// `CyberpunkHiddenCards::for()`, avec ce qu'un effet en cours montre (`Sights::of()`).
    pub fn of(state: &'a GameState, viewer: i64, book: &CardBook) -> Result<HiddenCards<'a>, NotPorted> {
        let sights = sights::of(state, book)?;
        let mut names = HashMap::new();
        for seat in &state.seats {
            for (zone, slug, cards) in card_zones(seat) {
                for (rank, card) in cards.iter().enumerate() {
                    let shown = sights.get(card.id.as_str()).is_some_and(|watcher| watcher.is(viewer));
                    if !shown && !sees(zone, card, seat.seat, viewer) {
                        names.insert(card.id.as_str(), format!("s{}-{slug}-{rank:02}", seat.seat));
                    }
                }
            }
        }

        Ok(HiddenCards { names })
    }

    /// Rien de caché : le lecteur sans siège.
    pub fn none() -> HiddenCards<'a> {
        HiddenCards { names: HashMap::new() }
    }

    pub fn hides(&self, id: &str) -> bool {
        self.names.contains_key(id)
    }

    /// Le nom de place d'une carte cachée, l'identité d'une carte vue.
    pub fn name<'b>(&'b self, id: &'b str) -> &'b str {
        self.names.get(id).map_or(id, String::as_str)
    }

    /// L'identité de la carte cachée que ce nom de place désigne, le nom lui-même sinon.
    pub fn identity<'b>(&'b self, name: &'b str) -> &'b str {
        let named = self.names.iter().find(|(_, place)| *place == name);
        named.map_or(name, |(id, _)| id)
    }
}

/// `CyberpunkHiddenCards::sees()` : la carte posée dans la zone `zone` du siège `holder`, lue par le siège `viewer`.
fn sees(zone: ZoneKind, card: &CardInstance, holder: i64, viewer: i64) -> bool {
    match zone {
        ZoneKind::Hand => holder == viewer,
        ZoneKind::Deck => false,
        _ => card.face_up,
    }
}

/// `ZoneKind::cardZones()` : les sept zones de cartes d'un siège, dans l'ordre de l'enum PHP, chacune avec son nom.
pub(crate) fn card_zones(seat: &SeatState) -> [(ZoneKind, &'static str, &[CardInstance]); 7] {
    let zones = &seat.zones;

    [
        (ZoneKind::Hand, "hand", &zones.hand),
        (ZoneKind::Deck, "deck", &zones.deck),
        (ZoneKind::Field, "field", &zones.field),
        (ZoneKind::Legends, "legends", &zones.legends),
        (ZoneKind::Eddies, "eddies", &zones.eddies),
        (ZoneKind::Trash, "trash", &zones.trash),
        (ZoneKind::Removed, "removed", &zones.removed),
    ]
}
