//! `Turn\StartPhaseSteps` : les pas imposés de la Start Phase (8.6), dans l'ordre où 8.6 les prend. Aucun hasard : la
//! pioche prend la carte du SOMMET du deck (l'indice 0 de la liste), dans l'ordre que les mélanges de la mise en place
//! ont laissé ; le « roll in » est la réponse du joueur du tour (fiche 3.4).
//!
//! **L'état seul nomme le pas suivant** (`StartPhaseSteps::next()`, ancre `le-pas-suivant`) : `GameState::$phaseStep`,
//! le dernier pas pris — aucun → `check_seven_gigs`, puis `start_of_turn_effects`, `ready`, `draw` ; après `draw`,
//! personne de demandé → `open_main_phase`.
//!
//! **Le tour 1 est une Start Phase entière** (ADR 0691), à une exception près, 7.7.4 : les deux Legends dépensées par
//! la mise en place ne se redressent pas au premier tour.

use super::restrictions::forbids;
use super::triggering::Triggering;
use super::{TurnStep, active, cards, index, not_ported, taken};
use crate::cards::ast::{Timing, Verb};
use crate::effect::lasting;
use crate::effect::persistent::Question;
use crate::referee::{ImposedStep, Revealed, StepTaken, Unserved};
use crate::state::{
    CardInstance, EffectDuration, GameEnd, GameResult, GameState, PendingRequest, Phase, PhaseStep, Readiness,
    RequestKind,
};

/// 1.10 : sept dés de Gig ou plus au début du tour.
const WINNING_GIGS: usize = 7;

/// `StartPhaseSteps::next()` : le pas suivant, l'état dans sa Start Phase et personne de demandé.
pub(super) fn next(state: GameState) -> Result<StepTaken, Unserved> {
    let seat = active(&state);

    match state.phase_step {
        None => Ok(check_seven_gigs(state, seat)),
        // 8.6.2 : les effets « until your next turn » qui finissent, puis les lignes « At the start of your turn ».
        Some(PhaseStep::CheckSevenGigs) => start_of_turn_effects(state, seat),
        Some(PhaseStep::StartOfTurnEffects) => ready(state, seat),
        Some(PhaseStep::Ready) => Ok(draw(state, seat)),
        Some(PhaseStep::Draw) => Ok(open_main_phase(state, seat)),
        // En PHP, un `LogicException` : « The step `…` is not one of the Start Phase (8.6). » Le contrat d'état ne le
        // refuse pas, aucune partie ne l'écrit : rien à comparer, donc rien de servi.
        Some(other) => Err(not_ported(&format!(
            "un pas `{other:?}` dans la Start Phase, que le PHP refuse en levant"
        ))),
    }
}

/// 1.11.1 : le tour commence — les deux Fixer areas vides, un tour de plus d'affilée, sinon aucun ; 8.6.1, 1.10.1 :
/// sept Gigs ou plus dans le Gig area du joueur du tour gagnent, avant toute autre chose de la phase.
fn check_seven_gigs(mut state: GameState, seat: i64) -> StepTaken {
    let empty = state.seats.iter().all(|one| one.zones.fixer.is_empty());
    // `withOvertime($empty ? $state->emptyFixerTurns + 1 : 0, $state->overtime)` : l'overtime ne change pas ici.
    state.empty_fixer_turns = if empty { state.empty_fixer_turns + 1 } else { 0 };
    let gigs = state.seats[index(seat)].zones.gig.len();
    if gigs >= WINNING_GIGS {
        state.result = Some(GameResult {
            winner: Some(seat),
            cause: GameEnd::SevenGigs,
        });
    }

    taken(TurnStep::CheckSevenGigs, seat, state, Revealed::Gigs(gigs as i64))
}

/// 8.6.2.1 (E8/2.15) : les effets qui durent « until your next turn » finissent, ceux du joueur du tour commencés
/// avant ce tour (`Lasting::ended`, servis `expired` seulement quand l'un a fini) ; puis 8.6.2.2 (E8/2.18) : les
/// lignes « At the start of your turn » des pièces en jeu du joueur du tour deviennent en attente
/// (`Triggering::moment`), résolues avant `ready` (10.11.1) — les effets d'abord, par l'arbitre.
fn start_of_turn_effects(state: GameState, seat: i64) -> Result<StepTaken, Unserved> {
    let (after, ended) = lasting::ended(state, EffectDuration::UntilYourNextTurn, seat);
    let book =
        cards().ok_or_else(|| not_ported("le pas imposé `start_of_turn_effects` lit le CardAst des cartes en jeu"))?;
    let reached = Triggering::new(book)
        .moment(after, Timing::StartOfYourTurn, seat)
        .map_err(Unserved::from)?;
    let mut after = reached.state;
    after.phase_step = Some(PhaseStep::StartOfTurnEffects);
    let revealed = if ended.is_empty() {
        Revealed::Nothing
    } else {
        Revealed::Expired(ended)
    };

    Ok(StepTaken {
        step: ImposedStep::Turn(TurnStep::StartOfTurnEffects),
        seat: Some(seat),
        state: after,
        revealed,
        draws: Vec::new(),
        skipped: reached.skipped,
    })
}

/// 8.6.3 : chaque carte dépensée du Legends area, du terrain et de l'Eddies area du joueur du tour redressée — sauf
/// les Legends au tour 1 (7.7.4) et sauf une carte qu'un effet dit « can't ready » (Memory Relapse, Pacifica
/// Netrunner), qui reste dépensée et que `revealed.kept` nomme, dans l'ordre des zones puis de la zone.
///
/// Chaque carte dépensée est demandée à [`forbids`](super::restrictions::forbids) — l'interdiction lue par le
/// lecteur des restrictions (fiche 3.27), ligne persistante comprise. L'interdiction est lue
/// sur l'état AVANT le pas, comme en PHP (`$state`) : toutes les réponses d'abord, les cartes redressées ensuite.
fn ready(mut state: GameState, seat: i64) -> Result<StepTaken, Unserved> {
    let legends_ready = state.turn != 1;
    let zones = &state.seats[index(seat)].zones;
    let legends = legends_ready.then_some(&zones.legends).into_iter().flatten();
    let question = Question::of(&state, super::play_rules::book()?);
    let mut kept = Vec::new();
    for card in legends
        .chain(&zones.field)
        .chain(&zones.eddies)
        .filter(|card| spent(card))
    {
        if forbids(&question, Verb::Ready, &card.id, seat, None)?.is_some() {
            kept.push(card.id.clone());
        }
    }

    let zones = &mut state.seats[index(seat)].zones;
    let legends = legends_ready.then_some(&mut zones.legends).into_iter().flatten();
    for card in legends.chain(&mut zones.field).chain(&mut zones.eddies) {
        if spent(card) && !kept.contains(&card.id) {
            card.state = Some(Readiness::Ready);
        }
    }
    let revealed = if kept.is_empty() {
        Revealed::Nothing
    } else {
        Revealed::Kept(kept)
    };

    Ok(taken(TurnStep::Ready, seat, state, revealed))
}

fn spent(card: &CardInstance) -> bool {
    card.state == Some(Readiness::Spent)
}

/// 8.6.4 : la carte du sommet du deck dans la main (à la fin de la liste de la main) ; 8.6.4.1, 1.14 : un deck vide, le
/// joueur du tour perd aussitôt (1.17) et rien n'est demandé. 8.6.5.1 : un Gig resté dans le Fixer area, le joueur du
/// tour est demandé d'en rouler un (`roll_in`, fiche 3.4).
fn draw(mut state: GameState, seat: i64) -> StepTaken {
    let zones = &mut state.seats[index(seat)].zones;
    if zones.deck.is_empty() {
        state.result = Some(GameResult {
            winner: Some(1 - seat),
            cause: GameEnd::EmptyDeck,
        });

        return taken(TurnStep::Draw, seat, state, Revealed::Nothing);
    }
    let top = zones.deck.remove(0);
    zones.hand.push(top);
    if !zones.fixer.is_empty() {
        state.request = Some(PendingRequest {
            seat,
            kind: RequestKind::RollIn,
        });
    }

    taken(TurnStep::Draw, seat, state, Revealed::Nothing)
}

/// 8.8 : la Main Phase commence et sa demande est ouverte. `withTurn($state->turn, $seat, Phase::Main)` remet le pas de
/// la phase à `null`.
fn open_main_phase(mut state: GameState, seat: i64) -> StepTaken {
    state.active_seat = Some(seat);
    state.phase = Some(Phase::Main);
    state.phase_step = None;
    state.request = Some(PendingRequest {
        seat,
        kind: RequestKind::MainPhase,
    });

    StepTaken {
        step: ImposedStep::Turn(TurnStep::OpenMainPhase),
        seat: Some(seat),
        state,
        revealed: Revealed::Nothing,
        draws: Vec::new(),
        skipped: Vec::new(),
    }
}
