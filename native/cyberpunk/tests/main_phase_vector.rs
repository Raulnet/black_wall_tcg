//! L'offre de la Main Phase (cyberpunk E11/4.1) : `TurnOffer::offer()` servi par la route `legal-actions`, contre le
//! vecteur que le moteur PHP a rendu (`tests/turn/main-phase-vector.json`, écrit par
//! `tests/turn/main-phase-vector.php`) — les cas de l'inventaire D.1 de la fiche, cartes réelles du corpus et
//! contre-cas compris. Chaque offre est comparée À L'OCTET, et les assertions épinglent en plus, cas par cas,
//! l'action qui doit y figurer ou n'y figurer pas : une casse qui déplace une action d'une règle à une autre rougit.
//!
//! Les contre-cas d'identité sont dans le vecteur même : une autre carte que la porteuse (`sell-corpo-sans-tag`),
//! le côté opposé (`call-panam-rival`, `carnage-gigs-rival`, `go-solo-riot-rival-5` contre `go-solo-riot-chez-soi`),
//! la valeur à la borne (`carnage-borne-7`, `go-solo-riot-rival-5` contre `go-solo-riot-rival-7`).

use engine_core::{EngineRequest, GameEngine, GameRoute, Outcome};
use engine_cyberpunk::CyberpunkEngine;
use engine_cyberpunk::state::CURRENT;
use serde_json::{Value, json};

fn vector() -> Value {
    let path = format!("{}/tests/turn/main-phase-vector.json", env!("CARGO_MANIFEST_DIR"));
    serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap()
}

fn offer(payload: &Value) -> Outcome {
    let body = json!({ "state": { "version": CURRENT, "payload": payload } });
    let Value::Object(body) = body else { unreachable!() };
    CyberpunkEngine.handle(&EngineRequest {
        route: GameRoute::LegalActions,
        body,
    })
}

/// Les identifiants de l'offre rendue, dans l'ordre servi.
fn ids(text: &str) -> Vec<String> {
    let result: Value = serde_json::from_str(text).unwrap();
    result["offer"]["legalActions"]
        .as_array()
        .unwrap()
        .iter()
        .map(|action| action["id"].as_str().unwrap().to_owned())
        .collect()
}

#[test]
fn l_offre_de_la_main_phase_est_celle_du_php() {
    let vector = vector();
    let mut compared = 0;
    for (name, case) in vector.as_object().unwrap() {
        if name == "balayage" {
            continue; // le balayage P1 a son propre test
        }
        let payload: Value = serde_json::from_str(case["state"].as_str().unwrap()).unwrap();
        let Outcome::Answered(text) = offer(&payload) else {
            panic!("{name} : l'offre n'est pas servie")
        };
        // À l'octet, d'abord.
        assert_eq!(text.as_str(), case["offer"].as_str().unwrap(), "{name}, l'offre");
        compared += 1;

        // Puis les discriminations que le cas épingle.
        let served = ids(text.as_str());
        let (present, absent): (&[&str], &[&str]) = match name.as_str() {
            "sell-corpo-sans-tag" => (&["sell_for_turn:s0-m90"], &["sell_for_turn:s0-m91"]),
            "sell-deja-fait" => (&[], &["sell_for_turn:s0-m90", "sell_for_turn:s0-m91"]),
            "call-panam-rival" => (&[], &["call_legend:s0-l1"]),
            "gear-porteurs-discrimines" => (
                &["play_gear:s0-m90,s0-m91", "play_gear:s0-m90,s0-l1"],
                &[
                    "play_gear:s0-m90,s0-m92", // le Gear équipé n'est pas un porteur
                    "play_gear:s0-m90,s0-l2",  // la Legend face cachée non plus
                    "play_gear:s0-m90,s1-m90", // ni une Unit du rival
                ],
            ),
            "carnage-gigs-amis" => (&["play_program:s0-m90"], &[]),
            "carnage-gigs-rival" => (&[], &["play_program:s0-m90"]),
            "carnage-borne-7" => (&[], &["play_program:s0-m90"]),
            "go-solo-v-5" => (&["go_solo:s0-l1"], &["play_legend:s0-l1"]),
            "go-solo-riot-rival-5" => (&[], &["go_solo:s0-l1"]),
            "go-solo-riot-rival-7" => (&["go_solo:s0-l1"], &[]),
            "go-solo-riot-chez-soi" => (&["go_solo:s0-l1"], &[]),
            "go-solo-sans-keyword" => (&[], &["go_solo:s0-l1", "play_legend:s0-l1"]),
            "nocturne-o2-nomme" => (&["go_solo:s0-l1"], &[]),
            "nocturne-o2-autre-legende" => (&[], &["go_solo:s0-l1"]),
            // Review 4.1 (P2) : l'offre du contrat `pass_turn`, rendue par le script PHP — la comparaison
            // à l'octet EST la preuve, aucune discrimination de plus.
            "pass-turn-contract-offre" => (&[], &[]),
            other => panic!("cas inconnu : {other}"),
        };
        for id in present {
            assert!(
                served.iter().any(|one| one == id),
                "{name} : {id} devrait être offert ({served:?})"
            );
        }
        for id in absent {
            assert!(
                !served.iter().any(|one| one == id),
                "{name} : {id} ne devrait pas être offert ({served:?})"
            );
        }
    }
    // Quinze cas hors balayage : quatorze cas D.1 et l'offre du contrat `pass_turn` (review 4.1, P2),
    // toutes comparées à l'octet, chaque discrimination épinglée.
    assert_eq!(compared, 15);
}

/// Review 4.1 (P1) — le balayage des cartes du corpus absentes des neuf listes : chaque absente posée là où
/// son type le permet, son offre rendue par le PHP comparée À L'OCTET. Si la lecture Rust d'une de leurs
/// lignes était plus étroite que celle du PHP, l'offre ENTIÈRE rendrait `501` : le compte l'assert.
#[test]
fn le_balayage_des_cartes_hors_listes_ne_rend_aucun_501() {
    let vector = vector();
    let balayage = &vector["balayage"];
    // Le compte des absentes, calculé par le script PHP (jamais recopié) : 63 cartes.
    assert_eq!(balayage["absentes"].as_i64().unwrap(), 63);
    let cases = balayage["cas"].as_object().unwrap();
    let (mut served, mut not_served) = (0, 0);
    for (name, case) in cases {
        let payload: Value = serde_json::from_str(case["state"].as_str().unwrap()).unwrap();
        match offer(&payload) {
            Outcome::Answered(text) => {
                assert_eq!(text.as_str(), case["offer"].as_str().unwrap(), "{name}, l'offre");
                served += 1;
            }
            Outcome::NotMigrated { .. } => {
                not_served += 1;
                eprintln!(
                    "{name} ({} {}) : offre non servie",
                    case["carte"].as_str().unwrap(),
                    case["pose"].as_str().unwrap()
                );
            }
            other => panic!("{name} : réponse inattendue ({other:?})"),
        }
    }
    // 118 cas (49 en main, 36 au terrain, 5 équipées, 14 face cachée, 14 face visible), tous servis.
    assert_eq!(cases.len(), 118);
    assert_eq!((served, not_served), (118, 0));
}
