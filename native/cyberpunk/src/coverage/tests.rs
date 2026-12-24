use std::fs;
use std::path::Path;

use serde_json::Value;

use super::*;
use crate::cards::ast::{ConditionTest, Verb};
use crate::cards::coverage::TRACKED;
use crate::effect::handlers::VerbHandler;

fn book() -> &'static CardBook {
    CardBook::shared().expect("l'export suivi des cartes se lit")
}

/// Chaque ligne du corpus dont le verdict change avec cet assemblage, et son nouveau verdict.
fn moved(handlers: Handlers) -> Vec<(String, Verdict)> {
    let (standard, changed) = (Coverage::standard(), Coverage::of(handlers));
    let mut moved = Vec::new();
    for card in book().cards() {
        for line in &card.ast.lines {
            let now = changed.verdict(line);
            if now != standard.verdict(line) {
                moved.push((card.printed.slug.clone(), now));
            }
        }
    }

    moved
}

/// La ligne `index` d'une carte du corpus, son CardAst modifié par `change`.
fn altered(slug: &str, index: usize, change: impl FnOnce(&mut Value)) -> Line {
    let document: Value = serde_json::from_str(crate::cards::TRACKED).expect("l'export se lit");
    let cards = document["cards"].as_array().expect("des cartes");
    let card = cards.iter().find(|card| card["printed"]["slug"] == slug);
    let mut line = card.expect("la carte est du corpus")["ast"]["lines"][index].clone();
    change(&mut line);

    serde_json::from_value(line).expect("la ligne modifiée se lit")
}

#[test]
fn le_fichier_suivi_est_ce_que_les_gestionnaires_declarent() {
    let computed = document(&Coverage::standard(), book()).expect("le document s'écrit");

    assert!(computed == TRACKED, "à réécrire par `make cyberpunk-rust-coverage`");
}

#[test]
fn un_verbe_qui_n_est_plus_declare_ferme_chaque_ligne_qui_le_porte() {
    let moved = moved(Handlers::standard().without_verb(Verb::Draw));

    assert!(moved.len() > 20, "{} lignes", moved.len());
    for (card, verdict) in moved {
        assert_eq!(verdict.state, State::Skipped, "{card}");
        assert_eq!(verdict.cause, Some(Cause::Verb), "{card}");
        assert_eq!(verdict.missing, ["verb:draw"], "{card}");
    }
}

#[test]
fn chaque_gestionnaire_declare_ouvre_au_moins_une_ligne() {
    let verbs = crate::cards::ast::Verb::ALL.iter().copied();
    for verb in verbs.filter(|verb| crate::effect::handlers::verb(*verb).is_some()) {
        assert!(!moved(Handlers::standard().without_verb(verb)).is_empty(), "{verb:?}");
    }
    for test in ConditionTest::ALL.iter().copied() {
        assert!(
            !moved(Handlers::standard().without_condition(test)).is_empty(),
            "{test:?}"
        );
    }
}

#[test]
fn une_forme_qu_un_gestionnaire_cesse_de_lire_ferme_sa_ligne() {
    static NARROWED: VerbHandler = VerbHandler {
        verb: Verb::Draw,
        unread: |instruction| instruction.for_each.as_ref().map(|_| "draw: when it counts".to_owned()),
        resolve: |_, _, _, _, _| unreachable!("aucune partie n'est jouée"),
    };
    let moved = moved(Handlers::standard().with_verb(&NARROWED));

    assert!(!moved.is_empty());
    for (card, verdict) in moved {
        assert_eq!(verdict.cause, Some(Cause::Form), "{card}");
        assert_eq!(verdict.missing, ["draw: when it counts"], "{card}");
    }
}

#[test]
fn une_forme_declaree_et_non_executee_change_un_verdict() {
    // « Draw 2. » d'un nombre que `draw` n'exécute pas : le gestionnaire la refuse, un gestionnaire qui déclarerait
    // tout l'ouvrirait. Une fausse déclaration se voit donc dès qu'une carte, du corpus ou d'un cas, porte la forme.
    static BOASTFUL: VerbHandler = VerbHandler {
        verb: Verb::Draw,
        unread: |_| None,
        resolve: |_, _, _, _, _| unreachable!("aucune partie n'est jouée"),
    };
    let (slug, index) = book()
        .cards()
        .iter()
        .find_map(|card| {
            let draws = |line: &&Line| {
                let ability = line.ability.as_ref();
                let first = ability.and_then(|ability| ability.effects.first());
                first.and_then(crate::effect::asked::node_verb) == Some(Verb::Draw)
            };
            let position = card.ast.lines.iter().position(|line| draws(&line))?;
            Some((card.printed.slug.clone(), position))
        })
        .expect("une carte pioche");
    let line = altered(&slug, index, |line| {
        line["ability"]["effects"][0]["amount"] = serde_json::json!({"fewer": true});
    });
    let boasted = Coverage::of(Handlers::standard().with_verb(&BOASTFUL));

    let refused = Coverage::standard().verdict(&line);
    assert_eq!(refused.cause, Some(Cause::Form));
    assert_eq!(refused.missing, ["draw: its amount"]);
    assert_eq!(boasted.verdict(&line).state, State::Executed);
}

#[test]
fn les_verdicts_des_livres_de_scenario_sont_ceux_que_le_php_a_ecrits() {
    // Les 66 livres (E12/3.2) portent des cartes fictives et le verdict que le PHP a rendu de chacune de leurs lignes :
    // des formes que le corpus n'imprime pas, dont deux qu'aucun gestionnaire ne lit.
    let books = Path::new(env!("CARGO_MANIFEST_DIR")).join("tests/scenarios/books");
    let coverage = Coverage::standard();
    let (mut lines, mut forms) = (0, 0);
    for file in fs::read_dir(books).expect("les livres suivis") {
        let path = file.expect("un livre").path();
        let book: Value = serde_json::from_str(&fs::read_to_string(&path).expect("lisible")).expect("du JSON");
        for card in book["cards"].as_array().into_iter().flatten() {
            let Ok(ast) = serde_json::from_value::<CardAst>(card["ast"].clone()) else {
                assert!(
                    card["verdicts"].as_array().is_none_or(Vec::is_empty),
                    "{}",
                    path.display()
                );
                continue;
            };
            let written: Vec<Verdict> = serde_json::from_value(card["verdicts"].clone()).expect("des verdicts");
            assert_eq!(
                coverage.lines(&ast),
                written,
                "{} dans {}",
                card["printed"]["slug"],
                path.display()
            );
            lines += written.len();
            forms += written.iter().filter(|one| one.cause == Some(Cause::Form)).count();
        }
    }

    assert_eq!((lines, forms), (199, 2));
}
