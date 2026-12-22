//! Les formes de repos (cyberpunk E11/4.1, review P4) : ce que les routes rendent sur un état AU REPOS,
//! contre le vecteur que le moteur PHP a rendu (`tests/turn/rest-vector.json`, écrit par
//! `tests/turn/rest-vector.php`). Aucune encodeur PHP n'écrit la forme `{"step":null,"skipped":[],"state":…}` :
//! le vecteur épingle ce que le PHP rend VRAIMENT — le `null` de `Referee::advance()`, les octets de l'état
//! relu — et le test DÉRIVE la forme depuis `http.md` (la décision documentée de la fiche 4.1), comparée à
//! l'octet. Le contre-cas `rest-active-seat-posed` épingle un pas servi (`resume_main_phase`) comparé à
//! l'octet, et `offer-null` la forme `{"offer":null}`.

use engine_core::{EngineRequest, GameEngine, GameRoute, Outcome};
use engine_cyberpunk::CyberpunkEngine;
use engine_cyberpunk::state::CURRENT;
use serde_json::Value;

fn vector() -> Value {
    let path = format!("{}/tests/turn/rest-vector.json", env!("CARGO_MANIFEST_DIR"));
    serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap()
}

fn handle(route: GameRoute, payload: &Value) -> Outcome {
    // `legal-actions` ne lit que `state` ; `advance` lit aussi `declared`.
    let body = match route {
        GameRoute::LegalActions => serde_json::json!({
            "state": { "version": CURRENT, "payload": payload },
        }),
        _ => serde_json::json!({
            "state": { "version": CURRENT, "payload": payload },
            "declared": Value::Null,
        }),
    };
    let Value::Object(body) = body else { unreachable!() };
    CyberpunkEngine.handle(&EngineRequest { route, body })
}

fn text(outcome: Outcome) -> String {
    let Outcome::Answered(text) = outcome else {
        panic!("{outcome:?}")
    };
    text.as_str().to_owned()
}

#[test]
fn les_formes_du_repos_sont_celles_du_php() {
    let vector = vector();
    let cases = vector.as_object().unwrap();
    assert_eq!(cases.len(), 5);
    let (mut at_rest, mut served, mut offered) = (0, 0, 0);
    for (name, case) in cases {
        // Les octets de l'état tels que le PHP les a relus — le payload envoyé tel quel.
        let payload_bytes = case["state"].as_str().unwrap();
        let payload: Value = serde_json::from_str(payload_bytes).unwrap();
        if case.get("offer").is_some() {
            // Sans demande ouverte, `LegalActions::offer()` rend null : la route rend `{"offer":null}`.
            assert!(case["offer"].is_null(), "{name}");
            assert_eq!(
                text(handle(GameRoute::LegalActions, &payload)),
                "{\"offer\":null}",
                "{name}"
            );
            offered += 1;
            continue;
        }
        match &case["advance"] {
            Value::Null => {
                // `Referee::advance()` rend null : la forme dérivée de `http.md`, l'état reçu réécrit sous
                // sa version courante, comparée à l'octet aux octets du PHP.
                let expected = format!(
                    "{{\"step\":null,\"skipped\":[],\"state\":{{\"version\":\"{CURRENT}\",\"payload\":{payload_bytes}}}}}"
                );
                assert_eq!(text(handle(GameRoute::Advance, &payload)), expected, "{name}");
                at_rest += 1;
            }
            served_step => {
                // Contre-cas : un pas SERVİ (`resume_main_phase`), comparé à l'octet au rendu du PHP.
                assert_eq!(
                    text(handle(GameRoute::Advance, &payload)),
                    served_step.as_str().unwrap(),
                    "{name}"
                );
                served += 1;
            }
        }
    }
    // Cinq cas : trois repos (demande ouverte, partie finie, `activeSeat` nul), le contre-cas `activeSeat`
    // posé qui sert `resume_main_phase`, et `offer-null` — chacun comparé à l'octet.
    assert_eq!((at_rest, served, offered), (3, 1, 1));
}
