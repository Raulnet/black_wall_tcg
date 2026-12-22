//! Jouer une Unit (cyberpunk E11/3.7) : la réponse `play_unit` à la demande `main_phase`, servie par la route `answer`,
//! contre le vecteur que le moteur PHP a rendu (`tests/turn/play-unit-vector.json`, écrit par
//! `tests/turn/play-unit-vector.php`) — chaque refus (`422`, sa règle et son message) et chaque résultat accepté
//! (`200` : le fait, `paid`, `skipped`, l'état), à l'octet. Le `{Play}` d'une Unit et les évènements `play` ou
//! `spend` qu'une carte entend sont servis depuis la fiche 3.29 (comparés à l'octet par `tests/events_vector.rs`) ;
//! un coût qu'une ligne changerait (`ProgramCost::of()`) est servi depuis la fiche 3.25 — les cas `octant`
//! (Octant, « Play this Unit for -1 €$ for each … », impayable ici : le refus 11.1.2 du PHP), `octant-gigs`
//! (deux Gigs amicaux 8+ qui comptent, payé 5), `octant-floor` (huit Gigs 8+ : le brut sous 1, le plancher
//! `minimum` de `ProgramCost::changed()` mord — rendu 1), `maxtac-heavy` (« for each of a Rival's Units »,
//! trois Units rivales au terrain comptent — payé 4) et `trauma-team` (« for each Unit in your trash », deux
//! Units au trash comptent — payé 4) du vecteur y sont comparés à l'octet.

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

/// `legal-actions` sur l'état : l'offre de la demande ouverte (fiche 4.1), comparée à l'octet au vecteur.
fn offer(payload: &Value) -> Outcome {
    let body = json!({ "state": { "version": CURRENT, "payload": payload } });
    let Value::Object(body) = body else { unreachable!() };
    CyberpunkEngine.handle(&EngineRequest {
        route: GameRoute::LegalActions,
        body,
    })
}

/// La réponse servie, son corps relu — un refus (422) ou un 400 ne la satisfait pas.
fn served(outcome: Outcome) -> Value {
    let Outcome::Answered(text) = outcome else {
        panic!("la réponse est servie : {outcome:?}")
    };
    serde_json::from_str(text.as_str()).unwrap()
}

/// Ce qu'une réponse servie a rendu en attente et marqué — (`effects.pending`, `effects.oncePerTurn`).
fn heard(played: &Value) -> (usize, usize) {
    let effects = &played["state"]["payload"]["effects"];
    (
        effects["pending"].as_array().unwrap().len(),
        effects["oncePerTurn"].as_array().unwrap().len(),
    )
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
fn le_play_d_une_unit_et_son_declencheur_sont_servis() {
    // MaxTac AV imprime `{Play}` : servi depuis la fiche 3.29, payable en entier ici avec trois Eddies de plus —
    // comparé à l'octet par le vecteur des événements entendus (cas `play-maxtac-av`) ; ici la réponse servie est
    // assertée, son {Play} pendant compris.
    let mut state = main_state();
    for (index, id) in ["s0-m90", "s0-m91", "s0-m92"].iter().enumerate() {
        let eddie = card(id, "corpo-security", 0, true);
        state["seats"][0]["zones"]["eddies"]
            .as_array_mut()
            .unwrap()
            .insert(index, eddie);
    }
    let played = served(answer(&state, 0, "play_unit:s0-m09"));
    assert_eq!(heard(&played), (1, 0));
    assert_eq!(
        played["paid"],
        json!(["s0-m90", "s0-m91", "s0-m92", "s0-m02", "s0-m03"])
    );
}

#[test]
fn un_evenement_qu_une_carte_entend_est_servi() {
    // Servi depuis la fiche 3.29, comparé à l'octet par le vecteur des événements entendus : le siège 1 tient
    // Jackie Welles: Pour One Out For Me (« The first time you play a Blue Unit or Blue Gear each turn »), face
    // cachée au Legends area — la marque s'écrit de partout, rien ne pend, elle n'est pas en jeu (cas
    // `play-jackie-face-down`). Elle entend qu'il joue une Unit bleue (Jacked-In Voodoo Boy), pas une verte
    // (Pepe Najarro).
    let mut state = main_state();
    state["activeSeat"] = json!(1);
    state["request"] = json!({"seat": 1, "kind": "main_phase"});
    state["seats"][1]["zones"]["eddies"] = json!([card("s1-m90", "corpo-security", 1, true)]);
    let played = served(answer(&state, 1, "play_unit:s1-m01"));
    assert_eq!(heard(&played), (0, 1));
    assert_eq!(played["paid"], json!(["s1-m90", "s1-l1"]));
    let Outcome::Answered(text) = answer(&state, 1, "play_unit:s1-m04") else {
        panic!("Pepe Najarro est servi")
    };
    let played: Value = serde_json::from_str(text.as_str()).unwrap();
    assert_eq!(played["paid"], json!(["s1-m90", "s1-l1", "s1-l2", "s1-l3"]));

    // Un Gear qui entend « this Unit or Legend is spent » porté par `s0-l3` : la Legend dépensée pour payer est
    // entendue (cas `play-unit-heard-spent` du même vecteur) ; une Unit payée par les seules Eddies est servie.
    let mut state = main_state();
    let mut gear = card("s0-m90", "zetatech-faceplate", 0, false);
    gear["faceUp"] = json!(true);
    gear["equippedTo"] = json!("s0-l3");
    state["seats"][0]["zones"]["legends"].as_array_mut().unwrap().push(gear);
    let played = served(answer(&state, 0, "play_unit:s0-m04"));
    assert_eq!(heard(&played), (1, 0));
    assert_eq!(played["paid"], json!(["s0-m02", "s0-m03", "s0-l3"]));
    assert!(matches!(answer(&state, 0, "play_unit:s0-m01"), Outcome::Answered(_)));
}
