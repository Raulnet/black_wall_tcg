//! Les lecteurs que les pas du tour ne lisent pas encore — relevés UNE fois dans l'export suivi des cartes
//! (`data/cards.json`, le même que celui que lit le PHP), tenus égaux par les tests, chaque rencontre rendant
//! « non porté » en nommant la fiche qui portera la lecture :
//!
//! - [`FIGHT_PERSISTENT_READERS`] : `Gestures::winsFight()` et `PersistentPower::modifiers()` au pas `fight` (3.25),
//!   lus aussi par le pas `steal` pour la power de l'attaquant ;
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

/// Une instruction `have` à `power` dont l'acteur est `this`, classée par sa condition — lue aussi précisément
/// que le PHP la lirait (`PersistentPower::applies()`) :
///
/// - `while_fighting_legend` : « This Unit has +2 power while fighting a Legend » (meredith-stout-stone-cold-corpo) —
///   ne modifie que si l'adversaire est une Legend IMPRIMÉE (`PersistentPower::legend()` lit le type, pas
///   `isUnitIn`) ;
/// - `during_your_turn` : « During your turn… » (royce-psycho-on-the-edge) — ne modifie que pendant le tour de son
///   contrôleur ;
/// - `other` : toute autre forme, prudente — dès que la copie combattante est face visible.
pub(crate) struct PowerSelf {
    pub while_fighting_legend: BTreeSet<String>,
    pub during_your_turn: BTreeSet<String>,
    pub other: BTreeSet<String>,
}

/// Fiche 3.14 : les lecteurs PERSISTANTS qu'un pas `fight` ne lit pas et qui le rendent « non porté » (fiche 3.25) —
/// relevés dans l'export, tenus égaux par les tests :
///
/// - `wins_fight` : une ligne de genre `persistent` portant une instruction `win_fight` — `Gestures::winsFight()`
///   (« This Unit wins all fights against CORPO Units », johnny-silverhand-never-stop-fighting L1), lue dans
///   `Fight::lost()` quand la copie est ELLE-MÊME combattante (`winsFight()` exige `$unit === $active->self()`) ;
///   son déclencheur L0 « this » la fait aussi entendre comme combattante, face visible ou non au terrain ;
/// - `power_self` : voir [`PowerSelf`] — `PersistentPower::modifiers()` ne modifie que CETTE copie (`covers()`
///   exige `$cardId === $active->self()`), lue quand la copie combattante est face visible (`Persistents::active()`
///   l'exige) ;
/// - `power_class` : une instruction `have` à `power` dont l'acteur est une CLASSE (« Friendly ARASAKA Units »,
///   « Other friendly Units ») — elle peut modifier la power de n'importe quel combattant couvert :
///   saburo-arasaka-stubborn-patriarch, saul-bright-stormrider, lues dès qu'une copie face visible est au terrain
///   ou au Legends area.
pub(crate) struct FightPersistentReaders {
    pub wins_fight: BTreeSet<String>,
    pub power_self: PowerSelf,
    pub power_class: BTreeSet<String>,
}

pub(crate) static FIGHT_PERSISTENT_READERS: LazyLock<FightPersistentReaders> =
    LazyLock::new(|| fight_persistent_readers(TRACKED));

fn fight_persistent_readers(json: &str) -> FightPersistentReaders {
    let mut found = FightPersistentReaders {
        wins_fight: BTreeSet::new(),
        power_self: PowerSelf {
            while_fighting_legend: BTreeSet::new(),
            during_your_turn: BTreeSet::new(),
            other: BTreeSet::new(),
        },
        power_class: BTreeSet::new(),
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
            if mentions_verb(line, "win_fight") {
                found.wins_fight.insert(slug.to_owned());
            }
            // L'acteur de l'instruction `have` à `power` : `this` (la copie elle-même) ou une classe.
            for effect in line["ability"]["effects"].as_array().into_iter().flatten() {
                if effect["verb"] != "have" || effect.get("power").is_none() {
                    continue;
                }
                if effect["actor"]["ref"] != "this" {
                    found.power_class.insert(slug.to_owned());
                    continue;
                }
                let legend_object = effect["object"]["types"]
                    .as_array()
                    .is_some_and(|types| types.iter().any(|one| one == "legend"));
                if effect["while"] == "while_fighting" && legend_object {
                    found.power_self.while_fighting_legend.insert(slug.to_owned());
                } else if effect["duration"] == "during_your_turn" {
                    found.power_self.during_your_turn.insert(slug.to_owned());
                } else {
                    found.power_self.other.insert(slug.to_owned());
                }
            }
        }
    }

    found
}

/// Un objet `{"verb": verb}` quelque part dans cette valeur.
fn mentions_verb(value: &Value, verb: &str) -> bool {
    match value {
        Value::Object(map) => {
            map.get("verb") == Some(&Value::from(verb)) || map.values().any(|inner| mentions_verb(inner, verb))
        }
        Value::Array(list) => list.iter().any(|inner| mentions_verb(inner, verb)),
        _ => false,
    }
}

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
pub(super) struct DefeatReplacements {
    /// Remplacement dont la cible est `this` (designates `equipped_card` pour une ligne héritée) : rencontre ssi la
    /// pièce vaincue est le porteur — deadman-transmitter.
    pub this_holder: BTreeSet<String>,
    /// Remplacement dont la cible est une classe (« a friendly Unit ») : rencontre ssi la pièce vaincue est une
    /// Unit du siège du contrôleur — jackie-welles-mama-s-favorite.
    pub friendly_unit: BTreeSet<String>,
}

pub(super) static DEFEAT_REPLACEMENTS: LazyLock<DefeatReplacements> = LazyLock::new(|| defeat_replacements(TRACKED));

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
    use super::{DEFEAT_CANNOT, DEFEAT_REPLACEMENTS, FIGHT_PERSISTENT_READERS};

    #[test]
    fn combattre_se_heurte_aux_lecteurs_persistants_releves() {
        let names = |set: &std::collections::BTreeSet<String>| set.iter().cloned().collect::<Vec<_>>();
        let readers = &*FIGHT_PERSISTENT_READERS;
        assert_eq!(
            names(&readers.wins_fight),
            ["johnny-silverhand-never-stop-fighting".to_owned()]
        );
        assert_eq!(
            names(&readers.power_self.while_fighting_legend),
            ["meredith-stout-stone-cold-corpo".to_owned()]
        );
        assert_eq!(
            names(&readers.power_self.during_your_turn),
            ["royce-psycho-on-the-edge".to_owned()]
        );
        assert!(readers.power_self.other.is_empty());
        assert_eq!(
            names(&readers.power_class),
            [
                "saburo-arasaka-stubborn-patriarch".to_owned(),
                "saul-bright-stormrider".to_owned(),
            ]
        );
    }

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
