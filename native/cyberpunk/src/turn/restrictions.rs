//! `Effect\Restriction\Restrictions::forbids($state, 'ready', $id, $seat)` au pas `ready` (8.6.3, E8/2.23.2), porté
//! pour la seule forme que le corpus écrit — un effet à durée qui NOMME ses cartes — et reconnu « non porté » pour les
//! autres (le lecteur entier des interdictions est la fiche 3.27). Depuis la fiche 3.5, le même relevé lit aussi
//! [l'obligation d'attaquer](#obliger) (`Restrictions::obliged()`), que `PassRules` consulte avant d'accepter
//! `pass_turn`.
//!
//! En PHP, une interdiction de redresser n'a que deux sources (`Restrictions::inForce('ready', 'cannot')`) :
//!
//! - une ligne **persistante** d'une carte du terrain ou du Legends area (`Persistents::active()`) : une instruction
//!   `verb: ready`, `modality: cannot` d'une ligne de genre `persistent` ;
//! - un **effet à durée** (`effects.lasting`) dont le nœud, relu dans le CardAst de sa source à `line` / `at`
//!   (`Restrictions::node()`, `Paths::node()`), est une telle instruction — jamais pour un montant (`amount`) ni un
//!   mot-clef (`at` en `keywords.`) —, en vigueur dès qu'il existe, sauf `next_turn` (`started()`), et qui couvre les
//!   cartes qu'il nomme (`covers()`, `cards` non vide) ou, sans carte nommée, une classe lue des caractéristiques.
//!
//! Les cartes qui IMPRIMENT une telle instruction sont relevées une fois dans l'export suivi des cartes
//! (`data/cards.json`, le même que celui que lit le PHP) : aujourd'hui Memory Relapse et Pacifica Netrunner, aucune
//! par une ligne persistante. Ce qui est décidé ici :
//!
//! | Cas | Réponse |
//! |---|---|
//! | une carte du terrain ou du Legends area imprime une telle ligne persistante | « non porté » |
//! | un effet à durée de source relevée, `at` de la forme `effects.N`, nœud `ready` / `cannot`, cartes nommées | interdit si la carte en est |
//! | le même, sans carte nommée (une classe : « a rival Unit ») | « non porté » |
//! | le même, `at` d'une autre forme (une option, un déclencheur créé) | « non porté » |
//! | toute autre source | rien n'interdit |

use std::collections::BTreeMap;
use std::sync::LazyLock;

use serde_json::Value;

use crate::cards::TRACKED;
use crate::state::{EffectDuration, GameState, LastingEffect};

/// Les cartes relevées : leurs lignes (CardAst brut) par slug, et les slugs dont une ligne persistante interdit.
struct Printed {
    lines: BTreeMap<String, Vec<Value>>,
    persistent: Vec<String>,
}

/// `LazyLock` : calculé au premier usage, une fois par processus (une propriété statique mise en cache en PHP).
static PRINTED: LazyLock<Printed> = LazyLock::new(|| printed(TRACKED, "ready", "cannot"));

/// Les cartes qui impriment une OBLIGATION d'attaquer (`{"verb": "attack", "modality": "must"}`, fiche 3.5) : relevées
/// de la même façon, lues par [`obliged`].
static MUST_ATTACK: LazyLock<Printed> = LazyLock::new(|| printed(TRACKED, "attack", "must"));

/// `forbids($state, 'ready', $id, $seat) !== null` : `Some(true)` interdit, `Some(false)` rien n'interdit, `None` quand
/// la réponse demande ce qui n'est pas porté.
pub(super) fn forbids_ready(state: &GameState, id: &str) -> Option<bool> {
    if in_play_persistent(state, &PRINTED) {
        return None;
    }
    for lasting in &state.effects.lasting {
        if lasting.amount.is_some() || lasting.at.starts_with("keywords.") {
            continue; // `Restrictions::node()` : un montant ou un mot-clef n'est pas une instruction
        }
        let Some(lines) = PRINTED.lines.get(&lasting.source.card) else {
            continue; // une carte qui n'imprime aucune interdiction de redresser
        };
        // Une forme de `at` que ce port ne lit pas : `?` rend `None` aussitôt, la réponse « non portée ».
        let node = node(lines, lasting)?;
        let read = node["verb"] == "ready" && node["modality"] == "cannot";
        // `started()` : `next_turn` commence au tour suivant celui où il est né, toute autre durée aussitôt.
        let started = lasting.duration != EffectDuration::NextTurn || state.turn > lasting.turn;
        if !read || !started {
            continue;
        }
        if lasting.cards.is_empty() {
            return None; // `ofClass()` lit les caractéristiques de la carte : fiche 3.27
        }
        if lasting.cards.iter().any(|named| named == id) {
            return Some(true);
        }
    }

    Some(false)
}

/// <a id="obliger"></a>
/// `Restrictions::obliged($state, $seat)` (lu par `PassRules`, fiche 3.5) : les pièces du terrain de `seat` qu'un effet
/// en vigueur oblige à attaquer (« A rival Unit must attack next turn if it can », FAQ A92, A93), dans l'ordre du PHP
/// (effet par effet, puis le terrain), chacune une fois. `None` quand la réponse demande ce qui n'est pas porté, sur
/// le patron de [`forbids_ready`] : une ligne persistante en jeu, un effet sans carte nommée (une classe, fiche 3.27),
/// un `at` d'une autre forme que `effects.N`.
///
/// Le corpus n'imprime cette obligation que sur deux cartes, Evelyn Parker: Beautiful Enigma (une ligne activée) et
/// Mox Inciters (une ligne déclenchée) : toujours un effet à durée `next_turn`, jamais une ligne persistante.
pub(crate) fn obliged(state: &GameState, seat: usize) -> Option<Vec<String>> {
    if in_play_persistent(state, &MUST_ATTACK) {
        return None;
    }
    let mut obliged: Vec<String> = Vec::new();
    for lasting in &state.effects.lasting {
        if lasting.amount.is_some() || lasting.at.starts_with("keywords.") {
            continue;
        }
        let Some(lines) = MUST_ATTACK.lines.get(&lasting.source.card) else {
            continue;
        };
        let node = node(lines, lasting)?;
        let read = node["verb"] == "attack" && node["modality"] == "must";
        let started = lasting.duration != EffectDuration::NextTurn || state.turn > lasting.turn;
        if !read || !started {
            continue;
        }
        if lasting.cards.is_empty() {
            return None; // `ofClass()` : fiche 3.27
        }
        for card in &state.seats[seat].zones.field {
            // `covers()` d'un effet qui nomme ses cartes ; `array_unique` : chaque pièce une fois.
            if lasting.cards.contains(&card.id) && !obliged.contains(&card.id) {
                obliged.push(card.id.clone());
            }
        }
    }

    Some(obliged)
}

/// Une carte du terrain ou du Legends area, d'un siège ou de l'autre, qui imprime l'instruction relevée dans une ligne
/// persistante (`Persistents::active()`) : ce port ne lit pas ces lignes, la réponse est « non portée ».
fn in_play_persistent(state: &GameState, printed: &Printed) -> bool {
    state.seats.iter().any(|seat| {
        let zones = &seat.zones;
        zones
            .field
            .iter()
            .chain(&zones.legends)
            .any(|card| printed.persistent.contains(&card.card))
    })
}

/// `Paths::node($ability, $at)` pour `at` de la forme `effects.N` : la N-ième instruction de la ligne `line`. `None`
/// pour une autre forme ou une ligne introuvable — le PHP la lirait autrement, ou lèverait.
fn node<'a>(lines: &'a [Value], lasting: &LastingEffect) -> Option<&'a Value> {
    let index: usize = lasting.at.strip_prefix("effects.")?.parse().ok()?;
    let line = lines
        .iter()
        .find(|line| line["index"] == lasting.line && !line["ability"].is_null())?;

    line["ability"]["effects"].get(index)
}

/// Relève les cartes de l'export : `cards[*].ast.lines[*]`, la carte gardée quand une de ses lignes porte l'instruction
/// n'importe où, rangée parmi les persistantes quand cette ligne est de genre `persistent`. Un export illisible ne
/// relève rien : il est refusé ailleurs (`CardBook::tracked()`, et le garde `cyberpunk-cards-native-check`).
fn printed(json: &str, verb: &str, modality: &str) -> Printed {
    let mut found = Printed {
        lines: BTreeMap::new(),
        persistent: Vec::new(),
    };
    let document: Value = serde_json::from_str(json).unwrap_or(Value::Null);
    for card in document["cards"].as_array().into_iter().flatten() {
        let (Some(slug), Some(lines)) = (card["printed"]["slug"].as_str(), card["ast"]["lines"].as_array()) else {
            continue;
        };
        let forbidding: Vec<&Value> = lines.iter().filter(|line| prints(line, verb, modality)).collect();
        if forbidding.is_empty() {
            continue;
        }
        if forbidding.iter().any(|line| line["genre"] == "persistent") {
            found.persistent.push(slug.to_owned());
        }
        found.lines.insert(slug.to_owned(), lines.clone());
    }

    found
}

/// Un objet `{"verb": verb, "modality": modality}` quelque part dans cette valeur.
fn prints(value: &Value, verb: &str, modality: &str) -> bool {
    match value {
        Value::Object(map) => {
            (map.get("verb") == Some(&Value::from(verb)) && map.get("modality") == Some(&Value::from(modality)))
                || map.values().any(|inner| prints(inner, verb, modality))
        }
        Value::Array(list) => list.iter().any(|inner| prints(inner, verb, modality)),
        _ => false,
    }
}

#[cfg(test)]
mod tests {
    use super::{MUST_ATTACK, PRINTED};

    #[test]
    fn deux_cartes_du_corpus_interdisent_de_redresser_aucune_par_une_ligne_persistante() {
        assert_eq!(
            PRINTED.lines.keys().map(String::as_str).collect::<Vec<_>>(),
            ["memory-relapse", "pacifica-netrunner"]
        );
        assert!(PRINTED.persistent.is_empty());
    }

    #[test]
    fn deux_cartes_du_corpus_obligent_a_attaquer_aucune_par_une_ligne_persistante() {
        assert_eq!(
            MUST_ATTACK.lines.keys().map(String::as_str).collect::<Vec<_>>(),
            ["evelyn-parker-beautiful-enigma", "mox-inciters"]
        );
        assert!(MUST_ATTACK.persistent.is_empty());
    }
}
