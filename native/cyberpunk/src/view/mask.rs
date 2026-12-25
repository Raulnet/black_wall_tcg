//! `CyberpunkSeatMask` et `CyberpunkEffectsMask` — l'état tel qu'un siège le lit : chaque clef à sa place, ce qu'il ne
//! voit pas en moins. Le pas masqué du même fichier PHP est la route `step` (E12/2.7) ; le plateau masqué, la clef
//! `board` ([`super::board`]).
//!
//! <a id="etat"></a>
//! - `seed` et `randomDraws` sont **retirés** : avec eux, chaque mélange se recalcule ;
//! - une carte cachée est `{id, hidden, state}`, son nom de place et si elle est prête ou dépensée ;
//! - `effects` ne nomme aucune carte cachée : une source `{id, hidden}`, une carte liée par sa place, une première fois
//!   passée seulement quand le siège voit un exemplaire de sa carte ;
//! - les corps d'une attaque et d'un combat remplacé (`attack`, `effects.replaced[].fight`) sont nommés comme le siège les
//!   connaît : par leur place quand ils sont partis dans une zone qu'il ne voit pas.
//!
//! Sans siège, l'état est servi entier, `seed` et `randomDraws` compris.
//!
//! **Un champ ajouté à l'état ne traverse pas en silence** : chaque `struct` de l'état est ouverte champ par champ, sans
//! `..`, si bien qu'un champ nouveau ne compile pas tant que ce fichier ne dit pas ce qu'un siège en voit.

use std::collections::HashSet;

use serde::Serialize;

use super::{HiddenCards, Reading};
use crate::request::{InvalidRequest, LegalAction, Offer};
use crate::state::{
    Attack, AttackStep, Binding, CardInstance, DelayedTiming, DelayedTrigger, DieIdentity, EffectDuration,
    EffectInstance, EffectSource, EffectWhile, Effects, FoughtFight, GameResult, GameState, GigDie, LastingEffect,
    PendingRequest, Phase, PhaseStep, Readiness, ReplacedMark, ReplacedVerb, Resolution, SeatState, TurnMark, Zones,
};

/// La clef `state` : masquée pour un siège, entière sans siège.
#[derive(Serialize)]
#[serde(untagged)]
pub enum Served<'a> {
    Whole(&'a GameState),
    Masked(Box<MaskedState<'a>>),
}

pub fn state<'a>(reading: &'a Reading) -> Served<'a> {
    match reading.viewer() {
        Some(_) => Served::Masked(Box::new(MaskedState::of(reading.state(), reading.hidden()))),
        None => Served::Whole(reading.state()),
    }
}

/// <a id="offre"></a>
/// `CyberpunkSeatMask::actions()`, sans prix ni gain ([`super::offers`]) : les actions offertes, leurs pièces nommées pour
/// le siège, l'identifiant recomposé, chacune à côté de celle que le moteur juge. Triées de nouveau par cet identifiant — l'ordre des identités dirait quelle place
/// tient laquelle —, sauf une demande d'effet, qui garde son ordre servi.
pub fn actions<'a>(
    offer: &'a Offer,
    hidden: &HiddenCards,
) -> Result<Vec<(LegalAction, &'a LegalAction)>, InvalidRequest> {
    let mut named: Vec<(LegalAction, &LegalAction)> = Vec::with_capacity(offer.actions().len());
    for action in offer.actions() {
        let designates = action.designates().iter();
        let designates = designates.map(|piece| hidden.name(piece).to_owned()).collect();
        named.push((LegalAction::new(action.kind(), designates)?, action));
    }
    if !offer.served() {
        named.sort_by(|(a, _), (b, _)| a.id().cmp(b.id()));
    }

    Ok(named)
}

/// `GameState::toArray()` sans `seed` ni `randomDraws`, dans l'ordre de ses clefs.
#[derive(Serialize)]
#[serde(rename_all = "camelCase")]
pub struct MaskedState<'a> {
    turn: i64,
    first_player: Option<i64>,
    active_seat: Option<i64>,
    phase: Option<Phase>,
    seats: Vec<MaskedSeat<'a>>,
    request: Option<&'a PendingRequest>,
    attack: Option<MaskedAttack<'a>>,
    empty_fixer_turns: i64,
    overtime: bool,
    result: Option<&'a GameResult>,
    phase_step: Option<PhaseStep>,
    effects: MaskedEffects<'a>,
}

impl<'a> MaskedState<'a> {
    fn of(state: &'a GameState, hidden: &'a HiddenCards) -> MaskedState<'a> {
        let GameState {
            seed: _,
            random_draws: _,
            turn,
            first_player,
            active_seat,
            phase,
            seats,
            request,
            attack,
            empty_fixer_turns,
            overtime,
            result,
            phase_step,
            effects,
        } = state;
        let seats: Vec<MaskedSeat> = seats.iter().map(|seat| MaskedSeat::of(seat, hidden)).collect();
        let visible = seats.iter().flat_map(MaskedSeat::seen).collect();

        MaskedState {
            turn: *turn,
            first_player: *first_player,
            active_seat: *active_seat,
            phase: *phase,
            request: request.as_ref(),
            attack: attack.as_ref().map(|attack| MaskedAttack::of(attack, hidden)),
            empty_fixer_turns: *empty_fixer_turns,
            overtime: *overtime,
            result: result.as_ref(),
            phase_step: *phase_step,
            effects: MaskedEffects::of(effects, hidden, &visible),
            seats,
        }
    }
}

/// L'attaque en cours ; `target` est `null` contre le Gig area.
#[derive(Serialize)]
struct MaskedAttack<'a> {
    attacker: &'a str,
    target: Option<&'a str>,
    step: AttackStep,
    chosen: &'a [DieIdentity],
}

impl<'a> MaskedAttack<'a> {
    fn of(attack: &'a Attack, hidden: &'a HiddenCards) -> MaskedAttack<'a> {
        let Attack {
            attacker,
            target,
            step,
            chosen,
        } = attack;

        MaskedAttack {
            attacker: hidden.name(attacker),
            target: target.as_deref().map(|target| hidden.name(target)),
            step: *step,
            chosen,
        }
    }
}

#[derive(Serialize)]
#[serde(rename_all = "camelCase")]
struct MaskedSeat<'a> {
    seat: i64,
    zones: MaskedZones<'a>,
    sold_this_turn: Option<&'a str>,
    called_this_turn: Option<&'a str>,
}

impl<'a> MaskedSeat<'a> {
    fn of(seat: &'a SeatState, hidden: &'a HiddenCards) -> MaskedSeat<'a> {
        let SeatState {
            seat,
            zones,
            sold_this_turn,
            called_this_turn,
        } = seat;

        MaskedSeat {
            seat: *seat,
            zones: MaskedZones::of(zones, hidden),
            sold_this_turn: sold_this_turn.as_deref(),
            called_this_turn: called_this_turn.as_deref(),
        }
    }

    /// `CyberpunkSeatMask::seen()` : les cartes du corpus dont ce siège servi montre un exemplaire.
    fn seen(&self) -> impl Iterator<Item = &'a str> {
        let zones = &self.zones;
        let cards = [
            &zones.hand,
            &zones.deck,
            &zones.field,
            &zones.legends,
            &zones.eddies,
            &zones.trash,
            &zones.removed,
        ];

        cards.into_iter().flatten().filter_map(|card| match card {
            MaskedCard::Seen(card) => Some(card.card.slug()),
            MaskedCard::Hidden { .. } => None,
        })
    }
}

#[derive(Serialize)]
struct MaskedZones<'a> {
    hand: Vec<MaskedCard<'a>>,
    deck: Vec<MaskedCard<'a>>,
    field: Vec<MaskedCard<'a>>,
    legends: Vec<MaskedCard<'a>>,
    eddies: Vec<MaskedCard<'a>>,
    trash: Vec<MaskedCard<'a>>,
    fixer: &'a [GigDie],
    gig: &'a [GigDie],
    removed: Vec<MaskedCard<'a>>,
}

impl<'a> MaskedZones<'a> {
    fn of(zones: &'a Zones, hidden: &'a HiddenCards) -> MaskedZones<'a> {
        let Zones {
            hand,
            deck,
            field,
            legends,
            eddies,
            trash,
            fixer,
            gig,
            removed,
        } = zones;
        let masked = |cards: &'a [CardInstance]| cards.iter().map(|card| MaskedCard::of(card, hidden)).collect();

        MaskedZones {
            hand: masked(hand),
            deck: masked(deck),
            field: masked(field),
            legends: masked(legends),
            eddies: masked(eddies),
            trash: masked(trash),
            fixer,
            gig,
            removed: masked(removed),
        }
    }
}

#[derive(Serialize)]
#[serde(untagged)]
enum MaskedCard<'a> {
    Hidden {
        id: &'a str,
        hidden: bool,
        state: Option<Readiness>,
    },
    Seen(&'a CardInstance),
}

impl<'a> MaskedCard<'a> {
    fn of(card: &'a CardInstance, hidden: &'a HiddenCards) -> MaskedCard<'a> {
        if !hidden.hides(&card.id) {
            return MaskedCard::Seen(card);
        }

        MaskedCard::Hidden {
            id: hidden.name(&card.id),
            hidden: true,
            state: card.state,
        }
    }
}

/// `CyberpunkEffectsMask::of()` : `Effects::toArray()`, chaque carte que le siège ne voit pas par sa place.
#[derive(Serialize)]
#[serde(rename_all = "camelCase")]
struct MaskedEffects<'a> {
    sequence: i64,
    pending: Vec<MaskedInstance<'a>>,
    resolving: Option<MaskedResolution<'a>>,
    lasting: Vec<MaskedLasting<'a>>,
    delayed: Vec<MaskedDelayed<'a>>,
    once_per_turn: Vec<MaskedMark<'a>>,
    resolver: Option<i64>,
    replaced: Vec<MaskedReplaced<'a>>,
    suspended: Option<MaskedResolution<'a>>,
}

impl<'a> MaskedEffects<'a> {
    /// `visible` : les cartes du corpus que le siège voit, pour les premières fois passées.
    fn of(effects: &'a Effects, hidden: &'a HiddenCards, visible: &HashSet<&str>) -> MaskedEffects<'a> {
        let Effects {
            sequence,
            pending,
            resolving,
            lasting,
            delayed,
            once_per_turn,
            resolver,
            replaced,
            suspended,
        } = effects;
        let resolution = |one: &'a Option<Resolution>| one.as_ref().map(|one| MaskedResolution::of(one, hidden));
        let marks = once_per_turn.iter().filter(|mark| visible.contains(mark.card.as_str()));

        MaskedEffects {
            sequence: *sequence,
            pending: pending.iter().map(|one| MaskedInstance::of(one, hidden)).collect(),
            resolving: resolution(resolving),
            lasting: lasting.iter().map(|one| MaskedLasting::of(one, hidden)).collect(),
            delayed: delayed.iter().map(|one| MaskedDelayed::of(one, hidden)).collect(),
            once_per_turn: marks.map(|mark| MaskedMark::of(mark, hidden)).collect(),
            resolver: *resolver,
            replaced: replaced.iter().map(|one| MaskedReplaced::of(one, hidden)).collect(),
            suspended: resolution(suspended),
        }
    }
}

#[derive(Serialize)]
#[serde(untagged)]
enum MaskedSource<'a> {
    Hidden { id: &'a str, hidden: bool },
    Seen(&'a EffectSource),
}

impl<'a> MaskedSource<'a> {
    fn of(source: &'a EffectSource, hidden: &'a HiddenCards) -> MaskedSource<'a> {
        if !hidden.hides(&source.id) {
            return MaskedSource::Seen(source);
        }

        MaskedSource::Hidden {
            id: hidden.name(&source.id),
            hidden: true,
        }
    }
}

#[derive(Serialize)]
struct MaskedBinding<'a> {
    at: &'a str,
    cards: Vec<&'a str>,
    dice: &'a [DieIdentity],
    seats: &'a [i64],
    amount: Option<i64>,
    option: Option<i64>,
}

fn bindings<'a>(bindings: &'a [Binding], hidden: &'a HiddenCards) -> Vec<MaskedBinding<'a>> {
    let masked = |binding: &'a Binding| {
        let Binding {
            at,
            cards,
            dice,
            seats,
            amount,
            option,
        } = binding;

        MaskedBinding {
            at,
            cards: names(cards, hidden),
            dice,
            seats,
            amount: *amount,
            option: *option,
        }
    };

    bindings.iter().map(masked).collect()
}

fn names<'a>(cards: &'a [String], hidden: &'a HiddenCards) -> Vec<&'a str> {
    cards.iter().map(|card| hidden.name(card)).collect()
}

#[derive(Serialize)]
struct MaskedInstance<'a> {
    id: i64,
    controller: i64,
    source: MaskedSource<'a>,
    line: i64,
    trigger: Option<i64>,
    node: Option<&'a str>,
    bound: Vec<MaskedBinding<'a>>,
}

impl<'a> MaskedInstance<'a> {
    fn of(instance: &'a EffectInstance, hidden: &'a HiddenCards) -> MaskedInstance<'a> {
        let EffectInstance {
            id,
            controller,
            source,
            line,
            trigger,
            node,
            bound,
            // Rien à montrer : la pièce a quitté le plateau, sa Power d'alors ne sert qu'à l'offre des Gigs.
            thief: _,
        } = instance;

        MaskedInstance {
            id: *id,
            controller: *controller,
            source: MaskedSource::of(source, hidden),
            line: *line,
            trigger: *trigger,
            node: node.as_deref(),
            bound: bindings(bound, hidden),
        }
    }
}

#[derive(Serialize)]
struct MaskedResolution<'a> {
    effect: MaskedInstance<'a>,
    next: &'a str,
    done: Vec<MaskedBinding<'a>>,
}

impl<'a> MaskedResolution<'a> {
    fn of(resolution: &'a Resolution, hidden: &'a HiddenCards) -> MaskedResolution<'a> {
        let Resolution { effect, next, done } = resolution;

        MaskedResolution {
            effect: MaskedInstance::of(effect, hidden),
            next,
            done: bindings(done, hidden),
        }
    }
}

#[derive(Serialize)]
struct MaskedLasting<'a> {
    source: MaskedSource<'a>,
    controller: i64,
    line: i64,
    at: &'a str,
    cards: Vec<&'a str>,
    amount: Option<i64>,
    duration: EffectDuration,
    #[serde(rename = "while")]
    while_: Option<EffectWhile>,
    turn: i64,
}

impl<'a> MaskedLasting<'a> {
    fn of(lasting: &'a LastingEffect, hidden: &'a HiddenCards) -> MaskedLasting<'a> {
        let LastingEffect {
            source,
            controller,
            line,
            at,
            cards,
            amount,
            duration,
            while_,
            turn,
        } = lasting;

        MaskedLasting {
            source: MaskedSource::of(source, hidden),
            controller: *controller,
            line: *line,
            at,
            cards: names(cards, hidden),
            amount: *amount,
            duration: *duration,
            while_: *while_,
            turn: *turn,
        }
    }
}

#[derive(Serialize)]
struct MaskedDelayed<'a> {
    source: MaskedSource<'a>,
    controller: i64,
    line: i64,
    at: &'a str,
    timing: DelayedTiming,
    turn: i64,
    bound: Vec<MaskedBinding<'a>>,
}

impl<'a> MaskedDelayed<'a> {
    fn of(delayed: &'a DelayedTrigger, hidden: &'a HiddenCards) -> MaskedDelayed<'a> {
        let DelayedTrigger {
            source,
            controller,
            line,
            at,
            timing,
            turn,
            bound,
        } = delayed;

        MaskedDelayed {
            source: MaskedSource::of(source, hidden),
            controller: *controller,
            line: *line,
            at,
            timing: *timing,
            turn: *turn,
            bound: bindings(bound, hidden),
        }
    }
}

#[derive(Serialize)]
struct MaskedMark<'a> {
    card: &'a str,
    line: i64,
    seat: i64,
    about: Option<&'a str>,
    turn: i64,
}

impl<'a> MaskedMark<'a> {
    fn of(mark: &'a TurnMark, hidden: &'a HiddenCards) -> MaskedMark<'a> {
        let TurnMark {
            card,
            line,
            seat,
            about,
            turn,
        } = mark;

        MaskedMark {
            card,
            line: *line,
            seat: *seat,
            about: about.as_deref().map(|about| hidden.name(about)),
            turn: *turn,
        }
    }
}

#[derive(Serialize)]
struct MaskedReplaced<'a> {
    card: &'a str,
    line: i64,
    verb: ReplacedVerb,
    cards: Vec<&'a str>,
    dice: &'a [DieIdentity],
    applied: Option<bool>,
    /// Écrit seulement quand il existe.
    #[serde(skip_serializing_if = "Option::is_none")]
    fight: Option<MaskedFight<'a>>,
}

#[derive(Serialize)]
struct MaskedFight<'a> {
    attacker: &'a str,
    target: &'a str,
}

impl<'a> MaskedFight<'a> {
    fn of(fight: &'a FoughtFight, hidden: &'a HiddenCards) -> MaskedFight<'a> {
        let FoughtFight { attacker, target } = fight;

        MaskedFight {
            attacker: hidden.name(attacker),
            target: hidden.name(target),
        }
    }
}

impl<'a> MaskedReplaced<'a> {
    fn of(mark: &'a ReplacedMark, hidden: &'a HiddenCards) -> MaskedReplaced<'a> {
        let ReplacedMark {
            card,
            line,
            verb,
            cards,
            dice,
            applied,
            fight,
        } = mark;

        MaskedReplaced {
            card: hidden.name(card),
            line: *line,
            verb: *verb,
            cards: names(cards, hidden),
            dice,
            applied: *applied,
            fight: fight.as_ref().map(|fight| MaskedFight::of(fight, hidden)),
        }
    }
}
