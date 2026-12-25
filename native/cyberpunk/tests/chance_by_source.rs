//! Le hasard tiré par source (cyberpunk E14/0.1) : sous une même graine, deux parties que des comportements différents
//! jouent reçoivent les mêmes decks mélangés et le même k-ième jet de dé ; un tirage de plus chez l'un ne déplace rien chez
//! l'autre ; et une valeur imposée laisse un état de la même forme. Puis ce qu'une campagne impose (E14/2.3) : les huit
//! variantes d'une graine ne diffèrent, au premier tour, que de ce qui leur est imposé.
//!
//! « Le même jet » : le même tirage du générateur. Le rang et la source le fixent, le nombre de faces du dé lancé en fait
//! une valeur — deux dés de même forme lancés au même rang tombent donc sur la même face.

use std::collections::BTreeMap;

use engine_core::{EngineRequest, GameEngine, GameRoute, Outcome};
use engine_cyberpunk::CyberpunkEngine;
use engine_cyberpunk::cards::CardBook;
use engine_cyberpunk::chance::{Chance, Draw, Source};
use engine_cyberpunk::deck;
use engine_cyberpunk::policy::CpuBehaviour;
use engine_cyberpunk::setup::{self, Imposed, OpeningHand};
use engine_cyberpunk::state::{CURRENT, GameState};
use engine_cyberpunk::whole_game::{self, Interrupted, MAX_TURNS, WholeGame};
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

const BASELINE: [CpuBehaviour; 2] = [CpuBehaviour::Baseline; 2];

const HANDS: [OpeningHand; 2] = [OpeningHand::Keep, OpeningHand::Mulligan];

fn origin(lists: &Value, pair: [&str; 2], seed: i64) -> GameState {
    let book = CardBook::shared().unwrap();
    let [first, second] = pair.map(|name| deck::read(lists[name].as_str().unwrap(), book).unwrap());
    setup::origin(&first, &second, Some(seed))
}

fn imposed_game(origin: &GameState, imposed: Imposed, behaviours: [CpuBehaviour; 2]) -> (WholeGame, Vec<Value>) {
    let mut game = whole_game::play(origin.clone(), imposed, behaviours, true, "", MAX_TURNS).unwrap();
    let trace = game.trace.take().unwrap();
    let trace = trace.iter().map(|entry| serde_json::from_str(entry).unwrap()).collect();
    (game, trace)
}

/// L'état où le premier tour commence (8.2.1), la mise en place finie.
fn begun(trace: &[Value]) -> &Value {
    let entry = trace.iter().find(|entry| entry["step"]["step"] == "begin_first_turn");
    &entry.unwrap()["state"]
}

/// Le critère de la fiche E14/2.3 : deux mains, fois deux mains, fois deux premiers joueurs. `random`, qui répondrait
/// n'importe quoi, prouve que le siège ne décide pas de ce qui est imposé.
#[test]
fn les_huit_variantes_d_une_graine_ne_different_que_de_ce_qui_est_impose() {
    let lists = lists();
    let mut same_die = 0;
    for pair in PAIRS {
        for seed in SEEDS {
            let origin = origin(&lists, pair, seed);
            let behaviours = if seed % 2 == 0 {
                BASELINE
            } else {
                [CpuBehaviour::Random; 2]
            };
            let free = shuffled(&imposed_game(&origin, Imposed::NOTHING, behaviours).1);
            // Ce que chaque siège a reçu la première fois qu'il gardait, ou changeait, sa main.
            let mut received: BTreeMap<(usize, bool), Value> = BTreeMap::new();
            let mut thrown: BTreeMap<(u64, i64), i64> = BTreeMap::new();
            for first in [0, 1] {
                for (zero, one) in HANDS.into_iter().flat_map(|zero| HANDS.map(|one| (zero, one))) {
                    let hands = [zero, one];
                    let named = format!("{pair:?}, graine {seed}, {behaviours:?}, {hands:?}, premier {first}");
                    let imposed = Imposed {
                        hands: hands.map(Some),
                        first: Some(first),
                    };
                    let (_, trace) = imposed_game(&origin, imposed, behaviours);
                    assert_eq!(shuffled(&trace), free, "{named} : les decks mélangés");

                    let changed = hands.map(|hand| hand == OpeningHand::Mulligan);
                    let state = begun(&trace);
                    assert_eq!(state["firstPlayer"], json!(first), "{named}");
                    assert_eq!(
                        state["randomDraws"],
                        json!({ "chooser": 2, "decks": changed.map(|changed| 2 + i64::from(changed)), "dice": 0 }),
                        "{named}"
                    );
                    for (seat, changed) in changed.into_iter().enumerate() {
                        let zones = &state["seats"][seat]["zones"];
                        let cards = json!([zones["hand"], zones["deck"]]);
                        let dealt = &free[seat]["zones"];
                        assert_eq!(cards != json!([dealt["hand"], dealt["deck"]]), changed, "{named}");
                        let before = received.entry((seat, changed)).or_insert_with(|| cards.clone());
                        assert_eq!(*before, cards, "{named} : la main du siège {seat}");
                    }

                    for (rank, (faces, value)) in rolls(&trace) {
                        let draw = Draw {
                            seed: Some(seed),
                            source: Source::Dice,
                            rank,
                        };
                        assert_eq!(Chance::Seeded.between(draw, 1, faces).unwrap(), value, "{named}");
                        if let Some(before) = thrown.insert((rank, faces), value) {
                            assert_eq!(before, value, "{named} : le jet {rank} d'un d{faces}");
                            same_die += 1;
                        }
                    }
                }
            }
            assert_eq!(received.len(), 4);
        }
    }
    assert!(same_die > 100, "{same_die} jets du même dé au même rang seulement");
}

/// Imposer ce que la graine et les sièges auraient fait ne change rien d'autre : mêmes faits, même fin. Seule une égalité des
/// d20, qu'un tirage imposé n'a jamais, laisserait un autre compte de la source `chooser`.
#[test]
fn imposer_ce_qui_serait_arrive_laisse_la_meme_partie() {
    let lists = lists();
    let mut chosen = [0, 0];
    for (seed, pair) in (0..4).zip(PAIRS.into_iter().cycle()) {
        let origin = origin(&lists, pair, seed);
        let (free, _) = imposed_game(&origin, Imposed::NOTHING, BASELINE);
        let first = free.end.first_player;
        // `baseline` garde sa main et joue premier.
        let all = Imposed {
            hands: [Some(OpeningHand::Keep); 2],
            first,
        };
        let only_first = Imposed {
            hands: [None, None],
            first,
        };
        let (whole, trace) = imposed_game(&origin, all, BASELINE);
        assert_eq!(whole.facts, free.facts);
        let mut end = whole.end;
        assert_eq!(end.random_draws.chooser, 2);
        end.random_draws.chooser = free.end.random_draws.chooser;
        assert_eq!(end, free.end);
        assert_eq!(imposed_game(&origin, only_first, BASELINE).1, trace);
        chosen[usize::from(first == Some(1))] += 1;
    }
    assert!(chosen[0] > 0 && chosen[1] > 0, "{chosen:?}");
}

/// Une main imposée seule laisse à la graine et aux comportements le premier joueur et l'autre main.
#[test]
fn ce_qui_n_est_pas_impose_reste_decide_par_la_partie() {
    let origin = origin(&lists(), PAIRS[0], 0);
    let one_hand = Imposed {
        hands: [None, Some(OpeningHand::Mulligan)],
        first: None,
    };
    let (free, free_trace) = imposed_game(&origin, Imposed::NOTHING, BASELINE);
    let (game, trace) = imposed_game(&origin, one_hand, BASELINE);

    assert_eq!(trace[0], free_trace[0], "le jet de qui choisit");
    assert_eq!(game.end.first_player, free.end.first_player);
    let mut answers: Vec<String> = game.facts[..3]
        .iter()
        .map(|fact| format!("{} {}", fact.seat(), fact.option().as_str()))
        .collect();
    answers.sort();
    let first = format!("{} go_first", free.end.first_player.unwrap());
    let mut expected = vec!["0 keep_hand".to_owned(), "1 use_mulligan".to_owned(), first];
    expected.sort();
    assert_eq!(answers, expected);
}

#[test]
fn un_premier_joueur_qui_n_est_pas_un_siege_est_refuse() {
    let nobody = Imposed {
        first: Some(2),
        ..Imposed::NOTHING
    };
    let refused = whole_game::play(origin(&lists(), PAIRS[0], 0), nobody, BASELINE, false, "", MAX_TURNS);
    assert_eq!(
        refused.unwrap_err(),
        Interrupted::Defect("A seat is 0 or 1, not 2.".to_owned())
    );
}
