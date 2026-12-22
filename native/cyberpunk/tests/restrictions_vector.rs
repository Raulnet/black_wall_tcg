//! Les restrictions (cyberpunk E11/3.27) : le pas `ready` servi par la route `advance` contre le vecteur que le
//! moteur PHP a rendu (`tests/turn/restrictions-vector.json`, écrit par `tests/turn/restrictions-vector.php`) —
//! chaque pas comparé à l'octet. Les branches que le harnais de parité n'atteint pas y sont épinglées : la classe
//! lue des caractéristiques (`ofClass()`), la forme qui nomme ses cartes, la durée `next_turn` (`started()`),
//! la durée `during_your_turn`, en vigueur aussitôt — et, depuis la review 3.27 (B1), la lecture de place dans
//! les deux sens : les trois cas où le PHP rend `null` (l'effet sauté, le pas servi) et les dix formes où le
//! PHP LÈVE une `LogicException`, que le Rust rend depuis la fiche 4.1 — `400 bad_request` portant le message
//! du PHP, la classe portée par `Unserved::Raised` —, dont les cinq de la review 4.1 (B1) : les deux messages
//! de l'exécuteur (parent nommé, Paths.php:97), le pas React (AttackSteps.php:62) et `Asked::of()` sur les
//! routes `legal-actions` et `answer`.

use engine_core::{EngineRequest, GameEngine, GameRoute, Outcome};
use engine_cyberpunk::CyberpunkEngine;
use engine_cyberpunk::chance::Chance;
use engine_cyberpunk::referee::{Referee, Unserved};
use engine_cyberpunk::state::{self, CURRENT};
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

/// Une route autre que `advance` (review 4.1 B1) : `legal-actions` ou `answer`.
fn route(name: &str, payload: &Value) -> Outcome {
    let body = match name {
        "legal-actions" => serde_json::json!({
            "state": { "version": CURRENT, "payload": payload },
        }),
        "answer" => serde_json::json!({
            "state": { "version": CURRENT, "payload": payload },
            "declared": Value::Null,
            "seat": 0,
            "action": "choose_option:unit",
        }),
        other => panic!("route inconnue : {other}"),
    };
    let Value::Object(body) = body else { unreachable!() };
    CyberpunkEngine.handle(&EngineRequest {
        route: match name {
            "legal-actions" => GameRoute::LegalActions,
            "answer" => GameRoute::Answer,
            _ => unreachable!(),
        },
        body,
    })
}

fn text(outcome: Outcome) -> String {
    let Outcome::Answered(text) = outcome else {
        panic!("{outcome:?}")
    };
    text.as_str().to_owned()
}

/// Ce que l'arbitre refuse intérieurement quand le PHP lève — la classe et le message de son exception
/// (`Unserved::Raised`, fiche 4.1), sur la route du cas : `advance`, l'offre (`legal-actions`) ou la réponse
/// (`answer`, qui calcule l'offre d'abord comme le PHP).
fn raised_on(payload: &Value, route: &str) -> (String, String) {
    let state = state::read(CURRENT, &payload.to_string()).unwrap();
    let referee = Referee::new(Chance::for_game(state.seed, None).unwrap());
    let result = match route {
        "advance" => referee.advance(&state).map(|_| ()),
        "legal-actions" => referee.offer(&state).map(|_| ()).map_err(Unserved::from),
        "answer" => referee.answer(&state, 0, "choose_option:unit").map(|_| ()),
        other => panic!("route inconnue : {other}"),
    };
    match result {
        Err(Unserved::Raised(raised)) => (raised.class, raised.message),
        other => panic!("{other:?}"),
    }
}

#[test]
fn le_pas_ready_sous_une_restriction_est_celui_du_php() {
    let vector = vector();
    let (mut served, mut errors) = (0, 0);
    for (name, case) in vector.as_object().unwrap() {
        let payload: Value = serde_json::from_str(case["state"].as_str().unwrap()).unwrap();
        // La route du cas : `advance` par défaut, `legal-actions` ou `answer` depuis la review 4.1 (B1).
        let route_name = case["route"].as_str().unwrap_or("advance");
        if let Some(error) = case.get("error") {
            // Le PHP lève : la route rend `400 bad_request` avec le message de son exception (fiche 4.1),
            // et l'arbitre porte la classe et le message dans `Unserved::Raised`.
            let outcome = if route_name == "advance" {
                advance(&payload)
            } else {
                route(route_name, &payload)
            };
            let class = error["class"].as_str().unwrap();
            let expected = error["message"].as_str().unwrap();
            let Outcome::BadRequest { message } = outcome else {
                panic!("{name} : le PHP lève, le Rust doit rendre 400 bad_request, pas ({outcome:?})")
            };
            assert_eq!(message, expected, "{name}");
            assert_eq!(
                raised_on(&payload, route_name),
                (class.to_owned(), expected.to_owned()),
                "{name}"
            );
            errors += 1;
            continue;
        }
        let outcome = advance(&payload);
        assert!(
            !matches!(outcome, Outcome::NotMigrated { .. }),
            "{name} : non porté inattendu ({outcome:?})"
        );
        assert_eq!(text(outcome), case["advance"].as_str().unwrap(), "{name}");
        served += 1;
    }
    // Vingt cas écrits à la main : dix servis et comparés à l'octet — la classe qui couvre l'Unit du
    // terrain (`ready-class-kept`), la classe qui ne couvre ni les Legends du Legends area
    // (`ready-class-legends-only`) ni le propre terrain du contrôleur (`ready-class-friendly`), la forme
    // qui nomme (`ready-named-kept`), `next_turn` pas encore en vigueur (`ready-next-turn-unstarted`)
    // puis en vigueur (`ready-next-turn-started`), les trois cas `null` de la lecture de place
    // (`ready-null-overflow`, `ready-nested-null`, `ready-null-delayed` — l'effet sauté, le pas servi) et
    // `during_your_turn`, en vigueur aussitôt (`ready-during-your-turn`) — et dix formes où le PHP lève,
    // rendues `400 bad_request` avec le message de sa LogicException, classe comprise : les cinq de la
    // review 3.27 (`ready-error-shape`, `ready-error-index`, `ready-error-choice`, `ready-error-key`,
    // `ready-error-deep`) et les cinq de la review 4.1 (B1) — `executor-error-parent` (le SOUS-CHEMIN
    // parent nommé, pas la place entière), `executor-error-shape` (Paths.php:97, le cas voisin servi en
    // 200 avant la review), `attack-error-react` (AttackSteps.php:62), `asked-error-offer` et
    // `asked-error-answer` (Asked::of() sur la place entière, routes `legal-actions` et `answer`).
    assert_eq!((served, errors), (10, 10));
    assert_eq!(vector.as_object().unwrap().len(), 20);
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
