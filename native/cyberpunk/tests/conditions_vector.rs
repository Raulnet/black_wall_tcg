//! Les conditions (cyberpunk E11/3.19) comparées au vecteur écrit par le moteur PHP
//! (`tests/conditions-vector.json`, script du même nom) : le verdict de chaque gestionnaire de
//! `Game/Effect/Handler/*Condition.php` sur des états déclarés, lus par `condition::holds`.
//!
//! Les cas servis comparent le verdict ; les cas `refus-*` épinglent ce que le PHP rend et assert le
//! « non porté » qui nomme la fiche 3.20 — les formes qui demandent `Counting`, `Designated` ou `GigValues`,
//! livrable de la 3.20. Les formes portées que le harnais de parité ne rencontre jamais y sont produites :
//! `empty`, le `control_more` par `comparison: gt`, le `becomes` `max`, la power de `this` (courante et
//! gardée), le coût du `discard` précédent, le compte des `discard` (mémoire d'un Program comprise), le Street
//! Cred `odd`, le type choisi, l'événement « within this effect », l'événement de ce tour `negated`, `has` et
//! `named` sur `this`, les jointures `all`/`any` — dont le court-circuit du `any`, qui ne doit PAS évaluer son
//! second membre non portable. Le cas `advance` épingle l'`otherwise` dont la précédente porte une condition
//! (misty, seule carte du corpus en ce cas), que nulle partie ne rencontre.

use engine_cyberpunk::cards::CardBook;
use engine_cyberpunk::cards::ast::ConditionNode;
use engine_cyberpunk::chance::Chance;
use engine_cyberpunk::effect::{ability, condition};
use engine_cyberpunk::referee::{Referee, Unserved};
use engine_cyberpunk::state::{self, CURRENT, GameState};
use serde_json::Value;

fn vector() -> Value {
    let path = format!("{}/tests/conditions-vector.json", env!("CARGO_MANIFEST_DIR"));
    serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap()
}

/// Le contexte `Resolving` d'un état déclaré : l'effet qui se résout, sa ligne et sa capacité dans le CardAst
/// suivi, ce qu'il a lié.
fn context<'a>(state: &'a GameState, book: &'a CardBook) -> condition::Resolving<'a> {
    let resolution = state.effects.resolving.as_ref().expect("un effet qui se résout");
    let effect = &resolution.effect;
    let line = ability::line(book, &effect.source.card, effect.line, effect.id).expect("la ligne de l'effet");
    condition::Resolving {
        state,
        book,
        effect,
        ability: line.ability.as_ref().expect("la capacité de la ligne"),
        line_index: effect.line,
        line_bearer: line.bearer.is_some(),
        next: &resolution.next,
        done: &resolution.done,
    }
}

#[test]
fn les_verdicts_des_conditions_sont_ceux_du_php() {
    let vector = vector();
    let book = CardBook::tracked().expect("l'export suivi des cartes");
    let cases = vector["holds"].as_object().unwrap();
    let (mut served, mut refused) = (0, 0);
    for (name, case) in cases {
        let state = state::read(CURRENT, case["state"].as_str().unwrap()).unwrap();
        let node: ConditionNode = serde_json::from_value(case["condition"].clone()).unwrap();
        let context = context(&state, &book);
        match condition::holds(&context, &node) {
            Ok(verdict) => {
                assert!(
                    !name.starts_with("refus-"),
                    "{name} : servi ici, le vecteur l'épinglera comme refus"
                );
                assert_eq!(verdict, case["verdict"].as_bool().unwrap(), "{name}");
                served += 1;
            }
            Err(not_ported) => {
                assert!(
                    name.starts_with("refus-"),
                    "{name} : non porté inattendu ({})",
                    not_ported.what
                );
                assert!(
                    not_ported.what.contains("3.20"),
                    "{name} : « {} » ne nomme pas la fiche 3.20",
                    not_ported.what
                );
                refused += 1;
            }
        }
    }
    // Trente-huit cas : vingt-neuf verdicts servis comparés, neuf refus nommant la fiche 3.20.
    assert_eq!((served, refused), (29, 9));
    assert_eq!(cases.len(), 38);
}

#[test]
fn le_otherwise_dont_la_precedente_porte_une_condition_nomme_sa_fiche() {
    let vector = vector();
    let case = &vector["advance"]["advance-otherwise-condition"];
    // Le PHP rend son pas — épinglé ici pour que la fiche 3.20 le compare.
    assert!(case["result"].is_string());
    let state = state::read(CURRENT, case["state"].as_str().unwrap()).unwrap();
    let referee = Referee::new(Chance::for_game(state.seed, None).unwrap());
    match referee.advance(&state) {
        Err(Unserved::NotPorted(not_ported)) => {
            assert!(
                not_ported.what.contains("3.20"),
                "« {} » ne nomme pas la fiche 3.20",
                not_ported.what
            );
        }
        other => panic!("advance-otherwise-condition : attendu un non porté 3.20, rendu {other:?}"),
    }
}
