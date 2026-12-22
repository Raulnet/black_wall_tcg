//! Les lecteurs que les pas du tour ne lisent pas encore — relevés UNE fois dans l'export suivi des cartes
//! (`data/cards.json`, le même que celui que lit le PHP), tenus égaux par les tests, chaque rencontre rendant
//! « non porté » en nommant la fiche qui portera la lecture :
//!
//! - [`DEFEAT_CANNOT`] : `Restrictions::forbids('defeat', …)` dans `AttackReading::defeatedInFight()` (3.27) ;
//! - [`DEFEAT_REPLACEMENTS`] : `Replacements::met()` rencontrant une défaite (3.26).
//!
//! Ce que ces fiches reconnaissaient sans l'exécuter — un déclencheur écrit en mots entendu, une marque
//! `first_time_each_turn`, une condition qui regarde en arrière, un déclencheur créé (`Awaited`) — est désormais
//! EXÉCUTÉ par la fiche 3.29 ([`crate::effect::event`], [`super::triggering`]) : les anciens gardes `may_hear_*`
//! sont morts et ont été retirés.

use std::collections::BTreeSet;
use std::sync::LazyLock;

use serde_json::Value;

use crate::cards::TRACKED;

/// Fiche 3.14 : les cartes qui impriment une instruction `defeat` / `cannot` — les seules sources d'une interdiction
/// de défaite en combat (`Restrictions::forbids('defeat', …)`, lu par `AttackReading::defeatedInFight()`) : une ligne
/// persistante en jeu, ou un effet à durée de telle source, que ce port ne lit pas (fiche 3.27) — le nœud se relit
/// dans le CardAst à `line`/`at`, et les formes du corpus (une option, un nœud borné `effects.N.effects.M`) ne sont
/// pas de la forme `effects.N` que [`super::restrictions`] sait lire. Relevant aussi les lignes persistantes (aucune
/// aujourd'hui), tenues égales à l'export par les tests.
pub(super) struct DefeatCannot {
    pub sources: BTreeSet<String>,
    pub persistent: BTreeSet<String>,
}

pub(super) static DEFEAT_CANNOT: LazyLock<DefeatCannot> = LazyLock::new(|| defeat_cannot(TRACKED));

fn defeat_cannot(json: &str) -> DefeatCannot {
    let mut found = DefeatCannot {
        sources: BTreeSet::new(),
        persistent: BTreeSet::new(),
    };
    let document: Value = serde_json::from_str(json).unwrap_or(Value::Null);
    for card in document["cards"].as_array().into_iter().flatten() {
        let Some(slug) = card["printed"]["slug"].as_str() else {
            continue;
        };
        for line in card["ast"]["lines"].as_array().into_iter().flatten() {
            if !mentions_modality(line, "defeat", "cannot") {
                continue;
            }
            found.sources.insert(slug.to_owned());
            if line["genre"] == "persistent" {
                found.persistent.insert(slug.to_owned());
            }
        }
    }

    found
}

/// Un objet `{"verb": verb, "modality": modality}` quelque part dans cette valeur.
fn mentions_modality(value: &Value, verb: &str, modality: &str) -> bool {
    match value {
        Value::Object(map) => {
            (map.get("verb") == Some(&Value::from(verb)) && map.get("modality") == Some(&Value::from(modality)))
                || map.values().any(|inner| mentions_modality(inner, verb, modality))
        }
        Value::Array(list) => list.iter().any(|inner| mentions_modality(inner, verb, modality)),
        _ => false,
    }
}

/// Fiche 3.14 : les cartes qui impriment un remplacement rencontrant une défaite (`Replacements::met()`) — relevées
/// par leur ligne de genre `replacement` dont l'événement (`ReplacementForms::event()`) porte le verbe `defeat` :
/// deadman-transmitter (obligatoire, héritée du porteur) et jackie-welles-mama-s-favorite (optionnelle). Le port ne
/// lit pas ces lignes : toute rencontre possible rend « non porté » (fiche 3.26).
pub(crate) struct DefeatReplacements {
    /// Remplacement dont la cible est `this` (designates `equipped_card` pour une ligne héritée) : rencontre ssi la
    /// pièce vaincue est le porteur — deadman-transmitter.
    pub this_holder: BTreeSet<String>,
    /// Remplacement dont la cible est une classe (« a friendly Unit ») : rencontre ssi la pièce vaincue est une
    /// Unit du siège du contrôleur — jackie-welles-mama-s-favorite.
    pub friendly_unit: BTreeSet<String>,
}

pub(crate) static DEFEAT_REPLACEMENTS: LazyLock<DefeatReplacements> = LazyLock::new(|| defeat_replacements(TRACKED));

fn defeat_replacements(json: &str) -> DefeatReplacements {
    let mut found = DefeatReplacements {
        this_holder: BTreeSet::new(),
        friendly_unit: BTreeSet::new(),
    };
    let document: Value = serde_json::from_str(json).unwrap_or(Value::Null);
    for card in document["cards"].as_array().into_iter().flatten() {
        let Some(slug) = card["printed"]["slug"].as_str() else {
            continue;
        };
        for line in card["ast"]["lines"].as_array().into_iter().flatten() {
            if line["genre"] != "replacement" {
                continue;
            }
            // `ReplacementForms::event()` : sans déclencheur, la condition de la PREMIÈRE instruction.
            let event = &line["ability"]["effects"][0]["condition"]["event"];
            let verbs: Vec<&str> = event["verbs"]
                .as_array()
                .into_iter()
                .flatten()
                .filter_map(Value::as_str)
                .collect();
            if !verbs.contains(&"defeat") || event["would"] != true {
                continue;
            }
            let target = &event["target"];
            if target["ref"] == "this" {
                found.this_holder.insert(slug.to_owned());
            } else if target["allegiance"] == "friendly" {
                found.friendly_unit.insert(slug.to_owned());
            }
        }
    }

    found
}

#[cfg(test)]
mod tests {
    use super::{DEFEAT_CANNOT, DEFEAT_REPLACEMENTS};

    #[test]
    fn défaite_en_combat_se_heurte_aux_interdictions_et_remplacements_releves() {
        let names = |set: &std::collections::BTreeSet<String>| set.iter().cloned().collect::<Vec<_>>();
        let cannot = &*DEFEAT_CANNOT;
        assert_eq!(
            names(&cannot.sources),
            ["muamar-reyes-el-capita-n".to_owned(), "reboot-optics".to_owned()]
        );
        assert!(cannot.persistent.is_empty());
        let replacements = &*DEFEAT_REPLACEMENTS;
        assert_eq!(names(&replacements.this_holder), ["deadman-transmitter".to_owned()]);
        assert_eq!(
            names(&replacements.friendly_unit),
            ["jackie-welles-mama-s-favorite".to_owned()]
        );
    }
}
