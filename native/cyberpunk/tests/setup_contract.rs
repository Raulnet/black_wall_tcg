//! La mise en place (cyberpunk E11/3.1, 3.2), route par route, par `CyberpunkEngine::handle` — le jet des d20, les
//! mélanges et les mains de départ, les mulligans, les Legends dépensées et le début du premier tour (`advance`), les
//! offres de `first_or_second` et de `mulligan` (`legal-actions`), leurs réponses et leurs refus (`answer`).
//!
//! Les états suivis sont ceux de la partie de fixture `cyberpunk-setup` (déclarée, jets `[[14, 9]]`), tels que
//! `json_encode()` du PHP les écrit (`cyberpunk:state:export`) : `setup-first-or-second.json` au repos sur sa première
//! demande, `setup-mulligan.json` au repos sur la deuxième (après `go_first`), `setup-first-turn.json` après
//! `begin_first_turn` (les deux mains gardées). Les résultats attendus
//! sont écrits à la main à partir de ces octets et des exemples de `document/engine/http.md` ; la preuve à l'octet sur
//! les 81 parties et les parties déclarées est le registre de parité (`make cyberpunk-rust-parity`).

use engine_core::{EngineRequest, GameEngine, GameRoute, Outcome, RawJson, Refusal};
use engine_cyberpunk::CyberpunkEngine;
use engine_cyberpunk::chance::Chance;
use engine_cyberpunk::fact::{Fact, FactApplier};
use engine_cyberpunk::referee::Referee;
use engine_cyberpunk::request::ActionKind;
use engine_cyberpunk::setup::declared_draws;
use engine_cyberpunk::state::{self, CURRENT, RequestKind};
use serde_json::{Value, json};

/// Les octets d'un payload suivi, sans le saut de ligne final.
fn tracked(name: &str) -> String {
    let path = format!("{}/tests/states/{name}.json", env!("CARGO_MANIFEST_DIR"));
    std::fs::read_to_string(path).unwrap().trim_end().to_owned()
}

fn at_rest() -> String {
    tracked("setup-first-or-second")
}

/// L'état au repos sur `first_or_second`, `go_first` répondu : le premier joueur fixé, personne de demandé.
fn chosen() -> String {
    at_rest()
        .replacen("\"firstPlayer\":null", "\"firstPlayer\":0", 1)
        .replacen(
            "\"request\":{\"seat\":0,\"kind\":\"first_or_second\"}",
            "\"request\":null",
            1,
        )
}

/// Le `result` d'une route qui répond `200`, relu.
fn result(outcome: Outcome) -> Value {
    let Outcome::Answered(text) = outcome else {
        panic!("{outcome:?}")
    };
    serde_json::from_str(text.as_str()).unwrap()
}

fn advance(state: &Value) -> Value {
    result(handle(
        GameRoute::Advance,
        json!({ "state": state, "declared": declaration(json!([[14, 9]])) }),
    ))
}

/// La réponse d'un siège à l'état enveloppé `state`, acceptée : son `result`.
fn answered_from(state: &Value, seat: i64, action: &str) -> Value {
    result(handle(
        GameRoute::Answer,
        json!({ "state": state, "declared": declaration(json!([[14, 9]])), "seat": seat, "action": action }),
    ))
}

/// Les identités d'une zone d'un siège d'un état enveloppé.
fn ids(state: &Value, seat: usize, zone: &str) -> Vec<String> {
    state["payload"]["seats"][seat]["zones"][zone]
        .as_array()
        .unwrap()
        .iter()
        .map(|card| card["id"].as_str().unwrap().to_owned())
        .collect()
}

/// Le même état AVANT son jet : personne de demandé, aucun tirage fait — l'origine de la partie.
fn origin() -> String {
    at_rest()
        .replacen("\"randomDraws\":2", "\"randomDraws\":0", 1)
        .replacen(
            "\"request\":{\"seat\":0,\"kind\":\"first_or_second\"}",
            "\"request\":null",
            1,
        )
}

fn declaration(rolls: Value) -> Value {
    json!({
        "rolls": rolls,
        "decks": [["corpo-security", "augmented-negotiators", "maxtac-av", "riot-shield", "synapse-burnout", "take-control"], []],
        "legends": [[], []],
        "mulligans": [[], []],
        "answers": [["go_first", "keep_hand"], ["keep_hand"]],
        "gigs": [[], []]
    })
}

fn wrapped(payload: &str) -> Value {
    json!({ "version": CURRENT, "payload": serde_json::from_str::<Value>(payload).unwrap() })
}

fn handle(route: GameRoute, body: Value) -> Outcome {
    let Value::Object(body) = body else { unreachable!() };
    CyberpunkEngine.handle(&EngineRequest { route, body })
}

fn answered(text: String) -> Outcome {
    Outcome::Answered(RawJson::new(text))
}

fn answer(payload: &str, seat: i64, action: &str) -> Outcome {
    handle(
        GameRoute::Answer,
        json!({ "state": wrapped(payload), "declared": declaration(json!([[14, 9]])), "seat": seat, "action": action }),
    )
}

#[test]
fn le_jet_des_d20_rend_le_pas_et_l_etat_au_repos_sur_first_or_second() {
    let outcome = handle(
        GameRoute::Advance,
        json!({ "state": wrapped(&origin()), "declared": declaration(json!([[14, 9]])) }),
    );

    let step = r#"{"step":"roll_for_chooser","rules":["7.5.1"],"seat":0,"revealed":{"rolls":[14,9],"chooser":0},"draws":[0,1]}"#;
    let expected = format!(
        r#"{{"step":{step},"skipped":[],"state":{{"version":"{CURRENT}","payload":{}}}}}"#,
        at_rest()
    );
    assert_eq!(outcome, answered(expected));
}

#[test]
fn une_egalite_ne_demande_personne_et_le_jet_suivant_lit_les_rangs_2_et_3() {
    let tie = declaration(json!([[7, 7], [14, 9]]));
    let first = handle(
        GameRoute::Advance,
        json!({ "state": wrapped(&origin()), "declared": tie.clone() }),
    );
    let Outcome::Answered(first) = first else {
        panic!("{first:?}")
    };
    let result: Value = serde_json::from_str(first.as_str()).unwrap();

    assert_eq!(
        result["step"],
        json!({"step":"roll_for_chooser","rules":["7.5.1"],"seat":null,"revealed":{"rolls":[7,7],"chooser":null},"draws":[0,1]})
    );
    assert_eq!(result["state"]["payload"]["request"], Value::Null);
    assert_eq!(result["state"]["payload"]["randomDraws"], json!(2));

    let second = handle(
        GameRoute::Advance,
        json!({ "state": result["state"].clone(), "declared": tie }),
    );
    let Outcome::Answered(second) = second else {
        panic!("{second:?}")
    };
    let result: Value = serde_json::from_str(second.as_str()).unwrap();
    assert_eq!(result["step"]["revealed"], json!({"rolls":[14,9],"chooser":0}));
    assert_eq!(result["step"]["draws"], json!([2, 3]));
    assert_eq!(
        result["state"]["payload"]["request"],
        json!({"seat":0,"kind":"first_or_second"})
    );
}

#[test]
fn l_offre_de_first_or_second_est_celle_du_php() {
    let outcome = handle(GameRoute::LegalActions, json!({ "state": wrapped(&at_rest()) }));

    let expected = r#"{"offer":{"request":{"seat":0,"kind":"first_or_second","label":"Premier ou second","rule":"7.5.2"},"legalActions":[{"id":"go_first","kind":"go_first","label":"Jouer premier","rule":"7.5.2","designates":[]},{"id":"go_second","kind":"go_second","label":"Jouer second","rule":"7.5.2","designates":[]}]}}"#;
    assert_eq!(outcome, answered(expected.to_owned()));
}

#[test]
fn go_first_et_go_second_fixent_le_premier_joueur_et_ferment_la_demande() {
    for (action, first) in [("go_first", 0), ("go_second", 1)] {
        let after = at_rest()
            .replacen("\"firstPlayer\":null", &format!("\"firstPlayer\":{first}"), 1)
            .replacen(
                "\"request\":{\"seat\":0,\"kind\":\"first_or_second\"}",
                "\"request\":null",
                1,
            );
        let expected = format!(
            r#"{{"fact":{{"seat":0,"kind":"first_or_second","option":"{action}","designates":[],"actionId":"{action}"}},"paid":[],"skipped":[],"state":{{"version":"{CURRENT}","payload":{after}}}}}"#
        );

        assert_eq!(answer(&at_rest(), 0, action), answered(expected), "{action}");
    }
}

#[test]
fn un_siege_non_demande_et_une_action_hors_de_l_offre_sont_des_refus_de_regle() {
    let refused = |message: &str| {
        Outcome::Refused(Refusal {
            code: "action_refused".to_owned(),
            rule: Some("7.5.2".to_owned()),
            message: message.to_owned(),
        })
    };

    assert_eq!(
        answer(&at_rest(), 1, "go_first"),
        refused("Seat 1 is not asked: the `first_or_second` request waits for seat 0.")
    );
    assert_eq!(
        answer(&at_rest(), 0, "keep_hand"),
        refused("\"keep_hand\" is not a legal action of the `first_or_second` request.")
    );
}

#[test]
fn l_etat_au_repos_et_le_rien_demande_sont_servis() {
    let declared = declaration(json!([[14, 9]]));

    // Le premier tour a commencé : `check_seven_gigs` est servi (fiche 3.3), puis `start_of_turn_effects` l'est
    // depuis la fiche 3.29 — rien dû au tour 1 (les Legends sont face cachée), le pas n'y change que `phaseStep`,
    // épinglé à l'octet par le vecteur des événements entendus (cas `start-first-turn-nothing-due`).
    let first_turn: Value = serde_json::from_str(&tracked("setup-first-turn")).unwrap();
    let checked = advance(&wrapped(&tracked("setup-first-turn")));
    assert_eq!(checked["step"]["step"], "check_seven_gigs");
    assert_ne!(checked["state"]["payload"], first_turn);
    let affected = advance(&checked["state"]);
    assert_eq!(
        affected["step"],
        json!({"step": "start_of_turn_effects", "rules": ["8.6.2"], "seat": 0, "revealed": [], "draws": []})
    );
    let mut expected = checked["state"]["payload"].clone();
    expected["phaseStep"] = json!("start_of_turn_effects");
    assert_eq!(affected["state"]["payload"], expected);
    // Fiche 4.1 : un état au repos (une demande ouverte) rend la forme `{"step":null,…}`, l'état reçu réécrit
    // à l'octet sous sa version courante.
    assert_eq!(
        handle(
            GameRoute::Advance,
            json!({ "state": wrapped(&at_rest()), "declared": declared.clone() })
        ),
        answered(format!(
            "{{\"step\":null,\"skipped\":[],\"state\":{{\"version\":\"{CURRENT}\",\"payload\":{}}}}}",
            at_rest()
        ))
    );
    // Fiche 4.1 : personne n'est demandé — `legal-actions` rend `{"offer":null}`, `answer` le refus de
    // `ActionVerdict::nothing_asked` (7.4 au tour 0, 8.1 ensuite), l'état inchangé.
    assert_eq!(
        handle(GameRoute::LegalActions, json!({ "state": wrapped(&chosen()) })),
        answered("{\"offer\":null}".to_owned())
    );
    assert_eq!(
        handle(
            GameRoute::Answer,
            json!({ "state": wrapped(&chosen()), "declared": declared, "seat": 0, "action": "go_first" })
        ),
        Outcome::Refused(Refusal {
            code: "action_refused".to_owned(),
            rule: Some("7.4".to_owned()),
            message: "No seat is asked anything: \"go_first\" from seat 0 answers nothing.".to_owned(),
        })
    );
}

#[test]
fn les_melanges_et_les_mains_de_depart_rendent_l_etat_du_php() {
    let outcome = handle(
        GameRoute::Advance,
        json!({ "state": wrapped(&chosen()), "declared": declaration(json!([[14, 9]])) }),
    );

    let step =
        r#"{"step":"shuffle_and_draw","rules":["7.6.1","7.7.1","7.9.1"],"seat":null,"revealed":[],"draws":[2,3,4,5]}"#;
    let expected = format!(
        r#"{{"step":{step},"skipped":[],"state":{{"version":"{CURRENT}","payload":{}}}}}"#,
        tracked("setup-mulligan")
    );
    assert_eq!(outcome, answered(expected));
}

#[test]
fn l_offre_de_mulligan_garde_ou_rend_la_main() {
    let offer = result(handle(
        GameRoute::LegalActions,
        json!({ "state": wrapped(&tracked("setup-mulligan")) }),
    ));

    assert_eq!(offer["offer"]["request"]["kind"], json!("mulligan"));
    assert_eq!(offer["offer"]["request"]["seat"], json!(0));
    let actions: Vec<&str> = offer["offer"]["legalActions"]
        .as_array()
        .unwrap()
        .iter()
        .map(|action| action["id"].as_str().unwrap())
        .collect();
    assert_eq!(actions, ["keep_hand", "use_mulligan"]);
}

#[test]
fn deux_mains_gardees_puis_les_legends_depensees_puis_le_premier_tour_rendent_l_etat_du_php() {
    let mulligan = wrapped(&tracked("setup-mulligan"));
    let first = answered_from(&mulligan, 0, "keep_hand");
    assert_eq!(
        first["state"]["payload"]["request"],
        json!({"seat": 1, "kind": "mulligan"})
    );
    let second = answered_from(&first["state"], 1, "keep_hand");
    assert_eq!(second["state"]["payload"]["request"], Value::Null);

    let spent = advance(&second["state"]);
    assert_eq!(
        spent["step"],
        json!({"step":"spend_legends","rules":["7.7.4"],"seat":0,"revealed":[],"draws":[]})
    );
    let begun = advance(&spent["state"]);
    assert_eq!(
        begun["step"],
        json!({"step":"begin_first_turn","rules":["8.2.1"],"seat":0,"revealed":[],"draws":[]})
    );
    assert_eq!(begun["state"], wrapped(&tracked("setup-first-turn")));
}

#[test]
fn un_mulligan_rend_la_main_sur_le_deck_puis_la_pioche_dans_l_ordre_declare() {
    let mulligan = wrapped(&tracked("setup-mulligan"));
    let hand = ids(&mulligan, 0, "hand");
    let returned = answered_from(&mulligan, 0, "use_mulligan");
    assert_eq!(returned["state"]["payload"]["request"], Value::Null);
    assert!(ids(&returned["state"], 0, "hand").is_empty());
    assert_eq!(ids(&returned["state"], 0, "deck")[..6], hand[..]);

    let redrawn = advance(&returned["state"]);
    assert_eq!(
        redrawn["step"],
        json!({"step":"mulligan_redraw","rules":["7.9.3.2","7.9.3.3"],"seat":0,"revealed":[],"draws":[6]})
    );
    // `mulligans` ne déclare rien pour le siège 0 : le deck reprend l'ordre de la liste (`PileOrder`).
    let listed: Vec<String> = (1..=6).map(|number| format!("s0-m{number:02}")).collect();
    assert_eq!(ids(&redrawn["state"], 0, "hand"), listed);
    assert_eq!(redrawn["state"]["payload"]["randomDraws"], json!(7));
    assert_eq!(
        redrawn["state"]["payload"]["request"],
        json!({"seat": 1, "kind": "mulligan"})
    );
}

#[test]
fn un_refus_de_mulligan_est_un_refus_de_regle() {
    let outcome = handle(
        GameRoute::Answer,
        json!({ "state": wrapped(&tracked("setup-mulligan")), "declared": declaration(json!([[14, 9]])), "seat": 1, "action": "keep_hand" }),
    );
    assert!(
        matches!(outcome, Outcome::Refused(Refusal { ref code, .. }) if code == "action_refused"),
        "{outcome:?}"
    );
}

#[test]
fn une_declaration_refusee_ou_qui_ne_donne_pas_le_tirage_est_une_requete_fausse() {
    let bad = handle(
        GameRoute::Advance,
        json!({ "state": wrapped(&origin()), "declared": declaration(json!([[3, 3]])) }),
    );
    assert_eq!(
        bad,
        Outcome::BadRequest {
            message: "Declaration refused at \"rolls.0\": the last throw is a tie: nobody would choose, and a tie is thrown again (ADR 0670).".to_owned()
        }
    );

    // L'état a déjà tiré deux fois, la déclaration ne déclare qu'un jet : au rang 2, elle déclare le mélange d'un deck
    // (`DeclaredSetupDraws`), et le jet suivant ne peut pas le lire.
    let throw_at = |rank: i64| {
        let past = origin().replacen("\"randomDraws\":0", &format!("\"randomDraws\":{rank}"), 1);
        handle(
            GameRoute::Advance,
            json!({ "state": wrapped(&past), "declared": declaration(json!([[14, 9]])) }),
        )
    };
    assert_eq!(
        throw_at(2),
        Outcome::BadRequest {
            message: "Draw 2: the declaration gives an order; the game draws an integer in [1, 20].".to_owned()
        }
    );
    // Au-delà des quatre mélanges et des deux mulligans, rien n'est déclaré.
    assert_eq!(
        throw_at(8),
        Outcome::BadRequest {
            message: "Draw 8: the declaration of the game declares no draw at this rank.".to_owned()
        }
    );
}

#[test]
fn appliquer_un_fait_avance_jusqu_au_repos_suivant_comme_le_php() {
    let Value::Object(declared) = declaration(json!([[14, 9]])) else {
        unreachable!()
    };
    let start = state::read(CURRENT, &origin()).unwrap();
    let draws = declared_draws(&declared, &start).unwrap();
    let referee = Referee::new(Chance::for_game(None, Some(draws)).unwrap());

    // `go_first` depuis l'origine : le jet, la réponse, puis les mélanges et les mains jusqu'à la demande `mulligan`.
    let go_first = Fact::new(0, RequestKind::FirstOrSecond, ActionKind::GoFirst, Vec::new()).unwrap();
    let mulligan = referee.apply(&start, &go_first).unwrap();
    assert_eq!(mulligan, state::read(CURRENT, &tracked("setup-mulligan")).unwrap());

    let keep = Fact::new(0, RequestKind::Mulligan, ActionKind::KeepHand, Vec::new()).unwrap();
    let asked = referee.apply(&mulligan, &keep).unwrap();
    // Le dernier `keep_hand` traverse `spend_legends`, `begin_first_turn`, `check_seven_gigs`,
    // `start_of_turn_effects` (servi depuis la fiche 3.29), `ready` et `draw`, puis se repose sur la demande
    // `roll_in` — chaque pas est épinglé à l'octet par `turn_contract.rs` et le vecteur des événements entendus
    // (cas `start-first-turn-nothing-due`), et comparé par le registre de parité sur la partie déclarée.
    let last = Fact::new(1, RequestKind::Mulligan, ActionKind::KeepHand, Vec::new()).unwrap();
    let rested = referee.apply(&asked, &last).unwrap();
    let payload: Value = serde_json::from_str(&state::write(&rested)).unwrap();
    assert_eq!(payload["turn"], json!(1));
    assert_eq!(payload["phase"], json!("start"));
    assert_eq!(payload["phaseStep"], json!("draw"));
    assert_eq!(payload["request"], json!({"seat": 0, "kind": "roll_in"}));

    let wrong_seat = Fact::new(1, RequestKind::FirstOrSecond, ActionKind::GoFirst, Vec::new()).unwrap();
    assert_eq!(
        referee.apply(&start, &wrong_seat).unwrap_err().message,
        "The fact \"go_first\" of seat 1 does not replay here: Seat 1 is not asked: the `first_or_second` request waits for seat 0."
    );
}
