//! Jouer une Unit (cyberpunk E11/3.7) : la réponse `play_unit` à la demande `main_phase`, servie par la route `answer`,
//! contre le vecteur que le moteur PHP a rendu (`tests/turn/play-unit-vector.json`, écrit par
//! `tests/turn/play-unit-vector.php`) — chaque refus (`422`, sa règle et son message) et chaque résultat accepté
//! (`200` : le fait, `paid`, `skipped`, l'état), à l'octet. Puis ce que ce port reconnaît sans l'exécuter et rend
//! `501` : le `{Play}` d'une Unit, un coût qu'une ligne changerait, un évènement `play` ou `spend` qu'une carte
//! entendrait.

use engine_core::{EngineRequest, GameEngine, GameRoute, Outcome, Refusal};
use engine_cyberpunk::CyberpunkEngine;
use engine_cyberpunk::state::CURRENT;
use serde_json::{Value, json};

fn vector() -> Value {
    let path = format!("{}/tests/turn/play-unit-vector.json", env!("CARGO_MANIFEST_DIR"));
    serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap()
}

fn answer(payload: &Value, seat: i64, action: &str) -> Outcome {
    let body = json!({
        "state": { "version": CURRENT, "payload": payload },
        "declared": Value::Null,
        "seat": seat,
        "action": action,
    });
    let Value::Object(body) = body else { unreachable!() };
    CyberpunkEngine.handle(&EngineRequest {
        route: GameRoute::Answer,
        body,
    })
}

fn not_migrated(outcome: &Outcome) -> bool {
    matches!(outcome, Outcome::NotMigrated { .. })
}

/// L'état `main` du vecteur : le tour 3 du siège 0, deux Eddies prêtes et la Legend face cachée `s0-l3` prête.
fn main_state() -> Value {
    serde_json::from_str(vector()["main"]["state"].as_str().unwrap()).unwrap()
}

/// Une carte de la partie, écrite comme l'état l'écrit.
fn card(id: &str, slug: &str, owner: i64, ready: bool) -> Value {
    json!({
        "id": id, "card": slug, "owner": owner, "faceUp": false,
        "state": if ready { json!("ready") } else { Value::Null },
        "lag": false, "equippedTo": Value::Null
    })
}

#[test]
fn les_refus_et_les_unites_jouees_sont_ceux_du_php() {
    for (name, case) in vector().as_object().unwrap() {
        let payload: Value = serde_json::from_str(case["state"].as_str().unwrap()).unwrap();
        for expected in case["answers"].as_array().unwrap() {
            let seat = expected["seat"].as_i64().unwrap();
            let action = expected["action"].as_str().unwrap();
            let outcome = answer(&payload, seat, action);
            if let Some(result) = expected["result"].as_str() {
                let Outcome::Answered(text) = outcome else {
                    panic!("{name}, {action} : {outcome:?}")
                };
                assert_eq!(text.as_str(), result, "{name}, {action}");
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
        }
    }
}

#[test]
fn le_play_d_une_unit_et_un_cout_change_ne_sont_pas_portes() {
    // MaxTac AV imprime `{Play}` (fiche 3.29) : payable en entier ici, avec trois Eddies de plus.
    let mut state = main_state();
    for (index, id) in ["s0-m90", "s0-m91", "s0-m92"].iter().enumerate() {
        let eddie = card(id, "corpo-security", 0, true);
        state["seats"][0]["zones"]["eddies"]
            .as_array_mut()
            .unwrap()
            .insert(index, eddie);
    }
    assert!(not_migrated(&answer(&state, 0, "play_unit:s0-m09")));

    // Octant imprime « Play this Unit for -1 €$ for each … » : son coût est `ProgramCost` (fiche 3.25).
    let mut state = main_state();
    state["seats"][0]["zones"]["hand"][0]["card"] = json!("octant");
    assert!(not_migrated(&answer(&state, 0, "play_unit:s0-m01")));
}

#[test]
fn un_evenement_qu_une_carte_entendrait_n_est_pas_porte() {
    // Le siège 1 tient Jackie Welles: Pour One Out For Me (« The first time you play a Blue Unit or Blue Gear each
    // turn »), face cachée au Legends area : elle entend qu'il joue une Unit bleue (Jacked-In Voodoo Boy), pas une
    // verte (Pepe Najarro), et pas une Unit bleue du siège 0.
    let mut state = main_state();
    state["activeSeat"] = json!(1);
    state["request"] = json!({"seat": 1, "kind": "main_phase"});
    state["seats"][1]["zones"]["eddies"] = json!([card("s1-m90", "corpo-security", 1, true)]);
    assert!(not_migrated(&answer(&state, 1, "play_unit:s1-m01")));
    let Outcome::Answered(text) = answer(&state, 1, "play_unit:s1-m04") else {
        panic!("Pepe Najarro est servi")
    };
    let played: Value = serde_json::from_str(text.as_str()).unwrap();
    assert_eq!(played["paid"], json!(["s1-m90", "s1-l1", "s1-l2", "s1-l3"]));

    // Un Gear qui entend « this Unit or Legend is spent » porté par `s0-l3` : la Legend dépensée pour payer serait
    // entendue (fiche 3.29) ; une Unit payée par les seules Eddies est servie.
    let mut state = main_state();
    let mut gear = card("s0-m90", "zetatech-faceplate", 0, false);
    gear["faceUp"] = json!(true);
    gear["equippedTo"] = json!("s0-l3");
    state["seats"][0]["zones"]["legends"].as_array_mut().unwrap().push(gear);
    assert!(not_migrated(&answer(&state, 0, "play_unit:s0-m04")));
    assert!(matches!(answer(&state, 0, "play_unit:s0-m01"), Outcome::Answered(_)));
}
