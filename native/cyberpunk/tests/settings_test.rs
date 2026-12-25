//! Ce que l'API d'admin écrit dans `native_config.json`, le service le lit : les mêmes cas passent ici par la lecture du
//! service, et par le schéma du plugin côté PHP (`CyberpunkMachineSettingsTest`, cyberpunk E14/4.1). L'API ne refuse de
//! plus que lui que les sections incomplètes.

use engine_core::Registry;
use engine_core::config::Config;
use engine_cyberpunk::CyberpunkEngine;
use serde_json::{Value, json};

#[test]
fn chaque_cas_se_lit_ou_se_refuse_comme_il_le_dit() {
    let mut registry = Registry::new();
    registry.register(Box::new(CyberpunkEngine)).unwrap();
    let cases: Vec<Value> = serde_json::from_str(include_str!("settings-cases.json")).unwrap();

    for case in cases {
        let file = json!({"cyberpunk_tcg": case["section"]});
        let read = Config::parse(&file.to_string(), &registry);
        assert_eq!(Value::Bool(read.is_ok()), case["service"], "{file}");
        if case["api"] == true {
            assert_eq!(read.unwrap().sections(), file);
        }
    }
}
