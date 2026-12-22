//! Jouer un Gear (cyberpunk E11/3.8) : la réponse `play_gear` à la demande `main_phase`, servie par la route `answer`,
//! contre le vecteur que le moteur PHP a rendu (`tests/turn/play-gear-vector.json`, écrit par
//! `tests/turn/play-gear-vector.php`) — chaque refus (`422`, sa règle et son message, le porteur compris) et chaque
//! Gear équipé (`200` : le fait, `paid`, `skipped`, l'état), à l'octet ; le relevé des Gears dont l'équipement sauterait
//! une ligne héritée, égal à celui du PHP. Les évènements `play` ou `spend` qu'une carte entend sont servis depuis la
//! fiche 3.29 (comparés à l'octet par `tests/events_vector.rs`) ; reste « non porté » un coût qu'une ligne changerait.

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

fn not_migrated(outcome: &Outcome) -> bool {
    matches!(outcome, Outcome::NotMigrated { .. })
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
    let vector = vector();
    for name in ["main", "broke"] {
        let case = &vector[name];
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
fn une_ligne_heritee_non_executee_n_est_pas_portee() {
    // `Persistents::inheritsUnexecuted()` du PHP : seul Zhuo: Maine's Answer, dont la ligne héritée n'est pas lue.
    let vector = vector();
    let inherits = vector["inheritsUnexecuted"].as_object().unwrap();
    assert_eq!(inherits.len(), 19);
    let skipped: Vec<&String> = inherits
        .iter()
        .filter(|(_, v)| v.as_bool() == Some(true))
        .map(|(k, _)| k)
        .collect();
    assert_eq!(skipped, ["zhuo-maine-s-answer"]);

    let mut state = main_state();
    state["seats"][0]["zones"]["hand"][3]["card"] = json!("zhuo-maine-s-answer");
    state["seats"][0]["zones"]["eddies"]
        .as_array_mut()
        .unwrap()
        .push(card("s0-m80", "corpo-security", 0, true));
    assert!(not_migrated(&answer(&state, 0, "play_gear:s0-m19,s0-m90")));
}

#[test]
fn un_cout_change_n_est_pas_porte() {
    // Zetatech Berserk imprime « Play this Gear for -1 €$ for each friendly face-up Legend » (fiche 3.25).
    let mut state = main_state();
    state["seats"][0]["zones"]["hand"][3]["card"] = json!("zetatech-berserk");
    assert!(not_migrated(&answer(&state, 0, "play_gear:s0-m19,s0-m90")));

    // Viktor Vektor: Drop Your Illusions (« Play your first Gear each turn for -N €$ ») dans la partie : le coût de
    // Riot Shield n'est plus son coût imprimé (`Gestures::playCost()`, fiche 3.25), où que Viktor soit.
    let mut state = main_state();
    state["seats"][1]["zones"]["deck"][0]["card"] = json!("viktor-vektor-drop-your-illusions");
    assert!(not_migrated(&answer(&state, 0, "play_gear:s0-m19,s0-m90")));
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
