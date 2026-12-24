//! Le début du tour (cyberpunk E11/3.3), par la route `advance` de `CyberpunkEngine::handle` : la Start Phase
//! (`check_seven_gigs`, `start_of_turn_effects` servi depuis la fiche 3.29, `ready`, `draw`, `open_main_phase`),
//! `begin_overtime` et `begin_turn`, les fins de partie qu'ils prononcent, et l'état qu'aucune partie ne produit.
//!
//! L'état de départ est `setup-first-turn.json`, écrit par le PHP (la partie de fixture `cyberpunk-setup`, après
//! `begin_first_turn`) ; les états suivants sont ce même payload modifié champ par champ, pour atteindre une branche
//! (sept Gigs, un deck vide, la fin d'un tour). La preuve à l'octet sur les 81 parties, les fixtures et les parties
//! déclarées est le registre de parité (`make cyberpunk-rust-parity`).

use engine_core::{EngineRequest, GameEngine, GameRoute, Outcome};
use engine_cyberpunk::CyberpunkEngine;
use engine_cyberpunk::state::CURRENT;
use serde_json::{Value, json};

/// Le payload suivi du tour 1, relu : le siège 0 commence, ses deux Legends de gauche dépensées (7.7.4).
fn first_turn() -> Value {
    let path = format!("{}/tests/states/setup-first-turn.json", env!("CARGO_MANIFEST_DIR"));
    serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap()
}

fn handle(payload: &Value) -> Outcome {
    let body = json!({
        "state": { "version": CURRENT, "payload": payload },
        "declared": {
            "rolls": [[14, 9]],
            "decks": [[], []],
            "legends": [[], []],
            "mulligans": [[], []],
            "answers": [[], []],
            "gigs": [[], []]
        }
    });
    let Value::Object(body) = body else { unreachable!() };
    CyberpunkEngine.handle(&EngineRequest {
        route: GameRoute::Advance,
        body,
    })
}

/// Le `result` d'un pas servi (`200`), relu.
fn advance(payload: &Value) -> Value {
    let Outcome::Answered(text) = handle(payload) else {
        panic!("{:?}", handle(payload))
    };
    serde_json::from_str(text.as_str()).unwrap()
}

#[test]
fn la_start_phase_du_tour_1_et_son_pas_d_effets_sans_rien_du() {
    let start = first_turn();

    // 8.6.1 : aucun Gig, les Fixer areas pleines — le compte des tours commencés vides reste à zéro.
    let checked = advance(&start);
    assert_eq!(
        checked["step"],
        json!({"step": "check_seven_gigs", "rules": ["1.11.1", "8.6.1", "1.10", "1.10.1"], "seat": 0, "revealed": {"gigs": 0}, "draws": []})
    );
    assert_eq!(checked["skipped"], json!([]));
    let mut expected = start.clone();
    expected["phaseStep"] = json!("check_seven_gigs");
    assert_eq!(checked["state"]["payload"], expected);

    // `start_of_turn_effects` est servi depuis la fiche 3.29 : rien dû au tour 1 (les Legends sont face cachée),
    // le pas n'y change que `phaseStep` — épinglé à l'octet par le vecteur des événements entendus (cas
    // `start-first-turn-nothing-due`).
    let affected = advance(&expected);
    assert_eq!(
        affected["step"],
        json!({"step": "start_of_turn_effects", "rules": ["8.6.2"], "seat": 0, "revealed": [], "draws": []})
    );
    expected["phaseStep"] = json!("start_of_turn_effects");
    assert_eq!(affected["state"]["payload"], expected);

    // 8.6.3, 7.7.4 : au tour 1, les Legends dépensées le restent.
    let readied = advance(&expected);
    assert_eq!(readied["step"]["step"], "ready");
    assert_eq!(readied["step"]["revealed"], json!([]));
    let mut after = expected.clone();
    after["phaseStep"] = json!("ready");
    assert_eq!(readied["state"]["payload"], after);

    // 8.6.4 : la carte du sommet du deck à la fin de la main ; 8.6.5.1 : des Gigs au Fixer, le « roll in » demandé.
    let drawn = advance(&after);
    let top = after["seats"][0]["zones"]["deck"][0].clone();
    let payload = &drawn["state"]["payload"];
    assert_eq!(drawn["step"]["step"], "draw");
    assert_eq!(payload["seats"][0]["zones"]["hand"][6], top);
    assert_eq!(payload["seats"][0]["zones"]["deck"].as_array().unwrap().len(), 33);
    assert_eq!(payload["request"], json!({"seat": 0, "kind": "roll_in"}));
    assert_eq!(payload["phaseStep"], "draw");

    // La demande `roll_in` est la fiche 3.4 : un état au repos n'avance pas — fiche 4.1, la forme
    // `{"step":null,"skipped":[],"state":…}`, l'état reçu réécrit. Répondue, la Main Phase s'ouvre.
    let rest = advance(payload);
    assert_eq!(rest["step"], Value::Null);
    assert_eq!(rest["skipped"], json!([]));
    assert_eq!(rest["state"]["payload"], *payload);
    let mut rolled = payload.clone();
    rolled["request"] = Value::Null;
    let opened = advance(&rolled);
    assert_eq!(opened["step"]["step"], "open_main_phase");
    assert_eq!(opened["state"]["payload"]["phase"], "main");
    assert_eq!(opened["state"]["payload"]["phaseStep"], Value::Null);
    assert_eq!(
        opened["state"]["payload"]["request"],
        json!({"seat": 0, "kind": "main_phase"})
    );
}

#[test]
fn au_tour_suivant_les_legends_se_redressent() {
    let mut state = first_turn();
    state["turn"] = json!(3);
    state["phaseStep"] = json!("start_of_turn_effects");

    let readied = advance(&state);
    let legends = &readied["state"]["payload"]["seats"][0]["zones"]["legends"];
    assert!(legends.as_array().unwrap().iter().all(|card| card["state"] == "ready"));
}

#[test]
fn sept_gigs_au_debut_du_tour_gagnent() {
    let mut state = first_turn();
    // Les six dés du siège 0 et un du siège 1 dans le Gig area du siège 0 : sept Gigs.
    let mut gigs: Vec<Value> = state["seats"][0]["zones"]["fixer"].as_array().unwrap().clone();
    let mut rival = state["seats"][1]["zones"]["fixer"].as_array().unwrap().clone();
    gigs.push(rival.remove(0));
    state["seats"][0]["zones"]["fixer"] = json!([]);
    state["seats"][0]["zones"]["gig"] = json!(gigs);
    state["seats"][1]["zones"]["fixer"] = json!(rival);

    let checked = advance(&state);
    assert_eq!(checked["step"]["revealed"], json!({"gigs": 7}));
    assert_eq!(
        checked["state"]["payload"]["result"],
        json!({"winner": 0, "cause": "seven_gigs"})
    );
    // 1.13 : la partie finie, aucun pas ne suit — fiche 4.1 : la forme au repos `{"step":null,…}`.
    let rest = advance(&checked["state"]["payload"]);
    assert_eq!(rest["step"], Value::Null);
    assert_eq!(
        rest["state"]["payload"]["result"],
        json!({"winner": 0, "cause": "seven_gigs"})
    );
}

#[test]
fn deux_tours_commences_fixers_vides_comptent() {
    let mut state = first_turn();
    state["seats"][0]["zones"]["gig"] = state["seats"][0]["zones"]["fixer"].clone();
    state["seats"][1]["zones"]["gig"] = state["seats"][1]["zones"]["fixer"].clone();
    state["seats"][0]["zones"]["fixer"] = json!([]);
    state["seats"][1]["zones"]["fixer"] = json!([]);
    state["emptyFixerTurns"] = json!(1);

    let checked = advance(&state);
    assert_eq!(checked["state"]["payload"]["emptyFixerTurns"], 2);
    assert_eq!(checked["state"]["payload"]["result"], Value::Null);
}

#[test]
fn piocher_dans_un_deck_vide_perd() {
    let mut state = first_turn();
    state["phaseStep"] = json!("ready");
    state["seats"][0]["zones"]["trash"] = state["seats"][0]["zones"]["deck"].clone();
    state["seats"][0]["zones"]["deck"] = json!([]);

    let drawn = advance(&state);
    let payload = &drawn["state"]["payload"];
    assert_eq!(payload["result"], json!({"winner": 1, "cause": "empty_deck"}));
    assert_eq!(payload["request"], Value::Null);
    assert_eq!(payload["phaseStep"], "draw");
}

/// La fin du tour 1 du siège 0, `reset_turn_actions` pris : ce qui reste est `begin_overtime` ou `begin_turn`.
fn turn_ending(empty_fixer_turns: i64, overtime: bool) -> Value {
    let mut state = first_turn();
    state["phase"] = json!("end");
    state["phaseStep"] = json!("reset_turn_actions");
    state["emptyFixerTurns"] = json!(empty_fixer_turns);
    state["overtime"] = json!(overtime);
    state
}

#[test]
fn l_overtime_commence_apres_deux_tours_fixers_vides() {
    let begun = advance(&turn_ending(2, false));
    assert_eq!(
        begun["step"],
        json!({"step": "begin_overtime", "rules": ["8.17", "1.11.1", "1.11.2"], "seat": 0, "revealed": {"gigs": [0, 0]}, "draws": []})
    );
    let payload = &begun["state"]["payload"];
    assert_eq!(payload["overtime"], true);
    assert_eq!(payload["phaseStep"], "begin_overtime");
    assert_eq!(payload["result"], Value::Null);

    // Puis le tour du Rival.
    let next = advance(payload);
    assert_eq!(next["step"]["step"], "begin_turn");
    assert_eq!(next["step"]["seat"], 1);
}

#[test]
fn sept_gigs_deja_la_gagnent_quand_l_overtime_commence() {
    let mut state = turn_ending(2, false);
    let mut gigs: Vec<Value> = state["seats"][0]["zones"]["fixer"].as_array().unwrap().clone();
    let mut rival = state["seats"][1]["zones"]["fixer"].as_array().unwrap().clone();
    gigs.insert(0, rival.remove(0));
    state["seats"][1]["zones"]["fixer"] = json!([]);
    state["seats"][1]["zones"]["gig"] = json!(gigs);
    state["seats"][0]["zones"]["fixer"] = json!([]);
    state["seats"][0]["zones"]["gig"] = json!(rival);

    let begun = advance(&state);
    assert_eq!(begun["step"]["revealed"], json!({"gigs": [5, 7]}));
    assert_eq!(
        begun["state"]["payload"]["result"],
        json!({"winner": 1, "cause": "overtime"})
    );
}

#[test]
fn le_tour_du_rival_commence() {
    let begun = advance(&turn_ending(2, true));
    assert_eq!(
        begun["step"],
        json!({"step": "begin_turn", "rules": ["8.18"], "seat": 1, "revealed": [], "draws": []})
    );
    let payload = &begun["state"]["payload"];
    assert_eq!(payload["turn"], 2);
    assert_eq!(payload["activeSeat"], 1);
    assert_eq!(payload["phase"], "start");
    assert_eq!(payload["phaseStep"], Value::Null);
}

#[test]
fn pas_servis_et_non_portes_du_tour() {
    // La fin du tour avant `lose_lag` est servie depuis la fiche 3.29 : rien dû, les deux états vont droit à
    // `end_of_turn_effects` et n'y changent que `phaseStep` (épinglé à l'octet par le vecteur des événements
    // entendus, cas `end-first-turn-nothing-due` et `end-first-turn-triggers-passed`) ; `lose_lag` et
    // `reset_turn_actions` restent dans `pass_turn_contract.rs`.
    for step in [Value::Null, json!("end_of_turn_triggers")] {
        let mut state = turn_ending(0, false);
        state["phaseStep"] = step;
        let taken = advance(&state);
        assert_eq!(
            taken["step"],
            json!({"step": "end_of_turn_effects", "rules": ["8.16", "8.16.1", "8.16.2"], "seat": 0, "revealed": [], "draws": []})
        );
        let mut expected = state.clone();
        expected["phaseStep"] = json!("end_of_turn_effects");
        assert_eq!(taken["state"]["payload"], expected);
    }
    // La Main Phase sans demande ni attaque : la demande `main_phase` rouverte par `resume_main_phase`
    // (fiche 3.18, 10.11.1).
    let mut main = first_turn();
    main["phase"] = json!("main");
    let step = advance(&main);
    assert_eq!(step["step"]["step"], json!("resume_main_phase"));
    assert_eq!(
        step["state"]["payload"]["request"],
        json!({"seat": 0, "kind": "main_phase"})
    );
    // Une attaque au pas `fight` contre le Gig area : 9.4 et 9.5 la mènent au Steal Step, aucune partie n'y arrive.
    let mut main = first_turn();
    main["phase"] = json!("main");
    main["attack"] = json!({"attacker": "s0-m90", "target": null, "step": "fight", "chosen": []});
    let Outcome::InvalidState { guard, .. } = handle(&main) else {
        panic!("{:?}", handle(&main))
    };
    assert_eq!(guard, "wrong_attack_target");

    // Un `ready` qu'un effet à durée interdit sans nommer ses cartes (« a rival Unit ») : sa classe est lue des
    // caractéristiques depuis la fiche 3.27 — l'Unit dépensée du terrain, couverte, reste dépensée et `kept` la
    // nomme, pendant que les Legends se redressent — même scénario que le cas `ready-class-kept` du vecteur
    // `restrictions`, rendu par le PHP et comparé à l'octet (les asserts ici sont ceux du contrat Rust).
    let mut state = can_t_ready(json!([]));
    let mut unit = state["seats"][0]["zones"]["hand"][0].clone();
    unit["state"] = json!("spent");
    let unit_id = unit["id"].clone();
    state["seats"][0]["zones"]["field"] = json!([unit]);
    let hand = state["seats"][0]["zones"]["hand"].as_array().unwrap()[1..].to_vec();
    state["seats"][0]["zones"]["hand"] = json!(hand);
    let readied = advance(&state);
    assert_eq!(readied["step"]["step"], json!("ready"));
    assert_eq!(readied["step"]["revealed"], json!({"kept": [unit_id]}));
    assert_eq!(
        readied["state"]["payload"]["seats"][0]["zones"]["field"][0]["state"],
        json!("spent")
    );
    for legend in readied["state"]["payload"]["seats"][0]["zones"]["legends"]
        .as_array()
        .unwrap()
    {
        assert_eq!(legend["state"], json!("ready"));
    }
    // Une place qui ne résout pas dans le CardAst de la source : le PHP rend `null` (`Paths::node()`) et ne lit
    // rien — le pas est servi, rien n'est gardé — même scénario que le cas `ready-nested-null` du vecteur
    // `restrictions` (mêmes `cards` et même `at`), rendu par le PHP et comparé à l'octet.
    let mut state = can_t_ready(json!(["s0-l1"]));
    state["effects"]["lasting"][0]["at"] = json!("effects.0.options.0.effects.0");
    let readied = advance(&state);
    assert_eq!(readied["step"]["step"], json!("ready"));
    assert_eq!(readied["step"]["revealed"], json!([]));
}

/// Le tour 3 du siège 0, `start_of_turn_effects` pris, sous un effet de Pacifica Netrunner (« a rival Unit can't ready
/// until your next turn ») du siège 1 qui nomme `cards`.
fn can_t_ready(cards: Value) -> Value {
    let mut state = first_turn();
    state["turn"] = json!(3);
    state["phaseStep"] = json!("start_of_turn_effects");
    state["effects"]["lasting"] = json!([{
        "source": {"id": "s1-m01", "card": "pacifica-netrunner", "owner": 1, "seat": 1, "zone": "field", "faceUp": true, "power": 3},
        "controller": 1, "line": 0, "at": "effects.0", "cards": cards, "amount": null,
        "duration": "until_your_next_turn", "while": null, "turn": 2
    }]);
    state
}

#[test]
fn une_carte_qu_un_effet_nomme_ne_se_redresse_pas() {
    let state = can_t_ready(json!([first_turn()["seats"][0]["zones"]["legends"][1]["id"]]));
    let legends = first_turn()["seats"][0]["zones"]["legends"].clone();

    let readied = advance(&state);
    assert_eq!(readied["step"]["revealed"], json!({"kept": [legends[1]["id"]]}));
    let after = &readied["state"]["payload"]["seats"][0]["zones"]["legends"];
    assert_eq!(after[0]["state"], "ready");
    assert_eq!(after[1]["state"], "spent");
    // `Lasting::kept()` : la Legend reste au Legends area, l'effet la nomme toujours.
    assert_eq!(
        readied["state"]["payload"]["effects"]["lasting"],
        state["effects"]["lasting"]
    );
}
