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
use engine_cyberpunk::chance::Chance;
use engine_cyberpunk::referee::{Referee, Unserved};
use engine_cyberpunk::state::{self, CURRENT};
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

fn not_migrated(outcome: &Outcome) -> bool {
    matches!(outcome, Outcome::NotMigrated { .. })
}

fn text(outcome: Outcome) -> String {
    let Outcome::Answered(text) = outcome else {
        panic!("{outcome:?}")
    };
    text.as_str().to_owned()
}

/// Ce que l'arbitre dit ne pas porter, directement (`Referee::answer()` puis `Referee::offer()` :
/// `Unserved::NotPorted`) ; la route ne recopie pas ce nom dans son corps `501`.
fn not_ported_by_the_referee(payload: &Value, seat: i64, action: &str) -> String {
    let state = state::read(CURRENT, &payload.to_string()).unwrap();
    let referee = Referee::new(Chance::for_game(state.seed, None).unwrap());
    match referee.answer(&state, seat, action) {
        Err(Unserved::NotPorted(not_ported)) => not_ported.what,
        other => panic!("{action} : {other:?}"),
    }
}

fn offer_not_ported_by_the_referee(payload: &Value) -> String {
    let state = state::read(CURRENT, &payload.to_string()).unwrap();
    let referee = Referee::new(Chance::for_game(state.seed, None).unwrap());
    match referee.offer(&state) {
        Err(not_ported) => not_ported.what,
        other => panic!("l'offre : {other:?}"),
    }
}

#[test]
fn les_refus_et_les_activations_sont_ceux_du_php() {
    let vector = vector();
    let (mut offers, mut offers_not_ported, offers_not_served, mut refused, mut served, mut not_ported) =
        (0, 0, 0, 0, 0, 0);
    for (name, case) in vector.as_object().unwrap() {
        let payload: Value = serde_json::from_str(case["state"].as_str().unwrap()).unwrap();
        let kind = payload["request"]["kind"].as_str().unwrap();
        if kind != "react" {
            // Fiche 4.1 : l'offre entière de la Main Phase est servie, comparée à l'octet.
            assert_eq!(
                text(offer(&payload)),
                case["offer"].as_str().unwrap(),
                "{name}, l'offre de `main_phase`"
            );
            offers += 1;
        } else if let Some(fiche) = case["offerNotPorted"].as_str() {
            let outcome = offer(&payload);
            assert!(not_migrated(&outcome), "{name}, l'offre : {outcome:?}");
            let what = offer_not_ported_by_the_referee(&payload);
            assert!(what.contains(&format!("fiche {fiche}")), "{name}, l'offre : {what}");
            offers_not_ported += 1;
        } else {
            assert_eq!(
                text(offer(&payload)),
                case["offer"].as_str().unwrap(),
                "{name}, l'offre"
            );
            offers += 1;
        }
        for expected in case["answers"].as_array().unwrap() {
            let seat = expected["seat"].as_i64().unwrap();
            let action = expected["action"].as_str().unwrap();
            let outcome = answer(&payload, seat, action);
            if let Some(fiche) = expected["notPorted"].as_str() {
                assert!(not_migrated(&outcome), "{name}, {action} : {outcome:?}");
                let what = not_ported_by_the_referee(&payload, seat, action);
                assert!(what.contains(&format!("fiche {fiche}")), "{name}, {action} : {what}");
                not_ported += 1;
                continue;
            }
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
    // 20 de `main_phase` servies depuis la fiche 4.1 —, aucune « non portée » ; 21 refus servis — dont les 10.20.1
    // du contrôle de validité lisant les cibles et les deux refus génériques de désignation non canonique (`l00`,
    // review 3.28) —, 13 activations acceptées comparées à l'octet, aucune « non portée ».
    assert_eq!((offers, offers_not_ported, offers_not_served), (28, 0, 0));
    assert_eq!((refused, served, not_ported), (21, 13, 0));
}
