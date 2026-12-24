//! `Effect\EffectAnswers` — ce que une réponse ACCEPTÉE à une demande d'effet fait (cyberpunk E8/2.12), la jumelle de
//! `Turn\TurnAnswers` : la demande fermée, et la réponse gardée où l'exécuteur la lit ; l'instruction elle-même
//! reprend au pas suivant.
//!
//! Le socle porte `resolve_effect` (l'effet nommé s'ouvre, sa condition de tête lue — 3.19), `apply_effect` (une
//! liaison à `{next}.modality`) et `decline_effect` (l'instruction passée over, `next` avancé — ou, pour un
//! « may … instead » demandé avant, la liaison du refus et `next` revenu en arrière). La fiche 3.20 porte les
//! choix : `choose_targets` (une liaison au rôle, les cartes, les dés et les zones de Gig choisis),
//! `choose_no_target` (une liaison VIDE au rôle — le choix fait, de rien, pour ne pas être redemandé, 10.31.1),
//! `choose_option` (l'option à `EffectAsk::$at`, un type de carte par son rang) et `choose_number` (le montant à
//! `{next}.amount`, jamais négatif : `n-1` est le nombre 1 et la direction « decrease », `option: 1`).
//! `apply_replacement` est servi depuis la fiche 3.26 ([`super::replacement::order::chosen`]).

use crate::cards::CardBook;
use crate::fact::Fact;
use crate::referee::Guard;
use crate::request::{ActionKind, EffectAsk};
use crate::state::{Binding, GameState, Resolution};

use super::{asked, paths, queue};

/// `EffectAnswers::DECLINED` — l'option de la liaison qu'un « may » refusé écrit à sa modalité.
pub const DECLINED: i64 = 0;

/// `EffectAnswers::consequence()` : l'état après la réponse acceptée — la demande fermée d'abord.
pub fn consequence(
    mut state: GameState,
    fact: &Fact,
    ask: Option<&EffectAsk>,
    book: &CardBook,
) -> Result<GameState, Guard> {
    state.request = None;
    match fact.option() {
        ActionKind::ResolveEffect => {
            let designation = fact.designates().first().map(String::as_str).unwrap_or("");
            let id = crate::request::designation::index_of("e", designation).ok_or_else(|| {
                Guard::invalid(
                    "unknown_pending_effect",
                    format!("« {designation} » names no pending effect (10.12)."),
                )
            })?;
            let effect = state
                .effects
                .pending
                .iter()
                .find(|effect| effect.id == id)
                .cloned()
                .ok_or_else(|| {
                    Guard::invalid(
                        "unknown_pending_effect",
                        format!("« {designation} » names no pending effect (10.12)."),
                    )
                })?;
            // La réponse à une demande d'effet n'a pas le hasard de l'arbitre threadé (`Resolving::$chance`
            // nul, comme le PHP).
            let (opened, _) = queue::open(state, &effect, book, None)?;
            Ok(opened)
        }
        ActionKind::ApplyReplacement => {
            // `EffectAnswers::consequence()` sur `apply_replacement` `r{i}` (10.28.1, E8/2.23.4) : la marque
            // nommée par sa place dans `effects.replaced` est gardée, les autres non décidées de la même
            // action retirées (`ReplacementOrder::chosen()`, fiche 3.26).
            let designation = fact.designates().first().map(String::as_str).unwrap_or("");
            let index = crate::request::designation::index_of("r", designation).ok_or_else(|| {
                Guard::invalid(
                    "unknown_replacement",
                    format!("« {} » names no replacement (10.28.1).", fact.action_id()),
                )
            })?;
            let after = super::replacement::order::chosen(state, index as usize)?;
            Ok(after)
        }
        ActionKind::ApplyEffect | ActionKind::DeclineEffect => {
            let Some(resolution) = state.effects.resolving.clone() else {
                return Err(Guard::invalid(
                    "no_effect_resolves",
                    format!(
                        "« {} » answers an instruction: no effect resolves (10.2).",
                        fact.action_id()
                    ),
                ));
            };
            let Some(ask) = ask else {
                return Err(Guard::invalid(
                    "answer_without_ask",
                    "An answer to an instruction has what it asks about.",
                ));
            };
            let at = ask.at.clone();
            // E8/2.17 : un « may … instead » demandé avant l'instruction qu'il remplace — refusé, celle-là se fait.
            if fact.option() == ActionKind::DeclineEffect && ahead(&state, &resolution, &at, book)? {
                let before = paths::before(&resolution.next).ok_or_else(|| {
                    Guard::invalid(
                        "no_instruction_before",
                        format!("The place \"{}\" has no instruction before.", resolution.next),
                    )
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
                state.effects.resolving = Some(resolution);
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
            state.effects.resolving = Some(resolution);
            Ok(state)
        }
        // Fiche 3.20 : les choix — une liaison au rôle (éventuellement vide pour `choose_no_target`, 10.31.1),
        // à l'option ou au montant ; `next` ne bouge pas, la liaison empêchant de redemander.
        ActionKind::ChooseNoTarget
        | ActionKind::ChooseTargets
        | ActionKind::ChooseOption
        | ActionKind::ChooseNumber => {
            let Some(resolution) = state.effects.resolving.clone() else {
                return Err(Guard::invalid(
                    "no_effect_resolves",
                    format!(
                        "« {} » answers an instruction: no effect resolves (10.2).",
                        fact.action_id()
                    ),
                ));
            };
            let Some(ask) = ask else {
                return Err(Guard::invalid(
                    "answer_without_ask",
                    "An answer to an instruction has what it asks about.",
                ));
            };
            let at = ask.at.clone();
            let binding = match fact.option() {
                ActionKind::ChooseNoTarget => empty_binding(&at),
                ActionKind::ChooseTargets => chosen_binding(&at, fact.designates()),
                ActionKind::ChooseOption => {
                    let designation = fact.designates().first().map(String::as_str).unwrap_or("");
                    Binding {
                        option: Some(option_index(designation)?),
                        ..empty_binding(&at)
                    }
                }
                ActionKind::ChooseNumber => {
                    let designation = fact.designates().first().map(String::as_str).unwrap_or("");
                    number_binding(&at, designation)?
                }
                _ => unreachable!("seuls les choix passent ici"),
            };
            let mut done = resolution.done.clone();
            done.push(binding);
            let resolution = Resolution {
                effect: resolution.effect.clone(),
                next: resolution.next.clone(),
                done,
            };
            state.effects.resolving = Some(resolution);
            Ok(state)
        }
        _ => Err(Guard::invalid(
            "not_an_effect_answer",
            format!("« {} » answers no effect request of the socle", fact.action_id()),
        )),
    }
}

/// `EffectAnswers::chosen()` : la liaison d'un `choose_targets` — chaque désignation est un dé (`s0-d6`), une
/// zone de Gig (`s1-gig`, par son siège) ou une carte.
fn chosen_binding(at: &str, designates: &[String]) -> Binding {
    let mut cards = Vec::new();
    let mut dice = Vec::new();
    let mut seats = Vec::new();
    for designation in designates {
        if let Some(die) = crate::request::designation::die_of(designation) {
            dice.push(die);
        } else if let Some(seat) = crate::request::designation::gig_area_of(designation) {
            seats.push(seat);
        } else {
            cards.push(designation.clone());
        }
    }
    Binding {
        at: at.to_owned(),
        cards,
        dice,
        seats,
        amount: None,
        option: None,
    }
}

/// `EffectAnswers::option()` : le rang d'une option `o{i}`, ou d'un type de carte par son rang dans
/// `CardType::cases()` du PHP — Legend, Unit, Gear, Program. Le PHP lève pour une désignation qui ne nomme
/// aucune option ; ici, une garde.
fn option_index(designation: &str) -> Result<i64, Guard> {
    if let Some(index) = crate::request::designation::index_of("o", designation) {
        return Ok(index);
    }
    for (rank, name) in ["legend", "unit", "gear", "program"].iter().enumerate() {
        if *name == designation {
            return Ok(rank as i64);
        }
    }
    Err(Guard::invalid(
        "unknown_option",
        format!("« {designation} » names no option (10.31)."),
    ))
}

/// `EffectAnswers::number()` : le montant d'un `choose_number` — jamais négatif (10.31.3) : `n-1` est le
/// nombre 1 et la direction « decrease », écrite `option: 1` (`Adjustment::DECREASE`).
fn number_binding(at: &str, designation: &str) -> Result<Binding, Guard> {
    let number = crate::request::designation::index_of("n", designation)
        .ok_or_else(|| Guard::invalid("unknown_number", format!("« {designation} » names no number.")))?;
    // `abs()` du PHP : sur le minimum entier il rend un flottant que le typage strict refuse — lever plutôt
    // que paniquer (review 3.20, nit ; inatteignable, `ListedRules` refuse la désignation avant).
    let amount = number.checked_abs().ok_or_else(|| {
        Guard::invalid(
            "number_too_large",
            format!("« {designation} » names a number too large."),
        )
    })?;
    Ok(Binding {
        at: at.to_owned(),
        cards: Vec::new(),
        dice: Vec::new(),
        seats: Vec::new(),
        amount: Some(amount),
        option: (number < 0).then_some(super::gig_values::adjustment::DECREASE),
    })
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
fn ahead(state: &GameState, resolution: &Resolution, at: &str, book: &CardBook) -> Result<bool, Guard> {
    if at != format!("{}.modality", resolution.next) {
        return Ok(false);
    }
    let asked = asked::Asked::of(state, book)?;
    Ok(asked::node_link(asked.node) == Some(crate::cards::ast::Link::Instead)
        && asked::node_modality(asked.node) == Some(crate::cards::ast::Modality::May)
        && paths::before(&resolution.next).is_some())
}
