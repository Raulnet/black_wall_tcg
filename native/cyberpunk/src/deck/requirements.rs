//! Les exigences d'un deck, 7.3 — `Game\Deck\DeckRequirements`, avec `Deck\CyberpunkCopyLimit` (7.3.1, 7.3.3) et
//! `Deck\CyberpunkRamLimits` (3.20, 7.3.4). Les fautes sortent dans l'ordre du PHP : les deux parties, les
//! exemplaires, la RAM.

use super::{DeckFault, DeckLine, DeckSection};
use crate::cards::ast::CardType;

pub const LEGENDS: i64 = 3;
pub const MAIN_MIN: i64 = 40;
pub const MAIN_MAX: i64 = 50;
pub const MAX_COPIES: i64 = 3;

/// `DeckRequirements::faults()` : vide quand le deck suit 7.3.
pub fn faults(lines: &[DeckLine<'_>]) -> Vec<DeckFault> {
    let mut faults = sections(lines);
    faults.extend(legend_names(lines));
    faults.extend(copy_limit(lines));
    faults.extend(ram(lines));

    faults
}

fn fault(rule: &'static str, lines: Vec<usize>, message: impl Into<String>) -> DeckFault {
    DeckFault {
        rule: Some(rule),
        lines,
        message: message.into(),
    }
}

/// Les numéros des lignes que `accused` retient, dans l'ordre de la liste.
fn numbers(lines: &[DeckLine<'_>], accused: impl Fn(&DeckLine<'_>) -> bool) -> Vec<usize> {
    lines
        .iter()
        .filter(|line| accused(line))
        .map(|line| line.number)
        .collect()
}

fn count(lines: &[DeckLine<'_>], section: DeckSection) -> i64 {
    lines
        .iter()
        .filter(|line| line.section == section)
        .fold(0, |sum, line| sum.saturating_add(line.quantity))
}

fn is_legend(line: &DeckLine<'_>) -> bool {
    line.card.printed.card_type == CardType::Legend
}

/// 7.3 et 7.3.2 : les deux parties, par compte et par type.
fn sections(lines: &[DeckLine<'_>]) -> Vec<DeckFault> {
    let in_legends = |line: &DeckLine<'_>| line.section == DeckSection::Legends;
    let in_main = |line: &DeckLine<'_>| line.section == DeckSection::Main;
    let mut faults = Vec::new();
    let legends = count(lines, DeckSection::Legends);
    if legends != LEGENDS {
        let message = format!("{legends} Legend card(s), a deck contains {LEGENDS}");
        faults.push(fault("7.3", numbers(lines, in_legends), message));
    }
    let not_legends = numbers(lines, |line| in_legends(line) && !is_legend(line));
    if !not_legends.is_empty() {
        faults.push(fault("7.3", not_legends, "not a Legend card"));
    }
    let misplaced = numbers(lines, |line| in_main(line) && is_legend(line));
    if !misplaced.is_empty() {
        faults.push(fault("7.3", misplaced, "a Legend in the main deck"));
    }
    let main = count(lines, DeckSection::Main);
    if !(MAIN_MIN..=MAIN_MAX).contains(&main) {
        let message = format!("a main deck of {main} cards, not {MAIN_MIN} to {MAIN_MAX}");
        faults.push(fault("7.3.2", numbers(lines, in_main), message));
    }

    faults
}

/// Ce qu'une clef (un nom, un nom affiché) compte : ses exemplaires, et les cartes qui la portent, dans l'ordre vu.
struct Counted {
    key: String,
    count: i64,
    cards: Vec<String>,
}

/// Compte dans l'ordre de première rencontre, comme un tableau PHP.
fn tally(counts: &mut Vec<Counted>, key: &str, quantity: i64, card: String) {
    let index = counts.iter().position(|one| one.key == key).unwrap_or_else(|| {
        counts.push(Counted {
            key: key.to_owned(),
            count: 0,
            cards: Vec::new(),
        });
        counts.len() - 1
    });
    let counted = &mut counts[index];
    counted.count = counted.count.saturating_add(quantity);
    if !counted.cards.contains(&card) {
        counted.cards.push(card);
    }
}

/// 7.3.1 : deux Legends ne partagent pas un NOM (3.9.4) ; un nom joint par une esperluette en vaut trois (3.9.3).
fn legend_names(lines: &[DeckLine<'_>]) -> Vec<DeckFault> {
    let mut counts = Vec::new();
    for line in lines.iter().filter(|line| line.section == DeckSection::Legends) {
        let name = line.card.printed.name.as_str();
        let mut names: Vec<&str> = Vec::new();
        if name.contains('&') {
            names.extend(name.split('&').map(str::trim));
        }
        names.push(name);
        for name in names {
            tally(&mut counts, name, line.quantity, line.card.printed.display_name());
        }
    }

    counts
        .iter()
        .filter(|counted| counted.count > 1)
        .map(|Counted { key, count, cards }| {
            let accused = numbers(lines, |line| {
                line.section == DeckSection::Legends && cards.contains(&line.card.printed.display_name())
            });
            let cards = cards.join(", ");
            let message = format!("{count} Legends named « {key} » ({cards}), at most 1 (rule 7.3.1)");
            fault("7.3.1", accused, message)
        })
        .collect()
}

/// 7.3.3 : trois exemplaires d'un même `Nom: Sous-titre`, main deck et sideboard ensemble (ADR 0676).
fn copy_limit(lines: &[DeckLine<'_>]) -> Vec<DeckFault> {
    let counted_section = |line: &DeckLine<'_>| line.section != DeckSection::Legends;
    let mut counts = Vec::new();
    for line in lines.iter().filter(|line| counted_section(line)) {
        let name = line.card.printed.display_name();
        tally(&mut counts, &name, line.quantity, name.clone());
    }

    counts
        .iter()
        .filter(|counted| counted.count > MAX_COPIES)
        .map(|Counted { key, count, .. }| {
            let accused = numbers(lines, |line| {
                counted_section(line) && line.card.printed.display_name() == *key
            });
            let message = format!("{count} copies of « {key} », at most {MAX_COPIES} (rule 7.3.3)");
            fault("7.3.3", accused, message)
        })
        .collect()
}

/// 7.3.4 : la limite d'une couleur est la somme de la RAM des Legends (3.20.5.1) ; chaque carte du main deck y tient
/// (3.20.5.2), et une carte sans RAM est refusée hors du sideboard (ADR 0571).
fn ram(lines: &[DeckLine<'_>]) -> Vec<DeckFault> {
    let limit = |color| {
        lines
            .iter()
            .filter(|line| line.section == DeckSection::Legends && is_legend(line))
            .filter_map(|line| line.card.printed.ram().map(|(of, ram)| (of, ram, line.quantity)))
            .filter(|&(of, ..)| of == color)
            .fold(0_i64, |sum, (_, ram, copies)| {
                sum.saturating_add(ram.saturating_mul(copies))
            })
    };
    let mut faults = Vec::new();
    let over = numbers(lines, |line| {
        line.section == DeckSection::Main
            && line
                .card
                .printed
                .ram()
                .is_some_and(|(color, amount)| amount > limit(color))
    });
    if !over.is_empty() {
        faults.push(fault("7.3.4", over, "over the RAM Limit of its colour"));
    }
    let without = numbers(lines, |line| {
        line.section != DeckSection::Sideboard && line.card.printed.ram().is_none()
    });
    if !without.is_empty() {
        faults.push(fault("7.3.4", without, "a card without RAM (ADR 0571)"));
    }

    faults
}
