use super::*;
use crate::cards::ast::Verb;
use crate::effect::handlers::Handlers;

fn book() -> &'static CardBook {
    CardBook::shared().expect("l'export suivi des cartes se lit")
}

fn standard() -> Register {
    Register::of(&Coverage::standard(), book())
}

#[test]
fn les_totaux_du_corpus() {
    let total = standard().total;

    assert_eq!((total.cards, total.cards_without_ability), (156, 8));
    assert_eq!((total.lines, total.executed, total.skipped), (203, 201, 2));
    assert_eq!((total.not_ability, total.by_cause[&Cause::Unparsed]), (30, 2));
}

#[test]
fn les_options_d_un_choix_ont_l_etat_de_la_ligne_qui_les_offre() {
    // Aucune ligne du corpus ne porte un choix sauté : on retire donc un verbe jusqu'à en sauter un.
    let mut skipped = 0;
    for verb in Verb::ALL.iter().copied() {
        let coverage = Coverage::of(Handlers::standard().without_verb(verb));
        for card in book().cards() {
            let raw = coverage.lines(&card.ast);
            let lines = filled(&card.ast.lines, raw.clone());
            for (rank, line) in card.ast.lines.iter().enumerate() {
                let offered = line.of_line.filter(|_| line.genre == LineGenre::ChoiceOptions);
                let Some(offering) = offered.and_then(|of| raw.iter().find(|one| one.index == of)) else {
                    assert_eq!(lines[rank], raw[rank], "une autre ligne garde le verdict brut");
                    continue;
                };
                let read = &lines[rank];
                assert_eq!((read.index, read.genre), (line.index, LineGenre::ChoiceOptions));
                assert_eq!(
                    (read.state, read.cause, &read.missing),
                    (offering.state, offering.cause, &offering.missing)
                );
                skipped += usize::from(read.state == State::Skipped && raw[rank].state == State::Executed);
            }
        }
    }

    assert!(skipped > 0, "l'ajustement n'a jamais servi");
}

#[test]
fn une_carte_compte_dans_chaque_set_de_ses_impressions() {
    let register = standard();
    let printed: usize = book().cards().iter().map(|card| card.ast.card.sets.len()).sum();
    let counted: u32 = register.sets.values().map(|counts| counts.cards).sum();

    assert_eq!(counted as usize, printed);
    for counts in register.sets.values().chain([&register.total]) {
        assert_eq!(counts.lines, counts.executed + counts.skipped);
        assert_eq!(counts.by_cause.values().sum::<u32>(), counts.skipped);
    }
}

#[test]
fn le_tableau_se_borne_a_un_set_et_refuse_un_set_inconnu() {
    let register = standard();
    let table = register.table(Some("arasakademodeck")).expect("un Set du registre");

    assert!(
        table.contains("| arasakademodeck | 14 | 12 | 14 | 14 | 0 | 5 |"),
        "{table}"
    );
    assert!(!table.contains("total"), "{table}");
    assert_eq!(register.table(Some("nope")), None);
}

#[test]
fn un_ecart_nomme_la_carte_et_les_comptes_qui_bougent() {
    let tracked = standard().document().expect("le registre s'écrit");
    let narrowed = Register::of(&Coverage::of(Handlers::standard().without_verb(Verb::Equip)), book());
    let differing = differences(&tracked, &narrowed.document().expect("le registre s'écrit")).expect("du JSON");

    assert_eq!(differences(&tracked, &tracked).expect("du JSON"), Vec::<String>::new());
    assert_eq!(differing[..3], ["executes", "total", "sets"]);
    assert!(
        differing.len() > 3 && differing[3].contains("verb:equip"),
        "{differing:?}"
    );
}
