//! Les verbes du terrain (fiche 3.22), portés depuis `src/Plugin/CyberpunkTCG/Game/Effect/Handler/` :
//! `OrientHandler` (`ready`, `spend`), `DefeatHandler`, `PowerHandler` (`gain_power`, `lose_power`),
//! `GiveHandler`, `HaveHandler`, `EquipHandler`, `PlayHandler` et `CallHandler`, avec `PowerGift` le don
//! de power commun. Chaque gestionnaire reproduit sa lecture du PHP, messages compris ; ce qu'il lirait
//! et que le Rust ne porte pas encore rend `NotPorted` en nommant la fiche qui le portera.
//!
//! **Ce que ces verbes lisent et qui reste « non porté »**, chaque garde nommant sa fiche :
//!
//! | Garde | Ce que le PHP lirait | Fiche |
//! |---|---|---|
//! | `ready` sous une interdiction en vigueur | `Restrictions::forbids('ready', …)` (`OrientHandler::turnable`) | servi depuis la 3.27 ([`crate::turn::restrictions`]), ligne persistante comprise |
//! | une défaite rencontrant un remplacement, nouveau ou décidé | `Replaced::of()` puis `Replacements::pass()` (`DefeatHandler`) | servi depuis la 3.26 |
//! | une power lue sous un lecteur persistant ou un combat retenu | `CurrentPower::of()` (`DefeatHandler`, `PowerHandler`) | servi — lecteurs persistants depuis la 3.25, combat retenu depuis la 3.26 |
//! | un coût changé, une marque « your first … each turn » à écrire ou la dépense des effets « your next Program » du siège | `EffectEngine::costs()`, `Gestures::played()` puis `Gestures::next()` (`PlayACard::byEffect()` puis `enter()`) — servis depuis la 3.25 | servi |
//! | le texte d'un Program joué | `EffectEngine::program()` (`PlayACard::enter()`) | servi depuis la 3.21 ([`program::held_path`], proposition de la review 3.22) |
//!
use std::collections::BTreeMap;

use crate::cards::ast::{
    CardType, Duration, Instruction, Keyword, Node, Property, Ref, Resolution, Target, Verb, While,
};
use crate::cards::keys::{Keyed, id};
use crate::effect::event::seen::{self, Seen};
use crate::effect::persistent::{Question, self_form};
use crate::pay::{Payment, Spent, pay};
use crate::referee::{InstructionBody, InstructionDefeated, NotPorted};
use crate::state::{
    Binding, CardInstance, EffectDuration, EffectWhile, GameState, LastingEffect, Readiness, SeatState, ZoneKind,
};
use crate::turn::skipped::{Reached, SkippedEffect, SkippedGenre};
use crate::turn::{defeat, gear, play, play_rules, program, restrictions, rival_units, triggering};

use super::condition::{Frame, Resolving};
use super::forms::{self, Unread};
use super::handlers::VerbHandler;
use super::target_rules::TargetSpan;
use super::{asked, counting, designated, executor, gig_values, paths, targets};

/// Ce qu'un gestionnaire laisse — le `Resolved` du PHP : l'état, la liaison écrite à la place de
/// l'instruction (`None` quand elle n'a rien fait, 10.6.1), ce qu'elle a montré que l'état ne garde pas,
/// et les effets rencontrés sans être résolus.
pub struct Resolved {
    pub state: GameState,
    pub binding: Option<Binding>,
    pub body: InstructionBody,
    pub skipped: Vec<SkippedEffect>,
}

/// Les gestionnaires des verbes du terrain : ce que chacun ne lit pas d'une instruction, et ce qu'il fait
/// ([`super::handlers`]). L'exécuteur a déjà servi une instruction que la modalité confie à `RestrictionHandler` (3.24),
/// après `prevents()` (3.26). Un remplacement rencontré par les actions de l'instruction s'ouvre avant elle (3.26) :
/// rendu dans `Outcome::open`, l'instruction est suspendue et se refera.
pub const HANDLERS: &[VerbHandler] = &[
    VerbHandler {
        verb: Verb::Ready,
        unread: orient_unread,
        resolve: |state, frame, _, node, at| Ok(wrap(orient(state, frame, node, at, Readiness::Ready)?)),
    },
    VerbHandler {
        verb: Verb::Spend,
        unread: orient_unread,
        resolve: |state, frame, _, node, at| Ok(wrap(orient(state, frame, node, at, Readiness::Spent)?)),
    },
    VerbHandler {
        verb: Verb::Defeat,
        unread: defeat_unread,
        resolve: |state, frame, _, node, at| Ok(defeat_verb(state, frame, node, at)?),
    },
    VerbHandler {
        verb: Verb::GainPower,
        unread: power_unread,
        resolve: |state, frame, _, node, at| Ok(wrap(power(state, frame, node, at, false)?)),
    },
    VerbHandler {
        verb: Verb::LosePower,
        unread: power_unread,
        resolve: |state, frame, _, node, at| Ok(wrap(power(state, frame, node, at, true)?)),
    },
    VerbHandler {
        verb: Verb::Give,
        unread: give_unread,
        resolve: |state, frame, _, node, at| Ok(wrap(give(state, frame, node, at)?)),
    },
    VerbHandler {
        verb: Verb::Have,
        unread: have_unread,
        resolve: |state, frame, _, node, at| Ok(wrap(have(state, frame, node, at)?)),
    },
    VerbHandler {
        verb: Verb::Equip,
        unread: equip_unread,
        resolve: |state, frame, _, node, at| Ok(wrap(equip(state, frame, node, at)?)),
    },
    VerbHandler {
        verb: Verb::Play,
        unread: play_unread,
        resolve: |state, frame, _, node, at| Ok(wrap(play_verb(state, frame, node, at)?)),
    },
    VerbHandler {
        verb: Verb::Call,
        unread: call_unread,
        resolve: |state, frame, _, node, at| Ok(wrap(call(state, frame, node, at)?)),
    },
];

fn orient_unread(instruction: &Instruction) -> Unread {
    if instruction.target.is_none() {
        return Some(format!("{}: its target", id(&instruction.verb)));
    }
    if !forms::counted(instruction) {
        return Some(format!("{}: when it counts", id(&instruction.verb)));
    }

    forms::node(instruction, &["target", "forEach", "countedAt"])
}

fn defeat_unread(instruction: &Instruction) -> Unread {
    if instruction.target.is_none() {
        return Some("defeat: its target".to_owned());
    }

    forms::actor(instruction).or_else(|| forms::node(instruction, &["target", "actor"]))
}

/// « gains power equal to … » : le coût d'une carte reprise, la power de cette pièce, ou la valeur d'un Gig choisi.
fn power_unread(instruction: &Instruction) -> Unread {
    let verb = id(&instruction.verb);
    let amount = instruction.amount.as_ref().filter(|amount| amount.only(&["equalTo"]));
    let read = amount.and_then(|amount| amount.equal_to.as_ref()).is_some_and(|equal| {
        equal.of.as_deref().is_some_and(|of| match equal.property {
            Property::Cost => of.reference.is_some() && forms::target(Some(of), false).is_none(),
            Property::Power => of.reference == Some(Ref::This) && of.designates.is_none(),
            Property::Value => {
                targets::measured_form(instruction).is_some() && forms::target(Some(of), false).is_none()
            }
            _ => false,
        })
    });
    if !read {
        return Some(format!("{verb}: its amount"));
    }
    if duration_of(instruction).is_none() || instruction.counted_at != Some(Resolution::Resolution) {
        return Some(format!("{verb}: its duration"));
    }

    forms::target(instruction.actor.as_ref(), false)
        .map(|unread| format!("{verb}: {unread}"))
        .or_else(|| forms::node(instruction, &["actor", "amount", "duration", "countedAt"]))
}

/// Un mot-clef, « these effects », ou une power — chacun pour une durée que le moteur finit.
fn give_unread(instruction: &Instruction) -> Unread {
    if let Some(keyword) = instruction.keyword {
        let given = matches!(keyword, Keyword::Adrenaline | Keyword::Blocker) && duration_of(instruction).is_some();
        if !given {
            return Some("give: a keyword".to_owned());
        }
        return forms::node(instruction, &["target", "keyword", "duration"]);
    }
    if paths::gives_effects(instruction) {
        if TargetSpan::of(instruction.target.as_ref()).is_none() {
            return Some("give: these effects, to what".to_owned());
        }
        return forms::node(instruction, &["target", "object", "options"]);
    }
    if instruction.object.is_some() || instruction.options.is_some() {
        return Some("give: these effects".to_owned());
    }

    power_given_unread(instruction)
        .or_else(|| forms::node(instruction, &["target", "power", "duration", "forEach", "countedAt"]))
}

/// Ce que « give … power » et « has … power » lisent pareil : le nombre, la durée, et quand il se compte.
fn power_given_unread(instruction: &Instruction) -> Unread {
    let verb = id(&instruction.verb);
    let power = instruction.power.as_ref();
    if !power.is_some_and(|power| power.value.is_some() && power.only(&["value"])) {
        return Some(format!("{verb}: its power"));
    }
    if duration_of(instruction).is_none() {
        return Some(format!("{verb}: its duration"));
    }

    (!forms::counted(instruction)).then(|| format!("{verb}: when it counts"))
}

fn have_unread(instruction: &Instruction) -> Unread {
    if let Some(unread) = power_given_unread(instruction) {
        return Some(unread);
    }
    let fighting = |object: &Target| instruction.during == Some(While::WhileFighting) && rival_units(object);
    if !instruction.object.as_ref().is_none_or(fighting) {
        return Some("have: while it applies".to_owned());
    }
    let actor = instruction.actor.as_ref();
    if !self_form(actor) && TargetSpan::of(actor).is_none() {
        return Some("have: its piece".to_owned());
    }

    forms::node(
        instruction,
        &["actor", "power", "duration", "while", "object", "forEach", "countedAt"],
    )
}

fn equip_unread(instruction: &Instruction) -> Unread {
    if !targets::equip_narrows(instruction) {
        return Some("equip: another form than « Equip it only to … » after a play".to_owned());
    }

    forms::node(instruction, &["target", "object"])
}

/// « your next Program » moins cher ce tour, ou une carte jouée par l'effet.
fn play_unread(instruction: &Instruction) -> Unread {
    if executor::next_program(instruction) {
        if instruction.duration != Some(Duration::ThisTurn) {
            return Some("play: the next Program, another duration".to_owned());
        }
        return forms::node(
            instruction,
            &["actor", "costChange", "minimum", "duration", "forEach", "countedAt"],
        );
    }
    if instruction.target.is_none() {
        return Some("play: its target".to_owned());
    }

    forms::node(instruction, &["target", "from", "free"])
}

fn call_unread(instruction: &Instruction) -> Unread {
    if instruction.target.is_none() {
        return Some("call: its target".to_owned());
    }
    if instruction.free != Some(true) {
        return Some("call: its cost".to_owned());
    }

    forms::node(instruction, &["target", "free"])
}

/// Ce que le gestionnaire d'un verbe rend — l'instruction résolue, et le remplacement ouvert s'il y en a un
/// (fiche 3.26) : l'instruction est alors suspendue et se refera une fois le remplacement fini.
pub struct Outcome {
    pub resolved: Resolved,
    pub open: Option<super::replacement::OpenedStep>,
}

/// Une instruction résolue sans remplacement ouvert.
pub fn wrap(resolved: Resolved) -> Outcome {
    Outcome { resolved, open: None }
}

/// La zone de cartes d'un siège, mutable — les neuf zones de `Zones`, dans l'ordre de `ZoneKind`.
pub(crate) fn cards_of_mut(seat: &mut SeatState, zone: ZoneKind) -> &mut Vec<CardInstance> {
    match zone {
        ZoneKind::Hand => &mut seat.zones.hand,
        ZoneKind::Deck => &mut seat.zones.deck,
        ZoneKind::Field => &mut seat.zones.field,
        ZoneKind::Legends => &mut seat.zones.legends,
        ZoneKind::Eddies => &mut seat.zones.eddies,
        ZoneKind::Trash => &mut seat.zones.trash,
        ZoneKind::Removed => &mut seat.zones.removed,
        ZoneKind::Fixer | ZoneKind::Gig => unreachable!("une zone de dés ne tient pas de carte"),
    }
}

/// Une liaison à cette place, sans dés ni montant.
pub(crate) fn binding(at: &str, cards: Vec<String>) -> Binding {
    Binding {
        at: at.to_owned(),
        cards,
        dice: Vec::new(),
        seats: Vec::new(),
        amount: None,
        option: None,
    }
}

/// `OrientHandler::resolve()` — les verbes `ready` et `spend` (3.5, 3.6, ADR 0803) : chaque carte que le
/// rôle désigne, là où une carte a une orientation (le terrain, le Legends area, l'Eddies area) et qui
/// n'est pas déjà ainsi tournée, est tournée. Une carte déjà ainsi tournée n'est pas tournée une seconde
/// fois et ne lie rien (10.6.2). `spend` entend ensuite chaque carte tournée (`Triggering::spent()`,
/// E8/2.18) ; `ready` n'entend rien.
fn orient(state: GameState, frame: &Frame, node: &Node, at: &str, to: Readiness) -> Result<Resolved, NotPorted> {
    let context = &frame.on(&state);
    let verb = if to == Readiness::Spent { "spend" } else { "ready" };
    let designated = designated::cards(context, node, at, "target")?;
    // `OrientHandler::turnable()` : une carte qu'un effet dit « can't ready » n'est pas redressée
    // (E8/2.23.2, 2.6) ; la dépense n'est jamais interdite dans le corpus.
    let ids = if to == Readiness::Ready {
        turnable(context, designated)?
    } else {
        designated
    };
    let mut state = state;
    let mut turned: Vec<String> = Vec::new();
    for seat_index in 0..state.seats.len() {
        for zone in [ZoneKind::Field, ZoneKind::Legends, ZoneKind::Eddies] {
            let area = cards_of_mut(&mut state.seats[seat_index], zone);
            for card in area.iter_mut() {
                if card.state.is_none() || card.state == Some(to) || !ids.contains(&card.id) {
                    continue;
                }
                turned.push(card.id.clone());
                card.state = Some(to);
            }
        }
    }
    // `array_values(array_filter($ids, …))` : l'ordre des désignés, gardés seulement s'ils ont tourné.
    let turned: Vec<String> = ids.into_iter().filter(|id| turned.contains(id)).collect();
    // E8/2.18 : `spend` entend chaque carte tournée, sur l'état que la boucle a laissé.
    let (state, pending, skipped) = if to == Readiness::Spent {
        let book = play_rules::book()?;
        let heard = triggering::Triggering::new(book).spent(state, &turned)?;
        (heard.state, Some(heard.count), heard.skipped)
    } else {
        (state, None, Vec::new())
    };
    let binding = (!turned.is_empty()).then(|| binding(at, turned.clone()));

    Ok(Resolved {
        state,
        binding,
        body: InstructionBody::Turned { verb, turned, pending },
        skipped,
    })
}

/// `OrientHandler::turnable()` pour `ready` : les cartes qu'une interdiction en vigueur couvre ne sont
/// pas redressées (`Restrictions::forbids('ready', …)`, fiche 3.27 — le lecteur des restrictions, ligne
/// persistante comprise). Le PHP cherche le premier siège dont UNE zone tient la
/// carte, puis demande `forbids` pour lui ; une carte nulle part est gardée.
fn turnable(context: &Resolving, ids: Vec<String>) -> Result<Vec<String>, NotPorted> {
    let question = Question::of(context.state, play_rules::book()?);
    let mut kept = Vec::new();
    for id in ids {
        let held = context
            .state
            .seats
            .iter()
            .find(|seat| crate::invariants::zone_of(seat, &id).is_some());
        let Some(seat) = held else {
            kept.push(id);
            continue;
        };
        if restrictions::forbids(&question, Verb::Ready, &id, seat.seat, None)?.is_none() {
            kept.push(id);
        }
    }
    Ok(kept)
}

/// Le siège dont le terrain ou le Legends area tient la carte, et cette zone — `DefeatHandler::inPlay()`.
fn in_play(state: &GameState, id: &str) -> Option<(i64, ZoneKind)> {
    for seat in &state.seats {
        match crate::invariants::zone_of(seat, id) {
            Some("field") => return Some((seat.seat, ZoneKind::Field)),
            Some("legends") => return Some((seat.seat, ZoneKind::Legends)),
            _ => {}
        }
    }
    None
}

/// La carte d'identité `id` dans la zone `zone` du siège `seat` — `DefeatHandler::printed()`.
fn printed_in<'a>(state: &'a GameState, seat: i64, zone: ZoneKind, id: &str) -> Option<&'a CardInstance> {
    targets::cards_of(&state.seats[seat as usize], zone)
        .iter()
        .find(|card| card.id == id)
}

/// `DefeatHandler::resolve()` — le verbe `defeat` (11.6) : chaque pièce que le rôle désigne qui gît
/// encore au terrain ou au Legends area rencontre SES remplacements d'abord (E8/2.21, 10.25,
/// [`super::replacement::replaced_of`]) — un remplacement rencontré s'ouvre et cette instruction attend,
/// suspendue, à être refaite ; une pièce dont la défaite a été remplacée n'est pas vaincue. Chaque pièce
/// qui a lieu est vaincue par `Turn\Defeat`, le même processus que le combat ; sa power du terrain est lue
/// AVANT qu'elle ne parte (11.6.2, 10.10.1), son {DEFEATED} est atteint puis l'évènement `defeat` entendu,
/// contrôleur de l'effet qui vainc (E8/2.18). Un Gear vaincu seul ne déclenche rien : sa power n'est pas lue.
fn defeat_verb(state: GameState, frame: &Frame, node: &Node, at: &str) -> Result<Outcome, NotPorted> {
    let context = &frame.on(&state);
    let book = play_rules::book()?;
    let triggering = triggering::Triggering::new(book);
    // `DefeatHandler::actions()` : une action par pièce désignée encore en jeu.
    let mut actions: Vec<super::replacement::Action> = Vec::new();
    for id in designated::cards(context, node, at, "target")? {
        if let Some((seat, _)) = in_play(context.state, &id) {
            actions.push(super::replacement::Action::defeat(seat, &id));
        }
    }
    // `Replaced::of()` : chaque défaite rencontre ses remplacements d'abord (E8/2.21, 10.25).
    let replaced = super::replacement::replaced_of(state, frame, &actions)?;
    if let Some(open) = replaced.open {
        // E8/2.21, 10.25 : un remplacement d'abord, cette instruction suspendue et refaite après.
        return Ok(Outcome {
            resolved: Resolved {
                state: replaced.state,
                binding: None,
                body: InstructionBody::Nothing,
                skipped: Vec::new(),
            },
            open: Some(open),
        });
    }

    let mut state = replaced.state;
    let mut defeated: Vec<InstructionDefeated> = Vec::new();
    let mut skipped: Vec<SkippedEffect> = Vec::new();
    let mut pending = 0i64;
    for action in &replaced.happen {
        let id = action.card.as_deref().unwrap_or_default();
        // 10.6.2 : partie déjà — une défaite précédente de cette instruction l'a emportée avec son porteur.
        let Some((seat, zone)) = in_play(&state, id) else {
            continue;
        };
        let card = printed_in(&state, seat, zone, id)
            .ok_or_else(|| NotPorted::new(format!("{id} n'est pas dans sa zone (le PHP lève)")))?;
        let printed = play_rules::characteristics(&card.card)?;
        let gear = printed.card_type == CardType::Gear;
        // `CurrentPower::of()` sur une pièce qui n'est pas un Gear, lue avant qu'elle ne parte ; les lecteurs
        // persistants y sont lus (3.25) et le combat retenu sur une marque aussi (3.26).
        let power = if gear {
            None
        } else {
            Some(seen::current_power(&state, id)?)
        };
        // `AttackReading::piece($area, $id)` : la pièce et ses Gears tels qu'ils ÉTAIENT.
        let piece: Vec<CardInstance> = targets::cards_of(&state.seats[seat as usize], zone)
            .iter()
            .filter(|one| one.id == id || one.equipped_to.as_deref() == Some(id))
            .cloned()
            .collect();
        let before = state.clone();
        let one = defeat::of(state, seat, id)?;
        state = one.state;
        if let Some(power) = power {
            let mut powers = BTreeMap::new();
            powers.insert(id.to_owned(), power);
            let reached = triggering.reach(state, SkippedGenre::Defeated, &piece, Some(seat), &powers)?;
            // `Triggering::defeated($before, …, $id, $by)` : l'évènement entendu sur ce qu'elle ÉTAIT,
            // vaincue par le contrôleur de l'effet (10.2.2).
            let reached = reached.then(|state| triggering.defeated(&before, state, id, frame.effect.controller))?;
            state = reached.state;
            pending += reached.count;
            skipped.extend(reached.skipped);
        }
        defeated.push(InstructionDefeated {
            card: id.to_owned(),
            zone: one.zone,
            gears: one.gears,
            seat,
        });
    }
    let ids: Vec<String> = defeated.iter().map(|one| one.card.clone()).collect();
    let binding = (!ids.is_empty()).then(|| binding(at, ids));

    Ok(wrap(Resolved {
        state,
        binding,
        body: InstructionBody::Defeated {
            defeated,
            pending,
            replaced: super::replacement::revealed_replaced(&replaced.replaced),
        },
        skipped,
    }))
}

/// `PowerHandler::resolve()` — les verbes `gain_power` et `lose_power` : le montant lu à la résolution
/// (`countedAt: resolution`), signé négativement pour `lose_power`, donné pour sa durée par
/// [`power_gift`].
fn power(state: GameState, frame: &Frame, node: &Node, at: &str, lose: bool) -> Result<Resolved, NotPorted> {
    let context = &frame.on(&state);
    let amount = power_amount(context, node, at)?;
    let ids = designated::cards(context, node, at, "actor")?;
    let signed = amount.map(|amount| if lose { -amount } else { amount });
    power_gift(state, frame, node, at, ids, signed, None)
}

/// `PowerHandler::amount()` : le montant lu à la résolution — la valeur du dé mesuré choisi (FAQ A89,
/// gelée A90), la power courante de la source (10.10.1), ou le coût imprimé de la carte nommée.
fn power_amount(context: &Resolving, node: &Node, at: &str) -> Result<Option<i64>, NotPorted> {
    let Node::Instruction(instruction) = node else {
        return Ok(None);
    };
    let Some(amount) = instruction.amount.as_ref() else {
        return Ok(None);
    };
    let Some(equal) = amount.equal_to.as_ref() else {
        return Ok(None);
    };
    match equal.property {
        Property::Value => {
            // E8/2.23.1 : le Gig choisi (`Asked::MEASURED`), sa valeur maintenant, gelée (FAQ A89, A90).
            let die = context
                .bound(&format!("{at}.{}", targets::MEASURED))
                .and_then(|binding| binding.dice.first());
            let Some(die) = die else {
                return Ok(None);
            };
            Ok(gig_values::located(context.state, die).map(|(_, die)| die.value))
        }
        Property::Power => {
            let source = &context.effect.source;
            let there = source.seat.is_some_and(|seat| {
                matches!(
                    crate::invariants::zone_of(&context.state.seats[seat as usize], &source.id),
                    Some("field") | Some("legends")
                )
            });
            if there {
                // `CurrentPower::of()` — les lecteurs persistants y sont lus (3.25), le combat retenu sur une
                // marque aussi (3.26).
                seen::current_power(context.state, &source.id).map(Some)
            } else {
                Ok(source.power)
            }
        }
        Property::Cost => {
            let Some(of) = equal.of.as_deref() else {
                return Ok(None);
            };
            let actors = asked::actors(context.state, context.effect, node);
            for id in designated::referred_by(context, &actors, of)? {
                for seat in &context.state.seats {
                    for card in targets::all_cards(seat) {
                        if card.id == id {
                            return Ok(targets::characteristics(context.book, &card.card)?.cost);
                        }
                    }
                }
            }
            Ok(None)
        }
        // Le PHP tomberait dans la branche coût (`Designated::referredBy`) pour toute autre propriété :
        // aucune carte du corpus n'en porte une sur un `gain_power`/`lose_power` — garde défensive.
        _ => Err(NotPorted::new(
            "le montant `equalTo` d'une propriété autre que valeur, power ou coût (garde défensive, aucune fiche)"
                .to_owned(),
        )),
    }
}

/// `GiveHandler::resolve()` — le verbe `give` : un mot-clef donné pour sa durée (`PowerGift::keyword`,
/// E8/2.22), ou une power signée fois ce que `forEach` compte à la résolution, donnée par [`power_gift`].
/// Le `give` de « these effects » est résolu par l'exécuteur ([`super::executor`]).
fn give(state: GameState, frame: &Frame, node: &Node, at: &str) -> Result<Resolved, NotPorted> {
    let context = &frame.on(&state);
    let Node::Instruction(instruction) = node else {
        return Err(NotPorted::new(
            "un `give` qui n'est pas une instruction (garde défensive)".to_owned(),
        ));
    };
    if let Some(keyword) = instruction.keyword {
        let ids = designated::cards(context, node, at, "target")?;
        return power_gift_keyword(state, frame, node, at, ids, keyword);
    }
    let mut amount = instruction.power.as_ref().and_then(|power| power.value).unwrap_or(0);
    if instruction.for_each.is_some() {
        amount *= counting::times(context, node, at)?;
    }
    let ids = designated::cards(context, node, at, "target")?;
    power_gift(state, frame, node, at, ids, Some(amount), None)
}

/// `HaveHandler::resolve()` — le verbe `have` résolu (3.17.2, 10.23) : la power donnée pour sa durée,
/// son `forEach` compté à la résolution, son `while` le moment où elle s'applique (11.4.2.1).
fn have(state: GameState, frame: &Frame, node: &Node, at: &str) -> Result<Resolved, NotPorted> {
    let context = &frame.on(&state);
    let Node::Instruction(instruction) = node else {
        return Err(NotPorted::new(
            "un `have` qui n'est pas une instruction (garde défensive)".to_owned(),
        ));
    };
    let mut amount = instruction.power.as_ref().and_then(|power| power.value).unwrap_or(0);
    if instruction.for_each.is_some() {
        amount *= counting::times(context, node, at)?;
    }
    let ids = designated::cards(context, node, at, "actor")?;
    let while_ = instruction.during.map(|during| match during {
        While::WhileAttacking => EffectWhile::WhileAttacking,
        While::WhileFighting => EffectWhile::WhileFighting,
    });
    power_gift(state, frame, node, at, ids, Some(amount), while_)
}

/// `PowerGift::duration()` : la durée du nœud, `None` quand ce n'est pas une de celles que le moteur
/// finit (`Lasting::ENDED` — `during_your_turn` n'en est pas, et la ligne reste sautée en amont).
pub(crate) fn duration_of(instruction: &crate::cards::ast::Instruction) -> Option<EffectDuration> {
    match instruction.duration? {
        crate::cards::ast::Duration::ThisTurn => Some(EffectDuration::ThisTurn),
        crate::cards::ast::Duration::UntilYourNextTurn => Some(EffectDuration::UntilYourNextTurn),
        crate::cards::ast::Duration::TurnPlayed => Some(EffectDuration::TurnPlayed),
        crate::cards::ast::Duration::NextTurn => Some(EffectDuration::NextTurn),
        crate::cards::ast::Duration::DuringYourTurn => None,
    }
}

/// `PowerGift::body()` : une Unit ou une Legend du terrain ou du Legends area — ce qui a une power à
/// modifier (3.17.2).
pub(crate) fn body(context: &Resolving, id: &str) -> Result<bool, NotPorted> {
    for seat in &context.state.seats {
        for zone in [ZoneKind::Field, ZoneKind::Legends] {
            if let Some(card) = targets::cards_of(seat, zone).iter().find(|card| card.id == id) {
                let read = targets::characteristics(context.book, &card.card)?;
                return Ok(matches!(read.card_type, CardType::Unit | CardType::Legend));
            }
        }
    }
    Ok(false)
}

/// `PowerGift::given()` : un effet à durée (`effects.lasting`, 10.23) nommant les cartes désignées,
/// fixées à la résolution, le montant gelé et signé là (ADR 0574, FAQ A86, A130, A131). Rien à donner,
/// rien n'est lié ni montré (10.6.1).
fn power_gift(
    state: GameState,
    frame: &Frame,
    node: &Node,
    at: &str,
    ids: Vec<String>,
    amount: Option<i64>,
    while_: Option<EffectWhile>,
) -> Result<Resolved, NotPorted> {
    let context = &frame.on(&state);
    let Node::Instruction(instruction) = node else {
        return Err(NotPorted::new(
            "un don qui n'est pas une instruction (garde défensive)".to_owned(),
        ));
    };
    let mut cards = Vec::new();
    for id in ids {
        if body(context, &id)? {
            cards.push(id);
        }
    }
    let duration = duration_of(instruction).ok_or_else(|| {
        NotPorted::new(format!(
            "« {} » : pas de durée que le moteur finit (le PHP lève, `PowerGift::given()`)",
            instruction.text
        ))
    })?;
    if cards.is_empty() || amount.is_none() {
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
        amount,
        duration,
        while_,
        turn: context.state.turn,
    };
    let mut state = state;
    state.effects.lasting.push(lasting);

    Ok(Resolved {
        state,
        binding: Some(binding(at, cards.clone())),
        body: InstructionBody::Given {
            cards,
            amount,
            keyword: None,
            fewer: None,
            duration: duration.as_str(),
        },
        skipped: Vec::new(),
    })
}

/// Le nom d'un mot-clef comme le JSON du CardAst l'écrit (`adrenaline`).
pub(crate) fn keyword_name(keyword: Keyword) -> &'static str {
    match keyword {
        Keyword::Spend => "spend",
        Keyword::Call => "call",
        Keyword::Defeated => "defeated",
        Keyword::Play => "play",
        Keyword::Attack => "attack",
        Keyword::Adrenaline => "adrenaline",
        Keyword::Blocker => "blocker",
        Keyword::GoSolo => "go_solo",
        Keyword::Quick => "quick",
    }
}

/// `PowerGift::keyword()` : un mot-clef donné pour une durée — le même effet à durée, son `amount` nul ;
/// ce qui est donné se lit dans le nœud à `at` (`Persistents::hasKeyword()`, fiche 3.25).
fn power_gift_keyword(
    state: GameState,
    frame: &Frame,
    node: &Node,
    at: &str,
    ids: Vec<String>,
    keyword: Keyword,
) -> Result<Resolved, NotPorted> {
    let context = &frame.on(&state);
    let Node::Instruction(instruction) = node else {
        return Err(NotPorted::new(
            "un don qui n'est pas une instruction (garde défensive)".to_owned(),
        ));
    };
    let mut cards = Vec::new();
    for id in ids {
        if body(context, &id)? {
            cards.push(id);
        }
    }
    let duration = duration_of(instruction).ok_or_else(|| {
        NotPorted::new(format!(
            "« {} » : pas de durée que le moteur finit (le PHP lève, `PowerGift::keyword()`)",
            instruction.text
        ))
    })?;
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
        duration,
        while_: None,
        turn: context.state.turn,
    };
    let mut state = state;
    state.effects.lasting.push(lasting);

    Ok(Resolved {
        state,
        binding: Some(binding(at, cards.clone())),
        body: InstructionBody::Given {
            cards,
            amount: None,
            keyword: Some(keyword_name(keyword)),
            fewer: None,
            duration: duration.as_str(),
        },
        skipped: Vec::new(),
    })
}

/// `EquipHandler::resolve()` — le verbe `equip` dans sa seule forme imprimée : « Equip it only to
/// another friendly Unit » rétrécit le porteur que le jeu demande ; cette instruction ne équipe pas une
/// seconde fois, elle lie le Gear maintenant équipé (sa liaison, vide quand il n'a pas été joué).
fn equip(state: GameState, frame: &Frame, node: &Node, at: &str) -> Result<Resolved, NotPorted> {
    let context = &frame.on(&state);
    let Node::Instruction(instruction) = node else {
        return Err(NotPorted::new(
            "un `equip` qui n'est pas une instruction (garde défensive)".to_owned(),
        ));
    };
    let at0 = instruction
        .target
        .as_ref()
        .and_then(|target| target.antecedent.as_ref())
        .map(|antecedent| antecedent.at.as_str())
        .unwrap_or("");
    // `preg_replace('/\.target$/', '', $at0)` : la place de l'instruction qui a joué la carte.
    let played_at = at0.strip_suffix(".target").unwrap_or(at0);
    let played: Vec<String> = context
        .bound(played_at)
        .map(|bound| bound.cards.clone())
        .unwrap_or_default();
    let mut equipped = Vec::new();
    for seat in &context.state.seats {
        for card in targets::all_cards(seat) {
            if played.contains(&card.id) && card.equipped_to.is_some() {
                equipped.push(card.id.clone());
            }
        }
    }
    let binding = (!equipped.is_empty()).then(|| binding(at, equipped));

    Ok(Resolved {
        state,
        binding,
        body: InstructionBody::Nothing,
        skipped: Vec::new(),
    })
}

/// `PlayHandler::resolve()` — le verbe `play` (11.7.2, 11.7.3) : chaque carte désignée est jouée par le
/// geste du tour ([`by_effect`], `PlayACard::byEffect()`) ; « your next Program … » n'en joue aucune et
/// écrit l'effet à durée qui réduira le coût ([`next_program`], `PlayHandler::next()`).
fn play_verb(state: GameState, frame: &Frame, node: &Node, at: &str) -> Result<Resolved, NotPorted> {
    let context = &frame.on(&state);
    let Node::Instruction(instruction) = node else {
        return Err(NotPorted::new(
            "un `play` qui n'est pas une instruction (garde défensive)".to_owned(),
        ));
    };
    if super::executor::next_program(instruction) {
        return next_program(state, frame, instruction, at);
    }
    let book = play_rules::book()?;
    let triggering = triggering::Triggering::new(book);
    let seat = context.effect.controller;
    let holder = context
        .bound(&format!("{at}.{}", targets::HOLDER))
        .and_then(|bound| bound.cards.first())
        .cloned();
    let free = instruction.free == Some(true);
    let ids = designated::cards(context, node, at, "target")?;
    let mut state = state;
    let mut played: Vec<String> = Vec::new();
    let mut skipped: Vec<SkippedEffect> = Vec::new();
    for id in ids {
        // 11.7.1.1 : une carte qui ne peut pas suivre les règles de son type, ou ne peut pas être payée,
        // n'est pas jouée — l'état reste tel quel.
        let done = match by_effect(&triggering, state, seat, &id, holder.as_deref(), free)? {
            Attempt::Played(done) => done,
            Attempt::Undone(untouched) => {
                state = untouched;
                continue;
            }
        };
        state = done.state;
        played.push(id);
        skipped.extend(done.skipped);
    }
    let binding = (!played.is_empty()).then(|| binding(at, played.clone()));

    Ok(Resolved {
        state,
        binding,
        body: InstructionBody::Played { cards: played, holder },
        skipped,
    })
}

/// `PlayHandler::next()` — « Your next Program this turn plays for -1 €$ for each friendly min Gig, to a
/// minimum of 1 €$ » (E8/2.23.4, Alt Cunningham: Soulkiller Architect) : rien n'est joué, un effet à
/// durée est écrit pour le contrôleur, sa réduction comptée maintenant (FAQ A41).
fn next_program(
    state: GameState,
    frame: &Frame,
    instruction: &crate::cards::ast::Instruction,
    at: &str,
) -> Result<Resolved, NotPorted> {
    let context = &frame.on(&state);
    let times = match instruction.for_each.as_ref() {
        Some(for_each) => counting::count(context, for_each)?,
        None => 1,
    };
    let amount = instruction
        .cost_change
        .as_ref()
        .and_then(|change| change.value)
        .unwrap_or(0)
        * times;
    let effect = frame.effect;
    let lasting = LastingEffect {
        source: effect.source.clone(),
        controller: effect.controller,
        line: effect.line,
        at: at.to_owned(),
        cards: Vec::new(),
        amount: Some(amount),
        duration: EffectDuration::ThisTurn,
        while_: None,
        turn: context.state.turn,
    };
    let mut state = state;
    state.effects.lasting.push(lasting);

    Ok(Resolved {
        state,
        // `new Binding($at)` : une liaison VIDE — l'instruction a fait quelque chose sans désigner de carte.
        binding: Some(binding(at, Vec::new())),
        body: InstructionBody::NextProgram {
            seat: effect.controller,
            change: amount,
        },
        skipped: Vec::new(),
    })
}

/// Une carte qu'un effet tente de jouer : jouée, ou la tentative défaite, l'état rendu tel qu'il est entré.
#[allow(clippy::large_enum_variant)]
enum Attempt {
    Played(play::Played),
    Undone(GameState),
}

/// `PlayACard::byEffect()` (E8/2.23, 11.7.2, 11.7.3) : une carte qu'un effet joue — de la main, du trash
/// ou du deck de son contrôleur —, révélée puis suivie par son type, son {PLAY} et « When you play »
/// rencontrés (FAQ A142) ; « for free » ne paie rien, sinon le coût est payé comme de la main et une
/// carte impayable n'est pas jouée (11.7.1.1, 11.7.1.2). **Tout ce qui peut défaire la tentative est lu avant la
/// première écriture** : [`Attempt::Undone`] rend l'état reçu.
fn by_effect(
    triggering: &triggering::Triggering,
    mut state: GameState,
    seat: i64,
    id: &str,
    holder: Option<&str>,
    free: bool,
) -> Result<Attempt, NotPorted> {
    let book = play_rules::book()?;
    let owner = &state.seats[seat as usize];
    let Some(zone) = crate::invariants::zone_of(owner, id) else {
        return Ok(Attempt::Undone(state));
    };
    if !matches!(zone, "hand" | "trash" | "deck") {
        return Ok(Attempt::Undone(state));
    }
    let zone_kind = match zone {
        "hand" => ZoneKind::Hand,
        "trash" => ZoneKind::Trash,
        _ => ZoneKind::Deck,
    };
    let card = targets::cards_of(owner, zone_kind)
        .iter()
        .find(|card| card.id == id)
        .ok_or_else(|| NotPorted::new(format!("{id} n'est pas dans sa zone (le PHP lève)")))?
        .clone();
    let printed = play_rules::characteristics(&card.card)?;
    // Le type suit le geste : un Gear sans porteur, une Legend, ne se jouent pas par un effet (11.7.1.1).
    let kind = match printed.card_type {
        CardType::Unit => Some(crate::request::ActionKind::PlayUnit),
        CardType::Program => Some(crate::request::ActionKind::PlayProgram),
        CardType::Gear => holder.map(|_| crate::request::ActionKind::PlayGear),
        _ => None,
    };
    let Some(kind) = kind else {
        return Ok(Attempt::Undone(state));
    };
    // E8/2.23.5 : « (You still pay its cost.) » — ce que les effets sur son coût donnent (11.11.2), gardé comme le
    // geste de la main le garde (fiche 3.25). La carte quitte la main, le trash ou le deck, qui ne paient rien : la
    // lire encore dans sa zone ne change pas ce qui paie.
    let cost = if free {
        None
    } else {
        let cost = play_rules::cost(
            &Question::of(&state, play_rules::book()?),
            seat,
            &card.card,
            printed.cost.unwrap_or_default(),
        )?;
        let payable = Payment::new(book).payable(&state.seats[seat as usize], None);
        if payable.map_err(NotPorted::new)? < cost {
            return Ok(Attempt::Undone(state)); // 11.7.1.1, 11.7.1.2 : impayable, la tentative est défaite
        }
        Some(cost)
    };
    // `Gestures::played()` (E8/2.23.4, fiche 3.25) : les marques « your first … each turn » des copies du siège
    // et, pour un Program, les effets « your next Program » dépensés — lus sur l'état d'arrivée, la carte encore dans
    // sa zone et rien de payé, comme le PHP.
    state = crate::effect::persistent::played(state, book, seat, &card.card)?;
    let owner = &mut state.seats[seat as usize];
    cards_of_mut(owner, zone_kind).retain(|one| one.id != id);
    let paid = match cost {
        None => Vec::new(),
        Some(cost) => pay(&Payment::new(book), owner, cost, None).map_err(|spent| match spent {
            Spent::Short(message) | Spent::Unreadable(message) => NotPorted::new(format!("le paiement ({message})")),
        })?,
    };

    enter(triggering, state, seat, card, kind, holder, paid, printed).map(Attempt::Played)
}

/// `PlayACard::enter()` pour une carte jouée par un effet : révélée, puis son type suivi — un Gear equipped
/// à son porteur, un Program dont le texte se pend, une Unit dernière du terrain prête avec Lag —, son
/// {PLAY} atteint, l'évènement `play` entendu, chaque payeur entendu dépensé.
#[allow(clippy::too_many_arguments)]
fn enter(
    triggering: &triggering::Triggering,
    mut state: GameState,
    seat: i64,
    card: CardInstance,
    kind: crate::request::ActionKind,
    holder: Option<&str>,
    paid: Vec<String>,
    printed: &crate::cards::Characteristics,
) -> Result<play::Played, NotPorted> {
    use crate::request::ActionKind;
    let book = play_rules::book()?;
    let id = card.id.clone();
    let mut revealed = card.clone();
    revealed.face_up = true;
    revealed.lag = false; // `$card->withLag(false)` de `byEffect()`
    if kind == ActionKind::PlayProgram {
        // `EffectEngine::program()` : chaque ligne `program_effect` exécutée devient un effet en attente,
        // la carte tenue par eux (4.14.2) — servi depuis la fiche 3.21 (proposition de la review 3.22),
        // le même chemin que la main ([`program::held_path`]).
        if let Some(played) = program::held_path(state, seat, &revealed, &paid, book)? {
            return Ok(played);
        }
        // Aucune ligne ne pend : les 34 Programs du corpus en exécutent tous au moins une (coverage.json) —
        // branche atteinte par aucune occurrence du harnais ni aucun cas de vecteur, non servie.
        return Err(NotPorted::new(format!(
            "un Program joué par un effet dont aucune ligne ne pend (`{}`) : la suite de `PlayACard::enter()` n'est atteinte par aucun Program du corpus (garde défensive, aucune fiche)",
            revealed.card
        )));
    }
    match kind {
        ActionKind::PlayGear => {
            let holder = holder
                .ok_or_else(|| NotPorted::new("un Gear joué par un effet sans porteur (le PHP lève)".to_owned()))?;
            if !gear::equip(&mut state.seats[seat as usize], revealed.clone(), holder) {
                return Err(NotPorted::new(format!(
                    "{holder}, ni au terrain ni au Legends area (le PHP lève, 4.10.2)"
                )));
            }
        }
        _ => {
            revealed.state = Some(Readiness::Ready);
            revealed.lag = true;
            state.seats[seat as usize].zones.field.push(revealed.clone());
        }
    }
    // `$entered = [$revealed]` : le {PLAY} de la carte entrée.
    let reached = triggering.reach(state, SkippedGenre::Play, &[revealed.clone()], None, &BTreeMap::new())?;
    let played_seen = Seen::of(&reached.state, &id)?.unwrap_or_else(|| Seen {
        id: id.clone(),
        card: revealed.card.slug().to_owned(),
        seat,
        equipped: false,
        face_up: revealed.face_up,
        zone: Some(ZoneKind::Field),
    });
    let reached = play::events(triggering, reached, seat, played_seen, &paid)?;
    let mut skipped = reached.skipped.clone();
    skipped.extend(play::skipped_of(&revealed, printed, book)?);

    Ok(play::Played {
        state: reached.closed(),
        paid,
        skipped,
    })
}

/// `CallHandler::resolve()` — le verbe `call` (11.14) : c'EST le geste du tour Call a Legend, payé rien ;
/// une Legend face cachée du Legends area du contrôleur, une fois par tour (11.14.2), retournée par
/// [`flipped`]. Rien de tel, rien n'est lié.
fn call(state: GameState, frame: &Frame, node: &Node, at: &str) -> Result<Resolved, NotPorted> {
    let context = &frame.on(&state);
    let book = play_rules::book()?;
    let triggering = triggering::Triggering::new(book);
    let seat = context.effect.controller;
    for id in designated::cards(context, node, at, "target")? {
        let owner = &context.state.seats[seat as usize];
        let Some(legend) = targets::cards_of(owner, ZoneKind::Legends)
            .iter()
            .find(|card| card.id == id)
            .cloned()
        else {
            continue;
        };
        if legend.face_up || owner.called_this_turn.is_some() {
            continue; // 11.14.1.1, 11.14.2 : une Legend face cachée, une fois par tour
        }
        let reached = flipped(&triggering, state, seat, &legend, &[])?;
        return Ok(Resolved {
            state: reached.state,
            binding: Some(binding(at, vec![id.clone()])),
            body: InstructionBody::Called {
                card: id,
                pending: reached.count,
            },
            skipped: reached.skipped,
        });
    }
    Ok(Resolved {
        state,
        binding: None,
        body: InstructionBody::Nothing,
        skipped: Vec::new(),
    })
}

/// `CallALegend::flipped()` — la seule écriture d'un appel : la Legend retournée face visible dans
/// l'orientation qu'elle a, gardée comme l'appel du tour (`calledThisTurn`, 11.14.2), son {CALL} atteint
/// puis chaque Legend payée entendue dépensée (E8/2.18). Un appel par effet ne paie rien (`$paid` vide).
fn flipped(
    triggering: &triggering::Triggering,
    mut state: GameState,
    seat: i64,
    legend: &CardInstance,
    paid: &[String],
) -> Result<Reached, NotPorted> {
    let owner = &mut state.seats[seat as usize];
    for card in owner.zones.legends.iter_mut().filter(|card| card.id == legend.id) {
        card.face_up = true;
    }
    owner.called_this_turn = Some(legend.id.clone());
    // Le {CALL} de la Legend, la copie d'AVANT passée au reach, lue sur l'état retourné.
    let reached = triggering.reach(
        state,
        SkippedGenre::Call,
        std::slice::from_ref(legend),
        None,
        &BTreeMap::new(),
    )?;
    reached.then(|state| triggering.spent(state, paid))
}
