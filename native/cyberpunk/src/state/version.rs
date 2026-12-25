//! La relecture d'un payload d'une version ANTÉRIEURE du contrat — le portage de `GameStateVersion::read()`, avant
//! `GameState::fromArray()`.
//!
//! Le moteur relit `1.0` à `1.17` (la 1.16 est la première que le PHP n'a pas connue) : une version plus ancienne reçoit,
//! avant la lecture, les clefs que les versions suivantes ont ajoutées, chacune à la seule valeur qui dit « rien
//! encore » ; et lève quand un payload porte déjà ce qu'une version plus récente a ajouté. Ce module fait la même chose sur le JSON brut (`serde_json::Value`, un
//! tableau PHP décodé), fonction par fonction, dans le même ordre ; la lecture typée vient après.
//!
//! Un morceau mal formé (un siège qui n'est pas un objet…) est laissé tel quel, comme en PHP : la lecture typée le
//! refusera par son nom.

use serde_json::{Value, json};

use super::check::dollar;

/// `GameStateVersion::READ`, dans l'ordre : chaque version que ce moteur relit. La dernière est `CURRENT`.
pub const READ: [&str; 18] = [
    "1.0", "1.1", "1.2", "1.3", "1.4", "1.5", "1.6", "1.7", "1.8", "1.9", "1.10", "1.11", "1.12", "1.13", "1.14",
    "1.15", "1.16", "1.17",
];

/// `GameStateVersion::CURRENT` — la version qu'un état écrit porte, à côté du payload et jamais dedans.
pub const CURRENT: &str = "1.17";

/// Le rang d'une version connue dans [`READ`] : `1.0` vaut 0, `1.14` vaut 14. Comparer deux rangs dit « depuis ».
fn rank(version: &str) -> Option<usize> {
    READ.iter().position(|known| *known == version)
}

/// Les clefs que la 1.1 ajoute, à leur valeur d'un payload 1.0.
fn root_since_1_1() -> Value {
    json!({"attack": null, "emptyFixerTurns": 0, "overtime": false, "result": null})
}

/// Le payload relu à la forme de la version courante, ou le refus (le message du PHP).
pub fn lift(version: &str, payload: Value) -> Result<Value, String> {
    let Some(rank) = rank(version) else {
        return Err(format!(
            "State contract version \"{version}\" is unknown: this engine reads {}.",
            READ.join(", ")
        ));
    };
    turn_request_since_1_2(version, rank, &payload)?;
    let mut read = if rank == 0 { from_first(payload)? } else { payload };
    if !(3..).contains(&rank) {
        added(&mut read, json!({"phaseStep": null}), "game state", "1.3")?;
    }
    if rank < 5 {
        added(
            &mut read,
            json!({"effects": super::write_value(&super::Effects::none())}),
            "game state",
            "1.5",
        )?;
    } else if rank < 7
        && let Some(effects) = read.get_mut("effects").filter(|effects| is_array(effects))
    {
        added(effects, json!({"resolver": null}), "effects", "1.7")?;
    }
    if (5..9).contains(&rank)
        && let Some(effects) = read.get_mut("effects").filter(|effects| is_array(effects))
    {
        added(effects, json!({"replaced": [], "suspended": null}), "effects", "1.9")?;
    }
    keyword_place_since_1_10(version, rank, at_path(&read, &["effects", "lasting"]))?;
    holder_place_since_1_11(version, rank, read.get("effects"))?;
    places_since_1_12(version, rank, read.get("effects"))?;
    places_since_1_14(version, rank, &read)?;
    fight_since_1_15(version, rank, at_path(&read, &["effects", "replaced"]))?;
    draws_by_source_since_1_16(version, rank, &mut read)?;
    thief_since_1_17(version, rank, read.get("effects"))?;
    let step = read.get("phaseStep").and_then(Value::as_str);
    if rank < 8 && step == Some("end_of_turn_triggers") {
        return Err(format!(
            "A {version} payload takes no step `end_of_turn_triggers`: it is taken since 1.8."
        ));
    }
    let end_steps = [
        "end_of_turn_effects",
        "lose_lag",
        "reset_turn_actions",
        "begin_overtime",
    ];
    if rank < 4
        && let Some(step) = step.filter(|step| end_steps.contains(step))
    {
        return Err(format!(
            "A {version} payload takes no step of the End of Turn check: `{step}` is taken since 1.4."
        ));
    }
    Ok(read)
}

/// `is_array()` du PHP : un tableau PHP est une liste JSON ou un objet JSON.
fn is_array(value: &Value) -> bool {
    value.is_array() || value.is_object()
}

/// Les éléments d'un tableau PHP, liste ou objet (ses valeurs) ; rien pour un autre type.
fn elements(value: Option<&Value>) -> Vec<&Value> {
    match value {
        Some(Value::Array(list)) => list.iter().collect(),
        Some(Value::Object(map)) => map.values().collect(),
        _ => Vec::new(),
    }
}

/// `(array) $value` du PHP : `null` ne donne rien, un tableau ses éléments, un scalaire une liste à un élément.
fn cast_array(value: Option<&Value>) -> Vec<&Value> {
    match value {
        None | Some(Value::Null) => Vec::new(),
        Some(Value::Array(_) | Value::Object(_)) => elements(value),
        Some(scalar) => vec![scalar],
    }
}

/// `$data['a']['b'] ?? null` : une clef imbriquée, absente si un maillon n'est pas un objet.
fn at_path<'a>(value: &'a Value, path: &[&str]) -> Option<&'a Value> {
    path.iter().try_fold(value, |value, key| value.as_object()?.get(*key))
}

/// La clef `at` d'une liaison ou d'un effet, quand c'est une chaîne.
fn at_of(value: &Value) -> Option<&str> {
    value.as_object()?.get("at")?.as_str()
}

/// `GameStateVersion::added()` : lève si le payload porte déjà l'une des clefs, sinon les ajoute. Sur autre chose
/// qu'un objet, rien n'est ajouté : la lecture typée refusera.
fn added(data: &mut Value, keys: Value, what: &str, since: &str) -> Result<(), String> {
    let (Some(data), Value::Object(keys)) = (data.as_object_mut(), keys) else {
        return Ok(());
    };
    let carried: Vec<&str> = keys
        .keys()
        .filter(|key| data.contains_key(*key))
        .map(String::as_str)
        .collect();
    if !carried.is_empty() {
        return Err(format!(
            "A {what} payload before {since} carries no [{}]: those keys are {since}'s.",
            carried.join(", ")
        ));
    }
    data.extend(keys);
    Ok(())
}

/// `fromFirst()` : un payload 1.0 reçoit les clefs de la 1.1 à la racine, sur chaque siège et sur chaque carte.
fn from_first(mut payload: Value) -> Result<Value, String> {
    if payload.get("phase").and_then(Value::as_str) == Some("end") {
        return Err("A 1.0 payload has no `end` phase: the End of Turn check is named since 1.1.".to_owned());
    }
    added(&mut payload, root_since_1_1(), "game state", "1.1")?;
    let seats: Vec<&mut Value> = match payload.get_mut("seats") {
        Some(Value::Array(list)) => list.iter_mut().collect(),
        Some(Value::Object(map)) => map.values_mut().collect(),
        _ => return Ok(payload),
    };
    for seat in seats.into_iter().filter(|seat| is_array(seat)) {
        added(
            seat,
            json!({"soldThisTurn": null, "calledThisTurn": null}),
            "seat",
            "1.1",
        )?;
        let Some(Value::Object(zones)) = seat.get_mut("zones") else {
            continue;
        };
        for (zone, pieces) in zones.iter_mut() {
            if zone == "fixer" || zone == "gig" {
                continue;
            }
            let cards: Vec<&mut Value> = match pieces {
                Value::Array(list) => list.iter_mut().collect(),
                Value::Object(map) => map.values_mut().collect(),
                _ => continue,
            };
            for card in cards.into_iter().filter(|card| is_array(card)) {
                added(card, json!({"lag": false, "equippedTo": null}), "card", "1.1")?;
            }
        }
    }
    Ok(payload)
}

/// `turnRequestSince12()` : les demandes du tour depuis la 1.2, celles des effets depuis la 1.6, l'ordre des
/// remplacements depuis la 1.13.
fn turn_request_since_1_2(version: &str, rank: usize, payload: &Value) -> Result<(), String> {
    let Some(kind) = at_path(payload, &["request", "kind"]).and_then(Value::as_str) else {
        return Ok(());
    };
    if rank < 2 && ["roll_in", "main_phase", "react", "steal"].contains(&kind) {
        return Err(format!(
            "A {version} payload asks no request of the turn: `{kind}` is asked since 1.2."
        ));
    }
    let effect_requests = [
        "optional_effect",
        "choose_targets",
        "choose_option",
        "choose_number",
        "order_effects",
    ];
    if rank < 6 && effect_requests.contains(&kind) {
        return Err(format!(
            "A {version} payload asks no request of an effect: `{kind}` is asked since 1.6."
        ));
    }
    if rank < 13 && kind == "order_replacements" {
        return Err(format!(
            "A {version} payload asks no order of the replacements: `order_replacements` is asked since 1.13."
        ));
    }
    Ok(())
}

/// `keywordPlaceSince110()` : avant la 1.10, aucun effet à durée ne porte sur un mot-clef d'une ligne.
fn keyword_place_since_1_10(version: &str, rank: usize, lasting: Option<&Value>) -> Result<(), String> {
    if rank >= 10 {
        return Ok(());
    }
    for at in elements(lasting).into_iter().filter_map(at_of) {
        if at.starts_with("keywords.") {
            return Err(format!(
                "A {version} payload gives no keyword of a line for a while (`{at}`): {{Go Solo}} is played since 1.10."
            ));
        }
    }
    Ok(())
}

/// `holderPlaceSince111()` : avant la 1.11, aucune liaison au porteur d'un Gear joué par un effet.
fn holder_place_since_1_11(version: &str, rank: usize, effects: Option<&Value>) -> Result<(), String> {
    if rank >= 11 || !effects.is_some_and(is_array) {
        return Ok(());
    }
    for resolution in ["resolving", "suspended"] {
        let done = effects.and_then(|effects| at_path(effects, &[resolution, "done"]));
        let done = if done.is_some_and(is_array) {
            elements(done)
        } else {
            Vec::new()
        };
        for at in done.into_iter().filter_map(at_of) {
            if at.ends_with(".holder") {
                return Err(format!(
                    "A {version} payload binds no holder of a Gear played by an effect (`{at}`): it is chosen since 1.11."
                ));
            }
        }
    }
    Ok(())
}

/// Les liaisons du `bound` de chaque effet en attente, en cours et suspendu — et, avec `done`, celles de `done`.
fn bindings(effects: &Value, done: bool) -> Vec<&Value> {
    let mut bindings = Vec::new();
    for resolution in ["resolving", "suspended"] {
        let resolution = effects.get(resolution);
        if done {
            bindings.extend(cast_array(resolution.and_then(|r| r.get("done"))));
        }
        let effect = resolution
            .and_then(|r| r.get("effect"))
            .filter(|effect| is_array(effect));
        bindings.extend(cast_array(effect.and_then(|effect| effect.get("bound"))));
    }
    for effect in cast_array(effects.get("pending")) {
        bindings.extend(cast_array(effect.get("bound").filter(|_| is_array(effect))));
    }
    bindings
}

/// `placesSince112()` : avant la 1.12, aucune liaison à un Gig mesuré, à la réponse d'un seul siège, à une ligne plus
/// tôt du même Program — la forme PHP `/(\.measured$|\.by\.\d+$|^lines\.)/`.
fn places_since_1_12(version: &str, rank: usize, effects: Option<&Value>) -> Result<(), String> {
    let Some(effects) = effects.filter(|effects| rank < 12 && is_array(effects)) else {
        return Ok(());
    };
    for at in bindings(effects, true).into_iter().filter_map(at_of) {
        let by_seat = |at: &str| {
            let digits = at.trim_end_matches(|c: char| c.is_ascii_digit());
            digits.len() < at.len() && digits.ends_with(".by.")
        };
        if dollar(at, |at| at.ends_with(".measured")) || dollar(at, by_seat) || at.starts_with("lines.") {
            return Err(format!(
                "A {version} payload binds no Gig measured, no answer of one seat, no earlier line (`{at}`): since 1.12."
            ));
        }
    }
    Ok(())
}

/// `placesSince114()` : avant la 1.14, aucune liaison à un mot-clef de déclencheur (`triggers.N`), et aucun effet à
/// durée ne nomme une carte qu'aucune zone ne tient.
fn places_since_1_14(version: &str, rank: usize, read: &Value) -> Result<(), String> {
    let effects = read.get("effects").filter(|effects| is_array(effects));
    let Some(effects) = effects.filter(|effects| rank < 14 && !elements(Some(effects)).is_empty()) else {
        return Ok(());
    };
    for at in bindings(effects, false).into_iter().filter_map(at_of) {
        let trigger = |at: &str| {
            at.strip_prefix("triggers.")
                .is_some_and(|n| !n.is_empty() && n.chars().all(|c| c.is_ascii_digit()))
        };
        if dollar(at, trigger) {
            return Err(format!(
                "A {version} payload binds nothing at a trigger keyword (`{at}`): a Gear's holder is kept since 1.14."
            ));
        }
    }
    let areas = area_cards(read);
    let held: Vec<String> = lasting_cards(effects)
        .into_iter()
        .filter(|card| !areas.contains(card))
        .collect();
    if !held.is_empty() {
        return Err(format!(
            "A {version} payload gives nothing for a while to a card no area holds ({}): it is written since 1.14.",
            held.join(", ")
        ));
    }
    Ok(())
}

/// `fightSince115()` : avant la 1.15, aucune marque de remplacement ne retient le fight qu'un perdant a perdu (`fight`,
/// E11/2.2.2, ADR 0880).
fn fight_since_1_15(version: &str, rank: usize, replaced: Option<&Value>) -> Result<(), String> {
    if rank < 15 && elements(replaced).into_iter().any(|mark| mark.get("fight").is_some()) {
        return Err(format!(
            "A {version} payload retains no fight on a replaced mark: a loser keeps its fight since 1.15."
        ));
    }
    Ok(())
}

/// <a id="les-tirages-par-source"></a>
/// Avant la 1.16, `randomDraws` est UN nombre, le rang dans un flux que ce moteur ne tire plus. Un payload 1.0 à 1.15
/// reçoit, par source, le rang du prochain tirage qu'il peut y faire :
///
/// - **avec graine**, zéro partout : aucune des [sources](crate::chance#les-sources) n'a encore rien donné à cette partie,
///   dont la suite se tire donc d'elles depuis leur début ;
/// - **déclarée, pendant la mise en place**, la place où sa déclaration se lit : avant les mélanges, les deux mains vides,
///   chaque tirage fait était un d20 (7.5.1) ; après eux, il ne reste à lire que l'ordre d'un mulligan ;
/// - **déclarée, au tour 1 ou plus**, zéro partout : plus rien ne s'y lit par rang ([`crate::chance::GigRolls`]).
///
/// Un tirage déjà fait par une partie à graine ne se reprend donc plus : la route `step` rend `null`, jamais un autre.
fn draws_by_source_since_1_16(version: &str, rank: usize, read: &mut Value) -> Result<(), String> {
    if rank >= 16 {
        return Ok(());
    }
    let count = match read.get("randomDraws") {
        Some(Value::Object(_)) => {
            return Err(format!(
                "A {version} payload counts its draws in one number: they are counted by source since 1.16."
            ));
        }
        // Un nombre négatif ou d'un autre type reste tel quel : la lecture typée le refusera.
        Some(Value::Number(count)) if count.is_u64() => count.clone(),
        _ => return Ok(()),
    };
    let setup = read.get("seed").is_some_and(Value::is_null) && read.get("turn").and_then(Value::as_i64) == Some(0);
    let dealt = cast_array(read.get("seats"))
        .into_iter()
        .any(|seat| !elements(at_path(seat, &["zones", "hand"])).is_empty());
    let shuffled = crate::setup::SETUP_SHUFFLES;
    let draws = match (setup, dealt) {
        (false, _) => json!({"chooser": 0, "decks": [0, 0], "dice": 0}),
        (true, false) => json!({"chooser": count, "decks": [0, 0], "dice": 0}),
        (true, true) => json!({"chooser": 0, "decks": [shuffled, shuffled], "dice": 0}),
    };
    read["randomDraws"] = draws;

    Ok(())
}

/// Avant la 1.17, aucun effet ne garde ce qu'était son voleur parti (`thief`, E14/4.3, ADR 0907).
fn thief_since_1_17(version: &str, rank: usize, effects: Option<&Value>) -> Result<(), String> {
    let Some(effects) = effects.filter(|_| rank < 17) else {
        return Ok(());
    };
    let resolutions = ["resolving", "suspended"].map(|key| at_path(effects, &[key, "effect"]));
    let mut instances = elements(effects.get("pending"))
        .into_iter()
        .chain(resolutions.into_iter().flatten());
    if instances.any(|effect| effect.get("thief").is_some()) {
        return Err(format!(
            "A {version} payload keeps no departed thief on an effect: its zone and Power are kept since 1.17."
        ));
    }
    Ok(())
}

/// `(string) $value` du PHP pour un scalaire ; un tableau donne `Array`, comme le PHP (avec son avertissement).
fn php_string(value: &Value) -> String {
    match value {
        Value::String(text) => text.clone(),
        Value::Bool(true) => "1".to_owned(),
        Value::Bool(false) | Value::Null => String::new(),
        Value::Number(number) => number.to_string(),
        Value::Array(_) | Value::Object(_) => "Array".to_owned(),
    }
}

/// `lastingCards()` : chaque carte que les effets à durée nomment.
fn lasting_cards(effects: &Value) -> Vec<String> {
    cast_array(effects.get("lasting"))
        .into_iter()
        .filter(|lasting| is_array(lasting))
        .flat_map(|lasting| cast_array(lasting.get("cards")))
        .map(php_string)
        .collect()
}

/// `areaCards()` : l'identité de chaque carte de chaque zone de chaque siège.
fn area_cards(read: &Value) -> Vec<String> {
    let mut cards = Vec::new();
    for seat in cast_array(read.get("seats")) {
        let zones = if is_array(seat) {
            cast_array(seat.get("zones"))
        } else {
            Vec::new()
        };
        for piece in zones.into_iter().flat_map(|pieces| cast_array(Some(pieces))) {
            if let Some(id) = piece
                .as_object()
                .and_then(|piece| piece.get("id"))
                .filter(|id| !id.is_null())
            {
                cards.push(php_string(id));
            }
        }
    }
    cards
}
