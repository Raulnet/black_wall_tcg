//! `Effect\Executor` — l'exécuteur (cyberpunk E8/2.12, 10.1 à 10.10) : l'effet qui se résout
//! (`effects.resolving`), une instruction par pas, **dans l'ordre où elles apparaissent** (10.2), `next` la place de
//! celle à faire.
//!
//! **Ce que le socle sert, et ce qui reste « non porté ».** L'arbre de décision du PHP est reproduit dans le même
//! ordre, et chaque branche que le socle ne porte pas rend `NotPorted` en nommant la fiche qui la portera :
//!
//! | Branche du PHP | Ici |
//! |---|---|
//! | une option finie (`Paths::onward()`) | servie : la marche dans le CardAst |
//! | plus d'instruction (`finish_effect`) | servie, sauf une ligne de remplacement (3.26) et un Program tenu dont un effet à durée nomme la carte (3.21) |
//! | un « may … instead » demandé avant (`ahead()`) | non porté : sa condition (3.19) et son offre (3.20) |
//! | des effets donnés (`GivenEffects`) | non porté : le verbe `give` (3.21 à 3.24) |
//! | une instruction passée (`passed()`) | servie quand sa cause se lit sans évaluer de condition ; sinon non porté (3.19) |
//! | l'Unit qu'un « the next time » attend (`awaited()`) | non porté : les cibles (3.20) |
//! | un choix, un déclencheur créé, un nœud non lu | non porté : 3.20, 3.25 et 3.29 |
//! | une instruction d'une ligne de remplacement | non porté : 3.26 |
//! | un « may » sans réponse (`asked()` → `optional_effect`) | servi quand l'offre se lit sans les cibles (3.20) ; sinon non porté |
//! | une cible, une option, un nombre à demander | non porté : 3.20 |
//! | le verbe de l'instruction (`Handlers`) | non porté : 3.21 à 3.24 |

use super::EffectStep;
use crate::cards::CardBook;
use crate::cards::ast::{Ability, LineGenre, Modality, Node};
use crate::referee::NotPorted;
use crate::referee::{ImposedStep, Revealed, RevealedProgram, StepTaken};
use crate::state::{Binding, EffectInstance, GameState, Resolution};

use super::{ability, asked, paths, queue};

/// `Resolving::moved()` : l'état avec l'effet qui se résout avancé — `next` la place de la prochaine instruction,
/// `$binding` ajouté à ce qu'il a fait.
pub fn moved(state: &GameState, effect: &EffectInstance, next: String, done: Vec<Binding>) -> GameState {
    let mut state = state.clone();
    let resolution = Resolution {
        effect: effect.clone(),
        next,
        done,
    };
    state.effects = queue::queued(&state.effects, state.effects.pending.clone(), Some(resolution));
    state
}

/// La liaison écrite à cette place — dans ce que l'effet a fait, puis dans ce qu'il a reçu (`Resolving::bound()`).
fn bound<'a>(resolution: &'a Resolution, at: &str) -> Option<&'a Binding> {
    resolution
        .done
        .iter()
        .chain(resolution.effect.bound.iter())
        .find(|binding| binding.at == at)
}

/// `Executor::next()` : le pas de l'effet qui se résout.
pub fn next(state: GameState, book: &CardBook) -> Result<StepTaken, NotPorted> {
    let Some(resolution) = state.effects.resolving.clone() else {
        return Err(NotPorted::new("No effect resolves (10.2).".to_owned()));
    };
    let effect = resolution.effect.clone();
    let line = ability::line(book, &effect.source.card, effect.line, effect.id)?;
    let ability = line.ability.as_ref().ok_or_else(|| {
        NotPorted::new(format!(
            "The card {} has no ability at line {}: effect {} cannot resolve it.",
            effect.source.card, effect.line, effect.id
        ))
    })?;
    // Une ligne de remplacement se résout par la mécanique des remplacements (10.24 à 10.29).
    if line.genre == LineGenre::Replacement {
        return Err(NotPorted::new(
            "la résolution d'une ligne de remplacement (fiche 3.26)".to_owned(),
        ));
    }

    let at = resolution.next.clone();
    let node = paths::node(ability, &at);
    if node.is_none() {
        // 10.31 : une option finie — on va à la suite, et on relit depuis là.
        let onward = paths::onward(ability, &at)
            .ok_or_else(|| NotPorted::new(format!("The place \"{at}\" names no node of the ability.")))?;
        if onward != at {
            return next(moved(&state, &effect, onward, resolution.done.clone()), book);
        }
        return finish(&state, &resolution);
    }
    let node = node.expect("un nœud à la place lue");

    // E8/2.17 : un « may … instead » se demande AVANT l'instruction qu'il remplace.
    let following_at = paths::after(&at);
    if let Some(following) = paths::node(ability, &following_at)
        && instead_may(following)
        && bound(&resolution, &format!("{following_at}.modality")).is_none()
    {
        return Err(match asked::node_condition(following) {
            Some(_) => NotPorted::new(
                "la condition du « may … instead » qui suit, lue avant l'instruction qu'il remplace (fiche 3.19)"
                    .to_owned(),
            ),
            None => NotPorted::new(
                "l'offre du « may … instead » demandé avant l'instruction qu'il remplace (fiche 3.20)".to_owned(),
            ),
        });
    }

    // E8/2.23.2 : « Give a friendly Unit these effects ».
    if paths::given_effects(node) {
        return Err(NotPorted::new(
            "des effets donnés par « Give a friendly Unit these effects » (fiches 3.21 à 3.24)".to_owned(),
        ));
    }

    // Une instruction passée over — sa cause lue sans évaluer de condition.
    if let Some(why) = passed(&resolution, ability, node, &at)? {
        let after = paths::after(&at);
        let state = moved(&state, &effect, after, resolution.done.clone());
        return Ok(taken(
            state,
            &effect,
            Revealed::PassedInstruction {
                effect: effect.id,
                at: at.clone(),
                passed: why,
            },
        ));
    }

    match node {
        // E8/2.23.3 : l'Unit qu'un « the next time … » attend se choisit d'abord (FAQ A42, A237).
        Node::Delayed(_) => Err(NotPorted::new(
            "un déclencheur créé par un effet, ou l'Unit qu'il attend (fiches 3.20, 3.25 et 3.29)".to_owned(),
        )),
        Node::Choice(_) => Err(NotPorted::new(
            "un choix d'effets et son option (fiche 3.20)".to_owned(),
        )),
        Node::Unparsed(_) => Err(NotPorted::new(format!(
            "« {} » is no choice nor created trigger.",
            asked::node_text(node)
        ))),
        Node::Instruction(_) => asked_or_verb(state, resolution, node, &at, book),
    }
}

/// La forme « may … instead » : le nœud qui suit est une instruction `instead` optionnelle.
fn instead_may(node: &Node) -> bool {
    asked::node_link(node) == Some(crate::cards::ast::Link::Instead)
        && asked::node_modality(node) == Some(Modality::May)
        && matches!(node, Node::Instruction(_))
}

/// `Executor::taken()` d'une instruction passée over : le pas `resolve_instruction`, ce qu'il montre.
fn taken(state: GameState, effect: &EffectInstance, revealed: Revealed) -> StepTaken {
    StepTaken {
        step: ImposedStep::Effect(EffectStep::ResolveInstruction),
        seat: Some(effect.controller),
        state,
        revealed,
        draws: Vec::new(),
    }
}

/// `Executor::passed()` : pourquoi l'instruction est passée over, `None` quand elle ne l'est pas. Une cause qui
/// demande d'évaluer une condition rend « non porté » en nommant la fiche 3.19.
fn passed(
    resolution: &Resolution,
    ability: &Ability,
    node: &Node,
    at: &str,
) -> Result<Option<&'static str>, NotPorted> {
    let declined =
        |place: &str| bound(resolution, &format!("{place}.modality")).and_then(|binding| binding.option) == Some(0);
    let before = paths::before(at);
    let did = before
        .as_deref()
        .is_some_and(|before| bound(resolution, before).is_some());
    // E8/2.23.1 : « If it's …, add it … Otherwise » — la condition de la précédente fait foi.
    if asked::node_link(node) == Some(crate::cards::ast::Link::Otherwise)
        && let Some(before) = &before
        && let Some(previous) = paths::node(ability, before)
        && asked::node_condition(previous).is_some()
    {
        return Err(NotPorted::new(
            "la condition de l'instruction précédente, lue pour un « otherwise » (fiche 3.19)".to_owned(),
        ));
    }

    if declined(at) {
        return Ok(Some("declined"));
    }
    if asked::node_link(node) == Some(crate::cards::ast::Link::IfYouDo) && !did {
        return Ok(Some("if_you_do"));
    }
    if asked::node_link(node) == Some(crate::cards::ast::Link::Otherwise) && did {
        return Ok(Some("otherwise"));
    }
    // L'instruction suivie d'un « instead » : les neuf nœuds `instead` du corpus portent une condition — la
    // lire est la fiche 3.19, et le PHP lit cette condition AVANT de savoir si le « instead » a été refusé
    // (`holds()` premier dans son `&&`). La cause « instead » n'est donc servie nulle part à ce palier.
    let following_at = paths::after(at);
    if let Some(following) = paths::node(ability, &following_at)
        && asked::node_link(following) == Some(crate::cards::ast::Link::Instead)
    {
        return Err(NotPorted::new(
            "la condition de l'instruction « instead » qui suit (fiche 3.19)".to_owned(),
        ));
    }
    // Sa propre condition, lue maintenant (10.3.3) — la lire est la fiche 3.19.
    if asked::node_condition(node).is_some() {
        return Err(NotPorted::new("la condition de l'instruction (fiche 3.19)".to_owned()));
    }
    Ok(None)
}

/// `Executor::finish()` : plus d'instruction — l'effet cesse de se résoudre (10.11.3, 10.2.5).
fn finish(state: &GameState, resolution: &Resolution) -> Result<StepTaken, NotPorted> {
    let effect = &resolution.effect;
    let (finished, program) = held_finished(state, resolution)?;
    Ok(StepTaken {
        step: ImposedStep::Effect(EffectStep::FinishEffect),
        seat: Some(effect.controller),
        state: finished,
        revealed: Revealed::FinishEffect {
            effect: effect.id,
            card: effect.source.id.clone(),
            printed: effect.source.card.clone(),
            program,
        },
        draws: Vec::new(),
    })
}

/// `Held::finished()` : l'effet cesse de se résoudre ; plus personne ne résout quand rien n'est en attente
/// (10.14.1) ; un Program tenu par aucune zone et par aucun autre effet entre au trash de son propriétaire (4.14.2),
/// ou sous son deck quand un « Bottom-deck it after you play it » le nomme — le lire est la fiche 3.21.
fn held_finished(
    state: &GameState,
    resolution: &Resolution,
) -> Result<(GameState, Option<RevealedProgram>), NotPorted> {
    let before = crate::invariants::held_cards(state);
    // E8/2.23.1 : la mémoire d'un Program — ce que l'effet qui finit a lié est donné aux effets en attente de la
    // même carte, chaque place préfixée par sa ligne.
    let pending = remembered(state, resolution);
    let mut effects = queue::queued(&state.effects, pending, None);
    if effects.pending.is_empty() {
        effects = queue::resolved_by(&effects, None);
    }
    let mut state = state.clone();
    state.effects = effects;
    let after = crate::invariants::held_cards(&state);

    // Le PHP parcourt `array_diff_key($before, $after)` et rend au premier : une seule carte peut être tenue par
    // l'effet qui finit.
    if let Some(card) = before.iter().find(|card| !after.iter().any(|one| one.id == card.id)) {
        // Un effet à durée qui nomme la carte peut l'envoyer sous le deck (« Bottom-deck it after you play it »,
        // 11.15.3) — le lire dans le CardAst est la fiche 3.21.
        if state
            .effects
            .lasting
            .iter()
            .any(|lasting| lasting.cards.iter().any(|one| one == &card.id))
        {
            return Err(NotPorted::new(
                "un « Bottom-deck it after you play it » qui nomme le Program tenu (fiche 3.21)".to_owned(),
            ));
        }
        let owner = &mut state.seats[card.owner as usize];
        let mut trash = std::mem::take(&mut owner.zones.trash);
        trash.insert(0, card.clone());
        owner.zones.trash = trash;
        return Ok((
            state,
            Some(RevealedProgram {
                card: card.id.clone(),
                printed: card.card.clone(),
                to: "trash",
            }),
        ));
    }
    Ok((state, None))
}

/// `Held::remembered()` : les effets en attente, ceux de la même carte tenue recevant ce que l'effet qui finit a
/// lié — chaque place préfixée par sa ligne (`lines.0.effects.0`).
fn remembered(state: &GameState, resolution: &Resolution) -> Vec<EffectInstance> {
    let source = &resolution.effect.source;
    if source.zone.is_some() {
        return state.effects.pending.clone();
    }
    let mut given: Vec<Binding> = resolution
        .effect
        .bound
        .iter()
        .filter(|binding| binding.at.starts_with("lines."))
        .cloned()
        .collect();
    for binding in &resolution.done {
        given.push(Binding {
            at: format!("lines.{}.{}", resolution.effect.line, binding.at),
            cards: binding.cards.clone(),
            dice: binding.dice.clone(),
            seats: binding.seats.clone(),
            amount: binding.amount,
            option: binding.option,
        });
    }
    state
        .effects
        .pending
        .iter()
        .map(|effect| {
            if effect.source.id == source.id && effect.source.zone.is_none() {
                let mut effect = effect.clone();
                effect.bound.extend(given.iter().cloned());
                effect
            } else {
                effect.clone()
            }
        })
        .collect()
}

/// `Executor::asked()` sur une instruction : la question sans réponse d'abord — un « may » sans réponse ouvre
/// `optional_effect` quand son offre se lit ; toute autre question (cibles, option, nombre) et le verbe de
/// l'instruction restent « non porté » en nommant leur fiche.
fn asked_or_verb(
    state: GameState,
    resolution: Resolution,
    node: &Node,
    at: &str,
    book: &CardBook,
) -> Result<StepTaken, NotPorted> {
    // E8/2.23.1 : « Each player … » — chaque siège à son tour, le joueur du tour d'abord.
    if asked::each_acts(node) {
        return Err(NotPorted::new(
            "un « each player » dont chaque siège choisit (fiche 3.20)".to_owned(),
        ));
    }
    let modality = asked::place_of(at, "modality", node, None);
    if asked::node_modality(node) == Some(Modality::May) && bound(&resolution, &modality).is_none() {
        return asked_optional(state, resolution, node, at, book);
    }
    Err(NotPorted::new(
        "une cible, une option ou un nombre à demander (fiche 3.20), ou le verbe de l'instruction (fiches 3.21 à 3.24)"
            .to_owned(),
    ))
}

/// Le pas `ask_choice` qui ouvre `optional_effect` — ou l'instruction passée over quand l'offre est vide (10.7).
fn asked_optional(
    state: GameState,
    resolution: Resolution,
    node: &Node,
    at: &str,
    book: &CardBook,
) -> Result<StepTaken, NotPorted> {
    let effect = resolution.effect.clone();
    let seats = asked::actors(&state, &effect, node);
    let asked_seat = seats[0];
    let mut asking = state.clone();
    asking.request = Some(crate::state::PendingRequest {
        seat: asked_seat,
        kind: crate::request::RequestKind::OptionalEffect,
    });
    match super::offer::optional(&asking, asked_seat, book)? {
        None => {
            // 10.7 : aucune option légale, la question ne se pose pas — l'instruction est passée over.
            let after = paths::after(at);
            let state = moved(&state, &effect, after, resolution.done.clone());
            Ok(taken(
                state,
                &effect,
                Revealed::PassedInstruction {
                    effect: effect.id,
                    at: at.to_owned(),
                    passed: "no_choice",
                },
            ))
        }
        Some(served) => Ok(StepTaken {
            step: ImposedStep::Effect(EffectStep::AskChoice),
            seat: Some(asked_seat),
            state: asking,
            revealed: Revealed::AskChoice {
                effect: effect.id,
                at: served.ask_at,
                request: "optional_effect",
                instead: None,
            },
            draws: Vec::new(),
        }),
    }
}
