//! Les verbes de zone (cyberpunk E11/3.21) comparés à l'octet au vecteur écrit par le moteur PHP
//! (`tests/zone-verbs-vector.json`, script du même nom) : les pas rendus par `draw`, `discard`, `trash`,
//! `bottom_deck`, `return`, `move`, `search`, `look_at`, `reveal` sur des états écrits à la main, et le résidu
//! « Bottom-deck it after you play it » que `Held::finished` sert quand le Programme tenu finit.
//!
//! Les cas couvrent les branches que le harnais de parité ne rencontre JAMAIS — zéro occurrence, l'aveu nommé
//! que ce vecteur couvre : le verbe `move` entier et son corps `equipped`, les trois issues de « Bottom-deck it
//! after you play it » (tenu nommé pour plus tard, déjà au trash déplacé maintenant, rien joué) et le résidu du
//! `finish_effect` (`program.to: bottom`), une Legend déplacée retirée du jeu (`removed`), les Gears qui suivent
//! leur porteur, le bas de deck mélangé au hasard, le tirage qui fait perdre sur deck vide là où `trash` n'en
//! fait pas perdre, le siège qui refuse son « may » d'un « each player », le filtre du `return` qui lit la zone
//! chez le contrôleur, les sauts du `move`, les corps `shown` carte absente comprise, et la destination du
//! déplacement lue chez le PROPRIÉTAIRE (une Unit volée au terrain du contrôleur va sous le deck du rival).
//!
//! Deux écarts du PHP y sont épinglés tels quels, rapportés dans la fiche : le `move` dont l'Unit liée gît hors
//! du terrain déplace le Gear dans la zone où elle gît (`MoveHandler::where()` cherche toutes les zones, que son
//! docblock dise le contraire), et la branche `{at}.amount` du `draw` (« up to ») n'a aucune forme imprimée au
//! corpus.

use engine_cyberpunk::chance::Chance;
use engine_cyberpunk::referee::{Referee, Unserved};
use engine_cyberpunk::state::{self, CURRENT};
use serde_json::Value;

fn vector() -> Value {
    let path = format!("{}/tests/zone-verbs-vector.json", env!("CARGO_MANIFEST_DIR"));
    serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap()
}

fn referee(state: &engine_cyberpunk::state::GameState) -> Referee {
    Referee::new(Chance::for_game(state.seed, None).unwrap())
}

#[test]
fn les_verbes_de_zone_sont_ceux_du_php() {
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
    // Trente-cinq cas écrits à la main, tous servis et comparés à l'octet — dont le verbe `move` entier et son
    // corps `equipped` (zéro occurrence au harnais), les trois issues de « Bottom-deck it after you play it » et
    // le résidu du `finish_effect` (`program.to: bottom`), la Legend retirée du jeu, les Gears qui suivent leur
    // porteur, les mélanges du bas de deck, la perte sur deck vide du `draw` et l'absence de perte du `trash`, le
    // « may » refusé d'un « each player », le filtre du `return` chez le contrôleur, les sauts du `move` et
    // l'écart du `move` dont l'Unit gît hors du terrain, les corps `shown` et la destination lue chez le
    // propriétaire.
    assert_eq!(served, 35);
    assert_eq!(cases.len(), 35);
}
