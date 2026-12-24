//! Le journal d'une partie (cyberpunk E12/2.8) comparé à l'octet au vecteur écrit par le PHP (`tests/journal-vector.json`,
//! figé) : une concession, un refus, un retour arrière, une partie déclarée, un effet dont la source est
//! cachée, et chaque geste que les autres vecteurs savent jouer. Rien ne relit plus le journal d'une partie entière (E12/5.3).
//!
//! Un cas dit ce que chaque rang a fait ; ses états sont rejoués ici par les routes du moteur, et le dernier est tenu à
//! l'empreinte que le PHP en a prise.

#[path = "journal/lines.rs"]
mod journal;
#[path = "journal/octets.rs"]
mod octets;

use std::collections::HashMap;

use engine_core::{EngineRequest, GameEngine, GameRoute, Outcome};
use engine_cyberpunk::CyberpunkEngine;
use engine_cyberpunk::cards::CardBook;
use engine_cyberpunk::state::{self, CURRENT, GameState};
use engine_cyberpunk::view::HiddenCards;
use serde_json::{Map, Value, json};
use sha2::{Digest, Sha256};

use octets::{READERS, items, member, strip};

const ROLLED_BACK: &str = "un retour arrière, une autre suite, une concession";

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

    /// `[fichier, chemin]`, chaque segment du chemin étant une clef ou un rang.
    fn state(&mut self, from: &Value) -> Value {
        let mut node = self.read(from[0].as_str().unwrap());
        let mut rest = from[1].as_str().unwrap().strip_prefix('/').unwrap();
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

/// L'état de chaque rang du cas, rejoué de celui d'avant.
fn ranks(files: &mut Files, case: &Value) -> Vec<Value> {
    let mut ranks: Vec<Value> = Vec::new();
    for rank in case["ranks"].as_array().unwrap() {
        let state = if rank.get("state").is_some() {
            files.state(&rank["state"])
        } else if let Some(copied) = rank["copy"].as_u64() {
            ranks[copied as usize].clone()
        } else {
            played(ranks.last().unwrap(), &rank["by"])
        };
        ranks.push(state);
    }

    ranks
}

fn played(before: &Value, by: &Value) -> Value {
    let state = wrapped(before);
    let outcome = match by["kind"].as_str().unwrap() {
        "imposed" => ask(GameRoute::Advance, json!({"state": state, "declared": null})),
        "answer" => ask(
            GameRoute::Answer,
            json!({"state": state, "declared": null, "seat": by["seat"], "action": by["action"]}),
        ),
        _ => {
            let before = state::read_value(CURRENT, before.clone()).unwrap();
            let over = engine_cyberpunk::referee::concession::of(&before, by["seat"].as_i64().unwrap());
            return serde_json::to_value(over.unwrap()).unwrap();
        }
    };
    let Outcome::Answered(result) = outcome else {
        panic!("{by} : {outcome:?}");
    };
    let result: Value = serde_json::from_str(result.as_str()).unwrap();

    result["state"]["payload"].clone()
}

fn body(ranks: &[Value], rows: &[Value], steps: &Value, declared: &Value, seat: Option<i64>) -> Value {
    let state = |(rank, payload): (usize, &Value)| json!({ "sequence": rank, "state": wrapped(payload) });

    json!({
        "states": ranks.iter().enumerate().map(state).collect::<Vec<Value>>(),
        "rows": rows.iter().map(journal::sent).collect::<Vec<Value>>(),
        "steps": steps, "declared": declared, "seat": seat,
    })
}

/// Un cas joué : ses états, ses lignes stockées.
struct Played {
    ranks: Vec<Value>,
    states: Vec<GameState>,
    rows: Vec<Value>,
}

fn play(files: &mut Files, name: &str, case: &Value) -> Played {
    let ranks = ranks(files, case);
    let read = |payload: &Value| state::read_value(CURRENT, payload.clone()).unwrap();
    let states: Vec<GameState> = ranks.iter().map(read).collect();
    let digest = Sha256::digest(state::write(states.last().unwrap()).as_bytes());
    let digest: String = digest.iter().map(|byte| format!("{byte:02x}")).collect();
    assert_eq!(case["after"], json!(digest), "{name} : le dernier état");
    let rows = case["rows"].as_array().unwrap().iter();

    Played {
        ranks,
        states,
        rows: rows
            .map(|row| serde_json::from_str(row.as_str().unwrap()).unwrap())
            .collect(),
    }
}

fn cases() -> (Files, Map<String, Value>) {
    let mut files = Files::default();
    let cases = files.read("journal-vector.json")["cases"].as_object().unwrap().clone();

    (files, cases)
}

fn texts(value: &Value) -> Vec<&str> {
    value
        .as_array()
        .unwrap()
        .iter()
        .map(|line| line.as_str().unwrap())
        .collect()
}

#[test]
fn chaque_cas_du_vecteur_a_le_journal_du_php() {
    let (mut files, cases) = cases();
    let book = CardBook::shared().unwrap();
    let seats = ["Player 1".to_owned(), "Player 2".to_owned()];
    let (mut served, mut withheld, mut told) = (0, 0, 0);
    for (name, case) in &cases {
        let game = play(&mut files, name, case);
        for (_, reader, seat) in READERS {
            let place = format!("{name}, {reader}");
            let body = body(&game.ranks, &game.rows, &case["steps"], &case["declared"], seat);
            let outcome = ask(GameRoute::Journal, body);
            let Outcome::Answered(result) = outcome else {
                panic!("{place} : {outcome:?}");
            };
            let steps = items(member(result.as_str(), "steps").unwrap());
            let php: Vec<String> = texts(&case["told"])
                .iter()
                .map(|line| strip(line, "", &["name"]))
                .collect();
            assert_eq!(steps, php, "{place} : les pas");
            told += steps.len();

            // Ce que ce siège ne reçoit pas : le refus de l'autre.
            let read: Vec<&Value> = game
                .rows
                .iter()
                .filter(|row| seat.is_none() || row["outcome"] == "accepted" || row["seat"] == json!(seat))
                .collect();
            let lines = items(member(result.as_str(), "rows").unwrap());
            let php = texts(&case["lines"][reader]);
            assert_eq!(
                (lines.len(), php.len()),
                (read.len(), read.len()),
                "{place} : les lignes"
            );
            withheld += game.rows.len() - read.len();
            for ((line, php), row) in lines.iter().zip(php).zip(read) {
                assert!(journal::same(line, php), "{place}\n  PHP {php}\n  Rust {line}");
                assert_eq!(journal::misworded(row, line, php, &seats), None, "{place}");
                served += 1;
                let Some(seat) = seat else { continue };
                let rank = row["sequence"].as_u64().unwrap() as usize;
                let before = rank - usize::from(row["outcome"] == "accepted");
                let [began, left] =
                    [before, rank].map(|rank| HiddenCards::of(&game.states[rank], seat, book).unwrap());
                assert_eq!(
                    journal::leak(line, &began, &left),
                    None,
                    "{place} : une identité cachée"
                );
            }
        }
    }
    assert_eq!((served, withheld, told), (435, 66, 3 * 9));
}

/// La première pièce de la seule ligne d'un cas, lue par un siège.
fn first_piece(files: &mut Files, cases: &Map<String, Value>, name: &str, seat: Option<i64>) -> Value {
    let game = play(files, name, &cases[name]);
    let body = body(&game.ranks, &game.rows, &json!([]), &Value::Null, seat);
    let Outcome::Answered(result) = ask(GameRoute::Journal, body) else {
        panic!("{name}");
    };
    let result: Value = serde_json::from_str(result.as_str()).unwrap();

    result["rows"][0]["pieces"][0].clone()
}

/// E14/0.3 : l'option d'un effet dont la source est cachée au siège est cachée avec elle.
#[test]
fn l_option_d_une_source_cachee_est_cachee() {
    let (mut files, cases) = cases();
    let name = "choose_option, la source sous un deck";
    for (seat, hidden) in [(Some(0), true), (Some(1), true), (None, false)] {
        let piece = first_piece(&mut files, &cases, name, seat);
        assert_eq!(
            (&piece["id"], &piece["hidden"]),
            (&json!("o0"), &json!(hidden)),
            "{seat:?}"
        );
    }
}

/// E14/0.3 : un effet ou un remplacement dit sa carte dès que la réponse la montre au siège.
#[test]
fn une_source_que_la_reponse_montre_est_nommee() {
    let (mut files, cases) = cases();
    for (name, card) in [
        (
            "resolve_effect, la source montrée après",
            "el-sombrero-n-la-venganza-lenta",
        ),
        (
            "apply_replacement, la source montrée après",
            "alt-cunningham-mother-of-daemons",
        ),
    ] {
        for (_, reader, seat) in READERS {
            let piece = first_piece(&mut files, &cases, name, seat);
            assert_eq!(
                (&piece["hidden"], &piece["card"]),
                (&json!(false), &json!(card)),
                "{name}, {reader}"
            );
        }
    }
}

/// Les formes que le corpus des parties n'a pas sont là.
#[test]
fn le_vecteur_tient_ce_que_les_parties_ne_jouent_pas() {
    let (_, cases) = cases();
    let has = |test: &dyn Fn(&Value) -> bool| {
        cases.values().any(|case| {
            let mut rows = case["rows"].as_array().unwrap().iter();
            rows.any(|row| test(&serde_json::from_str(row.as_str().unwrap()).unwrap()))
        })
    };
    assert!(has(&|row| row["kind"] == "concede" && row["outcome"] == "accepted"));
    assert!(has(&|row| row["kind"] == "concede" && row["outcome"] == "refused"));
    assert!(has(&|row| row["kind"] == "none" && row["detail"]["asked"].is_null()));
    assert!(has(
        &|row| row["outcome"] == "refused" && row["detail"]["asked"] != row["seat"]
    ));
    for action in [
        "use_mulligan",
        "go_second",
        "go_solo",
        "react_activate",
        "apply_replacement",
        "steal_gig",
    ] {
        let named = |row: &Value| row["actionId"].as_str().unwrap().split(':').next() == Some(action);
        assert!(has(&|row| named(row) && row["outcome"] == "accepted"), "{action}");
    }
}

/// Un retour arrière : les rangs abandonnés gardent leurs lignes de décision, l'appelant ne demande pas leurs pas.
#[test]
fn une_ligne_se_lit_de_ses_deux_etats_seulement() {
    let (mut files, cases) = cases();
    let case = &cases[ROLLED_BACK];
    let game = play(&mut files, ROLLED_BACK, case);
    for (_, reader, seat) in READERS {
        for row in &game.rows {
            let rank = row["sequence"].as_u64().unwrap() as usize;
            let mut whole = body(&game.ranks, std::slice::from_ref(row), &json!([]), &Value::Null, seat);
            let Outcome::Answered(all) = ask(GameRoute::Journal, whole.clone()) else {
                panic!("{reader}, rang {rank}");
            };
            let kept = if row["outcome"] == "accepted" { rank - 1 } else { rank };
            let states = whole["states"].as_array().unwrap()[kept..=rank].to_vec();
            whole["states"] = json!(states);
            assert_eq!(
                ask(GameRoute::Journal, whole),
                Outcome::Answered(all),
                "{reader}, rang {rank}"
            );
        }
    }
}

/// Une clef que ce moteur ne connaît pas traverse, après les autres ; un mot de l'offre est rendu comme il a été stocké.
#[test]
fn une_ligne_stockee_autrefois_est_servie_telle_quelle() {
    let (mut files, cases) = cases();
    let name = "mulligan keep_hand";
    let game = play(&mut files, name, &cases[name]);
    let mut row = game.rows[0].clone();
    row["alternatives"][0]["label"] = json!("Un ancien mot");
    row["detail"]["added"] = json!({"b": 1, "a": []});
    let body = body(&game.ranks, &[row], &json!([]), &Value::Null, Some(0));
    let Outcome::Answered(result) = ask(GameRoute::Journal, body) else {
        panic!();
    };
    let line = items(member(result.as_str(), "rows").unwrap()).remove(0);
    let offer = member(&line, "alternatives").unwrap();
    assert!(
        offer.starts_with(r#"[{"id":"keep_hand","kind":"keep_hand","label":"Un ancien mot","rule":"#),
        "{offer}"
    );
    let detail = member(&line, "detail").unwrap();
    assert!(detail.starts_with(r#"{"fact":{"seat":0,"#), "{detail}");
    assert!(detail.ends_with(r#""added":{"a":[],"b":1}}"#), "{detail}");
}

#[test]
fn une_requete_fausse_est_refusee() {
    let (mut files, cases) = cases();
    let name = "mulligan keep_hand";
    let game = play(&mut files, name, &cases[name]);
    let good = body(&game.ranks, &game.rows, &json!([]), &Value::Null, Some(0));
    let declared = &cases["sans graine, avec sa déclaration"]["declared"];
    let twice = [good["states"][0].clone(), good["states"][0].clone()];
    for (path, value, expected) in [
        (
            "/states",
            json!([good["states"][1]]),
            "l'état du rang 0 manque à « states »",
        ),
        (
            "/states",
            json!([good["states"][0]]),
            "l'état du rang 1 manque à « states »",
        ),
        (
            "/states",
            json!(twice),
            "l'état du rang 0 est deux fois dans « states »",
        ),
        ("/steps", json!([5]), "l'état du rang 4 manque à « states »"),
        ("/steps", json!(["1"]), "« steps » est une liste de rangs"),
        ("/seat", json!(2), "A seat is 0 or 1, not 2."),
        ("/rows/0/seat", json!(3), "A seat is 0 or 1, not 3."),
        (
            "/rows/0/outcome",
            json!("maybe"),
            "« rows[].outcome » vaut accepted ou refused",
        ),
        (
            "/rows/0/detail",
            json!(["x"]),
            "« rows[].detail » est un objet, ou une liste vide",
        ),
        (
            "/rows/0/alternatives/0/id",
            Value::Null,
            "une action de « rows[].alternatives » porte « id », une chaîne, et « designates », une liste de chaînes",
        ),
        (
            "/declared",
            declared.clone(),
            "A game with the seed 7 draws from it; it takes no declaration (ADR 0665).",
        ),
    ] {
        let mut wrong = good.clone();
        *wrong.pointer_mut(path).unwrap() = value;
        match ask(GameRoute::Journal, wrong) {
            Outcome::BadRequest { message } => assert_eq!(message, expected),
            other => panic!("{path} : {other:?}"),
        }
    }
}
