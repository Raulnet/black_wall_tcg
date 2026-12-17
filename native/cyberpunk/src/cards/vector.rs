//! La comparaison avec ce que le PHP lit (fiche 1.4) : `native/cyberpunk/tests/cards-vector.json`, écrit par
//! `cyberpunk:cards:native`, porte le recensement aveugle du PHP et, carte par carte, ce que le moteur PHP en lit.
//! Partagée par le test `cards_contract` et l'exemple `cards_census` (la cible `make cyberpunk-cards-native-check`).

use serde_json::Value;

use super::CardBook;
use super::printed::vector_entry;

/// Chaque écart entre la lecture Rust et le vecteur PHP, nommé ; une liste vide dit l'égalité.
pub fn differences(book: &CardBook, vector: &str) -> Vec<String> {
    let vector: Value = match serde_json::from_str(vector) {
        Ok(vector) => vector,
        Err(error) => return vec![format!("le vecteur n'est pas du JSON : {error}")],
    };
    let mut found = Vec::new();
    let census = serde_json::to_value(book.census()).unwrap_or(Value::Null);
    let expected = &vector["header"]["census"];
    for (family, counts) in expected.as_object().into_iter().flatten() {
        if census[family] != *counts {
            found.push(format!("{family} : PHP {counts}, Rust {}", census[family]));
        }
    }
    if census.as_object().map(|map| map.len()) != expected.as_object().map(|map| map.len()) {
        found.push("le recensement n'a pas les mêmes familles des deux côtés".to_owned());
    }
    let expected_cards = vector["cards"].as_array().cloned().unwrap_or_default();
    if expected_cards.len() != book.cards().len() {
        found.push(format!(
            "PHP lit {} cartes, Rust {}",
            expected_cards.len(),
            book.cards().len()
        ));
    }
    for (expected, card) in expected_cards.iter().zip(book.cards()) {
        let read = vector_entry(&card.printed, &card.ast);
        if read != *expected {
            found.push(format!("{} : PHP {expected}, Rust {read}", card.printed.slug));
        }
    }
    found
}
