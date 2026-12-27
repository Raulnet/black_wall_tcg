//! `CpuSeats` — qui répond pour les deux sièges d'une partie jouée d'un bout à l'autre (cyberpunk E15/3.1).

use super::{CpuBehaviour, PolicyError, Respondent, error};
use crate::search::SearchSettings;

/// Le comportement de chaque siège, et les réglages de la recherche, un seul budget pour les deux.
#[derive(Debug, Clone, Copy, PartialEq)]
pub struct CpuSeats {
    behaviours: [CpuBehaviour; 2],
    search: Option<SearchSettings>,
}

impl CpuSeats {
    /// Refuse un siège qui cherche sans budget, et un budget qu'aucun siège ne lirait.
    pub fn new(behaviours: [CpuBehaviour; 2], search: Option<SearchSettings>) -> Result<CpuSeats, PolicyError> {
        let seats = CpuSeats { behaviours, search };
        seats.respondents()?;
        if search.is_some() && !behaviours.contains(&CpuBehaviour::Mcts) {
            return Err(error(
                "A search budget is given and no seat has the behaviour `mcts` to read it.".to_owned(),
            ));
        }

        Ok(seats)
    }

    pub(crate) fn respondents(&self) -> Result<[Respondent; 2], PolicyError> {
        let [first, second] = self.behaviours;

        Ok([first.respondent(self.search)?, second.respondent(self.search)?])
    }
}

/// Deux comportements qui ne cherchent pas ; un `mcts` y manque de budget, et sa partie est refusée.
impl From<[CpuBehaviour; 2]> for CpuSeats {
    fn from(behaviours: [CpuBehaviour; 2]) -> CpuSeats {
        CpuSeats {
            behaviours,
            search: None,
        }
    }
}
