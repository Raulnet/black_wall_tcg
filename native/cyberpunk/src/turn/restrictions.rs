//! `Effect\Restriction\Restrictions` — le lecteur unique de ce qu'un effet interdit, restreint, permet ou
//! oblige (cyberpunk E8/2.23.2, 2.6, 9.3.2.3, 10.22, 10.23, 11.5.1.3), porté pour sa moitié **effet à durée**
//! (`effects.lasting`) : « can't attack », « can't ready », « can't be defeated », « can't steal », « must
//! attack », et leur durée (`started()`). Sa moitié **ligne persistante** (`Persistents::active()`, lue dans
//! `Game/Effect/Persistent/`) reste « non portée » en nommant la fiche 3.25 : chaque lecteur ci-dessous pose
//! la garde [`persistent_in_play`] avant de lire les effets à durée, et `turn/attack_rules` garde sa garde
//! raffinée pour les permissions d'attaque.
//!
//! En PHP, `inForce($state, $verb, $modality)` rend les instructions en vigueur **persistantes d'abord**, puis
//! les effets à durée dans l'ordre de `effects.lasting` : le nœud y est relu dans le CardAst de sa source à
//! `line`/`at` ([`node`], `Paths::node()`), jamais pour un montant (`amount`) ni un mot-clef (`at` en
//! `keywords.`), et l'effet n'est en vigueur que s'il a commencé ([`started`] : `next_turn` au tour suivant
//! celui où il est né, toute autre durée aussitôt — `during_your_turn` comprise, que le PHP ne fait finir
//! nulle part, `Lasting::ENDED` ne la déclarant pas). `covers()` dit si l'instruction couvre la pièce :
//! les cartes qu'un effet à durée NOMME (`cards` non vide), sinon la classe lue des caractéristiques à chaque
//! lecture ([`of_class`] : le côté de l'allégeance du rôle contre le contrôleur — jamais le propriétaire —,
//! la zone de la pièce, le type imprimé en minuscules plus `unit` pour une Legend du field, 4.2.1).
//!
//! Les consommateurs, chacun comme le PHP le demande :
//!
//! | Lecteur | Consommateur PHP | Consommateur Rust |
//! |---|---|---|
//! | [`forbids`] `ready` | `Turn\StartPhaseSteps::ready()` (8.6.3), `OrientHandler::turnable()` | `turn/start`, `effect/verbs` |
//! | [`forbids`] `attack` / `cannot` | `AttackPermits::forbidding()` (2.6) | `turn/attack_rules` (sa garde persistante raffinée) |
//! | [`in_force`] `attack` / `can` | `AttackPermits::grants()` (FAQ A170) — fiche 3.25 | garde de `turn/attack_rules` |
//! | [`obliged`] | `Restrictions::obliged()` lu par `PassRules` (FAQ A92, A93) | `turn/pass_rules` |
//! | [`bars_steal`] | `Restrictions::barsSteal()` et `StealFilter` lus par `AttackReading::stealable()` (11.5.1.3) | `turn/steal` |
//! | [`forbids`] `defeat` | `AttackReading::defeatedInFight()` (11.4.2.3.3, 11.4.2.3.4, ADR 0702) | `turn/fight` |
//!
//! `StealHandler` (le vol par EFFET) ne lit aucune interdiction de vol en vigueur : seule l'attaque les lit
//! (`Turn/AttackReading.php`) — écart de règle du PHP rapporté à Raulnet, reproduit tel quel.

use std::collections::{BTreeMap, BTreeSet};
use std::sync::LazyLock;

use serde_json::Value;

use crate::cards::TRACKED;
use crate::effect::event::matching::type_name;
use crate::referee::NotPorted;
use crate::state::{EffectDuration, GameState, GigDie, LastingEffect, ZoneKind};

use super::index;
use super::play_rules::characteristics;

/// `Effect\Restriction\InForce` pour un effet à durée : le nœud relu dans le CardAst de sa source, le siège
/// qui le contrôle, la carte source et les cartes qu'il nomme — `[]` est une classe, lue à chaque lecture.
/// `self` est toujours nul pour un effet à durée (`InForce::$self`) : les lignes persistantes, qui le
/// portent, sont gardées par les appelants (fiche 3.25).
pub(crate) struct InForce<'a> {
    pub node: &'static Value,
    pub controller: i64,
    pub card: &'a str,
    pub cards: &'a [String],
}

/// Les lignes (CardAst brut) de chaque carte de l'export suivi, par slug — ce que `Restrictions::node()`
/// relit à `line`/`at`.
static LINES: LazyLock<BTreeMap<String, Vec<Value>>> = LazyLock::new(|| lines(TRACKED));

/// Les cartes qui impriment une instruction `verb`/`modality` dans une ligne de genre `persistent`, par
/// couple — ce que `Persistents::active()` lirait (fiche 3.25), relevé une fois dans l'export suivi.
static PERSISTENT: LazyLock<BTreeMap<(String, String), BTreeSet<String>>> = LazyLock::new(|| persistent(TRACKED));

/// `Restrictions::inForce()` réduit aux effets à durée, dans l'ordre de `effects.lasting` : le nœud relu à
/// `line`/`at`, l'instruction du verbe et de la modalité demandés, l'effet commencé. Sans garde persistante :
/// les appelants qui la doivent la posent avant ([`persistent_in_play`], ou la garde raffinée de
/// `turn/attack_rules`).
pub(crate) fn in_force<'a>(state: &'a GameState, verb: &str, modality: &str) -> Result<Vec<InForce<'a>>, NotPorted> {
    let mut found = Vec::new();
    for lasting in &state.effects.lasting {
        // `Restrictions::node()` : un montant ou un mot-clef n'est pas une instruction.
        if lasting.amount.is_some() || lasting.at.starts_with("keywords.") {
            continue;
        }
        let Some(lines) = LINES.get(&lasting.source.card) else {
            // Une source hors de l'export suivi : le PHP la lirait (`Abilities::abilities()` lève sur une
            // carte inconnue) ; le contrat d'état ne l'écrit pas — garde défensive, comme avant cette fiche.
            continue;
        };
        let Some(node) = node(lines, lasting)? else {
            continue; // `Paths::node()` nul : pas une instruction à cette place
        };
        if node["verb"].as_str() != Some(verb) || node["modality"].as_str() != Some(modality) {
            continue;
        }
        if !started(state, lasting) {
            continue;
        }
        found.push(InForce {
            node,
            controller: lasting.controller,
            card: &lasting.source.card,
            cards: &lasting.cards,
        });
    }

    Ok(found)
}

/// `Restrictions::covers()` pour un effet à durée : les cartes qu'il nomme, sinon la classe lue des
/// caractéristiques — le rôle est `target` pour une passive (« can't be defeated »), `actor` sinon.
pub(crate) fn covers(state: &GameState, in_force: &InForce, id: &str, seat: i64) -> Result<bool, NotPorted> {
    if !in_force.cards.is_empty() {
        return Ok(in_force.cards.iter().any(|card| card == id));
    }
    let passive = in_force.node["passive"] == Value::Bool(true);
    let role = &in_force.node[if passive { "target" } else { "actor" }];
    if !role.is_object() {
        return Ok(false); // `is_array($role)` faux : la classe ne se lit pas
    }

    of_class(state, role, in_force.controller, id, seat)
}

/// `Restrictions::forbids()` : la première interdiction `cannot` du verbe qui couvre la pièce — « can't »
/// gagne (2.6) —, avec `passive` seulement celles qui l'interdisent à la subir (`Some(true)`, « can't be
/// defeated ») ou à la faire (`Some(false)`, « it doesn't defeat », ADR 0702). Garde persistante posée
/// ([`persistent_in_play`], fiche 3.25).
pub(crate) fn forbids<'a>(
    state: &'a GameState,
    verb: &str,
    id: &str,
    seat: i64,
    passive: Option<bool>,
) -> Result<Option<InForce<'a>>, NotPorted> {
    persistent_guard(state, verb, "cannot")?;
    for in_force in in_force(state, verb, "cannot")? {
        let undergoes = in_force.node["passive"] == Value::Bool(true);
        if (passive.is_none() || passive == Some(undergoes)) && covers(state, &in_force, id, seat)? {
            return Ok(Some(in_force));
        }
    }

    Ok(None)
}

/// `Restrictions::barsSteal()` (11.5.1.3) : l'interdiction de vol qui retient l'acteur `id` de `seat`, de power
/// `power`, de voler `die` — « rival Units can't steal friendly Gigs with value higher than their power »
/// —, lue avec sa power MAINTENANT, jamais figée (FAQ A59 : une valeur égale à la power reste volable).
/// Garde persistante posée (fiche 3.25).
pub(crate) fn bars_steal<'a>(
    state: &'a GameState,
    id: &str,
    seat: i64,
    power: i64,
    die: &GigDie,
) -> Result<Option<InForce<'a>>, NotPorted> {
    persistent_guard(state, "steal", "cannot")?;
    for in_force in in_force(state, "steal", "cannot")? {
        if covers(state, &in_force, id, seat)? && steal_filter_matches(in_force.node, die, power)? {
            return Ok(Some(in_force));
        }
    }

    Ok(None)
}

/// `StealFilter::matches()` : chaque filtre de valeur du nœud doit tenir — la valeur du dé contre la power
/// de l'acteur (« their »). Seules les comparaisons `gt` et `lt` sont imprimées au corpus sur un nœud
/// `steal`/`cannot` (le recensement du module de tests les épingle) : toute autre — `ge`, `le`, `eq`
/// et le défaut que le PHP lirait comme `eq` — rend « non porté » au lieu de l'approximer, le recensement
/// rougissant si un nœud l'imprime un jour. Une cible sans filtres ne filtre rien (`?? []` du PHP) : tout
/// dé d'un acteur couvert est barré.
fn steal_filter_matches(node: &Value, die: &GigDie, power: i64) -> Result<bool, NotPorted> {
    let Some(filters) = node["target"]["filters"].as_array() else {
        return Ok(true);
    };
    for filter in filters {
        let holds = match filter["comparison"].as_str() {
            Some("gt") => die.value > power,
            Some("lt") => die.value < power,
            other => {
                return Err(NotPorted::new(format!(
                    "la comparaison `{}` d'un filtre de vol, que le PHP lirait `StealFilter::matches()` — aucun nœud `steal`/`cannot` du corpus ne l'imprime (recensement du module, fiche 3.27)",
                    other.unwrap_or("nulle")
                )));
            }
        };
        if !holds {
            return Ok(false);
        }
    }

    Ok(true)
}

/// `Restrictions::obliged()` (FAQ A92, A93) : les pièces du terrain de `seat` qu'un effet en vigueur oblige
/// à attaquer maintenant s'il le peut, dans l'ordre du PHP (effet par effet, puis le terrain), chacune une
/// fois (`array_unique`). Garde persistante posée (fiche 3.25).
pub(crate) fn obliged(state: &GameState, seat: i64) -> Result<Vec<String>, NotPorted> {
    persistent_guard(state, "attack", "must")?;
    let mut obliged: Vec<String> = Vec::new();
    for in_force in in_force(state, "attack", "must")? {
        for card in &state.seats[index(seat)].zones.field {
            if covers(state, &in_force, &card.id, seat)? && !obliged.iter().any(|one| one == &card.id) {
                obliged.push(card.id.clone());
            }
        }
    }

    Ok(obliged)
}

/// La garde des lignes persistantes : une carte du terrain ou du Legends area, d'un siège ou de l'autre,
/// qui imprime l'instruction dans une ligne de genre `persistent` la lirait (`Persistents::active()`, fiche
/// 3.25) — « non porté » au lieu d'approximer ce qu'elle couvre.
fn persistent_guard(state: &GameState, verb: &str, modality: &str) -> Result<(), NotPorted> {
    if persistent_in_play(state, verb, modality) {
        return Err(NotPorted::new(format!(
            "une ligne persistante en jeu imprime `{verb}` / `{modality}` (`Persistents::active()`, fiche 3.25)"
        )));
    }

    Ok(())
}

/// Une carte du terrain ou du Legends area imprime-t-elle l'instruction dans une ligne persistante ?
pub(crate) fn persistent_in_play(state: &GameState, verb: &str, modality: &str) -> bool {
    let Some(slugs) = PERSISTENT.get(&(verb.to_owned(), modality.to_owned())) else {
        return false;
    };
    state.seats.iter().any(|seat| {
        seat.zones
            .field
            .iter()
            .chain(&seat.zones.legends)
            .any(|card| slugs.contains(&card.card))
    })
}

/// `Restrictions::node()` puis `Paths::node()` : l'instruction de la ligne `line` à la place `at`.
/// `Ok(None)` quand la ligne n'a pas d'ability, et dans les trois cas où le PHP rend `null` (voir
/// [`path_node`]) ; `Err` portant le texte de la `LogicException` du PHP partout où le PHP lève.
fn node(lines: &'static [Value], lasting: &LastingEffect) -> Result<Option<&'static Value>, NotPorted> {
    let Some(line) = lines
        .iter()
        .find(|line| line["index"] == lasting.line && !line["ability"].is_null())
    else {
        return Ok(None);
    };

    path_node(&line["ability"], &lasting.at)
}

/// Le `(int)` du PHP sur un segment de place : le signe puis les chiffres du début, 0 sans chiffres
/// (« 12abc » vaut 12, « abc » vaut 0) — ce que `Paths::node()` fait de l'indice final et
/// `Paths::siblings()` de l'indice d'option, contrairement à `AbilityNode::index()` qui exige des chiffres.
fn php_int(segment: &str) -> i64 {
    let trimmed = segment.trim_start();
    let (sign, rest) = match trimmed.strip_prefix('-') {
        Some(rest) => (-1, rest),
        None => (1, trimmed.strip_prefix('+').unwrap_or(trimmed)),
    };
    let digits: String = rest.chars().take_while(|char| char.is_ascii_digit()).collect();
    if digits.is_empty() {
        0
    } else {
        sign * digits.parse::<i64>().unwrap_or(i64::MAX)
    }
}

/// `AbilityNode::index()` : l'élément d'une liste au segment courant, consommé — des chiffres seulement
/// (`preg_match('/^\d+$/')`) et dans la liste, sinon le PHP lève.
fn take_index<'a>(list: Option<&'a Vec<Value>>, segments: &mut Vec<&str>) -> Option<&'a Value> {
    let segment = segments.first()?;
    if segment.is_empty() || !segment.bytes().all(|byte| byte.is_ascii_digit()) {
        return None;
    }
    let index = segment.parse::<usize>().ok()?;
    segments.remove(0);
    list.and_then(|list| list.get(index))
}

/// `AbilityNode::at()` sur le CardAst brut : le nœud d'une capacité à une place. `Err` porte le texte de
/// la `LogicException` du PHP (« The place "%s" names no node of the ability. ») là où le PHP lève — un
/// intermédiaire qui ne résout pas, un indice hors de sa liste, une clef inconnue, les `effects` d'un
/// nœud non `delayed` (vides) indexés.
fn at_node<'a>(ability: &'a Value, path: &str) -> Result<&'a Value, NotPorted> {
    let none = || {
        NotPorted::new(format!(
            "la place `{path}` ne nomme aucun nœud de la capacité : le PHP lève LogicException « The place \"{path}\" names no node of the ability. » (`AbilityNode::at()`)"
        ))
    };
    let mut segments: Vec<&str> = path.split('.').collect();
    // `AbilityNode::step()` : la place commence par `effects`.
    if segments.first() != Some(&"effects") {
        return Err(none());
    }
    segments.remove(0);
    let mut node = take_index(ability.get("effects").and_then(Value::as_array), &mut segments).ok_or_else(none)?;
    while !segments.is_empty() {
        match segments.remove(0) {
            "options" => {
                // L'indice de l'option est lu comme le `(int)` du PHP (0 sans chiffres) ; l'option
                // absente lève. Le segment `effects` qui suit est une forme vérifiée, pas une liste relue.
                let option = segments.first().map(|segment| php_int(segment)).unwrap_or(0);
                if !segments.is_empty() {
                    segments.remove(0);
                }
                let Some(option) = (option >= 0)
                    .then(|| node.get("options").and_then(Value::as_array))
                    .flatten()
                    .and_then(|options| options.get(option as usize))
                else {
                    return Err(none());
                };
                if segments.first() != Some(&"effects") {
                    return Err(none());
                }
                segments.remove(0);
                node = take_index(option.get("effects").and_then(Value::as_array), &mut segments).ok_or_else(none)?;
            }
            "effects" => {
                // Les `effects` d'un nœud non `delayed` sont vides (`Effect::$effects`) : tout indice y lève.
                let list = (node.get("kind").and_then(Value::as_str) == Some("delayed"))
                    .then(|| node.get("effects").and_then(Value::as_array))
                    .flatten();
                node = take_index(list, &mut segments).ok_or_else(none)?;
            }
            _ => return Err(none()),
        }
    }

    Ok(node)
}

/// `Paths::node()` sur le CardAst brut — la lecture de place de ce module, une pour tout le crate tant
/// que les autres lecteurs ( [`crate::effect::paths`], le lecteur persistant de la 3.25) confondent
/// « lève » et « null » dans leur `None`. Le PHP ne rend `null` que dans trois cas : l'indice final qui
/// déborde sa liste (`?? null`), l'option absente (`?? []`), les `effects` d'un nœud non `delayed`
/// (vides) — et LÈVE une `LogicException` partout ailleurs. Ici : `Ok(None)` dans ces trois cas,
/// `Err(NotPorted)` portant le texte de l'exception partout où le PHP lève — jamais un `null`
/// silencieux là où le PHP lève.
fn path_node<'a>(ability: &'a Value, at: &str) -> Result<Option<&'a Value>, NotPorted> {
    let segments: Vec<&str> = at.split('.').collect();
    let shape = || {
        NotPorted::new(format!(
            "la place `{at}` n'indexe pas une liste d'effets : le PHP lève LogicException « The place \"{at}\" is not an instruction of a list of effects. » (`Paths::siblings()`)"
        ))
    };
    // `Paths::siblings()` : l'avant-dernier segment doit être `effects` — le PHP lève sinon, y compris
    // sur une place d'un seul segment (le second `array_pop` y rend null).
    if segments.len() < 2 || segments[segments.len() - 2] != "effects" {
        return Err(shape());
    }
    let final_index = php_int(segments[segments.len() - 1]);
    let rest = &segments[..segments.len() - 2];
    // La liste que la place indexe.
    let list: &[Value] = if rest.is_empty() {
        ability
            .get("effects")
            .and_then(Value::as_array)
            .map(Vec::as_slice)
            .unwrap_or(&[])
    } else if rest.len() >= 2 && rest[rest.len() - 2] == "options" {
        // Une option d'un choix : le nœud du choix doit résoudre (`AbilityNode::at()` lève sinon) ;
        // l'option absente rend la liste vide (`?? []` du PHP).
        let choice = at_node(ability, &rest[..rest.len() - 2].join("."))?;
        let option = php_int(rest[rest.len() - 1]);
        if option < 0 {
            &[]
        } else {
            choice
                .get("options")
                .and_then(Value::as_array)
                .and_then(|options| options.get(option as usize))
                .and_then(|option| option.get("effects"))
                .and_then(Value::as_array)
                .map(Vec::as_slice)
                .unwrap_or(&[])
        }
    } else {
        // Un nœud imbriqué : `AbilityNode::at()` lève sur un intermédiaire qui ne résout pas ; les
        // `effects` d'un nœud non `delayed` sont vides.
        let node = at_node(ability, &rest.join("."))?;
        if node.get("kind").and_then(Value::as_str) == Some("delayed") {
            node.get("effects")
                .and_then(Value::as_array)
                .map(Vec::as_slice)
                .unwrap_or(&[])
        } else {
            &[]
        }
    };
    // `Paths::node()` : l'indice final, lu comme le `(int)` du PHP, déborde en `null` (`?? null`).
    if final_index < 0 || final_index as usize >= list.len() {
        return Ok(None);
    }

    Ok(Some(&list[final_index as usize]))
}

/// `Restrictions::started()` : `next_turn` commence au tour suivant celui où l'effet est né, toute autre
/// durée aussitôt — `during_your_turn` comprise, que le PHP ne fait finir nulle part (`Lasting::ENDED` ne
/// la déclare pas, et `effect/lasting` la reproduit).
fn started(state: &GameState, lasting: &LastingEffect) -> bool {
    lasting.duration != EffectDuration::NextTurn || state.turn > lasting.turn
}

/// `Restrictions::ofClass()` : le côté lu de l'allégeance du rôle contre le CONTROLEUR (jamais le
/// propriétaire), la zone où la pièce gist, ses types — le type imprimé en minuscules, plus `unit` quand
/// elle y est une Unit (4.2.1 : une Legend du field en est une) — croisés avec les types du rôle.
fn of_class(state: &GameState, role: &Value, controller: i64, id: &str, seat: i64) -> Result<bool, NotPorted> {
    let side = match role["allegiance"].as_str() {
        Some("rival") => seat != controller,
        Some("friendly") => seat == controller,
        _ => true,
    };
    let seat_state = &state.seats[index(seat)];
    let zone = crate::invariants::zone_of(seat_state, id);
    if !side || zone.is_none() {
        return Ok(false);
    }
    let zone = zone.expect("zone lue plus haut");
    let area = crate::invariants::card_zones(seat_state)
        .into_iter()
        .find(|(name, _)| *name == zone)
        .map(|(_, area)| area);
    let Some(card) = area.and_then(|area| area.iter().find(|card| card.id == id)) else {
        return Ok(false);
    };
    let read = characteristics(&card.card)?;
    let mut types = vec![type_name(read.card_type)];
    if crate::effect::targets::is_unit_in(&read, zone_kind(zone)) {
        types.push("unit");
    }
    let wanted: Vec<&str> = role["types"]
        .as_array()
        .map(|types| types.iter().filter_map(Value::as_str).collect())
        .unwrap_or_default();

    Ok(types.iter().any(|one| wanted.contains(one)))
}

/// Le `ZoneKind` d'une zone de cartes, nommée comme `zone_of` la nomme.
fn zone_kind(zone: &str) -> ZoneKind {
    match zone {
        "hand" => ZoneKind::Hand,
        "deck" => ZoneKind::Deck,
        "field" => ZoneKind::Field,
        "legends" => ZoneKind::Legends,
        "eddies" => ZoneKind::Eddies,
        "trash" => ZoneKind::Trash,
        "removed" => ZoneKind::Removed,
        _ => unreachable!("zone_of ne rend que des zones de cartes"),
    }
}

/// Les lignes (CardAst brut) de chaque carte de l'export, par slug.
fn lines(json: &str) -> BTreeMap<String, Vec<Value>> {
    let mut found = BTreeMap::new();
    let document: Value = serde_json::from_str(json).unwrap_or(Value::Null);
    for card in document["cards"].as_array().into_iter().flatten() {
        let (Some(slug), Some(lines)) = (card["printed"]["slug"].as_str(), card["ast"]["lines"].as_array()) else {
            continue;
        };
        found.insert(slug.to_owned(), lines.clone());
    }

    found
}

/// Les cartes qui impriment chaque couple `verb`/`modality` dans une ligne de genre `persistent`.
fn persistent(json: &str) -> BTreeMap<(String, String), BTreeSet<String>> {
    let mut found: BTreeMap<(String, String), BTreeSet<String>> = BTreeMap::new();
    let document: Value = serde_json::from_str(json).unwrap_or(Value::Null);
    for card in document["cards"].as_array().into_iter().flatten() {
        let (Some(slug), Some(lines)) = (card["printed"]["slug"].as_str(), card["ast"]["lines"].as_array()) else {
            continue;
        };
        for line in lines.iter().filter(|line| line["genre"] == "persistent") {
            let mut pairs = BTreeSet::new();
            instruction_pairs(line, &mut pairs);
            for pair in pairs {
                found.entry(pair).or_default().insert(slug.to_owned());
            }
        }
    }

    found
}

/// Les couples `verb`/`modality` d'une valeur, à toute profondeur.
fn instruction_pairs(value: &Value, found: &mut BTreeSet<(String, String)>) {
    match value {
        Value::Object(map) => {
            if let (Some(verb), Some(modality)) = (
                map.get("verb").and_then(Value::as_str),
                map.get("modality").and_then(Value::as_str),
            ) {
                found.insert((verb.to_owned(), modality.to_owned()));
            }
            for inner in map.values() {
                instruction_pairs(inner, found);
            }
        }
        Value::Array(list) => {
            for inner in list {
                instruction_pairs(inner, found);
            }
        }
        _ => {}
    }
}

/// Les filtres des nœuds `steal`/`cannot` de l'export, par carte source : les comparaisons imprimées,
/// ou `None` pour un nœud dont la cible ne porte aucun filtre. Vit dans le module de tests : c'est le
/// recensement qui épingle ce que `steal_filter_matches` sert.
#[cfg(test)]
fn steal_filters(json: &str) -> BTreeMap<String, Option<BTreeSet<String>>> {
    let mut found: BTreeMap<String, Option<BTreeSet<String>>> = BTreeMap::new();
    let document: Value = serde_json::from_str(json).unwrap_or(Value::Null);
    for card in document["cards"].as_array().into_iter().flatten() {
        let (Some(slug), Some(lines)) = (card["printed"]["slug"].as_str(), card["ast"]["lines"].as_array()) else {
            continue;
        };
        for line in lines {
            collect_steal_filters(&line["ability"], slug, &mut found);
        }
    }

    found
}

/// Les filtres des nœuds `steal`/`cannot` d'une valeur, à toute profondeur.
#[cfg(test)]
fn collect_steal_filters(value: &Value, slug: &str, found: &mut BTreeMap<String, Option<BTreeSet<String>>>) {
    match value {
        Value::Object(map) => {
            if map.get("verb").and_then(Value::as_str) == Some("steal")
                && map.get("modality").and_then(Value::as_str) == Some("cannot")
            {
                let comparisons = map["target"]["filters"].as_array().map(|filters| {
                    filters
                        .iter()
                        .filter_map(|filter| filter["comparison"].as_str().map(str::to_owned))
                        .collect::<BTreeSet<String>>()
                });
                found.entry(slug.to_owned()).or_insert(comparisons);
            }
            for inner in map.values() {
                collect_steal_filters(inner, slug, found);
            }
        }
        Value::Array(list) => {
            for inner in list {
                collect_steal_filters(inner, slug, found);
            }
        }
        _ => {}
    }
}

#[cfg(test)]
mod tests {
    use super::{LINES, PERSISTENT, path_node, steal_filters};
    use crate::cards::TRACKED;
    use serde_json::json;
    use std::collections::{BTreeMap, BTreeSet};
    use std::sync::LazyLock;

    /// Les filtres des nœuds `steal`/`cannot` du corpus, par carte source : les comparaisons imprimées
    /// (`Some`), ou `None` pour un nœud sans filtres (une cible sans filtres barre tout dé d'un acteur
    /// couvert, `?? []` du PHP). Épinglé par un test : un nouveau filtre ou un nouveau nœud sans filtres
    /// rougit ici avant d'atteindre `steal_filter_matches`.
    static STEAL_FILTERS: LazyLock<BTreeMap<String, Option<BTreeSet<String>>>> =
        LazyLock::new(|| steal_filters(TRACKED));

    #[test]
    fn les_lignes_persistantes_d_interdiction_du_corpus_sont_relevees() {
        let slugs = |verb: &str, modality: &str| {
            PERSISTENT
                .get(&(verb.to_owned(), modality.to_owned()))
                .map(|slugs| slugs.iter().map(String::as_str).collect::<Vec<_>>())
                .unwrap_or_default()
        };
        // Aucune ligne persistante n'interdit de redresser, d'attaquer (obligation), de subir une défaite
        // ou de voler : les gardes de ces lectures sont défensives aujourd'hui.
        assert!(slugs("ready", "cannot").is_empty());
        assert!(slugs("attack", "must").is_empty());
        assert!(slugs("defeat", "cannot").is_empty());
        assert!(slugs("steal", "cannot").is_empty());
        // Les permissions et interdictions d'attaque persistent, elles (fiche 3.25) :
        assert_eq!(
            slugs("attack", "cannot"),
            [
                "corpo-security",
                "jacked-in-voodoo-boy",
                "maxtac-suppression-team",
                "misty-olszewski-mender-of-broken-spirits"
            ]
        );
        assert_eq!(slugs("attack", "only"), ["ruthless-lowlife"]);
        assert_eq!(
            slugs("attack", "can"),
            [
                "nadia-fighting-through-grief",
                "sandayu-oda-hanako-s-guardian",
                "valentino-guerrera"
            ]
        );
    }

    #[test]
    fn les_sources_d_effets_a_duree_sont_celles_du_corpus() {
        for slug in [
            "chrome-fang",
            "chrome-reverie",
            "evelyn-parker-beautiful-enigma",
            "memory-relapse",
            "mox-inciters",
            "muamar-reyes-el-capita-n",
            "pacifica-netrunner",
            "westbrook-netrunner",
        ] {
            assert!(LINES.contains_key(slug), "{slug}");
        }
    }

    #[test]
    fn les_filtres_de_vol_du_corpus_sont_epingles() {
        // Review 3.27 (C5) : seules `gt` (chrome-fang) et `lt` (westbrook-netrunner) sont imprimées sur un
        // nœud `steal`/`cannot` ; alt-cunningham-mother-of-daemons en imprime un SANS filtres (tout dé
        // barré). Toute autre comparaison (`ge`, `le`, `eq`, défaut) rend « non porté » dans
        // `steal_filter_matches` — ce recensement rougit si un nœud l'imprime un jour.
        let expected: BTreeMap<String, Option<BTreeSet<String>>> = [
            ("alt-cunningham-mother-of-daemons".to_owned(), None),
            ("chrome-fang".to_owned(), Some(["gt".to_owned()].into_iter().collect())),
            (
                "westbrook-netrunner".to_owned(),
                Some(["lt".to_owned()].into_iter().collect()),
            ),
        ]
        .into_iter()
        .collect();
        assert_eq!(*STEAL_FILTERS, expected, "un nouveau filtre de vol doit rougir ici");
    }

    #[test]
    fn les_places_se_lisent_comme_le_php() {
        let ability = json!({"effects": [{"options": [{"effects": [{"verb": "defeat", "modality": "cannot"}]}]}]});
        // Une option qui résout : l'instruction est lue.
        assert_eq!(
            path_node(&ability, "effects.0.options.0.effects.0").unwrap().unwrap()["verb"],
            "defeat"
        );
        // Les trois cas où le PHP rend `null` :
        // 1. l'indice final déborde sa liste (`?? null`) ;
        assert!(path_node(&ability, "effects.0.options.0.effects.1").unwrap().is_none());
        assert!(path_node(&ability, "effects.9").unwrap().is_none());
        // 2. l'option est absente (`?? []`) ;
        assert!(path_node(&ability, "effects.0.options.9.effects.0").unwrap().is_none());
        // 3. les `effects` d'un nœud non `delayed` sont vides.
        let plain = json!({"effects": [{"kind": "instruction", "verb": "ready"}]});
        assert!(path_node(&plain, "effects.0.effects.0").unwrap().is_none());
        // Partout ailleurs le PHP LÈVE, et le port refuse en portant son texte :
        // une place qui n'indexe pas une liste d'effets ;
        let error = path_node(&ability, "effects.0.options.0").unwrap_err();
        assert!(
            error
                .what
                .contains("The place \"effects.0.options.0\" is not an instruction of a list of effects."),
            "{error:?}"
        );
        assert!(path_node(&ability, "keywords.0").is_err());
        // un intermédiaire hors de sa liste, dans la branche simple comme dans la branche `options` ;
        let error = path_node(&ability, "effects.9.effects.0").unwrap_err();
        assert!(
            error
                .what
                .contains("The place \"effects.9\" names no node of the ability."),
            "{error:?}"
        );
        let error = path_node(&ability, "effects.9.options.0.effects.0").unwrap_err();
        assert!(
            error
                .what
                .contains("The place \"effects.9\" names no node of the ability."),
            "{error:?}"
        );
        // une clef inconnue ;
        let error = path_node(&ability, "effects.0.actor.effects.0").unwrap_err();
        assert!(
            error
                .what
                .contains("The place \"effects.0.actor\" names no node of the ability."),
            "{error:?}"
        );
        // les `effects` d'un nœud non `delayed` indexés en intermédiaire (à distinguer du `null` ci-dessus).
        let error = path_node(&plain, "effects.0.effects.0.effects.0").unwrap_err();
        assert!(
            error
                .what
                .contains("The place \"effects.0.effects.0\" names no node of the ability."),
            "{error:?}"
        );
    }
}
