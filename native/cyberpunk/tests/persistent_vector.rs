//! Les effets persistants (cyberpunk E11/3.25) : les branches que le harnais de parité ne rencontre pas — occurrence
//! nulle, aveu nommé — prouvées par le vecteur déclaré que le moteur PHP a rendu
//! (`tests/persistent-vector.json`, écrit par `tests/persistent-vector.php`), comparées à l'octet : le pas `fight`
//! sous `Gestures::winsFight()` (attaquant puis défenseur) et sous le « for each » de `PersistentPower::modifiers()`,
//! les réponses `go_solo` sous le péage et le minimum de `Persistents::useCost()`, l'attaque sous `Persistents::had()`
//! condition tenue, le `play_program` sous le coût fixé de `ProgramCost::of()` condition tenue. Chaque cas
//! discrimine : casser la lecture change le rendu.

use engine_core::{EngineRequest, GameEngine, GameRoute, Outcome, Refusal};
use engine_cyberpunk::CyberpunkEngine;
use engine_cyberpunk::state::CURRENT;
use serde_json::{Value, json};

fn vector() -> Value {
    let path = format!("{}/tests/persistent-vector.json", env!("CARGO_MANIFEST_DIR"));
    serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap()
}

fn handle(route: GameRoute, payload: &Value, extra: Value) -> Outcome {
    let mut body = json!({
        "state": { "version": CURRENT, "payload": payload },
        "declared": Value::Null,
    });
    if let Value::Object(more) = extra {
        body.as_object_mut().unwrap().extend(more);
    }
    let Value::Object(body) = body else { unreachable!() };
    CyberpunkEngine.handle(&EngineRequest { route, body })
}

fn advance(payload: &Value) -> Outcome {
    handle(GameRoute::Advance, payload, json!({}))
}

fn answer(payload: &Value, seat: i64, action: &str) -> Outcome {
    handle(GameRoute::Answer, payload, json!({"seat": seat, "action": action}))
}

fn text(outcome: Outcome) -> String {
    let Outcome::Answered(text) = outcome else {
        panic!("{outcome:?}")
    };
    text.as_str().to_owned()
}

#[test]
fn les_branches_a_occurrence_nulle_sont_celles_du_php() {
    let vector = vector();
    let (mut advances, mut accepted, mut refused) = (0, 0, 0);
    for (name, case) in vector.as_object().unwrap() {
        let payload: Value = serde_json::from_str(case["state"].as_str().unwrap()).unwrap();
        if let Some(expected) = case["advance"].as_str() {
            assert_eq!(text(advance(&payload)), expected, "{name}");
            advances += 1;
            continue;
        }
        for expected in case["answers"].as_array().unwrap() {
            let seat = expected["seat"].as_i64().unwrap();
            let action = expected["action"].as_str().unwrap();
            let outcome = answer(&payload, seat, action);
            if let Some(result) = expected["result"].as_str() {
                assert_eq!(text(outcome), result, "{name}, {action}");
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
    // Sept cas, tous servis et comparés à l'octet : trois pas `fight` (winsFight() attaquant et défenseur, le
    // « for each » des Gears) et quatre réponses (le péage et le minimum de useCost(), had() condition tenue, le
    // coût fixé de ProgramCost::of() condition tenue) — tous acceptés, aucun refus.
    assert_eq!((advances, accepted, refused), (3, 4, 0));
}

#[test]
fn wins_fight_fait_gagner_a_powers_egalees() {
    // `johnny-corpo` : 8 contre 8, seul le défenseur perd — sans winsFight(), powers égales font perdre les deux.
    let vector = vector();
    let payload: Value = serde_json::from_str(vector["johnny-corpo"]["state"].as_str().unwrap()).unwrap();
    let after: Value = serde_json::from_str(&text(advance(&payload))).unwrap();
    let revealed = &after["step"]["revealed"];
    assert_eq!(revealed["powers"], json!({"attacker": 8, "defender": 8}));
    assert_eq!(revealed["losers"], json!(["s1-m90"]));

    // `johnny-defender` : le même 8 contre 8, seul l'attaquant perd — winsFight() lu pour le défenseur.
    let payload: Value = serde_json::from_str(vector["johnny-defender"]["state"].as_str().unwrap()).unwrap();
    let after: Value = serde_json::from_str(&text(advance(&payload))).unwrap();
    assert_eq!(after["step"]["revealed"]["losers"], json!(["s0-m90"]));
}

#[test]
fn le_for_each_des_gears_et_le_cout_fixe_changent_le_rendu() {
    // `royce-gears` : 6 imprimés + 1 + 1 des Gears + 2 par Gear (le « for each ») = 12 contre 8 ; sans lui, 8
    // contre 8 font perdre les deux.
    let vector = vector();
    let payload: Value = serde_json::from_str(vector["royce-gears"]["state"].as_str().unwrap()).unwrap();
    let after: Value = serde_json::from_str(&text(advance(&payload))).unwrap();
    assert_eq!(
        after["step"]["revealed"]["powers"],
        json!({"attacker": 12, "defender": 8})
    );

    // `we-gotta-live` : le coût fixé à 3 (condition tenue) payé de trois Eddies — sans la lecture, 5 $> 3 payable
    // et la réponse est refusée.
    let payload: Value = serde_json::from_str(vector["we-gotta-live"]["state"].as_str().unwrap()).unwrap();
    let Outcome::Answered(text) = answer(&payload, 0, "play_program:s0-m60") else {
        panic!("le play_program n'est pas servi")
    };
    let result: Value = serde_json::from_str(text.as_str()).unwrap();
    assert_eq!(result["paid"].as_array().unwrap().len(), 3);
}
