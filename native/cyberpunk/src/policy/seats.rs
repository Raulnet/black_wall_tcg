//! `CpuSeats` — qui répond pour les deux sièges d'une partie jouée d'un bout à l'autre (cyberpunk E15/3.1).
//!
//! Une partie servie donne le même budget à ses deux sièges ([`CpuSeats::new`]) ; la mesure du budget, elle, oppose deux
//! budgets ([`CpuSeats::each`], E15/4.1).

use super::{CpuBehaviour, PolicyError, Respondent, error};
use crate::search::SearchSettings;

/// Le comportement de chaque siège, et les réglages de sa recherche.
#[derive(Debug, Clone, Copy, PartialEq)]
pub struct CpuSeats {
    behaviours: [CpuBehaviour; 2],
    search: [Option<SearchSettings>; 2],
}

impl CpuSeats {
    /// Refuse un siège qui cherche sans budget, et un budget qu'aucun siège ne lirait.
    pub fn new(behaviours: [CpuBehaviour; 2], search: Option<SearchSettings>) -> Result<CpuSeats, PolicyError> {
        let seats = CpuSeats {
            behaviours,
            search: [search; 2],
        };
        seats.respondents()?;
        if search.is_some() && !behaviours.contains(&CpuBehaviour::Mcts) {
            return Err(error(
                "A search budget is given and no seat has the behaviour `mcts` to read it.".to_owned(),
            ));
        }

        Ok(seats)
    }

    /// Chaque siège avec les réglages de SA recherche, `None` pour `baseline`.
    pub(crate) fn each(search: [Option<SearchSettings>; 2]) -> CpuSeats {
        let behaviour = |settings: Option<_>| settings.map_or(CpuBehaviour::Baseline, |_| CpuBehaviour::Mcts);

        CpuSeats {
            behaviours: search.map(behaviour),
            search,
        }
    }

    pub(crate) fn respondents(&self) -> Result<[Respondent; 2], PolicyError> {
        let [first, second] = self.behaviours;

        Ok([first.respondent(self.search[0])?, second.respondent(self.search[1])?])
    }
}

/// Deux comportements qui ne cherchent pas ; un `mcts` y manque de budget, et sa partie est refusée.
impl From<[CpuBehaviour; 2]> for CpuSeats {
    fn from(behaviours: [CpuBehaviour; 2]) -> CpuSeats {
        CpuSeats {
            behaviours,
            search: [None; 2],
        }
    }
}
