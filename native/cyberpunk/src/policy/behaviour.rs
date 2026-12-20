//! `CpuBehaviour` — la liste FERMÉE des comportements qu'un siège CPU de ce plugin peut recevoir — le
//! `game_session_seats.behaviour` opaque du Core, possédé ici. Un nom hors de la liste est refusé, jamais interprété.
//!
//! **`baseline` est le défaut** (ADR 0663, ADR 0693) : un profil complet (ADR 0087), un aveu nommé par demande —
//! `go_first` (7.5.2), `keep_hand` (7.9.2), `roll_smallest_gig` (8.6.5.1), `sell_call_play_activate_attack_pass`
//! (8.10), `end_react_step` (9.12), `steal_first_gig` (11.5.1.4.2), et aux effets (ADR 0698) `apply_effect` (2.1.1),
//! `first_targets` (10.31.2), `first_option` (10.31), `highest_number` (10.31.3) et `first_arrived_effect` (10.12), et
//! `first_met_replacement` (10.28.1, E8/2.23.4).

use std::fmt;

use super::{
    FirstDie, FirstServed, GivesAnswer, HighestNumber, PolicyError, PolicyName, SeatProfile,
    SellCallPlayActivateAttackPass,
};
use crate::request::RequestKind;

#[derive(Debug, Clone, Copy, PartialEq, Eq, Hash)]
pub enum CpuBehaviour {
    Baseline,
}

impl CpuBehaviour {
    /// Tous les comportements, dans l'ordre des `case` du PHP (`CpuBehaviour::cases()`).
    pub const ALL: &'static [CpuBehaviour] = &[CpuBehaviour::Baseline];

    /// La chaîne du comportement — `$behaviour->value`.
    pub fn as_str(self) -> &'static str {
        match self {
            CpuBehaviour::Baseline => "baseline",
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
        }
    }

    /// La description — `CpuBehaviour::description()`.
    pub fn description(self) -> &'static str {
        match self {
            CpuBehaviour::Baseline => {
                "Joue premier, garde sa main, puis joue la première action légale dans un ordre écrit, \
                 applique tout effet et prend le premier choix servi : un aveu nommé, sans score ni seuil."
            }
        }
    }

    /// Le profil complet que ce comportement désigne : une politique par genre de demande — `CpuBehaviour::profile()`.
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
