//! Les clefs de Cyberpunk TCG dans `native_config.json` (cyberpunk E14/1.3, ADR 0900) : les défauts de la recherche, combien de
//! suites une campagne garde de ses combos (E17/2.3, ADR 0928) et de counters (E17/2.9), et le volume
//! de la mesure de son budget (E15/4.1, ADR 0920), que lit [`crate::budget`] et jamais le service, et celui de l'étude de la
//! recherche (E15/5.1, ADR 0922), que lit la commande PHP qui la joue. Le plafond de fils, à côté d'elles dans la même section, appartient au core.
//!
//! **Le moteur ne les applique pas de lui-même** : une requête porte les réglages de sa recherche et sa limite (`document/engine/http.md`,
//! `search`, `combos.limit`, `combos.countersLimit`), et l'appelant les prend de ce que `GET /health` dit que le service a lu. Une partie se rejoue donc de sa
//! requête, et une campagne des réglages qu'elle a copiés.

use std::num::NonZeroU32;

use engine_core::config::CEILING;
use serde::{Deserialize, Deserializer, Serialize};
use serde_json::{Map, Value};

use crate::search::EXPLORATION;

#[derive(Debug, Default, Deserialize, Serialize)]
#[serde(default, deny_unknown_fields, rename_all = "camelCase")]
struct Settings {
    budget_measure: BudgetMeasure,
    combos: Combos,
    search: Search,
    search_study: SearchStudy,
}

/// Les défauts de la recherche du comportement `mcts`. Un budget est un nombre de parties tirées jusqu'au bout, jamais un temps
/// (ADR 0897). Une clef absente prend le défaut, choisi sur la mesure (ADR 0921) ; `null` écrit est `None` : cette machine n'en
/// donne aucun, et `mcts` est refusé là où il servirait (ADR 0913).
#[derive(Debug, Deserialize, Serialize)]
#[serde(default, deny_unknown_fields, rename_all = "camelCase")]
struct Search {
    /// Le budget d'une décision du plateau.
    playouts: Option<NonZeroU32>,
    /// Celui d'une décision de campagne.
    campaign_playouts: Option<NonZeroU32>,
    /// La constante d'exploration, la même aux deux.
    #[serde(deserialize_with = "exploration")]
    exploration: f64,
}

impl Default for Search {
    fn default() -> Search {
        Search {
            playouts: NonZeroU32::new(1_000),
            campaign_playouts: NonZeroU32::new(200),
            exploration: EXPLORATION,
        }
    }
}

/// Ce qu'une campagne garde de ses combos (`document/engine/combos.md#limite`).
#[derive(Debug, Deserialize, Serialize)]
#[serde(default, deny_unknown_fields, rename_all = "camelCase")]
struct Combos {
    /// Les counters d'une seule carte gardés de même, à part des suites (`document/engine/counters.md#limite`).
    #[serde(deserialize_with = "counters_limit")]
    counters_limit: u32,
    /// Les suites gardées par siège, position et signature adverse, toutes longueurs confondues.
    #[serde(deserialize_with = "limit")]
    limit: u32,
}

impl Default for Combos {
    fn default() -> Combos {
        Combos {
            counters_limit: 100,
            limit: 100,
        }
    }
}

/// La plus grande limite : au-delà, la synthèse d'une campagne contre sept signatures approche la mémoire que PHP a pour la relire
/// (`document/engine/combos.md#plafond`).
const LARGEST_LIMIT: u32 = 200;

/// Combien de parties joue chaque série de [la mesure du budget](crate::budget), sous le budget qu'elle étudie. Zéro : la
/// série n'est pas jouée. Les budgets, eux, sont ceux de l'ADR 0913 et ne se règlent pas ici.
#[derive(Debug, Clone, Copy, Default, PartialEq, Eq, Deserialize, Serialize)]
#[serde(default, deny_unknown_fields, rename_all = "camelCase")]
pub struct BudgetMeasure {
    /// Contre `baseline`.
    pub against_baseline: AgainstBaseline,
    /// Contre `mcts` au budget mesuré juste en dessous.
    pub against_budget_below: AgainstBudgetBelow,
}

#[derive(Debug, Clone, Copy, PartialEq, Eq, Deserialize, Serialize)]
#[serde(default, deny_unknown_fields, rename_all = "camelCase")]
pub struct AgainstBaseline {
    pub playouts50: u32,
    pub playouts200: u32,
    pub playouts1000: u32,
    pub playouts5000: u32,
}

impl Default for AgainstBaseline {
    fn default() -> AgainstBaseline {
        AgainstBaseline {
            playouts50: 360,
            playouts200: 360,
            playouts1000: 90,
            playouts5000: 36,
        }
    }
}

#[derive(Debug, Clone, Copy, PartialEq, Eq, Deserialize, Serialize)]
#[serde(default, deny_unknown_fields, rename_all = "camelCase")]
pub struct AgainstBudgetBelow {
    pub playouts200: u32,
    pub playouts1000: u32,
    pub playouts5000: u32,
}

impl Default for AgainstBudgetBelow {
    fn default() -> AgainstBudgetBelow {
        AgainstBudgetBelow {
            playouts200: 180,
            playouts1000: 90,
            playouts5000: 36,
        }
    }
}

/// Combien de parties l'étude de la recherche joue par paire de listes et par scénario
/// (`src/Plugin/CyberpunkTCG/document/study/search/README.md`). Une graine joue les huit variantes : le nombre est un multiple de
/// huit, ou plus petit que huit, et ce sont alors les premières variantes d'une seule graine.
#[derive(Debug, Deserialize, Serialize)]
#[serde(default, deny_unknown_fields, rename_all = "camelCase")]
struct SearchStudy {
    #[serde(deserialize_with = "games_per_pair")]
    games_per_pair: u32,
}

impl Default for SearchStudy {
    fn default() -> SearchStudy {
        SearchStudy { games_per_pair: 32 }
    }
}

/// Les variantes d'une graine : deux mains gardées ou changées, et qui joue premier (ADR 0900).
const VARIANTS: u32 = 8;

fn games_per_pair<'de, D: Deserializer<'de>>(deserializer: D) -> Result<u32, D::Error> {
    let games = u32::deserialize(deserializer)?;
    if games == 0 || (games > VARIANTS && !games.is_multiple_of(VARIANTS)) {
        return Err(serde::de::Error::custom(format!(
            "« gamesPerPair » vaut {games}, un multiple de {VARIANTS} ou un nombre de 1 à {VARIANTS} est attendu"
        )));
    }

    Ok(games)
}

fn limit<'de, D: Deserializer<'de>>(deserializer: D) -> Result<u32, D::Error> {
    within("limit", u32::deserialize(deserializer)?)
}

fn counters_limit<'de, D: Deserializer<'de>>(deserializer: D) -> Result<u32, D::Error> {
    within("countersLimit", u32::deserialize(deserializer)?)
}

fn within<E: serde::de::Error>(key: &str, limit: u32) -> Result<u32, E> {
    if !(1..=LARGEST_LIMIT).contains(&limit) {
        return Err(E::custom(format!(
            "« combos.{key} » vaut {limit}, un nombre de 1 à {LARGEST_LIMIT} est attendu"
        )));
    }

    Ok(limit)
}

fn exploration<'de, D: Deserializer<'de>>(deserializer: D) -> Result<f64, D::Error> {
    let exploration = f64::deserialize(deserializer)?;
    if exploration < 0.0 {
        return Err(serde::de::Error::custom(format!(
            "« exploration » vaut {exploration}, un nombre d'au moins 0 est attendu"
        )));
    }

    Ok(exploration)
}

/// Ce que la mesure du budget lit d'une section déjà complète : ses volumes et la constante d'exploration.
pub(crate) fn measured(section: &Value) -> Result<(BudgetMeasure, f64), String> {
    let mut section = section.as_object().cloned().unwrap_or_default();
    section.remove(CEILING);
    let settings: Settings = serde_json::from_value(Value::Object(section)).map_err(|error| error.to_string())?;

    Ok((settings.budget_measure, settings.search.exploration))
}

/// Lit la section, complète ce qui manque et refuse ce qui est inconnu ou faux.
pub fn read(section: Map<String, Value>) -> Result<Map<String, Value>, String> {
    let settings: Settings = serde_json::from_value(Value::Object(section)).map_err(|error| error.to_string())?;
    match serde_json::to_value(settings) {
        Ok(Value::Object(complete)) => Ok(complete),
        other => unreachable!("une structure s'écrit en objet JSON : {other:?}"),
    }
}

#[cfg(test)]
mod tests {
    use super::*;

    const MEASURE: &str = r#""budgetMeasure":{"againstBaseline":{"playouts1000":90,"playouts200":360,"playouts50":360,"playouts5000":36},"againstBudgetBelow":{"playouts1000":90,"playouts200":180,"playouts5000":36}}"#;

    const COMBOS: &str = r#""combos":{"countersLimit":100,"limit":100}"#;

    const STUDY: &str = r#""searchStudy":{"gamesPerPair":32}"#;

    fn read_text(text: &str) -> Result<String, String> {
        read(serde_json::from_str(text).unwrap()).map(|section| Value::Object(section).to_string())
    }

    #[test]
    fn un_budget_a_son_defaut_et_null_ecrit_n_en_donne_aucun() {
        let budgets = |campaign: &str, board: &str| {
            Ok(format!(
                r#"{{{MEASURE},{COMBOS},"search":{{"campaignPlayouts":{campaign},"exploration":1.4142135623730951,"playouts":{board}}},{STUDY}}}"#
            ))
        };

        assert_eq!(read_text("{}"), budgets("200", "1000"));
        assert_eq!(read_text(r#"{"search":{}}"#), budgets("200", "1000"));
        assert_eq!(read_text(r#"{"search":{"playouts":null}}"#), budgets("200", "null"));
        assert_eq!(
            read_text(r#"{"search":{"playouts":null,"campaignPlayouts":null}}"#),
            budgets("null", "null")
        );
        assert_eq!(
            read_text(r#"{"search":{"playouts":500,"campaignPlayouts":50,"exploration":0}}"#),
            Ok(format!(
                r#"{{{MEASURE},{COMBOS},"search":{{"campaignPlayouts":50,"exploration":0.0,"playouts":500}},{STUDY}}}"#
            ))
        );
    }

    /// Le volume moyen par défaut (ADR 0920) ; une série se change seule, et zéro la retire.
    #[test]
    fn le_volume_de_la_mesure_se_change_serie_par_serie() {
        let read = read_text(r#"{"budgetMeasure":{"againstBaseline":{"playouts5000":0}}}"#).unwrap();

        assert!(read.starts_with(&format!(
            "{{{}",
            MEASURE.replace(r#""playouts5000":36},"againstB"#, r#""playouts5000":0},"againstB"#)
        )));
    }

    /// Cent par défaut, deux cents au plus (cyberpunk E17/2.3, 2.9) ; aucun `null` : une campagne a toujours ses limites, et l'une se
    /// règle sans l'autre.
    #[test]
    fn les_limites_des_combos_vont_de_un_a_leur_plafond() {
        for limit in [1, 100, 200] {
            for (key, complete) in [
                (
                    "limit",
                    format!(r#""combos":{{"countersLimit":100,"limit":{limit}}},"search""#),
                ),
                (
                    "countersLimit",
                    format!(r#""combos":{{"countersLimit":{limit},"limit":100}},"search""#),
                ),
            ] {
                let read = read_text(&format!(r#"{{"combos":{{"{key}":{limit}}}}}"#)).unwrap();
                assert!(read.contains(&complete), "{read}");
            }
        }
        assert!(read_text(r#"{"combos":{}}"#).unwrap().contains(COMBOS));
        for (key, limit) in [
            ("limit", 0),
            ("limit", 201),
            ("countersLimit", 0),
            ("countersLimit", 201),
        ] {
            let refused = read_text(&format!(r#"{{"combos":{{"{key}":{limit}}}}}"#)).unwrap_err();
            assert_eq!(
                refused,
                format!("« combos.{key} » vaut {limit}, un nombre de 1 à 200 est attendu")
            );
        }
    }

    /// Trente-deux parties par paire par défaut (ADR 0922) ; en dessous de huit, une seule graine n'a pas toutes ses variantes.
    #[test]
    fn le_volume_de_l_etude_est_un_multiple_de_huit_ou_moins_de_huit() {
        for games in [1, 7, 8, 16, 32, 64] {
            let read = read_text(&format!(r#"{{"searchStudy":{{"gamesPerPair":{games}}}}}"#)).unwrap();
            assert!(
                read.ends_with(&format!(r#""searchStudy":{{"gamesPerPair":{games}}}}}"#)),
                "{read}"
            );
        }
        for games in [0, 9, 12, 33] {
            let refused = read_text(&format!(r#"{{"searchStudy":{{"gamesPerPair":{games}}}}}"#)).unwrap_err();
            assert!(refused.contains(&format!("vaut {games},")), "{refused}");
        }
    }

    #[test]
    fn une_clef_inconnue_ou_un_budget_faux_est_refuse() {
        for (text, named) in [
            (r#"{"serach":{}}"#, "serach"),
            (r#"{"search":{"seconds":5}}"#, "seconds"),
            (r#"{"search":{"playouts":0}}"#, "zero"),
            (r#"{"search":{"playouts":"500"}}"#, "500"),
            (r#"{"search":{"campaignPlayouts":0}}"#, "zero"),
            (r#"{"search":{"exploration":-1}}"#, "-1"),
            (r#"{"search":{"exploration":null}}"#, "null"),
            (r#"{"search":500}"#, "500"),
            (
                r#"{"budgetMeasure":{"againstBaseline":{"playouts300":4}}}"#,
                "playouts300",
            ),
            (r#"{"budgetMeasure":{"againstBaseline":{"playouts50":-1}}}"#, "-1"),
            (
                r#"{"budgetMeasure":{"againstBudgetBelow":{"playouts50":4}}}"#,
                "playouts50",
            ),
            (r#"{"combos":{"limit":null}}"#, "null"),
            (r#"{"combos":{"countersLimit":null}}"#, "null"),
            (r#"{"combos":{"kept":100}}"#, "kept"),
            (r#"{"searchStudy":{"seeds":4}}"#, "seeds"),
        ] {
            let refused = read_text(text).unwrap_err();
            assert!(refused.contains(named), "{text} : {refused}");
        }
    }

    /// Ce que le service écrit de la constante se relit au même nombre : sinon une campagne rejouée chercherait autrement.
    #[test]
    fn la_constante_par_defaut_se_relit_a_l_octet() {
        let read = serde_json::from_str::<f64>("1.4142135623730951").unwrap();

        assert_eq!(read.to_bits(), EXPLORATION.to_bits());
    }
}
