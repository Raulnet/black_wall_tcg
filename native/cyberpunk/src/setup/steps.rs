//! `Setup\SetupStep` et `Setup\SetupSteps` : les pas imposés de la mise en place, de l'origine au premier tour.
//!
//! **L'état seul nomme le pas suivant** (`SetupSteps::next()`, ancre `le-pas-suivant`) : aucun pas tant qu'une demande
//! est ouverte ou que le premier tour a commencé ; personne de choisi → un jet de d20 ; le premier joueur connu et les
//! deux mains vides → les mélanges et les mains de départ ; une main vide → son mulligan ; les deux mains pleines, la
//! Legend la plus à gauche du premier joueur encore prête → 7.7.4 ; dépensée → le tour 1.

use crate::chance::{Chance, Draw};
use crate::referee::{ImposedStep, NotPorted, Revealed, StepTaken, Unserved};
use crate::state::{GameState, PendingRequest, Readiness, RequestKind};

/// Les cinq pas imposés de la mise en place, dans l'ordre de l'`enum` PHP. Tous sont déclarés (le registre de parité
/// les nomme) ; seul `roll_for_chooser` est pris en Rust à la fiche 3.1.
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
pub enum SetupStep {
    RollForChooser,
    ShuffleAndDraw,
    MulliganRedraw,
    SpendLegends,
    BeginFirstTurn,
}

impl SetupStep {
    /// La `value` du `case` PHP, celle que `StepTaken::toArray()` écrit sous `step`.
    pub fn as_str(self) -> &'static str {
        match self {
            SetupStep::RollForChooser => "roll_for_chooser",
            SetupStep::ShuffleAndDraw => "shuffle_and_draw",
            SetupStep::MulliganRedraw => "mulligan_redraw",
            SetupStep::SpendLegends => "spend_legends",
            SetupStep::BeginFirstTurn => "begin_first_turn",
        }
    }

    /// `SetupStep::rules()` : les règles numérotées que le pas applique, dans l'ordre où il les applique.
    pub fn rules(self) -> &'static [&'static str] {
        match self {
            SetupStep::RollForChooser => &["7.5.1"],
            SetupStep::ShuffleAndDraw => &["7.6.1", "7.7.1", "7.9.1"],
            SetupStep::MulliganRedraw => &["7.9.3.2", "7.9.3.3"],
            SetupStep::SpendLegends => &["7.7.4"],
            SetupStep::BeginFirstTurn => &["8.2.1"],
        }
    }
}

/// `SetupSteps::next()` : le pas imposé suivant, pris — `Ok(None)` quand l'état attend un siège ou que la mise en place
/// est finie. Un pas que l'état appelle mais dont le corps n'est pas encore porté rend `Err` en le nommant.
pub fn next(state: &GameState, chance: &Chance) -> Result<Option<StepTaken>, Unserved> {
    if state.request.is_some() || state.turn > 0 {
        return Ok(None);
    }
    let Some(first) = state.first_player else {
        return roll_for_chooser(state, chance).map(Some);
    };
    // Les sièges dont la main est vide, siège 0 puis siège 1 — le `array_filter` du PHP.
    let empty: Vec<usize> = (0..2).filter(|&seat| state.seats[seat].zones.hand.is_empty()).collect();
    let step = match empty.len() {
        2 => SetupStep::ShuffleAndDraw,
        1 => SetupStep::MulliganRedraw,
        _ => {
            // `$state->seat($first)->cards(ZoneKind::Legends)[0]->readiness` : la Legend la plus à gauche.
            let seat = usize::try_from(first).map_err(|_| not_ported(SetupStep::SpendLegends))?;
            let leftmost = state.seats.get(seat).and_then(|seat| seat.zones.legends.first());
            if leftmost.and_then(|card| card.state) == Some(Readiness::Ready) {
                SetupStep::SpendLegends
            } else {
                SetupStep::BeginFirstTurn
            }
        }
    };

    Err(not_ported(step))
}

fn not_ported(step: SetupStep) -> Unserved {
    let fiche = match step {
        SetupStep::BeginFirstTurn => "3.3",
        _ => "3.2",
    };
    Unserved::NotPorted(NotPorted::new(format!(
        "le pas imposé `{}` (fiche {fiche})",
        step.as_str()
    )))
}

/// 7.5.1, ADR 0670 : un d20 par siège, le siège 0 d'abord ; le plus haut est demandé 7.5.2, une égalité ne demande
/// personne (le pas suivant relance).
///
/// Chaque tirage lit le rang `randomDraws` de l'état puis l'avance d'un cran — `Drawn::at()` du PHP : le hasard ne
/// garde rien, c'est l'état qui compte les tirages.
fn roll_for_chooser(state: &GameState, chance: &Chance) -> Result<StepTaken, Unserved> {
    let mut after = state.clone();
    let zero = draw_d20(&mut after, chance)?;
    let one = draw_d20(&mut after, chance)?;
    let rolls = [zero.0, one.0];
    let chooser = match rolls[0].cmp(&rolls[1]) {
        std::cmp::Ordering::Equal => None,
        std::cmp::Ordering::Greater => Some(0),
        std::cmp::Ordering::Less => Some(1),
    };
    if let Some(seat) = chooser {
        after.request = Some(PendingRequest {
            seat,
            kind: RequestKind::FirstOrSecond,
        });
    }

    Ok(StepTaken {
        step: ImposedStep::Setup(SetupStep::RollForChooser),
        seat: chooser,
        state: after,
        revealed: Revealed::Throw { rolls, chooser },
        draws: vec![zero.1, one.1],
    })
}

/// `$this->chance->between($state, 1, 20)` : la valeur et le rang du tirage ; l'état compte un tirage de plus.
fn draw_d20(state: &mut GameState, chance: &Chance) -> Result<(i64, i64), Unserved> {
    let rank = state.random_draws;
    let draw = Draw {
        seed: state.seed,
        // Un rang négatif ne se relit pas (`check` de la 1.2 le refuse) : la conversion ne peut pas échouer ici.
        rank: u64::try_from(rank).unwrap_or_default(),
    };
    let value = chance.between(draw, 1, 20).map_err(Unserved::Chance)?;
    state.random_draws = rank + 1;

    Ok((value, rank))
}
