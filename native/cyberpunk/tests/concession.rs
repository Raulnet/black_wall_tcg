//! La concession (cyberpunk E11/3.16) : `Concession::of()` comparée à l'octet au vecteur écrit par le moteur PHP
//! (`tests/concession-vector.json`, script du même nom) — l'état rendu, gelé où il en est sauf `result` écrit (le
//! Rival gagnant, cause `concession`) et la demande fermée, et les deux refus du PHP avec leur message. Aucune route ne
//! la sert et le PHP ne la branche pas (son branchement est à cadrer avec l'étape E12) : le vecteur est la parité.

use engine_cyberpunk::referee::concession;
use engine_cyberpunk::state::{self, CURRENT};
use serde_json::Value;

fn vector() -> Value {
    let path = format!("{}/tests/concession-vector.json", env!("CARGO_MANIFEST_DIR"));
    serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap()
}

#[test]
fn la_concession_est_celle_du_php() {
    let vector = vector();
    let (mut served, mut refused) = (0, 0);
    for (name, case) in vector.as_object().unwrap() {
        let payload = case["state"].as_str().unwrap();
        let state = state::read(CURRENT, payload).unwrap();
        let seat = case["seat"].as_i64().unwrap();
        match concession::of(&state, seat) {
            Ok(after) => {
                let expected = case["result"].as_str().unwrap();
                assert_eq!(state::write(&after), expected, "{name}");
                served += 1;
            }
            Err(why) => {
                let expected = case["error"].as_str().unwrap();
                assert_eq!(why.to_string(), expected, "{name}");
                refused += 1;
            }
        }
    }
    // Huit cas écrits à la main : cinq concessions servies, trois refus.
    assert_eq!((served, refused), (5, 3));
}

#[test]
fn l_etat_gele_sauf_sa_fin_et_sa_demande() {
    // Un cas servi du vecteur : seule la fin et la demande changent — la phase, l'attaque en cours et le pas restent.
    let vector = vector();
    let case = &vector["react-step"];
    let before = state::read(CURRENT, case["state"].as_str().unwrap()).unwrap();
    let after = concession::of(&before, 1).unwrap();
    assert_eq!(after.phase, before.phase);
    assert_eq!(after.phase_step, before.phase_step);
    assert_eq!(after.attack, before.attack);
    assert_eq!(after.turn, before.turn);
    assert_eq!(after.seats, before.seats);
    assert_eq!(after.request, None);
    let result = after.result.unwrap();
    assert_eq!(result.winner, Some(0));
    assert_eq!(result.cause, engine_cyberpunk::state::GameEnd::Concession);
}
