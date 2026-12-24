//! Le pas d'un rang (cyberpunk E12/2.7) comparé à l'octet au vecteur écrit par le PHP (`tests/step-vector.json`, script du
//! même nom) : une concession, un rang dont l'état ne se retrouve pas, une partie sans graine, et chaque forme de pas que
//! les autres vecteurs savent jouer. Les parties entières, chaque rang et chaque lecteur, sont à
//! `make cyberpunk-rust-step-check`.
//!
//! Un cas désigne son état d'avant par le fichier qui le porte. Son état d'après est rejoué ici par la route du moteur, et
//! tenu à l'empreinte que le PHP en a prise ; un cas qui l'écrit (`payload`) est rejoué vers celui-là.

use std::collections::HashMap;

use engine_core::{EngineRequest, GameEngine, GameRoute, Outcome};
use engine_cyberpunk::CyberpunkEngine;
use engine_cyberpunk::cards::CardBook;
use engine_cyberpunk::referee::concession;
use engine_cyberpunk::state::{self, CURRENT};
use engine_cyberpunk::view::HiddenCards;
use serde_json::{Map, Value, json};
use sha2::{Digest, Sha256};

const READERS: [(&str, Option<i64>); 3] = [("seat0", Some(0)), ("seat1", Some(1)), ("whole", None)];

/// Les vecteurs suivis, chacun lu une fois.
#[derive(Default)]
struct Files(HashMap<String, Value>);

impl Files {
    fn read(&mut self, name: &str) -> &Value {
        self.0.entry(name.to_owned()).or_insert_with(|| {
            let path = format!("{}/tests/{name}", env!("CARGO_MANIFEST_DIR"));
            serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap()
        })
    }

    /// L'état d'avant d'un cas : `[fichier, chemin]`, chaque segment du chemin étant une clef ou un rang.
    fn state(&mut self, from: &Value) -> Value {
        let path = from[1].as_str().unwrap();
        let mut node = self.read(from[0].as_str().unwrap());
        let mut rest = path.strip_prefix('/').unwrap();
        while !rest.is_empty() {
            // Un nom de cas peut porter un `/` : la plus courte clef connue l'emporte.
            let ends = rest.match_indices('/').map(|(at, _)| at).chain([rest.len()]);
            let found = ends.into_iter().find_map(|end| {
                let key = &rest[..end];
                let child = node.get(key).or_else(|| node.get(key.parse::<usize>().ok()?));
                child.map(|child| (child, rest[end..].trim_start_matches('/')))
            });
            (node, rest) = found.unwrap_or_else(|| panic!("{from} : rien à {rest}"));
        }

        serde_json::from_str(node.as_str().unwrap()).unwrap()
    }
}

fn wrapped(payload: &Value) -> Value {
    json!({ "version": CURRENT, "payload": payload })
}

fn ask(route: GameRoute, body: Value) -> Outcome {
    CyberpunkEngine.handle(&EngineRequest {
        route,
        body: body.as_object().unwrap().clone(),
    })
}

fn step(before: &Value, after: &Value, declared: &Value, seat: Option<i64>, by: &Value) -> Outcome {
    let body = json!({
        "before": wrapped(before), "after": wrapped(after), "declared": declared, "seat": seat, "by": by,
    });

    ask(GameRoute::Step, body)
}

/// L'état que le rang laisse, rejoué par le moteur.
fn after(before: &Value, by: &Value) -> Value {
    let state = wrapped(before);
    let outcome = match by["kind"].as_str().unwrap() {
        "imposed" => ask(GameRoute::Advance, json!({"state": state, "declared": null})),
        "answer" => ask(
            GameRoute::Answer,
            json!({"state": state, "declared": null, "seat": by["seat"], "action": by["action"]}),
        ),
        _ => {
            let read = state::read_value(CURRENT, before.clone()).unwrap();
            let conceded = concession::of(&read, by["seat"].as_i64().unwrap());
            return conceded.map_or_else(|_| before.clone(), |state| serde_json::to_value(state).unwrap());
        }
    };
    let Outcome::Answered(result) = outcome else {
        panic!("{outcome:?}");
    };
    let result: Value = serde_json::from_str(result.as_str()).unwrap();

    result["state"]["payload"].clone()
}

fn cases() -> (Files, Map<String, Value>) {
    let mut files = Files::default();
    let cases = files.read("step-vector.json")["cases"].as_object().unwrap().clone();

    (files, cases)
}

#[test]
fn chaque_cas_du_vecteur_a_le_pas_du_php() {
    let (mut files, cases) = cases();
    let book = CardBook::shared().unwrap();
    let (mut served, mut absent) = (0, 0);
    for (name, case) in &cases {
        let before = files.state(&case["state"]);
        let left = case["payload"].as_str().map_or_else(
            || after(&before, &case["by"]),
            |payload| serde_json::from_str(payload).unwrap(),
        );
        let left_state = state::read_value(CURRENT, left.clone()).unwrap();
        let digest = Sha256::digest(state::write(&left_state).as_bytes());
        let digest: String = digest.iter().map(|byte| format!("{byte:02x}")).collect();
        assert_eq!(case["after"], json!(digest), "{name} : l'état d'après");
        for (reader, seat) in READERS {
            let expected = case["steps"][reader].as_str().unwrap();
            let Outcome::Answered(result) = step(&before, &left, &case["declared"], seat, &case["by"]) else {
                panic!("{name}, {reader} : le pas n'est pas servi");
            };
            assert_eq!(result.as_str(), format!("{{\"step\":{expected}}}"), "{name}, {reader}");
            if expected == "null" {
                absent += 1;
            } else {
                served += 1;
            }
            let Some(seat) = seat else { continue };
            let hidden = HiddenCards::of(&left_state, seat, book).unwrap();
            let leak = result.as_str().split('"').find(|text| hidden.hides(text));
            assert_eq!(leak, None, "{name}, {reader} : une identité cachée");
        }
    }
    assert_eq!((served, absent), (3 * 301, 3 * 10));
}

/// Les formes que le corpus des parties n'a pas sont là, chacune au moins une fois.
#[test]
fn le_vecteur_tient_ce_que_les_parties_ne_jouent_pas() {
    let (_, cases) = cases();
    let steps: Vec<Value> = cases
        .values()
        .map(|case| serde_json::from_str(case["steps"]["whole"].as_str().unwrap()).unwrap())
        .collect();
    let has = |test: &dyn Fn(&Value) -> bool| steps.iter().any(test);
    assert!(has(&|step| step["kind"] == "concession"));
    assert!(has(&|step| step["kind"] == "answer" && step["decidedBy"].is_null()));
    for name in ["mulligan_redraw", "ask_replacement_order", "resume_react_step"] {
        assert!(has(&|step| step["step"] == name), "{name}");
    }
    for action in [
        "use_mulligan",
        "go_second",
        "go_solo",
        "block",
        "react_play_program",
        "apply_replacement",
    ] {
        let named = |step: &Value| step["actionId"].as_str().map(|id| id.split(':').next() == Some(action));
        assert!(has(&|step| named(step) == Some(true)), "{action}");
    }
    for verb in ["choose", "equip", "gain_power", "move", "use"] {
        assert!(has(&|step| step["revealed"]["verb"] == verb), "{verb}");
    }
}

/// Une graine et une déclaration ensemble, une autre forme de `by`, un siège qui n'existe pas : la requête est fausse.
#[test]
fn une_requete_fausse_est_refusee() {
    let (mut files, cases) = cases();
    let before = files.state(&cases["un pas imposé vers son état"]["state"]);
    let declared = &cases["sans graine, avec sa déclaration"]["declared"];
    let imposed = json!({"kind": "imposed"});
    let form = "« by » est un objet dont « kind » vaut imposed, answer ou concession";
    for (declared, seat, by, expected) in [
        (&Value::Null, None, json!({"kind": "rollback", "from": 3}), form),
        (&Value::Null, None, json!("imposed"), form),
        (&Value::Null, Some(2), imposed.clone(), "A seat is 0 or 1, not 2."),
        (
            &Value::Null,
            None,
            json!({"kind": "concession"}),
            "les clefs attendues sont kind, seat ; manquantes : [seat], inconnues : []",
        ),
        (
            declared,
            None,
            imposed,
            "A game with the seed 7 draws from it; it takes no declaration (ADR 0665).",
        ),
    ] {
        match step(&before, &before, declared, seat, &by) {
            Outcome::BadRequest { message } => assert_eq!(message, expected),
            other => panic!("{by} : {other:?}"),
        }
    }
}
