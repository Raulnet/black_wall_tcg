//! `Effect\Restriction\Restrictions` — le lecteur unique de ce qu'un effet interdit, restreint, permet ou
//! oblige (cyberpunk E8/2.23.2, 2.6, 9.3.2.3, 10.22, 10.23, 11.5.1.3), porté pour sa moitié **effet à durée**
//! (`effects.lasting`) : « can't attack », « can't ready », « can't be defeated », « can't steal », « must
//! attack », et leur durée (`started()`). Sa moitié **ligne persistante** (`Persistents::active()`, lue dans
//! `Game/Effect/Persistent/`) reste « non portée » en nommant la fiche 3.27 : chaque lecteur ci-dessous pose
//! la garde [`persistent_in_play`] avant de lire les effets à durée, et `turn/attack_rules` garde sa garde
//! raffinée pour les permissions d'attaque.
//!
//! En PHP, `inForce($state, $verb, $modality)` rend les instructions en vigueur **persistantes d'abord**, puis
//! les effets à durée dans l'ordre de `effects.lasting` : le nœud y est relu dans le CardAst de sa source à
//! `line`/`at` ([`lasting_node`], `Paths::node()` — le port unique de lecture de place du crate,
//! [`crate::effect::paths::node_or_raise`]), jamais pour un montant (`amount`) ni un mot-clef (`at` en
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
//! | [`in_force`] `attack` / `can` | `AttackPermits::grants()` (FAQ A170) — fiche 3.27 | garde de `turn/attack_rules` |
//! | [`obliged`] | `Restrictions::obliged()` lu par `PassRules` (FAQ A92, A93) | `turn/pass_rules` |
//! | [`bars_steal`] | `Restrictions::barsSteal()` et `StealFilter` lus par `AttackReading::stealable()` (11.5.1.3) | `turn/steal` |
//! | [`forbids`] `defeat` | `AttackReading::defeatedInFight()` (11.4.2.3.3, 11.4.2.3.4, ADR 0702) | `turn/fight` |
//!
//! `StealHandler` (le vol par EFFET) ne lit aucune interdiction de vol en vigueur : seule l'attaque les lit
//! (`Turn/AttackReading.php`) — écart de règle du PHP rapporté à Raulnet, reproduit tel quel.

use std::collections::{BTreeMap, BTreeSet};
use std::sync::LazyLock;

use serde::Serialize;
use serde_json::Value;

use crate::cards::TRACKED;
use crate::cards::ast::{Allegiance, Comparison, Instruction, Modality, Node, Target, Verb};
use crate::effect::event::matching::{target_type_name, type_name};
use crate::effect::persistent::lasting_node;
use crate::referee::NotPorted;
use crate::state::{EffectDuration, GameState, GigDie, LastingEffect, ZoneKind};

use super::index;
use super::play_rules::{book, characteristics};

/// `Effect\Restriction\InForce` pour un effet à durée : l'instruction relue dans le CardAst de sa source,
/// le siège qui le contrôle, la carte source et les cartes qu'il nomme — `[]` est une classe, lue à chaque
/// lecture. `self` est toujours nul pour un effet à durée (`InForce::$self`) : les lignes persistantes, qui
/// le portent, sont gardées par les appelants (fiche 3.27).
pub(crate) struct InForce<'a> {
    pub node: &'static Instruction,
    pub controller: i64,
    pub card: &'a str,
    pub cards: &'a [String],
}

/// Les cartes qui impriment une instruction `verb`/`modality` dans une ligne de genre `persistent`, par
/// couple — ce que `Persistents::active()` lirait (fiche 3.27), relevé une fois dans l'export suivi.
static PERSISTENT: LazyLock<BTreeMap<(Verb, Modality), BTreeSet<String>>> = LazyLock::new(|| persistent(TRACKED));

/// Le nom JSON d'une valeur d'enum (`Verb::Attack` → `attack`), tel que serde l'écrit.
fn name<T: Serialize>(value: &T) -> String {
    match serde_json::to_value(value) {
        Ok(serde_json::Value::String(name)) => name,
        other => panic!("une valeur d'enum s'écrit comme une chaîne, pas {other:?}"),
    }
}

/// `Restrictions::inForce()` réduit aux effets à durée, dans l'ordre de `effects.lasting` : le nœud relu à
/// `line`/`at` par le port unique [`lasting_node`] (`Paths::node()`), l'instruction du verbe et de la
/// modalité demandés, l'effet commencé. Sans garde persistante : les appelants qui la doivent la posent
/// avant ([`persistent_in_play`], ou la garde raffinée de `turn/attack_rules`).
pub(crate) fn in_force<'a>(
    state: &'a GameState,
    verb: Verb,
    modality: Modality,
) -> Result<Vec<InForce<'a>>, NotPorted> {
    let book = book()?;
    let mut found = Vec::new();
    for lasting in &state.effects.lasting {
        // `Restrictions::node()` : un montant ou un mot-clef n'est pas une instruction.
        if lasting.amount.is_some() || lasting.at.starts_with("keywords.") {
            continue;
        }
        let Some(node) = lasting_node(book, lasting)? else {
            continue; // `Paths::node()` nul : pas une instruction à cette place
        };
        let Node::Instruction(instruction) = node else {
            continue; // un choix ou un déclencheur créé n'a pas de verbe
        };
        if instruction.verb != verb || instruction.modality != Some(modality) {
            continue;
        }
        if !started(state, lasting) {
            continue;
        }
        found.push(InForce {
            node: instruction,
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
    let passive = in_force.node.passive == Some(true);
    let role = if passive {
        &in_force.node.target
    } else {
        &in_force.node.actor
    };
    let Some(role) = role else {
        return Ok(false); // `is_array($role)` faux : la classe ne se lit pas
    };

    of_class(state, role, in_force.controller, id, seat)
}

/// `Restrictions::forbids()` : la première interdiction `cannot` du verbe qui couvre la pièce — « can't »
/// gagne (2.6) —, avec `passive` seulement celles qui l'interdisent à la subir (`Some(true)`, « can't be
/// defeated ») ou à la faire (`Some(false)`, « it doesn't defeat », ADR 0702). Garde persistante posée
/// ([`persistent_in_play`], fiche 3.27).
pub(crate) fn forbids<'a>(
    state: &'a GameState,
    verb: Verb,
    id: &str,
    seat: i64,
    passive: Option<bool>,
) -> Result<Option<InForce<'a>>, NotPorted> {
    persistent_guard(state, verb, Modality::Cannot)?;
    for in_force in in_force(state, verb, Modality::Cannot)? {
        let undergoes = in_force.node.passive == Some(true);
        if (passive.is_none() || passive == Some(undergoes)) && covers(state, &in_force, id, seat)? {
            return Ok(Some(in_force));
        }
    }

    Ok(None)
}

/// `Restrictions::barsSteal()` (11.5.1.3) : l'interdiction de vol qui retient l'acteur `id` de `seat`, de power
/// `power`, de voler `die` — « rival Units can't steal friendly Gigs with value higher than their power »
/// —, lue avec sa power MAINTENANT, jamais figée (FAQ A59 : une valeur égale à la power reste volable).
/// Garde persistante posée (fiche 3.27).
pub(crate) fn bars_steal<'a>(
    state: &'a GameState,
    id: &str,
    seat: i64,
    power: i64,
    die: &GigDie,
) -> Result<Option<InForce<'a>>, NotPorted> {
    persistent_guard(state, Verb::Steal, Modality::Cannot)?;
    for in_force in in_force(state, Verb::Steal, Modality::Cannot)? {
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
fn steal_filter_matches(node: &Instruction, die: &GigDie, power: i64) -> Result<bool, NotPorted> {
    let Some(filters) = node.target.as_ref().and_then(|target| target.filters.as_deref()) else {
        return Ok(true);
    };
    for filter in filters {
        let holds = match filter.comparison {
            Some(Comparison::Gt) => die.value > power,
            Some(Comparison::Lt) => die.value < power,
            other => {
                return Err(NotPorted::new(format!(
                    "la comparaison `{}` d'un filtre de vol, que le PHP lirait `StealFilter::matches()` — aucun nœud `steal`/`cannot` du corpus ne l'imprime (recensement du module, fiche 3.27)",
                    other.map(|comparison| name(&comparison)).as_deref().unwrap_or("nulle")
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
/// fois (`array_unique`). Garde persistante posée (fiche 3.27).
pub(crate) fn obliged(state: &GameState, seat: i64) -> Result<Vec<String>, NotPorted> {
    persistent_guard(state, Verb::Attack, Modality::Must)?;
    let mut obliged: Vec<String> = Vec::new();
    for in_force in in_force(state, Verb::Attack, Modality::Must)? {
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
/// 3.27) — « non porté » au lieu d'approximer ce qu'elle couvre.
fn persistent_guard(state: &GameState, verb: Verb, modality: Modality) -> Result<(), NotPorted> {
    if persistent_in_play(state, verb, modality) {
        return Err(NotPorted::new(format!(
            "une ligne persistante en jeu imprime `{}` / `{}` (`Persistents::active()`, fiche 3.27)",
            name(&verb),
            name(&modality)
        )));
    }

    Ok(())
}

/// Une carte du terrain ou du Legends area imprime-t-elle l'instruction dans une ligne persistante ?
pub(crate) fn persistent_in_play(state: &GameState, verb: Verb, modality: Modality) -> bool {
    let Some(slugs) = PERSISTENT.get(&(verb, modality)) else {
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

/// `Restrictions::started()` : `next_turn` commence au tour suivant celui où l'effet est né, toute autre
/// durée aussitôt — `during_your_turn` comprise, que le PHP ne fait finir nulle part (`Lasting::ENDED` ne
/// la déclare pas, et `effect/lasting` la reproduit).
fn started(state: &GameState, lasting: &LastingEffect) -> bool {
    lasting.duration != EffectDuration::NextTurn || state.turn > lasting.turn
}

/// `Restrictions::ofClass()` : le côté lu de l'allégeance du rôle contre le CONTROLEUR (jamais le
/// propriétaire), la zone où la pièce gist, ses types — le type imprimé en minuscules, plus `unit` quand
/// elle y est une Unit (4.2.1 : une Legend du field en est une) — croisés avec les types du rôle.
fn of_class(state: &GameState, role: &Target, controller: i64, id: &str, seat: i64) -> Result<bool, NotPorted> {
    let side = match role.allegiance {
        Some(Allegiance::Rival) => seat != controller,
        Some(Allegiance::Friendly) => seat == controller,
        None => true,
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
    let wanted: Vec<&str> = role
        .types
        .as_deref()
        .unwrap_or(&[])
        .iter()
        .map(|target_type| target_type_name(*target_type))
        .collect();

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

/// Les cartes qui impriment chaque couple `verb`/`modality` dans une ligne de genre `persistent`.
fn persistent(json: &str) -> BTreeMap<(Verb, Modality), BTreeSet<String>> {
    let mut found: BTreeMap<(Verb, Modality), BTreeSet<String>> = BTreeMap::new();
    let document: Value = serde_json::from_str(json).unwrap_or(Value::Null);
    for card in document["cards"].as_array().into_iter().flatten() {
        let (Some(slug), Some(lines)) = (card["printed"]["slug"].as_str(), card["ast"]["lines"].as_array()) else {
            continue;
        };
        for line in lines.iter().filter(|line| line["genre"] == "persistent") {
            let mut pairs = BTreeSet::new();
            instruction_pairs(line, &mut pairs);
            for (verb, modality) in pairs {
                let (Ok(verb), Ok(modality)) = (
                    serde_json::from_value::<Verb>(Value::String(verb)),
                    serde_json::from_value::<Modality>(Value::String(modality)),
                ) else {
                    continue;
                };
                found.entry((verb, modality)).or_default().insert(slug.to_owned());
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
    use super::{PERSISTENT, steal_filters};
    use crate::cards::TRACKED;
    use crate::cards::ast::{Ability, ChoiceOption, Instruction, Modality, Node, Verb};
    use crate::effect::paths::node_or_raise;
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
        let slugs = |verb: Verb, modality: Modality| {
            PERSISTENT
                .get(&(verb, modality))
                .map(|slugs| slugs.iter().map(String::as_str).collect::<Vec<_>>())
                .unwrap_or_default()
        };
        // Aucune ligne persistante n'interdit de redresser, d'attaquer (obligation), de subir une défaite
        // ou de voler : les gardes de ces lectures sont défensives aujourd'hui.
        assert!(slugs(Verb::Ready, Modality::Cannot).is_empty());
        assert!(slugs(Verb::Attack, Modality::Must).is_empty());
        assert!(slugs(Verb::Defeat, Modality::Cannot).is_empty());
        assert!(slugs(Verb::Steal, Modality::Cannot).is_empty());
        // Les permissions et interdictions d'attaque persistent, elles (fiche 3.27) :
        assert_eq!(
            slugs(Verb::Attack, Modality::Cannot),
            [
                "corpo-security",
                "jacked-in-voodoo-boy",
                "maxtac-suppression-team",
                "misty-olszewski-mender-of-broken-spirits"
            ]
        );
        assert_eq!(slugs(Verb::Attack, Modality::Only), ["ruthless-lowlife"]);
        assert_eq!(
            slugs(Verb::Attack, Modality::Can),
            [
                "nadia-fighting-through-grief",
                "sandayu-oda-hanako-s-guardian",
                "valentino-guerrera"
            ]
        );
    }

    #[test]
    fn les_sources_d_effets_a_duree_sont_celles_du_corpus() {
        let book = super::book().expect("l'export suivi des cartes se lit");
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
            assert!(book.card_of(slug).is_some(), "{slug}");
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

    /// Une instruction nue, comme celles que les tests de `paths` construisent.
    fn instruction(verb: Verb) -> Instruction {
        Instruction {
            verb,
            modality: None,
            actor: None,
            target: None,
            object: None,
            amount: None,
            power: None,
            cost_change: None,
            keyword: None,
            source: None,
            from: None,
            to: None,
            zone_owner: None,
            passive: None,
            in_fight: None,
            duration: None,
            for_each: None,
            counted_at: None,
            minimum: None,
            free: None,
            order: None,
            frequency: None,
            during: None,
            condition: None,
            link: None,
            instead_of: None,
            bound: None,
            options: None,
            text: String::new(),
        }
    }

    #[test]
    fn les_places_se_lisent_comme_le_php() {
        // Le port unique de lecture de place (`Paths::node()`), sur le CardAst typé.
        let mut choice = instruction(Verb::Defeat);
        choice.modality = Some(Modality::Cannot);
        choice.options = Some(vec![ChoiceOption {
            text: String::new(),
            effects: vec![Node::Instruction(Box::new(instruction(Verb::Defeat)))],
        }]);
        let ability = Ability {
            triggers: vec![],
            quick: false,
            cost: None,
            cost_changes: None,
            condition: None,
            effects: vec![Node::Instruction(Box::new(choice))],
        };
        // Une option qui résout : l'instruction est lue.
        let read = node_or_raise(&ability, "effects.0.options.0.effects.0")
            .unwrap()
            .unwrap();
        assert!(matches!(read, Node::Instruction(instruction) if instruction.verb == Verb::Defeat));
        // Les trois cas où le PHP rend `null` :
        // 1. l'indice final déborde sa liste (`?? null`) ;
        assert!(
            node_or_raise(&ability, "effects.0.options.0.effects.1")
                .unwrap()
                .is_none()
        );
        assert!(node_or_raise(&ability, "effects.9").unwrap().is_none());
        // 2. l'option est absente (`?? []`) ;
        assert!(
            node_or_raise(&ability, "effects.0.options.9.effects.0")
                .unwrap()
                .is_none()
        );
        // 3. les `effects` d'un nœud non `delayed` sont vides.
        let plain = Ability {
            triggers: vec![],
            quick: false,
            cost: None,
            cost_changes: None,
            condition: None,
            effects: vec![Node::Instruction(Box::new(instruction(Verb::Ready)))],
        };
        assert!(node_or_raise(&plain, "effects.0.effects.0").unwrap().is_none());
        // Partout ailleurs le PHP LÈVE, et le port refuse en portant son texte :
        // une place qui n'indexe pas une liste d'effets ;
        let error = node_or_raise(&ability, "effects.0.options.0").unwrap_err();
        assert!(
            error
                .what
                .contains("The place \"effects.0.options.0\" is not an instruction of a list of effects."),
            "{error:?}"
        );
        assert!(node_or_raise(&ability, "keywords.0").is_err());
        // un intermédiaire hors de sa liste, dans la branche simple comme dans la branche `options` ;
        let error = node_or_raise(&ability, "effects.9.effects.0").unwrap_err();
        assert!(
            error
                .what
                .contains("The place \"effects.9\" names no node of the ability."),
            "{error:?}"
        );
        let error = node_or_raise(&ability, "effects.9.options.0.effects.0").unwrap_err();
        assert!(
            error
                .what
                .contains("The place \"effects.9\" names no node of the ability."),
            "{error:?}"
        );
        // une clef inconnue ;
        let error = node_or_raise(&ability, "effects.0.actor.effects.0").unwrap_err();
        assert!(
            error
                .what
                .contains("The place \"effects.0.actor\" names no node of the ability."),
            "{error:?}"
        );
        // les `effects` d'un nœud non `delayed` indexés en intermédiaire (à distinguer du `null` ci-dessus).
        let error = node_or_raise(&plain, "effects.0.effects.0.effects.0").unwrap_err();
        assert!(
            error
                .what
                .contains("The place \"effects.0.effects.0\" names no node of the ability."),
            "{error:?}"
        );
        // Le `(int)` du PHP sur les indices : un non numérique vaut 0 sans lever, un négatif déborde.
        assert!(
            node_or_raise(&ability, "effects.0.options.x.effects.0")
                .unwrap()
                .is_some()
        );
        assert!(node_or_raise(&ability, "effects.-1").unwrap().is_none());
        // Une option d'indice négatif est absente : `?? []` dans `siblings()` rend la liste vide, donc
        // `null` ; relue par `AbilityNode::at()` (chemin plus profond), elle LÈVE.
        assert!(
            node_or_raise(&ability, "effects.0.options.-1.effects.0")
                .unwrap()
                .is_none()
        );
        let error = node_or_raise(&ability, "effects.0.options.-1.effects.0.effects.0").unwrap_err();
        assert!(
            error
                .what
                .contains("The place \"effects.0.options.-1.effects.0\" names no node of the ability."),
            "{error:?}"
        );
    }
}
