//! La route `decide` (cyberpunk E12/2.2), comparée au vecteur écrit par le moteur PHP retiré (`tests/decide-vector.json`, figé
//!) : chaque décision des 81 parties mesurées et des parties déclarées, l'état de chaque demande envoyé à la
//! route, puis ses refus ; et les dix parties de `random` (E12/2.3), de même, puis par la route `play`. Le harnais de parité rejoue la même comparaison à travers le service, décision par décision :
//! c'est lui qui nomme le rang d'un écart, le vecteur ne disant que la partie.

use std::collections::BTreeMap;

use engine_core::{EngineRequest, GameEngine, GameRoute, Outcome};
use engine_cyberpunk::CyberpunkEngine;
use engine_cyberpunk::chance::Chance;
use engine_cyberpunk::referee::{Advanced, Referee};
use engine_cyberpunk::state;
use serde_json::{Value, json};
use sha2::{Digest, Sha256};

fn vector() -> Value {
    let path = format!("{}/tests/decide-vector.json", env!("CARGO_MANIFEST_DIR"));
    serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap()
}

fn handle(route: GameRoute, body: &Value) -> Outcome {
    CyberpunkEngine.handle(&EngineRequest {
        route,
        body: body.as_object().unwrap().clone(),
    })
}

fn answered(route: GameRoute, body: &Value) -> String {
    match handle(route, body) {
        Outcome::Answered(result) | Outcome::Measured { result, .. } => result.as_str().to_owned(),
        other => panic!("{other:?}"),
    }
}

fn bad(body: &Value) -> String {
    match handle(GameRoute::Decide, body) {
        Outcome::BadRequest { message } => message,
        other => panic!("{other:?}"),
    }
}

/// La règle et le message d'un `422 action_refused`.
fn refused(body: &Value) -> (Value, Value) {
    match handle(GameRoute::Decide, body) {
        Outcome::Refused(refusal) => {
            assert_eq!(refusal.code, "action_refused");
            (json!(refusal.rule), json!(refusal.message))
        }
        other => panic!("{other:?}"),
    }
}

/// Ce que la route `origin` rend sous `state`.
fn origin(vector: &Value, decks: &Value, seed: &Value, declared: &Value) -> Value {
    let list = |seat: usize| {
        let name = decks[seat].as_str().unwrap();
        json!({ "name": name, "list": vector["lists"][name] })
    };
    let body = json!({ "decks": [list(0), list(1)], "seed": seed, "declared": declared });
    let result: Value = serde_json::from_str(&answered(GameRoute::Origin, &body)).unwrap();
    result["state"].clone()
}

/// Le corps de `decide` quand un comportement répond.
fn by(behaviour: &str, state: Value, seat: i64) -> Value {
    json!({ "state": state, "declared": null, "seat": seat, "behaviour": behaviour, "answered": null })
}

fn by_baseline(state: Value, seat: i64) -> Value {
    by("baseline", state, seat)
}

/// Les décisions d'une partie, comme le vecteur les compte.
#[derive(Default)]
struct Told {
    decisions: usize,
    decided_by: BTreeMap<String, usize>,
    hash: Sha256,
}

impl Told {
    /// Ajoute un `result` de la route, et rend l'action choisie.
    fn push(&mut self, result: &str) -> Option<String> {
        let decision: Value = serde_json::from_str::<Value>(result).unwrap()["decision"].take();
        let by = decision["decidedBy"].as_str().unwrap_or("none").to_owned();
        self.decisions += 1;
        *self.decided_by.entry(by).or_default() += 1;
        self.hash.update(result);
        decision["actionId"].as_str().map(str::to_owned)
    }

    fn assert_is(self, expected: &Value, game: &str) {
        let sha256: String = self.hash.finalize().iter().map(|byte| format!("{byte:02x}")).collect();
        assert_eq!(json!(self.decisions), expected["decisions"], "{game}");
        assert_eq!(json!(self.decided_by), expected["decidedBy"], "{game}");
        assert_eq!(json!(sha256), expected["sha256"], "{game}");
    }
}

/// Une partie à graine jouée par l'arbitre, chaque réponse étant celle que la route rend de l'état écrit.
fn play(vector: &Value, decks: &Value, seed: &Value, behaviour: &str) -> (Told, Vec<Value>) {
    let origin = origin(vector, decks, seed, &Value::Null);
    let mut state = state::read_value(origin["version"].as_str().unwrap(), origin["payload"].clone()).unwrap();
    let referee = Referee::new(Chance::for_game(state.seed, None).unwrap());
    let (mut told, mut results) = (Told::default(), Vec::new());
    loop {
        state = match referee.advance_owned(state).unwrap() {
            Advanced::Taken(step) => step.state,
            Advanced::Rest(rested) if rested.result.is_some() => return (told, results),
            Advanced::Rest(rested) => {
                let seat = rested.request.as_ref().unwrap().seat;
                let written = json!({ "version": state::CURRENT, "payload": serde_json::to_value(&rested).unwrap() });
                let result = answered(GameRoute::Decide, &by(behaviour, written, seat));
                let action = told.push(&result).unwrap();
                results.push(serde_json::from_str(&result).unwrap());
                let answer = referee.answer_owned(rested, seat, &action).unwrap();
                assert!(answer.fact.is_some(), "{action} : {:?}", answer.verdict);
                answer.state
            }
        };
    }
}

#[test]
fn chaque_decision_des_81_parties_mesurees_est_celle_du_php() {
    let vector = vector();
    let games = vector["measured"].as_array().unwrap();
    assert_eq!(games.len(), 81);
    std::thread::scope(|scope| {
        for chunk in games.chunks(11) {
            let vector = &vector;
            scope.spawn(move || {
                for game in chunk {
                    let (told, _) = play(vector, &game["decks"], &game["seed"], "baseline");
                    told.assert_is(game, &game["decks"].to_string());
                }
            });
        }
    });
    let decisions: u64 = games.iter().map(|game| game["decisions"].as_u64().unwrap()).sum();
    assert_eq!(decisions, 12_714);
}

#[test]
fn les_decisions_d_une_partie_se_lisent_une_a_une() {
    let vector = vector();
    for (key, behaviour) in [("written", "baseline"), ("writtenRandom", "random")] {
        let written = &vector[key];
        let (_, results) = play(&vector, &written["decks"], &written["seed"], behaviour);
        let expected = written["decisions"].as_array().unwrap();
        assert_eq!(results.len(), expected.len());
        for (rank, (result, decision)) in results.iter().zip(expected).enumerate() {
            let decision = json!({ "actionId": decision[0], "decidedBy": decision[1] });
            assert_eq!(result["decision"], decision, "{behaviour}, décision {rank}");
        }
    }
}

/// `random` contre lui-même : chaque décision, puis la partie entière jouée par `play`, son empreinte et sa fin. Les dix
/// parties jouent ce que `baseline` ne joue jamais.
#[test]
fn les_dix_parties_de_random_sont_celles_du_php() {
    let vector = vector();
    let games = vector["random"].as_array().unwrap();
    assert_eq!(games.len(), 10);
    let mut actions: BTreeMap<String, u64> = BTreeMap::new();
    for game in games {
        let name = format!("graine {}", game["seed"]);
        let (told, _) = play(&vector, &game["decks"], &game["seed"], "random");
        told.assert_is(game, &name);

        let played: Value = serde_json::from_str(&answered(GameRoute::Play, &whole(&vector, game, "random"))).unwrap();
        assert_eq!(played["fingerprint"], game["fingerprint"], "{name}");
        assert_eq!(played["end"]["payload"]["result"], game["result"], "{name}");
        assert_eq!(played["end"]["payload"]["turn"], game["turn"], "{name}");
        for (kind, count) in game["actions"].as_object().unwrap() {
            *actions.entry(kind.clone()).or_default() += count.as_u64().unwrap();
        }
    }
    for kind in [
        "use_mulligan",
        "block",
        "react_call_legend",
        "react_play_program",
        "decline_effect",
    ] {
        assert!(actions.contains_key(kind), "{kind} n'est jamais joué");
    }
}

/// `random` ne tire pas au hasard de la partie : sous une même graine, `baseline` et lui reçoivent les mêmes decks, les
/// mêmes Legends et les mêmes mains de départ, que chacun commence ou non.
#[test]
fn deux_comportements_sur_la_meme_graine_partent_des_memes_melanges() {
    let vector = vector();
    for game in vector["random"].as_array().unwrap() {
        let shuffled = |behaviour: &str| {
            let mut body = whole(&vector, game, behaviour);
            body["trace"] = json!(true);
            let played: Value = serde_json::from_str(&answered(GameRoute::Play, &body)).unwrap();
            let mut trace = played["trace"].as_array().unwrap().iter();
            let entry = trace.find(|entry| entry["step"]["step"] == "shuffle_and_draw").unwrap();
            entry["state"]["seats"].clone()
        };
        assert_eq!(shuffled("baseline"), shuffled("random"), "graine {}", game["seed"]);
    }
}

/// Le corps de `play` pour les deux listes et la graine d'une partie du vecteur.
fn whole(vector: &Value, game: &Value, behaviour: &str) -> Value {
    let list = |seat: usize| {
        let name = game["decks"][seat].as_str().unwrap();
        json!({ "name": name, "list": vector["lists"][name] })
    };
    json!({
        "decks": [list(0), list(1)], "seed": game["seed"], "behaviours": [behaviour, behaviour], "trace": false
    })
}

/// Une partie déclarée par les seules routes : `advance` jusqu'à une demande, `decide`, `answer`. À chaque demande,
/// `baseline` et `random` répondent aussi au même état, sous une graine.
#[test]
fn chaque_reponse_d_une_partie_declaree_est_celle_du_php() {
    let vector = vector();
    let games = vector["declared"].as_array().unwrap();
    assert_eq!(games.len(), 13);
    for game in games {
        let name = game["name"].as_str().unwrap();
        let declared = &game["declared"];
        let mut state = origin(&vector, &game["decks"], &Value::Null, declared);
        let (mut told, mut ranks) = (Told::default(), [0_u64; 2]);
        let (mut baseline, mut random) = (Told::default(), Told::default());
        loop {
            let body = json!({ "state": state, "declared": declared });
            let mut step: Value = serde_json::from_str(&answered(GameRoute::Advance, &body)).unwrap();
            state = step["state"].take();
            if !step["step"].is_null() {
                continue;
            }
            let Some(seat) = state["payload"]["request"]["seat"].as_i64() else {
                break; // la partie est finie
            };
            let mut seeded = state.clone();
            seeded["payload"]["seed"] = json!(7);
            baseline.push(&answered(GameRoute::Decide, &by_baseline(seeded.clone(), seat)));
            random.push(&answered(GameRoute::Decide, &by("random", seeded, seat)));

            let rank = &mut ranks[usize::try_from(seat).unwrap()];
            let body = json!({
                "state": state, "declared": declared, "seat": seat, "behaviour": null, "answered": *rank
            });
            let Some(action) = told.push(&answered(GameRoute::Decide, &body)) else {
                break; // la déclaration n'a plus de réponse : le point est atteint
            };
            *rank += 1;
            let body = json!({ "state": state, "declared": declared, "seat": seat, "action": action });
            let mut answer: Value = serde_json::from_str(&answered(GameRoute::Answer, &body)).unwrap();
            state = answer["state"].take();
        }
        told.assert_is(game, name);
        baseline.assert_is(&game["baseline"], &format!("{name}, baseline"));
        random.assert_is(&game["random"], &format!("{name}, random"));
    }
}

/// L'état de la fixture `cyberpunk-setup` à sa première demande, qui choisit de commencer, et sa déclaration.
fn setup(vector: &Value) -> (Value, Value, Value) {
    let games = vector["declared"].as_array().unwrap();
    let game = games.iter().find(|game| game["name"] == "cyberpunk-setup").unwrap();
    let declared = game["declared"].clone();
    let origin = origin(vector, &game["decks"], &Value::Null, &declared);
    let body = json!({ "state": origin, "declared": declared });
    let mut step: Value = serde_json::from_str(&answered(GameRoute::Advance, &body)).unwrap();
    (origin, step["state"].take(), declared)
}

#[test]
fn un_siege_qui_n_est_pas_demande_est_refuse_par_la_regle_de_answer() {
    let vector = vector();
    let (origin, asking, declared) = setup(&vector);
    let expected = &vector["refused"];
    let asked = expected["anotherSeat"]["asked"].as_i64().unwrap();
    let body = |state: &Value, seat: i64| json!({ "state": state, "declared": declared, "seat": seat, "behaviour": null, "answered": 0 });

    let (rule, message) = refused(&body(&asking, 1 - asked));
    assert_eq!(
        (&rule, &message),
        (&expected["anotherSeat"]["rule"], &expected["anotherSeat"]["message"])
    );

    // Personne n'est demandé : la règle de `answer`, et une phrase sans action, puisqu'aucune n'est donnée.
    let (rule, message) = refused(&body(&origin, 1));
    assert_eq!(rule, expected["nobodyAsked"]["rule"]);
    assert_eq!(
        message,
        json!("No seat is asked anything: seat 1 has nothing to decide.")
    );
    let path = format!("{}/tests/states/steal-chosen.json", env!("CARGO_MANIFEST_DIR"));
    let payload: Value = serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap();
    let (rule, _) = refused(&by_baseline(
        json!({ "version": state::CURRENT, "payload": payload }),
        0,
    ));
    assert_eq!(rule, expected["nobodyAsked"]["ruleInATurn"]);
}

#[test]
fn une_reponse_declaree_hors_de_l_offre_est_rendue_telle_quelle() {
    let vector = vector();
    let (_, asking, mut declared) = setup(&vector);
    let seat = asking["payload"]["request"]["seat"].as_i64().unwrap();
    declared["answers"][usize::try_from(seat).unwrap()] = json!(["pass_turn"]);
    let mut body = json!({ "state": asking, "declared": declared, "seat": seat, "behaviour": null, "answered": 0 });
    assert_eq!(
        answered(GameRoute::Decide, &body),
        r#"{"decision":{"actionId":"pass_turn","decidedBy":"declared"}}"#
    );
    for past in [json!(1), json!(u64::MAX)] {
        body["answered"] = past;
        assert_eq!(answered(GameRoute::Decide, &body), r#"{"decision":null}"#);
    }
}

#[test]
fn un_corps_faux_est_une_requete_fausse() {
    let vector = vector();
    let (_, asking, declared) = setup(&vector);
    let mut seeded = asking.clone();
    seeded["payload"]["seed"] = json!(7);
    let by_behaviour = by_baseline(seeded, 0);
    let by_declaration = json!({ "state": asking, "declared": declared, "seat": 0, "behaviour": null, "answered": 0 });
    let with = |body: &Value, key: &str, value: Value| {
        let mut body = body.clone();
        body[key] = value;
        bad(&body)
    };

    assert_eq!(
        json!(with(&by_behaviour, "behaviour", json!("aggro"))),
        vector["refused"]["unknownBehaviour"]
    );
    assert_eq!(
        with(&by_behaviour, "behaviour", json!(3)),
        "« behaviour » est une chaîne"
    );
    assert_eq!(
        with(&by_behaviour, "behaviour", Value::Null),
        "« behaviour » nomme un comportement : la partie a une graine"
    );
    assert_eq!(
        with(&by_behaviour, "answered", json!(0)),
        "« answered » vaut null : la partie a une graine, aucune réponse n'y est déclarée"
    );
    assert_eq!(
        with(&by_declaration, "behaviour", json!("baseline")),
        "« behaviour » vaut null : la partie est déclarée, aucun comportement n'y répond"
    );
    for wrong in [Value::Null, json!(-1), json!("0"), json!(1.5)] {
        assert_eq!(
            with(&by_declaration, "answered", wrong),
            "« answered » est le nombre de réponses que le siège a données, un entier d'au moins 0"
        );
    }
    assert_eq!(with(&by_behaviour, "seat", json!(2)), "A seat is 0 or 1, not 2.");
    assert_eq!(with(&by_behaviour, "seat", Value::Null), "« seat » est un entier");
    assert_eq!(
        with(&by_behaviour, "declared", declared.clone()),
        "A game with the seed 7 draws from it; it takes no declaration (ADR 0665)."
    );
    assert_eq!(
        with(&by_behaviour, "action", json!("go_first")),
        "les clefs attendues sont state, declared, seat, behaviour, answered ; manquantes : [], inconnues : [action]"
    );
}
