//! Les verbes de choix et de permission (cyberpunk E11/3.24) comparés à l'octet au vecteur écrit par le
//! moteur PHP (`tests/choice-verbs-vector.json`, script du même nom) : les pas `resolve_instruction` de
//! `choose`, `use`, `ignore` et du gestionnaire `RestrictionHandler` (qui ÉCRIT la restriction) sur des
//! états écrits à la main, et les demandes en amont (`ask_choice`, offres et réponses) de `use` et de la
//! restriction passive.
//!
//! Les cas servis couvrent les branches que le harnais de parité ne rencontre JAMAIS — zéro occurrence,
//! l'aveu nommé que ce vecteur couvre : le verbe `choose` entier (ses demandes et réponses sont prouvées
//! par le vecteur `effects`), le verbe `use` entier, la forme « classe » de la restriction, la permission
//! bornée au prochain attack (`bound`, ADR 0543), la défaite épargnée (`spares`, ADR 0702), la restriction
//! passive, la durée `turn_played`, et les branches vides (aucune pièce désignée, aucun dé entendu,
//! aucune option lisible). Les branches que le harnais rencontre y sont épinglées aussi, pour que chaque
//! cas discrimine : la restriction désignée et reprise, le filtre d'`ignore` (même propriétaire, même
//! forme et même place de liaison), l'ordre de `CardType::cases()` du PHP.
//!
//! Review 3.24 : le `steal` + `cannot` de westbrook-netrunner prouve que la garde `restriction_applies`
//! de l'exécuteur reste AVANT le match des verbes (une restriction écrite, pas un vol — sinon le `steal`
//! partirait aux Gigs, 3.23) ; le second bloc de gunpoint-diplomacy (sous le choix `instead`) prouve la
//! seconde branche de `GivenEffects::given()` ; les demandes en amont de `use` (nocturne-op55-n1) et de la
//! restriction passive (muamar-reyes, offre non nulle) sont épinglées en advance-ask, offre et réponse.

use engine_cyberpunk::chance::Chance;
use engine_cyberpunk::referee::{Referee, Unserved};
use engine_cyberpunk::state::{self, CURRENT};
use serde_json::Value;

fn vector() -> Value {
    let path = format!("{}/tests/choice-verbs-vector.json", env!("CARGO_MANIFEST_DIR"));
    serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap()
}

fn referee(state: &engine_cyberpunk::state::GameState) -> Referee {
    Referee::new(Chance::for_game(state.seed, None).unwrap())
}

#[test]
fn les_verbes_de_choix_et_de_permission_sont_ceux_du_php() {
    let vector = vector();
    let cases = vector["advance"].as_object().unwrap();
    let mut served = 0;
    for (name, case) in cases {
        let state = state::read(CURRENT, case["state"].as_str().unwrap()).unwrap();
        let expected = case["result"].as_str().unwrap();
        match referee(&state).advance(&state) {
            Ok(Some(step)) => {
                assert_eq!(step.write(), expected, "{name}");
                served += 1;
            }
            Ok(None) => panic!("{name} : aucun pas rendu"),
            Err(Unserved::NotPorted(not_ported)) => {
                panic!("{name} : non porté inattendu ({})", not_ported.what)
            }
            Err(other) => panic!("{name} : {other}"),
        }
    }
    // Vingt-deux cas écrits à la main, tous servis comparés à l'octet : les quatre du `choose` (l'ordre de
    // `CardType::cases()` du PHP discriminant, l'option nulle et le rang hors des quatre types), les deux
    // du `use` (la Legend nommée, la réponse vide), les trois de l'`ignore` (le dé retiré, aucun dé
    // entendu, le propriétaire, le déclencheur nul, le verbe `roll_in` et la place de liaison gardés), les
    // dix du gestionnaire `RestrictionHandler` (la classe, le repris, la réponse vide, le désigné, la
    // permission bornée au prochain attack, sa seconde branche sous le choix `instead`, la défaite
    // épargnée, la passive, la durée `turn_played`, le `steal` + `cannot` qui prouve la garde amont), et
    // les trois demandes en amont (le « may » de `use`, le `choose_targets` de sa Legend, celui du rôle
    // `target` de la passive).
    assert_eq!(served, 22);
    assert_eq!(cases.len(), 22);
}

#[test]
fn les_offres_en_amont_sont_celles_du_php() {
    let vector = vector();
    let cases = vector["offer"].as_object().unwrap();
    let mut served = 0;
    for (name, case) in cases {
        let state = state::read(CURRENT, case["state"].as_str().unwrap()).unwrap();
        let expected = case["result"].as_str().unwrap();
        let offer = referee(&state)
            .offer(&state)
            .unwrap_or_else(|not_ported| panic!("{name} : {not_ported}"))
            .unwrap_or_else(|| panic!("{name} : aucune offre"));
        assert_eq!(format!("{{\"offer\":{}}}", offer.write()), expected, "{name}");
        served += 1;
    }
    // Trois offres : l'`optional_effect` du « may » de `use`, le `choose_targets` de sa Legend et celui du
    // rôle `target` de la restriction passive — cette dernière NON nulle (deux Units amies au terrain).
    assert_eq!(served, 3);
    assert_eq!(cases.len(), 3);
}

#[test]
fn les_reponses_en_amont_sont_celles_du_php() {
    let vector = vector();
    let cases = vector["answer"].as_object().unwrap();
    let (mut served, mut refused) = (0, 0);
    for (name, case) in cases {
        let state = state::read(CURRENT, case["state"].as_str().unwrap()).unwrap();
        let seat = case["seat"].as_i64().unwrap();
        let action = case["action"].as_str().unwrap();
        let answer = referee(&state)
            .answer(&state, seat, action)
            .unwrap_or_else(|unserved| panic!("{name} : {unserved}"));
        match case.get("result") {
            Some(result) => {
                assert_eq!(answer.write().unwrap(), result.as_str().unwrap(), "{name}");
                served += 1;
            }
            None => {
                let refusal = &case["refusal"];
                assert_eq!(answer.verdict.rule(), refusal["rule"].as_str(), "{name}");
                assert_eq!(answer.verdict.reason(), refusal["reason"].as_str(), "{name}");
                assert!(answer.fact.is_none(), "{name}");
                refused += 1;
            }
        }
    }
    // Trois réponses acceptées comparées à l'octet : `apply_effect` au « may » de `use`, puis
    // `choose_targets` de la Legend et de l'Unit de la passive.
    assert_eq!((served, refused), (3, 0));
    assert_eq!(cases.len(), 3);
}
