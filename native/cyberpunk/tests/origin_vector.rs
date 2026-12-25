//! La route `origin` (cyberpunk E12/2.1), comparée au vecteur écrit par le moteur PHP retiré (`tests/origin-vector.json`,
//! figé) : l'origine des 81 paires sur quatre graines et celle de chaque partie de fixture, à l'octet,
//! puis chaque refus d'une liste ou d'une déclaration. Le harnais de parité rejoue la même comparaison à travers le
//! service, sur la graine de la mesure.

#[path = "frozen/version.rs"]
mod version;

use engine_core::{EngineRequest, GameEngine, GameRoute, Outcome};
use engine_cyberpunk::CyberpunkEngine;
use serde_json::{Value, json};
use sha2::{Digest, Sha256};

fn vector() -> Value {
    let path = format!("{}/tests/origin-vector.json", env!("CARGO_MANIFEST_DIR"));
    serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap()
}

/// Le corps de la route pour les deux listes que `decks` nomme.
fn body(vector: &Value, decks: &Value, seed: &Value, declared: &Value) -> Value {
    let list = |seat: usize| {
        let name = decks[seat].as_str().unwrap();
        json!({ "name": name, "list": vector["lists"][name] })
    };
    json!({ "decks": [list(0), list(1)], "seed": seed, "declared": declared })
}

fn origin(body: &Value) -> Outcome {
    CyberpunkEngine.handle(&EngineRequest {
        route: GameRoute::Origin,
        body: body.as_object().unwrap().clone(),
    })
}

fn answered(body: &Value) -> String {
    match origin(body) {
        Outcome::Answered(result) => result.as_str().to_owned(),
        other => panic!("{other:?}"),
    }
}

fn sha256(text: &str) -> String {
    Sha256::digest(text).iter().map(|byte| format!("{byte:02x}")).collect()
}

fn refused_as_bad(body: &Value) -> String {
    match origin(body) {
        Outcome::BadRequest { message } => message,
        other => panic!("{other:?}"),
    }
}

#[test]
fn l_origine_des_81_paires_est_celle_du_php_sur_chaque_graine() {
    let vector = vector();
    let mut compared = 0;
    for pair in vector["pairs"].as_array().unwrap() {
        for case in pair["origins"].as_array().unwrap() {
            let result = answered(&body(&vector, &pair["decks"], &case["seed"], &Value::Null));
            assert_eq!(
                json!(sha256(&version::as_hashed(&result))),
                case["sha256"],
                "{} graine {}",
                pair["decks"],
                case["seed"]
            );
            compared += 1;
        }
    }
    assert_eq!(compared, 81 * 4);

    let written = &vector["written"];
    let result = answered(&body(&vector, &written["decks"], &written["seed"], &Value::Null));
    assert_eq!(json!(result), written["result"]);
}

#[test]
fn l_origine_d_une_partie_declaree_est_celle_du_php_sans_graine() {
    let vector = vector();
    let fixtures = vector["fixtures"].as_array().unwrap();
    assert_eq!(fixtures.len(), 6);
    for case in fixtures {
        let result = answered(&body(&vector, &case["decks"], &Value::Null, &case["declared"]));
        assert_eq!(
            json!(sha256(&version::as_hashed(&result))),
            case["sha256"],
            "{}",
            case["name"]
        );
        assert!(result.starts_with(r#"{"state":{"version":"1.17","payload":{"seed":null,"randomDraws":{"chooser":0,"decks":[0,0],"dice":0},"turn":0,"#));
    }
}

#[test]
fn chaque_refus_est_celui_du_php_dans_son_ordre() {
    let vector = vector();
    let cases = vector["refused"].as_array().unwrap();
    assert_eq!(cases.len(), 17);
    for case in cases {
        let (code, rule, message) = match origin(&body(&vector, &case["decks"], &case["seed"], &case["declared"])) {
            Outcome::Refused(refusal) => (refusal.code, json!(refusal.rule), refusal.message),
            Outcome::BadRequest { message } => ("bad_request".to_owned(), Value::Null, message),
            other => panic!("{} : {other:?}", case["name"]),
        };
        assert_eq!(
            (json!(code), &rule, json!(message)),
            (case["code"].clone(), &case["rule"], case["message"].clone()),
            "{}",
            case["name"]
        );
    }
}

#[test]
fn un_corps_faux_est_une_requete_fausse() {
    let vector = vector();
    let good = body(
        &vector,
        &json!(["gig_control_ggy", "hanako_control_bbg"]),
        &json!(1),
        &Value::Null,
    );
    let with = |key: &str, value: Value| {
        let mut body = good.clone();
        body[key] = value;
        body
    };

    assert_eq!(
        refused_as_bad(&with("seed", json!("1"))),
        "« seed » est un entier ou null"
    );
    assert_eq!(
        refused_as_bad(&with("seed", json!(1.0))),
        "« seed » est un entier ou null"
    );
    assert_eq!(
        refused_as_bad(&with("declared", json!([]))),
        "« declared » est null ou un objet"
    );
    assert_eq!(
        refused_as_bad(&with("decks", json!([]))),
        "« decks » est une liste de deux, siège 0 puis siège 1"
    );
    assert_eq!(
        refused_as_bad(&with("behaviours", json!([]))),
        "les clefs attendues sont decks, seed, declared ; manquantes : [], inconnues : [behaviours]"
    );
    let mut missing = good.clone();
    missing.as_object_mut().unwrap().remove("declared");
    assert_eq!(
        refused_as_bad(&missing),
        "les clefs attendues sont decks, seed, declared ; manquantes : [declared], inconnues : []"
    );
}
