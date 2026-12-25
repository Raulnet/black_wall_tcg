//! La route `concede` (cyberpunk E12/3.4), comparée au vecteur écrit par le moteur PHP retiré (`tests/concede-vector.json`,
//! figé) : à chaque rang des 81 parties mesurées et des parties déclarées, rejouées par l'arbitre, un siège
//! concède — le 0 aux rangs pairs, le 1 aux impairs — ; sur chaque fin, les deux sont refusés. Puis les états écrits à la
//! main de `concession-vector.json`, envoyés à la route. Le harnais de parité pose les deux sièges à chaque état au
//! repos, à travers le service : c'est lui qui nomme l'endroit d'un écart, le vecteur ne disant que la partie.

#[path = "frozen/version.rs"]
mod version;

use std::collections::BTreeMap;

use engine_core::{EngineRequest, GameEngine, GameRoute, Outcome};
use engine_cyberpunk::CyberpunkEngine;
use engine_cyberpunk::cards::CardBook;
use engine_cyberpunk::chance::Chance;
use engine_cyberpunk::deck;
use engine_cyberpunk::policy::CpuBehaviour;
use engine_cyberpunk::referee::{Advanced, Referee};
use engine_cyberpunk::setup;
use engine_cyberpunk::state::{CURRENT, GameState};
use serde_json::{Map, Value, json};
use sha2::{Digest, Sha256};

/// Un moment, et le nombre de rangs où chaque siège y concède.
type Moments = BTreeMap<String, [u64; 2]>;

fn vector(name: &str) -> Value {
    let path = format!("{}/tests/{name}.json", env!("CARGO_MANIFEST_DIR"));
    serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap()
}

fn handle(body: &Value) -> Outcome {
    CyberpunkEngine.handle(&EngineRequest {
        route: GameRoute::Concede,
        body: body.as_object().unwrap().clone(),
    })
}

/// Un état comme une route le reçoit.
fn versioned(payload: Value) -> Value {
    json!({ "version": CURRENT, "payload": payload })
}

fn concede(state: &Value, seat: i64) -> Outcome {
    handle(&json!({ "state": state, "seat": seat }))
}

/// Un `422 game_over`, sa règle et son message.
fn over(state: &Value, seat: i64) -> Value {
    match concede(state, seat) {
        Outcome::Refused(refusal) => {
            assert_eq!(refusal.code, "game_over");
            json!({ "rule": refusal.rule, "message": refusal.message })
        }
        other => panic!("{other:?}"),
    }
}

/// Où une partie en est, lu comme le vecteur la nomme.
fn met(state: &Value, seat: usize, moments: &mut Moments) {
    let effects = &state["effects"];
    let named = |value: &Value, none: &str| value.as_str().unwrap_or(none).to_owned();
    let found = [
        (true, format!("phase:{}", named(&state["phase"], "setup"))),
        (true, format!("request:{}", named(&state["request"]["kind"], "none"))),
        (
            !state["attack"].is_null(),
            format!("attack:{}", named(&state["attack"]["step"], "")),
        ),
        (effects["pending"] != json!([]), "effect:pending".to_owned()),
        (!effects["resolving"].is_null(), "effect:resolving".to_owned()),
        (!effects["suspended"].is_null(), "effect:suspended".to_owned()),
        (state["overtime"] == json!(true), "overtime".to_owned()),
    ];
    for (_, moment) in found.into_iter().filter(|(holds, _)| *holds) {
        moments.entry(moment).or_default()[seat] += 1;
    }
}

/// L'arbitre d'une partie : sa graine, ou les tirages de sa déclaration.
fn referee(origin: &GameState, declared: Option<&Map<String, Value>>) -> Referee {
    let draws = declared.map(|declared| setup::declared_draws(declared, origin).unwrap());
    let rolls = declared.map(|declared| setup::declared_gig_rolls(declared).unwrap());
    let chance = Chance::for_game(origin.seed, draws).unwrap();

    Referee::new(chance.with_gig_rolls(rolls.unwrap_or_default()))
}

/// Une partie rejouée par l'arbitre, un siège concédant par la route à chaque rang ; la partie, elle, continue.
fn replay(lists: &Value, game: &Value, moments: &mut Moments) {
    let name = game["name"].as_str().unwrap();
    let declared = game["declared"].as_object();
    let deck = |seat: usize| {
        let list = &lists[game["decks"][seat].as_str().unwrap()];
        deck::read(list.as_str().unwrap(), CardBook::shared().unwrap()).unwrap()
    };
    let mut state = setup::origin(&deck(0), &deck(1), game["seed"].as_i64());
    let referee = referee(&state, declared);
    let baseline = CpuBehaviour::Baseline.profile().unwrap();
    let (mut ranks, mut hash, mut answers) = (0_usize, Sha256::new(), [0_u64; 2]);
    while state.result.is_none() {
        let seat = ranks % 2;
        let sent = versioned(serde_json::to_value(&state).unwrap());
        met(&sent["payload"], seat, moments);
        match concede(&sent, i64::try_from(seat).unwrap()) {
            Outcome::Answered(result) => hash.update(version::as_hashed(result.as_str())),
            other => panic!("{name}, rang {ranks}, siège {seat} : {other:?}"),
        }
        ranks += 1;
        let rested = match referee.advance_owned(state).unwrap() {
            Advanced::Taken(step) => {
                state = step.state;
                continue;
            }
            Advanced::Rest(rested) => rested,
        };
        let seat = rested.request.as_ref().unwrap().seat;
        let action = match declared {
            Some(declared) => {
                let given = &mut answers[usize::try_from(seat).unwrap()];
                *given += 1;
                setup::declared_answer(declared, seat, *given - 1).unwrap()
            }
            None => {
                let offer = referee.offer(&rested).unwrap().unwrap();
                Some(baseline.answer(&offer).unwrap().action_id)
            }
        };
        let Some(action) = action else {
            state = rested; // la déclaration n'a plus de réponse
            break;
        };
        let answer = referee.answer_owned(rested, seat, &action).unwrap();
        assert!(answer.fact.is_some(), "{name}, {action} : {:?}", answer.verdict);
        state = answer.state;
    }

    let sha256: String = hash.finalize().iter().map(|byte| format!("{byte:02x}")).collect();
    assert_eq!(
        (json!(ranks), json!(sha256)),
        (game["ranks"].clone(), game["sha256"].clone()),
        "{name}"
    );
    let refused = if state.result.is_some() {
        let ended = versioned(serde_json::to_value(&state).unwrap());
        json!([over(&ended, 0), over(&ended, 1)])
    } else {
        Value::Null
    };
    assert_eq!(refused, game["refused"], "{name}");
}

#[test]
fn un_siege_concede_a_chaque_rang_comme_en_php() {
    let vector = vector("concede-vector");
    let games = vector["games"].as_array().unwrap();
    assert_eq!(games.len(), 94);
    let mut moments = Moments::new();
    std::thread::scope(|scope| {
        let chunks: Vec<_> = games
            .chunks(8)
            .map(|chunk| {
                let lists = &vector["lists"];
                scope.spawn(move || {
                    let mut moments = Moments::new();
                    for game in chunk {
                        replay(lists, game, &mut moments);
                    }
                    moments
                })
            })
            .collect();
        for chunk in chunks {
            for (moment, [first, second]) in chunk.join().unwrap() {
                let ranks = moments.entry(moment).or_default();
                *ranks = [ranks[0] + first, ranks[1] + second];
            }
        }
    });
    assert_eq!(json!(moments), vector["moments"]);
}

/// Les états écrits à la main (`concession-vector.json`, tenu en fonction pure par `tests/concession.rs`) : le siège qui
/// n'existe pas y est une requête fausse, une partie finie un refus de la règle de SA fin.
#[test]
fn les_etats_ecrits_a_la_main_passent_par_la_route() {
    let vector = vector("concession-vector");
    for (name, case) in vector.as_object().unwrap() {
        let payload: Value = serde_json::from_str(case["state"].as_str().unwrap()).unwrap();
        let state = versioned(payload);
        let seat = case["seat"].as_i64().unwrap();
        match concede(&state, seat) {
            Outcome::Answered(result) => {
                let expected = format!(
                    r#"{{"result":{{"winner":{},"cause":"concession","rule":"1.16"}},"state":{{"version":"{CURRENT}","payload":{}}}}}"#,
                    1 - seat,
                    case["result"].as_str().unwrap()
                );
                assert_eq!(result.as_str(), expected, "{name}");
            }
            Outcome::Refused(refusal) => {
                let rule = match name.as_str() {
                    "already-ended-seven-gigs" => "1.10",
                    "already-ended-concession" => "1.16",
                    other => panic!("{other} refusé"),
                };
                assert_eq!(
                    (refusal.code.as_str(), refusal.rule.as_deref()),
                    ("game_over", Some(rule))
                );
                assert_eq!(json!(refusal.message), case["error"], "{name}");
            }
            Outcome::BadRequest { message } => {
                assert_eq!((name.as_str(), &json!(message)), ("bad-seat", &case["error"]));
            }
            other => panic!("{name} : {other:?}"),
        }
    }
}

#[test]
fn un_corps_faux_est_une_requete_fausse() {
    let vector = vector("concession-vector");
    let payload: Value = serde_json::from_str(vector["main-phase"]["state"].as_str().unwrap()).unwrap();
    let state = versioned(payload);
    let bad = |body: Value| match handle(&body) {
        Outcome::BadRequest { message } => message,
        other => panic!("{other:?}"),
    };

    // `null` n'est pas un siège qui concède, au contraire des routes qui lisent.
    for seat in [Value::Null, json!("0"), json!(0.5)] {
        assert_eq!(bad(json!({ "state": state, "seat": seat })), "« seat » est un entier");
    }
    assert_eq!(
        bad(json!({ "state": state, "seat": 0, "declared": null })),
        "les clefs attendues sont state, seat ; manquantes : [], inconnues : [declared]"
    );
}
