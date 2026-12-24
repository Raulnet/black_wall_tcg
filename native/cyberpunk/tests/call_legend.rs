//! Appeler une Legend (cyberpunk E11/3.10) : la réponse `call_legend` à la demande `main_phase`, servie par la route
//! `answer`, contre le vecteur que le moteur PHP a rendu (`tests/turn/call-vector.json`, écrit par
//! `tests/turn/call-vector.php`) — chaque refus (`422`, sa règle et son message, dans l'ordre de `CallRules`), chaque
//! appel accepté (`200`, à l'octet) — le {Call} et la Legend dépensée entendue sont exécutés depuis la fiche 3.29 —,
//! et depuis la fiche 3.25 l'appel gratuit que Panam Palmer permet (`Gestures::callCost()` lu), comparé à l'octet.

use engine_core::{EngineRequest, GameEngine, GameRoute, Outcome, Refusal};
use engine_cyberpunk::CyberpunkEngine;
use engine_cyberpunk::state::CURRENT;
use serde_json::{Value, json};

fn vector() -> Value {
    let path = format!("{}/tests/turn/call-vector.json", env!("CARGO_MANIFEST_DIR"));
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
fn les_refus_et_les_appels_sont_ceux_du_php() {
    let (mut accepted, mut refused) = (0, 0);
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
    // Les refus de `CallRules` et ceux de la demande ; sept appels servis — dont, depuis la fiche 3.29, le {Call}
    // de la Legend appelée et la Legend dépensée qu'un Gear equipped entend, et depuis la fiche 3.25 l'appel
    // gratuit de Panam Palmer (cas `panam`, payé de rien), comparés à l'octet.
    assert_eq!((accepted, refused), (7, 17));
}

#[test]
fn la_legend_appelee_se_retourne_et_peut_payer_son_propre_appel() {
    let payload = state_of(&vector()["self-paid"]);
    let Outcome::Answered(text) = answer(&payload, 0, "call_legend:s0-l1") else {
        panic!("l'appel n'est pas servi")
    };
    let result: Value = serde_json::from_str(text.as_str()).unwrap();
    assert_eq!(result["paid"], json!(["s0-l1"]));
    assert_eq!(result["skipped"], json!([]));

    let after = &result["state"]["payload"];
    let seat = &after["seats"][0];
    let hanako = &seat["zones"]["legends"][0];
    assert_eq!(hanako["id"], "s0-l1");
    assert_eq!(hanako["faceUp"], true);
    assert_eq!(hanako["state"], "spent");
    assert_eq!(seat["calledThisTurn"], "s0-l1");
    // La demande `main_phase` reste ouverte, telle quelle ; un second appel est refusé (11.14.2).
    assert_eq!(after["request"], payload["request"]);
    assert!(matches!(
        answer(after, 0, "call_legend:s0-l2"),
        Outcome::Refused(Refusal { rule: Some(ref rule), .. }) if rule == "11.14.2"
    ));
}
