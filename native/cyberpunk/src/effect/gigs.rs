//! Les verbes des Gigs et des Eddies (fiche 3.23), portés depuis
//! `src/Plugin/CyberpunkTCG/Game/Effect/Handler/` : `StealHandler`, `SetHandler`, `SwapHandler`,
//! `RerollHandler`, `AdjustHandler` (`adjust`, `increase`, `decrease` — la même classe pour les trois),
//! `AddHandler`, `SellHandler` et `PayHandler`, avec `GigMoves` ([`super::gig_moves`]) les gestes sur un dé
//! et `Moves` ([`super::zone_verbs`]) le déplacement des cartes — le port de la fiche 3.21, partagé : un
//! seul `Moves::move()` Rust sert les deux fiches. Chaque gestionnaire reproduit sa lecture du PHP,
//! messages compris ; ce qu'il lirait et que le Rust ne porte pas encore rend `NotPorted` en nommant la
//! fiche qui le portera.
//!
//! **Ce que ces verbes lisent et qui reste « non porté »**, chaque garde nommant sa fiche :
//!
//! | Garde | Ce que le PHP lirait | Fiche |
//! |---|---|---|
//! | un remplacement rencontrant une action d'un `steal`, nouveau ou en attente | `Replaced::of()` puis `Replacements::pass()` (`StealHandler`) | servi depuis la 3.26 |
//! | un « steals N fewer Gig » en vigueur qui nomme l'acteur d'un `steal` | `StealsFewer::of()` (`StealHandler`) | servi depuis la 3.25 |
//! | un tirage qu'une déclaration refuse ou ne donne pas, dans un `reroll` | `Chance::between()` (`RerollHandler`) | le contrat des routes (1.5) : 400 |
//!
//! Les remplacements d'un `steal` sont servis depuis la fiche 3.26 ([`super::replacement`]) : nouveaux ou
//! en attente, ils s'ouvrent avant l'action (l'instruction est suspendue et se refera) ; décidés, une
//! marque `true` remplace l'action — le dé ne bouge pas, le corps le montre `replaced` —, une marque
//! `false` la laisse avoir lieu, et les marques de ces actions sont effacées.

use crate::cards::ast::{Allegiance, CardType, Frequency, Instruction, Node, Ref, TargetType, Verb, Zone};
use crate::cards::keys::{Keyed, id};
use crate::chance::{Chance, ChanceError, Draw, GigRoll};
use crate::effect::event::occurrence::{EventDie, Occurrence};
use crate::effect::event::seen::Seen;
use crate::pay::{Payment, Spent};
use crate::referee::{InstructionBody, NotPorted, Unserved};
use crate::state::{Binding, DieIdentity, GameState, GigDie};
use crate::turn::{steal as stealing, triggering};

use super::condition::{Frame, Resolving};
use super::forms::{self, Unread};
use super::handlers::VerbHandler;
use super::target_rules::TargetSpan;
use super::{ability, asked, designated, gig_moves, gig_values, targets, verbs, zone_verbs};

/// Les gestionnaires des verbes des Gigs et des Eddies : ce que chacun ne lit pas d'une instruction, et ce qu'il fait
/// ([`super::handlers`]). L'exécuteur a déjà résolu une ligne de remplacement (3.26) et servi une instruction que la
/// modalité confie à `RestrictionHandler` (3.24).
pub const HANDLERS: &[VerbHandler] = &[
    VerbHandler {
        verb: Verb::Steal,
        unread: steal_unread,
        resolve: steal,
    },
    VerbHandler {
        verb: Verb::Set,
        unread: two_gigs_unread,
        resolve: |state, frame, _, node, at| set(state, frame, node, at).map(verbs::wrap),
    },
    VerbHandler {
        verb: Verb::Swap,
        unread: two_gigs_unread,
        resolve: |state, frame, _, node, at| swap(state, frame, node, at).map(verbs::wrap),
    },
    VerbHandler {
        verb: Verb::Reroll,
        unread: reroll_unread,
        resolve: |state, frame, _, node, at| reroll(state, frame, node, at).map(verbs::wrap),
    },
    adjusting(Verb::Adjust),
    adjusting(Verb::Increase),
    adjusting(Verb::Decrease),
    VerbHandler {
        verb: Verb::Add,
        unread: add_unread,
        resolve: |state, frame, _, node, at| add(state, frame, node, at, zone_verbs::MoveTo::Hand).map(verbs::wrap),
    },
    VerbHandler {
        verb: Verb::Sell,
        unread: sell_unread,
        resolve: |state, frame, _, node, at| add(state, frame, node, at, zone_verbs::MoveTo::Eddies).map(verbs::wrap),
    },
    VerbHandler {
        verb: Verb::Pay,
        unread: pay_unread,
        resolve: |state, frame, instruction, _, at| pay(state, frame, instruction, at).map(verbs::wrap),
    },
];

/// `AdjustHandler` : la même classe pour ses trois verbes.
const fn adjusting(verb: Verb) -> VerbHandler {
    VerbHandler {
        verb,
        unread: adjust_unread,
        resolve: |state, frame, instruction, node, at| {
            adjust(state, frame, instruction, node, at, instruction.verb).map(verbs::wrap)
        },
    }
}

/// « steal … » des Gigs rivaux par cette pièce, ou « steals N fewer Gig » donné à une Unit choisie.
fn steal_unread(instruction: &Instruction) -> Unread {
    let target = instruction.target.as_ref();
    let gigs = target.is_some_and(|target| forms::typed(target, &[TargetType::Gig]));
    let actor = instruction.actor.as_ref();
    if instruction.amount.as_ref().and_then(|amount| amount.fewer) == Some(true) {
        let read = gigs
            && instruction.amount.as_ref().is_some_and(|amount| amount.value.is_some())
            && verbs::duration_of(instruction).is_some()
            && actor.is_some_and(|actor| forms::typed(actor, &[TargetType::Unit]))
            && TargetSpan::of(actor).is_some();
        if !read {
            return Some("steal: « fewer »".to_owned());
        }
        return forms::node(instruction, &["target", "actor", "amount", "duration"]);
    }
    let friendly = target.and_then(|target| target.allegiance) == Some(Allegiance::Friendly);
    if friendly || !gigs {
        let text = target.map_or("?", |target| target.text.as_str());
        return Some(format!("steal: its target « {text} », not rival Gigs"));
    }
    if let Some(actor) = actor.filter(|actor| !matches!(actor.reference, Some(Ref::This | Ref::It))) {
        return Some(format!("steal: its actor « {} »", actor.text));
    }

    forms::node(instruction, &["target", "actor"])
}

/// `SetHandler` et `SwapHandler` : un Gig et un autre.
fn two_gigs_unread(instruction: &Instruction) -> Unread {
    [("target", &instruction.target), ("object", &instruction.object)]
        .into_iter()
        .find_map(|(role, node)| {
            forms::one_gig(instruction, role, node.as_ref()).or_else(|| forms::target(node.as_ref(), false))
        })
        .or_else(|| forms::node(instruction, &["target", "object"]))
}

fn reroll_unread(instruction: &Instruction) -> Unread {
    if !matches!(instruction.frequency, None | Some(Frequency::Once)) {
        return Some("reroll: its frequency".to_owned());
    }

    forms::one_gig(instruction, "target", instruction.target.as_ref())
        .or_else(|| forms::node(instruction, &["target", "frequency"]))
}

fn adjust_unread(instruction: &Instruction) -> Unread {
    let amount = instruction.amount.as_ref();
    if !amount.is_some_and(|amount| amount.value.is_some() && amount.only(&["value", "upTo"])) {
        return Some(format!("{}: its amount", id(&instruction.verb)));
    }

    forms::one_gig(instruction, "target", instruction.target.as_ref())
        .or_else(|| forms::node(instruction, &["target", "amount"]))
}

/// « add … to your hand », ou « 1 more » de ce que l'instruction d'avant a montré.
fn add_unread(instruction: &Instruction) -> Unread {
    let more = instruction.amount.as_ref().is_some_and(forms::only_more);
    if instruction.to != Some(Zone::Hand) && !(more && instruction.to.is_none()) {
        return Some("add: where to".to_owned());
    }
    if (instruction.amount.is_some() && !more) || !forms::counted(instruction) {
        return Some("add: its amount".to_owned());
    }

    forms::node(
        instruction,
        &["target", "source", "from", "to", "amount", "forEach", "countedAt"],
    )
}

fn sell_unread(instruction: &Instruction) -> Unread {
    if instruction.target.is_none() {
        return Some("sell: its target".to_owned());
    }

    forms::node(instruction, &["target"])
}

fn pay_unread(instruction: &Instruction) -> Unread {
    let amount = instruction.amount.as_ref();
    if !amount.is_some_and(|amount| amount.value.is_some() && amount.only(&["value"])) {
        return Some("pay: its amount".to_owned());
    }

    forms::node(instruction, &["amount"])
}

/// `GigTarget::die()` : le dé qu'un rôle désigne — celui choisi pour lui (`choose_targets`), sinon, pour
/// un `ref`, le premier dé que la liaison de son antécédent nomme —, et le siège dont la zone de Gig le
/// tient ; `None` pour aucun.
fn gig_die(context: &Resolving, node: &Node, at: &str, role: &str) -> Result<Option<(i64, GigDie)>, NotPorted> {
    let line = ability::line(
        context.book,
        &context.effect.source.card,
        context.line_index,
        context.effect.id,
    )?;
    let asked = asked::Asked::at_resolution(context.effect, line, context.ability, at, node, context.done);
    let reading = targets::Reading::of(context.state, context.book, &asked)?;
    let Some(identity) = gig_values::chosen(&reading, role)? else {
        return Ok(None);
    };
    Ok(gig_values::located(context.state, &identity).map(|(seat, die)| (seat, die.clone())))
}

/// Une liaison à cette place, sans cartes ni sièges.
fn binding(at: &str, dice: Vec<DieIdentity>) -> Binding {
    Binding {
        at: at.to_owned(),
        cards: Vec::new(),
        dice,
        seats: Vec::new(),
        amount: None,
        option: None,
    }
}

/// `StealHandler::resolve()` — le verbe `steal` par un effet (6.8, 11.5) : les dés rivaux choisis
/// (`choose_targets`, liés à `{at}.target`) rencontrent LEURS remplacements d'abord (E8/2.21, 11.5.1.5,
/// [`super::replacement::replaced_of`]) — un remplacement rencontré s'ouvre et cette instruction attend,
/// suspendue, à être refaite ; un dé dont le vol a été remplacé ne bouge pas. Les dés qui ont lieu se
/// déplacent ENSEMBLE à la fin de la zone de Gig du contrôleur de l'effet, chacun gardant sa valeur
/// (11.5.1.2) et son propriétaire (1.7.3) ; le vol est entendu (11.5.1.7) une fois les dés déplacés.
/// La forme « steals N fewer Gig » (`amount.fewer`) n'est pas un vol : un effet à durée qui nomme l'Unit
/// choisie, écrit par [`steal_fewer`].
fn steal(
    state: GameState,
    frame: &Frame,
    instruction: &Instruction,
    node: &Node,
    at: &str,
) -> Result<verbs::Outcome, Unserved> {
    let context = &frame.on(&state);
    if instruction.amount.as_ref().and_then(|amount| amount.fewer) == Some(true) {
        // E8/2.23.1 : l'Unit choisie volera N Gigs de moins tant que dure l'effet — `PowerGift::fewer()`.
        let units = designated::cards(context, node, at, "actor")?;
        return steal_fewer(state, frame, instruction, at, units).map(verbs::wrap);
    }
    let controller = context.effect.controller;
    let actor = steal_actor(context, node, at)?;
    // `$chosen = $context->bound($at . '.target')->dice ?? []` : les dés choisis, lus bruts.
    let chosen: Vec<DieIdentity> = context
        .bound(&format!("{at}.target"))
        .map(|bound| bound.dice.clone())
        .unwrap_or_default();
    // `StealsFewer::of()` : le nombre de Gigs que l'acteur vole en moins — lecture persistante servie
    // depuis la fiche 3.25.
    let fewer = match &actor {
        None => 0,
        Some(actor) => stealing::steals_fewer(context.state, actor)?,
    };
    // `Action::steal(1 - $controller, $identity, $actor)` pour chaque dé choisi encore dans la zone adverse.
    let keep = (chosen.len() as i64 - fewer).max(0) as usize;
    let mut actions: Vec<super::replacement::Action> = Vec::new();
    for identity in chosen.iter().take(keep) {
        if let Some((seat, _)) = gig_values::located(context.state, identity)
            && seat == 1 - controller
        {
            actions.push(super::replacement::Action::steal(
                1 - controller,
                identity.clone(),
                actor.clone(),
            ));
        }
    }
    // `Replaced::of()` : chaque vol rencontre ses remplacements d'abord (E8/2.21, 11.5.1.5).
    let replaced = super::replacement::replaced_of(state, frame, &actions)?;
    if let Some(open) = replaced.open {
        // E8/2.21, 11.5.1.5 : une protection d'abord, cette instruction suspendue et refaite après.
        return Ok(verbs::Outcome {
            resolved: verbs::Resolved {
                state: replaced.state,
                binding: None,
                body: InstructionBody::Nothing,
                skipped: Vec::new(),
            },
            open: Some(open),
        });
    }
    let mut state = replaced.state;
    // Les dés des actions qui ont lieu, relus sur l'état que les marques ont laissé, puis déplacés.
    let mut moved: Vec<GigDie> = Vec::new();
    for action in &replaced.happen {
        if let Some(die) = &action.die
            && let Some((_, die)) = gig_values::located(&state, die)
        {
            moved.push(die.clone());
        }
    }
    for die in &moved {
        gig_moves::moved(&mut state, 1 - controller, controller, die);
    }
    let replaced_revealed = super::replacement::revealed_replaced(&replaced.replaced);
    if moved.is_empty() {
        // `new Resolved($state, null, $replacing->revealed())` : rien n'a bougé, le corps ne montre que
        // les actions remplacées — rien du tout quand aucune ne l'a été.
        let body = if replaced_revealed.is_empty() {
            InstructionBody::Nothing
        } else {
            InstructionBody::Gigs {
                gigs: None,
                pending: None,
                replaced: replaced_revealed,
            }
        };
        return Ok(verbs::wrap(verbs::Resolved {
            state,
            binding: None,
            body,
            skipped: Vec::new(),
        }));
    }
    // `StealHandler::heard()` : le vol entendu une fois les dés déplacés — l'acteur la pièce que
    // l'instruction nomme, else la pièce dont est la ligne (le porteur d'un Gear), else le joueur.
    let dice: Vec<EventDie> = moved
        .iter()
        .map(|die| EventDie {
            die: gig_moves::identity(die),
            value: die.value,
            seat: 1 - controller,
        })
        .collect();
    let seen = match &actor {
        None => None,
        Some(actor) => Seen::of(&state, actor)?,
    };
    let event = Occurrence {
        verb: Verb::Steal,
        seat: seen.as_ref().map(|seen| seen.seat).unwrap_or(controller),
        actor: seen,
        target: None,
        dice,
        keyword: None,
    };
    let heard = triggering::Triggering::new(frame.book).heard(state, &event, None)?;
    let gigs = moved
        .iter()
        .map(|die| gig_moves::seen(die, 1 - controller, controller, die.value))
        .collect();
    let identities = moved.iter().map(gig_moves::identity).collect();

    Ok(verbs::wrap(verbs::Resolved {
        state: heard.state,
        binding: Some(binding(at, identities)),
        body: InstructionBody::Gigs {
            gigs: Some(gigs),
            pending: Some(heard.count),
            replaced: replaced_revealed,
        },
        skipped: heard.skipped,
    }))
}

/// `StealHandler::actor()` : la pièce qui vole — celle que le rôle `actor` désigne, sinon la source si
/// elle gît au terrain ou au Legends area (le porteur d'un Gear, jamais un Program), sinon le joueur.
fn steal_actor(context: &Resolving, node: &Node, at: &str) -> Result<Option<String>, NotPorted> {
    if designated::role_of(node, "actor").is_some() {
        return Ok(designated::cards(context, node, at, "actor")?.into_iter().next());
    }
    let source = &context.effect.source;
    let Some(seat) = source.seat else {
        return Ok(None);
    };
    let zone = crate::invariants::zone_of(&context.state.seats[seat as usize], &source.id);
    if !matches!(zone, Some("field") | Some("legends")) {
        return Ok(None);
    }
    let printed = targets::characteristics(context.book, &source.card)?;
    match printed.card_type {
        CardType::Gear => Ok(designated::holder(context)),
        CardType::Program => Ok(None),
        // Le PHP sert l'identité de la source (`StealHandler::actor()`) pour une Unit ou une Legend sans
        // rôle `actor`. Aucune carte du corpus n'atteint ce bras — les six instructions `steal` du corpus
        // ont un rôle `actor` (appetite-for-destruction, chrome-fang, westbrook-netrunner), une source
        // Gear (gorilla-arms) ou Program (take-control), ou gisent dans une ligne de remplacement dont
        // l'instruction est `cannot`, servie avant le gestionnaire (`prevents()`, alt-cunningham,
        // fiche 3.26) — : garde défensive, le refus nomme ce que le PHP servirait.
        _ => Err(NotPorted::new(format!(
            "un `steal` dont la source `{}` est une Unit ou une Legend sans rôle `actor` : le PHP sert son identité (`StealHandler::actor()`), aucune carte du corpus n'atteint ce bras (garde défensive)",
            source.id
        ))),
    }
}

/// `PowerGift::fewer()` — « A rival Unit steals 1 fewer Gig this turn » (E8/2.23.1, Take Control) : le même
/// effet à durée que le don de power, son `amount` nul, ce qui est modifié se lisant dans le nœud à `at`
/// (`StealsFewer`, fiche 3.25) ; le corps sert `given` avec `fewer` à la place d'`amount`.
fn steal_fewer(
    state: GameState,
    frame: &Frame,
    instruction: &Instruction,
    at: &str,
    ids: Vec<String>,
) -> Result<verbs::Resolved, Unserved> {
    let context = &frame.on(&state);
    let mut cards = Vec::new();
    for id in ids {
        if verbs::body(context, &id)? {
            cards.push(id);
        }
    }
    let duration = verbs::duration_of(instruction).ok_or_else(|| {
        NotPorted::new(format!(
            "« {} » : pas de durée que le moteur finit (le PHP lève, `PowerGift::fewer()`)",
            instruction.text
        ))
    })?;
    if cards.is_empty() {
        return Ok(verbs::Resolved {
            state,
            binding: None,
            body: InstructionBody::Nothing,
            skipped: Vec::new(),
        });
    }
    let fewer = instruction.amount.as_ref().and_then(|amount| amount.value).unwrap_or(0);
    let effect = context.effect;
    let lasting = crate::state::LastingEffect {
        source: effect.source.clone(),
        controller: effect.controller,
        line: effect.line,
        at: at.to_owned(),
        cards: cards.clone(),
        amount: None,
        duration,
        while_: None,
        turn: context.state.turn,
    };
    let mut state = state;
    state.effects.lasting.push(lasting);

    Ok(verbs::Resolved {
        state,
        binding: Some(Binding {
            at: at.to_owned(),
            cards: cards.clone(),
            dice: Vec::new(),
            seats: Vec::new(),
            amount: None,
            option: None,
        }),
        body: InstructionBody::Given {
            cards,
            amount: None,
            keyword: None,
            fewer: Some(fewer),
            duration: duration.as_str(),
        },
        skipped: Vec::new(),
    })
}

/// `SetHandler::resolve()` — le verbe `set` (6.5) : le dé choisi montre la valeur de l'autre dé choisi,
/// à sa place. Une valeur qui n'est pas sur ses faces, ou qu'il montre déjà, ne change rien (6.5.1,
/// FAQ A212) : rien n'est lié.
fn set(state: GameState, frame: &Frame, node: &Node, at: &str) -> Result<verbs::Resolved, Unserved> {
    let context = &frame.on(&state);
    let set = gig_die(context, node, at, "target")?;
    let from = gig_die(context, node, at, "object")?;
    let (Some((seat, die)), Some((_, source))) = (set, from) else {
        return Ok(verbs::Resolved {
            state,
            binding: None,
            body: InstructionBody::Nothing,
            skipped: Vec::new(),
        });
    };
    let value = source.value;
    if value == die.value || !die.shape.allows(value) {
        return Ok(verbs::Resolved {
            state,
            binding: None,
            body: InstructionBody::Nothing,
            skipped: Vec::new(),
        });
    }
    let identity = gig_moves::identity(&die);
    let mut state = state;
    gig_moves::valued(&mut state, seat, &identity, value);

    Ok(verbs::Resolved {
        state,
        binding: Some(binding(at, vec![identity])),
        body: InstructionBody::Gigs {
            gigs: Some(vec![gig_moves::seen(&die, seat, seat, value)]),
            pending: None,
            replaced: Vec::new(),
        },
        skipped: Vec::new(),
    })
}

/// `SwapHandler::resolve()` — le verbe `swap` (6.7) : les deux dés choisis bougent EN MÊME TEMPS, chacun à
/// la fin de l'autre zone de Gig, valeur et propriétaire conservés ; un swap n'est pas un vol (6.7.2) et
/// n'entend que l'évènement `swap`. Sans dé d'un côté, rien (FAQ A113).
fn swap(state: GameState, frame: &Frame, node: &Node, at: &str) -> Result<verbs::Resolved, Unserved> {
    let context = &frame.on(&state);
    let one = gig_die(context, node, at, "target")?;
    let other = gig_die(context, node, at, "object")?;
    let (Some((from, die)), Some((to, theirs))) = (one, other) else {
        return Ok(verbs::Resolved {
            state,
            binding: None,
            body: InstructionBody::Nothing,
            skipped: Vec::new(),
        });
    };
    if from == to {
        return Ok(verbs::Resolved {
            state,
            binding: None,
            body: InstructionBody::Nothing,
            skipped: Vec::new(),
        });
    }
    let mut state = state;
    gig_moves::moved(&mut state, from, to, &die);
    gig_moves::moved(&mut state, to, from, &theirs);
    let dice = vec![
        EventDie {
            die: gig_moves::identity(&die),
            value: die.value,
            seat: from,
        },
        EventDie {
            die: gig_moves::identity(&theirs),
            value: theirs.value,
            seat: to,
        },
    ];
    let event = Occurrence {
        verb: Verb::Swap,
        seat: frame.effect.controller,
        actor: None,
        target: None,
        dice,
        keyword: None,
    };
    let heard = triggering::Triggering::new(frame.book).heard(state, &event, None)?;

    Ok(verbs::Resolved {
        state: heard.state,
        binding: Some(binding(
            at,
            vec![gig_moves::identity(&die), gig_moves::identity(&theirs)],
        )),
        body: InstructionBody::Gigs {
            gigs: Some(vec![
                gig_moves::seen(&die, from, to, die.value),
                gig_moves::seen(&theirs, to, from, theirs.value),
            ]),
            pending: Some(heard.count),
            replaced: Vec::new(),
        },
        skipped: heard.skipped,
    })
}

/// `RerollHandler::resolve()` — le verbe `reroll` (6.2, 6.2.6) : le dé choisi est roulé une fois, sa
/// nouvelle valeur tirée du hasard de la partie comme la Roll In (`between(1, faces)`, UN tirage), le dé
/// gardé à sa place et chez son propriétaire ; le jet est entendu (`roll`, FAQ A147).
fn reroll(state: GameState, frame: &Frame, node: &Node, at: &str) -> Result<verbs::Resolved, Unserved> {
    let context = &frame.on(&state);
    let Some((seat, die)) = gig_die(context, node, at, "target")? else {
        return Ok(verbs::Resolved {
            state,
            binding: None,
            body: InstructionBody::Nothing,
            skipped: Vec::new(),
        });
    };
    // `$chance = $context->chance ?? throw new \LogicException('A reroll draws from the chance of the
    // game (6.2).')` : le PHP lève une LogicException qu'aucune route n'attrape. Garde défensive —
    // l'arbitre compose toujours un hasard (`ChanceSource::for`) —, le Rust refuse au lieu de planter.
    let chance = context.chance.ok_or_else(|| {
        NotPorted::new(
            "A reroll draws from the chance of the game (6.2). (le PHP lève une LogicException, garde défensive : l'arbitre compose toujours un hasard)"
                .to_owned(),
        )
    })?;
    let rolled = draw_between(chance, context.state, die.shape.sides())?;
    // `Drawn::at()` : l'état avec un tirage de plus, puis la nouvelle valeur posée sur place.
    let mut state = state;
    state.random_draws += 1;
    let identity = gig_moves::identity(&die);
    gig_moves::valued(&mut state, seat, &identity, rolled);
    let dice = vec![EventDie {
        die: identity.clone(),
        value: rolled,
        seat,
    }];
    let event = Occurrence {
        verb: Verb::Roll,
        seat: frame.effect.controller,
        actor: None,
        target: None,
        dice,
        keyword: None,
    };
    let heard = triggering::Triggering::new(frame.book).heard(state, &event, None)?;

    Ok(verbs::Resolved {
        state: heard.state,
        binding: Some(binding(at, vec![identity])),
        body: InstructionBody::Gigs {
            gigs: Some(vec![gig_moves::seen(&die, seat, seat, rolled)]),
            pending: Some(heard.count),
            replaced: Vec::new(),
        },
        skipped: heard.skipped,
    })
}

/// `$chance->between($state, 1, $sides)` d'un `reroll` (6.2) : à graine, le tirage au rang de l'état ;
/// déclarée, `DeclaredSetupDraws::at()` rend les `gigs` du siège actif dès que le tour a commencé — c'est
/// ce que lit un `between` du tour, pas un rang ([`Chance::roll_in`], la lecture de la Roll In).
fn draw_between(chance: &Chance, state: &GameState, sides: i64) -> Result<i64, Unserved> {
    let draw = Draw {
        seed: state.seed,
        rank: u64::try_from(state.random_draws).unwrap_or_default(),
    };
    let result: Result<i64, ChanceError> = match chance {
        Chance::Seeded => chance.between(draw, 1, sides),
        Chance::Declared(_, _) if state.turn > 0 => {
            // `DeclaredGigRolls::at()` : le siège actif, ses six dés moins ceux encore dans sa Fixer area.
            let seat = state.active_seat;
            let fixer = seat
                .map(|seat| state.seats[seat as usize].zones.fixer.len())
                .unwrap_or(0);
            chance.roll_in(draw, GigRoll::of(seat, fixer), sides)
        }
        Chance::Declared(_, _) => chance.between(draw, 1, sides),
    };
    result.map_err(Unserved::Chance)
}

/// `AdjustHandler::resolve()` — les verbes `adjust`, `increase` et `decrease` (6.4) : le dé choisi (ou
/// celui qu'un `ref` nomme) change de valeur du montant choisi (`choose_number`, lié à `{at}.amount`) ou
/// imprime, signé par le verbe et la direction de la liaison ; un changement nul ou qui sortirait des
/// faces ne fait rien (6.4.3, 6.3.3) ; l'ajustement est entendu (`adjust`).
fn adjust(
    state: GameState,
    frame: &Frame,
    instruction: &Instruction,
    node: &Node,
    at: &str,
    verb: Verb,
) -> Result<verbs::Resolved, Unserved> {
    let context = &frame.on(&state);
    let located = gig_die(context, node, at, "target")?;
    let bound = context.bound(&format!("{at}.amount"));
    let amount = bound
        .and_then(|bound| bound.amount)
        .unwrap_or_else(|| instruction.amount.as_ref().and_then(|amount| amount.value).unwrap_or(0));
    let delta = gig_values::adjustment::delta(verb, amount, bound.and_then(|bound| bound.option));
    let Some((seat, die)) = located else {
        return Ok(verbs::Resolved {
            state,
            binding: None,
            body: InstructionBody::Nothing,
            skipped: Vec::new(),
        });
    };
    let value = die.value + delta;
    if delta == 0 || !die.shape.allows(value) {
        // 6.4.3, 6.3.3 : l'effet échoue — rien n'est lié, un « if you do » après est passé.
        return Ok(verbs::Resolved {
            state,
            binding: None,
            body: InstructionBody::Nothing,
            skipped: Vec::new(),
        });
    }
    let identity = gig_moves::identity(&die);
    let mut state = state;
    gig_moves::valued(&mut state, seat, &identity, value);
    let dice = vec![EventDie {
        die: identity.clone(),
        value,
        seat,
    }];
    let event = Occurrence {
        verb: Verb::Adjust,
        seat: frame.effect.controller,
        actor: None,
        target: None,
        dice,
        keyword: None,
    };
    let heard = triggering::Triggering::new(frame.book).heard(state, &event, None)?;

    Ok(verbs::Resolved {
        state: heard.state,
        binding: Some(binding(at, vec![identity])),
        body: InstructionBody::Gigs {
            gigs: Some(vec![gig_moves::seen(&die, seat, seat, value)]),
            pending: Some(heard.count),
            replaced: Vec::new(),
        },
        skipped: heard.skipped,
    })
}

/// `AddHandler::resolve()` et `SellHandler::resolve()` — les verbes `add … to your hand` (5.4) et `sell`
/// (11.12.1) : chaque carte désignée rejoint la zone de son PROPRIÉTAIRE — la main, face cachée, dernière,
/// ou l'Eddies area, face cachée et prête, dernière —, ses Gears avec elle ; une Legend y est retirée du
/// jeu à la place (4.4.1). Ce n'est pas l'action `sell_for_turn` : `soldThisTurn` n'est pas touché.
fn add(
    state: GameState,
    frame: &Frame,
    node: &Node,
    at: &str,
    to: zone_verbs::MoveTo,
) -> Result<verbs::Resolved, Unserved> {
    let context = &frame.on(&state);
    let cards = designated::cards(context, node, at, "target")?;
    let (state, moved) = zone_verbs::moves(state, &cards, to, frame.chance, frame.book)?;
    let binding = (!cards.is_empty()).then(|| Binding {
        at: at.to_owned(),
        cards,
        dice: Vec::new(),
        seats: Vec::new(),
        amount: None,
        option: None,
    });

    Ok(verbs::Resolved {
        state,
        binding,
        body: InstructionBody::Moved { moved },
        skipped: Vec::new(),
    })
}

/// `PayHandler::resolve()` — le verbe `pay` (11.11.1, 2.7) : le contrôleur de l'effet paie le montant
/// comme chaque coût du jeu se paie — ses Eddies prêts d'abord, puis ses Legends prêtes qui paient —, EN
/// ENTIER OU PAS DU TOUT (11.1.2) : à découvert, rien n'est payé et le corps vaut `['paid' => 0]` ; chaque
/// carte dépensée est un évènement `spend` entendu.
fn pay(state: GameState, frame: &Frame, instruction: &Instruction, at: &str) -> Result<verbs::Resolved, Unserved> {
    let context = &frame.on(&state);
    let amount = instruction.amount.as_ref().and_then(|amount| amount.value).unwrap_or(0);
    let seat = context.effect.controller;
    let payment = Payment::new(frame.book);
    let seat_state = &context.state.seats[seat as usize];
    // 11.1.2 : en entier ou pas du tout — le refus du `shortfall` n'est pas servi, le corps vaut `paid: 0`.
    if payment
        .shortfall(seat_state, amount, "the payment", None)
        .map_err(NotPorted::new)?
        .is_some()
    {
        return Ok(verbs::Resolved {
            state,
            binding: None,
            body: InstructionBody::Paid {
                paid: 0,
                spent: None,
                pending: None,
            },
            skipped: Vec::new(),
        });
    }
    let mut state = state;
    let spent =
        crate::pay::pay(&payment, &mut state.seats[seat as usize], amount, None).map_err(|spent| match spent {
            Spent::Short(message) | Spent::Unreadable(message) => NotPorted::new(message),
        })?;
    let heard = triggering::Triggering::new(frame.book).spent(state, &spent)?;

    Ok(verbs::Resolved {
        state: heard.state,
        binding: Some(Binding {
            at: at.to_owned(),
            cards: spent.clone(),
            dice: Vec::new(),
            seats: Vec::new(),
            amount: Some(amount),
            option: None,
        }),
        body: InstructionBody::Paid {
            paid: amount,
            spent: Some(spent),
            pending: Some(heard.count),
        },
        skipped: heard.skipped,
    })
}
