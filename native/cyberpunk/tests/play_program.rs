//! Jouer un Program (cyberpunk E11/3.9) : la réponse `play_program` à la demande `main_phase`, servie par la route
//! `answer`, contre le vecteur que le moteur PHP a rendu (`tests/turn/play-program-vector.json`, écrit par
//! `tests/turn/play-program-vector.php`) — chaque refus (`422`, sa règle et son message, dans l'ordre de `PlayRules`),
//! chaque Program accepté comparé à l'octet (son texte pend et la demande se ferme — servi depuis la fiche 3.21,
//! proposition de la review 3.22), et depuis la fiche 3.25 le coût qu'un effet change lu (`ProgramCost::of()` puis
//! `Gestures::playCost()`) : servi que le PHP l'accepte (`next-program`, `next-program-twice`, `carnage-gigs`,
//! `nocturne-fixer-empty`, `nocturne-fixer-full`, `we-gotta-live-not-held`) ou le refuse (`own-cost`,
//! `next-program-rival`), comparé à l'octet — plus aucune réponse n'est rendue `501` dans ce vecteur.

use engine_core::{EngineRequest, GameEngine, GameRoute, Outcome, Refusal};
use engine_cyberpunk::CyberpunkEngine;
use engine_cyberpunk::chance::Chance;
use engine_cyberpunk::referee::{Referee, Unserved};
use engine_cyberpunk::state::{self, CURRENT};
use serde_json::{Value, json};

fn vector() -> Value {
    let path = format!("{}/tests/turn/play-program-vector.json", env!("CARGO_MANIFEST_DIR"));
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

/// Ce que l'arbitre dit ne pas porter, directement (`Referee::answer()` : `Unserved::NotPorted`) ; la route ne recopie
/// pas ce nom dans son corps `501`.
fn not_ported_by_the_referee(payload: &Value, seat: i64, action: &str) -> String {
    let state = state::read(CURRENT, &payload.to_string()).unwrap();
    let referee = Referee::new(Chance::for_game(state.seed, None).unwrap());
    match referee.answer(&state, seat, action) {
        Err(Unserved::NotPorted(not_ported)) => not_ported.what,
        other => panic!("{action} : {other:?}"),
    }
}

#[test]
fn les_refus_sont_ceux_du_php_et_un_program_joue_attend_les_effets() {
    let (mut refused, mut not_ported, mut served) = (0, 0, 0);
    for (name, case) in vector().as_object().unwrap() {
        let payload: Value = serde_json::from_str(case["state"].as_str().unwrap()).unwrap();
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
            if let Some(card) = expected["notPorted"].as_str() {
                assert!(
                    matches!(outcome, Outcome::NotMigrated { .. }),
                    "{name}, {action} : {outcome:?}"
                );
                let what = not_ported_by_the_referee(&payload, seat, action);
                assert!(what.contains(&format!("fiche {card}")), "{name}, {action} : {what}");
                not_ported += 1;
                continue;
            }
            if let Some(result) = expected["result"].as_str() {
                // Un Program accepté, servi depuis la 3.21 : sa réponse est comparée à l'octet.
                let Outcome::Answered(text) = outcome else {
                    panic!("{name}, {action} : la réponse est servie : {outcome:?}")
                };
                assert_eq!(text.as_str(), result, "{name}, {action}");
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
    // Quinze refus servis (ceux de la demande, l'arité, la main, le type, le coût — dont, depuis la fiche 3.25,
    // celui du cas `own-cost` où le PHP refuse le Program au coût que la lecture laisse à 6 €$) et celui du cas
    // `next-program-rival` où l'effet « your next Program » de l'autre siège est filtré, le coût restant
    // l'imprimé 2) ; neuf Programs acceptés comparés à l'octet — trois depuis la 3.21 (leur texte pend, la
    // demande se ferme) et, depuis la fiche 3.25, six : `next-program` (coût réduit par un effet « your next
    // Program »), `next-program-twice` (deux effets cumulés, la somme tenue au minimum du nœud), `carnage-gigs`
    // (deux Gigs 8+ comptés), `nocturne-fixer-empty` (coût fixé à 1, l'area fixer vide), `nocturne-fixer-full`
    // (imprimé 3, l'area pleine) et `we-gotta-live-not-held` (condition non tenue, imprimé 5) — ; plus aucune
    // réponse non portée.
    assert_eq!((refused, not_ported, served), (15, 0, 9));
}

#[test]
fn le_php_met_le_texte_du_program_en_attente_et_ferme_la_demande() {
    // Ce que le PHP rend pour Synapse Burnout payé d'une Eddie : la carte n'est ni en main ni au trash, son texte est
    // un effet en attente dont la source n'est dans aucune zone, la demande est fermée — servi depuis la fiche 3.21
    // et comparé à l'octet dans le test ci-dessus.
    let vector = vector();
    let played = &vector["main"]["answers"][8];
    assert_eq!(played["action"], "play_program:s0-m34");
    let result: Value = serde_json::from_str(played["result"].as_str().unwrap()).unwrap();
    assert_eq!(result["paid"], json!(["s0-m02"]));
    let payload = &result["state"]["payload"];
    assert_eq!(payload["request"], Value::Null);
    let pending = &payload["effects"]["pending"];
    assert_eq!(pending[0]["source"]["id"], "s0-m34");
    assert_eq!(pending[0]["source"]["zone"], Value::Null);
    let zones = &payload["seats"][0]["zones"];
    let held = |zone: &str| {
        zones[zone]
            .as_array()
            .unwrap()
            .iter()
            .any(|card| card["id"] == "s0-m34")
    };
    assert!(!held("hand") && !held("trash"));
}
