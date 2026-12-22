//! Le pas `fight` (cyberpunk E11/3.14) : le pas servi par la route `advance` contre le vecteur que le moteur PHP a
//! rendu (`tests/turn/fight-vector.json`, écrit par `tests/turn/fight-vector.php`) — chaque pas comparé à l'octet
//! (`200` : le pas, `revealed` — powers, losers, defeated —, `skipped`, l'état) ; ce que ce port ne lit pas rend
//! `501` en nommant sa fiche. Servis et comparés à l'octet : les remplacements (3.26), les lecteurs persistants
//! (3.25) et l'interdiction de défaite lue depuis la fiche 3.27 — effet à durée ET ligne persistante depuis le
//! rebase sur main — (muamar, muamar-winner, reboot, muamar-deadman) ; ce que le combat ou une défaite font
//! entendre est exécuté depuis la fiche 3.29 et comparé à l'octet.

use engine_core::{EngineRequest, GameEngine, GameRoute, Outcome};
use engine_cyberpunk::CyberpunkEngine;
use engine_cyberpunk::chance::Chance;
use engine_cyberpunk::referee::{Referee, Unserved};
use engine_cyberpunk::state::{self, CURRENT};
use serde_json::{Value, json};

fn vector() -> Value {
    let path = format!("{}/tests/turn/fight-vector.json", env!("CARGO_MANIFEST_DIR"));
    serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap()
}

fn advance(payload: &Value) -> Outcome {
    let body = json!({
        "state": { "version": CURRENT, "payload": payload },
        "declared": Value::Null,
    });
    let Value::Object(body) = body else { unreachable!() };
    CyberpunkEngine.handle(&EngineRequest {
        route: GameRoute::Advance,
        body,
    })
}

fn not_migrated(outcome: &Outcome) -> bool {
    matches!(outcome, Outcome::NotMigrated { .. })
}

fn text(outcome: Outcome) -> String {
    let Outcome::Answered(text) = outcome else {
        panic!("{outcome:?}")
    };
    text.as_str().to_owned()
}

/// Ce que l'arbitre dit ne pas porter (`Referee::advance()` : `Unserved::NotPorted`) ; la route ne recopie pas ce
/// nom dans son corps `501`.
fn not_ported_by_the_referee(payload: &Value) -> String {
    let state = state::read(CURRENT, &payload.to_string()).unwrap();
    let referee = Referee::new(Chance::for_game(state.seed, None).unwrap());
    match referee.advance(&state) {
        Err(Unserved::NotPorted(not_ported)) => not_ported.what,
        other => panic!("{other:?}"),
    }
}

#[test]
fn le_pas_fight_est_celui_du_php() {
    let vector = vector();
    let (mut served, mut not_ported) = (0, 0);
    for (name, case) in vector.as_object().unwrap() {
        let payload: Value = serde_json::from_str(case["state"].as_str().unwrap()).unwrap();
        let outcome = advance(&payload);
        if let Some(fiche) = case["notPorted"].as_str() {
            assert!(not_migrated(&outcome), "{name} : {outcome:?}");
            let what = not_ported_by_the_referee(&payload);
            assert!(what.contains(&format!("fiche {fiche}")), "{name} : {what}");
            // Review 3.14 : le fragment du message est épinglé aussi — trois messages distincts nomment la 3.26 ;
            // un cas ne doit pas pouvoir passer par une autre garde que celle qu'il épingle.
            let fragment = case["fragment"]
                .as_str()
                .unwrap_or_else(|| panic!("{name} : fragment manquant"));
            assert!(
                what.contains(fragment),
                "{name} : `{what}` ne contient pas `{fragment}`"
            );
            not_ported += 1;
            continue;
        }
        assert_eq!(text(outcome), case["advance"].as_str().unwrap(), "{name}");
        served += 1;
    }
    // Trente-neuf pas servis comparés à l'octet : les neuf de la fiche 3.14 (le défenseur vaincu et ses Gears, deux
    // perdants, deux powers nulles sans défaite, une Legend retirée du jeu, un modificateur while_fighting,
    // while_attacking, le plancher à zéro, la borne dépensée, la marque de yorinobu déjà connue), six que les gardes
    // reconnaissaient sans les exécuter depuis la fiche 3.29 — un perdant qui entend sa défaite
    // (maelstrom), un {DEFEATED} imprimé (defeated-trigger), un événement `defeat` entendu (yorinobu, river-ward),
    // un déclencheur créé (delayed), un Gear hérité qui entend la victoire de son porteur (satori) —, treize lus
    // depuis la fiche 3.25 (winsFight johnny, la power persistante contre une Legend meredith-legend, une classe
    // saburo et saburo-fighter, pendant son tour royce, et depuis la review 3.25 lot 3 : saul-himself, saul-other,
    // royce-your-turn, royce-rival-turn, nadia-held, nadia-not-held, valentino-held, valentino-not-held), quatre
    // depuis la fiche 3.26 (jackie, deadman, marks et le croisement remainder-saul) et sept depuis la fiche 3.27 :
    // l'interdiction de défaite d'un effet à durée (muamar, le perdant couvert reste au terrain ; muamar-winner,
    // le gagnant nommé ne couvre pas le perdant, vaincu ; reboot, la forme active « doesn't defeat » de
    // l'attaquant, ADR 0702) et, review 3.27, muamar-class-friendly et muamar-class-rival (C2 : la classe
    // « A friendly Unit » du rôle `target` d'une passive, lue sans carte nommée) et reboot-loser (C3 : powers
    // égales, le nœud non passif nommant un perdant — `Some(true)` l'écarte, `Some(false)` le retient :
    // l'attaquant nommé est vaincu, le défenseur épargné), plus le croisement du rebase muamar-deadman
    // (l'interdiction lue AVANT le remplacement rencontré, ordre du PHP) ; aucun « non porté ».
    assert_eq!((served, not_ported), (39, 0));
}

#[test]
fn le_combat_fought_depense_la_borne_et_garde_le_reste() {
    // `fought` : l'effet borné `next_time_this_turn` (place `effects.N.effects.M`) nommant l'attaquant finit au
    // combat (`Lasting::fought()`) ; le non borné reste — il était fini à la déclaration.
    let vector = vector();
    let case = &vector["fought"];
    let payload: Value = serde_json::from_str(case["state"].as_str().unwrap()).unwrap();
    let after: Value = serde_json::from_str(&text(advance(&payload))).unwrap();
    let lasting = after["state"]["payload"]["effects"]["lasting"].as_array().unwrap();
    assert_eq!(lasting.len(), 1, "seul l'effet non borné reste : {lasting:?}");
    assert_eq!(lasting[0]["at"], json!("effects.0"));
    // L'attaque a pris fin et la demande `main_phase` s'est rouverte (9.21 → 9.24).
    assert_eq!(after["state"]["payload"]["attack"], Value::Null);
    assert_eq!(
        after["state"]["payload"]["request"],
        json!({"seat": 0, "kind": "main_phase"})
    );
}

#[test]
fn deux_powers_nulles_perdent_sans_etre_vaincues() {
    // 11.4.2.3.2 : une Unit de power 0 ne vainc personne — `zero` : les deux perdent, aucune défaite.
    let vector = vector();
    let case = &vector["zero"];
    let payload: Value = serde_json::from_str(case["state"].as_str().unwrap()).unwrap();
    let after: Value = serde_json::from_str(&text(advance(&payload))).unwrap();
    let revealed = &after["step"]["revealed"];
    assert_eq!(revealed["powers"], json!({"attacker": 0, "defender": 0}));
    assert_eq!(revealed["losers"], json!(["s0-m90", "s1-m90"]));
    assert_eq!(revealed["defeated"], json!([]));
    // Les deux Units sont toujours au terrain.
    let field0 = after["state"]["payload"]["seats"][0]["zones"]["field"]
        .as_array()
        .unwrap()
        .len();
    let field1 = after["state"]["payload"]["seats"][1]["zones"]["field"]
        .as_array()
        .unwrap()
        .len();
    assert_eq!((field0, field1), (1, 1));
}

#[test]
fn une_legend_vaincue_est_retiree_du_jeu_ses_gears_vont_au_trash() {
    // 4.4.1 : le trash est une zone invalide pour une Legend — `legend` : Hanako Arasaka rejoint `removed`, son
    // Gear le trash.
    let vector = vector();
    let case = &vector["legend"];
    let payload: Value = serde_json::from_str(case["state"].as_str().unwrap()).unwrap();
    let after: Value = serde_json::from_str(&text(advance(&payload))).unwrap();
    let revealed = &after["step"]["revealed"];
    assert_eq!(
        revealed["defeated"],
        json!([{"card": "s1-m90", "zone": "removed", "gears": ["s1-m93"]}])
    );
    let payload = &after["state"]["payload"];
    assert_eq!(payload["seats"][1]["zones"]["removed"].as_array().unwrap().len(), 1);
    assert_eq!(
        payload["seats"][1]["zones"]["trash"].as_array().unwrap()[0]["id"],
        json!("s1-m93")
    );
}
