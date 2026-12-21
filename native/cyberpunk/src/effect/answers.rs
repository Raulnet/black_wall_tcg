//! `Effect\EffectAnswers` — ce que une réponse ACCEPTÉE à une demande d'effet fait (cyberpunk E8/2.12), la jumelle de
//! `Turn\TurnAnswers` : la demande fermée, et la réponse gardée où l'exécuteur la lit ; l'instruction elle-même
//! reprend au pas suivant.
//!
//! Le socle porte trois réponses : `resolve_effect` (l'effet nommé s'ouvre, sa condition de tête lue — la lire est la
//! fiche 3.19), `apply_effect` (une liaison à `{next}.modality`) et `decline_effect` (l'instruction passée over,
//! `next` avancé — ou, pour un « may … instead » demandé avant, la liaison du refus et `next` revenu en arrière).
//! `apply_replacement` est la fiche 3.26, les choix (cibles, option, nombre) la 3.20.

use crate::cards::CardBook;
use crate::fact::Fact;
use crate::referee::NotPorted;
use crate::request::{ActionKind, EffectAsk};
use crate::state::{Binding, GameState, Resolution};

use super::{asked, paths, queue};

/// `EffectAnswers::DECLINED` — l'option de la liaison qu'un « may » refusé écrit à sa modalité.
pub const DECLINED: i64 = 0;

/// `EffectAnswers::consequence()` : l'état après la réponse acceptée — la demande fermée d'abord.
pub fn consequence(
    state: &GameState,
    fact: &Fact,
    ask: Option<&EffectAsk>,
    book: &CardBook,
) -> Result<GameState, NotPorted> {
    let mut state = state.clone();
    state.request = None;
    match fact.option() {
        ActionKind::ResolveEffect => {
            let designation = fact.designates().first().map(String::as_str).unwrap_or("");
            let id = crate::request::designation::index_of("e", designation)
                .ok_or_else(|| NotPorted::new(format!("« {designation} » names no pending effect (10.12).")))?;
            let effect = state
                .effects
                .pending
                .iter()
                .find(|effect| effect.id == id)
                .cloned()
                .ok_or_else(|| NotPorted::new(format!("« {designation} » names no pending effect (10.12).")))?;
            let (opened, _) = queue::open(&state, &effect, book)?;
            Ok(opened)
        }
        ActionKind::ApplyReplacement => Err(NotPorted::new("la réponse `apply_replacement` (fiche 3.26)".to_owned())),
        ActionKind::ApplyEffect | ActionKind::DeclineEffect => {
            let Some(resolution) = state.effects.resolving.clone() else {
                return Err(NotPorted::new(format!(
                    "« {} » answers an instruction: no effect resolves (10.2).",
                    fact.action_id()
                )));
            };
            let Some(ask) = ask else {
                return Err(NotPorted::new(
                    "An answer to an instruction has what it asks about.".to_owned(),
                ));
            };
            let at = ask.at.clone();
            // E8/2.17 : un « may … instead » demandé avant l'instruction qu'il remplace — refusé, celle-là se fait.
            if fact.option() == ActionKind::DeclineEffect && ahead(&state, &resolution, &at, book)? {
                let before = paths::before(&resolution.next).ok_or_else(|| {
                    NotPorted::new(format!("The place \"{}\" has no instruction before.", resolution.next))
                })?;
                let mut done = resolution.done.clone();
                done.push(Binding {
                    at,
                    cards: Vec::new(),
                    dice: Vec::new(),
                    seats: Vec::new(),
                    amount: None,
                    option: Some(DECLINED),
                });
                let resolution = Resolution {
                    effect: resolution.effect.clone(),
                    next: before,
                    done,
                };
                state.effects = queue::queued(&state.effects, state.effects.pending.clone(), Some(resolution));
                return Ok(state);
            }
            let binding = match fact.option() {
                ActionKind::ApplyEffect => Some(empty_binding(&at)),
                // E8/2.23.1 : un siège d'un « each player … may » refuse — l'autre est encore demandé.
                ActionKind::DeclineEffect if at.contains(".by.") => Some(Binding {
                    at,
                    cards: Vec::new(),
                    dice: Vec::new(),
                    seats: Vec::new(),
                    amount: None,
                    option: Some(DECLINED),
                }),
                ActionKind::DeclineEffect => None,
                _ => unreachable!("seules apply_effect et decline_effect passent ici"),
            };
            let next = match &binding {
                None => paths::after(&resolution.next),
                Some(_) => resolution.next.clone(),
            };
            let mut done = resolution.done.clone();
            if let Some(binding) = binding {
                done.push(binding);
            }
            let resolution = Resolution {
                effect: resolution.effect.clone(),
                next,
                done,
            };
            state.effects = queue::queued(&state.effects, state.effects.pending.clone(), Some(resolution));
            Ok(state)
        }
        _ => Err(NotPorted::new(format!(
            "« {} » answers no effect request of the socle (fiches 3.20 et 3.26)",
            fact.action_id()
        ))),
    }
}

/// Une liaison vide à cette place — `new Binding($at)`.
fn empty_binding(at: &str) -> Binding {
    Binding {
        at: at.to_owned(),
        cards: Vec::new(),
        dice: Vec::new(),
        seats: Vec::new(),
        amount: None,
        option: None,
    }
}

/// `EffectAnswers::ahead()` : un « may … instead » demandé AVANT l'instruction qu'il remplace — refusé, c'est
/// celle-là qui se fait.
fn ahead(state: &GameState, resolution: &Resolution, at: &str, book: &CardBook) -> Result<bool, NotPorted> {
    if at != format!("{}.modality", resolution.next) {
        return Ok(false);
    }
    let asked = asked::Asked::of(state, book)?;
    Ok(asked::node_link(asked.node) == Some(crate::cards::ast::Link::Instead)
        && asked::node_modality(asked.node) == Some(crate::cards::ast::Modality::May)
        && paths::before(&resolution.next).is_some())
}
