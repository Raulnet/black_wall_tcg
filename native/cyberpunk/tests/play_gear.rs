//! Jouer un Gear (cyberpunk E11/3.8) : la réponse `play_gear` à la demande `main_phase`, servie par la route `answer`,
//! contre le vecteur que le moteur PHP a rendu (`tests/turn/play-gear-vector.json`, écrit par
//! `tests/turn/play-gear-vector.php`) — chaque refus (`422`, sa règle et son message, le porteur compris) et chaque
//! Gear équipé (`200` : le fait, `paid`, `skipped`, l'état), à l'octet ; le relevé des Gears dont l'équipement sauterait
//! une ligne héritée, égal à celui du PHP. Les évènements `play` ou `spend` qu'une carte entend sont servis depuis la
//! fiche 3.29 (comparés à l'octet par `tests/events_vector.rs`) ; un coût qu'une ligne changerait
//! (`ProgramCost::of()`, `Gestures::playCost()`) et une ligne héritée non exécutée
//! (`Persistents::inheritsUnexecuted()`) sont servis depuis la fiche 3.25 — les cas `zetatech-berserk`,
//! `viktor-first-cyberware`, `viktor-second-cyberware`, `viktor-rival` et `zhuo-inherited-skipped` du vecteur
//! y sont comparés à l'octet.

use engine_core::{EngineRequest, GameEngine, GameRoute, Outcome, Refusal};
use engine_cyberpunk::CyberpunkEngine;
use engine_cyberpunk::state::CURRENT;
use serde_json::{Value, json};

fn vector() -> Value {
    let path = format!("{}/tests/turn/play-gear-vector.json", env!("CARGO_MANIFEST_DIR"));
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

/// L'état `main` du vecteur : le tour 3 du siège 0, deux Eddies prêtes, la Legend face cachée `s0-l3` prête, Hanako
/// `s0-l1` face visible, l'Unit `s0-m90` au terrain qui porte déjà Kiroshi Optics.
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
fn les_refus_et_les_gears_equipes_sont_ceux_du_php() {
    // Tous les cas du vecteur, le relevé `inheritsUnexecuted` excepté (asserté plus bas) : `main`, `broke` et,
    // servis depuis la fiche 3.25, `zetatech-berserk` (coût changé par `ProgramCost::of()`, impayable ici :
    // le refus 11.1.2 du PHP), les cas Viktor — `viktor-first-cyberware` (le premier Gear CYBERWARE paie -3 €$,
    // tenu au plancher de 1 : `Gestures::playCost()` puis `reduced()` ; la marque `effects.oncePerTurn` écrite
    // par `Gestures::played()` est dans l'état rendu ; Riot Shield, pas CYBERWARE, paie l'imprimé — `kind()`),
    // `viktor-second-cyberware` (la marque déjà posée, le second Gear paie l'imprimé — `marked()`) et
    // `viktor-rival` (Viktor au terrain du rival : pas de réduction pour le siège qui joue) — et
    // `zhuo-inherited-skipped` (ligne héritée non exécutée lue par `Persistents::inheritsUnexecuted()`, le jeu
    // servi nomme la ligne sautée dans `skipped`).
    let vector = vector();
    for (name, case) in vector.as_object().unwrap() {
        if name == "inheritsUnexecuted" {
            continue;
        }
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
fn le_releve_des_lignes_heritees_non_executees_est_celui_du_php() {
    // `Persistents::inheritsUnexecuted()` du PHP : seul Zhuo: Maine's Answer, dont la ligne héritée n'est pas lue.
    // Servi depuis la fiche 3.25 — le jeu de Zhuo lui-même est le cas `zhuo-inherited-skipped` du vecteur,
    // comparé à l'octet par `les_refus_et_les_gears_equipes_sont_ceux_du_php`.
    let vector = vector();
    let inherits = vector["inheritsUnexecuted"].as_object().unwrap();
    assert_eq!(inherits.len(), 19);
    let skipped: Vec<&String> = inherits
        .iter()
        .filter(|(_, v)| v.as_bool() == Some(true))
        .map(|(k, _)| k)
        .collect();
    assert_eq!(skipped, ["zhuo-maine-s-answer"]);
}

#[test]
fn un_evenement_qu_une_carte_entend_est_servi() {
    // Servi depuis la fiche 3.29, comparé à l'octet par le vecteur des événements entendus : le siège 1 tient
    // Jackie Welles: Pour One Out For Me (« The first time you play a Blue Unit or Blue Gear each turn »), face
    // cachée au Legends area — la marque s'écrit, rien ne pend, elle n'est pas en jeu (cas `play-gear-jackie`).
    // Elle entend qu'il équipe un Gear bleu (Tetratronic Rippler), pas un rouge (Mantis Blades). Le porteur
    // `s1-l1` est redressé face visible pour que l'équipement soit legal.
    let mut state = main_state();
    state["activeSeat"] = json!(1);
    state["request"] = json!({"seat": 1, "kind": "main_phase"});
    state["seats"][1]["zones"]["legends"][0]["faceUp"] = json!(true);
    state["seats"][1]["zones"]["eddies"] = json!([card("s1-m90", "corpo-security", 1, true)]);
    state["seats"][1]["zones"]["hand"][0]["card"] = json!("tetratronic-rippler");
    // Le Gear bleu est entendu (cas `play-gear-jackie`) : la marque s'écrit, rien ne pend. La réponse servie est
    // assertée ici aussi — un refus (422) ou un 400 ne la satisfait pas.
    let played = served(answer(&state, 1, "play_gear:s1-m01,s1-l1"));
    assert_eq!(heard(&played), (0, 1));
    assert_eq!(played["paid"], json!(["s1-m90"]));
    // Un Gear rouge (Mantis Blades, cas `play-gear-jackie-red`) n'est pas entendu : rien ne s'écrit ni ne pend.
    state["seats"][1]["zones"]["hand"][1]["card"] = json!("mantis-blades");
    let played = served(answer(&state, 1, "play_gear:s1-m02,s1-l1"));
    assert_eq!(heard(&played), (0, 0));
    assert_eq!(played["paid"], json!(["s1-m90"]));
    assert_eq!(played["skipped"], json!([]));
    let legends = &played["state"]["payload"]["seats"][1]["zones"]["legends"];
    let last = &legends[legends.as_array().unwrap().len() - 1];
    assert_eq!(last["equippedTo"], json!("s1-l1"));

    // Un Gear qui entend « this Unit or Legend is spent » porté par `s0-l3` : la Legend dépensée pour payer
    // Deadman Transmitter (3 €$) est entendue (cas `play-gear-heard-spent` du même vecteur) ; Riot Shield,
    // payé par les seules Eddies, est servi.
    let mut state = main_state();
    let mut gear = card("s0-m80", "zetatech-faceplate", 0, false);
    gear["faceUp"] = json!(true);
    gear["equippedTo"] = json!("s0-l3");
    state["seats"][0]["zones"]["legends"].as_array_mut().unwrap().push(gear);
    let played = served(answer(&state, 0, "play_gear:s0-m92,s0-m90"));
    assert_eq!(heard(&played), (1, 0));
    assert_eq!(played["paid"], json!(["s0-m02", "s0-m03", "s0-l3"]));
    assert!(matches!(
        answer(&state, 0, "play_gear:s0-m19,s0-m90"),
        Outcome::Answered(_)
    ));
}
