//! Les verbes de choix et de permission (cyberpunk E11/3.24) comparés à l'octet au vecteur écrit par le
//! moteur PHP (`tests/choice-verbs-vector.json`, script du même nom) : les pas `resolve_instruction` de
//! `choose`, `use`, `ignore` et du gestionnaire `RestrictionHandler` (qui ÉCRIT la restriction) sur des
//! états écrits à la main.
//!
//! Les cas servis couvrent les branches que le harnais de parité ne rencontre JAMAIS — zéro occurrence,
//! l'aveu nommé que ce vecteur couvre : le verbe `choose` entier (ses demandes et réponses sont prouvées
//! par le vecteur `effects`), le verbe `use` entier, la forme « classe » de la restriction, la permission
//! bornée au prochain attack (`bound`, ADR 0543), la défaite épargnée (`spares`, ADR 0702), la restriction
//! passive, la durée `turn_played`, et les branches vides (aucune pièce désignée, aucun dé entendu,
//! aucune option lisible). Les branches que le harnais rencontre y sont épinglées aussi, pour que chaque
//! cas discrimine : la restriction désignée et reprise, le filtre d'`ignore` (même propriétaire et même
//! forme), l'ordre de `CardType::cases()` du PHP.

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
    // Dix-sept cas écrits à la main, tous servis comparés à l'octet : les quatre du `choose` (l'ordre de
    // `CardType::cases()` du PHP discriminant, l'option nulle et le rang hors des quatre types), les deux
    // du `use` (la Legend nommée, la réponse vide), les trois de l'`ignore` (le dé retiré, aucun dé
    // entendu, le propriétaire et le déclencheur nul gardés), et les huit du gestionnaire
    // `RestrictionHandler` (la classe, le repris, la réponse vide, le désigné, la permission bornée au
    // prochain attack, la défaite épargnée, la passive, la durée `turn_played`).
    assert_eq!(served, 17);
    assert_eq!(cases.len(), 17);
}
