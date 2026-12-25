//! La vue d'un siège (cyberpunk E12/2.4) comparée à l'octet au vecteur écrit par la projection PHP
//! (`tests/view-vector.json`, figé) : cinquante-trois états,
//! chacun lu par ses lecteurs. **Avec `step_vector.rs` et `journal_vector.rs`, c'est tout ce qui tient le masquage** : aucun
//! contrôle ne relit chaque rang des parties entières depuis le retrait du moteur PHP (E12/5.3).
//!
//! Une clef que la vue gagne se vérifie ici à la main : rien ne réécrit le vecteur.

use engine_core::{EngineRequest, GameEngine, GameRoute, Outcome};
use engine_cyberpunk::CyberpunkEngine;
use engine_cyberpunk::cards::CardBook;
use engine_cyberpunk::effect::sights;
use engine_cyberpunk::state::{self, CURRENT, GameState};
use engine_cyberpunk::view::HiddenCards;
use serde_json::{Map, Value, json};

const READERS: [(&str, Option<i64>); 3] = [("seat0", Some(0)), ("seat1", Some(1)), ("whole", None)];

fn vector() -> Map<String, Value> {
    let path = format!("{}/tests/view-vector.json", env!("CARGO_MANIFEST_DIR"));
    serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap()
}

fn view(state: &str, seat: Option<i64>) -> Outcome {
    let state: Value = serde_json::from_str(state).unwrap();
    let body = json!({"state": {"version": CURRENT, "payload": state}, "seat": seat, "action": null});

    CyberpunkEngine.handle(&EngineRequest {
        route: GameRoute::View,
        body: body.as_object().unwrap().clone(),
    })
}

/// La vue sans ce qu'elle ajoute à la projection : `action`, sa dernière clef.
fn projected(served: &str) -> String {
    let end = served.rfind(",\"action\":null").expect("la vue rend `action`");
    format!("{}}}", &served[..end])
}

#[test]
fn chaque_etat_du_vecteur_a_la_vue_du_php() {
    let (mut served, mut raised) = (0, 0);
    for (name, case) in &vector() {
        for (reader, seat) in READERS {
            match (view(case["state"].as_str().unwrap(), seat), case["error"].as_str()) {
                (Outcome::Answered(view), None) => {
                    let expected = case["views"][reader].as_str().unwrap();
                    assert_eq!(projected(view.as_str()), expected, "{name}, {reader}");
                    served += 1;
                }
                (Outcome::BadRequest { message }, Some(expected)) => {
                    assert_eq!(message, expected, "{name}, {reader}");
                    raised += 1;
                }
                (other, _) => panic!("{name}, {reader} : {other:?}"),
            }
        }
    }
    assert_eq!((served, raised), (150, 9));
}

/// E14/0.3 : un corps de l'attaque ou du combat remplacé, parti dans une zone que le siège ne voit pas, est nommé par sa
/// place ; dans sa propre main, par son identité.
#[test]
fn un_corps_parti_dans_une_zone_cachee_est_nomme_par_sa_place() {
    let vector = vector();
    let read = |name: &str, seat: Option<i64>| -> Value {
        let Outcome::Answered(view) = view(vector[name]["state"].as_str().unwrap(), seat) else {
            panic!("{name} : la vue n'est pas servie");
        };
        serde_json::from_str(view.as_str()).unwrap()
    };
    for (seat, attacker, target) in [
        (Some(0), "s1-deck-31", "s0-m04"),
        (Some(1), "s1-deck-31", "s0-hand-06"),
        (None, "s1-m01", "s0-m04"),
    ] {
        let view = read("attack-bodies-hidden", seat);
        for attack in [&view["state"]["attack"], &view["awaiting"]["attack"]] {
            assert_eq!(
                (&attack["attacker"], &attack["target"]),
                (&json!(attacker), &json!(target))
            );
        }
        let question = format!("{attacker} attaque {target}. Réagir ?");
        assert_eq!(view["awaiting"]["question"], json!(question));
    }
    for (seat, attacker, target) in [
        (Some(0), "s0-m90", "s1-deck-35"),
        (Some(1), "s0-hand-06", "s1-deck-35"),
        (None, "s0-m90", "s1-u1"),
    ] {
        let state = &read("fight-bodies-hidden", seat)["state"];
        for fight in [&state["attack"], &state["effects"]["replaced"][0]["fight"]] {
            assert_eq!(
                (&fight["attacker"], &fight["target"]),
                (&json!(attacker), &json!(target))
            );
        }
    }
}

/// Ce que le siège ne voit pas, lu de la zone et de la face seules : aucun état du vecteur ne montre une carte.
fn unseen(state: &GameState, viewer: i64) -> Vec<String> {
    let mut unseen = Vec::new();
    for seat in &state.seats {
        let zones = &seat.zones;
        let hand = zones.hand.iter().filter(|_| seat.seat != viewer);
        let turned = [
            &zones.field,
            &zones.legends,
            &zones.eddies,
            &zones.trash,
            &zones.removed,
        ];
        let turned = turned.into_iter().flatten().filter(|card| !card.face_up);
        for card in hand.chain(&zones.deck).chain(turned) {
            unseen.push(card.id.clone());
        }
    }

    unseen
}

#[test]
fn aucune_carte_cachee_ni_la_graine_n_est_dans_la_vue_d_un_siege() {
    let book = CardBook::shared().unwrap();
    let mut looked = 0;
    for (name, case) in vector().iter().filter(|(_, case)| case["error"].is_null()) {
        let state = state::read(CURRENT, case["state"].as_str().unwrap()).unwrap();
        for seat in [0, 1] {
            let Outcome::Answered(view) = view(case["state"].as_str().unwrap(), Some(seat)) else {
                panic!("{name} : la vue n'est pas servie");
            };
            let texts: Vec<&str> = view.as_str().split('"').collect();
            let hidden = HiddenCards::of(&state, seat, book).unwrap();
            // Une carte que l'effet en cours montre au siège n'est pas cachée, tant qu'il la montre.
            let shown = sights::of(&state, book).unwrap();
            let shown = |id: &String| shown.get(id.as_str()).is_some_and(|watcher| watcher.is(seat));
            for id in unseen(&state, seat).into_iter().filter(|id| !shown(id)) {
                assert!(hidden.hides(&id), "{name}, siège {seat} : {id} n'est pas cachée");
                assert!(
                    !texts.contains(&id.as_str()),
                    "{name}, siège {seat} : {id} est dans la vue"
                );
                looked += 1;
            }
            for key in ["seed", "randomDraws"] {
                assert!(!texts.contains(&key), "{name}, siège {seat} : `{key}` est dans la vue");
            }
        }
    }
    assert!(looked > 0);
}

/// Un Program qui interdit d'attaquer (2.6), puis remis sous un deck : la raison reste, sans la carte ni son nom, pour
/// les deux sièges (5.5.4) ; l'état lu en entier garde les deux.
#[test]
fn une_interdiction_partie_dans_un_deck_ne_nomme_plus_sa_carte() {
    let mut state: Value = serde_json::from_str(vector()["attacker-away"]["state"].as_str().unwrap()).unwrap();
    let deck = state["seats"][1]["zones"]["deck"].as_array_mut().unwrap();
    let gone = deck.last_mut().unwrap();
    gone["card"] = json!("chrome-reverie");
    let source = json!({"id": gone["id"], "card": "chrome-reverie", "owner": 1, "seat": null, "zone": null,
        "faceUp": true, "power": null});
    state["effects"]["lasting"] = json!([{"source": source, "controller": 1, "line": 0, "at": "effects.0",
        "cards": ["s0-m04"], "amount": null, "duration": "until_your_next_turn", "while": null, "turn": state["turn"]}]);
    let written = state.to_string();
    let named =
        json!({"cause": "prohibition", "card": "chrome-reverie", "text": "ne peut pas attaquer · Chrome Reverie"});
    let hidden = json!({"cause": "prohibition", "card": null, "text": "ne peut pas attaquer"});
    for (seat, reason) in [(Some(0), &hidden), (Some(1), &hidden), (None, &named)] {
        let Outcome::Answered(served) = view(&written, seat) else {
            panic!("la vue n'est pas servie");
        };
        let served: Value = serde_json::from_str(served.as_str()).unwrap();
        let bodies = served["board"]["seats"][0]["bodies"].as_array().unwrap();
        let body = bodies.iter().find(|body| body["id"] == "s0-m04").unwrap();
        assert_eq!(
            (&body["cannotAttack"], &body["cannotAttackReason"]),
            (&json!("2.6"), reason)
        );
    }
}
