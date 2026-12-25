//! Les clefs de Cyberpunk TCG dans `native_config.json` (cyberpunk E14/1.3, ADR 0900) : les défauts de la recherche. Le
//! plafond de fils, à côté d'elles dans la même section, appartient au core.
//!
//! **Rien ne les applique encore** : le siège qui cherche est d'E15. Le fichier leur donne leur place et leur forme.

use std::num::NonZeroU32;

use serde::{Deserialize, Serialize};
use serde_json::{Map, Value};

#[derive(Debug, Default, Deserialize, Serialize)]
#[serde(default, deny_unknown_fields, rename_all = "camelCase")]
struct Settings {
    search: Search,
}

/// Les défauts de la recherche.
#[derive(Debug, Default, Deserialize, Serialize)]
#[serde(default, deny_unknown_fields, rename_all = "camelCase")]
struct Search {
    /// Le budget d'une décision, en parties tirées jusqu'au bout — jamais un temps (ADR 0897). `None` : aucune valeur
    /// n'est retenue, faute de mesure.
    playouts: Option<NonZeroU32>,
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
        let unset = Ok(r#"{"search":{"playouts":null}}"#.to_owned());

        assert_eq!(read_text("{}"), unset);
        assert_eq!(read_text(r#"{"search":{}}"#), unset);
        assert_eq!(read_text(r#"{"search":{"playouts":null}}"#), unset);
        assert_eq!(
            read_text(r#"{"search":{"playouts":500}}"#),
            Ok(r#"{"search":{"playouts":500}}"#.to_owned())
        );
    }

    #[test]
    fn une_clef_inconnue_ou_un_budget_faux_est_refuse() {
        for (text, named) in [
            (r#"{"serach":{}}"#, "serach"),
            (r#"{"search":{"seconds":5}}"#, "seconds"),
            (r#"{"search":{"playouts":0}}"#, "zero"),
            (r#"{"search":{"playouts":"500"}}"#, "500"),
            (r#"{"search":500}"#, "500"),
        ] {
            let refused = read_text(text).unwrap_err();
            assert!(refused.contains(named), "{text} : {refused}");
        }
    }
}
