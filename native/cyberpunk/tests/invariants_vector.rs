//! Le vecteur de test des invariants (cyberpunk E11/2.2) : `invariants-vector.json`, écrit par le moteur PHP
//! (`php bin/console cyberpunk:invariants:vector`). Chaque cas est l'un des six états suivis de `tests/states/`, altéré
//! par ses modifications ; le PHP l'a relu puis vérifié, et a noté chaque ligne qu'il écrit. Le Rust applique les mêmes
//! modifications, relit l'état par [`state::read_value`] et doit écrire les mêmes lignes, dans le même ordre.
//!
//! Un test par invariant : `chaque_invariant_*` vérifie qu'aucun invariant porté n'est sans cas qui le rompt, et que
//! le compte des invariants du Rust égale celui des places du PHP que l'en-tête du vecteur publie.

use std::collections::BTreeSet;

use engine_cyberpunk::invariants::{self, Invariant, Violation};
use engine_cyberpunk::state::{self, CURRENT};
use serde_json::Value;

const VECTOR: &str = include_str!("invariants-vector.json");

/// Les six états de base, ceux que `NativeInvariantCases` nomme.
fn base(name: &str) -> Value {
    let json = match name {
        "steal-chosen" => include_str!("states/steal-chosen.json"),
        "delayed-trigger" => include_str!("states/delayed-trigger.json"),
        "lasting-while" => include_str!("states/lasting-while.json"),
        "overtime-won" => include_str!("states/overtime-won.json"),
        "replacement-suspended" => include_str!("states/replacement-suspended.json"),
        "setup-first-or-second" => include_str!("states/setup-first-or-second.json"),
        other => panic!("aucun état de base {other}"),
    };
    serde_json::from_str(json).expect("un état de base est du JSON")
}

/// Écrit `value` au chemin pointé `path` (`seats.0.zones.hand.0.faceUp`) ; un index égal à la longueur d'une liste
/// l'allonge, comme le fait la commande PHP.
fn edit(payload: &mut Value, path: &str, value: Value) {
    let mut keys: Vec<&str> = path.split('.').collect();
    let last = keys.pop().expect("un chemin non vide");
    let mut at = payload;
    for key in keys {
        at = match at {
            Value::Array(list) => &mut list[key.parse::<usize>().expect("un index")],
            Value::Object(map) => map.get_mut(key).expect("une clef présente"),
            _ => panic!("{path} : {key} ne tient rien"),
        };
    }
    match at {
        Value::Array(list) => {
            let index: usize = last.parse().expect("un index");
            if index == list.len() {
                list.push(value);
            } else {
                list[index] = value;
            }
        }
        Value::Object(map) => {
            assert!(map.contains_key(last), "{path} : pas de clef {last}");
            map.insert(last.to_owned(), value);
        }
        _ => panic!("{path} : {last} ne tient rien"),
    }
}

/// Ce que le Rust rend sur un cas : l'état altéré relu, vérifié seul ou contre l'état de base.
fn replay(case: &Value) -> Vec<Violation> {
    let original = base(case["base"].as_str().expect("une base"));
    let mut payload = original.clone();
    for pair in case["edits"].as_array().expect("des modifications") {
        edit(&mut payload, pair[0].as_str().expect("un chemin"), pair[1].clone());
    }
    let name = case["name"].as_str().expect("un nom");
    let altered = state::read_value(CURRENT, payload).unwrap_or_else(|refusal| panic!("{name} : {refusal}"));
    match case["check"].as_str() {
        Some("violations") => invariants::violations(&altered),
        Some("conservation") => {
            let origin = state::read_value(CURRENT, original).expect("la base se relit");
            invariants::conservation(&origin, &altered)
        }
        other => panic!("{name} : vérification inconnue {other:?}"),
    }
}

fn cases() -> (Value, Vec<Value>) {
    let document: Value = serde_json::from_str(VECTOR).expect("le vecteur est du JSON");
    let cases = document["cases"].as_array().expect("une liste de cas").clone();
    assert_eq!(
        cases.len() as u64,
        document["header"]["cases"].as_u64().unwrap(),
        "le compte de l'en-tête"
    );
    (document["header"].clone(), cases)
}

#[test]
fn chaque_cas_du_vecteur_php_rend_les_memes_lignes_dans_le_meme_ordre() {
    let (_, cases) = cases();
    for case in &cases {
        let name = case["name"].as_str().unwrap();
        let expected: Vec<String> = case["violations"]
            .as_array()
            .unwrap()
            .iter()
            .map(|line| line.as_str().unwrap().to_owned())
            .collect();
        let found = replay(case);
        assert_eq!(invariants::messages(&found), expected, "le cas {name}");
        if let Some(aimed) = case["invariant"].as_str() {
            assert!(
                found.iter().any(|one| one.invariant.id() == aimed),
                "le cas {name} ne rompt pas l'invariant {aimed}"
            );
        }
    }
}

#[test]
fn chaque_invariant_porte_a_son_cas_et_le_compte_egale_celui_du_php() {
    let (header, cases) = cases();
    let aimed: BTreeSet<&str> = cases.iter().filter_map(|case| case["invariant"].as_str()).collect();
    let ported: BTreeSet<&str> = Invariant::ALL.iter().map(|one| one.id()).collect();
    assert_eq!(aimed, ported, "les invariants visés par le vecteur sont ceux du Rust");
    assert_eq!(
        Invariant::ALL.len() as u64,
        header["places"].as_u64().unwrap(),
        "autant d'invariants que de places du PHP qui écrivent un message"
    );
}

#[test]
fn un_etat_sans_invariant_rompu_ne_rend_rien() {
    let (_, cases) = cases();
    let holds: Vec<&Value> = cases.iter().filter(|case| case["invariant"].is_null()).collect();
    assert_eq!(
        holds.len(),
        7,
        "les six états de base, et une conservation à l'identique"
    );
    for case in holds {
        assert!(replay(case).is_empty(), "le cas {}", case["name"]);
    }
}

/// Les cas du vecteur qui visent un invariant, rejoués : chacun rend les lignes du PHP et rompt bien cet invariant.
fn aimed_at(id: &str) {
    let (_, cases) = cases();
    let aimed: Vec<&Value> = cases
        .iter()
        .filter(|case| case["invariant"].as_str() == Some(id))
        .collect();
    assert!(!aimed.is_empty(), "aucun cas ne rompt {id}");
    for case in aimed {
        let expected: Vec<String> = case["violations"]
            .as_array()
            .unwrap()
            .iter()
            .map(|line| line.as_str().unwrap().to_owned())
            .collect();
        let found = replay(case);
        assert_eq!(invariants::messages(&found), expected, "le cas {}", case["name"]);
        assert!(
            found.iter().any(|one| one.invariant.id() == id),
            "le cas {}",
            case["name"]
        );
    }
}

/// Un test par invariant, nommé par son identifiant : `cargo test identity_twice` rejoue ses seuls cas.
macro_rules! one_test_per_invariant {
    ($($id:ident),+ $(,)?) => {
        $(
            #[test]
            fn $id() {
                aimed_at(stringify!($id));
            }
        )+
    };
}

one_test_per_invariant!(
    identity_twice,
    card_left,
    card_changed,
    card_from_nowhere,
    card_readiness,
    card_face_up_hidden,
    pile_face_down,
    pile_owner,
    fixed_die_owner,
    fixed_die_value,
    six_dice,
    before_first_turn,
    turn_fields,
    first_turn_first_player,
    lag_outside,
    equipped_outside,
    equipped_holder_missing,
    equipped_to_equipped,
    equipped_face_down_legend,
    equipped_lags,
    actions_before_first_turn,
    sold_not_own,
    eddies_face_up,
    called_not_own,
    attack_outside_main,
    attacker_not_in_field,
    target_not_in_field,
    fight_or_steal,
    chosen_outside_steal,
    chosen_twice,
    empty_fixer_turns,
    overtime_too_soon,
    ended_asks,
    overtime_win,
    tie_not_empty_deck,
    step_outside_phase,
    turn_request_before_turn,
    setup_request_in_turn,
    first_or_second_decided,
    mulligan_undecided,
    roll_in_empty_fixer,
    roll_in_before_draw,
    main_phase_in_attack,
    react_outside_step,
    react_to_attacker,
    steal_outside_step,
    steal_to_defender,
    steal_nothing_left,
    choice_without_resolution,
    order_while_resolving,
    order_fewer_than_two,
    replacements_not_several,
    request_outside_phase,
    request_to_non_turn_player,
    effect_before_first_turn,
    pending_out_of_order,
    resolving_still_pending,
    ranked_beyond_sequence,
    resolver_idle,
    source_not_in_game,
    named_not_in_game,
    turn_action_while_busy,
    lasting_outlived,
    delayed_outlived,
    mark_twice_or_stale,
);
