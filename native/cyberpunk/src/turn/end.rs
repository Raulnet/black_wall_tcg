//! `Turn\EndOfTurnSteps::next()` : la fin du tour (8.16 → 8.18). **L'état seul nomme le pas suivant**
//! (`GameState::$phaseStep`) :
//!
//! | Dernier pas | Pas suivant | Fiche |
//! |---|---|---|
//! | aucun | `end_of_turn_triggers` quand un déclencheur est dû, sinon `end_of_turn_effects` | 3.29 |
//! | `end_of_turn_triggers` | `end_of_turn_effects` | 3.29 |
//! | `end_of_turn_effects` | `lose_lag` | **3.5** |
//! | `lose_lag` | `reset_turn_actions` | **3.5** |
//! | `reset_turn_actions` | `begin_overtime` quand ses conditions sont réunies, sinon `begin_turn` | **3.3** |
//! | `begin_overtime` | `begin_turn` (la partie déjà gagnée, aucun pas : l'arbitre s'arrête sur le résultat) | **3.3** |
//!
//! Les quatre dernières lignes sont portées : `begin_overtime` et `begin_turn` par la fiche du début du tour (3.3),
//! `lose_lag` et `reset_turn_actions` par celle qui passe le tour (3.5), avec [`pass`], la conséquence de `pass_turn`
//! qui fait entrer l'état dans cette fin de tour. Les deux premières lignes restent nommées (3.29) : le choix entre
//! `end_of_turn_triggers` et `end_of_turn_effects` lit les déclencheurs (`Delayed::fired()`, `Triggering::moment()`),
//! et `end_of_turn_effects` finit les effets « this turn » (`Lasting::ended()`, `Delayed::lapsed()`).

use super::triggering::Triggering;
use super::{TurnStep, active, cards, index, not_ported, taken};
use crate::cards::ast::Timing;
use crate::effect::{delayed, lasting};
use crate::referee::{ImposedStep, Revealed, StepTaken, Unserved};
use crate::state::{EffectDuration, GameEnd, GameResult, GameState, Phase, PhaseStep};

/// 1.11, 1.11.2 : sept dés de Gig ou plus dans le Gig area d'un joueur.
const WINNING_GIGS: usize = 7;

/// 1.11.1 : l'overtime commence après deux tours d'affilée commencés les deux Fixer areas vides.
const OVERTIME_AFTER: i64 = 2;

/// `EndOfTurnSteps::next()` : le pas suivant, l'état dans sa fin de tour.
pub(super) fn next(state: &GameState) -> Result<StepTaken, Unserved> {
    let seat = active(state);

    match state.phase_step {
        None => match end_of_turn_triggers(state, seat)? {
            Some(step) => Ok(step),
            None => end_of_turn_effects(state, seat),
        },
        Some(PhaseStep::EndOfTurnTriggers) => end_of_turn_effects(state, seat),
        Some(PhaseStep::EndOfTurnEffects) => Ok(lose_lag(state, seat)),
        Some(PhaseStep::LoseLag) => Ok(reset_turn_actions(state, seat)),
        Some(PhaseStep::ResetTurnActions) if overtime_begins(state) => Ok(begin_overtime(state, seat)),
        Some(PhaseStep::ResetTurnActions) | Some(PhaseStep::BeginOvertime) => Ok(begin_turn(state, seat)),
        // En PHP, un `LogicException` : « The step `…` is not one of the End of Turn check (8.16 → 8.18). »
        Some(other) => Err(not_ported(&format!(
            "un pas `{other:?}` dans la fin du tour, que le PHP refuse en levant"
        ))),
    }
}

/// `EndOfTurnSteps::pass()` — 8.9 : le joueur du tour passe, et « *immediately begin the End of Turn check* » (8.1.1) :
/// la phase `end`, aucun pas encore pris, la demande de la Main Phase fermée. Ni paiement ni effet sauté.
pub(crate) fn pass(state: &GameState) -> GameState {
    let mut after = state.clone();
    // `withTurn($state->turn, $state->activeSeat, Phase::End)` : le pas de la phase revient à `null`.
    after.phase = Some(Phase::End);
    after.phase_step = None;
    after.request = None; // `withRequest(null)`
    after
}

/// 8.16.1 (E8/2.17, E8/2.18) : les déclencheurs dus à la fin de ce tour, tous en attente à la fois (10.16.2) —
/// ceux que les effets ont créés (`Delayed::fired`, servis `fired`) et les lignes « At the end of your turn » des
/// pièces en jeu du joueur du tour (`Triggering::moment`, servis `pending` et `skipped`). Pris seulement quand l'un
/// est dû (contrat 1.8), ses effets résolus avant 8.16.2 (10.11.1) ; `None` sinon, et la vérification va droit à
/// 8.16.2.
fn end_of_turn_triggers(state: &GameState, seat: i64) -> Result<Option<StepTaken>, Unserved> {
    let (firing, fired) = delayed::fired(state);
    let book =
        cards().ok_or_else(|| not_ported("le pas imposé `end_of_turn_triggers` lit le CardAst des cartes en jeu"))?;
    let reached = Triggering::new(book)
        .moment(&firing, Timing::EndOfYourTurn, seat)
        .map_err(Unserved::from)?;
    if fired.is_empty() && reached.skipped.is_empty() && reached.count == 0 {
        return Ok(None);
    }
    let mut after = reached.state;
    after.phase_step = Some(PhaseStep::EndOfTurnTriggers);
    let revealed = if fired.is_empty() {
        Revealed::Nothing
    } else {
        Revealed::Fired(fired)
    };

    Ok(Some(StepTaken {
        step: ImposedStep::Turn(TurnStep::EndOfTurnTriggers),
        seat: Some(seat),
        state: after,
        revealed,
        draws: Vec::new(),
        skipped: reached.skipped,
    }))
}

/// 8.16.2 (E8/2.15) : les effets qui durent « this turn » finissent (`Lasting::ended`) et les déclencheurs créés
/// dont le moment ne peut plus venir périment (`Delayed::lapsed`) — `expired` et `lapsed` servis seulement quand
/// l'un a lieu.
fn end_of_turn_effects(state: &GameState, seat: i64) -> Result<StepTaken, Unserved> {
    let (after, ended) = lasting::ended(state, EffectDuration::ThisTurn, seat);
    let (after, lapsed) = delayed::lapsed(&after);
    let mut after = after;
    after.phase_step = Some(PhaseStep::EndOfTurnEffects);

    Ok(StepTaken {
        step: ImposedStep::Turn(TurnStep::EndOfTurnEffects),
        seat: Some(seat),
        state: after,
        revealed: Revealed::EndEffects { expired: ended, lapsed },
        draws: Vec::new(),
        skipped: Vec::new(),
    })
}

/// 11.3.2 : « *At the end of each turn, all Units lose the "Lag" condition* » — le terrain des DEUX sièges.
fn lose_lag(state: &GameState, seat: i64) -> StepTaken {
    let mut after = state.clone();
    for one in &mut after.seats {
        for card in &mut one.zones.field {
            card.lag = false;
        }
    }

    taken(TurnStep::LoseLag, seat, after, Revealed::Nothing)
}

/// ADR 0667 : la carte vendue ce tour (celle du joueur du tour, 8.11) se retourne face cachée, prête ou dépensée ;
/// puis la vente et l'appel retombent pour les deux sièges (8.11.1, 11.14.2 : « once per turn » compte les tours).
/// L'ordre compte : `soldThisTurn` est lu AVANT d'être remis à `null`.
fn reset_turn_actions(state: &GameState, seat: i64) -> StepTaken {
    let sold = state.seats[index(seat)].sold_this_turn.clone();
    let mut after = state.clone();
    for one in &mut after.seats {
        for card in &mut one.zones.eddies {
            // `$card->id === $sold` : `null` n'est l'identité d'aucune carte.
            if sold.as_deref() == Some(card.id.as_str()) {
                card.face_up = false;
            }
        }
        // `withTurnActions(null, null)`.
        one.sold_this_turn = None;
        one.called_this_turn = None;
    }

    taken(TurnStep::ResetTurnActions, seat, after, Revealed::Nothing)
}

/// 8.17, 1.11.1 : l'overtime n'a pas commencé, et les deux derniers tours ont commencé les deux Fixer areas vides.
fn overtime_begins(state: &GameState) -> bool {
    !state.overtime && state.empty_fixer_turns >= OVERTIME_AFTER
}

/// 8.17 : l'overtime commence ; 1.11.2 : un joueur qui a déjà sept Gigs ou plus gagne aussitôt (1.13). Les deux ne le
/// peuvent pas ensemble : une partie a douze dés de Gig. `revealed.gigs` porte le compte des deux sièges.
fn begin_overtime(state: &GameState, seat: i64) -> StepTaken {
    let mut after = state.clone();
    // `withOvertime($state->emptyFixerTurns, true)`.
    after.overtime = true;
    let gigs = [state.seats[0].zones.gig.len(), state.seats[1].zones.gig.len()];
    // `foreach ($gigs as $index => $count)` : siège 0 puis siège 1, le dernier gagnant écrit restant.
    for (index, count) in gigs.iter().enumerate() {
        if *count >= WINNING_GIGS {
            after.result = Some(GameResult {
                winner: Some(index as i64),
                cause: GameEnd::Overtime,
            });
        }
    }

    taken(
        TurnStep::BeginOvertime,
        seat,
        after,
        Revealed::GigsBySeat([gigs[0] as i64, gigs[1] as i64]),
    )
}

/// 8.18 : le tour du Rival commence, dans sa Start Phase, aucun pas pris ; les marques « the first time … each turn »
/// partent avec le tour qui finit. Le pas parle du Rival, qui devient le siège actif.
fn begin_turn(state: &GameState, seat: i64) -> StepTaken {
    let rival = 1 - seat;
    let mut after = state.clone();
    after.effects.once_per_turn.clear();
    // `withTurn($state->turn + 1, $rival, Phase::Start)` : le pas de la phase revient à `null`.
    after.turn = state.turn + 1;
    after.active_seat = Some(rival);
    after.phase = Some(Phase::Start);
    after.phase_step = None;

    StepTaken {
        step: ImposedStep::Turn(TurnStep::BeginTurn),
        seat: Some(rival),
        state: after,
        revealed: Revealed::Nothing,
        draws: Vec::new(),
        skipped: Vec::new(),
    }
}
