//! `Effect\Replacement` — les remplacements (cyberpunk E8/2.21, 10.24 à 10.29, fiche 3.26) : un remplacement est
//! un effet résolu À LA PLACE d'une action, avant elle (10.25). Là où le moteur fait une action qu'une ligne
//! remplace — la défaite ([`crate::turn::fight`], `DefeatHandler`) et le vol d'un Gig ([`crate::turn::steal`],
//! `StealHandler`) —, il demande d'abord `pass()` : l'action n'a lieu que une fois chaque remplacement rencontré
//! décider.
//!
//! **Où un remplacement est actif** — lu comme un effet persistant (10.22.3) : la ligne d'une Unit au terrain,
//! d'une Legend au terrain ou face visible du Legends area (FAQ A123, A124), d'un Gear sur son porteur tant
//! qu'il est équipé (4.11.3). Seule une ligne que le registre dit exécutée s'applique (ADR 0692) — le verdict
//! lu de l'export suivi ([`crate::cards::coverage`]).
//!
//! **Un seul s'ouvre à la fois**, comme un effet (`effects.resolving`) dont l'événement lie la pièce ou le dé de
//! l'action : l'exécuteur demande son « may » (10.26), ses cibles, et le résout. Un effet déjà en cours —
//! l'action vient d'une de ses instructions — attend dans `effects.suspended` et reprend à cette instruction
//! ([`open`]). La marque de chaque remplacement rencontré est `effects.replaced`
//! ([`crate::state::ReplacedMark`]), décidée quand il [finit](#fini).
//!
//! **Rien n'est remplacé à l'intérieur d'un remplacement** (ADR 0775) : [`replaced_of`] ne lit rien quand la
//! ligne qui se résout est elle-même un remplacement.

use crate::cards::ast::{
    Allegiance, BearerBy, ConditionNode, ConditionTest, Designates, Event, EventNode, Line, LineGenre, Modality, Node,
    OnlyEvent, Quantifier, Ref, Target, TargetType, Timing, Trigger, Verb,
};
use crate::cards::keys::Keyed;
use crate::cards::{CardBook, CardKey, coverage};
use crate::effect::{EffectStep, ability, asked};
use crate::referee::{
    InstructionReplaced, InstructionReplacedDie, MarkRevealed, NotPorted, ReplacementOpened, Revealed,
};
use crate::state::{
    Binding, CardInstance, DieIdentity, EffectInstance, EffectSource, FoughtFight, GameState, ReplacedMark,
    ReplacedVerb, Resolution, ZoneKind,
};

use super::condition::Frame;
use super::forms::{self, Unread};

/// `Action` — une action qu'un remplacement peut remplacer (10.24) : la défaite d'une pièce (`seat` le siège qui
/// la contrôle, le joueur affecté, 10.28.1), le vol d'un dé de Gig (`seat` le siège dont la zone de Gig le tient,
/// `actor` la pièce qui vole, `None` quand c'est un effet de joueur).
#[derive(Debug, Clone, PartialEq)]
pub struct Action {
    pub verb: ReplacedVerb,
    pub seat: i64,
    pub card: Option<String>,
    pub die: Option<DieIdentity>,
    pub actor: Option<String>,
}

impl Action {
    pub fn defeat(seat: i64, card: &str) -> Action {
        Action {
            verb: ReplacedVerb::Defeat,
            seat,
            card: Some(card.to_owned()),
            die: None,
            actor: None,
        }
    }

    pub fn steal(seat: i64, die: DieIdentity, actor: Option<String>) -> Action {
        Action {
            verb: ReplacedVerb::Steal,
            seat,
            card: None,
            die: Some(die),
            actor,
        }
    }

    /// La marque de la ligne `line` de `source` rencontrée par cette action, encore à offrir.
    pub fn mark(&self, source: &str, line: i64) -> ReplacedMark {
        ReplacedMark {
            card: source.to_owned(),
            line,
            verb: self.verb,
            cards: self.card.iter().cloned().collect(),
            dice: self.die.iter().cloned().collect(),
            applied: None,
            fight: None,
        }
    }

    /// La marque nomme-t-elle cette action (`Action::names()` : verbe, cartes et dés, pas la source) ?
    pub fn names(&self, mark: &ReplacedMark) -> bool {
        self.mark(&mark.card, mark.line).about(mark)
    }

    /// Ce que l'événement lie à `at` (`effects.0.condition.event.target`, `triggers.0.event.target`).
    pub fn binding(&self, at: &str) -> Binding {
        Binding {
            at: at.to_owned(),
            cards: self.card.iter().cloned().collect(),
            dice: self.die.iter().cloned().collect(),
            seats: Vec::new(),
            amount: None,
            option: None,
        }
    }

    /// `Action::toArray()` : `{verb, seat, cards, dice}` — la même forme que `InstructionReplaced`.
    pub fn to_revealed(&self) -> InstructionReplaced {
        InstructionReplaced {
            verb: verb_str(self.verb),
            seat: self.seat,
            cards: self.card.iter().cloned().collect(),
            dice: self
                .die
                .iter()
                .map(|die| InstructionReplacedDie {
                    owner: die.owner,
                    shape: crate::turn::steal::shape_str(die.shape),
                })
                .collect(),
        }
    }
}

/// Le nom du verbe comme le JSON l'écrit.
pub fn verb_str(verb: ReplacedVerb) -> &'static str {
    match verb {
        ReplacedVerb::Defeat => "defeat",
        ReplacedVerb::Steal => "steal",
    }
}

impl ReplacedMark {
    /// `ReplacedMark::about()` : les deux nomment-elles la même action — verbe, cartes et dés ?
    pub fn about(&self, other: &ReplacedMark) -> bool {
        self.verb == other.verb && self.cards == other.cards && self.dice == other.dice
    }

    /// `ReplacedMark::same()` : le même remplacement — ligne de la même pièce — pour la même action.
    pub fn same(&self, other: &ReplacedMark) -> bool {
        self.card == other.card && self.line == other.line && self.about(other)
    }

    /// `ReplacedMark::decided()` : la marque décidée, appliquée ou refusée.
    pub fn decided(&self, applied: bool) -> ReplacedMark {
        ReplacedMark {
            applied: Some(applied),
            ..self.clone()
        }
    }

    /// `ReplacedMark::withFight()` (1.15, ADR 0880) : le combat que le perdant a perdu.
    pub fn with_fight(&self, fight: FoughtFight) -> ReplacedMark {
        ReplacedMark {
            fight: Some(fight),
            ..self.clone()
        }
    }

    /// `ReplacedMark::toArray()`, la forme montrée par les pas.
    pub fn to_revealed(&self) -> MarkRevealed {
        MarkRevealed {
            card: self.card.clone(),
            line: self.line,
            verb: self.verb,
            cards: self.cards.clone(),
            dice: self
                .dice
                .iter()
                .map(|die| InstructionReplacedDie {
                    owner: die.owner,
                    shape: crate::turn::steal::shape_str(die.shape),
                })
                .collect(),
            applied: self.applied,
            fight: self.fight.clone(),
        }
    }
}

/// `ReplacementForms::event()` — l'événement que la ligne remplace et la place de sa cible, `None` quand la ligne
/// n'en a pas écrit avec « would » : le déclencheur unique écrit en clair (`when` + `would`), ou la condition de
/// sa première instruction.
pub fn event(line: &Line) -> Option<(&'static str, &Event)> {
    let ability = line.ability.as_ref()?;
    if let Some(trigger) = ability.triggers.first() {
        let Trigger::Text(text) = trigger else {
            return None;
        };
        let Some(EventNode::Event(event)) = text.event.as_ref() else {
            return None;
        };
        return (ability.triggers.len() == 1 && text.timing == Timing::When && event.would == Some(true))
            .then_some(("triggers.0.event", event));
    }
    let first = ability.effects.first()?;
    let condition = asked::node_condition(first)?;
    would(condition).then(|| {
        let ConditionNode::Condition(condition) = condition else {
            unreachable!("would() n'admet que la forme lue")
        };
        let Some(OnlyEvent::Event(event)) = condition.event.as_ref() else {
            unreachable!("would() exige un événement lu")
        };
        ("effects.0.condition.event", event)
    })
}

/// `ReplacementForms::would()` — une condition est-elle un événement « would », lu par le remplacement et non par
/// un gestionnaire de condition ?
pub fn would(condition: &ConditionNode) -> bool {
    let ConditionNode::Condition(condition) = condition else {
        return false;
    };
    condition.test == ConditionTest::Event
        && matches!(condition.event.as_ref(), Some(OnlyEvent::Event(event)) if event.would == Some(true))
}

/// `ReplacementForms::prevents()` — « the Gig isn't stolen » : l'action de l'événement empêchée — `cannot`,
/// passif, le verbe propre de l'événement —, qui ne demande aucun gestionnaire.
pub fn prevents(node: &Node, line: &Line) -> bool {
    let Some((_, event)) = event(line) else {
        return false;
    };
    let Node::Instruction(instruction) = node else {
        return false;
    };
    instruction.modality == Some(Modality::Cannot)
        && instruction.passive == Some(true)
        && event.verbs.contains(&instruction.verb)
}

/// `ReplacementForms::eventUnread()` : une défaite subie par l'Unit équipée ou par une Unit d'un côté, ou un vol de Gig
/// par une Unit d'un côté — `None` quand l'événement remplacé est lu.
pub fn event_unread(event: &Event) -> Unread {
    let (actor, target) = (event.actor.as_ref(), event.target.as_ref());
    let unit = |node: &Target| {
        forms::typed(node, &[TargetType::Unit])
            && node.quantifier == Some(Quantifier::A)
            && node.allegiance.is_some()
            && node.only(&["quantifier", "allegiance", "types"])
    };
    let piece = |node: &Target| match node.reference {
        Some(reference) => reference == Ref::This && node.designates == Some(Designates::EquippedCard),
        None => unit(node),
    };
    let gig = |node: &Target| {
        forms::typed(node, &[TargetType::Gig]) && node.reference.is_none() && node.allegiance.is_none()
    };
    let read = event.only(&["actor", "target", "passive", "would"])
        && match event.verbs.as_slice() {
            [Verb::Defeat] => event.passive == Some(true) && actor.is_none() && target.is_some_and(piece),
            [Verb::Steal] => actor.is_some_and(unit) && target.is_some_and(gig),
            _ => false,
        };

    (!read).then(|| format!("the replaced event « {} »", event.text))
}

/// Ce que la ligne fait à la place de l'événement, sans ce que le remplacement lit lui-même : sa condition « would » et
/// son « instead of » — le reste est une instruction comme une autre.
pub fn done_instead(node: &Node) -> Node {
    let mut node = node.clone();
    let condition = match &mut node {
        Node::Instruction(instruction) => {
            instruction.instead_of = None;
            &mut instruction.condition
        }
        Node::Choice(choice) => &mut choice.condition,
        Node::Delayed(delayed) => &mut delayed.condition,
        Node::Unparsed(_) => return node,
    };
    if condition.as_ref().is_some_and(would) {
        *condition = None;
    }

    node
}

/// `ReplacementForms::optional()` (10.26) : un remplacement est optionnel quand une de ses instructions est « may ».
pub fn optional(line: &Line) -> bool {
    line.ability.as_ref().is_some_and(|ability| {
        ability
            .effects
            .iter()
            .any(|node| asked::node_modality(node) == Some(Modality::May))
    })
}

/// `ReplacementForms::replacing()` — la place de l'instruction qui remplace : la dernière de la ligne ; faite là,
/// le remplacement est appliqué.
pub fn replacing(line: &Line) -> String {
    let count = line.ability.as_ref().map_or(0, |ability| ability.effects.len());
    format!("effects.{}", count.saturating_sub(1))
}

/// `ReplacementForms::meets()` — l'action est-elle l'événement de la ligne dont la pièce `self` (« this » : le
/// porteur d'un Gear) est contrôlée par `controller` ?
pub fn meets(
    event: &Event,
    action: &Action,
    controller: i64,
    self_: &str,
    state: &GameState,
    book: &CardBook,
) -> Result<bool, NotPorted> {
    let verb = match action.verb {
        ReplacedVerb::Defeat => Verb::Defeat,
        ReplacedVerb::Steal => Verb::Steal,
    };
    if !event.verbs.contains(&verb) {
        return Ok(false);
    }
    if action.verb == ReplacedVerb::Steal {
        let actor = event.actor.clone().unwrap_or_default();
        let Some(piece) = action.actor.as_deref() else {
            return Ok(false);
        };
        return Ok(action.die.is_some()
            && side(&actor, controller, controller_of(state, piece))
            && is_unit(state, book, piece)?);
    }
    let target = event.target.clone().unwrap_or_default();
    if target.reference == Some(Ref::This) {
        return Ok(action.card.as_deref() == Some(self_));
    }
    let Some(card) = action.card.as_deref() else {
        return Ok(false);
    };
    Ok(side(&target, controller, Some(action.seat)) && is_unit(state, book, card)?)
}

/// `ReplacementForms::side()` : le côté nommé par le nœud (« friendly » / « rival ») est-il celui du siège ?
fn side(node: &Target, controller: i64, seat: Option<i64>) -> bool {
    let Some(seat) = seat else {
        return false;
    };
    (node.allegiance == Some(Allegiance::Friendly)) == (seat == controller)
}

/// `ReplacementForms::isUnit()` (E8/2.23.9) : la pièce est-elle une Unit là où elle se tient — une Legend du
/// terrain l'est aussi (4.2.1) ?
fn is_unit(state: &GameState, book: &CardBook, id: &str) -> Result<bool, NotPorted> {
    for seat in &state.seats {
        for (zone, area) in card_areas(&seat.zones) {
            if let Some(card) = area.iter().find(|card| card.id == id) {
                let printed = characteristics(book, &card.card)?;
                return Ok(printed.card_type == crate::cards::ast::CardType::Unit
                    || (printed.card_type == crate::cards::ast::CardType::Legend && zone == "field"));
            }
        }
    }
    Ok(false)
}

/// `GameState::controllerOf()` : field, Legends area ou Eddies area ; ailleurs, aucun contrôleur.
pub fn controller_of(state: &GameState, id: &str) -> Option<i64> {
    for seat in &state.seats {
        for (zone, area) in card_areas(&seat.zones) {
            if area.iter().any(|card| card.id == id) {
                return matches!(zone, "field" | "legends" | "eddies").then_some(seat.seat);
            }
        }
    }
    None
}

/// Les zones de cartes d'un siège, dans l'ordre de `ZoneKind::cases()` (dés exclus), avec leur nom.
fn card_areas(zones: &crate::state::Zones) -> [(&'static str, &Vec<CardInstance>); 7] {
    [
        ("hand", &zones.hand),
        ("deck", &zones.deck),
        ("field", &zones.field),
        ("legends", &zones.legends),
        ("eddies", &zones.eddies),
        ("trash", &zones.trash),
        ("removed", &zones.removed),
    ]
}

/// Les caractéristiques imprimées d'une carte du corpus suivi.
fn characteristics<'a, K: CardKey + ?Sized>(
    book: &'a CardBook,
    slug: &K,
) -> Result<&'a crate::cards::Characteristics, NotPorted> {
    let card = book
        .card_of(slug)
        .ok_or_else(|| NotPorted::new(format!("la carte `{}`, absente du corpus suivi", slug.slug())))?;
    card.characteristics()
        .map_err(|error| NotPorted::new(format!("la carte `{}` ({error})", slug.slug())))
}

/// `Replacements::holder()` — `null` pour les lignes propres d'une carte, l'identité du porteur pour celles d'un
/// Gear, inactif quand rien ne l'est (une carte face cachée, un Gear équipé à rien ou à une carte face cachée).
enum Holder {
    Own,
    EquippedTo(String),
    Inactive,
}

/// `Replacements::holder()` sur la carte dans son aire.
fn holder(card: &CardInstance, area: &[CardInstance], book: &CardBook) -> Result<Holder, NotPorted> {
    if !card.face_up {
        return Ok(Holder::Inactive);
    }
    if characteristics(book, &card.card)?.card_type != crate::cards::ast::CardType::Gear {
        return Ok(Holder::Own);
    }
    match area
        .iter()
        .find(|one| Some(&one.id) == card.equipped_to.as_ref() && one.face_up)
    {
        Some(holder) => Ok(Holder::EquippedTo(holder.id.clone())),
        None => Ok(Holder::Inactive),
    }
}

/// `Replacements::lines()` — les lignes de remplacement de la carte que le registre dit exécutées (ADR 0692).
fn lines<'a, K: CardKey + ?Sized>(book: &'a CardBook, slug: &K) -> Result<Vec<&'a Line>, NotPorted> {
    let card = book
        .card_of(slug)
        .ok_or_else(|| NotPorted::new(format!("la carte `{}`, absente du corpus suivi", slug.slug())))?;
    let mut kept = Vec::new();
    for line in &card.ast.lines {
        if line.genre == LineGenre::Replacement && coverage::executed(slug.slug(), line.index)? {
            kept.push(line);
        }
    }
    Ok(kept)
}

/// `Replacements::met()` — les remplacements que l'action rencontre maintenant et pas déjà rencontrés (10.29.1),
/// **les obligatoires s'il y en a, sinon les optionnels** (10.28), dans l'ordre des aires — siège par siège,
/// terrain puis Legends area.
fn met(state: &GameState, action: &Action, book: &CardBook) -> Result<Vec<ReplacedMark>, NotPorted> {
    let mut mandatory = Vec::new();
    let mut optional_marks = Vec::new();
    for seat in &state.seats {
        for zone in [ZoneKind::Field, ZoneKind::Legends] {
            let area = match zone {
                ZoneKind::Field => &seat.zones.field,
                ZoneKind::Legends => &seat.zones.legends,
                _ => unreachable!("seules ces deux aires sont lues"),
            };
            for card in area {
                let holder = holder(card, area, book)?;
                if matches!(holder, Holder::Inactive) {
                    continue;
                }
                for line in lines(book, &card.card)? {
                    if meets_line(state, action, seat.seat, card, &holder, line, book)? {
                        let mark = action.mark(&card.id, line.index);
                        if optional(line) {
                            optional_marks.push(mark);
                        } else {
                            mandatory.push(mark);
                        }
                    }
                }
            }
        }
    }
    Ok(if mandatory.is_empty() {
        optional_marks
    } else {
        mandatory
    })
}

/// `Replacements::meets()` — la ligne de la carte, active, remplace-t-elle l'action et ne l'a-t-elle pas déjà
/// rencontrée (10.29.1) ?
fn meets_line(
    state: &GameState,
    action: &Action,
    seat: i64,
    card: &CardInstance,
    holder: &Holder,
    line: &Line,
    book: &CardBook,
) -> Result<bool, NotPorted> {
    let Some((_, event)) = event(line) else {
        return Ok(false);
    };
    let equipped = matches!(holder, Holder::EquippedTo(_));
    let inherited = line
        .bearer
        .as_ref()
        .is_some_and(|bearer| bearer.by == BearerBy::EquippedCard);
    if equipped != inherited {
        return Ok(false);
    }
    let self_ = match holder {
        Holder::EquippedTo(id) => id.as_str(),
        _ => card.id.as_str(),
    };
    Ok(meets(event, action, seat, self_, state, book)?
        && !state
            .effects
            .replaced
            .iter()
            .any(|mark| mark.same(&action.mark(&card.id, line.index))))
}

/// Ce que `Replacements::pass()` laisse — l'état avec les remplacements rencontrés marqués, et soit celui à ouvrir
/// maintenant (`open`, pour `for_action`), soit, tous décidés, les actions qui ont lieu et celles remplacées (10.25).
pub struct Pass {
    pub state: GameState,
    pub happen: Vec<Action>,
    pub replaced: Vec<Action>,
    pub open: Option<ReplacedMark>,
    pub for_action: Option<Action>,
}

impl Pass {
    /// `Pass::replaces()` — l'action a-t-elle été remplacée ?
    pub fn replaces(&self, action: &Action) -> bool {
        self.replaced.contains(action)
    }
}

/// `Replacements::pass()` — les actions d'un geste, avant qu'aucune n'ait lieu : les remplacements de chacune
/// marqués (ceux d'une sorte à la fois, les autres une fois refusés — 10.29), `open` le premier encore à offrir,
/// ceux qui ont lieu (aucun rencontré, ou tous refusés) et ceux remplacés (10.25 : ils n'ont pas lieu du tout).
/// Une marque dont la carte est partie depuis n'est pas appliquée : son remplacement est impossible (10.27, E8/2.23.13).
pub fn pass(mut state: GameState, actions: &[Action], book: &CardBook) -> Result<Pass, NotPorted> {
    let mut marks = state.effects.replaced.clone();
    for mark in &mut marks {
        if mark.applied.is_none() && area(&state, &mark.card).is_none() {
            mark.applied = Some(false);
        }
    }
    let mut happen = Vec::new();
    let mut replaced = Vec::new();
    for action in actions {
        let own: Vec<&ReplacedMark> = marks.iter().filter(|mark| action.names(mark)).collect();
        let applied = own.iter().any(|mark| mark.applied == Some(true));
        let waiting = own.iter().any(|mark| mark.applied.is_none());
        let next = if !applied && !waiting {
            met(&state, action, book)?
        } else {
            Vec::new()
        };
        if applied {
            replaced.push(action.clone());
        } else if !next.is_empty() {
            marks.extend(next);
        } else if !waiting {
            happen.push(action.clone());
        }
    }
    // Le premier remplacement encore à décider d'une de ces actions.
    let open = marks.iter().find_map(|mark| {
        let waits = |action: &&Action| mark.applied.is_none() && action.names(mark);
        actions.iter().find(waits).map(|action| (mark.clone(), action.clone()))
    });
    state.effects.replaced = marks;
    let (open, for_action) = open.unzip();
    Ok(Pass {
        state,
        happen,
        replaced,
        open,
        for_action,
    })
}

/// `Replacements::cleared()` — les marques de ces actions effacées : faites ou remplacées, elles n'attendent plus —
/// et celles que [`gone`] dit sans objet (E8/2.23.13).
pub fn cleared(mut state: GameState, actions: &[Action]) -> GameState {
    let mut marks = std::mem::take(&mut state.effects.replaced);
    marks.retain(|mark| !gone(&state, mark) && !actions.iter().any(|action| action.names(mark)));
    state.effects.replaced = marks;
    state
}

/// `Replacements::located()` — la pièce, son siège et son aire, dans une aire où un remplacement est actif.
fn located<'a>(state: &'a GameState, id: &str) -> Result<(i64, ZoneKind, &'a CardInstance), NotPorted> {
    area(state, id).ok_or_else(|| {
        NotPorted::raised(
            "LogicException",
            format!("{id} is in no area where a replacement is active."),
        )
    })
}

/// `Replacements::area()`.
fn area<'a>(state: &'a GameState, id: &str) -> Option<(i64, ZoneKind, &'a CardInstance)> {
    state.seats.iter().find_map(|seat| {
        [
            (ZoneKind::Field, &seat.zones.field),
            (ZoneKind::Legends, &seat.zones.legends),
        ]
        .into_iter()
        .find_map(|(zone, cards)| {
            cards
                .iter()
                .find(|card| card.id == id)
                .map(|card| (seat.seat, zone, card))
        })
    })
}

/// `Replacements::gone()` — une marque non appliquée dont la carte et les pièces ont toutes quitté le jeu.
fn gone(state: &GameState, mark: &ReplacedMark) -> bool {
    mark.applied != Some(true)
        && !mark.cards.is_empty()
        && area(state, &mark.card).is_none()
        && mark.cards.iter().all(|id| area(state, id).is_none())
}

/// `Replacements::open()` — le remplacement `mark` s'ouvre comme l'effet qui se résout, à sa première instruction,
/// son événement liant la pièce ou le dé de l'action (et la pièce qui vole) — un effet déjà en cours attend dans
/// `effects.suspended` (10.25). Il range après le dernier (`effects.sequence`) ; son contrôleur est le siège qui
/// contrôle sa pièce (10.1.6). **Avec deux ou plus de même sorte rencontrés, aucun ne s'ouvre** :
/// `order_replacements` est demandé au joueur affecté ([`order::asked`], E8/2.23.4), `revealed.request` le disant.
///
/// Rend l'état et ce que le pas montre.
pub fn open(
    mut state: GameState,
    mark: &ReplacedMark,
    action: &Action,
    book: &CardBook,
) -> Result<(GameState, ReplacementOpened), NotPorted> {
    if order::asks(&state, action) {
        return Ok(order::asked(state, action));
    }
    let (seat, zone, card) = located(&state, &mark.card)?;
    let card = card.clone();
    let line = {
        let card_book = book
            .card_of(&card.card)
            .ok_or_else(|| NotPorted::new(format!("la carte `{}`, absente du corpus suivi", card.card)))?;
        card_book
            .ast
            .lines
            .iter()
            .find(|line| line.index == mark.line && line.ability.is_some())
            .ok_or_else(|| NotPorted::new(format!("{} has no line {} to replace with.", card.card, mark.line)))?
    };
    let Some((at, event)) = event(line) else {
        return Err(NotPorted::new("A replacement waits for « would ».".to_owned()));
    };
    let mut bound = vec![action.binding(&format!("{at}.target"))];
    if let Some(actor) = &action.actor
        && event.actor.is_some()
    {
        bound.push(Binding {
            at: format!("{at}.actor"),
            cards: vec![actor.clone()],
            dice: Vec::new(),
            seats: Vec::new(),
            amount: None,
            option: None,
        });
    }
    // `Replacements::power()` : la power courante d'une Unit ou d'une Legend, lue comme le PHP la lit — les
    // lecteurs persistants y sont lus depuis la 3.25, le combat retenu sur une marque depuis la 3.26.
    let power = match characteristics(book, &card.card)?.card_type {
        crate::cards::ast::CardType::Unit | crate::cards::ast::CardType::Legend => {
            Some(crate::effect::event::seen::current_power(&state, &card.id)?)
        }
        _ => None,
    };
    let source = EffectSource {
        id: card.id.clone(),
        card: card.card.slug().to_owned(),
        owner: card.owner,
        seat: Some(seat),
        zone: Some(zone),
        face_up: card.face_up,
        power,
    };
    let sequence = state.effects.sequence + 1;
    let trigger = at.starts_with("triggers.").then_some(0);
    let effect = EffectInstance {
        id: sequence,
        controller: seat,
        source,
        line: line.index,
        trigger,
        node: None,
        bound,
    };
    let resolution = Resolution {
        effect: effect.clone(),
        next: "effects.0".to_owned(),
        done: Vec::new(),
    };
    let suspended = state.effects.resolving.is_some();
    state.effects.sequence = sequence;
    // `Effects::replacing()` (10.25) : l'effet qui se résout, s'il y en a un, attend dans `suspended`.
    if suspended {
        state.effects.suspended = state.effects.resolving.take();
    }
    state.effects.resolving = Some(resolution);
    state.request = None;

    Ok((
        state,
        ReplacementOpened::Open {
            effect: effect.id,
            controller: seat,
            card: card.id.clone(),
            printed: card.card.slug().to_owned(),
            line: line.index,
            optional: optional(line),
            action: action.to_revealed(),
            suspended,
        },
    ))
}

/// La liaison écrite à cette place — dans ce que l'effet a fait, puis dans ce qu'il a reçu (`Resolving::bound()`).
fn bound<'a>(resolution: &'a Resolution, at: &str) -> Option<&'a Binding> {
    resolution
        .done
        .iter()
        .chain(resolution.effect.bound.iter())
        .find(|binding| binding.at == at)
}

/// `Replacements::finished()` — le remplacement qui se résout n'a plus d'instruction (10.11.3) : **appliqué quand
/// sa dernière instruction a été faite** (« defeat … instead », « the Gig isn't stolen »), refusé (10.26) ou
/// impossible (10.27) sinon, et alors l'action a lieu. Sa marque est décidée, et l'effet qu'il suspendait se
/// résout de nouveau.
///
/// Rend l'état et ce que le pas montre.
pub fn finished(
    mut state: GameState,
    resolution: &Resolution,
    line: &Line,
) -> Result<(GameState, MarkRevealed), NotPorted> {
    let effect = &resolution.effect;
    let applied = bound(resolution, &replacing(line)).is_some();
    // `Replacements::own()` : la marque du remplacement qui se résout — sa pièce, sa ligne, et l'action que son
    // événement a liée.
    let Some((at, event)) = event(line) else {
        return Err(NotPorted::new("A replacement waits for « would ».".to_owned()));
    };
    let Some(bound_target) = bound(resolution, &format!("{at}.target")) else {
        return Err(NotPorted::new("A replacement binds its action.".to_owned()));
    };
    let verb = match event.verbs.first() {
        Some(Verb::Defeat) => ReplacedVerb::Defeat,
        Some(Verb::Steal) => ReplacedVerb::Steal,
        _ => {
            return Err(NotPorted::new(format!(
                "« {} » is no action a replacement waits for.",
                event.text
            )));
        }
    };
    let own = ReplacedMark {
        card: effect.source.id.clone(),
        line: effect.line,
        verb,
        cards: bound_target.cards.clone(),
        dice: bound_target.dice.clone(),
        applied: None,
        fight: None,
    };
    for mark in &mut state.effects.replaced {
        if mark.applied.is_none() && mark.same(&own) {
            *mark = mark.decided(applied);
        }
    }
    let decided = own.decided(applied);
    // `Effects::replacing(null)` : l'effet suspendu, s'il y en a un, se résout de nouveau.
    state.effects.resolving = state.effects.suspended.take();
    if state.effects.pending.is_empty() && state.effects.resolving.is_none() {
        state.effects.resolver = None;
    }
    Ok((state, decided.to_revealed()))
}

/// Ce que `Replaced::of()` laisse à l'instruction qui fait des actions — l'état, les actions qui ont lieu, celles
/// remplacées, et le remplacement ouvert s'il y en a un (l'instruction est alors suspendue et se refera).
pub struct Replaced {
    pub state: GameState,
    pub happen: Vec<Action>,
    pub replaced: Vec<Action>,
    pub open: Option<OpenedStep>,
}

/// Un remplacement ouvert depuis une instruction ou un pas — le pas à prendre, le siège qu'il montre et ce qu'il
/// montre (`at` n'y est pas : l'exécuteur l'écrit devant, comme le PHP).
pub struct OpenedStep {
    pub step: EffectStep,
    pub seat: i64,
    pub opened: ReplacementOpened,
}

/// `Replaced::of()` — les actions d'UNE instruction, leurs remplacements décidés d'abord (10.25) : un remplacement
/// encore à offrir s'ouvre (l'effet attend, suspendu, à cette instruction) ; tous décidés, les actions qui ont lieu
/// et celles remplacées, les marques effacées. **Dans un remplacement, rien n'est remplacé** (ADR 0775) : la ligne
/// qui se résout est elle-même un remplacement, `pass()` n'est pas lu.
pub fn replaced_of(state: GameState, frame: &Frame, actions: &[Action]) -> Result<Replaced, NotPorted> {
    let line = ability::line(frame.book, &frame.effect.source.card, frame.line_index, frame.effect.id)?;
    if line.genre == LineGenre::Replacement || actions.is_empty() {
        return Ok(Replaced {
            state,
            happen: actions.to_vec(),
            replaced: Vec::new(),
            open: None,
        });
    }
    let pass = pass(state, actions, frame.book)?;
    if let (Some(mark), Some(for_action)) = (pass.open.clone(), pass.for_action.clone()) {
        let (opened, revealed) = open(pass.state, &mark, &for_action, frame.book)?;
        let step = revealed.step();
        let seat = revealed.controller();
        return Ok(Replaced {
            state: opened,
            happen: Vec::new(),
            replaced: Vec::new(),
            open: Some(OpenedStep {
                step,
                seat,
                opened: revealed,
            }),
        });
    }
    Ok(Replaced {
        state: cleared(pass.state, actions),
        happen: pass.happen,
        replaced: pass.replaced,
        open: None,
    })
}

/// `Replaced::revealed()` — ce que le pas montre des actions remplacées, rien quand aucune ne l'a été.
pub fn revealed_replaced(replaced: &[Action]) -> Vec<InstructionReplaced> {
    replaced.iter().map(Action::to_revealed).collect()
}

/// `ReplacementOrder` — l'ordre entre plusieurs remplacements d'une même action (10.28.1, 10.28.2, ADR 0710,
/// 0774) : les obligatoires d'abord (10.28), et parmi ceux de même sorte **le joueur affecté choisit** lequel
/// s'applique — le siège qui contrôle la pièce vaincue, le siège dont la zone de Gig tient le dé volé.
pub mod order {
    use super::*;

    /// `ReplacementOrder::ordered()` — les places dans `effects.replaced` des remplacements encore non décidés de
    /// la première action qui en a deux ou plus — les réponses de `order_replacements`, dans l'ordre rencontrés.
    pub fn ordered(state: &GameState) -> Vec<usize> {
        let marks = &state.effects.replaced;
        for one in marks.iter() {
            let same: Vec<usize> = marks
                .iter()
                .enumerate()
                .filter(|(_, other)| other.applied.is_none() && other.about(one))
                .map(|(at, _)| at)
                .collect();
            if one.applied.is_none() && same.len() > 1 {
                return same;
            }
        }
        Vec::new()
    }

    /// `ReplacementOrder::asks()` — l'action attend-elle le choix de son joueur affecté : deux remplacements ou
    /// plus non décidés la nomment.
    pub fn asks(state: &GameState, action: &Action) -> bool {
        state
            .effects
            .replaced
            .iter()
            .filter(|mark| mark.applied.is_none() && action.names(mark))
            .count()
            > 1
    }

    /// `ReplacementOrder::asked()` — la demande faite au joueur affecté, et ce que le pas montre.
    pub fn asked(mut state: GameState, action: &Action) -> (GameState, ReplacementOpened) {
        let marks: Vec<MarkRevealed> = ordered(&state)
            .iter()
            .map(|&at| state.effects.replaced[at].to_revealed())
            .collect();
        state.request = Some(crate::state::PendingRequest {
            seat: action.seat,
            kind: crate::state::RequestKind::OrderReplacements,
        });
        (
            state,
            ReplacementOpened::Asked {
                controller: action.seat,
                action: action.to_revealed(),
                replacements: marks,
            },
        )
    }

    /// `ReplacementOrder::chosen()` — la réponse `apply_replacement` `r{index}` : cette marque gardée, les autres
    /// non décidées de la même action retirées.
    pub fn chosen(mut state: GameState, index: usize) -> Result<GameState, NotPorted> {
        let kept = state
            .effects
            .replaced
            .get(index)
            .cloned()
            .ok_or_else(|| NotPorted::new(format!("r{index} names no replacement met (10.28.1).")))?;
        let mut at = 0;
        state.effects.replaced.retain(|mark| {
            let own = at == index;
            at += 1;
            own || mark.applied.is_some() || !mark.about(&kept)
        });
        Ok(state)
    }
}

/// `Revealed` d'un remplacement ouvert par un pas qui n'est pas l'exécuteur (le pas `fight` repris, le pas
/// `steal`) : pas de clef `at`.
pub fn revealed_opened(opened: ReplacementOpened) -> Revealed {
    Revealed::ReplacementOpened { at: None, opened }
}

/// `Revealed` d'un remplacement ouvert par l'exécuteur, depuis l'instruction `at` : `['at' => $at, ...]`.
pub fn revealed_opened_at(at: &str, opened: ReplacementOpened) -> Revealed {
    Revealed::ReplacementOpened {
        at: Some(at.to_owned()),
        opened,
    }
}
