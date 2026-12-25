//! `Effect\Restriction\Restrictions` — le lecteur unique de ce qu'un effet interdit, restreint, permet ou
//! oblige (cyberpunk E8/2.23.2, 2.6, 9.3.2.3, 10.22, 10.23, 11.5.1.3), porté pour ses DEUX moitiés :
//! l'effet à durée (`effects.lasting`, écrit par `RestrictionHandler`, fiche 3.24) ET la ligne persistante
//! (`Persistents::active()`, lu dans `Game/Effect/Persistent/`, fiche 3.25 pour son socle) — « can't attack »,
//! « can't ready », « can't be defeated », « can't steal », « must attack », et leur durée (`started()`).
//! En PHP, `inForce($state, $verb, $modality)` rend les instructions en vigueur **persistantes d'abord**,
//! puis les effets à durée dans l'ordre de `effects.lasting` : c'est l'ordre reproduit ici. Le nœud d'un
//! effet à durée y est relu dans le CardAst de sa source à `line`/`at` ([`lasting_node`], `Paths::node()` —
//! le port unique de lecture de place du crate, [`crate::effect::paths::node_or_raise`]), jamais pour un
//! montant (`amount`) ni un mot-clef (`at` en `keywords.`), et l'effet n'est en vigueur que s'il a commencé
//! ([`started`] : `next_turn` au tour suivant celui où il est né, toute autre durée aussitôt —
//! `during_your_turn` comprise, que le PHP ne fait finir nulle part, `Lasting::ENDED` ne la déclarant pas).
//! `covers()` dit si l'instruction couvre la pièce : une ligne persistante couvre sa carte quand son acteur
//! est « this » ([`self_form`], le porteur d'un Gear compris), sinon les pièces du camp adverse de son
//! contrôleur ; un effet à durée couvre les cartes qu'il NOMME (`cards` non vide), sinon la classe lue des
//! caractéristiques à chaque lecture ([`of_class`] : le côté de l'allégeance du rôle contre le contrôleur —
//! jamais le propriétaire —, la zone de la pièce, le type imprimé en minuscules plus `unit` pour une Legend
//! du field, 4.2.1).
//!
//! Les consommateurs, chacun comme le PHP le demande :
//!
//! | Lecteur | Consommateur PHP | Consommateur Rust |
//! |---|---|---|
//! | [`forbids`] `ready` | `Turn\StartPhaseSteps::ready()` (8.6.3), `OrientHandler::turnable()` | `turn/start`, `effect/verbs` |
//! | [`in_force`] `attack` / `cannot` | `AttackPermits::forbidding()` (2.6) | `turn/attack_rules` |
//! | [`in_force`] `attack` / `only` | `AttackPermits::restricted()` (9.3.2.3) | `turn/attack_rules` |
//! | [`in_force`] `attack` / `can` | `AttackPermits::grants()` (FAQ A170) | `turn/attack_rules` |
//! | [`obliged`] | `Restrictions::obliged()` lu par `PassRules` (FAQ A92, A93) | `turn/pass_rules` |
//! | [`StealBars`] | `Restrictions::barsSteal()` et `StealFilter` (11.5.1.3) | `turn/steal`, `turn/steal_rules`, `effect/targets` |
//! | [`forbids`] `defeat` | `AttackReading::defeatedInFight()` (11.4.2.3.3, 11.4.2.3.4, ADR 0702) | `turn/fight` |
//!
//! Une forme de ligne persistante hors du recensement suivi de `effect/persistent/reader` (`check_served`)
//! rend `unserved_form` avant d'atteindre ces lecteurs : le garde-fou est celui de la fiche 3.25, les ensembles
//! épinglés par le recensement du module de tests ci-dessous documentant quelles lignes le corpus imprime.
//!
//! Le vol par un effet lit les mêmes interdictions que celui d'une attaque, et ni l'un ni l'autre n'offre un Gig interdit
//! (cyberpunk E14/0.4, ADR 0904, 2.6, FAQ A57 et A61) ; le moteur PHP retiré ne les lisait que pour le compte d'une attaque.

#[cfg(test)]
use std::collections::{BTreeMap, BTreeSet};
#[cfg(test)]
use std::sync::LazyLock;

#[cfg(test)]
use serde_json::Value;

#[cfg(test)]
use crate::cards::TRACKED;
use crate::cards::ast::{Allegiance, Comparison, Instruction, Modality, Node, Target, Verb};
use crate::effect::event::matching::{target_type_name, type_name};
use crate::effect::persistent::{Question, lasting_node};
use crate::effect::thief::Thief;
use crate::referee::Guard;
use crate::state::{CardInstance, EffectDuration, GameState, GigDie, LastingEffect, SeatState, ZoneKind};

use super::index;
use super::play_rules::characteristics;

/// `Effect\Restriction\InForce` — une instruction en vigueur, lue par `Restrictions::inForce()` : une ligne
/// persistante d'abord (`Persistents::active()`, [`crate::effect::persistent::active`]) — `self` la carte que
/// « this » y est (le porteur d'un Gear, 4.11.3), `cards` nul —, puis un effet à durée (`effects.lasting`) —
/// `self` nul, `cards` les pièces qu'il nomme, `[]` étant une classe lue à chaque lecture.
pub(crate) struct InForce<'a> {
    pub node: &'a Instruction,
    pub controller: i64,
    /// L'identité de la carte de l'interdiction, `card` la carte qu'elle imprime : la première dit si un siège la voit.
    pub source: &'a str,
    pub card: &'a str,
    pub self_: Option<&'a str>,
    pub cards: Option<&'a [String]>,
}

impl InForce<'_> {
    /// `InForce::lasting()` : un effet à durée porte `cards` (même vide), une ligne persistante `null`.
    pub(crate) fn lasting(&self) -> bool {
        self.cards.is_some()
    }
}

/// Les cartes qui impriment une instruction `verb`/`modality` dans une ligne de genre `persistent`, par
/// couple — ce que `Persistents::active()` lit maintenant que [`in_force`] sert les lignes persistantes,
/// relevé une fois dans l'export suivi et épinglé par le test du module : le jour où une carte imprime une
/// ligne nouvelle, le recensement de `effect/persistent/reader` (`check_served`) rougit d'abord.
#[cfg(test)]
static PERSISTENT: LazyLock<BTreeMap<(Verb, Modality), BTreeSet<String>>> = LazyLock::new(|| persistent(TRACKED));

/// `Restrictions::inForce()` : les instructions du verbe et de la modalité demandés en vigueur MAINTENANT —
/// les lignes persistantes d'abord (`Persistents::active()`, relues de l'état à chaque lecture, 10.22), puis
/// les effets à durée dans l'ordre de `effects.lasting`, le nœud relu à `line`/`at` par le port unique
/// [`lasting_node`] (`Paths::node()`), l'effet commencé.
pub(crate) fn in_force<'a>(
    question: &Question<'a>,
    verb: Verb,
    modality: Modality,
) -> Result<Vec<InForce<'a>>, Guard> {
    let (state, book) = (question.state(), question.book());
    let mut found = Vec::new();
    // Les lignes persistantes, dans l'ordre du PHP : siège par siège, zone par zone (terrain puis Legends
    // area), carte par carte, ligne par ligne, instruction par instruction.
    for active in question.actives()? {
        if active.effect.verb != verb || active.effect.modality != Some(modality) {
            continue;
        }
        found.push(InForce {
            node: active.effect,
            controller: active.controller,
            source: active.source_id,
            card: active.source_card,
            self_: Some(active.self_id()),
            cards: None,
        });
    }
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
            source: &lasting.source.id,
            card: &lasting.source.card,
            self_: None,
            cards: Some(&lasting.cards),
        });
    }

    Ok(found)
}

/// `Restrictions::covers()` : une ligne persistante couvre sa carte quand son acteur est « this »
/// ([`self_form`] — le porteur d'un Gear compris), sinon les pièces du camp adverse de son contrôleur ; un
/// effet à durée couvre les cartes qu'il nomme, sinon la classe lue des caractéristiques — le rôle est
/// `target` pour une passive (« can't be defeated »), `actor` sinon.
pub(crate) fn covers(state: &GameState, in_force: &InForce, id: &str, seat: i64) -> Result<bool, Guard> {
    covers_in(state, in_force, id, seat, None)
}

/// [`covers`], la zone de la pièce donnée quand elle l'a quittée : celle où elle était encore valide (10.10.1).
fn covers_in(
    state: &GameState,
    in_force: &InForce,
    id: &str,
    seat: i64,
    departed: Option<ZoneKind>,
) -> Result<bool, Guard> {
    if !in_force.lasting() {
        return Ok(if crate::effect::persistent::self_form(in_force.node.actor.as_ref()) {
            in_force.self_ == Some(id)
        } else {
            seat != in_force.controller
        });
    }
    let cards = in_force.cards.unwrap_or(&[]);
    if !cards.is_empty() {
        return Ok(cards.iter().any(|card| card == id));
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

    of_class(state, role, in_force.controller, id, seat, departed)
}

/// `Restrictions::forbids()` : la première interdiction `cannot` du verbe qui couvre la pièce — « can't »
/// gagne (2.6) —, avec `passive` seulement celles qui l'interdisent à la subir (`Some(true)`, « can't be
/// defeated ») ou à la faire (`Some(false)`, « it doesn't defeat », ADR 0702). Ligne persistante et effet à
/// durée répondent ensemble, dans l'ordre du PHP.
pub(crate) fn forbids<'a>(
    question: &Question<'a>,
    verb: Verb,
    id: &str,
    seat: i64,
    passive: Option<bool>,
) -> Result<Option<InForce<'a>>, Guard> {
    for in_force in in_force(question, verb, Modality::Cannot)? {
        let undergoes = in_force.node.passive == Some(true);
        if (passive.is_none() || passive == Some(undergoes)) && covers(question.state(), &in_force, id, seat)? {
            return Ok(Some(in_force));
        }
    }

    Ok(None)
}

/// Les interdictions de vol qui couvrent un voleur (2.6, 11.5.1.3) : « rival Units can't steal friendly Gigs with value
/// higher than their power » —, lues UNE fois pour tous les dés d'une Gig area. **Les deux vols les lisent ici** : celui
/// d'une attaque (`turn/steal`, `turn/steal_rules`) et celui d'un effet (`effect/targets`, FAQ A61). La power est celle du
/// voleur MAINTENANT, ou sa dernière s'il a quitté le plateau (10.10.1), et ne se lit que si une interdiction le couvre.
pub(crate) struct StealBars<'a> {
    bars: Vec<InForce<'a>>,
    power: i64,
}

impl<'a> StealBars<'a> {
    /// Les interdictions en vigueur qui couvrent le voleur `thief`, du siège `seat`.
    pub(crate) fn of(question: &Question<'a>, thief: &Thief, seat: i64) -> Result<Self, Guard> {
        let zone = thief.departed.as_ref().map(|departed| departed.zone);
        let mut bars = Vec::new();
        for in_force in in_force(question, Verb::Steal, Modality::Cannot)? {
            if covers_in(question.state(), &in_force, &thief.id, seat, zone)? {
                bars.push(in_force);
            }
        }
        let power = match &thief.departed {
            _ if bars.is_empty() => 0,
            Some(departed) => departed.power,
            None => super::power::asked(question, &thief.id)?,
        };

        Ok(StealBars { bars, power })
    }

    /// L'interdiction qui protège ce dé du voleur, `None` s'il peut le voler (FAQ A59 : une valeur égale à la power
    /// reste volable).
    pub(crate) fn on(&self, die: &GigDie) -> Option<&InForce<'a>> {
        self.bars
            .iter()
            .find(|in_force| steal_filter_matches(in_force.node, die, self.power))
    }
}

/// `StealFilter::matches()` : chaque filtre de valeur du nœud doit tenir — la valeur du dé contre la power
/// de l'acteur (« their »). Le corpus n'imprime que `gt` et `lt` ; les autres, et l'absence de comparaison que le PHP lit
/// comme une égalité, sont prouvées par `tests/steal-filter-vector.json`, écrit par `StealFilter::matches()` lui-même
/// (cyberpunk E12/3.3). Une cible sans filtres ne filtre rien (`?? []` du PHP) : tout dé d'un acteur couvert est barré.
fn steal_filter_matches(node: &Instruction, die: &GigDie, power: i64) -> bool {
    let filters = node.target.as_ref().and_then(|target| target.filters.as_deref());

    filters
        .unwrap_or_default()
        .iter()
        .all(|filter| match filter.comparison {
            Some(Comparison::Gt) => die.value > power,
            Some(Comparison::Ge) => die.value >= power,
            Some(Comparison::Lt) => die.value < power,
            Some(Comparison::Le) => die.value <= power,
            _ => die.value == power,
        })
}

/// `Restrictions::obliged()` (FAQ A92, A93) : les pièces du terrain de `seat` qu'un effet en vigueur oblige
/// à attaquer maintenant s'il le peut, dans l'ordre du PHP (effet par effet, puis le terrain), chacune une
/// fois (`array_unique`).
pub(crate) fn obliged(question: &Question, seat: i64) -> Result<Vec<String>, Guard> {
    let state = question.state();
    let mut obliged: Vec<String> = Vec::new();
    for in_force in in_force(question, Verb::Attack, Modality::Must)? {
        for card in &state.seats[index(seat)].zones.field {
            if covers(state, &in_force, &card.id, seat)? && !obliged.iter().any(|one| one == &card.id) {
                obliged.push(card.id.clone());
            }
        }
    }

    Ok(obliged)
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
fn of_class(
    state: &GameState,
    role: &Target,
    controller: i64,
    id: &str,
    seat: i64,
    departed: Option<ZoneKind>,
) -> Result<bool, Guard> {
    let side = match role.allegiance {
        Some(Allegiance::Rival) => seat != controller,
        Some(Allegiance::Friendly) => seat == controller,
        None => true,
    };
    if !side {
        return Ok(false);
    }
    // Une pièce partie est chez son propriétaire, où qu'elle y soit : seule sa carte imprimée s'y lit.
    let held = if departed.is_some() {
        state.seats.iter().find_map(|seat| held_by(seat, id))
    } else {
        held_by(&state.seats[index(seat)], id)
    };
    let Some((zone, card)) = held else {
        return Ok(false);
    };
    let zone = departed.unwrap_or(zone);
    let read = characteristics(&card.card)?;
    let mut types = vec![type_name(read.card_type)];
    if crate::effect::targets::is_unit_in(read, zone) {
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

/// La carte `id` et la zone de ce siège qui la tient.
fn held_by<'s>(seat: &'s SeatState, id: &str) -> Option<(ZoneKind, &'s CardInstance)> {
    crate::invariants::card_zones(seat)
        .into_iter()
        .find_map(|(name, area)| Some((zone_kind(name), area.iter().find(|card| card.id == id)?)))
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
#[cfg(test)]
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
#[cfg(test)]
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

#[cfg(test)]
mod tests {
    use super::{PERSISTENT, steal_filter_matches};
    use serde_json::Value;

    use crate::cards::ast::{Ability, ChoiceOption, Instruction, Modality, Node, Verb};
    use crate::effect::paths::node_or_raise;
    use crate::state::{DieShape, GigDie};

    #[test]
    fn les_lignes_persistantes_d_interdiction_du_corpus_sont_relevees() {
        let slugs = |verb: Verb, modality: Modality| {
            PERSISTENT
                .get(&(verb, modality))
                .map(|slugs| slugs.iter().map(String::as_str).collect::<Vec<_>>())
                .unwrap_or_default()
        };
        // Aucune ligne persistante n'interdit de redresser, d'attaquer (obligation), de subir une défaite
        // ou de voler : ces lectures n'ont donc aucune ligne persistante à servir aujourd'hui, le
        // recensement rougissant si une carte en imprime une.
        assert!(slugs(Verb::Ready, Modality::Cannot).is_empty());
        assert!(slugs(Verb::Attack, Modality::Must).is_empty());
        assert!(slugs(Verb::Defeat, Modality::Cannot).is_empty());
        assert!(slugs(Verb::Steal, Modality::Cannot).is_empty());
        // Les permissions et interdictions d'attaque persistent, elles, et sont servies par [`in_force`] :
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
        let book = crate::turn::play_rules::book().expect("l'export suivi des cartes se lit");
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

    /// Chaque comparaison d'un filtre de vol, contre ce que `StealFilter::matches()` rendait (`tests/steal-filter-vector.json`, figé).
    #[test]
    fn un_filtre_de_vol_juge_un_de_comme_le_php() {
        let vector: Value = serde_json::from_str(include_str!("../../tests/steal-filter-vector.json")).unwrap();
        let cases = vector.as_array().expect("une liste de cas");
        assert_eq!(
            cases.len(),
            8,
            "les cinq comparaisons, aucune, deux filtres, aucun filtre"
        );
        for case in cases {
            let mut node = instruction(Verb::Steal);
            node.target = Some(serde_json::from_value(case["target"].clone()).unwrap());
            for verdict in case["verdicts"].as_array().unwrap() {
                let read = |at: usize| verdict[at].as_i64().unwrap();
                let die = GigDie {
                    shape: DieShape::D20,
                    value: read(0),
                    owner: 0,
                };
                let barred = steal_filter_matches(&node, &die, read(1));
                assert_eq!(Value::Bool(barred), verdict[2], "{} : {verdict}", case["target"]);
            }
        }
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
                .to_string()
                .contains("The place \"effects.0.options.0\" is not an instruction of a list of effects."),
            "{error:?}"
        );
        assert!(node_or_raise(&ability, "keywords.0").is_err());
        // un intermédiaire hors de sa liste, dans la branche simple comme dans la branche `options` ;
        let error = node_or_raise(&ability, "effects.9.effects.0").unwrap_err();
        assert!(
            error
                .to_string()
                .contains("The place \"effects.9\" names no node of the ability."),
            "{error:?}"
        );
        let error = node_or_raise(&ability, "effects.9.options.0.effects.0").unwrap_err();
        assert!(
            error
                .to_string()
                .contains("The place \"effects.9\" names no node of the ability."),
            "{error:?}"
        );
        // une clef inconnue ;
        let error = node_or_raise(&ability, "effects.0.actor.effects.0").unwrap_err();
        assert!(
            error
                .to_string()
                .contains("The place \"effects.0.actor\" names no node of the ability."),
            "{error:?}"
        );
        // les `effects` d'un nœud non `delayed` indexés en intermédiaire (à distinguer du `null` ci-dessus).
        let error = node_or_raise(&plain, "effects.0.effects.0.effects.0").unwrap_err();
        assert!(
            error
                .to_string()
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
                .to_string()
                .contains("The place \"effects.0.options.-1.effects.0\" names no node of the ability."),
            "{error:?}"
        );
    }
}
