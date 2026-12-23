//! `Effect\EffectEngine` — le moteur des effets composé par l'arbitre (cyberpunk E8/2.12) : ses pas imposés venir
//! AVANT ceux de la phase (10.11.1) — la file avec rien qui se résout, l'exécuteur avec un effet qui se résout, et
//! `resume_main_phase` une fois plus rien en attente dans une Main Phase sans attaque (la demande que le geste a
//! fermée rouverte), ou `resume_react_step` dans une React Step (9.11).
//!
//! La rencontre d'un déclencheur (`pend()`, `heard()`, `moment()`) est servie depuis la fiche 3.29 ; l'activation
//! (`activate`) est servie depuis la fiche 3.28.

use super::EffectStep;
use crate::cards::CardBook;
use crate::referee::NotPorted;
use crate::referee::{Advanced, ImposedStep, Revealed, StepTaken, Unserved};
use crate::request::{PendingRequest, RequestKind};
use crate::state::{AttackStep, GameState, Phase};

use super::{executor, queue};

/// `EffectEngine::activate()` (fiche 3.28) — E8/2.19, 10.20.6 : la ligne activée `$line` de `$cardId` s'ouvre
/// AUSSIOTÔT, avant les effets que le paiement a pu rendre en attente (11.19.3.1, FAQ A191, A261, A309) : l'effet
/// n'est jamais en attente, il passe droit dans `effects.resolving` à sa première instruction, sa condition de tête
/// lue maintenant ([`queue::open`]), `effects.sequence` rangé à son rang (`Effects::queued(…, $effect->id)`).
/// Rend l'état ouvert ; ce que l'ouverture montre (`Revealed`) est jeté par l'appelant, comme `ActivateAnEffect`
/// qui ne garde que l'état.
pub fn activate(
    mut state: GameState,
    card_id: &str,
    line: i64,
    seat: i64,
    book: &CardBook,
) -> Result<GameState, NotPorted> {
    let effect = super::event::triggered::Triggered::new(book).activated(&state, card_id, line, seat)?;
    state.effects.sequence = effect.id;
    // L'activation n'a pas le hasard de l'arbitre threadé : `Resolving::$chance` nul, comme le PHP.
    let (opened, _) = queue::open(&state, &effect, book, None)?;

    Ok(opened)
}

/// `EffectEngine::next()` : le pas des effets, l'état rendu tel quel ([`Advanced::Rest`]) quand aucun ne s'applique — la phase suit alors.
/// Le hasard de l'arbitre est threadé jusqu'à l'exécuteur et à la file (`Resolving::$chance` du PHP).
pub fn next(
    mut state: GameState,
    book: Option<&CardBook>,
    chance: Option<&crate::chance::Chance>,
) -> Result<Advanced, Unserved> {
    if state.effects.resolving.is_some() {
        let book =
            book.ok_or_else(|| NotPorted::new("la résolution d'un effet lit le CardAst de sa source".to_owned()))?;
        return executor::next(state, book, chance).map(Advanced::Taken);
    }
    if !state.effects.pending.is_empty() {
        let taken = queue::next(&state, book, chance)?;
        return Ok(taken.map_or(Advanced::Rest(state), Advanced::Taken));
    }
    if state.phase != Some(Phase::Main) || state.active_seat.is_none() {
        return Ok(Advanced::Rest(state));
    }
    let seat = state.active_seat.expect("le siège actif vient d'être lu");
    if let Some(attack) = &state.attack {
        // 9.6, 9.17 : l'attaque continue, ou finit, par ses propres pas.
        if attack.step != AttackStep::React {
            return Ok(Advanced::Rest(state));
        }
        state.request = Some(PendingRequest {
            seat: 1 - seat,
            kind: RequestKind::React,
        });
        return Ok(Advanced::Taken(StepTaken {
            step: ImposedStep::Effect(EffectStep::ResumeReactStep),
            seat: Some(1 - seat),
            state,
            revealed: Revealed::Nothing,
            draws: Vec::new(),
            skipped: Vec::new(),
        }));
    }
    if !state.effects.replaced.is_empty() {
        // E11/2.2.2, 9.13 : l'attaque a fini, un perdant de son combat attend encore.
        return Ok(Advanced::Rest(state));
    }
    state.request = Some(PendingRequest {
        seat,
        kind: RequestKind::MainPhase,
    });
    Ok(Advanced::Taken(StepTaken {
        step: ImposedStep::Effect(EffectStep::ResumeMainPhase),
        seat: Some(seat),
        state,
        revealed: Revealed::Nothing,
        draws: Vec::new(),
        skipped: Vec::new(),
    }))
}
