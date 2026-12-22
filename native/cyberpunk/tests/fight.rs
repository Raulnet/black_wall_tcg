//! Le pas `fight` (cyberpunk E11/3.14) : le pas servi par la route `advance` contre le vecteur que le moteur PHP a
//! rendu (`tests/turn/fight-vector.json`, écrit par `tests/turn/fight-vector.php`) — chaque pas comparé à l'octet
//! (`200` : le pas, `revealed` — powers, losers, defeated —, `skipped`, l'état) ; puis ce que ce port ne lit pas
//! encore et rend `501`, la fiche nommée par l'arbitre : une interdiction de défaite (3.27). Depuis la fiche
//! 3.25, les lecteurs persistants (combat gagné, power) sont lus et comparés à l'octet ; depuis la fiche 3.26,
//! les remplacements du combat (une défaite qui en rencontre un, un combat repris par sa marque) le sont aussi.
//! Ce que le combat ou une défaite font entendre est exécuté depuis la fiche 3.29 et comparé à l'octet. Depuis
//! la review 3.25 (lot 3), huit cas de plus comparés à l'octet : le `other: true` de saul-bright-stormrider
//! (saul-himself, saul-other), le `during_your_turn` de royce-psycho-on-the-edge (royce-your-turn,
//! royce-rival-turn) et l'évaluation des conditions des lignes `attack` de nadia-fighting-through-grief et
//! valentino-guerrera pendant une lecture servie (nadia-held, nadia-not-held, valentino-held,
//! valentino-not-held).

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
            // Review 3.14 : le fragment du message est épinglé aussi — un cas ne doit pas pouvoir passer par une
            // autre garde que celle qu'il épingle.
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
    // Trente-deux pas servis comparés à l'octet : les neuf de la fiche 3.14 (le défenseur vaincu et ses Gears, deux
    // perdants, deux powers nulles sans défaite, une Legend retirée du jeu, un modificateur while_fighting,
    // while_attacking, le plancher à zéro, la borne dépensée, la marque de yorinobu déjà connue), six que les gardes
    // reconnaissaient sans les exécuter depuis la fiche 3.29 — un perdant qui entend sa défaite (maelstrom), un
    // {DEFEATED} imprimé (defeated-trigger), un événement `defeat` entendu (yorinobu, river-ward), un déclencheur
    // créé (delayed), un Gear hérité qui entend la victoire de son porteur (satori) —, et, depuis la fiche 3.25,
    // treize lecteurs persistants — winsFight (johnny), la power persistante contre une Legend (meredith-legend),
    // une classe (saburo, saburo-fighter) et pendant son tour (royce), et depuis la review 3.25 (lot 3) huit de
    // plus : le `other: true` de saul excluant la source (saul-himself : 14 contre 15 il perd ; saul-other : une
    // autre Unit amie reçoit le +2, 16 contre 15 elle gagne), le `during_your_turn` de royce avec 2 Gears équipés
    // (royce-your-turn : 12 contre 9 il gagne ; royce-rival-turn : il défend au tour du rival, 8 contre 9 il perd),
    // et l'évaluation des conditions des lignes `attack` de nadia et valentino pendant une lecture servie
    // (nadia-held / nadia-not-held, valentino-held / valentino-not-held — la vérité de la condition ne change pas
    // le rendu, ces lignes ne modifiant ni power ni mot-clef ; la permission d'attaquer reste la fiche 3.27) —,
    // et, depuis la fiche 3.26, trois que les gardes écartaient — un remplacement qui rencontre une défaite
    // (jackie), une défaite qui rencontre un remplacement (deadman), un combat repris par sa marque (marks) —,
    // et le croisement 3.25 × 3.26 (remainder-saul : l'attaque finie, la marque refusée de jackie retient le
    // combat perdu en attaquant par screw-lovelorn-fool, qui imprime {Defeated} ; la power lue par defeated()
    // sous la ligne de saul porte le +2 de la branche des marques dans source.power des octets — review du
    // rebase, cassée temporairement pour le prouver) ;
    // un « non porté », sa fiche nommée et le fragment de son message épinglés (3.27, muamar).
    assert_eq!((served, not_ported), (32, 1));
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
