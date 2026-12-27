//! Les clefs de Cyberpunk TCG dans `native_config.json` (cyberpunk E14/1.3, ADR 0900) : les défauts de la recherche. Le
//! plafond de fils, à côté d'elles dans la même section, appartient au core.
//!
//! **Le moteur ne les applique pas de lui-même** : une requête porte les réglages de sa recherche (`document/engine/http.md`,
//! `search`), et l'appelant les prend de ce que `GET /health` dit que le service a lu. Une partie se rejoue donc de sa
//! requête, et une campagne des réglages qu'elle a copiés.

use std::num::NonZeroU32;

use serde::{Deserialize, Deserializer, Serialize};
use serde_json::{Map, Value};

use crate::search::EXPLORATION;

#[derive(Debug, Default, Deserialize, Serialize)]
#[serde(default, deny_unknown_fields, rename_all = "camelCase")]
struct Settings {
    search: Search,
}

/// Les défauts de la recherche du comportement `mcts`. Un budget est un nombre de parties tirées jusqu'au bout, jamais un temps
/// (ADR 0897) ; `None` : aucune valeur n'est retenue, faute de mesure, et `mcts` est refusé là où il servirait (ADR 0913).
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
            playouts: None,
            campaign_playouts: None,
            exploration: EXPLORATION,
        }
    }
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

    fn read_text(text: &str) -> Result<String, String> {
        read(serde_json::from_str(text).unwrap()).map(|section| Value::Object(section).to_string())
    }

    #[test]
    fn le_budget_se_lit_et_son_absence_est_une_reponse() {
        let unset =
            Ok(r#"{"search":{"campaignPlayouts":null,"exploration":1.4142135623730951,"playouts":null}}"#.to_owned());

        assert_eq!(read_text("{}"), unset);
        assert_eq!(read_text(r#"{"search":{}}"#), unset);
        assert_eq!(read_text(r#"{"search":{"playouts":null}}"#), unset);
        assert_eq!(
            read_text(r#"{"search":{"playouts":500,"campaignPlayouts":50,"exploration":0}}"#),
            Ok(r#"{"search":{"campaignPlayouts":50,"exploration":0.0,"playouts":500}}"#.to_owned())
        );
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
