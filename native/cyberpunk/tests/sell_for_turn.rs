//! Vendre une carte (cyberpunk E11/3.6) : la réponse `sell_for_turn` à la demande `main_phase`, servie par la route
//! `answer`, contre le vecteur que le moteur PHP a rendu (`tests/turn/sell-vector.json`, écrit par
//! `tests/turn/sell-vector.php`) — chaque refus (`422`, sa règle et son message, dans l'ordre de `SellRules`) et chaque
//! vente acceptée (`200`, à l'octet). Puis ce que la vente laisse : la demande toujours ouverte, et la fin du tour qui
//! retourne la carte vendue (fiche 3.5).

use engine_core::{EngineRequest, GameEngine, GameRoute, Outcome, Refusal};
use engine_cyberpunk::CyberpunkEngine;
use engine_cyberpunk::state::CURRENT;
use serde_json::{Value, json};

fn vector() -> Value {
    let path = format!("{}/tests/turn/sell-vector.json", env!("CARGO_MANIFEST_DIR"));
    serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap()
}

fn answer(payload: &Value, seat: i64, action: &str) -> Outcome {
    let body = json!({
        "state": { "version": CURRENT, "payload": payload },
        "declared": null,
        "seat": seat,
        "action": action
    });
    let Value::Object(body) = body else { unreachable!() };
    CyberpunkEngine.handle(&EngineRequest {
        route: GameRoute::Answer,
        body,
    })
}

/// `legal-actions` sur l'état : l'offre de la demande ouverte (fiche 4.1), comparée à l'octet au vecteur.
fn offer(payload: &Value) -> Outcome {
    let body = json!({ "state": { "version": CURRENT, "payload": payload } });
    let Value::Object(body) = body else { unreachable!() };
    CyberpunkEngine.handle(&EngineRequest {
        route: GameRoute::LegalActions,
        body,
    })
}

fn state_of(case: &Value) -> Value {
    serde_json::from_str(case["state"].as_str().unwrap()).unwrap()
}

#[test]
fn les_refus_et_les_ventes_sont_ceux_du_php() {
    let mut accepted = 0;
    let mut refused = 0;
    for (name, case) in vector().as_object().unwrap() {
        let payload = state_of(case);
        // Fiche 4.1 : l'offre de la demande ouverte, rendue par le PHP, comparée à l'octet.
        match offer(&payload) {
            Outcome::Answered(text) => {
                assert_eq!(text.as_str(), case["offer"].as_str().unwrap(), "{name}, l'offre")
            }
            other => panic!("{name}, l'offre : {other:?}"),
        }

        for expected in case["answers"].as_array().unwrap() {
            let seat = expected["seat"].as_i64().unwrap();
            let action = expected["action"].as_str().unwrap();
            let outcome = answer(&payload, seat, action);
            if let Some(result) = expected["result"].as_str() {
                let Outcome::Answered(text) = outcome else {
                    panic!("{name}, {action} : {outcome:?}")
                };
                assert_eq!(text.as_str(), result, "{name}, {action}");
                accepted += 1;
                continue;
            }
            let refusal = &expected["refusal"];
            assert_eq!(
                outcome,
                Outcome::Refused(Refusal {
                    code: "action_refused".to_owned(),
                    rule: refusal["rule"].as_str().map(str::to_owned),
                    message: refusal["message"].as_str().unwrap().to_owned(),
                }),
                "{name}, {action}"
            );
            refused += 1;
        }
    }
    // Le vecteur porte les quatre refus de `SellRules` et ceux de la demande, et deux ventes acceptées.
    assert_eq!((accepted, refused), (2, 13));
}

#[test]
fn la_carte_vendue_entre_derniere_a_l_eddies_area_face_visible_et_prete() {
    let payload = state_of(&vector()["nothing-sold"]);
    let Outcome::Answered(text) = answer(&payload, 0, "sell_for_turn:s0-m19") else {
        panic!("la vente n'est pas servie")
    };
    let result: Value = serde_json::from_str(text.as_str()).unwrap();
    assert_eq!(result["paid"], json!([]));
    assert_eq!(result["skipped"], json!([]));

    let after = &result["state"]["payload"];
    let seat = &after["seats"][0];
    let eddies = seat["zones"]["eddies"].as_array().unwrap();
    assert_eq!(eddies.len(), 2);
    assert_eq!(eddies[1]["id"], "s0-m19");
    assert_eq!(eddies[1]["faceUp"], true);
    assert_eq!(eddies[1]["state"], "ready");
    assert_eq!(seat["soldThisTurn"], "s0-m19");
    assert!(
        seat["zones"]["hand"]
            .as_array()
            .unwrap()
            .iter()
            .all(|card| card["id"] != "s0-m19")
    );
    // La demande `main_phase` reste ouverte, telle quelle ; et une seconde vente est refusée (8.11.1).
    assert_eq!(after["request"], payload["request"]);
    assert!(matches!(
        answer(after, 0, "sell_for_turn:s0-m34"),
        Outcome::Refused(Refusal { rule: Some(ref rule), .. }) if rule == "8.11.1"
    ));
}
