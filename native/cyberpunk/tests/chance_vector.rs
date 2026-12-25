//! Le vecteur de test du hasard (cyberpunk E11/1.3, E14/0.1) : `chance-vector.json`, tiré par le générateur de PHP
//! (`Random\Randomizer`) et non par ce moteur, relu ici tirage par tirage. Chaque tirage doit être rendu à l'identique
//! par `Chance::Seeded` ; un seul écart fait échouer le test en nommant la graine, la source, le rang et l'appel.
//!
//! Un fichier sous `tests/` est un test d'intégration : il voit le crate comme un appelant extérieur, par son API
//! publique (`engine_cyberpunk::chance`).

use engine_cyberpunk::chance::{Chance, Draw, Source};
use serde_json::Value;

const VECTOR: &str = include_str!("chance-vector.json");

const SOURCES: [Source; 4] = [Source::Chooser, Source::Deck(0), Source::Deck(1), Source::Dice];

fn int(value: &Value) -> i64 {
    value.as_i64().expect("un entier de 64 bits")
}

#[test]
fn chaque_tirage_du_vecteur_php_est_rendu_a_l_identique() {
    let document: Value = serde_json::from_str(VECTOR).expect("le vecteur est du JSON");
    let draws = document["draws"].as_array().expect("une liste de tirages");
    assert_eq!(
        draws.len() as i64,
        int(&document["header"]["count"]),
        "le compte de l'en-tête"
    );
    assert!(draws.len() >= 1000, "au moins 1 000 tirages (fiche 1.3)");

    let mut sizes = std::collections::BTreeSet::new();
    let mut ranges = std::collections::BTreeSet::new();
    for entry in draws {
        let seed = int(&entry["seed"]);
        let rank = entry["rank"].as_u64().expect("un rang positif");
        let named = SOURCES.into_iter().find(|source| source.to_string() == entry["source"]);
        let source = named.expect("une source du moteur");
        let seed = Some(seed);
        let draw = Draw { seed, source, rank };
        let (call, obtained) = if let Some(size) = entry.get("shuffle") {
            let size = int(size);
            sizes.insert(size);
            let items: Vec<i64> = (0..size).collect();
            let shuffled = Chance::Seeded.shuffle(draw, None, &items).expect("un mélange");
            (format!("shuffle({size})"), Value::from(shuffled))
        } else {
            let (min, max) = (int(&entry["between"][0]), int(&entry["between"][1]));
            ranges.insert((min, max));
            let value = Chance::Seeded.between(draw, min, max).expect("un entier");
            (format!("between({min}, {max})"), Value::from(value))
        };
        assert_eq!(obtained, entry["value"], "{draw:?}, {call}");
    }

    assert_eq!(sizes, (1..=60).collect(), "toutes les tailles de 1 à 60");
    assert!(ranges.contains(&(1, 20)), "l'intervalle 1–20");
    assert!(
        ranges.contains(&(1, 6)),
        "un intervalle dont la taille n'est pas une puissance de deux"
    );
}
