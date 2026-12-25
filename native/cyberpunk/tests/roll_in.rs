//! La Roll In (cyberpunk E11/3.4) : l'offre de `roll_in` et la réponse `roll_gig`, servies par les routes
//! `legal-actions` et `answer`, contre le vecteur que le moteur PHP a rendu (`tests/turn/roll-in-vector.json`, figé) — l'offre, chaque refus (`422`, sa règle et son message) et le résultat accepté
//! (`200`), à l'octet. Puis ce que le PHP ne rejoue pas ici : une partie déclarée. Un jet qu'une carte entend est
//! servi depuis la fiche 3.29 (comparé à l'octet par `tests/events_vector.rs`, cas `roll-kerry`).

use engine_core::{EngineRequest, GameEngine, GameRoute, Outcome, Refusal};
use engine_cyberpunk::CyberpunkEngine;
use engine_cyberpunk::state::CURRENT;
use serde_json::{Value, json};

fn vector() -> Value {
    let path = format!("{}/tests/turn/roll-in-vector.json", env!("CARGO_MANIFEST_DIR"));
    serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap()
}

fn handle(route: GameRoute, body: Value) -> Outcome {
    let Value::Object(body) = body else { unreachable!() };
    CyberpunkEngine.handle(&EngineRequest { route, body })
}

fn wrapped(payload: &Value) -> Value {
    json!({ "version": CURRENT, "payload": payload })
}

fn answer(payload: &Value, declared: Value, seat: i64, action: &str) -> Outcome {
    let body = json!({ "state": wrapped(payload), "declared": declared, "seat": seat, "action": action });
    handle(GameRoute::Answer, body)
}

fn answered(outcome: Outcome) -> Value {
    let Outcome::Answered(text) = outcome else {
        panic!("{outcome:?}")
    };
    serde_json::from_str(text.as_str()).unwrap()
}

#[test]
fn l_offre_les_refus_et_le_jet_sont_ceux_du_php() {
    for (name, case) in vector().as_object().unwrap() {
        let payload: Value = serde_json::from_str(case["state"].as_str().unwrap()).unwrap();
        let Outcome::Answered(offer) = handle(GameRoute::LegalActions, json!({ "state": wrapped(&payload) })) else {
            panic!("{name} : l'offre n'est pas servie");
        };
        assert_eq!(offer.as_str(), case["offer"].as_str().unwrap(), "{name}");

        for expected in case["answers"].as_array().unwrap() {
            let seat = expected["seat"].as_i64().unwrap();
            let action = expected["action"].as_str().unwrap();
            let outcome = answer(&payload, Value::Null, seat, action);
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

/// Le premier état du vecteur, celui où le siège 0 a ses six Gigs à rouler, sans graine.
fn declared_six_dice() -> Value {
    let case = &vector()["six-dice"];
    let mut payload: Value = serde_json::from_str(case["state"].as_str().unwrap()).unwrap();
    payload["seed"] = Value::Null;
    payload
}

fn declaration(gigs: Value) -> Value {
    json!({
        "rolls": [[14, 9]],
        "decks": [[], []],
        "legends": [[], []],
        "mulligans": [[], []],
        "answers": [[], []],
        "gigs": gigs
    })
}

#[test]
fn une_partie_declaree_lit_son_jet_a_l_etat_et_non_au_rang() {
    let payload = declared_six_dice();
    // Aucun Gig encore roulé : le premier `gigs` du siège 0, quel que soit le compte des dés.
    let result = answered(answer(&payload, declaration(json!([[3, 5], []])), 0, "roll_gig:s0-d4"));
    let after = &result["state"]["payload"];
    assert_eq!(
        after["seats"][0]["zones"]["gig"],
        json!([{"owner": 0, "shape": "d4", "value": 3}])
    );
    let mut counted = payload["randomDraws"].clone();
    counted["dice"] = json!(counted["dice"].as_i64().unwrap() + 1);
    assert_eq!(after["randomDraws"], counted);
    assert_eq!(after["request"], Value::Null);
    assert_eq!(result["skipped"], json!([]));
    assert_eq!(result["paid"], json!([]));

    // Un Gig déjà roulé : le second.
    let mut second = payload.clone();
    let fixer = second["seats"][0]["zones"]["fixer"].as_array_mut().unwrap();
    fixer.retain(|die| die["shape"] != "d4");
    second["seats"][0]["zones"]["gig"] = json!([{"owner": 0, "shape": "d4", "value": 3}]);
    let result = answered(answer(&second, declaration(json!([[3, 5], []])), 0, "roll_gig:s0-d6"));
    assert_eq!(
        result["state"]["payload"]["seats"][0]["zones"]["gig"][1],
        json!({"owner": 0, "shape": "d6", "value": 5})
    );
}

#[test]
fn un_jet_que_la_declaration_ne_donne_pas_est_une_requete_fausse() {
    let payload = declared_six_dice();
    let rank = payload["randomDraws"]["dice"].as_i64().unwrap();
    let bad = |gigs: Value, action: &str| match answer(&payload, declaration(gigs), 0, action) {
        Outcome::BadRequest { message } => message,
        other => panic!("{other:?}"),
    };
    // `UndeclaredDraw::rank()` puis `RefusedDraw` de `DeclaredChance::between()`, mot pour mot.
    assert_eq!(
        bad(json!([[], []]), "roll_gig:s0-d4"),
        format!("Draw {rank} of dice: the declaration of the game declares no draw at this rank.")
    );
    assert_eq!(
        bad(json!([[7], []]), "roll_gig:s0-d4"),
        format!("Draw {rank} of dice: the declaration gives 7; the game draws an integer in [1, 4].")
    );
}

#[test]
fn un_jet_que_kerry_eurodyne_entend_est_servi() {
    let case = &vector()["six-dice"];
    let mut payload: Value = serde_json::from_str(case["state"].as_str().unwrap()).unwrap();
    // Face cachée au Legends area, elle n'entend rien (FAQ A178) : le jet est servi.
    assert!(matches!(
        answer(&payload, Value::Null, 0, "roll_gig:s0-d4"),
        Outcome::Answered(_)
    ));
    // Appelée, face visible : `roll_in` l'atteint — servi depuis la fiche 3.29, comparé à l'octet par le vecteur
    // des événements entendus (cas `roll-kerry`, `roll_in` puis `roll` entendus).
    let legends = payload["seats"][0]["zones"]["legends"].as_array_mut().unwrap();
    let kerry = legends
        .iter_mut()
        .find(|card| card["card"] == "kerry-eurodyne-axe-attitude-audience")
        .unwrap();
    kerry["faceUp"] = json!(true);
    assert!(matches!(
        answer(&payload, Value::Null, 0, "roll_gig:s0-d4"),
        Outcome::Answered(_)
    ));
    // Son offre, elle, ne lit rien de ce qu'on entend : servie.
    let body = json!({ "state": wrapped(&payload) });
    assert!(matches!(handle(GameRoute::LegalActions, body), Outcome::Answered(_)));

    // La même Kerry au siège 1 : « When you roll in » n'entend que les jets de son siège (`EventMatch::actor()`).
    let mut theirs: Value = serde_json::from_str(case["state"].as_str().unwrap()).unwrap();
    let mut kerry = theirs["seats"][0]["zones"]["legends"][1].take();
    kerry["faceUp"] = json!(true);
    kerry["id"] = json!("s1-l9");
    kerry["owner"] = json!(1);
    theirs["seats"][0]["zones"]["legends"]
        .as_array_mut()
        .unwrap()
        .retain(|card| !card.is_null());
    theirs["seats"][1]["zones"]["legends"]
        .as_array_mut()
        .unwrap()
        .push(kerry);
    assert!(matches!(
        answer(&theirs, Value::Null, 0, "roll_gig:s0-d4"),
        Outcome::Answered(_)
    ));
}
