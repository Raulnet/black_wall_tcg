//! Le contrat des cartes (cyberpunk E11/1.4) : l'export suivi `data/cards.json` chargé entier, lu comme le PHP le lit
//! (`cards-vector.json`), ses vocabulaires égaux à ceux du schéma, et un export altéré refusé en nommant la carte.

use engine_cyberpunk::cards::ast::{CardStatus, Keyword, LineGenre, LineStatus, Node, Verb};
use engine_cyberpunk::cards::census::NODE_KINDS;
use engine_cyberpunk::cards::{CardBook, TRACKED, UnreadableCards, vector};
use serde::Serialize;

const VECTOR: &str = include_str!("cards-vector.json");

fn names<T: Serialize>(all: &[T]) -> Vec<String> {
    all.iter()
        .map(|value| serde_json::to_value(value).unwrap().as_str().unwrap().to_owned())
        .collect()
}

/// L'export dont la ligne de la carte `slug` passe par `alter` (le texte JSON d'une carte, une ligne du fichier).
fn altered(slug: &str, alter: impl Fn(&str) -> String) -> Result<CardBook, UnreadableCards> {
    let needle = format!("{{\"printed\":{{\"slug\":\"{slug}\"");
    let mut found = false;
    let lines: Vec<String> = TRACKED
        .lines()
        .map(|line| {
            if line.trim_start().starts_with(&needle) {
                found = true;
                alter(line)
            } else {
                line.to_owned()
            }
        })
        .collect();
    assert!(found, "la carte {slug} est dans l'export");
    CardBook::read(&lines.join("\n"))
}

fn refusal(result: Result<CardBook, UnreadableCards>) -> UnreadableCards {
    result.expect_err("l'export altéré est refusé")
}

#[test]
fn les_156_cartes_sont_lues_comme_le_moteur_php_les_lit() {
    let book = CardBook::tracked().expect("l'export suivi se charge");
    let census = book.census();

    assert_eq!(book.cards().len(), 156);
    assert_eq!(census.artifacts, 156);
    assert_eq!(vector::differences(&book, VECTOR), Vec::<String>::new());
    assert!(book.card_of("wired-reaver").is_some());
    assert!(book.card_of("aucune-carte").is_none());
}

#[test]
fn les_vocabulaires_fermes_sont_ceux_du_schema_dans_les_deux_sens() {
    let book = CardBook::tracked().unwrap();
    let vocabulary = &book.header.vocabulary;

    assert_eq!(names(Verb::ALL), vocabulary.verbs, "les verbes (VerbId)");
    assert_eq!(names(Keyword::ALL), vocabulary.keywords, "les mots-clefs (KeywordId)");
    assert_eq!(names(LineGenre::ALL), vocabulary.genres, "les genres d'une ligne");
    assert_eq!(NODE_KINDS, vocabulary.node_kinds.as_slice(), "les genres de nœud");
}

#[test]
fn les_deux_lignes_non_lues_de_burn_bright_sont_chargees_comme_telles() {
    let book = CardBook::tracked().unwrap();
    for (slug, printed) in [("wired-reaver", "[BREACH]"), ("zhuo-maine-s-answer", "[CHROME 2]")] {
        let ast = &book.card_of(slug).unwrap().ast;
        let unread: Vec<_> = ast
            .lines
            .iter()
            .filter(|line| line.status == LineStatus::Unparsed)
            .collect();

        assert_eq!(ast.status, CardStatus::Unparsed, "{slug}");
        assert_eq!(unread.len(), 1, "{slug} : une ligne non lue");
        let effects = &unread[0].ability.as_ref().expect("une capacité").effects;
        assert!(
            matches!(&effects[0], Node::Unparsed(node) if node.text.starts_with(printed)),
            "{slug} : le nœud non lu garde son texte"
        );
    }
}

#[test]
fn un_verbe_un_genre_de_noeud_un_mot_cle_ou_une_clef_inconnus_sont_refuses_en_nommant_la_carte() {
    let cases = [
        (
            "6th-street-recruits",
            "\"verb\":\"increase\"",
            "\"verb\":\"increase_twice\"",
            "increase_twice",
        ),
        (
            "wired-reaver",
            "\"kind\":\"unparsed\"",
            "\"kind\":\"guessed\"",
            "guessed",
        ),
        (
            "wired-reaver",
            "\"genre\":\"activated\"",
            "\"genre\":\"static\"",
            "static",
        ),
        ("wired-reaver", "\"spend\":true", "\"spend\":true,\"tap\":true", "tap"),
        (
            "6th-street-recruits",
            "\"card_type\":\"Unit\"",
            "\"card_type\":\"Agent\"",
            "Agent",
        ),
    ];
    for (slug, from, to, named) in cases {
        let refused = refusal(altered(slug, |line| line.replacen(from, to, 1)));

        assert_eq!(refused.card.as_deref(), Some(slug), "{to}");
        assert!(refused.reason.contains(named), "{to} : {}", refused.reason);
    }
}

#[test]
fn un_mot_cle_inconnu_est_refuse() {
    let book = CardBook::tracked().unwrap();
    let slug = book
        .cards()
        .iter()
        .find(|card| card.ast.lines.iter().any(|line| line.keywords.is_some()))
        .map(|card| card.printed.slug.clone())
        .expect("une carte porte un mot-clef seul");
    let refused = refusal(altered(&slug, |line| {
        let start = line.find("\"keywords\":[\"").expect("une liste de mots-clefs") + "\"keywords\":[\"".len();
        format!("{}overclock\",\"{}", &line[..start], &line[start..])
    }));

    assert_eq!(refused.card.as_deref(), Some(slug.as_str()));
    assert!(refused.reason.contains("overclock"), "{}", refused.reason);
}

#[test]
fn une_autre_version_du_schema_une_autre_carte_ou_un_doublon_sont_refuses() {
    let other_version = refusal(altered("wired-reaver", |line| {
        line.replace("\"schemaVersion\":\"1.6\"", "\"schemaVersion\":\"1.7\"")
    }));
    assert_eq!(other_version.reason, "son schéma est 1.7, le moteur lit 1.6");

    let other_card = refusal(altered("wired-reaver", |line| {
        line.replacen(
            "\"slug\":\"wired-reaver\",\"number\"",
            "\"slug\":\"6th-street-recruits\",\"number\"",
            1,
        )
    }));
    assert_eq!(other_card.reason, "son artefact n'est pas celui de cette carte");

    let header = refusal(CardBook::read(&TRACKED.replacen(
        "\"schemaVersion\":\"1.6\"",
        "\"schemaVersion\":\"1.7\"",
        1,
    )));
    assert_eq!(header.card, None);
    assert!(header.reason.starts_with("son schéma est 1.7"), "{}", header.reason);

    let lines: Vec<&str> = TRACKED.lines().collect();
    let doubled = TRACKED.replacen(lines[2], &format!("{}\n{}", lines[2], lines[2]), 1);
    let doubled = doubled.replacen("\"count\":156", "\"count\":157", 1);
    let duplicate = refusal(CardBook::read(&doubled));
    assert_eq!(duplicate.card.as_deref(), Some("6th-street-recruits"));
    assert_eq!(duplicate.reason, "elle est deux fois dans l'export");
}

/// Les chemins d'une valeur JSON dont la feuille est `would: true`.
fn woulds(value: &serde_json::Value, path: &str, found: &mut Vec<String>) {
    match value {
        serde_json::Value::Object(map) => {
            for (key, child) in map {
                let at = format!("{path}/{key}");
                if key == "would" && child.as_bool() == Some(true) {
                    found.push(at.clone());
                }
                woulds(child, &at, found);
            }
        }
        serde_json::Value::Array(items) => {
            for (index, child) in items.iter().enumerate() {
                woulds(child, &format!("{path}[{index}]"), found);
            }
        }
        _ => {}
    }
}

#[test]
fn les_gardes_que_le_corpus_tient_sont_prouvees_par_l_export() {
    // Review 3.20, nits : la garde de genre `Replacement` en tête de `next()` vaut parce que toute ligne
    // portant un « would » est du genre remplacement — `prevents()` et le « would » de `holds()` du PHP ne
    // lisent que de telles lignes ; le `continue` de `Designated::opposing()` sur un déclencheur non lu
    // vaut parce que le corpus n'en compte aucun — `eventVerbs()` du PHP y rend `[]` et continue.
    // Les comptes mesurés (156 cartes, 4 « would », 94 déclencheurs) rendent la garde non vacuuse.
    let (mut cards, mut would_count, mut triggers) = (0, 0, 0);
    for line in TRACKED.lines() {
        if !line.trim_start().starts_with("{\"printed\"") {
            continue; // l'en-tête de l'export, sur ses propres lignes
        }
        let card: serde_json::Value =
            serde_json::from_str(line.trim_end().trim_end_matches(',')).expect("une carte de l'export");
        cards += 1;
        let slug = card["printed"]["slug"].as_str().unwrap_or("?").to_owned();
        for (index, ast_line) in card["ast"]["lines"].as_array().into_iter().flatten().enumerate() {
            let mut found = Vec::new();
            woulds(&ast_line["ability"], "", &mut found);
            would_count += found.len();
            if !found.is_empty() {
                assert_eq!(
                    ast_line["genre"].as_str(),
                    Some("replacement"),
                    "{slug} ligne {index} : un « would » hors remplacement ({})",
                    found.join(", ")
                );
            }
            for trigger in ast_line["ability"]["triggers"].as_array().into_iter().flatten() {
                triggers += 1;
                assert_ne!(
                    trigger["kind"].as_str(),
                    Some("unparsed"),
                    "{slug} ligne {index} : un déclencheur non lu"
                );
                assert_ne!(
                    trigger["event"]["kind"].as_str(),
                    Some("unparsed"),
                    "{slug} ligne {index} : un événement de déclencheur non lu"
                );
            }
        }
    }
    assert_eq!((cards, would_count, triggers), (156, 4, 94));
}
