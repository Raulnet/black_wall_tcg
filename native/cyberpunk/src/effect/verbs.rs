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
//! | `ready` sous une interdiction lue autrement que par un effet à durée qui nomme ses cartes | `Restrictions::forbids('ready', …)` (`OrientHandler::turnable`) | 3.27 |
//! | une défaite rencontrant un remplacement, nouveau ou décidé | `Replaced::of()` puis `Replacements::pass()` (`DefeatHandler`) | 3.26 |
//! | une power lue sous un lecteur persistant ou un combat retenu | `CurrentPower::of()` (`DefeatHandler`, `PowerHandler`) | 3.25, 3.26 |
//! | un coût changé, une marque « your first … each turn » à écrire ou la dépense des effets « your next Program » du siège | `EffectEngine::costs()`, `Gestures::played()` puis `Gestures::next()` (`PlayACard::byEffect()` puis `enter()`) | 3.25 |
//! | le texte d'un Program joué | `EffectEngine::program()` (`PlayACard::enter()`) | servi depuis la 3.21 ([`program::held_path`], proposition de la review 3.22) |
//!
//! Le recensement des cartes qui imprimeraient ces lectures est tenu égal à l'export suivi par les tests
//! de ce module, sur le patron de `turn/heard.rs`.

use std::collections::BTreeMap;
use std::sync::LazyLock;

use serde_json::Value;

use crate::cards::ast::{CardType, Keyword, Node, Property, Verb, While};
use crate::cards::{TRACKED, coverage};
use crate::effect::event::seen::{self, Seen};
use crate::pay::{Payment, Spent, spend};
use crate::referee::{InstructionBody, InstructionDefeated, NotPorted};
use crate::state::{
    Binding, CardInstance, EffectDuration, EffectWhile, GameState, LastingEffect, Readiness, SeatState, ZoneKind,
};
use crate::turn::skipped::{Reached, SkippedEffect, SkippedGenre};
use crate::turn::{defeat, gear, play, play_rules, program, restrictions, triggering};

use super::condition::Resolving;
use super::{asked, counting, designated, gig_values, targets};

/// Ce qu'un gestionnaire laisse — le `Resolved` du PHP : l'état, la liaison écrite à la place de
/// l'instruction (`None` quand elle n'a rien fait, 10.6.1), ce qu'elle a montré que l'état ne garde pas,
/// et les effets rencontrés sans être résolus.
pub struct Resolved {
    pub state: GameState,
    pub binding: Option<Binding>,
    pub body: InstructionBody,
    pub skipped: Vec<SkippedEffect>,
}

/// `Handlers::handler()->resolve()` pour les verbes de cette fiche et ceux de la fiche 3.23 — l'exécuteur
/// a déjà écarté une ligne de remplacement (3.26) et servi AVANT le match des verbes une instruction que la
/// modalité confie à `RestrictionHandler` (3.24, [`super::choice_verbs`], qui ÉCRIT la restriction). Les
/// verbes des Gigs et des Eddies (3.23) sont dispatchés vers [`super::gigs`], qui rend aussi les erreurs de
/// hasard d'un `reroll`.
pub fn resolve(context: &Resolving, node: &Node, at: &str) -> Result<Resolved, crate::referee::Unserved> {
    let Node::Instruction(instruction) = node else {
        return Err(NotPorted::new(format!(
            "« {} » n'est pas une instruction (garde défensive)",
            asked::node_text(node)
        ))
        .into());
    };
    match instruction.verb {
        Verb::Steal
        | Verb::Set
        | Verb::Swap
        | Verb::Reroll
        | Verb::Adjust
        | Verb::Increase
        | Verb::Decrease
        | Verb::Add
        | Verb::Sell
        | Verb::Pay => super::gigs::resolve(context, instruction, node, at),
        Verb::Ready => orient(context, node, at, Readiness::Ready).map_err(Into::into),
        Verb::Spend => orient(context, node, at, Readiness::Spent).map_err(Into::into),
        Verb::Defeat => defeat_verb(context, node, at).map_err(Into::into),
        Verb::GainPower => power(context, node, at, false).map_err(Into::into),
        Verb::LosePower => power(context, node, at, true).map_err(Into::into),
        Verb::Give => give(context, node, at).map_err(Into::into),
        Verb::Have => have(context, node, at).map_err(Into::into),
        Verb::Equip => equip(context, node, at).map_err(Into::into),
        Verb::Play => play_verb(context, node, at).map_err(Into::into),
        Verb::Call => call(context, node, at).map_err(Into::into),
        verb => Err(NotPorted::new(format!(
            "le verbe `{verb:?}` de l'instruction (garde défensive, aucune fiche)"
        ))
        .into()),
    }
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
fn orient(context: &Resolving, node: &Node, at: &str, to: Readiness) -> Result<Resolved, NotPorted> {
    let verb = if to == Readiness::Spent { "spend" } else { "ready" };
    let designated = designated::cards(context, node, at, "target")?;
    // `OrientHandler::turnable()` : une carte qu'un effet dit « can't ready » n'est pas redressée
    // (E8/2.23.2, 2.6) ; la dépense n'est jamais interdite dans le corpus.
    let ids = if to == Readiness::Ready {
        turnable(context, designated)?
    } else {
        designated
    };
    let mut state = context.state.clone();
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
        let heard = triggering::Triggering::new(book).spent(&state, &turned)?;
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
/// pas redressées. Le lecteur entier des interdictions est la fiche 3.27 ; ce port ne lit que la forme
/// que [`restrictions::forbids_ready`] sait lire, et rend « non porté » pour les autres.
fn turnable(context: &Resolving, ids: Vec<String>) -> Result<Vec<String>, NotPorted> {
    let mut kept = Vec::new();
    for id in ids {
        // Le PHP cherche le premier siège dont UNE zone tient la carte, puis demande `forbids` pour lui.
        let held = context
            .state
            .seats
            .iter()
            .any(|seat| crate::invariants::zone_of(seat, &id).is_some());
        if !held {
            kept.push(id);
            continue;
        }
        match restrictions::forbids_ready(context.state, &id) {
            None => {
                return Err(NotPorted::new(format!(
                    "l'interdiction de redresser qui couvrirait `{id}` (`Restrictions::forbids('ready', …)`, fiche 3.27)"
                )));
            }
            Some(true) => {}
            Some(false) => kept.push(id),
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
/// encore au terrain ou au Legends area est vaincue par `Turn\Defeat`, le même processus que le combat ;
/// sa power du terrain est lue AVANT qu'elle ne parte (11.6.2, 10.10.1), son {DEFEATED} est atteint puis
/// l'évènement `defeat` entendu, contrôleur de l'effet qui vainc (E8/2.18). Un Gear vaincu seul ne
/// déclenche rien : sa power n'est pas lue.
fn defeat_verb(context: &Resolving, node: &Node, at: &str) -> Result<Resolved, NotPorted> {
    let book = play_rules::book()?;
    let triggering = triggering::Triggering::new(book);
    // `DefeatHandler::actions()` : une action par pièce désignée encore en jeu.
    let mut actions: Vec<(i64, String)> = Vec::new();
    for id in designated::cards(context, node, at, "target")? {
        if let Some((seat, _)) = in_play(context.state, &id) {
            actions.push((seat, id));
        }
    }
    // `Replaced::of()` : chaque défaite rencontre ses remplacements d'abord (E8/2.21, 10.25) — la fiche
    // 3.26. Une marque qui nomme une action, décidée ou en attente, et un remplacement en jeu qui la
    // rencontrerait rendent « non porté".
    replacements_guard(context.state, &actions)?;

    let mut state = context.state.clone();
    let mut defeated: Vec<InstructionDefeated> = Vec::new();
    let mut skipped: Vec<SkippedEffect> = Vec::new();
    let mut pending = 0i64;
    for (_, id) in &actions {
        // 10.6.2 : partie déjà — une défaite précédente de cette instruction l'a emportée avec son porteur.
        let Some((seat, zone)) = in_play(&state, id) else {
            continue;
        };
        let card = printed_in(&state, seat, zone, id)
            .ok_or_else(|| NotPorted::new(format!("{id} n'est pas dans sa zone (le PHP lève)")))?;
        let printed = play_rules::characteristics(&card.card)?;
        let gear = printed.card_type == CardType::Gear;
        // `CurrentPower::of()` sur une pièce qui n'est pas un Gear, lue avant qu'elle ne parte ; les
        // lecteurs persistants et le combat retenu sur une marque rendent « non porté » (3.25, 3.26).
        let power = if gear {
            None
        } else {
            Some(seen::current_power(&state, id, &card.card, card.face_up)?)
        };
        // `AttackReading::piece($area, $id)` : la pièce et ses Gears tels qu'ils ÉTAIENT.
        let piece: Vec<CardInstance> = targets::cards_of(&state.seats[seat as usize], zone)
            .iter()
            .filter(|one| one.id == *id || one.equipped_to.as_deref() == Some(id.as_str()))
            .cloned()
            .collect();
        let before = state.clone();
        let one = defeat::of(&state, seat, id)?;
        state = one.state;
        if let Some(power) = power {
            let mut powers = BTreeMap::new();
            powers.insert(id.clone(), power);
            let reached = triggering.reach(&state, SkippedGenre::Defeated, &piece, Some(seat), &powers)?;
            // `Triggering::defeated($before, …, $id, $by)` : l'évènement entendnu sur ce qu'elle ÉTAIT,
            // vaincue par le contrôleur de l'effet (10.2.2).
            let on = reached.state.clone();
            let reached = reached.then(triggering.defeated(&before, &on, id, context.effect.controller)?);
            state = reached.state;
            pending += reached.count;
            skipped.extend(reached.skipped);
        }
        defeated.push(InstructionDefeated {
            card: id.clone(),
            zone: one.zone,
            gears: one.gears,
            seat,
        });
    }
    let ids: Vec<String> = defeated.iter().map(|one| one.card.clone()).collect();
    let binding = (!ids.is_empty()).then(|| binding(at, ids));

    Ok(Resolved {
        state,
        binding,
        body: InstructionBody::Defeated { defeated, pending },
        skipped,
    })
}

/// La garde des remplacements d'une défaite (`Replaced::of()` → `Replacements::pass()`, fiche 3.26) :
/// une marque qui nomme une action, et un remplacement en jeu qui la rencontrerait. Le recensement
/// [`DEFEAT_REPLACEMENTS`] dit quelles cartes impriment une telle ligne — deadman-transmitter (cible
/// `this`, héritée du porteur) et jackie-welles-mama-s-favorite (cible « a friendly Unit ») — tenu égal
/// à l'export par les tests.
fn replacements_guard(state: &GameState, actions: &[(i64, String)]) -> Result<(), NotPorted> {
    if actions.is_empty() {
        return Ok(());
    }
    for mark in &state.effects.replaced {
        for (_, id) in actions {
            if mark.verb == crate::state::ReplacedVerb::Defeat
                && mark.cards.as_slice() == [id.as_str()]
                && mark.dice.is_empty()
            {
                return Err(NotPorted::new(format!(
                    "le remplacement décidé ou en attente qui nomme la défaite de `{id}` (`Replacements::pass()`, fiche 3.26)"
                )));
            }
        }
    }
    let census = &*crate::turn::heard::DEFEAT_REPLACEMENTS;
    for (seat, id) in actions {
        for one in &state.seats {
            for area in [&one.zones.field, &one.zones.legends] {
                for card in area {
                    if card.equipped_to.as_deref() == Some(id.as_str()) && census.this_holder.contains(&card.card) {
                        return Err(NotPorted::new(format!(
                            "le remplacement de `{}` qui rencontrerait la défaite de `{id}` (`Replacements::met()`, fiche 3.26)",
                            card.card
                        )));
                    }
                    if one.seat == *seat && card.face_up && census.friendly_unit.contains(&card.card) {
                        return Err(NotPorted::new(format!(
                            "le remplacement de `{}` qui rencontrerait la défaite de `{id}` (`Replacements::met()`, fiche 3.26)",
                            card.card
                        )));
                    }
                }
            }
        }
    }
    Ok(())
}

/// `PowerHandler::resolve()` — les verbes `gain_power` et `lose_power` : le montant lu à la résolution
/// (`countedAt: resolution`), signé négativement pour `lose_power`, donné pour sa durée par
/// [`power_gift`].
fn power(context: &Resolving, node: &Node, at: &str, lose: bool) -> Result<Resolved, NotPorted> {
    let amount = power_amount(context, node, at)?;
    let ids = designated::cards(context, node, at, "actor")?;
    let signed = amount.map(|amount| if lose { -amount } else { amount });
    power_gift(context, node, at, ids, signed, None)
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
                // `CurrentPower::of()` — les lecteurs persistants rendent « non porté » (3.25).
                seen::current_power(context.state, &source.id, &source.card, source.face_up).map(Some)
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
fn give(context: &Resolving, node: &Node, at: &str) -> Result<Resolved, NotPorted> {
    let Node::Instruction(instruction) = node else {
        return Err(NotPorted::new(
            "un `give` qui n'est pas une instruction (garde défensive)".to_owned(),
        ));
    };
    if let Some(keyword) = instruction.keyword {
        let ids = designated::cards(context, node, at, "target")?;
        return power_gift_keyword(context, node, at, ids, keyword);
    }
    let mut amount = instruction.power.as_ref().and_then(|power| power.value).unwrap_or(0);
    if instruction.for_each.is_some() {
        amount *= counting::times(context, node, at)?;
    }
    let ids = designated::cards(context, node, at, "target")?;
    power_gift(context, node, at, ids, Some(amount), None)
}

/// `HaveHandler::resolve()` — le verbe `have` résolu (3.17.2, 10.23) : la power donnée pour sa durée,
/// son `forEach` compté à la résolution, son `while` le moment où elle s'applique (11.4.2.1).
fn have(context: &Resolving, node: &Node, at: &str) -> Result<Resolved, NotPorted> {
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
    power_gift(context, node, at, ids, Some(amount), while_)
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
    context: &Resolving,
    node: &Node,
    at: &str,
    ids: Vec<String>,
    amount: Option<i64>,
    while_: Option<EffectWhile>,
) -> Result<Resolved, NotPorted> {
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
            state: context.state.clone(),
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
    let mut state = context.state.clone();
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
    context: &Resolving,
    node: &Node,
    at: &str,
    ids: Vec<String>,
    keyword: Keyword,
) -> Result<Resolved, NotPorted> {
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
            state: context.state.clone(),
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
    let mut state = context.state.clone();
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
fn equip(context: &Resolving, node: &Node, at: &str) -> Result<Resolved, NotPorted> {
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
        state: context.state.clone(),
        binding,
        body: InstructionBody::Nothing,
        skipped: Vec::new(),
    })
}

/// `PlayHandler::resolve()` — le verbe `play` (11.7.2, 11.7.3) : chaque carte désignée est jouée par le
/// geste du tour ([`by_effect`], `PlayACard::byEffect()`) ; « your next Program … » n'en joue aucune et
/// écrit l'effet à durée qui réduira le coût ([`next_program`], `PlayHandler::next()`).
fn play_verb(context: &Resolving, node: &Node, at: &str) -> Result<Resolved, NotPorted> {
    let Node::Instruction(instruction) = node else {
        return Err(NotPorted::new(
            "un `play` qui n'est pas une instruction (garde défensive)".to_owned(),
        ));
    };
    if super::executor::next_program(instruction) {
        return next_program(context, instruction, at);
    }
    let book = play_rules::book()?;
    let triggering = triggering::Triggering::new(book);
    let seat = context.effect.controller;
    let holder = context
        .bound(&format!("{at}.{}", targets::HOLDER))
        .and_then(|bound| bound.cards.first())
        .cloned();
    let free = instruction.free == Some(true);
    let mut state = context.state.clone();
    let mut played: Vec<String> = Vec::new();
    let mut skipped: Vec<SkippedEffect> = Vec::new();
    for id in designated::cards(context, node, at, "target")? {
        // 11.7.1.1 : une carte qui ne peut pas suivre les règles de son type, ou ne peut pas être payée,
        // n'est pas jouée — l'état reste tel quel.
        let Some(done) = by_effect(&triggering, &state, seat, &id, holder.as_deref(), free)? else {
            continue;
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
    context: &Resolving,
    instruction: &crate::cards::ast::Instruction,
    at: &str,
) -> Result<Resolved, NotPorted> {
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
    let effect = context.effect;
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
    let mut state = context.state.clone();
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

/// `PlayACard::byEffect()` (E8/2.23, 11.7.2, 11.7.3) : une carte qu'un effet joue — de la main, du trash
/// ou du deck de son contrôleur —, révélée puis suivie par son type, son {PLAY} et « When you play »
/// rencontrés (FAQ A142) ; « for free » ne paie rien, sinon le coût est payé comme de la main et une
/// carte impayable n'est pas jouée (11.7.1.1, 11.7.1.2). `None` : l'état reste tel quel.
fn by_effect(
    triggering: &triggering::Triggering,
    state: &GameState,
    seat: i64,
    id: &str,
    holder: Option<&str>,
    free: bool,
) -> Result<Option<play::Played>, NotPorted> {
    let book = play_rules::book()?;
    let owner = &state.seats[seat as usize];
    let Some(zone) = crate::invariants::zone_of(owner, id) else {
        return Ok(None);
    };
    if !matches!(zone, "hand" | "trash" | "deck") {
        return Ok(None);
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
        return Ok(None);
    };
    let mut owner = owner.clone();
    cards_of_mut(&mut owner, zone_kind).retain(|one| one.id != id);
    let mut paid: Vec<String> = Vec::new();
    if !free {
        // E8/2.23.5 : « (You still pay its cost.) » — ce que les effets sur son coût donnent (11.11.2),
        // gardé comme le geste de la main le garde (fiche 3.25).
        let cost = play_rules::cost(state, &card.card, printed.card_type, printed.cost.unwrap_or_default())?;
        if Payment::new(book).payable(&owner, None).map_err(NotPorted::new)? < cost {
            return Ok(None); // 11.7.1.1, 11.7.1.2 : impayable, la tentative est défaites
        }
        let (spent_owner, spent_paid) =
            spend(&Payment::new(book), &owner, cost, None).map_err(|spent| match spent {
                Spent::Short(message) | Spent::Unreadable(message) => {
                    NotPorted::new(format!("le paiement ({message})"))
                }
            })?;
        owner = spent_owner;
        paid = spent_paid;
    }

    enter(triggering, state, owner, seat, card, kind, holder, paid, &printed).map(Some)
}

/// `PlayACard::enter()` pour une carte jouée par un effet : révélée, puis son type suivi — un Gear equipped
/// à son porteur, un Program dont le texte se pend, une Unit dernière du terrain prête avec Lag —, son
/// {PLAY} atteint, l'évènement `play` entendu, chaque payeur entendu dépensé.
#[allow(clippy::too_many_arguments)]
fn enter(
    triggering: &triggering::Triggering,
    state: &GameState,
    mut owner: SeatState,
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
    // `Gestures::played()` (E8/2.23.4) : la marque d'une ligne « your first … each turn » — fiche 3.25.
    gestures_played_guard(state, seat, &card.card, printed)?;
    if kind == ActionKind::PlayProgram {
        // `Gestures::played()` dépense aussi, pour un Program, les effets « your next Program » du siège
        // (`Gestures::next()` : contrôleur du siège, aucune carte nommée, un montant) — lecture que ce port ne
        // fait pas (fiche 3.25), dans l'ordre du PHP : les marques ci-dessus, puis cette dépense, puis le texte.
        // Prudent : tout effet à durée de cette forme rend « non porté », que sa ligne soit ou non « your next
        // Program » (le même prudent que `play_rules::cost()`).
        if let Some(next) = state
            .effects
            .lasting
            .iter()
            .find(|lasting| lasting.controller == seat && lasting.cards.is_empty() && lasting.amount.is_some())
        {
            return Err(NotPorted::new(format!(
                "la dépense de l'effet « your next Program » de `{}` que `Gestures::played()` ferait (`Gestures::next()`, fiche 3.25)",
                next.source.card
            )));
        }
        // `EffectEngine::program()` : chaque ligne `program_effect` exécutée devient un effet en attente,
        // la carte tenue par eux (4.14.2) — servi depuis la fiche 3.21 (proposition de la review 3.22),
        // le même chemin que la main ([`program::held_path`]).
        let mut paid_state = state.clone();
        paid_state.seats[seat as usize] = owner;
        if let Some(played) = program::held_path(&paid_state, seat, &revealed, &paid, book)? {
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
            if !gear::equip(&mut owner, revealed.clone(), holder) {
                return Err(NotPorted::new(format!(
                    "{holder}, ni au terrain ni au Legends area (le PHP lève, 4.10.2)"
                )));
            }
        }
        _ => {
            revealed.state = Some(Readiness::Ready);
            revealed.lag = true;
            owner.zones.field.push(revealed.clone());
        }
    }
    let mut after = state.clone();
    after.seats[seat as usize] = owner;
    // `$entered = [$revealed]` : le {PLAY} de la carte entrée.
    let reached = triggering.reach(&after, SkippedGenre::Play, &[revealed.clone()], None, &BTreeMap::new())?;
    let played_seen = Seen::of(&reached.state, &id)?.unwrap_or_else(|| Seen {
        id: id.clone(),
        card: revealed.card.clone(),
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
fn call(context: &Resolving, node: &Node, at: &str) -> Result<Resolved, NotPorted> {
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
        let reached = flipped(&triggering, context.state, seat, &legend, &[])?;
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
        state: context.state.clone(),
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
    state: &GameState,
    seat: i64,
    legend: &CardInstance,
    paid: &[String],
) -> Result<Reached, NotPorted> {
    let mut owner = state.seats[seat as usize].clone();
    for card in owner.zones.legends.iter_mut().filter(|card| card.id == legend.id) {
        card.face_up = true;
    }
    owner.called_this_turn = Some(legend.id.clone());
    let mut after = state.clone();
    after.seats[seat as usize] = owner;
    // Le {CALL} de la Legend, la copie d'AVANT passée au reach, lue sur l'état retourné.
    let reached = triggering.reach(
        &after,
        SkippedGenre::Call,
        std::slice::from_ref(legend),
        None,
        &BTreeMap::new(),
    )?;
    let paid_state = reached.state.clone();
    Ok(reached.then(Some(triggering.spent(&paid_state, paid)?)))
}

/// Les cartes qui impriment une ligne « your first … each turn » exécutée (`Gestures::first()`) : le slug,
/// la ligne, et le genre nommé — le type et les Tags que `Gestures::kind()` lit pour savoir si la carte
/// jouée est de ce genre. Une seule carte du corpus : viktor-vektor-drop-your-illusions.
struct FirstReaders {
    /// (slug, index de ligne, type nommé, tags nommés).
    lines: Vec<(String, i64, String, Vec<String>)>,
}

static FIRST_READERS: LazyLock<Result<FirstReaders, String>> = LazyLock::new(|| first_readers(TRACKED));

fn first_readers(json: &str) -> Result<FirstReaders, String> {
    let mut found = FirstReaders { lines: Vec::new() };
    // Un export illisible ne désarme pas la garde en silence : « non porté » (review 3.22, nits).
    let document: Value =
        serde_json::from_str(json).map_err(|error| format!("l'export suivi des cartes ne se lit pas ({error})"))?;
    for card in document["cards"].as_array().into_iter().flatten() {
        let Some(slug) = card["printed"]["slug"].as_str() else {
            continue;
        };
        for line in card["ast"]["lines"].as_array().into_iter().flatten() {
            if line["genre"] != "persistent"
                || !coverage::executed(slug, line["index"].as_i64().unwrap_or(-1)).map_err(|error| error.what)?
            {
                continue;
            }
            for effect in line["ability"]["effects"].as_array().into_iter().flatten() {
                if effect["verb"] != "play" || !is_first(effect) {
                    continue;
                }
                let target = &effect["target"];
                let kind = target["types"]
                    .as_array()
                    .and_then(|types| types.first())
                    .and_then(Value::as_str)
                    .unwrap_or("")
                    .to_owned();
                let tags = target["tags"]
                    .as_array()
                    .into_iter()
                    .flatten()
                    .filter_map(Value::as_str)
                    .map(str::to_owned)
                    .collect();
                found
                    .lines
                    .push((slug.to_owned(), line["index"].as_i64().unwrap_or(-1), kind, tags));
            }
        }
    }
    Ok(found)
}

/// `Gestures::first()` : les clefs du nœud bornées à celles lues, `frequency: each_turn`, un `costChange`
/// entier, un `minimum` entier, une cible `first` de `you` d'exactement un type.
fn is_first(effect: &Value) -> bool {
    let Some(map) = effect.as_object() else {
        return false;
    };
    let read = ["kind", "verb", "target", "costChange", "minimum", "frequency", "text"];
    if map.keys().any(|key| !read.contains(&key.as_str())) {
        return false;
    }
    if effect["frequency"] != "each_turn" {
        return false;
    }
    if !effect["costChange"]["value"].is_i64() {
        return false;
    }
    if !(effect["minimum"].is_i64() || effect["minimum"].is_null()) {
        return false;
    }
    let target = &effect["target"];
    if !target.is_object() {
        return false;
    }
    let target_read = ["quantifier", "owner", "tags", "types", "text"];
    if target
        .as_object()
        .is_some_and(|map| map.keys().any(|key| !target_read.contains(&key.as_str())))
    {
        return false;
    }
    target["quantifier"] == "first"
        && target["owner"] == "you"
        && target["types"].as_array().is_some_and(|types| types.len() == 1)
}

/// La garde de `Gestures::played()` (E8/2.23.4, fiche 3.25) : une ligne « your first … each turn » d'une
/// copie du siège dont le genre est celui de la carte jouée écrirait une marque (`effects.oncePerTurn`) —
/// ce que ce port n'écrit pas. Une copie déjà marquée ce tour n'écrit rien : la garde ne mord pas.
fn gestures_played_guard(
    state: &GameState,
    seat: i64,
    slug: &str,
    printed: &crate::cards::Characteristics,
) -> Result<(), NotPorted> {
    let readers = match &*FIRST_READERS {
        Ok(readers) => readers,
        Err(message) => return Err(NotPorted::new(message.clone())),
    };
    if readers.lines.is_empty() {
        return Ok(());
    }
    let played_type = play_rules::type_name(printed.card_type).to_lowercase();
    let mut copies: Vec<&str> = Vec::new();
    for card in targets::all_cards(&state.seats[seat as usize]) {
        if !copies.contains(&card.card.as_str()) {
            copies.push(&card.card);
        }
    }
    for copy in copies {
        for (reader, line, kind, tags) in &readers.lines {
            if reader != copy || kind != &played_type {
                continue;
            }
            // `Gestures::tags()` : chaque Tag nommé est porté, sans casse.
            let named: Vec<String> = tags.iter().map(|tag| tag.to_lowercase()).collect();
            let carried: Vec<String> = printed.tags.iter().map(|tag| tag.to_lowercase()).collect();
            if named.iter().any(|tag| !carried.contains(tag)) {
                continue;
            }
            let marked = state.effects.once_per_turn.iter().any(|mark| {
                mark.card == *copy
                    && mark.line == *line
                    && mark.seat == seat
                    && mark.about.is_none()
                    && mark.turn == state.turn
            });
            if !marked {
                return Err(NotPorted::new(format!(
                    "la marque « your first … each turn » de `{copy}` que jouer `{slug}` écrirait (`Gestures::played()`, fiche 3.25)"
                )));
            }
        }
    }
    Ok(())
}

#[cfg(test)]
mod tests {
    use super::{FIRST_READERS, is_first};

    #[test]
    fn une_seule_carte_du_corpus_imprime_une_ligne_your_first_each_turn() {
        let readers = FIRST_READERS.as_ref().expect("l'export suivi des cartes se lit");
        let names: Vec<&str> = readers.lines.iter().map(|(slug, _, _, _)| slug.as_str()).collect();
        assert_eq!(names, ["viktor-vektor-drop-your-illusions"]);
        let (_, _, kind, tags) = &readers.lines[0];
        assert_eq!(kind, "gear");
        assert_eq!(tags, &["CYBERWARE".to_owned()]);
    }

    #[test]
    fn la_forme_first_du_recensement_est_celle_de_gestures() {
        // Le nœud de viktor-vektor-drop-your-illusions L0 passe `Gestures::first()`.
        let document: serde_json::Value =
            serde_json::from_str(crate::cards::TRACKED).expect("l'export suivi des cartes se lit");
        let mut found = 0;
        for card in document["cards"].as_array().into_iter().flatten() {
            if card["printed"]["slug"] != "viktor-vektor-drop-your-illusions" {
                continue;
            }
            for line in card["ast"]["lines"].as_array().into_iter().flatten() {
                for effect in line["ability"]["effects"].as_array().into_iter().flatten() {
                    if effect["verb"] == "play" && is_first(effect) {
                        found += 1;
                    }
                }
            }
        }
        assert_eq!(found, 1);
    }
}
