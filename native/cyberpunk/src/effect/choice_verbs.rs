//! Les verbes de choix et de permission (fiche 3.24), portés depuis
//! `src/Plugin/CyberpunkTCG/Game/Effect/Handler/` : `ChooseHandler` (`choose`), `UseHandler` (`use`),
//! `IgnoreHandler` (`ignore`) et `RestrictionHandler` — le gestionnaire que la MODALITÉ choisit
//! (`Handlers::handler()`) quand une instruction donne une interdiction, une permission ou une obligation
//! pour un moment, quel que soit son verbe. Chaque gestionnaire reproduit sa lecture du PHP, messages
//! compris ; ce qu'il lirait et que le Rust ne porte pas encore rend `NotPorted` en nommant la fiche qui
//! le portera.
//!
//! **La frontière de cette fiche** (PHP à l'appui, `RestrictionHandler` et `Handlers::handler()`) : ce
//! port sert le verbe `restriction` qui ÉCRIT — `RestrictionHandler::resolve()` écrit l'effet à durée
//! (`effects.lasting`, son `amount` nul, le nœud à `at` disant ce qu'il interdit) et lie les pièces que
//! son rôle désigne. La restriction LUE par un autre geste (`Restrictions`, `PassRules`, `StealRules`,
//! `Turn\Fight`, `OrientHandler::turnable`, et `AttackPermits::forbidding()` / `restricted()` / `grants()` /
//! `obliged()` qui délèguent à `Restrictions`) est servie depuis la fiche 3.27 par
//! [`crate::turn::restrictions`], pour ce qu'un effet à durée écrit comme pour une ligne persistante.
//! Servi depuis la fiche 3.25, livrée : ce que l'effet écrit fait lire ensuite (`Persistents::useCost()`
//! pour le {Go Solo} de `use`).
//!
//! **Ce que ces verbes lisent et qui reste « non porté »**, chaque garde nommant sa fiche :
//!
//! | Garde | Ce que le PHP lirait | Fiche |
//! |---|---|---|
//! | un déclencheur créé (`EffectNodes::delayed`), que `ignore` ne peut rencontrer qu'en attente | sa création et sa durée | servi depuis la 3.27 (borné et création simple, [`crate::effect::executor`]) |

use crate::cards::ast::{
    Allegiance, BoundTiming, CardType, Comparison, Duration, Filter, Instruction, Keyword, Modality, Node, OnlyEvent,
    Property, Quantifier, Quantity, Ref, State, Target, TargetType, Verb,
};
use crate::cards::keys::Keyed;
use crate::referee::{InstructionBody, NotPorted};
use crate::state::{Binding, DieIdentity, EffectDuration, EffectInstance, GameState, LastingEffect};
use crate::turn::rival_units;

use super::condition::{Frame, Resolving};
use super::forms::{self, Unread};
use super::handlers::VerbHandler;
use super::target_rules::TargetSpan;
use super::verbs::{Resolved, wrap};
use super::{ability, asked, designated, executor, verbs};

/// Les gestionnaires des verbes de choix et de permission : ce que chacun ne lit pas d'une instruction, et ce qu'il
/// fait ([`super::handlers`]). Une instruction que la modalité confie à `RestrictionHandler` est lue par
/// [`restriction_unread`] et servie par [`restriction`], quel que soit son verbe.
pub const HANDLERS: &[VerbHandler] = &[
    VerbHandler {
        verb: Verb::Choose,
        unread: choose_unread,
        resolve: |state, frame, _, _, at| Ok(wrap(choose(state, frame, at)?)),
    },
    VerbHandler {
        verb: Verb::Use,
        unread: use_unread,
        resolve: |state, frame, instruction, node, at| Ok(wrap(use_verb(state, frame, node, instruction, at)?)),
    },
    VerbHandler {
        verb: Verb::Ignore,
        unread: ignore_unread,
        resolve: |state, frame, _, _, at| Ok(wrap(ignore(state, frame, at)?)),
    },
];

/// « choose a card type », et rien d'autre : ce gestionnaire ne lit pas de condition.
fn choose_unread(instruction: &Instruction) -> Unread {
    if !executor::asks_option(instruction) {
        return Some("choose: its target".to_owned());
    }
    let extra = instruction.beyond(&["modality", "link", "target"]);

    (!extra.is_empty()).then(|| format!("choose: « {} »", extra.join(", ")))
}

/// « A friendly Legend may use {Go Solo} for N €$ less this turn ».
fn use_unread(instruction: &Instruction) -> Unread {
    let legend = |actor: &Target| {
        actor.quantifier == Some(Quantifier::A)
            && forms::typed(actor, &[TargetType::Legend])
            && actor.allegiance == Some(Allegiance::Friendly)
            && actor.only(&["quantifier", "allegiance", "types"])
    };
    let read = instruction.keyword == Some(Keyword::GoSolo)
        && instruction.duration == Some(Duration::ThisTurn)
        && instruction
            .cost_change
            .as_ref()
            .is_some_and(|change| change.value.is_some())
        && instruction.actor.as_ref().is_some_and(legend);
    if !read {
        return Some(format!("use: « {} »", instruction.text));
    }

    forms::node(instruction, &["actor", "keyword", "costChange", "minimum", "duration"])
}

/// « ignore the result » ; ce gestionnaire ne lit pas de condition.
fn ignore_unread(instruction: &Instruction) -> Unread {
    let result =
        |target: &Target| forms::typed(target, &[TargetType::Result]) && target.only(&["quantifier", "types"]);
    let read = instruction.target.as_ref().is_some_and(result) && instruction.only(&["modality", "link", "target"]);

    forms::read_or(read, "ignore: its object")
}

/// `ChooseHandler::resolve()` — le verbe `choose` dans sa seule forme lue : « choose a card type »
/// (10.31, FAQ A176). Le type choisi est lu dans la liaison à `{at}.target` (son `option`, le rang dans
/// `CardType::cases()` du PHP — Legend, Unit, Gear, Program), répété à `{at}` par une liaison qui ne
/// porte que lui, et montré sous `chosen` ; une liaison sans option, ou d'un rang hors des quatre types,
/// ne lie rien et montre `chosen` nul (le PHP lit `CardType::cases()[$option] ?? null`).
fn choose(state: GameState, frame: &Frame, at: &str) -> Result<Resolved, NotPorted> {
    let context = &frame.on(&state);
    let option = context
        .bound(&format!("{at}.target"))
        .and_then(|binding| binding.option);
    // `CardType::cases()` du PHP : Legend, Unit, Gear, Program — l'ordre de la liaison, jamais celui de
    // la déclaration Rust.
    const CASES: [CardType; 4] = [CardType::Legend, CardType::Unit, CardType::Gear, CardType::Program];
    let chosen = option.and_then(|rank| usize::try_from(rank).ok().and_then(|rank| CASES.get(rank)).copied());
    let binding = chosen.map(|_| Binding {
        at: at.to_owned(),
        cards: Vec::new(),
        dice: Vec::new(),
        seats: Vec::new(),
        amount: None,
        option,
    });

    Ok(Resolved {
        state,
        binding,
        body: InstructionBody::Chosen {
            type_: chosen.map(card_type_value),
        },
        skipped: Vec::new(),
    })
}

/// La `value` du `case` PHP `CardType` — capitalisée (`Legend`, pas `legend`).
fn card_type_value(type_: CardType) -> &'static str {
    match type_ {
        CardType::Legend => "Legend",
        CardType::Unit => "Unit",
        CardType::Gear => "Gear",
        CardType::Program => "Program",
    }
}

/// `UseHandler::resolve()` — le verbe `use` dans sa seule forme lue : « A friendly Legend may use
/// {Go Solo} for -2 €$ this turn » (Nocturne Op55 N1). La Legend choisie (le rôle `actor`) est nommée
/// par un effet à durée `this_turn`, son `amount` nul — seul le €$ que son {Go Solo} coûte change, lu par
/// `Persistents::useCost()` (fiche 3.25, livrée) —, liée à `{at}` et montrée sous `used`. Aucune Legend, rien
/// n'est écrit ni lié (10.6.1).
fn use_verb(
    state: GameState,
    frame: &Frame,
    node: &Node,
    instruction: &Instruction,
    at: &str,
) -> Result<Resolved, NotPorted> {
    let context = &frame.on(&state);
    let cards = designated::cards(context, node, at, "actor")?;
    if cards.is_empty() {
        return Ok(Resolved {
            state,
            binding: None,
            body: InstructionBody::Nothing,
            skipped: Vec::new(),
        });
    }
    let effect = context.effect;
    let lasting = LastingEffect {
        source: effect.source.clone(),
        controller: effect.controller,
        line: effect.line,
        at: at.to_owned(),
        cards: cards.clone(),
        amount: None,
        duration: EffectDuration::ThisTurn,
        while_: None,
        turn: context.state.turn,
    };
    let mut state = state;
    state.effects.lasting.push(lasting);

    Ok(Resolved {
        state,
        binding: Some(verbs::binding(at, cards.clone())),
        body: InstructionBody::Used {
            cards,
            keyword: instruction.keyword.map(verbs::keyword_name),
        },
        skipped: Vec::new(),
    })
}

/// `IgnoreHandler::resolve()` — le verbe `ignore` : « you may ignore the result and reroll it once »
/// (Kerry Eurodyne: Axe, Attitude, Audience). Le résultat du jet que le déclencheur de la ligne a entendu
/// (les dés liés à `triggers.N.event.target`) cesse de compter : les effets que CE jet a rendus en
/// attente en sont retirés (10.11.2), ceux dont le déclencheur attend un `roll` et a lié l'un de ces dés
/// — un min ou un max roulé puis écarté ne tire rien (FAQ A147). Les dés sont liés à `{at}` et le compte
/// des effets retirés montré sous `ignored`. Aucun dé entendu, rien n'est fait (10.6.1).
fn ignore(state: GameState, frame: &Frame, at: &str) -> Result<Resolved, NotPorted> {
    let context = &frame.on(&state);
    let mut dice: Vec<DieIdentity> = Vec::new();
    for (index, _) in context.ability.triggers.iter().enumerate() {
        if let Some(bound) = context.bound(&format!("triggers.{index}.event.target")) {
            dice.extend(bound.dice.iter().cloned());
        }
    }
    if dice.is_empty() {
        return Ok(Resolved {
            state,
            binding: None,
            body: InstructionBody::Nothing,
            skipped: Vec::new(),
        });
    }
    let mut kept: Vec<EffectInstance> = Vec::new();
    for pending in &context.state.effects.pending {
        if !rolled(context, pending, &dice)? {
            kept.push(pending.clone());
        }
    }
    let ignored = context.state.effects.pending.len() - kept.len();
    let mut state = state;
    state.effects.pending = kept;

    Ok(Resolved {
        state,
        binding: Some(Binding {
            at: at.to_owned(),
            cards: Vec::new(),
            dice,
            seats: Vec::new(),
            amount: None,
            option: None,
        }),
        body: InstructionBody::Ignored {
            ignored: ignored as i64,
        },
        skipped: Vec::new(),
    })
}

/// `IgnoreHandler::rolled()` : l'effet en attente a-t-il été rendu pending par un jet de l'un de ces dés
/// — son déclencheur attend un `roll` et a lié un dé de même propriétaire et de même forme. Un effet sans
/// déclencheur n'est jamais retiré ; le lecteur des capacités (`$context->abilities`) est toujours là
/// ici, le PHP le tenant nul d'un moteur composé d'une seule ligne.
fn rolled(context: &Resolving, pending: &EffectInstance, dice: &[DieIdentity]) -> Result<bool, NotPorted> {
    let Some(trigger_index) = pending.trigger else {
        return Ok(false);
    };
    let Ok(trigger_index) = usize::try_from(trigger_index) else {
        return Ok(false);
    };
    let place = format!("triggers.{trigger_index}.event.target");
    // `foreach ($context->abilities->abilities($pending->source->card)->lines as $line)` : le PHP lève
    // sur une carte sans artefact, ici un « non porté » qui le dit.
    for line in ability::lines(context.book, &pending.source.card)? {
        if line.index != pending.line {
            continue;
        }
        let Some(ability) = line.ability.as_ref() else {
            continue;
        };
        let Some(trigger) = ability.triggers.get(trigger_index) else {
            continue;
        };
        // `AbilityTrigger::eventVerbs()` : les verbes du tableau brut, `[]` pour un déclencheur non lu.
        let verbs = designated::event_verbs(trigger).unwrap_or(&[]);
        if !verbs.contains(&Verb::Roll) {
            continue;
        }
        for binding in &pending.bound {
            if binding.at != place {
                continue;
            }
            for die in &binding.dice {
                if dice
                    .iter()
                    .any(|ignored| ignored.owner == die.owner && ignored.shape == die.shape)
                {
                    return Ok(true);
                }
            }
        }
    }
    Ok(false)
}

/// `RestrictionHandler::unread()` : la pièce qu'une restriction nomme, puis la forme de ce qu'elle interdit, permet ou
/// impose. Le PHP n'a qu'un message pour tout refus.
pub(crate) fn restriction_unread(instruction: &Instruction) -> Unread {
    let keys = [
        "modality",
        "link",
        "condition",
        "actor",
        "target",
        "duration",
        "passive",
        "inFight",
        "bound",
    ];
    let role = if instruction.passive == Some(true) {
        &instruction.target
    } else {
        &instruction.actor
    };
    let read = instruction.only(&keys)
        && role.as_ref().is_some_and(|piece| restricts(piece, instruction.verb))
        && restriction_read(instruction);

    (!read).then(|| format!("« {} »: its link or its modality", instruction.text))
}

/// `RestrictionHandler::designates()` : une pièce reprise, une Unit choisie, ou la classe dont un vol est interdit.
fn restricts(piece: &Target, verb: Verb) -> bool {
    if let Some(reference) = piece.reference {
        return matches!(reference, Ref::It | Ref::Them) && piece.antecedent.is_some();
    }
    if TargetSpan::of(Some(piece)).is_some() {
        return piece.quantifier == Some(Quantifier::A)
            && forms::typed(piece, &[TargetType::Unit])
            && piece.only(&["quantifier", "allegiance", "types"]);
    }

    verb == Verb::Steal && piece.allegiance.is_some() && piece.only(&["allegiance", "types"])
}

/// `RestrictionHandler::formRead()` : ce que chaque verbe interdit, permet ou impose, et pour combien de temps.
fn restriction_read(instruction: &Instruction) -> bool {
    let (duration, target) = (instruction.duration, instruction.target.as_ref());
    let in_force = matches!(duration, Some(Duration::ThisTurn | Duration::UntilYourNextTurn));
    match (instruction.verb, instruction.modality) {
        (Verb::Attack | Verb::Ready, Some(Modality::Cannot)) => in_force && target.is_none(),
        (Verb::Attack, Some(Modality::Must)) => duration == Some(Duration::NextTurn) && target.is_none(),
        (Verb::Attack, Some(Modality::Can)) => {
            target.is_some_and(|target| permits(duration, target))
                || (duration.is_none() && next_attack(instruction) && target.is_some_and(ready_units))
        }
        (Verb::Defeat, Some(Modality::Cannot)) => {
            (duration == Some(Duration::ThisTurn) && instruction.in_fight == Some(true)) || spares(instruction)
        }
        (Verb::Steal, Some(Modality::Cannot)) => in_force && target.is_some_and(spared_gigs),
        _ => false,
    }
}

/// `RestrictionHandler::readyUnits()` : « ready Units », rivales par la règle (11.4).
fn ready_units(target: &Target) -> bool {
    forms::typed(target, &[TargetType::Unit])
        && target.states.as_deref() == Some([State::Ready].as_slice())
        && target.allegiance_by_rule.is_some()
        && target.only(&["types", "states", "allegianceByRule"])
}

/// `RestrictionHandler::permission()` : attaquer des Units rivales ce tour, ou celles qui sont dépensées le tour où
/// l'attaquante est jouée.
fn permits(duration: Option<Duration>, target: &Target) -> bool {
    if !forms::typed(target, &[TargetType::Unit]) || target.allegiance != Some(Allegiance::Rival) {
        return false;
    }
    match duration {
        Some(Duration::ThisTurn) => rival_units(target),
        Some(Duration::TurnPlayed) => target.states.as_deref() == Some([State::Spent].as_slice()),
        _ => false,
    }
}

/// `StealFilter::unread()` : « friendly Gigs », et des valeurs comparées à la power de qui les vole.
fn spared_gigs(target: &Target) -> bool {
    let against_power = |filter: &Filter| {
        let power = |reference: &Quantity| {
            let of = reference.of.as_deref().and_then(|of| of.reference);
            reference.property == Property::Power && of == Some(Ref::Their)
        };
        filter.property == Some(Property::Value)
            && matches!(
                filter.comparison,
                Some(Comparison::Gt | Comparison::Ge | Comparison::Lt | Comparison::Le | Comparison::Eq)
            )
            && filter.reference.as_ref().is_some_and(power)
    };

    forms::typed(target, &[TargetType::Gig])
        && target.allegiance == Some(Allegiance::Friendly)
        && target.only(&["filters", "allegiance", "types"])
        && target.filters.iter().flatten().all(against_power)
}

/// `RestrictionHandler::resolve()` — le gestionnaire que la modalité choisit (`Handlers::handler()`)
/// quand l'instruction donne une interdiction, une permission ou une obligation pour un moment
/// (`RestrictionHandler::applies()`) : il ÉCRIT l'effet à durée (`effects.lasting`, son `amount` nul, le
/// nœud à `at` disant ce qu'il interdit), nommant les pièces que son rôle désigne — choisies (« a rival
/// Unit »), reprises (« It »), ou aucune pour une classe (« rival Units ») —, liées à `{at}` et montrées
/// sous `restricted`. Il survit à sa source (FAQ A58, A294). Aucune pièce désignée hors d'une classe,
/// rien n'est écrit ni lié (FAQ A184).
///
/// Ce que ce port ne fait PAS : lire la restriction écrite — servie depuis la fiche 3.27
/// (`Restrictions`, `AttackPermits`, `PassRules`, `StealRules`, `Turn\Fight`,
/// [`crate::turn::restrictions`]), pour ce qu'un effet à durée écrit comme pour une ligne persistante
/// (lue par `Persistents::active()`, fiche 3.25).
pub fn restriction(state: GameState, frame: &Frame, node: &Node, at: &str) -> Result<Resolved, NotPorted> {
    let context = &frame.on(&state);
    let Node::Instruction(instruction) = node else {
        return Err(NotPorted::new(format!(
            "« {} » n'est pas une instruction (garde défensive)",
            asked::node_text(node)
        )));
    };
    // `RestrictionHandler::role()` : la pièce vaincue pour une passivité (« can't be defeated »), l'acteur
    // sinon.
    let role = if instruction.passive == Some(true) {
        "target"
    } else {
        "actor"
    };
    let piece = designated::role_of(node, role);
    // Une classe (« rival Units ») : ni span ni `ref` — rien n'est désigné, l'effet à durée ne nomme
    // aucune carte et se lit à chaque lecture (servi depuis la fiche 3.27).
    let class = match piece.as_ref() {
        None => true,
        Some(piece) => TargetSpan::of(Some(piece)).is_none() && piece.reference.is_none(),
    };
    // `RestrictionHandler::piece()` : « The next time this Unit attacks this turn … » — « it » est
    // l'acteur de l'événement borné, « this Unit », lu à sa place.
    let synthesized: Option<Node> = if next_attack(instruction) {
        let actor = instruction.bound.as_ref().and_then(|bound| {
            let OnlyEvent::Event(event) = &bound.event;
            event.actor.clone()
        });
        actor.map(|actor| {
            let mut piece: Instruction = (**instruction).clone();
            piece.actor = Some(actor);
            Node::Instruction(Box::new(piece))
        })
    } else {
        None
    };
    let piece_node = synthesized.as_ref().unwrap_or(node);
    let cards = if class {
        Vec::new()
    } else {
        designated::cards(context, piece_node, at, role)?
    };
    let duration = duration_of(instruction)?;
    if !class && cards.is_empty() {
        return Ok(Resolved {
            state,
            binding: None,
            body: InstructionBody::Nothing,
            skipped: Vec::new(),
        });
    }
    let effect = context.effect;
    let lasting = LastingEffect {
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

    Ok(Resolved {
        state,
        binding: Some(verbs::binding(at, cards.clone())),
        body: InstructionBody::Restricted {
            cards,
            verb: executor::verb_name(instruction.verb),
            modality: instruction.modality.map(modality_name),
            duration: duration.as_str(),
        },
        skipped: Vec::new(),
    })
}

/// La durée de l'effet écrit : `next_time_this_turn` pour une permission bornée au prochain attack
/// (`nextAttack`, ADR 0543) ou une défaite épargnée (`spares`, ADR 0702), sinon la durée du nœud lue comme
/// `EffectDuration::from()` du PHP (`RestrictionHandler::resolve()`) — quand une sous-condition stricte de
/// `next_attack` échoue, le prédicat est faux et l'instruction est SERVIE avec la durée du nœud, comme le
/// PHP. Deux durées restent un refus défensif, inatteignables : aucune forme lue par
/// `RestrictionHandler::unread()` ne les imprime (`formRead()` borne les durées à `this_turn`,
/// `until_your_next_turn`, `turn_played`, `next_turn`, `nextAttack` et `spares`), si bien que la ligne
/// serait non lue (`unparsed`) et jamais exécutée — et le recensement du corpus n'en compte aucun nœud.
/// `during_your_turn` : le PHP ÉCRIRAIT l'effet (`EffectDuration::DuringYourTurn` existe, `from()` ne
/// lève pas) — ce refus défensif garde sa raison, sans nommer de fiche (review 4.1) : aucune forme lue ne
/// l'imprime (`formRead()` borne les durées), la ligne serait `unparsed` et jamais exécutée, et le
/// recensement n'en compte aucun nœud, si bien qu'aucun cas rendu par le PHP ne peut le prouver. Sa
/// LECTURE est servie depuis la 3.27 : `Restrictions::started()` la prend en vigueur aussitôt (seul
/// `next_turn` diffère) et `Lasting::ENDED` ne la fait finir nulle part, ce que
/// [`crate::effect::lasting`] reproduit. Une durée absente : le PHP lève
/// (`EffectDuration::from('')`, `ValueError`), refus fidèle.
fn duration_of(instruction: &Instruction) -> Result<EffectDuration, NotPorted> {
    if next_attack(instruction) || spares(instruction) {
        return Ok(EffectDuration::NextTimeThisTurn);
    }
    match instruction.duration {
        Some(Duration::ThisTurn) => Ok(EffectDuration::ThisTurn),
        Some(Duration::UntilYourNextTurn) => Ok(EffectDuration::UntilYourNextTurn),
        Some(Duration::TurnPlayed) => Ok(EffectDuration::TurnPlayed),
        Some(Duration::NextTurn) => Ok(EffectDuration::NextTurn),
        Some(Duration::DuringYourTurn) => Err(NotPorted::new(format!(
            "« {} » : la durée `during_your_turn` d'une restriction (garde défensive, aucun nœud du corpus ne l'imprime ; sa lecture est servie depuis la 3.27)",
            instruction.text
        ))),
        None => Err(NotPorted::new(format!(
            "« {} » : pas de durée (le PHP lève, `EffectDuration::from('')` ; garde défensive, aucune fiche)",
            instruction.text
        ))),
    }
}

/// `RestrictionHandler::nextAttack()` : une permission bornée au prochain attack de « this Unit » ce
/// tour-ci (ADR 0543) — `bound`, son timing `next_time_this_turn`, son événement les verbes `attack`
/// seuls et l'acteur `ref: this`, sans autre clef que `kind`, `verbs`, `actor`, `text`.
pub(crate) fn next_attack(instruction: &Instruction) -> bool {
    let Some(bound) = instruction.bound.as_ref() else {
        return false;
    };
    if bound.timing != BoundTiming::NextTimeThisTurn {
        return false;
    }
    let OnlyEvent::Event(event) = &bound.event;
    event.verbs.as_slice() == [Verb::Attack]
        && event
            .actor
            .as_ref()
            .is_some_and(|actor| actor.reference == Some(Ref::This))
        && event.target.is_none()
        && event.object.is_none()
        && event.keyword.is_none()
        && event.passive.is_none()
        && event.would.is_none()
        && event.margin.is_none()
        && event.duration.is_none()
}

/// `RestrictionHandler::spares()` : « it doesn't defeat the opposing friendly Unit » (ADR 0702) — pas de
/// durée propre, l'acteur `ref: it` repris à ce que le déclencheur créé attend
/// (`effects.N.trigger.event.actor`), ce qu'il ne vainc pas `ref: opposing`.
fn spares(instruction: &Instruction) -> bool {
    if instruction.duration.is_some() {
        return false;
    }
    let Some(actor) = instruction.actor.as_ref() else {
        return false;
    };
    if actor.reference != Some(Ref::It) {
        return false;
    }
    let Some(antecedent) = actor.antecedent.as_ref() else {
        return false;
    };
    // `/^effects\.\d+\.trigger\.event\.actor$/`.
    let segments: Vec<&str> = antecedent.at.split('.').collect();
    let awaited = matches!(
        segments.as_slice(),
        ["effects", number, "trigger", "event", "actor"]
            if !number.is_empty() && number.bytes().all(|byte| byte.is_ascii_digit())
    );
    awaited
        && instruction
            .target
            .as_ref()
            .is_some_and(|target| target.reference == Some(Ref::Opposing))
}

/// La `value` du `case` PHP `Modality` — le JSON du CardAst l'écrit en snake_case.
fn modality_name(modality: Modality) -> &'static str {
    match modality {
        Modality::May => "may",
        Modality::Can => "can",
        Modality::Cannot => "cannot",
        Modality::Must => "must",
        Modality::Only => "only",
    }
}
