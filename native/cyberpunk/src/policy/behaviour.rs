//! `CpuBehaviour` — la liste FERMÉE des comportements qu'un siège CPU de ce plugin peut recevoir — le
//! `game_session_seats.behaviour` opaque du Core, possédé ici. Un nom hors de la liste est refusé, jamais interprété.
//!
//! **`baseline` est le défaut** (ADR 0663, ADR 0693) : un profil complet (ADR 0087), un aveu nommé par demande —
//! `go_first` (7.5.2), `keep_hand` (7.9.2), `roll_smallest_gig` (8.6.5.1), `sell_call_play_activate_attack_pass`
//! (8.10), `end_react_step` (9.12), `steal_first_gig` (11.5.1.4.2), et aux effets (ADR 0698) `apply_effect` (2.1.1),
//! `first_targets` (10.31.2), `first_option` (10.31), `highest_number` (10.31.3) et `first_arrived_effect` (10.12), et
//! `first_met_replacement` (10.28.1, E8/2.23.4).
//!
//! **`random` tire une action légale** à toute demande (cyberpunk E12/2.3, ADR 0898), par la graine et l'état où elle est
//! posée. Il n'a pas de profil de politiques : un siège répond par son [`Respondent`], quel que soit son comportement.
//!
//! <a id="mcts"></a>
//! **`mcts` cherche** (cyberpunk E15/3.1) : l'action que [la recherche](crate::search::mcts) a le plus essayée, dans le budget
//! qu'on lui donne. Il n'en a aucun par défaut : sans budget, il est refusé (ADR 0913).

use std::fmt;

use super::{
    FirstDie, FirstServed, GivesAnswer, HighestNumber, PolicyAnswer, PolicyError, PolicyName, SeatProfile,
    SellCallPlayActivateAttackPass, error, random_legal_action, searched,
};
use crate::request::{Offer, RequestKind};
use crate::search::SearchSettings;
use crate::state::GameState;

#[derive(Debug, Clone, Copy, PartialEq, Eq, Hash)]
pub enum CpuBehaviour {
    Baseline,
    Random,
    Mcts,
}

impl CpuBehaviour {
    /// Tous les comportements, dans l'ordre des `case` du PHP (`CpuBehaviour::cases()`).
    pub const ALL: &'static [CpuBehaviour] = &[CpuBehaviour::Baseline, CpuBehaviour::Random, CpuBehaviour::Mcts];

    /// La chaîne du comportement — `$behaviour->value`.
    pub fn as_str(self) -> &'static str {
        match self {
            CpuBehaviour::Baseline => "baseline",
            CpuBehaviour::Random => "random",
            CpuBehaviour::Mcts => "mcts",
        }
    }

    /// Le comportement que nomme une chaîne — `CpuBehaviour::fromName()`, qui lève `UnknownCpuBehaviour` hors de la
    /// liste.
    pub fn from_name(name: &str) -> Result<CpuBehaviour, UnknownCpuBehaviour> {
        CpuBehaviour::ALL
            .iter()
            .copied()
            .find(|behaviour| behaviour.as_str() == name)
            .ok_or_else(|| UnknownCpuBehaviour::named(name))
    }

    /// Le libellé — `CpuBehaviour::label()`.
    pub fn label(self) -> &'static str {
        match self {
            CpuBehaviour::Baseline => "Baseline",
            CpuBehaviour::Random => "Random",
            CpuBehaviour::Mcts => "MCTS",
        }
    }

    /// La description — `CpuBehaviour::description()`.
    pub fn description(self) -> &'static str {
        match self {
            CpuBehaviour::Baseline => {
                "Joue premier, garde sa main, puis joue la première action légale dans un ordre écrit, \
                 applique tout effet et prend le premier choix servi : un aveu nommé, sans score ni seuil."
            }
            CpuBehaviour::Random => {
                "Tire au hasard une action légale à chaque demande, par la graine de la partie : il \
                 bloque, réagit, refuse un effet et prend un mulligan, sans préférence."
            }
            CpuBehaviour::Mcts => {
                "Cherche : à chaque demande, joue des parties imaginées jusqu'à leur fin, depuis ce que \
                 son siège voit, et prend l'action la plus essayée. Il lui faut un budget de tirages."
            }
        }
    }

    /// Ce qui répond pour un siège de ce comportement, bâti une fois pour toute une partie. `search` : ce que `mcts` lit et lui
    /// seul ; sans elle il est refusé, jamais un budget inventé.
    pub fn respondent(self, search: Option<SearchSettings>) -> Result<Respondent, PolicyError> {
        match self {
            CpuBehaviour::Baseline => Ok(Respondent::Profile(self.profile()?)),
            CpuBehaviour::Random => Ok(Respondent::Random),
            CpuBehaviour::Mcts => search.map(Respondent::Search).ok_or_else(|| {
                error(
                    "The behaviour `mcts` searches within a budget of playouts, and none is given (ADR 0913)."
                        .to_owned(),
                )
            }),
        }
    }

    /// Le profil complet que ce comportement désigne : une politique par genre de demande — `CpuBehaviour::profile()`.
    /// `random` et `mcts` n'en ont pas : un seul tirage, ou une seule recherche, répond à toute demande.
    pub fn profile(self) -> Result<SeatProfile, PolicyError> {
        match self {
            CpuBehaviour::Baseline => SeatProfile::new(
                self,
                vec![
                    Box::new(GivesAnswer::new(PolicyName::GoFirst)?),
                    Box::new(GivesAnswer::new(PolicyName::KeepHand)?),
                    Box::new(FirstDie::new(PolicyName::RollSmallestGig)?),
                    Box::new(SellCallPlayActivateAttackPass),
                    Box::new(GivesAnswer::new(PolicyName::EndReactStep)?),
                    Box::new(FirstDie::new(PolicyName::StealFirstGig)?),
                    Box::new(GivesAnswer::new(PolicyName::ApplyEffect)?),
                    Box::new(FirstServed::new(PolicyName::FirstTargets)?),
                    Box::new(FirstServed::new(PolicyName::FirstOption)?),
                    Box::new(HighestNumber),
                    Box::new(FirstServed::new(PolicyName::FirstArrivedEffect)?),
                    Box::new(FirstServed::new(PolicyName::FirstMetReplacement)?),
                ],
            ),
            CpuBehaviour::Random => Err(error(
                "The behaviour `random` has no profile of policies: it draws from the state it is asked in."
                    .to_owned(),
            )),
            CpuBehaviour::Mcts => Err(error(
                "The behaviour `mcts` has no profile of policies: it searches from what its seat sees.".to_owned(),
            )),
        }
    }
}

/// Ce qui répond pour un siège CPU — `CpuBehaviour::answer()`. Les politiques de `baseline` ne reçoivent que l'offre ;
/// `random` et `mcts` reçoivent l'état.
#[derive(Debug)]
pub enum Respondent {
    Profile(SeatProfile),
    Random,
    Search(SearchSettings),
}

impl Respondent {
    pub fn answer(&self, state: &GameState, offer: &Offer) -> Result<PolicyAnswer, PolicyError> {
        match self {
            Respondent::Profile(profile) => profile.answer(offer),
            Respondent::Random => random_legal_action::answer(state, offer),
            Respondent::Search(settings) => searched::answer(state, offer, *settings),
        }
    }
}

impl fmt::Display for CpuBehaviour {
    fn fmt(&self, formatter: &mut fmt::Formatter<'_>) -> fmt::Result {
        formatter.write_str(self.as_str())
    }
}

impl Default for CpuBehaviour {
    /// `CpuBehaviour::default()` — le comportement qu'un siège CPU reçoit quand aucun n'est nommé.
    fn default() -> CpuBehaviour {
        CpuBehaviour::Baseline
    }
}

/// `NoPolicyForRequest` — un comportement interrogé sur un genre de demande pour lequel il n'a pas de politique : le
/// profil est incomplet, jamais rempli par un défaut.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct NoPolicyForRequest {
    pub message: String,
}

impl NoPolicyForRequest {
    pub fn of(behaviour: CpuBehaviour, kind: RequestKind) -> NoPolicyForRequest {
        NoPolicyForRequest {
            message: format!(
                "The behaviour `{}` has no policy for the `{}` request ({}).",
                behaviour.as_str(),
                kind.as_str(),
                kind.rule()
            ),
        }
    }
}

impl fmt::Display for NoPolicyForRequest {
    fn fmt(&self, formatter: &mut fmt::Formatter<'_>) -> fmt::Result {
        formatter.write_str(&self.message)
    }
}

impl std::error::Error for NoPolicyForRequest {}

/// `UnknownCpuBehaviour` — un nom de comportement hors de la liste fermée de ce plugin : refusé, jamais interprété.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct UnknownCpuBehaviour {
    pub message: String,
}

impl UnknownCpuBehaviour {
    pub fn named(name: &str) -> UnknownCpuBehaviour {
        let known: Vec<_> = CpuBehaviour::ALL.iter().map(|b| b.as_str()).collect();
        UnknownCpuBehaviour {
            message: format!("Unknown CPU behaviour \"{name}\": expected {}.", known.join(", ")),
        }
    }
}

impl fmt::Display for UnknownCpuBehaviour {
    fn fmt(&self, formatter: &mut fmt::Formatter<'_>) -> fmt::Result {
        formatter.write_str(&self.message)
    }
}

impl std::error::Error for UnknownCpuBehaviour {}
