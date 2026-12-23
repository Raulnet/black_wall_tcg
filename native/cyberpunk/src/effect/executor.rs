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
//! | plus d'instruction (`finish_effect`) | servie, une ligne de remplacement comprise (fiche 3.26) ; reste un Program tenu dont un effet à durée nomme la carte (3.21) |
//! | un « may … instead » demandé avant (`ahead()`) | servi : la pièce qu'il nomme choisie d'abord (`asked()`), sa condition lue, son offre `optional_effect` servie, refusée (liaison `declined`) ou ouverte ; le verbe de l'instruction remplacée est servi pour les verbes du terrain (3.22), de zone (3.21), des Gigs et des Eddies (3.23) et de choix et de permission (3.24) |
//! | des effets donnés (`GivenEffects`) | servi depuis 3.22 : l'Unit choisie d'abord (`asked()`), liée, puis les options dans l'ordre ou le choix `instead` qui suit, sa condition lue |
//! | une instruction passée (`passed()`) | servie, ses conditions évaluées dans l'ordre exact du PHP — la précédente pour un « otherwise » comprise |
//! | l'Unit qu'un « the next time » attend (`awaited()`) | servie : le `choose_targets` à `{at}.trigger.event.actor`, offre nulle ⇒ passée `no_choice` |
//! | un choix (`EffectNodes::choice`) | servi : « both » sans demande, l'option liée reprise, le `choose_option` offert ; l'offre nulle y est défensive des deux côtés — `ListedRules` lève sur une liste vide et « both » est pris avant l'offre —, passée `no_choice` comme le PHP, qu'aucune carte du corpus n'atteint |
//! | un déclencheur créé (`EffectNodes::delayed`) | servi depuis la fiche 3.27 : la forme bornée ([`bounding`], ADR 0702) écrit chaque restriction par `RestrictionHandler::resolve()`, la création simple ajoute un `DelayedTrigger` à `effects.delayed` (lu par la fiche 3.29) ; une échéance hors des trois cas du PHP lève, garde défensive ici |
//! | une instruction d'une ligne de remplacement (`prevents()` compris) | servie depuis la 3.26 : la ligne se résout par ce même exécuteur, son « would » tient (`holds()`), `prevents()` lie la cible de l'événement |
//! | une question sans réponse (`asked()` → `unanswered()`) | servie : le « may » (`optional_effect`), le premier rôle que le gestionnaire du verbe choisit (`choose_targets`, ou `choose_option` pour « choose a card type »), le nombre d'un montant (`choose_number`) — chaque siège d'un « each player » à son tour, offre nulle ⇒ réponse « rien » puis reprise, ou instruction passée `no_choice` |
//! | le verbe de l'instruction (`Handlers`) | les verbes du terrain servis depuis 3.22 (`ready`, `spend`, `defeat`, `gain_power`, `lose_power`, `give`, `have`, `equip`, `play`, `call`), ceux de zone depuis 3.21 (`draw`, `discard`, `trash`, `bottom_deck`, `return`, `move`, `search`, `look_at`, `reveal`), ceux des Gigs et des Eddies depuis 3.23 (`steal`, `set`, `swap`, `reroll`, `adjust`, `increase`, `decrease`, `add`, `sell`, `pay`) et ceux de choix et de permission depuis 3.24 (`choose`, `use`, `ignore`, et le gestionnaire `RestrictionHandler` que la modalité choisit, qui ÉCRIT la restriction — sa lecture par un autre geste est servie depuis la 3.27) ; un verbe sans gestionnaire lève au PHP, garde défensive ici |

use super::EffectStep;
use crate::cards::CardBook;
use crate::cards::ast::{
    Ability, CardType, Choice, ChoiceMode, Delayed, Instruction, Line, LineGenre, Link, Modality, Node, OnlyText,
    Owner, Quantifier, TargetType, Timing, Verb,
};
use crate::chance::Chance;
use crate::referee::NotPorted;
use crate::referee::{
    Advanced, ChoiceRevealed, CreatedTrigger, ImposedStep, InstructionBody, RestrictedEntry, Revealed,
    RevealedProgram, StepTaken, Unserved,
};
use crate::request::{PendingRequest, RequestKind};
use crate::state::{Binding, DelayedTiming, DelayedTrigger, EffectInstance, GameState, Resolution};

use super::gig_values::adjustment;
use super::target_rules::TargetSpan;
use super::targets::{self, HOLDER, MEASURED};
use super::{ability, asked, choice_verbs, condition, designated, offer, paths, verbs, zone_verbs};

/// `EffectAnswers::DECLINED` — l'option de la liaison qu'un « may » refusé écrit à sa modalité.
const DECLINED: i64 = super::answers::DECLINED;

/// `Resolving::moved()` : l'état avec l'effet qui se résout avancé — `next` la place de la prochaine instruction,
/// `$binding` ajouté à ce qu'il a fait.
pub fn moved(mut state: GameState, effect: &EffectInstance, next: String, done: Vec<Binding>) -> GameState {
    state.effects.resolving = Some(Resolution {
        effect: effect.clone(),
        next,
        done,
    });
    state
}

/// L'état avec la demande ouverte (`GameState::withRequest()`).
fn with_request(mut state: GameState, request: PendingRequest) -> GameState {
    state.request = Some(request);
    state
}

/// L'état dont la demande essayée n'a aucune option : de nouveau sans demande, comme il l'était — l'arbitre n'avance
/// jamais un état qui en porte une ([`crate::referee::Referee::advance_owned`]).
fn without_request(mut state: GameState) -> GameState {
    state.request = None;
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

/// Une liaison vide à cette place — « rien trouvé » (11.17.4.1), ou le refus d'un « may ».
fn empty_binding(at: String, option: Option<i64>) -> Binding {
    Binding {
        at,
        cards: Vec::new(),
        dice: Vec::new(),
        seats: Vec::new(),
        amount: None,
        option,
    }
}

/// `Executor::next()` : le pas de l'effet qui se résout. Le hasard de la partie y voyage comme en PHP
/// (`Executor::$chance`, composé par l'arbitre) : un gestionnaire y mélange (fiche 3.21, le bas de deck)
/// ou tire (un `reroll`, fiche 3.23), et un tirage qu'une déclaration refuse remonte `Unserved::Chance` —
/// la route le rend 400, comme le PHP lève.
pub fn next(state: GameState, book: &CardBook, chance: Option<&Chance>) -> Result<StepTaken, Unserved> {
    let Some(resolution) = state.effects.resolving.clone() else {
        return Err(NotPorted::new("No effect resolves (10.2).".to_owned()).into());
    };
    let effect = resolution.effect.clone();
    let line = ability::line(book, &effect.source.card, effect.line, effect.id)?;
    let ability = line.ability.as_ref().ok_or_else(|| {
        NotPorted::new(format!(
            "The card {} has no ability at line {}: effect {} cannot resolve it.",
            effect.source.card, effect.line, effect.id
        ))
    })?;
    // Une ligne de remplacement se résout par ce même exécuteur (fiche 3.26) : son « would » tient (`holds()`),
    // son « the Gig isn't stolen » est servi avant toute question (`prevents()`), et sa fin décide sa marque
    // (`finish()` → `Replacements::finished()`).

    let at = resolution.next.clone();
    // `Paths::node()` du PHP, qui LÈVE sur une place mal formée — « is not an instruction of a list of effects »
    // (Paths.php:97, la place entière) ou « names no node of the ability » (AbilityNode.php:69, le SOUS-CHEMIN
    // parent que `Paths::siblings()` passe à `at()`) —, et ne rend `null` qu'après la dernière instruction de sa
    // liste. La même lecture, pas un `None` silencieux (review 4.1 B1).
    let node = paths::node_or_raise(ability, &at).map_err(Unserved::from)?;
    if node.is_none() {
        // 10.31 : une option finie — on va à la suite, et on relit depuis là. `Paths::onward()` du PHP relit
        // `node()` à chaque tour de sa boucle et `AbilityNode::at()` sur le parent : elle lève aussi.
        let onward = paths::onward_or_raise(ability, &at).map_err(Unserved::from)?;
        if onward != at {
            return next(moved(state, &effect, onward, resolution.done.clone()), book, chance);
        }
        return finish(state, &resolution, line, book).map_err(Unserved::from);
    }
    let node = node.expect("un nœud à la place lue");

    // E8/2.17 : un « may … instead » se demande AVANT l'instruction qu'il remplace.
    let state = match ahead(state, &resolution, ability, node, &at, book, line, chance)? {
        Advanced::Taken(step) => return Ok(step),
        Advanced::Rest(state) => state,
    };

    // E8/2.23.2 : « Give a friendly Unit these effects » — l'Unit choisie d'abord, puis le verbe `give`
    // (fiche 3.22) : sa liaison, puis les options dans l'ordre imprimé, ou le choix `instead` qui suit.
    if paths::given_effects(node) {
        let state = match asked(state, &resolution, ability, node, &at, book, line, chance)? {
            Advanced::Taken(step) => return Ok(step),
            Advanced::Rest(state) => state,
        };
        let context = condition::Resolving {
            state: &state,
            book,
            effect: &resolution.effect,
            ability,
            line_index: resolution.effect.line,
            line_bearer: line.bearer.is_some(),
            next: &at,
            done: &resolution.done,
            chance,
        };
        // `GiveHandler::resolve()` sur cette forme : les cartes désignées liées à la place, rien montré.
        let ids = designated::cards(&context, node, &at, "target")?;
        let done_flag = !ids.is_empty();
        let mut done = resolution.done.clone();
        if done_flag {
            done.push(Binding {
                at: at.clone(),
                cards: ids,
                dice: Vec::new(),
                seats: Vec::new(),
                amount: None,
                option: None,
            });
        }
        // `Executor::given()` : le choix `instead` qui suit tient-il ? alors il se résout, l'Unit déjà choisie.
        let following_at = paths::after(&at);
        let replaced = match paths::node(ability, &following_at) {
            Some(following) if asked::node_link(following) == Some(Link::Instead) => {
                holds(&state, &resolution, ability, following, &at, book, line, chance)?
            }
            _ => false,
        };
        let next_place = if replaced {
            following_at
        } else {
            format!("{at}.options.0.effects.0")
        };
        let moved = moved(state, &effect, next_place, done);
        return Ok(StepTaken {
            step: ImposedStep::Effect(EffectStep::ResolveInstruction),
            seat: Some(effect.controller),
            state: moved,
            revealed: Revealed::InstructionResolved {
                effect: effect.id,
                at: at.clone(),
                verb: "give".to_owned(),
                done: done_flag,
                body: crate::referee::InstructionBody::GivenEffects {
                    passed: replaced.then_some("instead"),
                },
            },
            draws: Vec::new(),
            skipped: Vec::new(),
        });
    }

    // Une instruction passée over — sa cause lue, les conditions évaluées par la fiche 3.19.
    if let Some(why) = passed(&state, &resolution, ability, node, &at, book, line, chance)? {
        let after = paths::after(&at);
        let state = moved(state, &effect, after, resolution.done.clone());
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

    // E8/2.23.3 : l'Unit qu'un « the next time … » attend se choisit d'abord (FAQ A42, A237).
    let state = match awaited(state, &resolution, node, &at, book)? {
        Advanced::Taken(step) => return Ok(step),
        Advanced::Rest(state) => state,
    };

    match node {
        Node::Choice(choice) => choice_node(state, &resolution, choice, &at, book).map_err(Unserved::from),
        Node::Delayed(delayed) => {
            delayed_node(state, &resolution, delayed, &at, book, line, ability, chance).map_err(Unserved::from)
        }
        Node::Unparsed(_) => Err(NotPorted::new(format!(
            "« {} » is no choice nor created trigger.",
            asked::node_text(node)
        ))
        .into()),
        Node::Instruction(instruction) => {
            // E8/2.21, ADR 0528 : « the Gig isn't stolen » — l'action de l'événement empêchée, servie AVANT
            // toute question et avant le gestionnaire que la modalité choisirait (fiche 3.26), comme
            // `Effect/Executor.php:113` : sans cet ordre, le `steal` + `cannot` d'alt-cunningham écrirait
            // une restriction (3.24) au lieu de rendre `prevented`.
            if super::replacement::prevents(node, line) {
                return prevented(state, &resolution, node, &at, line).map_err(Unserved::from);
            }
            // Une question sans réponse d'abord — un « may », un rôle à choisir, un nombre.
            let state = match asked(state, &resolution, ability, node, &at, book, line, chance)? {
                Advanced::Taken(step) => return Ok(step),
                Advanced::Rest(state) => state,
            };
            // Le verbe de l'instruction — ceux des fiches 3.21, 3.22, 3.23 et 3.24 servis, les autres
            // « non portés » en nommant leur fiche ; une instruction que la modalité confie à
            // `RestrictionHandler` est servie AVANT le match par la fiche 3.24
            // ([`choice_verbs::restriction`], qui ÉCRIT la restriction ; sa lecture par un autre geste est
            // servie depuis la 3.27, [`crate::turn::restrictions`]) — après `prevents()` (3.26), comme le PHP,
            // et avant le match, sinon le `steal` + `cannot` de chrome-fang et de westbrook-netrunner
            // partirait au `steal` de la 3.23.
            let frame = condition::Frame {
                book,
                effect: &resolution.effect,
                ability,
                line_index: resolution.effect.line,
                line_bearer: line.bearer.is_some(),
                next: &at,
                done: &resolution.done,
                chance,
            };
            let outcome = if restriction_applies(node) {
                verbs::Outcome {
                    resolved: choice_verbs::restriction(state, &frame, node, &at)?,
                    open: None,
                }
            } else {
                match instruction.verb {
                    // Les verbes du terrain (fiche 3.22), de zone (fiche 3.21), des Gigs et des Eddies
                    // (fiche 3.23) et de choix et de permission (fiche 3.24) sont servis ; les autres
                    // restent « non porté » en nommant leur fiche (`fiche_of`).
                    Verb::Ready
                    | Verb::Spend
                    | Verb::Defeat
                    | Verb::GainPower
                    | Verb::LosePower
                    | Verb::Give
                    | Verb::Have
                    | Verb::Equip
                    | Verb::Play
                    | Verb::Call
                    | Verb::Draw
                    | Verb::Discard
                    | Verb::Trash
                    | Verb::BottomDeck
                    | Verb::Return
                    | Verb::Move
                    | Verb::Search
                    | Verb::LookAt
                    | Verb::Reveal
                    | Verb::Steal
                    | Verb::Set
                    | Verb::Swap
                    | Verb::Reroll
                    | Verb::Adjust
                    | Verb::Increase
                    | Verb::Decrease
                    | Verb::Add
                    | Verb::Sell
                    | Verb::Pay
                    | Verb::Choose
                    | Verb::Use
                    | Verb::Ignore => match instruction.verb {
                        Verb::Draw
                        | Verb::Discard
                        | Verb::Trash
                        | Verb::BottomDeck
                        | Verb::Return
                        | Verb::Move
                        | Verb::Search
                        | Verb::LookAt
                        | Verb::Reveal => verbs::Outcome {
                            resolved: zone_verbs::resolve(state, &frame, node, &at)?,
                            open: None,
                        },
                        Verb::Choose | Verb::Use | Verb::Ignore => verbs::Outcome {
                            resolved: choice_verbs::resolve(state, &frame, node, &at)?,
                            open: None,
                        },
                        _ => verbs::resolve(state, &frame, node, &at)?,
                    },
                    verb => {
                        return Err(NotPorted::new(format!(
                            "le verbe `{}` de l'instruction (fiche {})",
                            verb_name(verb),
                            fiche_of(verb).unwrap_or("aucune — garde défensive")
                        ))
                        .into());
                    }
                }
            };
            // E8/2.21, 10.25 : un remplacement d'abord — l'instruction est suspendue et se refera
            // une fois le remplacement fini. Le pas montre `['at' => $at, ...$revealed]`, les
            // effets sautés du gestionnaire sont jetés, comme le PHP.
            if let Some(open) = outcome.open {
                return Ok(StepTaken {
                    step: ImposedStep::Effect(open.step),
                    seat: Some(open.seat),
                    state: outcome.resolved.state,
                    revealed: super::replacement::revealed_opened_at(&at, open.opened),
                    draws: Vec::new(),
                    skipped: Vec::new(),
                });
            }
            let resolved = outcome.resolved;
            let done_flag = resolved.binding.is_some();
            let mut done = resolution.done.clone();
            if let Some(binding) = resolved.binding {
                done.push(binding);
            }
            // `OvertimeWin::checked()` lu aussitôt après l'instruction (1.13).
            let moved = crate::turn::overtime::checked(moved(resolved.state, &effect, paths::after(&at), done));
            Ok(StepTaken {
                step: ImposedStep::Effect(EffectStep::ResolveInstruction),
                seat: Some(effect.controller),
                state: moved,
                revealed: Revealed::InstructionResolved {
                    effect: effect.id,
                    at: at.clone(),
                    verb: verb_name(instruction.verb),
                    done: done_flag,
                    body: resolved.body,
                },
                draws: Vec::new(),
                skipped: resolved.skipped,
            })
        }
    }
}

/// `Executor::ahead()` (E8/2.17) : un « may … instead » demandé avant l'instruction qu'il remplace — la
/// pièce qu'il nomme choisie d'abord (E8/2.23.5, FAQ A263, A264), sa condition lue, puis son offre ;
/// aucune option légale le fait refuser (10.7, 10.27) et l'instruction se poursuit ici.
#[allow(clippy::too_many_arguments)]
fn ahead(
    mut state: GameState,
    resolution: &Resolution,
    ability: &Ability,
    node: &Node,
    at: &str,
    book: &CardBook,
    line: &Line,
    chance: Option<&Chance>,
) -> Result<Advanced, Unserved> {
    let then = paths::after(at);
    let Some(following) = paths::node(ability, &then) else {
        return Ok(Advanced::Rest(state));
    };
    if asked::node_link(following) != Some(Link::Instead)
        || asked::node_modality(following) != Some(Modality::May)
        || !matches!(following, Node::Instruction(_))
        || bound(resolution, &format!("{then}.modality")).is_some()
    {
        return Ok(Advanced::Rest(state));
    }
    // E8/2.23.5 : la pièce que le « instead » nomme est choisie d'abord (FAQ A263, A264).
    if matches!(node, Node::Instruction(_)) && condition::refers_node(following, &format!("{at}.")) {
        state = match asked(state, resolution, ability, node, at, book, line, chance)? {
            Advanced::Taken(step) => return Ok(Advanced::Taken(step)),
            Advanced::Rest(state) => state,
        };
    }
    if !holds(&state, resolution, ability, following, at, book, line, chance)? {
        return Ok(Advanced::Rest(state));
    }
    let seat = asked::actors(&state, &resolution.effect, following)[0];
    let request = PendingRequest {
        seat,
        kind: RequestKind::OptionalEffect,
    };
    let asking = with_request(
        moved(state, &resolution.effect, then.clone(), resolution.done.clone()),
        request.clone(),
    );
    match offer::offer(&asking, &request, book)? {
        None => {
            // 10.7, 10.27 : aucune option légale — le « may » est refusé, `next` revient ici.
            let mut done = resolution.done.clone();
            done.push(empty_binding(format!("{then}.modality"), Some(DECLINED)));
            Ok(Advanced::Taken(next(
                moved(without_request(asking), &resolution.effect, at.to_owned(), done),
                book,
                chance,
            )?))
        }
        Some(_) => Ok(Advanced::Taken(StepTaken {
            step: ImposedStep::Effect(EffectStep::AskChoice),
            seat: Some(seat),
            state: asking,
            revealed: Revealed::AskChoice {
                effect: resolution.effect.id,
                at: format!("{then}.modality"),
                request: "optional_effect",
                instead: Some(at.to_owned()),
            },
            draws: Vec::new(),
            skipped: Vec::new(),
        })),
    }
}

/// `Executor::holds()` (10.3.3) : la condition d'un nœud, lue maintenant — aucune ne tient. Le « would »
/// d'une ligne de remplacement tient : le remplacement s'est ouvert parce que l'action est venue (E8/2.21).
#[allow(clippy::too_many_arguments)]
fn holds(
    state: &GameState,
    resolution: &Resolution,
    ability: &Ability,
    node: &Node,
    at: &str,
    book: &CardBook,
    line: &Line,
    chance: Option<&Chance>,
) -> Result<bool, NotPorted> {
    let Some(node_condition) = asked::node_condition(node) else {
        return Ok(true);
    };
    if line.genre == LineGenre::Replacement && super::replacement::would(node_condition) {
        return Ok(true);
    }
    let context = condition::Resolving {
        state,
        book,
        effect: &resolution.effect,
        ability,
        line_index: resolution.effect.line,
        line_bearer: line.bearer.is_some(),
        next: at,
        done: &resolution.done,
        chance,
    };
    condition::holds(&context, node_condition)
}

/// `Executor::passed()` : pourquoi l'instruction est passée over, `None` quand elle ne l'est pas. Les
/// conditions y sont évaluées dans l'ordre du PHP — la précédente pour un « otherwise », celle de
/// l'`instead` qui suit AVANT de savoir s'il a été refusé (`holds()` premier dans son `&&`), la sienne en
/// dernier.
#[allow(clippy::too_many_arguments)]
fn passed(
    state: &GameState,
    resolution: &Resolution,
    ability: &Ability,
    node: &Node,
    at: &str,
    book: &CardBook,
    line: &Line,
    chance: Option<&Chance>,
) -> Result<Option<&'static str>, NotPorted> {
    let declined = |place: &str| {
        bound(resolution, &format!("{place}.modality")).and_then(|binding| binding.option) == Some(DECLINED)
    };
    let before = paths::before(at);
    let mut did = before
        .as_deref()
        .is_some_and(|before| bound(resolution, before).is_some());
    // E8/2.23.1 : « If it's …, add it … Otherwise » — la condition de la précédente fait foi, lue à la
    // place de l'instruction courante (`Resolving::$next` n'a pas bougé).
    if asked::node_link(node) == Some(Link::Otherwise)
        && let Some(before) = &before
        && let Some(previous) = paths::node(ability, before)
        && asked::node_condition(previous).is_some()
    {
        did = holds(state, resolution, ability, previous, at, book, line, chance)?;
    }
    // L'instruction suivie d'un « instead » : sa condition lue AVANT de savoir si le « instead » a été
    // refusé (`holds()` premier dans son `&&`).
    let following_at = paths::after(at);
    let mut replaced = false;
    if let Some(following) = paths::node(ability, &following_at)
        && asked::node_link(following) == Some(Link::Instead)
    {
        replaced = holds(state, resolution, ability, following, at, book, line, chance)? && !declined(&following_at);
    }

    if declined(at) {
        return Ok(Some("declined"));
    }
    if asked::node_link(node) == Some(Link::IfYouDo) && !did {
        return Ok(Some("if_you_do"));
    }
    if asked::node_link(node) == Some(Link::Otherwise) && did {
        return Ok(Some("otherwise"));
    }
    if replaced {
        return Ok(Some("instead"));
    }
    // Sa propre condition, lue maintenant (10.3.3).
    if !holds(state, resolution, ability, node, at, book, line, chance)? {
        return Ok(Some("condition"));
    }
    Ok(None)
}

/// `Executor::awaited()` (E8/2.23.3) : « The next time a friendly Unit … this turn » — l'Unit attendue se
/// choisit d'abord (`choose_targets`, FAQ A42, A237, ADR 0573), liée à `{at}.trigger.event.actor` ; rien à
/// choisir, rien n'est créé (10.6.1) et l'instruction est passée `no_choice`.
fn awaited(
    state: GameState,
    resolution: &Resolution,
    node: &Node,
    at: &str,
    book: &CardBook,
) -> Result<Advanced, NotPorted> {
    let place = format!("{at}.{}", targets::AWAITED);
    let awaits = matches!(node, Node::Delayed(delayed) if crate::effect::event::awaited::awaited(delayed).is_some());
    if !awaits || bound(resolution, &place).is_some() {
        return Ok(Advanced::Rest(state));
    }
    let seat = resolution.effect.controller;
    let request = PendingRequest {
        seat,
        kind: RequestKind::ChooseTargets,
    };
    let asking = with_request(state, request.clone());
    match offer::offer(&asking, &request, book)? {
        None => {
            let after = paths::after(at);
            let state = moved(
                without_request(asking),
                &resolution.effect,
                after,
                resolution.done.clone(),
            );
            Ok(Advanced::Taken(taken(
                state,
                &resolution.effect,
                Revealed::PassedInstruction {
                    effect: resolution.effect.id,
                    at: at.to_owned(),
                    passed: "no_choice",
                },
            )))
        }
        Some(served) => Ok(Advanced::Taken(StepTaken {
            step: ImposedStep::Effect(EffectStep::AskChoice),
            seat: Some(seat),
            state: asking,
            revealed: Revealed::AskChoice {
                effect: resolution.effect.id,
                at: served.ask_at,
                request: "choose_targets",
                instead: None,
            },
            draws: Vec::new(),
            skipped: Vec::new(),
        })),
    }
}

/// `EffectNodes::delayed()` (10.16, 8.16.1) : un déclencheur créé par un effet — la forme BORNÉE
/// ([`bounding`], E8/2.23.3, ADR 0702 : « the next time … this turn » dont tous les effets sont une
/// interdiction, une permission ou une obligation) écrit chaque restriction par `RestrictionHandler` ;
/// la création simple ajoute un `DelayedTrigger` à `effects.delayed`, qui tirera à la fin d'un tour
/// (fiche 3.29, [`crate::effect::delayed`]).
#[allow(clippy::too_many_arguments)]
fn delayed_node(
    mut state: GameState,
    resolution: &Resolution,
    delayed: &Delayed,
    at: &str,
    book: &CardBook,
    line: &Line,
    ability: &Ability,
    chance: Option<&Chance>,
) -> Result<StepTaken, NotPorted> {
    let effect = &resolution.effect;
    // `DelayedTiming::from((string) $node->trigger?->timing)` : une échéance hors des trois cas du PHP
    // lève (`ValueError`) — garde défensive, aucun nœud `delayed` du corpus ne l'imprime.
    let OnlyText::Text(trigger) = &delayed.trigger;
    let timing = match trigger.timing {
        Timing::NextTimeThisTurn => DelayedTiming::NextTimeThisTurn,
        Timing::EndOfThisTurn => DelayedTiming::EndOfThisTurn,
        Timing::EndOfYourTurn => DelayedTiming::EndOfYourTurn,
        other => {
            return Err(NotPorted::new(format!(
                "« {} » : l'échéance `{}` d'un déclencheur créé (le PHP lève, `DelayedTiming::from()` ; \
                 garde défensive, aucune fiche)",
                delayed.text,
                timing_name(other)
            )));
        }
    };
    if bounding(delayed) {
        return bounded(state, resolution, delayed, at, book, line, ability, chance);
    }
    // La création simple (10.16) : le déclencheur rejoint `effects.delayed` avec ce que l'effet a lié,
    // ce que la résolution a fait, et le porteur d'une ligne de Gear (`{at}.holder`, 10.10.1, FAQ A87).
    let context = condition::Resolving {
        state: &state,
        book,
        effect,
        ability,
        line_index: effect.line,
        line_bearer: line.bearer.is_some(),
        next: at,
        done: &resolution.done,
        chance,
    };
    let holder = if line.bearer.is_some() {
        designated::holder(&context)
    } else {
        None
    };
    let mut bound = effect.bound.clone();
    bound.extend(resolution.done.iter().cloned());
    if let Some(holder) = holder {
        bound.push(Binding {
            at: format!("{at}.holder"),
            cards: vec![holder],
            dice: Vec::new(),
            seats: Vec::new(),
            amount: None,
            option: None,
        });
    }
    let turn = state.turn;
    state.effects.delayed.push(DelayedTrigger {
        source: effect.source.clone(),
        controller: effect.controller,
        line: effect.line,
        at: at.to_owned(),
        timing,
        turn,
        bound,
    });
    let mut done = resolution.done.clone();
    done.push(empty_binding(at.to_owned(), None));
    let moved = moved(state, effect, paths::after(at), done);
    Ok(StepTaken {
        step: ImposedStep::Effect(EffectStep::ResolveInstruction),
        seat: Some(effect.controller),
        state: moved,
        revealed: Revealed::TriggerCreated {
            effect: effect.id,
            at: at.to_owned(),
            created: CreatedTrigger {
                card: effect.source.id.clone(),
                printed: effect.source.card.clone(),
                at: at.to_owned(),
                timing: timing.as_str(),
            },
        },
        draws: Vec::new(),
        skipped: Vec::new(),
    })
}

/// `EffectNodes::bounding()` (E8/2.23.3, ADR 0702) : « the next time … this turn » dont TOUS les effets
/// sont une interdiction, une permission ou une obligation (`RestrictionHandler::applies()`) — la forme
/// bornée, appliquée PENDANT l'occurrence, au lieu d'un déclencheur créé.
fn bounding(delayed: &Delayed) -> bool {
    let OnlyText::Text(trigger) = &delayed.trigger;
    if trigger.timing != Timing::NextTimeThisTurn || delayed.effects.is_empty() {
        return false;
    }
    delayed.effects.iter().all(restriction_applies)
}

/// `EffectNodes::bounded()` (ADR 0702) : chaque effet du déclencheur borné résolu par
/// `RestrictionHandler::resolve()` à `{at}.effects.N` — une interdiction, une permission ou une obligation
/// écrite comme un effet à durée `next_time_this_turn`, qui finit par cette occurrence ou par le tour
/// (`Effect\Lasting::fought()`) ; le pas montre `restricted`, les entrées nulles filtrées (FAQ A184 :
/// aucune pièce désignée, rien n'est écrit ni lié).
#[allow(clippy::too_many_arguments)]
fn bounded(
    mut state: GameState,
    resolution: &Resolution,
    delayed: &Delayed,
    at: &str,
    book: &CardBook,
    line: &Line,
    ability: &Ability,
    chance: Option<&Chance>,
) -> Result<StepTaken, NotPorted> {
    let effect = &resolution.effect;
    let mut restricted: Vec<RestrictedEntry> = Vec::new();
    for (index, node) in delayed.effects.iter().enumerate() {
        let place = format!("{at}.effects.{index}");
        // Le PHP passe `$context->resolution` TEL QUEL à `RestrictionHandler::resolve()`
        // (`EffectNodes::bounded()`) : `resolution->next` reste la place du nœud `delayed` (`at`), pas
        // `{at}.effects.N` — les lecteurs de `next` (`CompareCondition::discarded()`, `GivenEffects`,
        // `Counting`) marchent depuis `at`, comme le PHP.
        let frame = condition::Frame {
            book,
            effect,
            ability,
            line_index: effect.line,
            line_bearer: line.bearer.is_some(),
            next: at,
            done: &resolution.done,
            chance,
        };
        let resolved = choice_verbs::restriction(state, &frame, node, &place)?;
        state = resolved.state;
        // `array_filter` du PHP : une entrée nulle (aucune pièce désignée, FAQ A184) est omise.
        if let InstructionBody::Restricted {
            cards,
            verb,
            modality,
            duration,
        } = resolved.body
        {
            restricted.push(RestrictedEntry {
                cards,
                verb,
                modality,
                duration,
            });
        }
    }
    let mut done = resolution.done.clone();
    done.push(empty_binding(at.to_owned(), None));
    let moved = moved(state, effect, paths::after(at), done);
    Ok(StepTaken {
        step: ImposedStep::Effect(EffectStep::ResolveInstruction),
        seat: Some(effect.controller),
        state: moved,
        revealed: Revealed::DelayedRestricted {
            effect: effect.id,
            at: at.to_owned(),
            restricted,
        },
        draws: Vec::new(),
        skipped: Vec::new(),
    })
}

/// Le nom JSON d'une `Timing` (`NextTimeThisTurn` → `next_time_this_turn`), tel que serde l'écrit.
fn timing_name(timing: Timing) -> String {
    match serde_json::to_value(timing) {
        Ok(serde_json::Value::String(name)) => name,
        _ => format!("{timing:?}"),
    }
}

/// `EffectNodes::choice()` (10.31) : un choix d'effets — « choose both » ne demande rien, ses options se
/// résolvent dans l'ordre imprimé (FAQ A215, A269) ; une option liée est reprise ; sinon le `choose_option`
/// de son choisisseur (`chooser`, else le contrôleur, 10.1.6, 10.2.2), chaque option offerte (FAQ A79,
/// A194) — aucune offre, passé `no_choice`.
fn choice_node(
    state: GameState,
    resolution: &Resolution,
    choice: &Choice,
    at: &str,
    book: &CardBook,
) -> Result<StepTaken, NotPorted> {
    let effect = &resolution.effect;
    if choice.mode == ChoiceMode::Both {
        let mut done = resolution.done.clone();
        done.push(empty_binding(at.to_owned(), None));
        let state = moved(state, effect, format!("{at}.options.0.effects.0"), done);
        return Ok(taken(
            state,
            effect,
            Revealed::ChoiceTaken {
                effect: effect.id,
                at: at.to_owned(),
                choice: ChoiceRevealed::Both,
            },
        ));
    }
    if let Some(chosen) = bound(resolution, at).and_then(|binding| binding.option) {
        let state = moved(
            state,
            effect,
            format!("{at}.options.{chosen}.effects.0"),
            resolution.done.clone(),
        );
        return Ok(taken(
            state,
            effect,
            Revealed::ChoiceTaken {
                effect: effect.id,
                at: at.to_owned(),
                choice: ChoiceRevealed::Option(chosen),
            },
        ));
    }
    let turn = state.active_seat.unwrap_or(effect.controller);
    let seat = asked::chooser_seats(choice.chooser.as_ref(), effect.controller, turn)[0];
    let request = PendingRequest {
        seat,
        kind: RequestKind::ChooseOption,
    };
    let asking = with_request(state, request.clone());
    match offer::offer(&asking, &request, book)? {
        None => {
            let after = paths::after(at);
            let state = moved(without_request(asking), effect, after, resolution.done.clone());
            Ok(taken(
                state,
                effect,
                Revealed::PassedInstruction {
                    effect: effect.id,
                    at: at.to_owned(),
                    passed: "no_choice",
                },
            ))
        }
        Some(_) => Ok(StepTaken {
            step: ImposedStep::Effect(EffectStep::AskChoice),
            seat: Some(seat),
            state: asking,
            revealed: Revealed::AskChoice {
                effect: effect.id,
                at: at.to_owned(),
                request: "choose_option",
                instead: None,
            },
            draws: Vec::new(),
            skipped: Vec::new(),
        }),
    }
}

/// `Executor::asked()` : la première question de l'instruction sans réponse — chaque siège d'un « each
/// player » à son tour, le joueur du tour d'abord (E8/2.23.1, 10.2.2, 10.33). Une offre nulle pour un
/// siège est sa réponse « rien » (ou le refus de son « may »), et la lecture reprend ici ; nulle pour
/// l'instruction, elle est passée `no_choice` (10.7, 10.6.1, 10.31.1).
#[allow(clippy::too_many_arguments)]
fn asked(
    state: GameState,
    resolution: &Resolution,
    ability: &Ability,
    node: &Node,
    at: &str,
    book: &CardBook,
    line: &Line,
    chance: Option<&Chance>,
) -> Result<Advanced, Unserved> {
    let seats: Vec<Option<i64>> = if asked::each_acts(node) {
        asked::actors(&state, &resolution.effect, node)
            .into_iter()
            .map(Some)
            .collect()
    } else {
        vec![None]
    };
    for seat in seats {
        let Some((kind, place)) = unanswered(&state, resolution, ability, node, at, seat, book, line, chance)? else {
            continue;
        };
        let asked_seat = seat.unwrap_or_else(|| asked::actors(&state, &resolution.effect, node)[0]);
        let request = PendingRequest { seat: asked_seat, kind };
        let asking = with_request(state, request.clone());
        match offer::offer(&asking, &request, book)? {
            None if seat.is_some() => {
                // 10.7 : rien pour ce siège — sa réponse est « rien », ou le refus de son « may ».
                let option = (kind == RequestKind::OptionalEffect).then_some(DECLINED);
                let mut done = resolution.done.clone();
                done.push(empty_binding(place, option));
                return Ok(Advanced::Taken(next(
                    moved(without_request(asking), &resolution.effect, at.to_owned(), done),
                    book,
                    chance,
                )?));
            }
            None => {
                let after = paths::after(at);
                let state = moved(
                    without_request(asking),
                    &resolution.effect,
                    after,
                    resolution.done.clone(),
                );
                return Ok(Advanced::Taken(taken(
                    state,
                    &resolution.effect,
                    Revealed::PassedInstruction {
                        effect: resolution.effect.id,
                        at: at.to_owned(),
                        passed: "no_choice",
                    },
                )));
            }
            Some(served) => {
                return Ok(Advanced::Taken(StepTaken {
                    step: ImposedStep::Effect(EffectStep::AskChoice),
                    seat: Some(asked_seat),
                    state: asking,
                    revealed: Revealed::AskChoice {
                        effect: resolution.effect.id,
                        at: served.ask_at,
                        request: kind.as_str(),
                        instead: None,
                    },
                    draws: Vec::new(),
                    skipped: Vec::new(),
                }));
            }
        }
    }
    Ok(Advanced::Rest(state))
}

/// `Executor::unanswered()` : la première question de l'instruction sans réponse — le « may » d'abord, un
/// siège qui a refusé le sien ne demandant plus rien, puis le premier rôle à choisir, puis le nombre d'un
/// montant — et la place où la réponse se liera.
#[allow(clippy::too_many_arguments)]
fn unanswered(
    state: &GameState,
    resolution: &Resolution,
    ability: &Ability,
    node: &Node,
    at: &str,
    seat: Option<i64>,
    book: &CardBook,
    line: &Line,
    chance: Option<&Chance>,
) -> Result<Option<(RequestKind, String)>, NotPorted> {
    let modality = asked::place_of(at, "modality", node, seat);
    if asked::node_modality(node) == Some(Modality::May) && bound(resolution, &modality).is_none() {
        return Ok(Some((RequestKind::OptionalEffect, modality)));
    }
    if seat.is_some() && bound(resolution, &modality).and_then(|binding| binding.option) == Some(DECLINED) {
        return Ok(None);
    }
    if let Some(role) = unchosen(state, resolution, ability, node, at, seat, book, line, chance)? {
        // E8/2.23.1 : « choose a card type », une option.
        let kind = if asks_option(node) {
            RequestKind::ChooseOption
        } else {
            RequestKind::ChooseTargets
        };
        return Ok(Some((kind, asked::place_of(at, &role, node, seat))));
    }
    let Node::Instruction(instruction) = node else {
        return Ok(None);
    };
    if adjustment::asks(instruction) && bound(resolution, &format!("{at}.amount")).is_none() {
        return Ok(Some((RequestKind::ChooseNumber, format!("{at}.amount"))));
    }
    Ok(None)
}

/// `Executor::unchosen()` : le premier rôle que le siège choisit qui n'est pas encore lié — les rôles du
/// gestionnaire du verbe, puis ceux qu'il demande une fois les précédents liés (E8/2.23 : un Gear joué
/// demande son porteur, `PlayHandler::later()`).
#[allow(clippy::too_many_arguments)]
fn unchosen(
    state: &GameState,
    resolution: &Resolution,
    ability: &Ability,
    node: &Node,
    at: &str,
    seat: Option<i64>,
    book: &CardBook,
    line: &Line,
    chance: Option<&Chance>,
) -> Result<Option<String>, NotPorted> {
    for role in roles(node)? {
        if bound(resolution, &asked::place_of(at, role, node, seat)).is_none() {
            return Ok(Some(role.to_owned()));
        }
    }
    // `LaterRoles` : le seul gestionnaire qui l'implémente est celui du verbe `play` — pas celui qu'une
    // modalité choisit (`RestrictionHandler`).
    if !restriction_applies(node)
        && asked::node_verb(node) == Some(Verb::Play)
        && let Some(role) = later(state, resolution, ability, node, at, book, line, chance)?
    {
        return Ok(Some(role.to_owned()));
    }
    Ok(None)
}

/// `PlayHandler::later()` (E8/2.23) : un Gear joué demande son porteur une fois sa carte choisie — le
/// premier des rôles `holder` tant que `{at}.holder` n'est pas lié.
#[allow(clippy::too_many_arguments)]
fn later(
    state: &GameState,
    resolution: &Resolution,
    ability: &Ability,
    node: &Node,
    at: &str,
    book: &CardBook,
    line: &Line,
    chance: Option<&Chance>,
) -> Result<Option<&'static str>, NotPorted> {
    if bound(resolution, &format!("{at}.{HOLDER}")).is_some() {
        return Ok(None);
    }
    let context = condition::Resolving {
        state,
        book,
        effect: &resolution.effect,
        ability,
        line_index: resolution.effect.line,
        line_bearer: line.bearer.is_some(),
        next: at,
        done: &resolution.done,
        chance,
    };
    for id in designated::cards(&context, node, at, "target")? {
        for seat in &state.seats {
            for card in targets::all_cards(seat) {
                if card.id == id && targets::characteristics(book, &card.card)?.card_type == CardType::Gear {
                    return Ok(Some(HOLDER));
                }
            }
        }
    }
    Ok(None)
}

/// `Handlers::handler()` : le gestionnaire d'un nœud — celui que la modalité choisit quand elle donne une
/// interdiction, une permission ou une obligation pour un moment (`RestrictionHandler::applies()`), celui
/// de son verbe sinon.
fn restriction_applies(node: &Node) -> bool {
    let modality = asked::node_modality(node);
    if matches!(modality, Some(Modality::Can | Modality::Cannot)) {
        return true;
    }
    if modality != Some(Modality::Must) {
        return false;
    }
    matches!(node, Node::Instruction(instruction) if instruction.duration.is_some())
}

/// `VerbHandler::roles()` : les rôles que le siège choisit pour ce nœud, dans l'ordre du gestionnaire du
/// PHP. Un verbe sans gestionnaire lève au PHP (« No handler executes the verb « %s ». ») — garde
/// défensive ici.
fn roles(node: &Node) -> Result<Vec<&'static str>, NotPorted> {
    let Node::Instruction(instruction) = node else {
        return Err(NotPorted::new(format!(
            "No handler executes the verb of « {} ».",
            asked::node_text(node)
        )));
    };
    if restriction_applies(node) {
        // `RestrictionHandler::roles()` : le rôle que la passivité choisit.
        let role = if instruction.passive == Some(true) {
            "target"
        } else {
            "actor"
        };
        return Ok(span_role(node, role));
    }
    match instruction.verb {
        Verb::Choose => Ok(vec!["target"]),
        Verb::Move | Verb::Set | Verb::Swap => Ok(vec!["target", "object"]),
        Verb::Have | Verb::Use => Ok(span_role(node, "actor")),
        Verb::GainPower | Verb::LosePower => {
            let mut roles = span_role(node, "actor");
            if targets::measured_form(instruction).is_some() {
                roles.push(MEASURED);
            }
            Ok(roles)
        }
        Verb::Play => Ok(if next_program(instruction) {
            vec![]
        } else {
            chosen(node)
        }),
        Verb::Steal => Ok(if fewer(instruction) {
            vec!["actor"]
        } else {
            chosen(node)
        }),
        Verb::Draw | Verb::Equip | Verb::Ignore | Verb::Pay | Verb::Search => Ok(vec![]),
        Verb::Add
        | Verb::Adjust
        | Verb::BottomDeck
        | Verb::Call
        | Verb::Defeat
        | Verb::Discard
        | Verb::Give
        | Verb::LookAt
        | Verb::Ready
        | Verb::Spend
        | Verb::Increase
        | Verb::Decrease
        | Verb::Reroll
        | Verb::Return
        | Verb::Reveal
        | Verb::Sell
        | Verb::Trash => Ok(chosen(node)),
        verb => Err(NotPorted::new(format!(
            "No handler executes the verb « {} ».",
            verb_name(verb)
        ))),
    }
}

/// `NodeForm::chosen()` : le rôle `target` quand son nœud demande un choix (1.8), aucun sinon.
fn chosen(node: &Node) -> Vec<&'static str> {
    span_role(node, "target")
}

/// Les rôles d'un rôle dont le nœud a un span (`TargetSpan::of()` non nul).
fn span_role(node: &Node, role: &'static str) -> Vec<&'static str> {
    match designated::role_of(node, role) {
        Some(target) if TargetSpan::of(Some(&target)).is_some() => vec![role],
        _ => vec![],
    }
}

/// `ChooseHandler::asksOption()` : « choose a card type » — une option, pas des cibles.
fn asks_option(node: &Node) -> bool {
    let Node::Instruction(instruction) = node else {
        return false;
    };
    instruction.verb == Verb::Choose
        && designated::role_of(node, "target").is_some_and(|target| {
            target.types.as_deref() == Some([TargetType::CardType].as_slice())
                && target.quantifier == Some(Quantifier::A)
        })
}

/// `Gestures::nextProgram()` : « your next Program » — `minimum` est typé entier dans le CardAst : absent
/// il vaut 1 (`?? 1`), présent il est entier, si bien que le test du PHP est toujours vrai.
pub(crate) fn next_program(instruction: &Instruction) -> bool {
    instruction.verb == Verb::Play
        && instruction.actor.as_ref().is_some_and(|actor| {
            actor.quantifier == Some(Quantifier::Next)
                && actor.owner == Some(Owner::You)
                && actor.types.as_deref() == Some([TargetType::Program].as_slice())
        })
        && instruction
            .cost_change
            .as_ref()
            .and_then(|change| change.value)
            .is_some()
}

/// `StealHandler::fewer()` : « steal fewer Gigs » — c'est l'acteur qui se choisit.
fn fewer(instruction: &Instruction) -> bool {
    instruction.amount.as_ref().and_then(|amount| amount.fewer) == Some(true)
}

/// Le nom d'un verbe comme le JSON du CardAst l'écrit (`win_fight`).
pub(crate) fn verb_name(verb: Verb) -> String {
    match serde_json::to_value(verb) {
        Ok(serde_json::Value::String(name)) => name,
        _ => format!("{verb:?}"),
    }
}

/// La fiche qui portera un verbe que ces fiches ne portent pas — aucune : les verbes de zone (3.21),
/// du terrain (3.22), des Gigs et des Eddies (3.23) et de choix et de permission (3.24) sont tous
/// servis ; les verbes d'événement ne sont jamais des instructions résolues (garde défensive).
fn fiche_of(_verb: Verb) -> Option<&'static str> {
    None
}

/// `Executor::taken()` d'une instruction passée over : le pas `resolve_instruction`, ce qu'il montre.
fn taken(state: GameState, effect: &EffectInstance, revealed: Revealed) -> StepTaken {
    StepTaken {
        step: ImposedStep::Effect(EffectStep::ResolveInstruction),
        seat: Some(effect.controller),
        state,
        revealed,
        draws: Vec::new(),
        skipped: Vec::new(),
    }
}

/// `Executor::prevented()` (E8/2.21, ADR 0528) : « the Gig isn't stolen » — rien n'est fait ici ; l'instruction
/// lie le Gig de l'événement, ce qui fait le remplacement appliqué, et le vol laisse ce dé à sa place.
fn prevented(
    state: GameState,
    resolution: &Resolution,
    node: &Node,
    at: &str,
    line: &Line,
) -> Result<StepTaken, NotPorted> {
    let Node::Instruction(instruction) = node else {
        return Err(NotPorted::new(
            "« the Gig isn't stolen » sur un nœud qui n'est pas une instruction".to_owned(),
        ));
    };
    let effect = &resolution.effect;
    let Some((place, _)) = super::replacement::event(line) else {
        return Err(NotPorted::new("A replacement waits for « would ».".to_owned()));
    };
    // `$prevented = $context->bound($event . '.target')` — nul, `?? []` du PHP sur ses cartes et ses dés.
    let prevented = bound(resolution, &format!("{place}.target"));
    let binding = Binding {
        at: at.to_owned(),
        cards: prevented.map(|bound| bound.cards.clone()).unwrap_or_default(),
        dice: prevented.map(|bound| bound.dice.clone()).unwrap_or_default(),
        seats: Vec::new(),
        amount: None,
        option: None,
    };
    let mut done = resolution.done.clone();
    done.push(binding);
    let moved = moved(state, effect, paths::after(at), done);
    Ok(StepTaken {
        step: ImposedStep::Effect(EffectStep::ResolveInstruction),
        seat: Some(effect.controller),
        state: moved,
        revealed: Revealed::PreventedInstruction {
            effect: effect.id,
            at: at.to_owned(),
            verb: verb_name(instruction.verb),
        },
        draws: Vec::new(),
        skipped: Vec::new(),
    })
}

/// `Executor::finish()` : plus d'instruction — l'effet cesse de se résoudre (10.11.3, 10.2.5). Une ligne de
/// remplacement finit par `Replacements::finished()` : sa marque décidée, appliquée quand sa dernière
/// instruction a été faite (fiche 3.26).
fn finish(state: GameState, resolution: &Resolution, line: &Line, book: &CardBook) -> Result<StepTaken, NotPorted> {
    let effect = &resolution.effect;
    if line.genre == LineGenre::Replacement {
        let (finished, replacement) = super::replacement::finished(state, resolution, line)?;
        return Ok(StepTaken {
            step: ImposedStep::Effect(EffectStep::FinishEffect),
            seat: Some(effect.controller),
            state: finished,
            revealed: Revealed::FinishEffect {
                effect: effect.id,
                card: effect.source.id.clone(),
                printed: effect.source.card.clone(),
                program: None,
                replacement: Some(replacement),
            },
            draws: Vec::new(),
            skipped: Vec::new(),
        });
    }
    let (finished, program) = held_finished(state, resolution, book)?;
    Ok(StepTaken {
        step: ImposedStep::Effect(EffectStep::FinishEffect),
        seat: Some(effect.controller),
        state: finished,
        revealed: Revealed::FinishEffect {
            effect: effect.id,
            card: effect.source.id.clone(),
            printed: effect.source.card.clone(),
            program,
            replacement: None,
        },
        draws: Vec::new(),
        skipped: Vec::new(),
    })
}

/// `Held::finished()` : l'effet cesse de se résoudre ; plus personne ne résout quand rien n'est en attente
/// (10.14.1) ; un Program tenu par aucune zone et par aucun autre effet entre au trash de son propriétaire (4.14.2),
/// ou sous son deck quand un « Bottom-deck it after you play it » le nomme (11.15.3) — servi depuis la
/// fiche 3.21 par [`after_played`].
fn held_finished(
    mut state: GameState,
    resolution: &Resolution,
    book: &CardBook,
) -> Result<(GameState, Option<RevealedProgram>), NotPorted> {
    let before = crate::invariants::held_cards(&state);
    // E8/2.23.1 : la mémoire d'un Program — ce que l'effet qui finit a lié est donné aux effets en attente de la
    // même carte, chaque place préfixée par sa ligne.
    remembered(&mut state, resolution);
    state.effects.resolving = None;
    if state.effects.pending.is_empty() {
        state.effects.resolver = None;
    }
    let after = crate::invariants::held_cards(&state);

    // Le PHP parcourt `array_diff_key($before, $after)` et rend au premier : une seule carte peut être tenue par
    // l'effet qui finit.
    if let Some(card) = before.iter().find(|card| !after.iter().any(|one| one.id == card.id)) {
        // « Bottom-deck it after you play it » (11.15.3, E8/2.23.5) : l'effet à durée qui nomme la carte
        // l'envoie sous le deck de son propriétaire AU LIEU du trash (FAQ A160 : il n'y entre jamais) —
        // servi depuis la fiche 3.21.
        if let Some(rank) = after_played(&state, &card.id, book)? {
            state.effects.lasting.remove(rank);
            let (id, printed, owner) = (card.id.clone(), card.card.slug().to_owned(), card.owner);
            let mut card = card.clone();
            card.face_up = false;
            state.seats[owner as usize].zones.deck.push(card);
            return Ok((
                state,
                Some(RevealedProgram {
                    card: id,
                    printed,
                    to: "bottom",
                }),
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
                printed: card.card.slug().to_owned(),
                to: "trash",
            }),
        ));
    }
    Ok((state, None))
}

/// `Held::afterPlayed()` : le rang de l'effet à durée que « Bottom-deck it after you play it » a écrit
/// pour la carte ([`BottomDeckHandler::afterPlay`], fiche 3.21) — le nœud à SA place, dans la ligne de
/// sa carte source, est la forme `after` du verbe `bottom_deck`. `None` quand aucun ne la nomme.
fn after_played(state: &GameState, card: &str, book: &CardBook) -> Result<Option<usize>, NotPorted> {
    for (rank, lasting) in state.effects.lasting.iter().enumerate() {
        if !lasting.cards.iter().any(|one| one == card) {
            continue;
        }
        let ast = book
            .card_of(&lasting.source.card)
            .ok_or_else(|| NotPorted::new(format!("la carte `{}`, absente du corpus suivi", lasting.source.card)))?;
        // `foreach ($abilities->abilities($one->source->card)->lines as $line)` : seule la ligne de
        // l'effet à durée est lue, son ability nulle ne donne aucun nœud.
        for line in &ast.ast.lines {
            if line.index != lasting.line {
                continue;
            }
            let Some(ability) = line.ability.as_ref() else {
                continue;
            };
            if let Some(Node::Instruction(instruction)) = paths::node(ability, &lasting.at)
                && zone_verbs::after_play(instruction)
            {
                return Ok(Some(rank));
            }
        }
    }
    Ok(None)
}

/// `Held::remembered()` : les effets en attente, ceux de la même carte tenue recevant ce que l'effet qui finit a
/// lié — chaque place préfixée par sa ligne (`lines.0.effects.0`).
fn remembered(state: &mut GameState, resolution: &Resolution) {
    let source = &resolution.effect.source;
    if source.zone.is_some() {
        return;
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
    for effect in &mut state.effects.pending {
        if effect.source.id == source.id && effect.source.zone.is_none() {
            effect.bound.extend(given.iter().cloned());
        }
    }
}
