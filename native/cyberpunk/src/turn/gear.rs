//! Ce qu'un Gear joué de la main ajoute au geste commun (fiche 3.8) — porté depuis `Request\Turn\PlayRules::holders()`,
//! `holder()` et `Turn\PlayACard::equip()`, `skipped()` :
//!
//! - **qui peut le porter** (4.10.1, 4.10.2) : une Unit du terrain du siège ou une de ses Legends face visible, chacune
//!   « corps », c'est-à-dire elle-même sans `equippedTo` (`Board::bodies()` : un Gear équipé n'en porte pas d'autre) ;
//!   **aucune limite** au nombre de Gears d'un porteur (4.10.3), donc ni remplacement ni Gear défaussé : le PHP n'en
//!   écrit aucun ;
//! - **où il va** (4.10, 11.9.1.3) : dernier de la zone de son porteur (le terrain, ou le Legends area), face visible,
//!   sans orientation (`state: null`), `equippedTo` son porteur, son Lag inchangé ;
//! - **ce qu'il saute** (11.9.4) : `SkippedGenre::Equip` quand son texte du bas tient une ligne persistante que le
//!   porteur hérite (`bearer.by: equipped_card`) et que le registre d'exécution ne dit pas `executed`
//!   (`Persistents::inheritsUnexecuted()`) — nommé par [`super::play::skipped_of`], lu depuis la fiche 3.25 dans
//!   l'export suivi des verdicts.

use crate::request::ActionVerdict;
use crate::state::{CardInstance, SeatState};

/// `PlayRules::holders()` : les identités que le siège peut désigner comme porteur, dans l'ordre du PHP — ses Units
/// du terrain, puis ses Legends face visible, aucune qui soit elle-même équipée à une autre. Visible pour l'offre de
/// la Main Phase (fiche 4.1), qui énumère les candidats `play_gear` sur cette liste sans la recopier.
pub(super) fn holders(seat: &SeatState) -> impl Iterator<Item = &CardInstance> {
    let field = seat.zones.field.iter().filter(|card| card.equipped_to.is_none());
    let legends = seat
        .zones
        .legends
        .iter()
        .filter(|card| card.equipped_to.is_none() && card.face_up);
    field.chain(legends)
}

/// `SeatState::zoneOf()` : le nom de la zone (`ZoneKind::$value`) du siège où se trouve la carte `id`, dans l'ordre
/// de `ZoneKind::cardZones()` ; `None` quand le siège ne la tient pas (une carte d'un autre siège).
fn zone_of(seat: &SeatState, id: &str) -> Option<&'static str> {
    let zones = &seat.zones;
    [
        ("hand", &zones.hand),
        ("deck", &zones.deck),
        ("field", &zones.field),
        ("legends", &zones.legends),
        ("eddies", &zones.eddies),
        ("trash", &zones.trash),
        ("removed", &zones.removed),
    ]
    .into_iter()
    .find(|(_, cards)| cards.iter().any(|card| card.id == id))
    .map(|(name, _)| name)
}

/// `PlayRules::holder()` : `None` quand `id` peut porter un Gear du siège `seat`, son refus sinon (4.10.2 pour une
/// carte du siège hors du terrain et du Legends area, 4.10.1 pour tout le reste — une carte d'un rival, une Legend
/// face cachée, un Gear déjà équipé).
pub(super) fn holder_refusal(seat: &SeatState, id: &str) -> Option<ActionVerdict> {
    if holders(seat).any(|card| card.id == id) {
        return None;
    }
    match zone_of(seat, id) {
        Some(zone) if zone != "field" && zone != "legends" => Some(ActionVerdict::refuse(
            "4.10.2",
            format!("{id} is in the {zone} area: a Gear is equipped only to a card of the field or the Legends area."),
        )),
        _ => Some(ActionVerdict::refuse(
            "4.10.1",
            format!(
                "{id} is not a friendly Unit nor a friendly face-up Legend of seat {}.",
                seat.seat
            ),
        )),
    }
}

/// `PlayACard::equip()` : le Gear `gear` (déjà révélé) posé dernier de la zone de son porteur `holder`, sans orientation,
/// équipé à lui. `false` quand le porteur n'est ni au terrain ni au Legends area (le PHP lève : le jugement l'a écarté).
pub(crate) fn equip(seat: &mut SeatState, mut gear: CardInstance, holder: &str) -> bool {
    gear.state = None;
    gear.equipped_to = Some(holder.to_owned());
    let zones = &mut seat.zones;
    let area = match zone_of_mut(zones, holder) {
        Some(area) => area,
        None => return false,
    };
    area.push(gear);
    true
}

/// La zone du terrain ou du Legends area qui tient `holder`.
fn zone_of_mut<'a>(zones: &'a mut crate::state::Zones, holder: &str) -> Option<&'a mut Vec<CardInstance>> {
    if zones.field.iter().any(|card| card.id == holder) {
        return Some(&mut zones.field);
    }
    if zones.legends.iter().any(|card| card.id == holder) {
        return Some(&mut zones.legends);
    }
    None
}
