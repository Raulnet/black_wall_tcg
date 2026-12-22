//! `Request\Effect\GigValues` et `Adjustment` (fiche 3.20) — ce que le moteur lit des Gigs d'un côté et
//! l'ajustement d'un Gig (6.4) : les valeurs d'une référence, les paires de valeur, le dé qu'un rôle
//! désigne et où il gist, les nombres qu'une offre de `choose_number` sert, bornés par les faces du dé.

use crate::cards::ast::{Allegiance, Die, Property, Quantifier, Ref, Target, TargetType};
use crate::state::{DieIdentity, GameState, GigDie};

use super::targets::Reading;

/// `GigValues::reference()` : le nœud `of` d'une référence qui nomme les Gigs d'un côté — `None` quand ce
/// n'est pas cette forme (« cost equal to any friendly Gig values », « the value of a friendly d20 »).
pub fn reference_of(quantity: &crate::cards::ast::Quantity) -> Option<&Target> {
    if quantity.property != Property::Value {
        return None;
    }
    let of = quantity.of.as_deref()?;
    // E8/2.23.1 : « a friendly d20 » — un `dice` sans `types`.
    let dice = of.dice.is_some() && of.types.is_none();
    if of.types.as_deref() != Some([TargetType::Gig].as_slice()) && !dice {
        return None;
    }
    if of.reference.is_some() {
        return None;
    }
    if !matches!(of.quantifier, Some(Quantifier::Any | Quantifier::A)) {
        return None;
    }
    Some(of)
}

/// `GigValues::referred()` (E8/2.21) : la place dont la liaison tient le Gig nommé (« that Gig's value »,
/// le Gig qu'un événement de remplacement nomme) — `None` quand la référence n'est pas cette forme.
pub fn referred_at(quantity: &crate::cards::ast::Quantity) -> Option<&str> {
    if quantity.property != Property::Value {
        return None;
    }
    let of = quantity.of.as_deref()?;
    let at = of.antecedent.as_ref().map(|antecedent| antecedent.at.as_str())?;
    // E8/2.23.5 : « the Gig's value » — le même Gig, sans `ref`.
    let named = of.reference == Some(Ref::That) || (of.reference.is_none() && of.quantifier == Some(Quantifier::The));
    if !named || of.types.as_deref() != Some([TargetType::Gig].as_slice()) {
        return None;
    }
    Some(at)
}

/// `GigValues::of()` : les valeurs des Gigs du côté que le nœud nomme, vus du contrôleur de l'effet (6.8 :
/// les dés d'une zone de Gig).
pub fn values_of(state: &GameState, controller: i64, of: &Target) -> Vec<i64> {
    let mut values = Vec::new();
    for seat in seats(controller, of) {
        for die in &state.seats[seat as usize].zones.gig {
            let shape_ok = of
                .dice
                .as_deref()
                .is_none_or(|dice| dice.iter().any(|shape| die_shape(*shape) == die.shape));
            if shape_ok {
                values.push(die.value);
            }
        }
    }
    values
}

/// Les sièges que le nœud nomme, vus du contrôleur.
pub fn seats(controller: i64, of: &Target) -> Vec<i64> {
    match of.allegiance {
        Some(Allegiance::Friendly) => vec![controller],
        Some(Allegiance::Rival) => vec![1 - controller],
        _ => vec![controller, 1 - controller],
    }
}

/// La `DieShape` d'un `Die` du CardAst.
fn die_shape(die: Die) -> crate::state::DieShape {
    match die {
        Die::D4 => crate::state::DieShape::D4,
        Die::D6 => crate::state::DieShape::D6,
        Die::D20 => crate::state::DieShape::D20,
    }
}

/// `GigValues::pairForm()` : « each friendly value-pair of Gigs » — le nœud est cette forme, et rien d'autre
/// que `types`, `quantifier`, `allegiance` et `text` n'y est écrit.
pub fn pair_form(target: &Target) -> bool {
    target.types.as_deref() == Some([TargetType::ValuePair].as_slice())
        && target.quantifier == Some(Quantifier::Each)
        && target.reference.is_none()
        && target.other.is_none()
        && target.count.is_none()
        && target.players.is_none()
        && target.owner.is_none()
        && target.states.is_none()
        && target.tags.is_none()
        && target.colors.is_none()
        && target.dice.is_none()
        && target.keyword.is_none()
        && target.verb.is_none()
        && target.name.is_none()
        && target.filters.is_none()
        && target.zone.is_none()
        && target.position.is_none()
        && target.chosen_at.is_none()
        && target.designates.is_none()
        && target.antecedent.is_none()
        && target.allegiance_by_rule.is_none()
}

/// `GigValues::pairs()` (6.6, 6.6.1) : les paires de valeur d'un côté — dans chaque zone de Gig, ⌊dés d'une
/// valeur / 2⌋ sommé sur ses valeurs (l'exemple de 6.6.1 : un d4, un d6 et un d8 de même valeur font UNE
/// paire), chaque dé compté dans une paire au plus.
pub fn pairs(state: &GameState, controller: i64, of: &Target) -> i64 {
    let mut pairs = 0;
    for seat in seats(controller, of) {
        let mut by_value: std::collections::BTreeMap<i64, i64> = std::collections::BTreeMap::new();
        for die in &state.seats[seat as usize].zones.gig {
            *by_value.entry(die.value).or_default() += 1;
        }
        for count in by_value.values() {
            pairs += count / 2;
        }
    }
    pairs
}

/// `GigValues::chosen()` : le dé qu'un rôle de l'instruction désigne — celui choisi pour lui
/// (`choose_targets`), sinon, pour un `ref`, le premier dé que la liaison de son antécédent nomme.
pub fn chosen(reading: &Reading, role: &str) -> Result<Option<DieIdentity>, crate::referee::NotPorted> {
    if let Some(binding) = reading.bound(&reading.place(role)) {
        return Ok(binding.dice.first().cloned());
    }
    let Some(target) = reading.role_node(role)? else {
        return Ok(None);
    };
    let Some(at) = target.antecedent.map(|antecedent| antecedent.at) else {
        return Ok(None);
    };
    let bound = reading.bound(&at).or_else(|| {
        let stripped = strip_role_segment(&at);
        if stripped == at { None } else { reading.bound(&stripped) }
    });
    Ok(bound.and_then(|binding| binding.dice.first().cloned()))
}

/// Le `preg_replace('/\.[a-z]+$/', '', $at)` du PHP : le dernier segment en minuscules retiré.
pub(crate) fn strip_role_segment(at: &str) -> String {
    match at.rsplit_once('.') {
        Some((head, last)) if !last.is_empty() && last.bytes().all(|byte| byte.is_ascii_lowercase()) => {
            head.to_owned()
        }
        _ => at.to_owned(),
    }
}

/// `GigValues::located()` : le siège dont la zone de Gig tient le dé, et le dé — `None` ailleurs.
pub fn located<'a>(state: &'a GameState, identity: &DieIdentity) -> Option<(i64, &'a GigDie)> {
    for seat in &state.seats {
        for die in &seat.zones.gig {
            if super::targets::names(identity, die) {
                return Some((seat.seat, die));
            }
        }
    }
    None
}

/// `Adjustment` — l'ajustement d'un Gig (6.4) : `increase` (6.4.1), `decrease` (6.4.2), `adjust` (l'un ou
/// l'autre). Une seule lecture pour l'offre de `choose_number` et pour le verbe qui le fait (fiche 3.23).
pub mod adjustment {
    use super::*;
    use crate::cards::ast::{Instruction, Verb};

    /// `Adjustment::DECREASE` — l'option d'une liaison qui dit « decrease » pour un ajustement signé (6.4.2).
    pub const DECREASE: i64 = 1;

    /// `Adjustment::delta()` : le changement qu'un nombre choisi (`amount`, `option`) ou imprime fait pour
    /// ce verbe — `decrease` négativement, `adjust` selon la direction de la liaison (`option` =
    /// [`DECREASE`]), `increase` positivement (6.4.1, 6.4.2).
    pub fn delta(verb: Verb, amount: i64, option: Option<i64>) -> i64 {
        match verb {
            Verb::Decrease => -amount,
            Verb::Adjust => {
                if option == Some(DECREASE) {
                    -amount
                } else {
                    amount
                }
            }
            _ => amount,
        }
    }

    /// `Adjustment::asks()` : l'instruction demande-t-elle un nombre — « up to N », ou la direction d'un
    /// `adjust` (6.4).
    pub fn asks(instruction: &Instruction) -> bool {
        let Some(amount) = instruction.amount.as_ref() else {
            return false;
        };
        amount.value.is_some() && (amount.up_to == Some(true) || instruction.verb == Verb::Adjust)
    }

    /// `Adjustment::numbers()` : les changements signés offerts, dans l'ordre servi — les plus grands
    /// d'abord, `+n` avant `-n`, 0 en dernier quand « up to » lallow (2.8, FAQ A25, A117, A154) —, bornés par
    /// les faces du dé choisi (6.3.3 : un nombre qui sortirait des faces n'est pas offert).
    pub fn numbers(instruction: &Instruction, die: Option<&GigDie>) -> Vec<i64> {
        let amount = instruction.amount.as_ref().expect("asks() l'a vérifié");
        let top = amount.value.unwrap_or(0);
        let up_to = amount.up_to == Some(true);
        let signs: &[i64] = match instruction.verb {
            Verb::Adjust => &[1, -1],
            Verb::Decrease => &[-1],
            _ => &[1],
        };
        let mut numbers = Vec::new();
        let mut n = top;
        while n >= if up_to { 1 } else { top } {
            for sign in signs {
                if die.is_none_or(|die| die.shape.allows(die.value + sign * n)) {
                    numbers.push(sign * n);
                }
            }
            n = n.saturating_sub(1);
        }
        if up_to {
            numbers.push(0);
        }
        numbers
    }
}
