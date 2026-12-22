//! `Effect\EffectQueue` — la file des effets en attente (cyberpunk E8/2.12, 10.11 à 10.14) : rien ne se résout,
//! quel effet en attente s'ouvre ensuite.
//!
//! **Le joueur du tour résout tous ses effets en attente avant son Rival** (10.13) : le siège servi est le joueur du
//! tour tant qu'il en a un en attente, sinon le Rival. **Un seul effet en attente s'ouvre à la fois** ; deux ou plus
//! demandent au siège `order_effects` (10.12, FAQ A19, A20), dont la réponse ouvre celui qu'elle nomme
//! (`EffectAnswers`). **Le siège qui résout finit les siens d'abord, les nouveaux compris** (10.14.1) : ouvrir un
//! effet écrit son contrôleur dans `effects.resolver`, servi avant le joueur du tour tant qu'il en a un en attente ;
//! l'exécuteur l'efface quand plus rien n'est en attente.
//!
//! **L'ouverture lit la condition de tête** (`Ability::$condition`, 10.16.1.1 : lue à la résolution, pas au
//! déclenchement) : fausse, l'effet se résout sans rien faire, sa prochaine place passée à la dernière instruction
//! ([`paths::end`]) — pour un effet qu'un déclencheur créé apporte, la sienne, SAUF une déjà lue à la création
//! (`checkedAt: resolution`, ADR 0544, [`head_condition`]). Les conditions sont portées par la fiche 3.19
//! ([`condition`]), les formes qui demandent la mécanique des cibles et des comptes servies depuis la fiche 3.20,
//! les verbes depuis les fiches 3.21 à 3.23, les événements entendus depuis la 3.29 et les effets persistants
//! depuis la 3.25 ; l'exécution des instructions est celle de [`executor`](super::executor).

use super::EffectStep;
use crate::cards::CardBook;
use crate::referee::NotPorted;
use crate::referee::{ImposedStep, Revealed, StepTaken};
use crate::request::{PendingRequest, RequestKind};
use crate::state::{EffectInstance, Effects, GameState, Resolution};

use super::{ability, asked, condition, paths};

/// `EffectQueue::served()` : le siège dont les effets en attente passent — le résolveur tant qu'il en a un (10.14.1),
/// sinon le joueur du tour tant qu'il en a un (10.13), sinon son Rival.
fn served(state: &GameState, pending: &[EffectInstance]) -> i64 {
    if let Some(resolver) = state.effects.resolver
        && pending.iter().any(|effect| effect.controller == resolver)
    {
        return resolver;
    }
    let turn = state.active_seat.unwrap_or(pending[0].controller);
    if pending.iter().any(|effect| effect.controller == turn) {
        turn
    } else {
        1 - turn
    }
}

/// `EffectQueue::of()` : les effets en attente d'un siège, dans leur ordre d'arrivée.
fn of(pending: &[EffectInstance], seat: i64) -> Vec<&EffectInstance> {
    pending.iter().filter(|effect| effect.controller == seat).collect()
}

/// `Effects::queued()` : la file réécrite, le reste conservé.
pub fn queued(effects: &Effects, pending: Vec<EffectInstance>, resolving: Option<Resolution>) -> Effects {
    Effects {
        pending,
        resolving,
        ..effects.clone()
    }
}

/// `Effects::resolvedBy()` : le siège qui résout réécrit, le reste conservé.
pub fn resolved_by(effects: &Effects, seat: Option<i64>) -> Effects {
    Effects {
        resolver: seat,
        ..effects.clone()
    }
}

/// `Effects::queued()` avec le rang de la séquence réécrit (`Effects::queued($pending, $resolving, $sequence)`).
pub fn queued_with_sequence(
    effects: &Effects,
    pending: Vec<EffectInstance>,
    resolving: Option<Resolution>,
    sequence: i64,
) -> Effects {
    Effects {
        sequence,
        pending,
        resolving,
        ..effects.clone()
    }
}

/// `Effects::replacing()` (E8/2.21, 10.25) : `$replacement` résout à la place de l'effet qui se résout, qui
/// attend dans `suspended` — ou, avec `None`, l'effet suspendu se résout de nouveau.
pub fn replacing(effects: &Effects, replacement: Option<Resolution>) -> Effects {
    Effects {
        resolving: replacement.clone().or_else(|| effects.suspended.clone()),
        suspended: if replacement.is_some() {
            effects.resolving.clone()
        } else {
            None
        },
        ..effects.clone()
    }
}

/// `EffectQueue::next()` : le pas de la file — `None` quand rien n'est en attente. Deux effets du siège servi ou
/// plus demandent `order_effects` ; un seul s'ouvre. Le hasard de l'arbitre est threadé jusqu'à
/// l'ouverture (`Resolving::$chance` du PHP).
pub fn next(
    state: &GameState,
    book: Option<&CardBook>,
    chance: Option<&crate::chance::Chance>,
) -> Result<Option<StepTaken>, NotPorted> {
    let pending = &state.effects.pending;
    if pending.is_empty() {
        return Ok(None);
    }
    let seat = served(state, pending);
    let own = of(pending, seat);
    if own.len() >= 2 {
        let mut state = state.clone();
        state.request = Some(PendingRequest {
            seat,
            kind: RequestKind::OrderEffects,
        });
        return Ok(Some(StepTaken {
            step: ImposedStep::Effect(EffectStep::AskEffectOrder),
            seat: Some(seat),
            state,
            revealed: Revealed::EffectOrder {
                effects: own.iter().map(|effect| effect.id).collect(),
            },
            draws: Vec::new(),
            skipped: Vec::new(),
        }));
    }
    let book = book
        .ok_or_else(|| NotPorted::new("l'ouverture d'un effet en attente lit le CardAst de sa source".to_owned()))?;
    let (opened, revealed) = open(state, own[0], book, chance)?;
    Ok(Some(StepTaken {
        step: ImposedStep::Effect(EffectStep::OpenEffect),
        seat: Some(seat),
        state: opened,
        revealed,
        draws: Vec::new(),
        skipped: Vec::new(),
    }))
}

/// `EffectQueue::open()` : l'effet en attente se résout — hors de `effects.pending`, dans `effects.resolving` à sa
/// première instruction, sa condition de tête lue maintenant. Rend l'état et ce que le pas montre.
pub fn open(
    state: &GameState,
    effect: &EffectInstance,
    book: &CardBook,
    chance: Option<&crate::chance::Chance>,
) -> Result<(GameState, Revealed), NotPorted> {
    let pending: Vec<EffectInstance> = state
        .effects
        .pending
        .iter()
        .filter(|one| one.id != effect.id)
        .cloned()
        .collect();
    let first = paths::first(effect);
    let resolution = Resolution {
        effect: effect.clone(),
        next: first.clone(),
        done: Vec::new(),
    };
    // 10.14.1 : son siège résout maintenant.
    let effects = resolved_by(
        &queued(&state.effects, pending, Some(resolution)),
        Some(effect.controller),
    );
    let mut state = state.clone();
    state.effects = effects;

    // La condition de tête, lue maintenant (10.16.1.1) — portée par la fiche 3.19 : fausse, l'effet se résout
    // sans rien faire, sa prochaine place passée à la dernière instruction (`Paths::end`).
    let line = ability::line(book, &effect.source.card, effect.line, effect.id)?;
    let ability = line.ability.as_ref().ok_or_else(|| {
        NotPorted::new(format!(
            "The card {} has no ability at line {}: effect {} cannot resolve it.",
            effect.source.card, effect.line, effect.id
        ))
    })?;
    let mut holds = None;
    if let Some(node) = head_condition(ability, effect)? {
        let verdict = {
            let context = condition::Resolving {
                state: &state,
                book,
                effect,
                ability,
                line_index: effect.line,
                line_bearer: line.bearer.is_some(),
                next: &first,
                done: &[],
                chance,
            };
            condition::holds(&context, node)?
        };
        holds = Some(verdict);
        if !verdict {
            let end = paths::end(ability, &first)
                .ok_or_else(|| NotPorted::new(format!("The place \"{first}\" names no list of the ability.")))?;
            state = super::executor::moved(&state, effect, end, Vec::new());
        }
    }

    Ok((
        state,
        Revealed::OpenEffect {
            effect: effect.id,
            card: effect.source.id.clone(),
            printed: effect.source.card.clone(),
            line: effect.line,
            condition: holds,
        },
    ))
}

/// `EffectQueue::condition()` : la condition lue à l'ouverture — la condition de tête de la ligne (10.16.1.1) ;
/// pour un effet qu'un déclencheur créé apporte (son `node`), la sienne, SAUF une déjà lue à la création du
/// déclencheur (`checkedAt: resolution`, ADR 0544), qui renvoie à la condition de tête — comme le PHP.
/// `None` quand aucune ne se lit : l'ouverture ne bouge alors pas `next`.
fn head_condition<'a>(
    ability: &'a crate::cards::ast::Ability,
    effect: &EffectInstance,
) -> Result<Option<&'a crate::cards::ast::ConditionNode>, NotPorted> {
    let Some(node_path) = &effect.node else {
        return Ok(ability.condition.as_ref());
    };
    let condition = paths::node(ability, node_path).and_then(asked::node_condition);
    match condition {
        None => Ok(ability.condition.as_ref()),
        Some(crate::cards::ast::ConditionNode::Condition(condition)) if condition.checked_at.is_some() => {
            Ok(ability.condition.as_ref())
        }
        Some(condition) => Ok(Some(condition)),
    }
}
