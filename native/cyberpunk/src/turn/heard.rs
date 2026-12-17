//! Si un jet de Gig serait ENTENDU — `Triggering::heard()` des évènements `roll_in` et `roll` que `Turn\RollIn` émet
//! (E8/2.23.3), reconnu sans rien exécuter (fiche 3.4) : les effets qu'il rendrait en attente, et les lignes qu'il
//! sauterait en les nommant (`skipped`), sont la fiche 3.29.
//!
//! En PHP, `Effect\Event\Hearing::heard()` change l'état de trois façons, et de trois seulement :
//!
//! - une ligne d'une pièce **en jeu** (une Unit ou une Legend au terrain, une Legend face visible au Legends area, un
//!   Gear équipé) dont le déclencheur écrit en mots (`timing` `when`) attend ce verbe devient en attente, ou sautée ;
//! - « The first time … each turn » (`first_time_each_turn`) et une condition qui regarde ce tour en arrière (`test`
//!   `event`) écrivent une marque pour **toute copie** de la partie, en jeu ou non ;
//! - un déclencheur créé (`effects.delayed`, `Awaited`) n'entend qu'un évènement qui a un ACTEUR, et un jet n'en a
//!   pas (`new Occurrence('roll_in', $seat, dice: …)`) : il n'entend jamais un jet, et ce port n'a rien à en lire.
//!
//! Les cartes qui écrivent un tel déclencheur ou une telle condition sont relevées une fois dans l'export suivi des
//! cartes (`data/cards.json`, le même que celui que lit le PHP) : aujourd'hui la seule Kerry Eurodyne (Axe, Attitude,
//! Audience), deux lignes `when` dont l'acteur est « you ». **Ce qui est décidé ici** est prudent : une copie d'une
//! carte relevée à une place où elle pourrait entendre rend le jet « non porté », que son déclencheur soit ou non
//! rencontré (Kerry entend tout `roll_in` du siège qui la contrôle, mais `roll` seulement sur une valeur min ou max) ;
//! il ne dit jamais « rien n'est entendu » quand le PHP entendrait quelque chose. La seule lecture fine est celle de
//! l'acteur « you » (`EventMatch::actor()` : `$event->seat === $listener->seat`) : une telle copie n'entend que les
//! jets du siège dont elle est en jeu — le siège qui la contrôle (`controllerOf()`, au terrain ou au Legends area).

use std::collections::BTreeSet;
use std::sync::LazyLock;

use serde_json::Value;

use crate::cards::TRACKED;
use crate::state::GameState;

/// Les verbes des deux évènements d'un jet.
const ROLLS: [&str; 2] = ["roll_in", "roll"];

/// Les cartes relevées : celles qui n'entendent qu'en jeu les jets du siège qui les contrôle (chaque déclencheur de jet
/// a l'acteur « you »), celles qui n'entendent qu'en jeu mais tout jet, et celles qui l'entendent de partout.
struct Listening {
    yours_in_play: BTreeSet<String>,
    in_play: BTreeSet<String>,
    anywhere: BTreeSet<String>,
}

/// `LazyLock` : calculé au premier usage, une fois par processus (une propriété mise en cache en PHP).
static LISTENING: LazyLock<Listening> = LazyLock::new(|| listening(TRACKED));

/// `true` quand une carte de l'état pourrait entendre le jet du siège `roller` : alors le Rust ne le sert pas.
pub(super) fn may_hear_a_roll(state: &GameState, roller: i64) -> bool {
    state.seats.iter().any(|seat| {
        let zones = &seat.zones;
        let everywhere = [
            &zones.hand,
            &zones.deck,
            &zones.field,
            &zones.legends,
            &zones.eddies,
            &zones.trash,
            &zones.removed,
        ];
        let anywhere = everywhere
            .iter()
            .any(|area| area.iter().any(|card| LISTENING.anywhere.contains(&card.card)));
        // En jeu : le terrain, et le Legends area face visible (FAQ A178 : une Legend face cachée n'entend rien).
        let hears = |slug: &String| {
            LISTENING.in_play.contains(slug) || (seat.seat == roller && LISTENING.yours_in_play.contains(slug))
        };
        let in_play = zones.field.iter().any(|card| hears(&card.card))
            || zones.legends.iter().any(|card| card.face_up && hears(&card.card));
        anywhere || in_play
    })
}

/// Relève les cartes de l'export : `cards[*].ast.lines[*].ability`, un déclencheur dont l'évènement porte un verbe de
/// jet — `when` en jeu seulement, toute autre forme de partout — et une condition `event` qui en porte un, de partout.
fn listening(json: &str) -> Listening {
    let mut found = Listening {
        yours_in_play: BTreeSet::new(),
        in_play: BTreeSet::new(),
        anywhere: BTreeSet::new(),
    };
    let document: Value = serde_json::from_str(json).unwrap_or(Value::Null);
    for card in document["cards"].as_array().into_iter().flatten() {
        let Some(slug) = card["printed"]["slug"].as_str() else {
            continue;
        };
        for line in card["ast"]["lines"].as_array().into_iter().flatten() {
            let ability = &line["ability"];
            for trigger in ability["triggers"].as_array().into_iter().flatten() {
                if !mentions_a_roll(&trigger["event"]) {
                    continue;
                }
                let set = match (trigger["timing"] == "when", trigger["event"]["actor"]["ref"] == "you") {
                    (true, true) => &mut found.yours_in_play,
                    (true, false) => &mut found.in_play,
                    (false, _) => &mut found.anywhere,
                };
                set.insert(slug.to_owned());
            }
            let conditions = std::iter::once(&ability["condition"]).chain(
                ability["effects"]
                    .as_array()
                    .into_iter()
                    .flatten()
                    .map(|effect| &effect["condition"]),
            );
            for condition in conditions {
                if condition["test"] == "event" && mentions_a_roll(condition) {
                    found.anywhere.insert(slug.to_owned());
                }
            }
        }
    }

    found
}

/// Un tableau `verbs` qui porte `roll_in` ou `roll`, quelque part dans cette valeur.
fn mentions_a_roll(value: &Value) -> bool {
    match value {
        Value::Object(map) => {
            let verbs = map.get("verbs").and_then(Value::as_array);
            verbs.is_some_and(|verbs| verbs.iter().any(|verb| ROLLS.iter().any(|roll| verb == roll)))
                || map.values().any(mentions_a_roll)
        }
        Value::Array(list) => list.iter().any(mentions_a_roll),
        _ => false,
    }
}

#[cfg(test)]
mod tests {
    use super::LISTENING;

    #[test]
    fn seule_kerry_eurodyne_entend_un_jet_en_jeu_et_seulement_ceux_de_son_siege() {
        assert_eq!(
            LISTENING.yours_in_play.iter().map(String::as_str).collect::<Vec<_>>(),
            ["kerry-eurodyne-axe-attitude-audience"]
        );
        assert!(LISTENING.in_play.is_empty());
        assert!(LISTENING.anywhere.is_empty());
    }
}
