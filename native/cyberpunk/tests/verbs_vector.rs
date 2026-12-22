//! Les verbes du terrain (cyberpunk E11/3.22) comparés à l'octet au vecteur écrit par le moteur PHP
//! (`tests/verbs-vector.json`, script du même nom) : les pas `resolve_instruction` de `ready`, `spend`,
//! `defeat`, `gain_power`, `lose_power`, `give`, `have`, `equip`, `play` et `call` sur des états écrits à la
//! main, et le `give` de « these effects » avec le choix `instead` qui suit.
//!
//! Les cas servis couvrent les branches que le harnais de parité ne rencontre JAMAIS — zéro occurrence,
//! l'aveu nommé que ce vecteur couvre : le verbe `equip` entier, les deux formes de `gain_power` (la valeur
//! d'un Gig mesuré, le coût de la carte nommée — zéro occurrence du verbe entier), le repli de `power` sur la
//! power mémorisée d'une source partie, le `give` de mot-clef, le don vide, le `have` sans `while` ni
//! `forEach`, le `call` qui retourne une Legend et ses deux sauts, le `spend` entendu avec un effet en
//! attente, le `ready` exclu par une interdiction qui nomme ses cartes, la défaite d'une pièce déjà partie
//! avec son porteur, le `play` payé (toutes les occurrences du harnais sont gratuites) et ses refus (Legend,
//! hors main/trash/deck, impayable, carte absente), et le `give` de « these effects » dont le choix `instead`
//! suit, tenu ou non.
//!
//! Les cas que ce port ne sert pas y épinglent ce que le PHP rend : le test assert le « non porté » qui nomme
//! la fiche qui les portera — le `ready` sous une interdiction lue par une classe (3.27), la défaite
//! rencontrant le remplacement du DEADMAN TRANSMITTER (3.26), la marque « your first … each turn » (3.25) —,
//! et le texte d'un Program joué, dont l'attribution est rapportée dans la fiche 3.22.

use engine_cyberpunk::chance::Chance;
use engine_cyberpunk::referee::{Referee, Unserved};
use engine_cyberpunk::state::{self, CURRENT};
use serde_json::Value;

fn vector() -> Value {
    let path = format!("{}/tests/verbs-vector.json", env!("CARGO_MANIFEST_DIR"));
    serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap()
}

fn referee(state: &engine_cyberpunk::state::GameState) -> Referee {
    Referee::new(Chance::for_game(state.seed, None).unwrap())
}

/// Les cas que ce port ne sert pas, et ce que le « non porté » doit nommer — la fiche qui portera la
/// lecture, ou le pending du texte d'un Program dont l'attribution est rapportée dans la fiche 3.22.
const NOT_SERVED: &[(&str, &str)] = &[
    ("verb-ready-forbidden-unread", "3.27"),
    ("verb-defeat-deadman-guard", "3.26"),
    ("verb-play-program-text", "EffectEngine::program()"),
    ("verb-play-gestures-guard", "3.25"),
];

#[test]
fn les_verbes_du_terrain_sont_ceux_du_php() {
    let vector = vector();
    let cases = vector["advance"].as_object().unwrap();
    let (mut served, mut not_served) = (0, 0);
    for (name, case) in cases {
        let state = state::read(CURRENT, case["state"].as_str().unwrap()).unwrap();
        let expected = case["result"].as_str().unwrap();
        match referee(&state).advance(&state) {
            Ok(Some(step)) => {
                assert!(
                    !NOT_SERVED.iter().any(|(not, _)| not == name),
                    "{name} : servi ici, le vecteur l'épinglera comme non porté"
                );
                assert_eq!(step.write(), expected, "{name}");
                served += 1;
            }
            Ok(None) => panic!("{name} : aucun pas rendu"),
            Err(Unserved::NotPorted(not_ported)) => {
                let fiche = NOT_SERVED
                    .iter()
                    .find(|(not, _)| not == name)
                    .unwrap_or_else(|| panic!("{name} : non porté inattendu ({})", not_ported.what));
                assert!(
                    not_ported.what.contains(fiche.1),
                    "{name} : « {} » ne nomme pas {}",
                    not_ported.what,
                    fiche.1
                );
                not_served += 1;
            }
            Err(other) => panic!("{name} : {other}"),
        }
    }
    // Vingt-quatre cas écrits à la main : vingt pas servis comparés à l'octet — dont le verbe `equip`
    // entier, les deux formes de `gain_power`, le `call` qui retourne une Legend, le `spend` entendu avec
    // un effet en attente, le `ready` exclu par une interdiction qui nomme ses cartes, le `play` payé et
    // ses refus, et le `give` de « these effects » avec le choix `instead` tenu ou non —, quatre non
    // portés nommant leur fiche.
    assert_eq!((served, not_served), (20, 4));
    assert_eq!(cases.len(), 24);
}
