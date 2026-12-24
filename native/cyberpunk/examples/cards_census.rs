//! `make cyberpunk-cards-native-check`, côté Rust (fiche 1.4) : charge l'export suivi des cartes, imprime le
//! recensement de ce que la lecture Rust a vu, et sort en erreur quand il ne se lit pas. `--vector`
//! (`make cyberpunk-cards-vector-check`) le confronte en plus au vecteur PHP : c'est un contrôle à part (E12/3.5).
//!
//! Un fichier sous `examples/` est un petit exécutable qui se sert du crate comme un appelant extérieur ;
//! `cargo run --example cards_census` le compile et le lance.

use std::process::ExitCode;

use engine_cyberpunk::cards::{CardBook, vector};

const VECTOR: &str = include_str!("../tests/cards-vector.json");

fn main() -> ExitCode {
    let book = match CardBook::tracked() {
        Ok(book) => book,
        Err(refusal) => {
            eprintln!("REFUSÉ — {refusal}");
            return ExitCode::FAILURE;
        }
    };
    let census = book.census();
    println!(
        "Schéma CardAst {} — {} artefacts lus, {} lignes",
        book.header.schema_version, census.artifacts, census.lines
    );
    let families = [
        ("statut d'une carte", &census.card_status),
        ("genre d'une ligne", &census.line_genre),
        ("statut d'une ligne", &census.line_status),
        ("genre de nœud", &census.node_kinds),
        ("verbe", &census.verbs),
        ("mot-clef", &census.keywords),
    ];
    for (family, counts) in families {
        let total: u64 = counts.values().sum();
        let detail: Vec<String> = counts.iter().map(|(name, count)| format!("{name} {count}")).collect();
        println!("{family} ({total}) : {}", detail.join(", "));
    }
    if std::env::args().nth(1).as_deref() != Some("--vector") {
        println!("OK — les {} cartes de l'export se lisent.", book.cards().len());
        return ExitCode::SUCCESS;
    }
    let differences = vector::differences(&book, VECTOR);
    if differences.is_empty() {
        println!(
            "OK — égal au recensement du PHP, et les {} cartes lues comme le moteur PHP les lit.",
            book.cards().len()
        );
        return ExitCode::SUCCESS;
    }
    for difference in &differences {
        eprintln!("ÉCART — {difference}");
    }
    ExitCode::FAILURE
}
