//! `Effect\Event\Seen` — une pièce telle qu'elle ÉTAIT quand un événement lui est arrivé (10.10.1) : son identité et
//! sa carte imprimée, le siège qui la controlled, si un Gear était équipé à elle, sa Power là et la zone où elle se
//! tenait — une Legend du terrain est aussi une Unit (4.2.1). Une Unit vaincue se lit ICI avant d'avoir bougé.
//!
//! **La Power lue est celle du PHP** (`Card\CurrentPower::of`) : imprimée, Gears équipés, modificateurs des effets à
//! durée et, depuis la fiche 3.25, modificateurs des effets PERSISTANTS (`PersistentPower::modifiers()`, lus par
//! [`crate::turn::power::of`]). Elle se lit PARESSEUSEMENT ([`Seen::power`]), seulement là où le PHP l'utilise : une
//! Power qu'un lecteur changerait et que personne ne lit ne rend rien « non porté ».

use crate::referee::NotPorted;
use crate::state::{GameState, ZoneKind};

/// `Effect\Event\Seen` — la pièce figée.
#[derive(Debug, Clone, PartialEq)]
pub struct Seen {
    pub id: String,
    pub card: String,
    pub seat: i64,
    pub equipped: bool,
    /// La face de la copie lue.
    pub face_up: bool,
    pub zone: Option<ZoneKind>,
}

/// Les zones qui tiennent des cartes, dans l'ordre des `case` de `ZoneKind` (`ZoneKind::cardZones()`).
pub const CARD_ZONES: [ZoneKind; 7] = [
    ZoneKind::Hand,
    ZoneKind::Deck,
    ZoneKind::Field,
    ZoneKind::Legends,
    ZoneKind::Eddies,
    ZoneKind::Trash,
    ZoneKind::Removed,
];

/// `SeatState::zoneOf()` : la zone de ce siège qui tient la carte, dans l'ordre des zones qui tiennent des cartes.
pub fn zone_of(state: &GameState, seat: usize, id: &str) -> Option<ZoneKind> {
    zone_of_seat(&state.seats[seat], id)
}

/// `SeatState::zoneOf()` sur le siège déjà sous les yeux — la même lecture que [`zone_of`].
pub fn zone_of_seat(seat: &crate::state::SeatState, id: &str) -> Option<ZoneKind> {
    let zones = &seat.zones;
    let area = |zone: ZoneKind| -> &Vec<crate::state::CardInstance> {
        match zone {
            ZoneKind::Hand => &zones.hand,
            ZoneKind::Deck => &zones.deck,
            ZoneKind::Field => &zones.field,
            ZoneKind::Legends => &zones.legends,
            ZoneKind::Eddies => &zones.eddies,
            ZoneKind::Trash => &zones.trash,
            ZoneKind::Removed => &zones.removed,
            ZoneKind::Fixer | ZoneKind::Gig => unreachable!("une zone de dés ne tient pas de carte"),
        }
    };
    CARD_ZONES
        .into_iter()
        .find(|zone| area(*zone).iter().any(|card| card.id == id))
}

/// `GameState::controllerOf()` : le siège dont une zone CONTRÔLÉE tient la carte (1.7.2 : le terrain, le Legends
/// area, l'Eddies area et le Gig area — ce dernier ne tient pas de carte), `None` sinon.
pub fn controller_of(state: &GameState, id: &str) -> Option<i64> {
    state.seats.iter().enumerate().find_map(|(index, seat)| {
        let zone = zone_of(state, index, id)?;
        let controlled = matches!(zone, ZoneKind::Field | ZoneKind::Legends | ZoneKind::Eddies);
        controlled.then_some(seat.seat)
    })
}

/// `Card\CurrentPower::of()` sur le chemin servi : la Power de la pièce `id` telle que le PHP la lit — imprimée,
/// Gears équipés, modificateurs des effets à durée et, depuis la fiche 3.25, modificateurs des effets
/// PERSISTANTS (lus par [`crate::turn::power::of`]). Le combat retenu sur la marque d'une défaite
/// (`Attack::fought()`, branche des marques) reste « non porté » (fiche 3.26).
pub fn current_power(state: &GameState, id: &str) -> Result<i64, NotPorted> {
    // `Attack::fought()` : l'attaque en cours d'abord, sinon le combat retenu sur la marque de défaite de la
    // pièce (1.15, ADR 0880 : un perdant en attente garde son combat) — que `power::of` ne lit pas et qu'un
    // modificateur `while_attacking` / `while_fighting` ou une ligne « while fighting » lirait (fiche 3.26) ;
    // la même garde que `condition.rs::power_readers` (review 3.19, remarque 1).
    if state.attack.is_none()
        && state
            .effects
            .replaced
            .iter()
            .any(|mark| mark.fight.is_some() && mark.cards.iter().any(|one| one == id))
    {
        return Err(NotPorted::new(format!(
            "le combat retenu sur la marque de défaite de `{id}` (`Attack::fought()`, fiche 3.26)"
        )));
    }

    crate::turn::power::of(state, id)
}

impl Seen {
    /// `Seen::of()` : la pièce `$id` où elle se tient dans `$state`, `None` quand aucune zone des deux sièges ne la
    /// tient. **La Power n'est PAS lue ici** : le PHP la fige à la construction (`$board ? CurrentPower::of(...) :
    /// null`), mais une lecture que personne n'utilise n'a aucun effet sur ce que le geste rend. Elle se lit
    /// paresseusement, là où le PHP l'utilise : [`Seen::power`].
    pub fn of(state: &GameState, id: &str) -> Result<Option<Seen>, NotPorted> {
        for (index, seat) in state.seats.iter().enumerate() {
            let Some(zone) = zone_of(state, index, id) else {
                continue;
            };
            let area = match zone {
                ZoneKind::Hand => &seat.zones.hand,
                ZoneKind::Deck => &seat.zones.deck,
                ZoneKind::Field => &seat.zones.field,
                ZoneKind::Legends => &seat.zones.legends,
                ZoneKind::Eddies => &seat.zones.eddies,
                ZoneKind::Trash => &seat.zones.trash,
                ZoneKind::Removed => &seat.zones.removed,
                ZoneKind::Fixer | ZoneKind::Gig => continue,
            };
            let mut card = None;
            let mut equipped = false;
            for one in area {
                if one.id == id {
                    card = Some(one);
                }
                equipped = equipped || one.equipped_to.as_deref() == Some(id);
            }
            let Some(card) = card else {
                return Ok(None);
            };

            return Ok(Some(Seen {
                id: id.to_owned(),
                card: card.card.clone(),
                seat: seat.seat,
                equipped,
                face_up: card.face_up,
                zone: Some(zone),
            }));
        }

        Ok(None)
    }

    /// La Power figée — lue PARESSEUSEMENT sur `$read`, l'état où la pièce a été vue, seulement là où le PHP
    /// l'utilise : un filtre de valeur (`EventMatch::filtered()`), la marge d'un déclencheur créé
    /// (`Awaited::met()`), la source d'un effet rendu pending (`Triggered`). Sur le terrain et le Legends area
    /// seulement (`$board`), comme le PHP ; ailleurs `None`.
    pub fn power(&self, read: &GameState) -> Result<Option<i64>, NotPorted> {
        let board = matches!(self.zone, Some(ZoneKind::Field) | Some(ZoneKind::Legends));
        if !board {
            return Ok(None);
        }

        Ok(Some(current_power(read, &self.id)?))
    }
}
