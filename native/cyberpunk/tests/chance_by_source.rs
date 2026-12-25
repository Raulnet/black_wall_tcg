//! Le hasard tiré par source (cyberpunk E14/0.1) : sous une même graine, deux parties que des comportements différents
//! jouent reçoivent les mêmes decks mélangés et le même k-ième jet de dé ; un tirage de plus chez l'un ne déplace rien chez
//! l'autre ; et une valeur imposée laisse un état de la même forme.
//!
//! « Le même jet » : le même tirage du générateur. Le rang et la source le fixent, le nombre de faces du dé lancé en fait
//! une valeur — deux dés de même forme lancés au même rang tombent donc sur la même face.

use std::collections::BTreeMap;

use engine_core::{EngineRequest, GameEngine, GameRoute, Outcome};
use engine_cyberpunk::CyberpunkEngine;
use engine_cyberpunk::chance::{Chance, Draw, Source};
use engine_cyberpunk::state::CURRENT;
use serde_json::{Value, json};

const PAIRS: [[&str; 2]; 3] = [
    ["gig_control_ggy", "hanako_control_bbg"],
    ["ola_rrg", "yyr"],
    ["relic_smasher_yyy", "ideal_blue_mono_bbb"],
];

const SEEDS: std::ops::Range<i64> = 0..2;

fn lists() -> Value {
    let path = format!("{}/tests/decide-vector.json", env!("CARGO_MANIFEST_DIR"));
    let mut vector: Value = serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap();
    vector["lists"].take()
}

fn answered(route: GameRoute, body: Value) -> Value {
    let outcome = CyberpunkEngine.handle(&EngineRequest {
        route,
        body: body.as_object().unwrap().clone(),
    });
    match outcome {
        Outcome::Answered(result) | Outcome::Measured { result, .. } => serde_json::from_str(result.as_str()).unwrap(),
        other => panic!("{other:?}"),
    }
}

fn decks(lists: &Value, pair: [&str; 2]) -> Value {
    json!(pair.map(|name| json!({ "name": name, "list": lists[name] })))
}

/// Les états d'une partie entière, chacun avec le pas ou le fait qui l'a laissé.
fn traced(lists: &Value, pair: [&str; 2], seed: i64, behaviours: [&str; 2]) -> Vec<Value> {
    let body = json!({ "decks": decks(lists, pair), "seed": seed, "behaviours": behaviours, "trace": true });
    answered(GameRoute::Play, body)["trace"].as_array().unwrap().clone()
}

fn dice(entry: &Value) -> u64 {
    entry["state"]["randomDraws"]["dice"].as_u64().unwrap()
}

/// Chaque jet d'une partie, par son rang dans la source des dés : les faces du dé, la valeur tombée.
fn rolls(trace: &[Value]) -> BTreeMap<u64, (i64, i64)> {
    let mut rolls = BTreeMap::new();
    for pair in trace.windows(2) {
        let (rank, after) = (dice(&pair[0]), dice(&pair[1]));
        let fallen: Vec<(String, i64)> = if pair[1]["fact"]["kind"] == "roll_in" {
            let seat = pair[1]["fact"]["seat"].as_u64().unwrap() as usize;
            let gig = pair[1]["state"]["seats"][seat]["zones"]["gig"].as_array().unwrap();
            let die = gig.last().unwrap();
            vec![(
                die["shape"].as_str().unwrap().to_owned(),
                die["value"].as_i64().unwrap(),
            )]
        } else if pair[1]["step"]["revealed"]["verb"] == "reroll" {
            let gigs = pair[1]["step"]["revealed"]["gigs"].as_array().unwrap();
            let named = |gig: &Value| gig["die"].as_str().unwrap().split_once('-').unwrap().1.to_owned();
            gigs.iter()
                .map(|gig| (named(gig), gig["after"].as_i64().unwrap()))
                .collect()
        } else {
            Vec::new()
        };
        assert_eq!(after - rank, fallen.len() as u64, "chaque dé tiré est un dé tombé");
        for (at, (shape, value)) in fallen.into_iter().enumerate() {
            rolls.insert(rank + at as u64, (shape[1..].parse().unwrap(), value));
        }
    }

    rolls
}

/// Les deux decks, les Legends et les mains que la mise en place mélange (7.6.1, 7.7.1), avant tout mulligan.
fn shuffled(trace: &[Value]) -> Value {
    let mut trace = trace.iter();
    let entry = trace.find(|entry| entry["step"]["step"] == "shuffle_and_draw").unwrap();
    entry["state"]["seats"].clone()
}

/// Le critère de la fiche, sur six parties jouées trois fois.
#[test]
fn deux_comportements_recoivent_les_memes_decks_et_le_meme_k_ieme_jet() {
    let lists = lists();
    let (mut same_die, mut games_apart) = (0, 0);
    for pair in PAIRS {
        for seed in SEEDS {
            let told = [["baseline", "baseline"], ["random", "random"], ["baseline", "random"]]
                .map(|behaviours| traced(&lists, pair, seed, behaviours));
            let first = rolls(&told[0]);
            for (other, trace) in told.iter().enumerate().skip(1) {
                assert_eq!(
                    shuffled(&told[0]),
                    shuffled(trace),
                    "{pair:?}, graine {seed}, partie {other}"
                );
                let others = rolls(trace);
                for (rank, (faces, value)) in &others {
                    // Le k-ième jet ne dépend que de la graine, de la source et de son rang.
                    let draw = Draw {
                        seed: Some(seed),
                        source: Source::Dice,
                        rank: *rank,
                    };
                    assert_eq!(Chance::Seeded.between(draw, 1, *faces).unwrap(), *value);
                    if let Some((same, fallen)) = first.get(rank)
                        && same == faces
                    {
                        assert_eq!(fallen, value, "{pair:?}, graine {seed}, jet {rank} d'un d{faces}");
                        same_die += 1;
                    }
                }
                games_apart += usize::from(first != others);
            }
        }
    }
    assert!(same_die > 20, "{same_die} jets du même dé au même rang seulement");
    assert!(games_apart > 10, "{games_apart} parties seulement se jouent autrement");
}

/// La mise en place jouée jusqu'au premier tour, chaque siège répondant comme `mulligans` le dit.
fn after_mulligans(lists: &Value, seed: i64, mulligans: [&str; 2]) -> Value {
    let body = json!({ "decks": decks(lists, PAIRS[0]), "seed": seed, "declared": null });
    let mut state = answered(GameRoute::Origin, body)["state"].take();
    while state["payload"]["turn"] == json!(0) {
        let request = state["payload"]["request"].clone();
        state = if request.is_null() {
            answered(GameRoute::Advance, json!({ "state": state, "declared": null }))
        } else {
            let seat = request["seat"].as_u64().unwrap() as usize;
            let action = if request["kind"] == "mulligan" {
                mulligans[seat]
            } else {
                "go_first"
            };
            let body = json!({ "state": state, "declared": null, "seat": seat, "action": action });
            answered(GameRoute::Answer, body)
        }["state"]
            .take();
    }

    state["payload"].take()
}

/// Le mulligan d'un siège (7.9.3.2) tire de sa source : il ne change ni le mulligan de l'autre, ni le compte des dés.
#[test]
fn le_mulligan_d_un_siege_ne_deplace_rien_chez_l_autre() {
    let lists = lists();
    for seed in SEEDS {
        let both = after_mulligans(&lists, seed, ["use_mulligan", "use_mulligan"]);
        for (mulligans, draws) in [
            (["use_mulligan", "keep_hand"], [3, 2]),
            (["keep_hand", "use_mulligan"], [2, 3]),
        ] {
            let one = after_mulligans(&lists, seed, mulligans);
            let used = usize::from(mulligans[1] == "use_mulligan");
            for zone in ["deck", "hand"] {
                assert_eq!(
                    one["seats"][used]["zones"][zone], both["seats"][used]["zones"][zone],
                    "graine {seed}, siège {used}, {zone}"
                );
            }
            assert_eq!(one["randomDraws"]["decks"], json!(draws));
            assert_eq!(one["randomDraws"]["dice"], json!(0));
        }
        assert_eq!(both["randomDraws"]["decks"], json!([3, 3]));
    }
}

/// Une source peut être remplacée par une valeur imposée sans que l'état change de forme : le même jet, tiré de la graine
/// ou donné par une déclaration, laisse les mêmes octets, la graine mise à part.
#[test]
fn une_valeur_imposee_laisse_le_meme_etat() {
    let path = format!("{}/tests/turn/roll-in-vector.json", env!("CARGO_MANIFEST_DIR"));
    let vector: Value = serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap();
    let mut payload: Value = serde_json::from_str(vector["six-dice"]["state"].as_str().unwrap()).unwrap();
    let roll = |payload: &Value, declared: Value| {
        let state = json!({ "version": CURRENT, "payload": payload });
        let body = json!({ "state": state, "declared": declared, "seat": 0, "action": "roll_gig:s0-d12" });
        answered(GameRoute::Answer, body)["state"]["payload"].take()
    };
    let mut drawn = roll(&payload, Value::Null);
    let value = drawn["seats"][0]["zones"]["gig"][0]["value"].clone();

    payload["seed"] = Value::Null;
    let none = json!([[], []]);
    let imposed = roll(
        &payload,
        json!({
            "rolls": [[14, 9]], "decks": none, "legends": none, "mulligans": none, "answers": none, "gigs": [[value], []]
        }),
    );
    assert!(drawn["seed"].take().is_i64());
    assert_eq!(imposed.to_string(), drawn.to_string());
}
