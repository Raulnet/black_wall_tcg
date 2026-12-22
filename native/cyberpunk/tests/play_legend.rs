//! Jouer une Legend au field (cyberpunk E11/3.11) : les réponses `play_legend` et `go_solo` à la demande
//! `main_phase`, servies par la route `answer`, contre le vecteur que le moteur PHP a rendu
//! (`tests/turn/legend-vector.json`, écrit par `tests/turn/legend-vector.php`) — chaque refus (`422`, sa règle et son
//! message, dans l'ordre de `PlayRules::legend()` et de `GoSoloRules::refusal()`), chaque Legend jouée acceptée
//! (`200`, à l'octet) — le {Play}, l'évènement `play` entendu et la Legend dépensée entendue sont exécutés depuis la
//! fiche 3.29 —, et depuis la fiche 3.25 le coût d'utilisation d'un mot-clef lu (`Persistents::useCost()`, la lecture
//! typée du nœud d'une ligne persistante comprise) : les {Go Solo} des cas `riot` et `lasting` sont servis, comparés
//! à l'octet — plus aucune réponse n'est rendue `501` dans ce vecteur.

use engine_core::{EngineRequest, GameEngine, GameRoute, Outcome, Refusal};
use engine_cyberpunk::CyberpunkEngine;
use engine_cyberpunk::chance::Chance;
use engine_cyberpunk::referee::{Referee, Unserved};
use engine_cyberpunk::state::{self, CURRENT};
use serde_json::{Value, json};

fn vector() -> Value {
    let path = format!("{}/tests/turn/legend-vector.json", env!("CARGO_MANIFEST_DIR"));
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

/// Ce que l'arbitre dit ne pas porter, directement (`Referee::answer()` : `Unserved::NotPorted`).
fn not_ported_by_the_referee(payload: &Value, seat: i64, action: &str) -> String {
    let state = state::read(CURRENT, &payload.to_string()).unwrap();
    let referee = Referee::new(Chance::for_game(state.seed, None).unwrap());
    match referee.answer(&state, seat, action) {
        Err(Unserved::NotPorted(not_ported)) => not_ported.what,
        other => panic!("{action} : {other:?}"),
    }
}

fn state_of(case: &Value) -> Value {
    serde_json::from_str(case["state"].as_str().unwrap()).unwrap()
}

#[test]
fn les_refus_et_les_legends_jouees_sont_ceux_du_php() {
    let (mut accepted, mut refused, mut not_ported) = (0, 0, 0);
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
            if let Some(card) = expected["notPorted"].as_str() {
                // Le PHP l'accepte ; la route rend `501`, et l'arbitre nomme la fiche qui le portera (la route ne
                // recopie pas ce nom dans son corps).
                assert!(expected["result"].is_string(), "{name}, {action}");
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
    // Les refus de `PlayRules::legend()`, de `GoSoloRules` et ceux de la demande ; dix-neuf réponses acceptées
    // comparées à l'octet — dont, depuis la fiche 3.29, le {Play} d'Adam Smasher, l'évènement `play` entendu par
    // Jackie Welles et la Legend dépensée qu'un Gear entend, et depuis la fiche 3.25 les {Go Solo} des cas `riot`
    // (le coût que le PHP lit, le +2 de Riot Shield ou non) et `lasting` (le nœud de l'effet à durée n'est pas un
    // `use`, le PHP n'y lit rien et le port lit la même chose) ; plus aucune non portée.
    assert_eq!((accepted, refused, not_ported), (19, 22, 0));
}

#[test]
fn une_legend_jouee_garde_son_orientation_et_un_go_solo_lui_donne_l_attaque() {
    let vector = vector();
    // `play_legend` : Sasha entre au field dans l'orientation que le paiement lui a laissée (dépensée, 4.5.1,
    // FAQ A24), avec Lag ; les cinq Eddies paient dans l'ordre du PHP.
    let payload = state_of(&vector["field"]);
    let Outcome::Answered(text) = answer(&payload, 0, "play_legend:s0-l3") else {
        panic!("play_legend n'est pas servi")
    };
    let result: Value = serde_json::from_str(text.as_str()).unwrap();
    assert_eq!(
        result["paid"],
        json!(["s0-m02", "s0-m03", "s0-m05", "s0-m06", "s0-m07"])
    );
    assert_eq!(result["skipped"], json!([]));
    let after = &result["state"]["payload"];
    let sasha = &after["seats"][0]["zones"]["field"][1];
    assert_eq!(sasha["id"], "s0-l3");
    assert_eq!(sasha["state"], "spent");
    assert_eq!(sasha["lag"], true);
    assert_eq!(after["seats"][0]["zones"]["legends"].as_array().unwrap().len(), 3);
    assert_eq!(after["effects"]["lasting"], json!([]));
    // La demande `main_phase` reste ouverte, telle quelle.
    assert_eq!(after["request"], payload["request"]);

    // `go_solo` : Royce paie son propre coût (FAQ A10, sixième payeur), entre PRÊTE avec Lag, et l'effet à durée
    // « It can attack this turn » est écrit à son nœud `keywords.0` (contrat 1.10).
    let Outcome::Answered(text) = answer(&payload, 0, "go_solo:s0-l2") else {
        panic!("go_solo n'est pas servi")
    };
    let result: Value = serde_json::from_str(text.as_str()).unwrap();
    assert_eq!(
        result["paid"],
        json!(["s0-m02", "s0-m03", "s0-m05", "s0-m06", "s0-m07", "s0-l2"])
    );
    let after = &result["state"]["payload"];
    let royce = &after["seats"][0]["zones"]["field"][1];
    assert_eq!(royce["id"], "s0-l2");
    assert_eq!(royce["state"], "ready");
    assert_eq!(royce["lag"], true);
    assert_eq!(
        after["effects"]["lasting"],
        json!([{
            "source": {
                "id": "s0-l2", "card": "royce-psycho-on-the-edge", "owner": 0,
                "seat": 0, "zone": "field", "faceUp": true, "power": null
            },
            "controller": 0, "line": 0, "at": "keywords.0", "cards": ["s0-l2"],
            "amount": null, "duration": "this_turn", "while": null, "turn": 3
        }])
    );
    assert_eq!(after["request"], payload["request"]);
}
