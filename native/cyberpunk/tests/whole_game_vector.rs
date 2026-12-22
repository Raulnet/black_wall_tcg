//! La partie entière (cyberpunk E11/4.2) : les listes lues ou refusées, et des parties jouées de l'origine à leur
//! résultat, comparées au vecteur écrit par le moteur PHP (`tests/whole-game-vector.json`, script du même nom). Les 81
//! parties mesurées sont comparées par le harnais de parité ; ici, ce qu'il n'envoie pas : les refus, la trace entière,
//! d'autres graines, et la borne.

use engine_core::{EngineRequest, GameEngine, GameRoute, Outcome};
use engine_cyberpunk::CyberpunkEngine;
use engine_cyberpunk::cards::{Card, CardBook, TRACKED};
use engine_cyberpunk::deck;
use engine_cyberpunk::policy::CpuBehaviour;
use engine_cyberpunk::setup;
use engine_cyberpunk::state::CURRENT;
use engine_cyberpunk::whole_game::{self, Interrupted, MAX_TURNS};
use serde_json::{Value, json};
use sha2::{Digest, Sha256};

const BASELINE: [CpuBehaviour; 2] = [CpuBehaviour::Baseline, CpuBehaviour::Baseline];

fn vector() -> Value {
    let path = format!("{}/tests/whole-game-vector.json", env!("CARGO_MANIFEST_DIR"));
    serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap()
}

/// Le livre suivi, des cartes renommées comme le cas le dit (3.9.3, qu'aucun nom imprimé n'exerce).
fn book(renamed: &Value) -> CardBook {
    let mut tracked: Value = serde_json::from_str(TRACKED).unwrap();
    for card in tracked["cards"].as_array_mut().unwrap() {
        if let Some(name) = renamed.get(card["printed"]["slug"].as_str().unwrap()) {
            card["printed"]["name"] = name.clone();
        }
    }
    CardBook::read(&tracked.to_string()).unwrap()
}

fn slugs(cards: &[&Card]) -> Value {
    cards.iter().map(|card| card.printed.slug.as_str()).collect()
}

fn play(decks: Value, seed: Value, trace: bool) -> Outcome {
    let body = json!({ "decks": decks, "seed": seed, "behaviours": ["baseline", "baseline"], "trace": trace });
    CyberpunkEngine.handle(&EngineRequest {
        route: GameRoute::Play,
        body: body.as_object().unwrap().clone(),
    })
}

fn sha256(text: &str) -> String {
    Sha256::digest(text).iter().map(|byte| format!("{byte:02x}")).collect()
}

#[test]
fn chaque_liste_est_lue_ou_refusee_comme_en_php() {
    let vector = vector();
    let tracked = book(&json!({}));
    let (mut accepted, mut refused) = (0, 0);
    for (name, case) in vector["decks"].as_object().unwrap() {
        let renamed = &case["renamed"];
        let other = (!renamed.as_object().unwrap().is_empty()).then(|| book(renamed));
        match deck::read(case["text"].as_str().unwrap(), other.as_ref().unwrap_or(&tracked)) {
            Ok(deck) => {
                assert_eq!(json!(deck.title), case["title"], "{name}");
                assert_eq!(slugs(&deck.legends), case["legends"], "{name}");
                assert_eq!(slugs(&deck.main), case["main"], "{name}");
                accepted += 1;
            }
            Err(error) => {
                assert_eq!(json!(error.to_string()), case["refused"], "{name}");
                assert_eq!(json!(error.rule()), case["rule"], "{name}");
                refused += 1;
            }
        }
    }
    assert_eq!((accepted, refused), (13, 48));
}

#[test]
fn une_partie_entiere_et_sa_trace_sont_celles_du_php() {
    for case in vector()["games"].as_array().unwrap() {
        let seed = &case["seed"];
        for (trace, expected) in [(true, "traced"), (false, "untraced")] {
            let Outcome::Answered(result) = play(case["decks"].clone(), seed.clone(), trace) else {
                panic!("graine {seed} : pas de résultat");
            };
            assert_eq!(
                json!(sha256(result.as_str())),
                case[expected],
                "graine {seed} {expected}"
            );
            let read: Value = serde_json::from_str(result.as_str()).unwrap();
            assert_eq!(read["fingerprint"], case["fingerprint"], "graine {seed}");
            assert_eq!(read["end"]["payload"]["result"], case["result"], "graine {seed}");
            let entries = read["trace"].as_array().map(Vec::len);
            assert_eq!(
                json!(entries),
                if trace { case["entries"].clone() } else { Value::Null }
            );
        }
    }
}

#[test]
fn une_liste_refusee_est_un_refus_de_regle_celle_du_siege_0_d_abord() {
    let vector = vector();
    let text = |name: &str| vector["decks"][name]["text"].clone();
    let refusal = |first: &str, second: &str| {
        let decks = json!([{ "name": "a", "list": text(first) }, { "name": "b", "list": text(second) }]);
        match play(decks, json!(7), false) {
            Outcome::Refused(refusal) => refusal,
            other => panic!("{other:?}"),
        }
    };
    for (first, second, named) in [
        ("accepted", "main-39", "main-39"),
        ("main-39", "no-title", "main-39"),
        ("no-title", "main-39", "no-title"),
    ] {
        let refused = refusal(first, second);
        assert_eq!(refused.code, "deck_refused");
        assert_eq!(json!(refused.rule), vector["decks"][named]["rule"]);
        assert_eq!(json!(refused.message), vector["decks"][named]["refused"]);
    }
}

#[test]
fn une_partie_sans_fin_dans_sa_borne_est_un_defaut_nomme() {
    let book = book(&json!({}));
    let vector = vector();
    let deck = deck::read(vector["decks"]["accepted"]["text"].as_str().unwrap(), &book).unwrap();
    let origin = setup::origin(&deck, &deck, 0);

    let interrupted = whole_game::play(origin.clone(), BASELINE, false, "a contre b, graine 0", 1).unwrap_err();
    assert_eq!(
        interrupted,
        Interrupted::Defect("a contre b, graine 0 : aucune fin après 1 tours.".to_owned())
    );
    // La borne n'arrête qu'au tour SUIVANT : une partie finie au tour `n` tient dans la borne `n`, pas dans `n - 1`.
    let game = whole_game::play(origin.clone(), BASELINE, false, "", MAX_TURNS).unwrap();
    assert!(whole_game::play(origin.clone(), BASELINE, false, "", game.end.turn).is_ok());
    assert!(whole_game::play(origin, BASELINE, false, "", game.end.turn - 1).is_err());
}

#[test]
fn une_partie_sur_laquelle_le_php_leve_est_un_defaut_au_meme_message() {
    let book = book(&json!({}));
    let vector = vector();
    let raises = vector["raises"].as_array().unwrap();
    assert_eq!(raises.len(), 1);
    for case in raises {
        let read = |seat: usize| deck::read(case["decks"][seat]["list"].as_str().unwrap(), &book).unwrap();
        let origin = setup::origin(&read(0), &read(1), case["seed"].as_i64().unwrap());
        let message = case["message"].as_str().unwrap().to_owned();
        assert_eq!(
            whole_game::play(origin, BASELINE, false, "", MAX_TURNS).unwrap_err(),
            Interrupted::Defect(message.clone())
        );

        // Le même état envoyé à `advance` vient de l'appelant : `400`, le message du PHP (fiche 4.1).
        let body = json!({ "state": { "version": CURRENT, "payload": case["state"] }, "declared": null });
        let outcome = CyberpunkEngine.handle(&EngineRequest {
            route: GameRoute::Advance,
            body: body.as_object().unwrap().clone(),
        });
        assert_eq!(outcome, Outcome::BadRequest { message });
    }
}
