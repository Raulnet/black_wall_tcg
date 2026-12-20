//! `OrderedPolicy` — ce que les politiques qui suivent un ordre partagent (ADR 0693) : l'offre doit être de leur
//! demande, et l'ordre rompt ses dernières égalités par l'ordre des octets des identifiants — jamais par la place
//! qu'une action tient dans la liste.

use super::{PolicyError, PolicyName, error};
use crate::request::{LegalAction, Offer};

/// L'offre n'est pas de la demande de cette politique — `OrderedPolicy::check()`.
pub fn check(name: PolicyName, offer: &Offer) -> Result<(), PolicyError> {
    if offer.request().kind != name.answers() {
        return Err(error(format!(
            "The policy `{}` answers a `{}` request, not `{}`.",
            name.as_str(),
            name.answers().as_str(),
            offer.request().kind.as_str()
        )));
    }
    Ok(())
}

/// La première de `$actions` par `$rank`, comparée clef par clef, la plus petite d'abord — les entiers par valeur, les
/// chaînes par ordre d'octets (`strcmp`) —, la dernière égalité rompue par l'identifiant ; `None` quand il n'y en a
/// pas — `OrderedPolicy::first()`.
pub fn first<F>(actions: &[LegalAction], rank: F) -> Option<LegalAction>
where
    F: Fn(&LegalAction) -> Vec<RankKey>,
{
    let mut best: Option<LegalAction> = None;
    let mut best_key: Vec<RankKey> = Vec::new();
    for action in actions {
        let mut key = rank(action);
        key.push(RankKey::Text(action.id().to_owned()));
        if best.is_none() || compare(&key, &best_key) == std::cmp::Ordering::Less {
            best = Some(action.clone());
            best_key = key;
        }
    }
    best
}

/// Une offre sans le geste sur lequel l'ordre se termine est un défaut de l'appelant — `OrderedPolicy::none()`.
pub fn none(name: PolicyName, offer: &Offer) -> PolicyError {
    error(format!(
        "The policy `{}` finds no action of its order in the `{}` offer.",
        name.as_str(),
        offer.request().kind.as_str()
    ))
}

/// Une clef de rang : un entier comparé par valeur, une chaîne par ordre d'octets (`strcmp`).
#[derive(Debug, Clone, PartialEq, Eq)]
pub enum RankKey {
    Int(i64),
    Text(String),
}

/// Compare deux listes de clefs, élément par élément — `OrderedPolicy::compare()`.
fn compare(left: &[RankKey], right: &[RankKey]) -> std::cmp::Ordering {
    for (index, value) in left.iter().enumerate() {
        let Some(other) = right.get(index) else {
            return std::cmp::Ordering::Greater;
        };
        let ordering = match (value, other) {
            (RankKey::Int(a), RankKey::Int(b)) => a.cmp(b),
            (RankKey::Text(a), RankKey::Text(b)) => a.cmp(b),
            (RankKey::Int(a), RankKey::Text(b)) => a.to_string().cmp(b),
            (RankKey::Text(a), RankKey::Int(b)) => a.cmp(&b.to_string()),
        };
        if ordering != std::cmp::Ordering::Equal {
            return ordering;
        }
    }
    left.len().cmp(&right.len())
}
