//! La comparaison avec le vecteur figé `native/cyberpunk/tests/cards-vector.json` (fiche 1.4) : carte par carte, ce que le
//! moteur PHP retiré en lisait (E12/5.3). Rien ne le réécrit : une carte ajoutée au corpus n'y est pas, et n'est pas comparée.

use serde_json::Value;

use super::CardBook;
use super::printed::vector_entry;

/// Chaque écart entre la lecture Rust d'une carte et celle du vecteur, nommé ; une liste vide dit l'égalité. Seules les
/// cartes du vecteur sont comparées, chacune par son slug ; une carte du vecteur que l'export n'a plus est un écart. Le recensement du
/// vecteur se compare tant que l'export porte exactement ces cartes : il compte tout le corpus.
pub fn differences(book: &CardBook, vector: &str) -> Vec<String> {
    let vector: Value = match serde_json::from_str(vector) {
        Ok(vector) => vector,
        Err(error) => return vec![format!("le vecteur n'est pas du JSON : {error}")],
    };
    let mut found = Vec::new();
    let expected_cards = vector["cards"].as_array().map_or(0, Vec::len);
    if expected_cards == book.cards().len() {
        let census = serde_json::to_value(book.census()).unwrap_or(Value::Null);
        for (family, counts) in vector["header"]["census"].as_object().into_iter().flatten() {
            if census[family] != *counts {
                found.push(format!("{family} : attendu {counts}, lu {}", census[family]));
            }
        }
    }
    for expected in vector["cards"].as_array().into_iter().flatten() {
        let slug = expected["slug"].as_str().unwrap_or_default();
        match book.card_of(slug).map(vector_entry) {
            None => found.push(format!("{slug} : absente de l'export")),
            Some(read) if read != *expected => found.push(format!("{slug} : attendu {expected}, lu {read}")),
            Some(_) => {}
        }
    }
    found
}
