//! Les verbes des Gigs et des Eddies (cyberpunk E11/3.23) comparés à l'octet au vecteur écrit par le
//! moteur PHP (`tests/gigs-vector.json`, script du même nom) : les pas `resolve_instruction` de `steal`,
//! `set`, `swap`, `reroll`, `adjust`, `increase`, `decrease`, `add`, `sell` et `pay` sur des états écrits
//! à la main.
//!
//! Les cas servis couvrent les branches que le harnais de parité ne rencontre JAMAIS — zéro occurrence,
//! l'aveu nommé que ce vecteur couvre : le `steal` par un joueur (sans acteur), le `steal` dont l'acteur est
//! le porteur d'un Gear, le `steal` entendu qui pend des lignes, le `steal` sans dé adverse, le `steal`
//! rencontrant une marque de remplacement DÉCIDÉE (appliquée ou refusée), la forme « fewer » sans corps, le
//! `swap` des deux dés d'un même côté (FAQ A113), l'ajustement qui sortirait des faces, la direction
//! « decrease » lue dans l'option de la liaison, le montant choisi d'un `adjust` imprimé, la cible `ref`
//! d'un Gig, le `reroll` entendu (min ou max), l'`add` vide, l'`add` d'une Legend (retirée du jeu) et d'une
//! Unit avec ses Gears, le `sell` vide, et le verbe `pay` entier (payé, à découvert, entendu) — les 7
//! occurrences du harnais sont toutes refusées en amont par la garde de genre des remplacements (3.26).
//!
//! Les cas que ce port ne sert pas y épinglent ce que le PHP rend : le test assert le « non porté » qui
//! nomme la fiche qui les portera — le `steal` d'un acteur que « steals 1 fewer Gig » réduit (lecture
//! `StealsFewer`, 3.25), le `steal` rencontrant le remplacement d'Alt Cunningham, nouveau ou en attente
//! (3.26), et le `swap` entendu par meredith-stout, dont la lecture de power est la garde 3.25.

use engine_cyberpunk::chance::Chance;
use engine_cyberpunk::referee::{Referee, Unserved};
use engine_cyberpunk::state::{self, CURRENT};
use serde_json::Value;

fn vector() -> Value {
    let path = format!("{}/tests/gigs-vector.json", env!("CARGO_MANIFEST_DIR"));
    serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap()
}

fn referee(state: &engine_cyberpunk::state::GameState) -> Referee {
    Referee::new(Chance::for_game(state.seed, None).unwrap())
}

/// Les cas que ce port ne sert pas, et ce que le « non porté » doit nommer — la fiche qui portera la
/// lecture.
const NOT_SERVED: &[(&str, &str)] = &[
    ("gig-steal-fewer-guard", "3.25"),
    ("gig-steal-replacement-met", "3.26"),
    ("gig-steal-replacement-waiting", "3.26"),
    ("gig-swap-heard-guard", "3.25"),
];

#[test]
fn les_verbes_des_gigs_et_des_eddies_sont_ceux_du_php() {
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
    // Vingt-trois cas écrits à la main : dix-neuf pas servis comparés à l'octet — dont le `steal` par un
    // joueur, le `steal` du porteur d'un Gear et le `steal` entendu, le `steal` sans dé adverse et celui
    // rencontrant une marque décidée appliquée ou refusée, la forme « fewer » sans corps, le `swap` des
    // deux dés d'un même côté, l'ajustement hors des faces et sa direction lue dans l'option, la cible
    // `ref` d'un Gig, le `reroll` entendu, l'`add` vide, d'une Legend et d'une Unit avec ses Gears, le
    // `sell` vide, et le verbe `pay` entier (payé, à découvert, entendu) —, quatre non portés nommant
    // leur fiche (3.25 et 3.26).
    assert_eq!((served, not_served), (19, 4));
    assert_eq!(cases.len(), 23);
}
