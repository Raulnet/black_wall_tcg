//! `Request\Effect\TargetSpan` et `TargetRules` (fiche 3.20) — combien de pièces un nœud de cible demande,
//! borné par les candidats, et les règles d'une demande `choose_targets` (10.31.2) : les sélections servies
//! dans l'ordre, et pourquoi une réponse de cette demande est refusée.

use crate::cards::ast::{Quantifier, Target};
use crate::referee::Guard;
use crate::request::{ActionKind, ActionVerdict, LegalAction, RefusalReading};

use super::targets::Candidates;

/// `TargetSpan` — combien de pièces un nœud demande (`TargetSpan::of`), avant d'être borné par les
/// candidats.
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
pub struct TargetSpan {
    pub min: i64,
    pub max: Option<i64>,
}

/// Le span borné par les candidats (`TargetSpan::bounded()`) : jamais plus qu'il n'y en a, et le minimum
/// descend à ce qui existe (10.31.2 : « If you can't, choose as many valid targets as possible up to that
/// number instead ») — à zéro quand un critère dans une zone cachée peut ne rien trouver (5.3.2.4.1,
/// 11.17.4.1).
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
pub struct BoundedSpan {
    pub min: i64,
    pub max: i64,
}

impl TargetSpan {
    /// `TargetSpan::of()` : `None` quand le nœud désigne par lui-même (un `ref`, des `players`, `each`,
    /// `all`, `the`, un pluriel sans nombre) — aucune demande de cibles.
    pub fn of(target: Option<&Target>) -> Option<TargetSpan> {
        let target = target?;
        if target.reference.is_some() || target.players.is_some() {
            return None;
        }
        let count = target.count;
        match target.quantifier {
            Some(Quantifier::A | Quantifier::Another | Quantifier::OneOf) => Some(TargetSpan { min: 1, max: Some(1) }),
            Some(Quantifier::UpTo) => Some(TargetSpan {
                min: 0,
                max: Some(count.unwrap_or(1)),
            }),
            Some(Quantifier::AnyNumber) => Some(TargetSpan { min: 0, max: None }),
            None => count.map(|count| TargetSpan {
                min: count,
                max: Some(count),
            }),
            _ => None,
        }
    }

    /// `TargetSpan::times()` (E8/2.23.1) : le span d'une pièce, fois ce que `forEach` compte à la résolution
    /// (10.3.3) — « Spend a rival Unit for each friendly value-pair of Gigs ».
    pub fn times(&self, count: i64) -> TargetSpan {
        TargetSpan {
            min: self.min * count,
            max: self.max.map(|max| max * count),
        }
    }

    /// `TargetSpan::bounded()` : borné par les candidats.
    pub fn bounded(&self, candidates: &Candidates) -> BoundedSpan {
        let there = candidates.designations.len() as i64;
        let max = self.max.unwrap_or(there).min(there);
        BoundedSpan {
            min: if candidates.may_fail_to_find {
                0
            } else {
                self.min.min(max)
            },
            max,
        }
    }
}

/// `TargetRules` — les règles d'une demande `choose_targets` (10.31.2) : les pièces d'UN rôle de
/// l'instruction demandée, choisies en une réponse qui les désigne toutes (`choose_targets:s1-m03,s1-m05`),
/// `choose_no_target` quand le span permet 0 (« up to », 2.8 ; une recherche qui ne trouve rien, 11.17.4.1).
pub struct TargetRules {
    designations: Vec<String>,
    span: BoundedSpan,
}

impl TargetRules {
    /// Beyond this many selections the offer would not be read by anyone: a defect to name, not to serve.
    const LARGEST: usize = 4096;

    pub fn new(candidates: &Candidates, span: BoundedSpan) -> TargetRules {
        TargetRules {
            designations: candidates.designations.clone(),
            span,
        }
    }

    /// `TargetRules::candidates()` : chaque sélection, de la plus grande taille à `max(1, min)` — « as many
    /// as possible » (10.31.2) et « up to N » choisi à N (ADR 0698) —, chaque taille dans l'ordre
    /// lexicographique des candidats, puis `choose_no_target` en dernier quand le minimum est 0.
    pub fn actions(&self) -> Result<Vec<LegalAction>, Guard> {
        let count = self.designations.len() as i64;
        let mut actions = Vec::new();
        let mut size = self.span.max;
        while size >= 1.max(self.span.min) {
            for indexes in combinations(count, size) {
                let designates = indexes
                    .iter()
                    .map(|index| self.designations[*index as usize].clone())
                    .collect();
                actions.push(
                    LegalAction::new(ActionKind::ChooseTargets, designates)
                        .map_err(|error| Guard::invalid("inconsistent_offer", error.to_string()))?,
                );
                if actions.len() > Self::LARGEST {
                    return Err(Guard::unserved(
                        "target/too_many_selections",
                        format!("A choice of targets offers more than {} selections.", Self::LARGEST),
                    ));
                }
            }
            size -= 1;
        }
        if self.span.min == 0 {
            actions.push(LegalAction::bare(ActionKind::ChooseNoTarget));
        }
        Ok(actions)
    }
}

/// Chaque combinaison de `size` index parmi `count`, dans l'ordre lexicographique
/// (`TargetRules::combinations()`).
fn combinations(count: i64, size: i64) -> Vec<Vec<i64>> {
    fn go(count: i64, size: i64, from: i64, acc: &mut Vec<i64>, out: &mut Vec<Vec<i64>>) {
        if size == 0 {
            out.push(acc.clone());
            return;
        }
        let mut i = from;
        while i <= count - size {
            acc.push(i);
            go(count, size - 1, i + 1, acc, out);
            acc.pop();
            i += 1;
        }
    }
    let mut out = Vec::new();
    go(count, size, 0, &mut Vec::new(), &mut out);
    out
}

impl RefusalReading for TargetRules {
    /// `TargetRules::refusal()` : pourquoi une réponse de CETTE demande n'est pas offerte — une pièce qui
    /// n'est pas candidate, une pièce nommée deux fois ou hors de l'ordre servi, un nombre hors du span.
    fn refusal(&self, action: &LegalAction) -> Option<ActionVerdict> {
        let chosen = action.designates();
        if action.kind() == ActionKind::ChooseNoTarget {
            return if chosen.is_empty() && self.span.min == 0 {
                None
            } else {
                Some(ActionVerdict::refuse(
                    "10.31.2",
                    format!(
                        "At least {} target(s) must be chosen: as many as possible up to the number asked.",
                        self.span.min
                    ),
                ))
            };
        }
        let indexes: Vec<Option<usize>> = chosen
            .iter()
            .map(|piece| self.designations.iter().position(|one| one == piece))
            .collect();
        if indexes.iter().any(Option::is_none) {
            return Some(ActionVerdict::refuse(
                "10.31.2",
                "A piece chosen is not a valid target of this instruction.".to_owned(),
            ));
        }
        let indexes: Vec<usize> = indexes.into_iter().map(Option::unwrap).collect();
        let mut sorted = indexes.clone();
        sorted.sort_unstable();
        let unique = {
            let mut seen = std::collections::BTreeSet::new();
            indexes.iter().all(|index| seen.insert(*index))
        };
        if sorted != indexes || !unique {
            return Some(ActionVerdict::refuse(
                "10.31.2",
                "The pieces are named once each, in the order they are served.".to_owned(),
            ));
        }
        let count = chosen.len() as i64;
        if count < 1.max(self.span.min) || count > self.span.max {
            return Some(ActionVerdict::refuse(
                "10.31.2",
                format!(
                    "{} target(s) chosen: this choice takes from {} to {}.",
                    count, self.span.min, self.span.max
                ),
            ));
        }
        None
    }
}
