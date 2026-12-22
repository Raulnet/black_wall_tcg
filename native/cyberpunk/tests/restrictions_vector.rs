//! Les restrictions (cyberpunk E11/3.27) : le pas `ready` servi par la route `advance` contre le vecteur que le
//! moteur PHP a rendu (`tests/turn/restrictions-vector.json`, écrit par `tests/turn/restrictions-vector.php`) —
//! chaque pas comparé à l'octet. Les branches que le harnais de parité n'atteint pas y sont épinglées : la classe
//! lue des caractéristiques (`ofClass()`), la forme qui nomme ses cartes, la durée `next_turn` (`started()`), une
//! place qui ne résout pas (le PHP rend `null` et ne lit rien) et la durée `during_your_turn`, en vigueur aussitôt.

use engine_core::{EngineRequest, GameEngine, GameRoute, Outcome};
use engine_cyberpunk::CyberpunkEngine;
use engine_cyberpunk::state::CURRENT;
use serde_json::Value;

fn vector() -> Value {
    let path = format!("{}/tests/turn/restrictions-vector.json", env!("CARGO_MANIFEST_DIR"));
    serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap()
}

fn advance(payload: &Value) -> Outcome {
    let body = serde_json::json!({
        "state": { "version": CURRENT, "payload": payload },
        "declared": Value::Null,
    });
    let Value::Object(body) = body else { unreachable!() };
    CyberpunkEngine.handle(&EngineRequest {
        route: GameRoute::Advance,
        body,
    })
}

fn text(outcome: Outcome) -> String {
    let Outcome::Answered(text) = outcome else {
        panic!("{outcome:?}")
    };
    text.as_str().to_owned()
}

#[test]
fn le_pas_ready_sous_une_restriction_est_celui_du_php() {
    let vector = vector();
    let mut served = 0;
    for (name, case) in vector.as_object().unwrap() {
        let payload: Value = serde_json::from_str(case["state"].as_str().unwrap()).unwrap();
        let outcome = advance(&payload);
        assert!(
            !matches!(outcome, Outcome::NotMigrated { .. }),
            "{name} : non porté inattendu ({outcome:?})"
        );
        assert_eq!(text(outcome), case["advance"].as_str().unwrap(), "{name}");
        served += 1;
    }
    // Huit cas écrits à la main, tous servis et comparés à l'octet : la classe qui couvre l'Unit du terrain
    // (`ready-class-kept`), la classe qui ne couvre ni les Legends du Legends area (`ready-class-legends-only`)
    // ni le propre terrain du contrôleur (`ready-class-friendly`), la forme qui nomme (`ready-named-kept`),
    // `next_turn` pas encore en vigueur (`ready-next-turn-unstarted`) puis en vigueur
    // (`ready-next-turn-started`), une place qui ne résout pas, lue `null` comme le PHP (`ready-nested-null`),
    // et `during_your_turn`, en vigueur aussitôt (`ready-during-your-turn`).
    assert_eq!(served, 8);
    assert_eq!(vector.as_object().unwrap().len(), 8);
}

#[test]
fn la_classe_couvre_l_unit_et_pas_sa_legende() {
    // `ready-class-kept` : l'Unit dépensée couverte reste dépensée, `kept` la nomme ; les Legends se redressent.
    let vector = vector();
    let case = &vector["ready-class-kept"];
    let payload: Value = serde_json::from_str(case["state"].as_str().unwrap()).unwrap();
    let after: Value = serde_json::from_str(&text(advance(&payload))).unwrap();
    assert_eq!(after["step"]["revealed"], serde_json::json!({"kept": ["s0-m01"]}));
    let seat = &after["state"]["payload"]["seats"][0]["zones"];
    assert_eq!(seat["field"][0]["state"], serde_json::json!("spent"));
    for legend in seat["legends"].as_array().unwrap() {
        assert_eq!(legend["state"], serde_json::json!("ready"));
    }
    // `ready-class-friendly` : controlled par le siège 0, la classe « rival » ne couvre pas son terrain.
    let case = &vector["ready-class-friendly"];
    let payload: Value = serde_json::from_str(case["state"].as_str().unwrap()).unwrap();
    let after: Value = serde_json::from_str(&text(advance(&payload))).unwrap();
    assert_eq!(after["step"]["revealed"], serde_json::json!([]));
    assert_eq!(
        after["state"]["payload"]["seats"][0]["zones"]["field"][0]["state"],
        serde_json::json!("ready")
    );
}
