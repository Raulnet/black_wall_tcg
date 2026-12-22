//! `Effect\Event\Seen` — une pièce telle qu'elle ÉTAIT quand un événement lui est arrivé (10.10.1) : son identité et
//! sa carte imprimée, le siège qui la controlled, si un Gear était équipé à elle, sa Power là et la zone où elle se
//! tenait — une Legend du terrain est aussi une Unit (4.2.1). Une Unit vaincue se lit ICI avant d'avoir bougé.
//!
//! **La Power lue est celle du PHP** (`Card\CurrentPower::of`) : imprimée, Gears équipés, modificateurs des effets à
//! durée — et les modificateurs des effets PERSISTANTS, que ce port ne lit pas (fiche 3.25). Elle se lit
//! PARESSEUSEMENT ([`Seen::power`]), seulement là où le PHP l'utilise : la garde [`power_readers`] relève ces
//! lecteurs dans l'export suivi et ne rend « non porté » que une lecture qu'ils pourraient changer ET qui sert — une
//! Power sous-estimée silencieusement serait un écart, jamais une prudence.

use std::collections::BTreeSet;
use std::sync::LazyLock;

use serde_json::Value;

use crate::cards::TRACKED;
use crate::referee::NotPorted;
use crate::state::{GameState, ZoneKind};

/// `Effect\Event\Seen` — la pièce figée.
#[derive(Debug, Clone, PartialEq)]
pub struct Seen {
    pub id: String,
    pub card: String,
    pub seat: i64,
    pub equipped: bool,
    /// La face de la copie lue — garde de [`current_power`] quand la Power est lue paresseusement.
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

/// Les lecteurs PERSISTANTS de Power, relevés dans l'export suivi — ce que `PersistentPower::modifiers()` lirait et
/// que ce port ne lit pas (fiche 3.25), classé par qui il modifie et quand :
///
/// - `ourselves` : une instruction `have` à `power` dont l'acteur est `this` — elle ne modifie que CETTE copie
///   (`PersistentPower::covers()` exige l'identité), lue quand la copie est face visible en jeu (meredith-stout,
///   royce) ;
/// - `ourselves_inherited` : la même instruction sur une ligne HÉRITÉE d'un Gear (`bearer.by: equipped_card`) —
///   elle modifierait la power du porteur, lue quand le Gear est equipped face visible (aucune carte
///   aujourd'hui) ;
/// - `class_attacking` / `class_fighting` / `class_always` : une instruction `have` à `power` dont l'acteur est une
///   CLASSE — elle peut modifier n'importe quelle pièce couverte, tant que la pièce attaque (`while_attacking` :
///   saburo, saul-bright), combat (`while_fighting`) ou toujours (aucune `while`, ou une forme autre).
pub struct PowerReaders {
    pub ourselves: BTreeSet<String>,
    /// Les Gears dont une ligne HÉRITÉE (`bearer.by: equipped_card`) est un « have power » dont l'acteur est
    /// `this` : elle modifierait la power du PORTEUR, que la garde `ourselves` — clef sur le slug de la pièce
    /// lue — manquerait. Aucune carte aujourd'hui : le recensement épingle l'ensemble vide et casse le jour
    /// où une carte imprime une telle ligne.
    pub ourselves_inherited: BTreeSet<String>,
    pub class_attacking: BTreeSet<String>,
    pub class_fighting: BTreeSet<String>,
    pub class_always: BTreeSet<String>,
}

pub static POWER_READERS: LazyLock<PowerReaders> = LazyLock::new(|| power_readers(TRACKED));

fn power_readers(json: &str) -> PowerReaders {
    let mut found = PowerReaders {
        ourselves: BTreeSet::new(),
        ourselves_inherited: BTreeSet::new(),
        class_attacking: BTreeSet::new(),
        class_fighting: BTreeSet::new(),
        class_always: BTreeSet::new(),
    };
    let document: Value = serde_json::from_str(json).unwrap_or(Value::Null);
    for card in document["cards"].as_array().into_iter().flatten() {
        let Some(slug) = card["printed"]["slug"].as_str() else {
            continue;
        };
        for line in card["ast"]["lines"].as_array().into_iter().flatten() {
            if line["genre"] != "persistent" {
                continue;
            }
            let inherited = line["bearer"]["by"].as_str() == Some("equipped_card");
            for effect in line["ability"]["effects"].as_array().into_iter().flatten() {
                if effect["verb"] != "have" || effect.get("power").is_none() {
                    continue;
                }
                if effect["actor"]["ref"] == "this" {
                    if inherited {
                        found.ourselves_inherited.insert(slug.to_owned());
                    } else {
                        found.ourselves.insert(slug.to_owned());
                    }
                    continue;
                }
                match effect["while"].as_str() {
                    Some("while_attacking") => {
                        found.class_attacking.insert(slug.to_owned());
                    }
                    Some("while_fighting") => {
                        found.class_fighting.insert(slug.to_owned());
                    }
                    _ => {
                        found.class_always.insert(slug.to_owned());
                    }
                }
            }
        }
    }

    found
}

/// Une copie face visible en jeu (le terrain, le Legends area) d'une de ces cartes, dans l'ordre des sièges puis des
/// zones — `Persistents::active()` ne retient que cela.
fn face_up_in_play<'a>(state: &'a GameState, cards: &BTreeSet<String>) -> Option<&'a str> {
    state
        .seats
        .iter()
        .flat_map(|seat| seat.zones.field.iter().chain(&seat.zones.legends))
        .find(|card| card.face_up && cards.contains(&card.card))
        .map(|card| card.card.as_str())
}

/// `Card\CurrentPower::of()` sur le chemin servi : la Power de la pièce `id` telle que le PHP la lit, ou « non porté »
/// (fiche 3.25) quand un lecteur persistant pourrait la changer. `face_up` est celle de la copie lue, `card` son slug.
pub fn current_power(state: &GameState, id: &str, card: &str, face_up: bool) -> Result<i64, NotPorted> {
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
    let readers = &*POWER_READERS;
    if face_up && readers.ourselves.contains(card) {
        return Err(NotPorted::new(format!(
            "la power de `{id}` (`{card}`), modifiée par sa propre ligne persistante (`PersistentPower`, fiche 3.25)"
        )));
    }
    // Un Gear equipped dont la ligne héritée est un « have power » `this` modifierait la power du porteur :
    // la garde `ourselves`, clef sur le slug lu, la manquerait.
    if face_up
        && state
            .seats
            .iter()
            .flat_map(|seat| seat.zones.field.iter().chain(&seat.zones.legends))
            .any(|one| {
                one.face_up
                    && one.equipped_to.as_deref() == Some(id)
                    && readers.ourselves_inherited.contains(&one.card)
            })
    {
        return Err(NotPorted::new(format!(
            "la power de `{id}`, qu'une ligne héritée d'un Gear equipped (`PersistentPower`, fiche 3.25) pourrait changer"
        )));
    }
    if let Some(reader) = face_up_in_play(state, &readers.class_always) {
        return Err(NotPorted::new(format!(
            "la power de `{id}`, qu'une ligne persistante de classe de `{reader}` pourrait changer (`PersistentPower`, fiche 3.25)"
        )));
    }
    if let Some(attack) = &state.attack {
        let attacking = attack.attacker == id;
        let fighting =
            attack.step == crate::state::AttackStep::Fight && (attacking || attack.target.as_deref() == Some(id));
        if attacking && let Some(reader) = face_up_in_play(state, &readers.class_attacking) {
            return Err(NotPorted::new(format!(
                "la power de `{id}`, attaquant sous une ligne persistante de classe de `{reader}` (`PersistentPower`, fiche 3.25)"
            )));
        }
        if fighting && let Some(reader) = face_up_in_play(state, &readers.class_fighting) {
            return Err(NotPorted::new(format!(
                "la power de `{id}`, combattant sous une ligne persistante de classe de `{reader}` (`PersistentPower`, fiche 3.25)"
            )));
        }
    }

    crate::turn::power::of(state, id)
}

impl Seen {
    /// `Seen::of()` : la pièce `$id` où elle se tient dans `$state`, `None` quand aucune zone des deux sièges ne la
    /// tient. **La Power n'est PAS lue ici** : le PHP la fige à la construction (`$board ? CurrentPower::of(...) :
    /// null`), mais une lecture que personne n'utilise n'a aucun effet sur ce que le geste rend — la lire ici
    /// rendrait « non porté » (fiche 3.25) des gestes que le PHP sert. Elle se lit paresseusement, là où le PHP
    /// l'utilise : [`Seen::power`].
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
    /// seulement (`$board`), comme le PHP ; ailleurs `None`. La garde [`current_power`] (fiche 3.25) ne mord que
    /// ici : une Power qu'un lecteur persistant changerait et que personne ne lit ne rend rien « non porté ».
    pub fn power(&self, read: &GameState) -> Result<Option<i64>, NotPorted> {
        let board = matches!(self.zone, Some(ZoneKind::Field) | Some(ZoneKind::Legends));
        if !board {
            return Ok(None);
        }

        Ok(Some(current_power(read, &self.id, &self.card, self.face_up)?))
    }
}

#[cfg(test)]
mod tests {
    use super::{POWER_READERS, power_readers};

    #[test]
    fn les_lecteurs_persistants_de_power_sont_ceux_de_l_export() {
        // Épinglé contre l'export suivi : le jour où une carte imprime une telle ligne, le test casse et rappelle de
        // porter le cas (fiche 3.25).
        let readers = &*POWER_READERS;
        assert_eq!(
            readers.ourselves.iter().map(String::as_str).collect::<Vec<_>>(),
            ["meredith-stout-stone-cold-corpo", "royce-psycho-on-the-edge"]
        );
        assert!(readers.ourselves_inherited.is_empty());
        assert_eq!(
            readers.class_attacking.iter().map(String::as_str).collect::<Vec<_>>(),
            ["saburo-arasaka-stubborn-patriarch", "saul-bright-stormrider"]
        );
        assert!(readers.class_fighting.is_empty());
        assert!(readers.class_always.is_empty());
    }

    #[test]
    fn le_recensement_refuse_une_forme_inconnue_plutot_que_de_l_ignorer() {
        // Une instruction `have` à `power` d'une ligne non persistante n'est pas un lecteur persistant ; une forme
        // `while` inconnue atterrit dans `class_always`, jamais dans le silence ; une ligne héritée « have power »
        // `this` atterrit dans `ourselves_inherited`, que la garde du porteur lirait.
        let json = r#"{"cards": [{"printed": {"slug": "synthetique"}, "ast": {"lines": [
            {"genre": "triggered", "ability": {"effects": [{"verb": "have", "power": {"value": 1}, "actor": {"ref": "this"}}]}},
            {"genre": "persistent", "ability": {"effects": [{"verb": "have", "power": {"value": 1}, "actor": {"ref": "this"}}]}},
            {"genre": "persistent", "bearer": {"by": "equipped_card"}, "ability": {"effects": [{"verb": "have", "power": {"value": 1}, "actor": {"ref": "this"}}]}},
            {"genre": "persistent", "ability": {"effects": [{"verb": "have", "power": {"value": 1}, "actor": {"types": ["unit"]}, "while": "while_fighting"}]}}
        ]}}]}"#;
        let found = power_readers(json);
        assert_eq!(
            found.ourselves.iter().map(String::as_str).collect::<Vec<_>>(),
            ["synthetique"]
        );
        assert_eq!(
            found.ourselves_inherited.iter().map(String::as_str).collect::<Vec<_>>(),
            ["synthetique"]
        );
        assert_eq!(
            found.class_fighting.iter().map(String::as_str).collect::<Vec<_>>(),
            ["synthetique"]
        );
        assert!(found.class_attacking.is_empty() && found.class_always.is_empty());
    }
}
