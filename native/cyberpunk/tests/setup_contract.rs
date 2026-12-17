//! La mise en place : qui commence (cyberpunk E11/3.1), route par route, par `CyberpunkEngine::handle` — le jet des
//! d20 (`advance`), l'offre de `first_or_second` (`legal-actions`), ses réponses et ses refus (`answer`).
//!
//! L'état de départ est `tests/states/setup-first-or-second.json` : la partie de fixture `cyberpunk-setup` (déclarée,
//! jets `[[14, 9]]`) au repos sur sa première demande, tel que `json_encode()` du PHP l'écrit. Les résultats attendus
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

/// Les octets du payload suivi, sans le saut de ligne final.
fn at_rest() -> String {
    let path = format!("{}/tests/states/setup-first-or-second.json", env!("CARGO_MANIFEST_DIR"));
    std::fs::read_to_string(path).unwrap().trim_end().to_owned()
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
fn ce_qui_n_est_pas_porte_repond_non_migre() {
    let not_migrated = |outcome: Outcome| matches!(outcome, Outcome::NotMigrated { .. });
    let declared = declaration(json!([[14, 9]]));
    // Après `go_first` : les mélanges et les mains de départ (fiche 3.2).
    let chosen = at_rest()
        .replacen("\"firstPlayer\":null", "\"firstPlayer\":0", 1)
        .replacen(
            "\"request\":{\"seat\":0,\"kind\":\"first_or_second\"}",
            "\"request\":null",
            1,
        );

    assert!(not_migrated(handle(
        GameRoute::Advance,
        json!({ "state": wrapped(&chosen), "declared": declared.clone() })
    )));
    // Un état au repos : la forme `{"step": null}` attend la fiche 4.1.
    assert!(not_migrated(handle(
        GameRoute::Advance,
        json!({ "state": wrapped(&at_rest()), "declared": declared.clone() })
    )));
    // Personne n'est demandé : ni offre, ni réponse servie.
    assert!(not_migrated(handle(
        GameRoute::LegalActions,
        json!({ "state": wrapped(&chosen) })
    )));
    assert!(not_migrated(handle(
        GameRoute::Answer,
        json!({ "state": wrapped(&chosen), "declared": declared, "seat": 0, "action": "go_first" })
    )));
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

    // L'état a déjà tiré deux fois, la déclaration ne déclare qu'un jet : le rang 2 n'est pas déclaré ici.
    let past = origin().replacen("\"randomDraws\":0", "\"randomDraws\":2", 1);
    let outcome = handle(
        GameRoute::Advance,
        json!({ "state": wrapped(&past), "declared": declaration(json!([[14, 9]])) }),
    );
    assert_eq!(
        outcome,
        Outcome::BadRequest {
            message: "Draw 2: the declaration of the game declares no draw at this rank.".to_owned()
        }
    );
}

#[test]
fn appliquer_un_fait_traverse_le_jet_et_la_reponse_puis_nomme_le_pas_non_porte() {
    let Value::Object(declared) = declaration(json!([[14, 9]])) else {
        unreachable!()
    };
    let draws = declared_draws(&declared).unwrap();
    let referee = Referee::new(Chance::for_game(None, Some(draws)).unwrap());
    let origin = state::read(CURRENT, &origin()).unwrap();

    let go_first = Fact::new(0, RequestKind::FirstOrSecond, ActionKind::GoFirst, Vec::new()).unwrap();
    assert_eq!(
        referee.apply(&origin, &go_first).unwrap_err().message,
        "The fact \"go_first\" of seat 0 does not replay here: le pas imposé `shuffle_and_draw` (fiche 3.2) n'est pas encore porté en Rust"
    );

    let wrong_seat = Fact::new(1, RequestKind::FirstOrSecond, ActionKind::GoFirst, Vec::new()).unwrap();
    assert_eq!(
        referee.apply(&origin, &wrong_seat).unwrap_err().message,
        "The fact \"go_first\" of seat 1 does not replay here: Seat 1 is not asked: the `first_or_second` request waits for seat 0."
    );
}
