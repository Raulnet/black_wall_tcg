//! `FirstDie` — le premier dé de l'offre dans L'ORDRE DES DÉS (ADR 0693) : moins de faces d'abord — l'ordre que 6.1.1
//! liste les formes et que 7.8.1 les empile, du d4 au d20 —, puis le siège du propriétaire. Deux politiques le
//! suivent :
//!
//! - `roll_smallest_gig` — à `roll_in` (8.6.5.1), le plus petit Gig de la zone du fixer (le d20 n'est offert que seul,
//!   8.6.5.1.1, ce que l'offre dit déjà) ;
//! - `steal_first_gig` — à `steal` (11.5.1.4.2), le premier Gig de la zone de Gig du défenseur dans ce même ordre.
//!
//! **Le dé se lit de la désignation de l'action** (`Designation::dieOf()`), jamais de l'état. L'ordre des octets des
//! identifiants mettrait `s0-d10` avant `s0-d4` : un ordre qui ne signifie rien, donc pas celui suivi.

use super::{PolicyAnswer, PolicyError, PolicyName, RankKey, SeatPolicy, error, ordered};
use crate::request::{ActionKind, Offer, designation};

#[derive(Debug)]
pub struct FirstDie {
    name: PolicyName,
    gesture: ActionKind,
}

impl FirstDie {
    /// Associe le nom au geste qu'il choisit — le `match` du constructeur PHP, qui refuse les autres noms.
    pub fn new(name: PolicyName) -> Result<FirstDie, PolicyError> {
        let gesture = match name {
            PolicyName::RollSmallestGig => ActionKind::RollGig,
            PolicyName::StealFirstGig => ActionKind::StealGig,
            _ => {
                return Err(error(format!(
                    "The policy `{}` does not choose a die.",
                    name.as_str()
                )));
            }
        };
        Ok(FirstDie { name, gesture })
    }
}

impl SeatPolicy for FirstDie {
    fn name(&self) -> PolicyName {
        self.name
    }

    fn choose(&self, offer: &Offer) -> Result<PolicyAnswer, PolicyError> {
        ordered::check(self.name, offer)?;
        let dice: Vec<_> = offer
            .actions()
            .iter()
            .filter(|action| action.kind() == self.gesture)
            .cloned()
            .collect();
        let first = ordered::first(&dice, |action| {
            let die = action
                .designates()
                .first()
                .and_then(|designation| designation::die_of(designation));
            match die {
                None => vec![RankKey::Int(i64::MAX), RankKey::Int(i64::MAX)],
                Some(die) => vec![RankKey::Int(die.shape.sides()), RankKey::Int(die.owner)],
            }
        });
        match first {
            None => Err(ordered::none(self.name, offer)),
            Some(action) => Ok(PolicyAnswer::decided(self.name, action.id())),
        }
    }
}
