//! L'activation d'un effet (cyberpunk E11/3.28) : `activate` à la demande `main_phase` et `react_activate` à la
//! demande `react`, contre le vecteur que le moteur PHP a rendu (`tests/activate-vector.json`, écrit par
//! `tests/activate-vector.php`) — chaque refus servis (`422`, sa règle et son message), chaque activation acceptée
//! (`200` : le fait, `paid`, `skipped`, l'état ouvert à l'octet), et l'offre de `react` quand une ligne {Quick}
//! activée y a sa place. Le contrôle de validité lit les cibles par la fiche 3.20 (`EffectOffer::possible()`,
//! réutilisé) : le refus 10.20.1 quand aucune instruction seule ne trouve de pièce, l'acceptation quand une en
//! trouve ; le cas `kerry-controlled-not-owned` épingle la lecture contrôleur/propriétaire (la zone contrôlée,
//! jamais le propriétaire).
//!
//! Depuis la fiche 4.1, l'offre de la demande `main_phase` EST servie : chaque cas compare son offre à l'octet,
//! comme ceux de `react`.

use engine_core::{EngineRequest, GameEngine, GameRoute, Outcome, Refusal};
use engine_cyberpunk::CyberpunkEngine;
use engine_cyberpunk::state::CURRENT;
use serde_json::{Value, json};

fn vector() -> Value {
    let path = format!("{}/tests/activate-vector.json", env!("CARGO_MANIFEST_DIR"));
    serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap()
}

fn handle(route: GameRoute, payload: &Value, extra: Value) -> Outcome {
    // `legal-actions` ne lit que l'état ; `answer` lit aussi la déclaration.
    let mut body = json!({ "state": { "version": CURRENT, "payload": payload } });
    if route != GameRoute::LegalActions {
        body.as_object_mut().unwrap().insert("declared".to_owned(), Value::Null);
    }
    if let Value::Object(more) = extra {
        body.as_object_mut().unwrap().extend(more);
    }
    let Value::Object(body) = body else { unreachable!() };
    CyberpunkEngine.handle(&EngineRequest { route, body })
}

fn answer(payload: &Value, seat: i64, action: &str) -> Outcome {
    handle(GameRoute::Answer, payload, json!({"seat": seat, "action": action}))
}

fn offer(payload: &Value) -> Outcome {
    handle(GameRoute::LegalActions, payload, json!({}))
}

fn text(outcome: Outcome) -> String {
    let Outcome::Answered(text) = outcome else {
        panic!("{outcome:?}")
    };
    text.as_str().to_owned()
}

#[test]
fn les_refus_et_les_activations_sont_ceux_du_php() {
    let vector = vector();
    let (mut offers, mut refused, mut served) = (0, 0, 0);
    for (name, case) in vector.as_object().unwrap() {
        let payload: Value = serde_json::from_str(case["state"].as_str().unwrap()).unwrap();
        assert_eq!(
            text(offer(&payload)),
            case["offer"].as_str().unwrap(),
            "{name}, l'offre"
        );
        offers += 1;
        for expected in case["answers"].as_array().unwrap() {
            let seat = expected["seat"].as_i64().unwrap();
            let action = expected["action"].as_str().unwrap();
            let outcome = answer(&payload, seat, action);
            if let Some(result) = expected["result"].as_str() {
                assert_eq!(text(outcome), result, "{name}, {action}");
                served += 1;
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
    // 28 offres comparées à l'octet — les 8 de `react` dont celles qui offrent ou refusent `react_activate`, et les
    // 20 de `main_phase` servies depuis la fiche 4.1 — ; 21 refus servis — dont les 10.20.1
    // du contrôle de validité lisant les cibles et les deux refus génériques de désignation non canonique (`l00`,
    // review 3.28) —, 13 activations acceptées comparées à l'octet.
    assert_eq!(offers, 28);
    assert_eq!((refused, served), (21, 13));
}
