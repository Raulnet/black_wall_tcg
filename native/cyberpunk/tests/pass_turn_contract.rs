//! Passer le tour (cyberpunk E11/3.5), par les routes `answer` et `advance` de `CyberpunkEngine::handle` : la réponse
//! `pass_turn` à la demande `main_phase`, ses refus qui ne lisent pas l'offre entière, l'obligation d'attaquer (jugée
//! depuis la fiche 3.12, `AttackRules` porté), puis les pas imposés `lose_lag` et `reset_turn_actions`.
//!
//! L'état de départ est `setup-first-turn.json`, écrit par le PHP, modifié champ par champ pour ouvrir la demande
//! `main_phase` du tour 3. **Les refus attendus sont ceux du PHP** : chaque cas a été rejoué sur `Engine\Referee::answer()`
//! (le même état relu par `GameState::fromArray()`, le référé composé comme celui du harnais, `AbilityCharacteristics`
//! et ses `abilities()`), et sa règle et son message recopiés ici tels que le PHP les rend. La preuve à l'octet des
//! réponses acceptées et des pas, sur les 81 parties, les fixtures et les parties déclarées, est le registre de parité
//! (`make cyberpunk-rust-parity`).

use engine_core::{EngineRequest, GameEngine, GameRoute, Outcome, Refusal};
use engine_cyberpunk::CyberpunkEngine;
use engine_cyberpunk::state::CURRENT;
use serde_json::{Value, json};

fn first_turn() -> Value {
    let path = format!("{}/tests/states/setup-first-turn.json", env!("CARGO_MANIFEST_DIR"));
    serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap()
}

/// Le tour 3 du siège 0, la Main Phase ouverte et sa demande posée ; `s0-m01` (Corpo Security, une Unit) au terrain.
fn main_phase() -> Value {
    let mut state = first_turn();
    state["turn"] = json!(3);
    state["phase"] = json!("main");
    state["phaseStep"] = Value::Null;
    state["request"] = json!({"seat": 0, "kind": "main_phase"});
    let unit = state["seats"][0]["zones"]["hand"].as_array_mut().unwrap().remove(0);
    state["seats"][0]["zones"]["field"] = json!([unit]);
    state
}

fn handle(route: GameRoute, payload: &Value, extra: Value) -> Outcome {
    let mut body = json!({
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
    if let Value::Object(more) = extra {
        body.as_object_mut().unwrap().extend(more);
    }
    let Value::Object(body) = body else { unreachable!() };
    CyberpunkEngine.handle(&EngineRequest { route, body })
}

fn answer(payload: &Value, seat: i64, action: &str) -> Outcome {
    handle(GameRoute::Answer, payload, json!({"seat": seat, "action": action}))
}

fn result(outcome: Outcome) -> Value {
    let Outcome::Answered(text) = outcome else {
        panic!("{outcome:?}")
    };
    serde_json::from_str(text.as_str()).unwrap()
}

fn refused(rule: &str, message: &str) -> Outcome {
    Outcome::Refused(Refusal {
        code: "action_refused".to_owned(),
        rule: Some(rule.to_owned()),
        message: message.to_owned(),
    })
}

#[test]
fn passer_le_tour_ferme_la_main_phase() {
    let state = main_phase();

    let passed = result(answer(&state, 0, "pass_turn"));
    assert_eq!(
        passed["fact"],
        json!({"seat": 0, "kind": "main_phase", "option": "pass_turn", "designates": [], "actionId": "pass_turn"})
    );
    assert_eq!(passed["paid"], json!([]));
    assert_eq!(passed["skipped"], json!([]));
    // 8.9, 8.1.1 : la phase `end`, aucun pas encore pris, personne de demandé ; rien d'autre ne bouge.
    let mut expected = state.clone();
    expected["phase"] = json!("end");
    expected["request"] = Value::Null;
    assert_eq!(passed["state"]["payload"], expected);

    // Le pas suivant est servi depuis la fiche 3.29 : rien dû à la fin du tour, il va droit à
    // `end_of_turn_effects` et n'y change que `phaseStep` (épinglé à l'octet par le vecteur des événements
    // entendus, cas `end-first-turn-nothing-due`).
    let step = result(handle(GameRoute::Advance, &expected, json!({})));
    assert_eq!(
        step["step"],
        json!({"step": "end_of_turn_effects", "rules": ["8.16", "8.16.1", "8.16.2"], "seat": 0, "revealed": [], "draws": []})
    );
    let mut ended = expected.clone();
    ended["phaseStep"] = json!("end_of_turn_effects");
    assert_eq!(step["state"]["payload"], ended);
}

#[test]
fn les_refus_qui_ne_lisent_pas_l_offre_entiere_sont_ceux_du_php() {
    let state = main_phase();

    assert_eq!(
        answer(&state, 1, "pass_turn"),
        refused(
            "8.10",
            "Seat 1 is not asked: the `main_phase` request waits for seat 0."
        )
    );
    assert_eq!(
        answer(&state, 0, "pass_turn:s0-m01"),
        refused("8.9", "`pass_turn` designates 0 piece(s), not 1.")
    );
    assert_eq!(
        answer(&state, 0, "go_first"),
        refused(
            "8.10",
            "\"go_first\" is not a legal action of the `main_phase` request."
        )
    );
    assert_eq!(
        answer(&state, 0, "pass"),
        refused("8.10", "\"pass\" is not a legal action of the `main_phase` request.")
    );
}

#[test]
fn la_main_phase_sert_ses_reponses_et_son_offre() {
    let state = main_phase();

    // `play_program:s0-m34` est jugé depuis la fiche 3.9 (Synapse Burnout, payable) : accepté, son texte pend et la
    // demande se ferme — servi depuis la fiche 3.21, comparé à l'octet par le vecteur de la 3.9
    // (`tests/play_program.rs`) ; ici, la réponse est servie et la carte tenue par ses effets.
    let played = result(answer(&state, 0, "play_program:s0-m34"));
    assert_eq!(played["state"]["payload"]["request"], Value::Null);
    let pending = played["state"]["payload"]["effects"]["pending"].as_array().unwrap();
    assert!(!pending.is_empty(), "le texte du Program pend");
    assert_eq!(pending[0]["source"]["id"], "s0-m34");
    assert_eq!(pending[0]["source"]["zone"], Value::Null);
    // `activate` est jugée depuis la fiche 3.28 : la carte du terrain est face cachée (venue de la main), le refus
    // 8.14 est servi — le même que le cas `refused-not-friendly` du vecteur de la fiche, rendu par le PHP.
    assert_eq!(
        answer(&state, 0, "activate:s0-m01,l0"),
        refused(
            "8.14",
            "`activate:s0-m01,l0` does not name a friendly face-up Unit or Legend, or a Gear equipped to one, and a line."
        )
    );
    // L'offre entière de la Main Phase, servie depuis la fiche 4.1 : comparée à l'octet à ce que le PHP rend sur
    // le même état (rejoué sur `Engine\Referee::offer()`, recopié ici tel quel).
    let Value::Object(body) = json!({"state": {"version": CURRENT, "payload": state}}) else {
        unreachable!()
    };
    let offer = CyberpunkEngine.handle(&EngineRequest {
        route: GameRoute::LegalActions,
        body,
    });
    let Outcome::Answered(text) = offer else {
        panic!("{offer:?}")
    };
    assert_eq!(
        text.as_str(),
        r#"{"offer":{"request":{"seat":0,"kind":"main_phase","label":"Main Phase \u00b7 \u00e0 vous","rule":"8.10"},"legalActions":[{"id":"call_legend:s0-l1","kind":"call_legend","label":"Call a Legend","rule":"11.14.2.1","designates":["s0-l1"]},{"id":"call_legend:s0-l2","kind":"call_legend","label":"Call a Legend","rule":"11.14.2.1","designates":["s0-l2"]},{"id":"call_legend:s0-l3","kind":"call_legend","label":"Call a Legend","rule":"11.14.2.1","designates":["s0-l3"]},{"id":"pass_turn","kind":"pass_turn","label":"Passer le tour","rule":"8.9","designates":[]},{"id":"play_program:s0-m34","kind":"play_program","label":"Jouer","rule":"4.14","designates":["s0-m34"]},{"id":"sell_for_turn:s0-m19","kind":"sell_for_turn","label":"Sell for Turn","rule":"8.11.1","designates":["s0-m19"]},{"id":"sell_for_turn:s0-m34","kind":"sell_for_turn","label":"Sell for Turn","rule":"8.11.1","designates":["s0-m34"]},{"id":"sell_for_turn:s0-m37","kind":"sell_for_turn","label":"Sell for Turn","rule":"8.11.1","designates":["s0-m37"]}]}}"#
    );
}

/// Un effet de Mox Inciters du siège 1 (« A rival Unit must attack next turn if it can »), né au tour `born`, qui
/// nomme `cards`.
fn must_attack(born: i64, cards: Value) -> Value {
    let mut state = main_phase();
    state["effects"]["lasting"] = json!([{
        "source": {"id": "s1-m04", "card": "mox-inciters", "owner": 1, "seat": 1, "zone": "field", "faceUp": true, "power": 2},
        "controller": 1, "line": 0, "at": "effects.0", "cards": cards, "amount": null,
        "duration": "next_turn", "while": null, "turn": born
    }]);
    state
}

#[test]
fn une_unit_obligee_d_attaquer_est_jugee_par_ses_attaques() {
    // Né au tour 2, en vigueur au tour 3, il nomme une Unit du terrain : jugé par `AttackRules` depuis la fiche 3.12.
    // `s0-m01`, posée de la main sans `state`, n'est pas prête (9.3.1) : aucune de ses attaques n'est acceptée, le tour
    // passe. Le refus de 2.1 est prouvé par le vecteur PHP de `tests/attack.rs`.
    assert_eq!(
        result(answer(&must_attack(2, json!(["s0-m01"])), 0, "pass_turn"))["state"]["payload"]["phase"],
        "end"
    );
    // Sans carte nommée, sa classe est lue des caractéristiques depuis la fiche 3.27 : elle oblige chaque Unit
    // rivale du contrôleur — ici `s0-m01`, posée sans `state`, dont aucune attaque n'est acceptée (9.3.1), le
    // tour passe. Le refus de 2.1 sur une classe qui oblige une Unit qui PEUT attaquer est prouvé à l'octet par
    // le vecteur PHP (`tests/attack.rs`, cas `obliged-class` et `obliged-class-friendly`).
    assert_eq!(
        result(answer(&must_attack(2, json!([])), 0, "pass_turn"))["state"]["payload"]["phase"],
        "end"
    );

    // `next_turn` né ce tour-ci : pas encore en vigueur (`started()`), le tour passe.
    let unstarted = must_attack(3, json!(["s0-m01"]));
    let passed = result(answer(&unstarted, 0, "pass_turn"));
    assert_eq!(passed["state"]["payload"]["effects"], unstarted["effects"]);
    // Une Legend nommée n'est pas une pièce du terrain : aucune obligation, le tour passe.
    assert_eq!(
        result(answer(&must_attack(2, json!(["s0-l1"])), 0, "pass_turn"))["state"]["payload"]["phase"],
        "end"
    );
}

/// La fin du tour 3 du siège 0, `phaseStep` posé.
fn ending(step: &str) -> Value {
    let mut state = main_phase();
    state["phase"] = json!("end");
    state["request"] = Value::Null;
    state["phaseStep"] = json!(step);
    state
}

#[test]
fn lose_lag_retire_le_lag_des_deux_terrains() {
    let mut state = ending("end_of_turn_effects");
    state["seats"][0]["zones"]["field"][0]["lag"] = json!(true);
    let rival = state["seats"][1]["zones"]["hand"].as_array_mut().unwrap().remove(0);
    state["seats"][1]["zones"]["field"] = json!([rival]);
    state["seats"][1]["zones"]["field"][0]["lag"] = json!(true);

    let step = result(handle(GameRoute::Advance, &state, json!({})));
    assert_eq!(
        step["step"],
        json!({"step": "lose_lag", "rules": ["11.3.2"], "seat": 0, "revealed": [], "draws": []})
    );
    let mut expected = state.clone();
    expected["phaseStep"] = json!("lose_lag");
    expected["seats"][0]["zones"]["field"][0]["lag"] = json!(false);
    expected["seats"][1]["zones"]["field"][0]["lag"] = json!(false);
    assert_eq!(step["state"]["payload"], expected);
}

#[test]
fn reset_turn_actions_retourne_la_carte_vendue_et_rend_vente_et_appel() {
    let mut state = ending("lose_lag");
    // La carte vendue ce tour, face visible à l'Eddies area (ADR 0667) ; un appel du rival pendant ce tour (11.14.2.2).
    let mut sold = state["seats"][0]["zones"]["hand"].as_array_mut().unwrap().remove(0);
    sold["faceUp"] = json!(true);
    sold["state"] = json!("ready");
    let sold_id = sold["id"].clone();
    state["seats"][0]["zones"]["eddies"] = json!([sold]);
    state["seats"][0]["soldThisTurn"] = sold_id;
    state["seats"][0]["calledThisTurn"] = json!("s0-l1");
    state["seats"][1]["calledThisTurn"] = json!("s1-l1");

    let step = result(handle(GameRoute::Advance, &state, json!({})));
    assert_eq!(
        step["step"],
        json!({"step": "reset_turn_actions", "rules": ["8.11.1", "11.12.1.1", "11.14.2"], "seat": 0, "revealed": [], "draws": []})
    );
    let mut expected = state.clone();
    expected["phaseStep"] = json!("reset_turn_actions");
    expected["seats"][0]["zones"]["eddies"][0]["faceUp"] = json!(false);
    for seat in 0..2 {
        expected["seats"][seat]["soldThisTurn"] = Value::Null;
        expected["seats"][seat]["calledThisTurn"] = Value::Null;
    }
    assert_eq!(step["state"]["payload"], expected);

    // Puis `begin_turn` (aucun overtime) : le tour du rival commence.
    let next = result(handle(GameRoute::Advance, &expected, json!({})));
    assert_eq!(next["step"]["step"], "begin_turn");
}
