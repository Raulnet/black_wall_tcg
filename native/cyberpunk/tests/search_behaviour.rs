//! Le comportement `mcts` (cyberpunk E15/3.1) : les listes relues de l'état, une graine de recherche par décision, une partie
//! rejouée à l'octet, et ce que les routes `decide`, `play`, `campaign` et `journal` en disent. Les budgets d'ici ne sont que
//! ceux de ces tests : aucun n'est retenu (4.1).

#[allow(dead_code)] // la preuve de l'entrée (1.1) y est aussi, que `search_input.rs` joue
#[path = "../src/bin/corpus/twin.rs"]
mod twin;

mod played;

use std::collections::HashSet;
use std::num::NonZeroU32;

use engine_core::{EngineRequest, GameEngine, GameRoute, Outcome};
use engine_cyberpunk::CyberpunkEngine;
use engine_cyberpunk::cards::CardBook;
use engine_cyberpunk::chance::Chance;
use engine_cyberpunk::deck;
use engine_cyberpunk::policy::{CpuBehaviour, CpuSeats, ONLY_LEGAL_ACTION, PolicyAnswer, search_seed};
use engine_cyberpunk::referee::Referee;
use engine_cyberpunk::request::Offer;
use engine_cyberpunk::search::{SearchInput, SearchSettings};
use engine_cyberpunk::setup::{self, Imposed};
use engine_cyberpunk::state::{CURRENT, GameState};
use engine_cyberpunk::view::{HiddenCards, Reading};
use engine_cyberpunk::whole_game::{self, MAX_TURNS, WholeGame};
use played::{Game, games};
use serde_json::{Value, json};
use twin::{SHUFFLES, twin};

const MCTS: CpuBehaviour = CpuBehaviour::Mcts;

fn book() -> &'static CardBook {
    CardBook::shared().unwrap()
}

fn settings(playouts: u32) -> SearchSettings {
    SearchSettings::of(NonZeroU32::new(playouts).unwrap())
}

fn offer(state: &GameState) -> Option<Offer> {
    Referee::new(Chance::Seeded).offer(state).unwrap()
}

fn answer(state: &GameState, playouts: u32) -> PolicyAnswer {
    let respondent = MCTS.respondent(Some(settings(playouts))).unwrap();

    respondent.answer(state, &offer(state).unwrap()).unwrap()
}

/// Les demandes d'une partie où il y a un choix.
fn choices<'a>(game: &'a Game) -> impl Iterator<Item = &'a GameState> {
    let choice = |state: &&GameState| offer(state).is_some_and(|offer| offer.actions().len() > 1);

    game.states.iter().filter(choice)
}

fn ask(route: GameRoute, body: &Value) -> Outcome {
    CyberpunkEngine.handle(&EngineRequest {
        route,
        body: body.as_object().unwrap().clone(),
    })
}

fn written(route: GameRoute, body: &Value) -> String {
    match ask(route, body) {
        Outcome::Answered(result) | Outcome::Measured { result, .. } => result.as_str().to_owned(),
        other => panic!("{other:?}"),
    }
}

fn result(route: GameRoute, body: &Value) -> Value {
    serde_json::from_str(&written(route, body)).unwrap()
}

fn bad(route: GameRoute, body: &Value) -> String {
    match ask(route, body) {
        Outcome::BadRequest { message } => message,
        other => panic!("{other:?}"),
    }
}

fn search(playouts: u32) -> Value {
    json!({"playouts": playouts, "exploration": 1.5})
}

#[test]
fn les_deux_listes_se_relisent_de_chaque_etat() {
    for game in games(book()) {
        for state in &game.states {
            let read = deck::of_state(state, book()).unwrap();
            for (read, listed) in read.iter().zip(&game.decks) {
                let slugs = |cards: &[&engine_cyberpunk::cards::Card]| -> Vec<String> {
                    cards.iter().map(|card| card.printed.slug.clone()).collect()
                };
                assert_eq!(slugs(&read.legends), slugs(&listed.legends));
                assert_eq!(slugs(&read.main), slugs(&listed.main));
            }
        }
    }
}

#[test]
fn une_carte_hors_de_toute_zone_est_refusee_jamais_ignoree() {
    let game = &games(book())[0];
    let mut state = game.states[0].clone();
    state.seats[1].zones.deck.remove(4);

    let refused = deck::of_state(&state, book()).unwrap_err().to_string();
    assert!(refused.contains("s1-m5 ne dit pas"), "{refused}");
}

/// Deux demandes d'une partie n'ont jamais la même graine, et deux parties non plus ; ce qui est caché au siège n'y entre pas.
#[test]
fn chaque_decision_a_sa_graine_que_le_cache_ne_change_pas() {
    let of = |state: &GameState, game: &Game, seed| {
        let offer = offer(state).unwrap();
        let reading = Reading::of(state, book(), Some(offer.request().seat), Some(&offer)).unwrap();
        search_seed(
            seed,
            &SearchInput::of(&reading, [&game.decks[0], &game.decks[1]]).unwrap(),
        )
    };
    let mut seeds = HashSet::new();
    let (mut asked, mut twins) = (0, 0);
    for game in &games(book()) {
        for state in choices(game) {
            asked += 1;
            let seed = of(state, game, 7);
            assert!(seeds.insert(seed), "une graine de recherche sert deux fois");
            assert_ne!(seed, of(state, game, 8));
            let viewer = state.request.as_ref().unwrap().seat;
            let hidden = HiddenCards::of(state, viewer, book()).unwrap();
            for shuffle in SHUFFLES {
                let (twin, other_cards) = twin(state, &hidden, shuffle).unwrap();
                assert_eq!(of(&twin, game, 7), seed);
                twins += usize::from(other_cards);
            }
        }
    }
    assert!(asked > 50 && twins > 50, "{asked} demandes, {twins} jumeaux");
}

fn mirror(seed: i64, seats: CpuSeats) -> WholeGame {
    let game = &games(book())[0];
    let origin = setup::origin(&game.decks[0], &game.decks[1], Some(seed));

    whole_game::play(origin, Imposed::NOTHING, seats, true, "mcts contre mcts", MAX_TURNS).unwrap()
}

/// La même graine de partie, la même partie, recherche comprise ; une autre graine ou un autre budget, une autre partie.
#[test]
fn mcts_contre_mcts_se_rejoue_a_l_octet() {
    let seats = |playouts| CpuSeats::new([MCTS, MCTS], Some(settings(playouts))).unwrap();
    let game = mirror(11, seats(3));
    let again = mirror(11, seats(3));

    assert!(game.end.result.is_some());
    assert_eq!(game.write(), again.write());
    assert_ne!(game.fingerprint, mirror(12, seats(3)).fingerprint);
    assert_ne!(game.fingerprint, mirror(11, seats(4)).fingerprint);
}

/// La réponse est une action de l'offre, la plus notée, et chaque action a sa note sous l'identifiant que l'arbitre juge.
#[test]
fn chaque_action_offerte_a_sa_note() {
    let game = &games(book())[0];
    let (mut kinds, mut lone) = (HashSet::new(), 0);
    for state in &game.states {
        let Some(offer) = offer(state) else { continue };
        if let [only] = offer.actions() {
            let answer = answer(state, 4);
            assert_eq!((answer.action_id.as_str(), answer.scores), (only.id(), None));
            assert_eq!(answer.decided_by, ONLY_LEGAL_ACTION);
            lone += 1;
            continue;
        }
        if !kinds.insert(state.request.as_ref().unwrap().kind.as_str()) {
            continue;
        }
        let answer = answer(state, 20);
        let scores = answer.scores.unwrap();
        let offered: HashSet<&str> = offer.actions().iter().map(|action| action.id()).collect();
        let noted: HashSet<&str> = scores.iter().map(|score| score.action_id.as_str()).collect();
        assert_eq!(noted, offered);
        assert_eq!(scores.len(), offer.actions().len());
        assert_eq!(scores.iter().map(|score| score.count.playouts()).sum::<u32>(), 20);
        let most = scores.iter().max_by_key(|score| score.count.playouts()).unwrap();
        let chosen = scores.iter().find(|score| score.action_id == answer.action_id).unwrap();
        assert_eq!(chosen.count.playouts(), most.count.playouts());
        assert_eq!(answer.decided_by, "mcts:20");
    }
    assert!(lone > 0 && kinds.len() > 3, "{lone} demandes à une action, {kinds:?}");
}

fn decide(state: &GameState, behaviour: &str) -> Value {
    json!({
        "state": {"version": CURRENT, "payload": state},
        "declared": null,
        "seat": state.request.as_ref().unwrap().seat,
        "behaviour": behaviour,
        "answered": null,
    })
}

#[test]
fn decide_rend_les_notes_de_mcts_et_la_forme_des_autres_ne_change_pas() {
    let game = &games(book())[0];
    let state = choices(game).last().unwrap();
    let mut body = decide(state, "mcts");
    body["search"] = search(12);
    let decision = result(GameRoute::Decide, &body)["decision"].clone();
    let scores = decision["scores"].as_object().unwrap();
    let sum = |key: &str| scores.values().map(|one| one[key].as_i64().unwrap()).sum::<i64>();

    assert_eq!(decision["decidedBy"], "mcts:12");
    assert_eq!(sum("score"), 12);
    assert_eq!(sum("wins") + sum("draws") + sum("losses"), 12);
    assert!(scores.values().all(|one| one["decisive"].is_null()));
    let highest = scores.values().map(|one| one["score"].as_i64()).max().unwrap();
    assert_eq!(
        scores[decision["actionId"].as_str().unwrap()]["score"].as_i64(),
        highest
    );
    let others = result(GameRoute::Decide, &decide(state, "baseline"));
    let keys: Vec<&String> = others["decision"].as_object().unwrap().keys().collect();
    assert_eq!(keys, ["actionId", "decidedBy"]);
}

const NO_BUDGET: &str = "The behaviour `mcts` searches within a budget of playouts, and none is given (ADR 0913).";

#[test]
fn sans_budget_mcts_est_refuse_et_un_budget_que_rien_ne_lit_aussi() {
    let game = &games(book())[0];
    let state = choices(game).next().unwrap();
    assert_eq!(bad(GameRoute::Decide, &decide(state, "mcts")), NO_BUDGET);
    let mut unread = decide(state, "baseline");
    unread["search"] = search(4);
    assert_eq!(
        bad(GameRoute::Decide, &unread),
        "« search » se tait : le comportement baseline ne cherche pas"
    );

    let mut body = play(["mcts", "baseline"], None);
    assert_eq!(bad(GameRoute::Play, &body), NO_BUDGET);
    body = play(["baseline", "random"], Some(search(4)));
    assert!(bad(GameRoute::Play, &body).starts_with("A search budget is given and no seat"));
    for (wrong, named) in [
        (json!(50), "un objet {playouts, exploration}"),
        (json!({"playouts": 50}), "manquantes : [exploration]"),
        (json!({"playouts": 0, "exploration": 1.4}), "« search.playouts »"),
        (
            json!({"playouts": 4_294_967_296_u64, "exploration": 1.4}),
            "« search.playouts »",
        ),
        (json!({"playouts": 50, "exploration": -1}), "« search.exploration »"),
        (json!({"playouts": 50, "exploration": null}), "« search.exploration »"),
    ] {
        body = play(["mcts", "baseline"], Some(wrong));
        let refused = bad(GameRoute::Play, &body);
        assert!(refused.contains(named), "{refused}");
    }

    let mut unbudgeted = campaign(1);
    unbudgeted.as_object_mut().unwrap().remove("search");
    assert_eq!(bad(GameRoute::Campaign, &unbudgeted), NO_BUDGET);
    let mut unread = campaign(1);
    unread["configuration"]["behaviours"]["deck"] = json!("random");
    assert!(bad(GameRoute::Campaign, &unread).starts_with("A search budget is given and no seat"));
}

fn list(name: &str) -> Value {
    let data: Value = serde_json::from_str(include_str!("counted-games.json")).unwrap();

    json!({"name": name, "list": data["lists"][name]})
}

fn play(behaviours: [&str; 2], search: Option<Value>) -> Value {
    let mut body = json!({
        "decks": [list("yyr"), list("ola_rry")], "seed": 5, "behaviours": behaviours, "trace": false, "fingerprint": false
    });
    if let Some(search) = search {
        body["search"] = search;
    }

    body
}

#[test]
fn jouer_mcts_contre_baseline_finit_et_se_rejoue() {
    let body = play(["mcts", "baseline"], Some(search(2)));
    let game = result(GameRoute::Play, &body);

    assert!(!game["end"]["payload"]["result"].is_null());
    assert_eq!(game, result(GameRoute::Play, &body));
}

fn campaign(threads: usize) -> Value {
    let signed = |name: &str, signature: &str| {
        let mut list = list(name);
        list["signature"] = json!(signature);
        list
    };

    json!({
        "configuration": {
            "format": "1.0", "deck": "yyr", "opponents": {"lists": ["ola_rry"]},
            "behaviours": {"deck": "mcts", "opponent": "baseline"},
            "seeds": 4, "variants": [{"deckHand": null, "opponentHand": null, "first": null}],
            "synthesis": ["actions", "measures"], "threads": threads
        },
        "seed": 11, "deck": signed("yyr", "yyr"), "opponents": [signed("ola_rry", "rry")], "search": search(2)
    })
}

#[test]
fn une_campagne_de_mcts_rend_la_meme_synthese_quel_que_soit_le_nombre_de_fils() {
    let alone = result(GameRoute::Campaign, &campaign(1));

    assert_eq!(alone["games"], 4);
    assert_eq!(alone, result(GameRoute::Campaign, &campaign(4)));
}

/// Les notes portent la main de qui a cherché : l'autre siège lit `null`, celui-ci les lit, un appelant du serveur aussi.
#[test]
fn le_journal_tait_les_notes_a_l_autre_siege() {
    let game = &games(book())[0];
    let hand = |state: &&GameState| {
        let ids = offer(state).unwrap();
        state.turn > 0
            && ids
                .actions()
                .iter()
                .any(|action| action.id().starts_with("sell_for_turn"))
    };
    let before = choices(game).find(hand).expect("une vente offerte");
    let seat = before.request.as_ref().unwrap().seat;
    let mut body = decide(before, "mcts");
    body["search"] = search(8);
    let decision = result(GameRoute::Decide, &body)["decision"].clone();
    let state = json!({"version": CURRENT, "payload": before});
    let offered = result(GameRoute::LegalActions, &json!({"state": state}));
    let answered = result(
        GameRoute::Answer,
        &json!({"state": state, "declared": null, "seat": seat, "action": decision["actionId"]}),
    );
    let read = |reader: Value| {
        json!({
            "states": [{"sequence": 0, "state": state}, {"sequence": 1, "state": answered["state"]}],
            "rows": [{
                "sequence": 1, "seat": seat, "kind": answered["fact"]["kind"], "rule": "8.10",
                "actionId": decision["actionId"], "alternatives": offered["offer"]["legalActions"],
                "detail": {"fact": answered["fact"], "scores": decision["scores"]}, "outcome": "accepted"
            }],
            "steps": [], "declared": null, "seat": reader
        })
    };
    let journal = |reader: Value| result(GameRoute::Journal, &read(reader))["rows"][0].clone();

    let rival = journal(json!(1 - seat));
    assert_eq!(
        (&rival["detail"]["scores"], &rival["masked"]),
        (&Value::Null, &json!(true))
    );
    assert!(rival["detail"].as_object().unwrap().contains_key("scores"));
    assert!(rival["alternatives"].is_null());
    let own = journal(json!(seat));
    let named: Vec<&str> = own["detail"]["scores"]
        .as_object()
        .unwrap()
        .keys()
        .map(String::as_str)
        .collect();
    let offered: Vec<&str> = own["alternatives"]
        .as_array()
        .unwrap()
        .iter()
        .map(|action| action["id"].as_str().unwrap())
        .collect();
    assert_eq!(
        named, offered,
        "nommées comme l'offre, une Legend face cachée par sa place"
    );
    assert!(named.iter().any(|id| id.contains("-legends-")));
    let text = written(GameRoute::Journal, &read(json!(seat)));
    let places: Vec<usize> = named
        .iter()
        .map(|id| text.find(&format!("\"{id}\":{{\"score\"")).unwrap())
        .collect();
    assert!(
        places.is_sorted(),
        "écrites dans cet ordre, pas dans celui des identités"
    );
    assert_eq!(journal(Value::Null)["detail"]["scores"], decision["scores"]);
}
