//! Le Steal Step (cyberpunk E11/3.15) : `open_steal_step`, l'offre de `steal`, les réponses `steal_gig` et le pas
//! `steal`, comparés à l'octet au vecteur écrit par le moteur PHP (`tests/turn/steal-vector.json`, script du même nom).
//! Les cas `notPorted` épinglent aussi la fiche et un fragment du message de l'arbitre.

use engine_core::{EngineRequest, GameEngine, GameRoute, Outcome, Refusal};
use engine_cyberpunk::CyberpunkEngine;
use engine_cyberpunk::chance::Chance;
use engine_cyberpunk::referee::{Referee, Unserved};
use engine_cyberpunk::state::{self, CURRENT};
use serde_json::{Value, json};

fn vector() -> Value {
    let path = format!("{}/tests/turn/steal-vector.json", env!("CARGO_MANIFEST_DIR"));
    serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap()
}

fn handle(route: GameRoute, payload: &Value, extra: Value) -> Outcome {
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

fn advance(payload: &Value) -> Outcome {
    handle(GameRoute::Advance, payload, json!({}))
}

fn offer(payload: &Value) -> Outcome {
    handle(GameRoute::LegalActions, payload, json!({}))
}

fn answer(payload: &Value, seat: i64, action: &str) -> Outcome {
    handle(GameRoute::Answer, payload, json!({"seat": seat, "action": action}))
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

fn result(outcome: Outcome) -> Value {
    serde_json::from_str(&text(outcome)).unwrap()
}

fn payload(case: &Value) -> Value {
    serde_json::from_str(case["state"].as_str().unwrap()).unwrap()
}

fn advance_not_ported(payload: &Value) -> String {
    let state = state::read(CURRENT, &payload.to_string()).unwrap();
    let referee = Referee::new(Chance::for_game(state.seed, None).unwrap());
    match referee.advance(&state) {
        Err(Unserved::NotPorted(not_ported)) => not_ported.what,
        other => panic!("{other:?}"),
    }
}

fn answer_not_ported(payload: &Value, seat: i64, action: &str) -> String {
    let state = state::read(CURRENT, &payload.to_string()).unwrap();
    let referee = Referee::new(Chance::for_game(state.seed, None).unwrap());
    match referee.answer(&state, seat, action) {
        Err(Unserved::NotPorted(not_ported)) => not_ported.what,
        other => panic!("{action} : {other:?}"),
    }
}

#[test]
fn les_pas_les_offres_et_les_reponses_sont_ceux_du_php() {
    let vector = vector();
    let (mut advances, mut advances_not_ported) = (0, 0);
    let (mut offers, mut refused, mut answered, mut answers_not_ported) = (0, 0, 0, 0);
    for (name, case) in vector.as_object().unwrap() {
        let payload = payload(case);
        if let Some(expected) = case["advance"].as_str() {
            let outcome = advance(&payload);
            if let Some(fiche) = case["notPorted"].as_str() {
                assert!(not_migrated(&outcome), "{name} : {outcome:?}");
                let what = advance_not_ported(&payload);
                assert!(what.contains(&format!("fiche {fiche}")), "{name} : {what}");
                let fragment = case["fragment"].as_str().unwrap();
                assert!(
                    what.contains(fragment),
                    "{name} : `{what}` ne contient pas `{fragment}`"
                );
                advances_not_ported += 1;
            } else {
                assert_eq!(text(outcome), expected, "{name}");
                advances += 1;
            }
        }
        if let Some(expected) = case["offer"].as_str() {
            assert_eq!(text(offer(&payload)), expected, "{name}, l'offre");
            offers += 1;
            for expected in case["answers"].as_array().unwrap() {
                let seat = expected["seat"].as_i64().unwrap();
                let action = expected["action"].as_str().unwrap();
                let outcome = answer(&payload, seat, action);
                if let Some(fiche) = expected["notPorted"].as_str() {
                    assert!(not_migrated(&outcome), "{name}, {action} : {outcome:?}");
                    let what = answer_not_ported(&payload, seat, action);
                    assert!(what.contains(&format!("fiche {fiche}")), "{name}, {action} : {what}");
                    let fragment = expected["fragment"].as_str().unwrap();
                    assert!(
                        what.contains(fragment),
                        "{name}, {action} : `{what}` ne contient pas `{fragment}`"
                    );
                    answers_not_ported += 1;
                    continue;
                }
                if let Some(result) = expected["result"].as_str() {
                    assert_eq!(text(outcome), result, "{name}, {action}");
                    answered += 1;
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
    }
    // Quarante et un pas servis et aucun « non porté » : les sept que les gardes de la fiche 3.15 reconnaissaient
    // sans les exécuter (déclencheur propre, déclencheur d'un autre, filtre de power rencontré, première fois,
    // marque rétrospective, déclencheur créé, tag rencontré) sont servis depuis la fiche 3.29 et comparés à
    // l'octet, la power persistante de l'attaquant et StealsFewer depuis la fiche 3.25 (fewer, fewer-choice,
    // persistent-power), les remplacements depuis la fiche 3.26 (replacement-new-open, replacement-waiting-open,
    // replacement-declined, replacement-declined-then-new-open, replacement-prevented) et les onze lus depuis la
    // fiche 3.27 (restriction, restriction-choice, restriction-gt-mixed, restriction-gt-low, restriction-legend,
    // restriction-legend-low, restriction-unit, restriction-legend-unit, restriction-no-filters — review 3.27,
    // C1 et C5 : des dés qui discriminent chaque lecture fausse du filtre, et le nœud sans filtres qui barre
    // tout dé —, plus les croisements du rebase restriction-fewer et restriction-fewer-capped, restriction de vol
    // croisée avec StealsFewer et le plafond des Gigs) ; six offres, six refus et sept réponses acceptées, aucune « non portée » — choisir le dé barré
    // reste accepté, le PHP faisant foi (les restrictions limitent le compte à choisir, pas les candidats).
    assert_eq!((advances, advances_not_ported), (41, 0));
    assert_eq!(offers, 6);
    assert_eq!((refused, answered, answers_not_ported), (6, 7, 0));
}

#[test]
fn les_des_bougent_ensemble_dans_l_ordre_choisi_en_gardant_proprietaire_et_valeur() {
    let vector = vector();
    let after = result(advance(&payload(&vector["move-two"])));
    assert_eq!(
        after["step"]["revealed"]["stolen"],
        json!([
            {"die": "s1-d6", "owner": 1, "value": 5},
            {"die": "s1-d4", "owner": 1, "value": 3}
        ])
    );
    let state = &after["state"]["payload"];
    let gigs = state["seats"][0]["zones"]["gig"].as_array().unwrap();
    assert_eq!(gigs.len(), 2);
    assert_eq!(gigs[0]["owner"], json!(1));
    assert_eq!(gigs[0]["shape"], json!("d6"));
    assert_eq!(gigs[0]["value"], json!(5));
    assert_eq!(gigs[1]["shape"], json!("d4"));
    assert!(state["seats"][1]["zones"]["gig"].as_array().unwrap().is_empty());
    assert_eq!(state["attack"], Value::Null);
    assert_eq!(state["request"], json!({"seat": 0, "kind": "main_phase"}));

    let cross = result(advance(&payload(&vector["move-cross-owner"])));
    assert_eq!(
        cross["step"]["revealed"]["stolen"],
        json!([{"die": "s0-d6", "owner": 0, "value": 5}])
    );
    let cross_state = &cross["state"]["payload"];
    assert_eq!(cross_state["seats"][0]["zones"]["gig"][0]["owner"], json!(0));
    assert_eq!(cross_state["seats"][0]["zones"]["gig"][0]["value"], json!(5));
    assert!(cross_state["seats"][1]["zones"]["gig"].as_array().unwrap().is_empty());

    let empty = result(advance(&payload(&vector["empty-area-positive-power"])));
    assert_eq!(empty["step"]["step"], json!("steal"));
    assert_eq!(empty["step"]["revealed"], json!({"stolen": []}));
    assert_eq!(
        empty["state"]["payload"]["request"],
        json!({"seat": 0, "kind": "main_phase"})
    );
}

#[test]
fn la_victoire_d_overtime_est_instantanee_et_hors_overtime_le_vol_continue() {
    let vector = vector();
    let won = result(advance(&payload(&vector["overtime-win"])));
    assert_eq!(
        won["state"]["payload"]["result"],
        json!({"winner": 0, "cause": "overtime"})
    );
    assert_eq!(won["state"]["payload"]["request"], Value::Null);
    assert_eq!(won["state"]["payload"]["attack"], Value::Null);

    let continued = result(advance(&payload(&vector["seven-outside-overtime"])));
    assert_eq!(continued["state"]["payload"]["result"], Value::Null);
    assert_eq!(
        continued["state"]["payload"]["request"],
        json!({"seat": 0, "kind": "main_phase"})
    );
}

#[test]
fn un_remplacement_deja_applique_empeche_le_depart_et_efface_sa_marque() {
    let vector = vector();
    let after = result(advance(&payload(&vector["replacement-prevented"])));
    assert_eq!(
        after["step"]["revealed"],
        json!({"stolen": [], "prevented": [{"owner": 1, "shape": "d4"}]})
    );
    let state = &after["state"]["payload"];
    assert_eq!(state["seats"][0]["zones"]["gig"], json!([]));
    assert_eq!(state["seats"][1]["zones"]["gig"].as_array().unwrap().len(), 1);
    assert_eq!(state["effects"]["replaced"], json!([]));
    assert_eq!(state["request"], json!({"seat": 0, "kind": "main_phase"}));

    let declined = result(advance(&payload(&vector["replacement-declined"])));
    assert_eq!(declined["step"]["revealed"]["stolen"].as_array().unwrap().len(), 1);
    assert_eq!(declined["state"]["payload"]["effects"]["replaced"], json!([]));

    let mixed = result(advance(&payload(&vector["replacement-mixed"])));
    assert_eq!(
        mixed["step"]["revealed"],
        json!({
            "stolen": [{"die": "s1-d6", "owner": 1, "value": 5}],
            "prevented": [{"owner": 1, "shape": "d4"}]
        })
    );
    let mixed_state = &mixed["state"]["payload"];
    assert_eq!(mixed_state["seats"][0]["zones"]["gig"][0]["shape"], json!("d6"));
    assert_eq!(mixed_state["seats"][1]["zones"]["gig"][0]["shape"], json!("d4"));
    assert_eq!(mixed_state["effects"]["replaced"], json!([]));
}
