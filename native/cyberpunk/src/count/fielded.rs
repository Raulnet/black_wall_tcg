//! Ce qu'un field peut faire en un tour, à côté de sa Power (cyberpunk E17/2.10, ADR 0952, `document/values/README.md#units`) : le nombre
//! d'Units qui peuvent attaquer, et les Gigs qu'elles peuvent voler. **Une mesure de plus** : aucune value, aucun classement ne la lit.
//!
//! <a id="les-vols-possibles"></a>
//! **Les vols possibles sont un plafond** : la somme, Unit par Unit, de ce que sa Power vole au Steal Step ([`steal::steals`], 9.20.1.1 et
//! 9.20.1.2). Ni les blockers, ni les Gigs que l'adversaire a encore, ni « steals 1 fewer » n'y sont lus.

use serde::Serialize;

use super::Reading;
use crate::turn::steal;

/// Les deux relevés d'une fin de tour, pris des mêmes Units et des mêmes Powers que `attackPower`.
#[derive(Debug, Clone, Copy, Default, PartialEq, Eq, Serialize)]
#[serde(rename_all = "camelCase")]
pub struct Fielded {
    pub attack_units: Reading,
    pub possible_steals: Reading,
}

impl Fielded {
    /// De la Power de chaque Unit qui a pu attaquer.
    pub(super) fn of(powers: impl Iterator<Item = i64>) -> Fielded {
        let (units, steals) = tally(powers);

        Fielded {
            attack_units: Reading::of(units),
            possible_steals: Reading::of(steals),
        }
    }

    pub(super) fn add(&mut self, other: Fielded) {
        self.attack_units.add(other.attack_units);
        self.possible_steals.add(other.possible_steals);
    }
}

/// Ce qu'un acte a retiré ou retenu du field adverse (`counters.md#units`), à côté de la Power qu'il a prise.
#[derive(Debug, Clone, Copy, Default, PartialEq, Eq, Serialize)]
pub(crate) struct Lost {
    pub(crate) units: u16,
    pub(crate) steals: u16,
}

impl Lost {
    /// De la Power de chaque Unit partie ou retenue.
    pub(super) fn of(powers: impl IntoIterator<Item = i64>) -> Lost {
        let (units, steals) = tally(powers.into_iter());

        Lost {
            units: narrow(units),
            steals: narrow(steals),
        }
    }

    /// Une Unit qui reste, et dont la Power passe de l'une à l'autre.
    pub(super) fn weakened(before: i64, after: i64) -> Lost {
        Lost {
            units: 0,
            steals: narrow(steal::steals(before) - steal::steals(after)),
        }
    }

    pub(crate) fn add(&mut self, other: Lost) {
        self.units = self.units.saturating_add(other.units);
        self.steals = self.steals.saturating_add(other.steals);
    }

    pub(crate) fn is_none(&self) -> bool {
        *self == Lost::default()
    }
}

fn tally(powers: impl Iterator<Item = i64>) -> (i64, i64) {
    powers.fold((0, 0), |(units, steals), power| {
        (units + 1, steals + steal::steals(power))
    })
}

fn narrow(amount: i64) -> u16 {
    u16::try_from(amount.max(0)).unwrap_or(u16::MAX)
}
