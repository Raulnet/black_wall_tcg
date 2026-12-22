//! `Request\Effect\` — les cibles (fiche 3.20) : le port de `PrintedTargets`, `PieceFilter`, `Reference` et
//! `PayableTargets`, lus de l'état, du CardAst de la source de l'effet et de l'instruction demandée, jamais
//! stockés. Les comptes (`TargetSpan`, `GigValues`, `Adjustment`) et les règles d'une demande
//! (`TargetRules`) sont dans [`super::target_rules`] et [`super::gig_values`].
//!
//! **Ce que ce port lit** : les clefs de `PrintedTargets::READ` (`quantifier`, `count`, `types`,
//! `allegiance`, `owner`, `states`, `filters`, `other`, `zone`, `dice`, `tags`), chaque valeur dans ce que
//! `PieceFilter` compare, les zones que le texte nomme (`from`, `zone`), un `source`, la main d'un
//! `discard`, les types que le port place, les références de `Reference` (`gigs`, `units`, `discarded`).
//!
//! **Ce que ce port ne lit pas** rend « non porté » : une clef hors de `READ` (le PHP lève `UnreadTarget`,
//! la ligne serait sautée en amont — garde défensive, sans fiche), une power courante qu'un lecteur
//! persistant pourrait changer (fiche 3.25, la même garde que `turn/fight.rs` et `effect/condition.rs`
//! posent, review 3.19), un combat retenu sur une marque de défaite (fiche 3.26), un coût qu'une ligne
//! pourrait changer (fiche 3.25, `turn/play_rules::cost`).
//!
//! Le contexte de lecture est [`Reading`] : l'`Asked` du PHP pour les cibles, avec les rôles implicites
//! (`holder`, `measured`, `trigger.event.actor`) que `Asked::role()` synthétise.

use crate::cards::ast::{
    Allegiance, Instruction, Line, Node, Owner, Property, Quantifier, Ref, State, Target, TargetType, Verb, Zone,
};
use crate::cards::{CardBook, Characteristics};
use crate::pay::Payment;
use crate::referee::NotPorted;
use crate::request::designation;
use crate::state::{Binding, CardInstance, DieIdentity, EffectInstance, GameState, GigDie, ZoneKind};
use crate::turn::play_rules;

use super::asked::{self, Asked};
use super::gig_values;
use super::paths;
use super::target_rules::TargetSpan;

/// `Asked::HOLDER` — le porteur qu'un Gear joué par un effet demande après avoir été choisi (4.10.2).
pub const HOLDER: &str = "holder";
/// `Asked::MEASURED` — la pièce sur qui un montant se mesure (« gains power equal to a friendly max Gig »).
pub const MEASURED: &str = "measured";
/// `Asked::AWAITED` — l'Unit qu'un « the next time » attend, liée à `{next}.trigger.event.actor`.
pub const AWAITED: &str = "trigger.event.actor";

/// Le nœud qu'une lecture de cibles a sous les yeux — l'instruction, le choix ou le déclencheur créé de
/// l'effet qui se résout, ou le nœud synthétique de `Counting` (un texte et une cible décrite, dont seul le
/// rôle `target` se lit).
pub enum AskedNode<'a> {
    Instruction(&'a Instruction),
    Choice(&'a crate::cards::ast::Choice),
    Delayed(&'a crate::cards::ast::Delayed),
    Counted { text: String, target: Box<Target> },
}

/// Le contexte de lecture des cibles — l'`Asked` du PHP augmenté de l'état et du livre, que
/// `candidates()` demande.
pub struct Reading<'a> {
    pub state: &'a GameState,
    pub book: &'a CardBook,
    pub effect: &'a EffectInstance,
    pub line: &'a Line,
    pub ability: &'a crate::cards::ast::Ability,
    /// La place où les réponses se lient (`Asked::$next`).
    pub next: &'a str,
    pub node: AskedNode<'a>,
    pub done: &'a [Binding],
    pub received: &'a [Binding],
    pub seat: Option<i64>,
}

impl<'a> Reading<'a> {
    /// La lecture de l'`Asked` d'une offre. Un nœud non lu ne se lit pas : le PHP lèverait.
    pub fn of(state: &'a GameState, book: &'a CardBook, asked: &'a Asked<'a>) -> Result<Reading<'a>, NotPorted> {
        let node = match asked.node {
            Node::Instruction(instruction) => AskedNode::Instruction(instruction),
            Node::Choice(choice) => AskedNode::Choice(choice),
            Node::Delayed(delayed) => AskedNode::Delayed(delayed),
            Node::Unparsed(_) => {
                return Err(NotPorted::new(format!(
                    "« {} » is no readable node of the ability.",
                    asked::node_text(asked.node)
                )));
            }
        };
        Ok(Reading {
            state,
            book,
            effect: asked.effect,
            line: asked.line,
            ability: asked.ability,
            next: asked.next,
            node,
            done: asked.done,
            received: asked.received,
            seat: asked.seat,
        })
    }

    /// La lecture du nœud synthétique de `Counting::pieces()` : une instruction sans verbe dont seule la
    /// cible décrite est lue, à la place `next` de l'effet qui se résout, avec ce que l'effet a fait puis ce
    /// que son événement a lié (`Designated::asked()`).
    #[allow(clippy::too_many_arguments)]
    pub fn counted(
        state: &'a GameState,
        book: &'a CardBook,
        effect: &'a EffectInstance,
        line: &'a Line,
        ability: &'a crate::cards::ast::Ability,
        next: &'a str,
        done: &'a [Binding],
        text: &str,
        target: Target,
    ) -> Reading<'a> {
        Reading {
            state,
            book,
            effect,
            line,
            ability,
            next,
            node: AskedNode::Counted {
                text: text.to_owned(),
                target: Box::new(target),
            },
            done,
            received: &effect.bound,
            seat: None,
        }
    }

    /// Le verbe de l'instruction — `None` pour un nœud qui n'en porte pas (le nœud de `Counting`).
    pub fn verb(&self) -> Option<Verb> {
        match &self.node {
            AskedNode::Instruction(instruction) => Some(instruction.verb),
            _ => None,
        }
    }

    /// Le texte imprimé du nœud.
    pub fn text(&self) -> &str {
        match &self.node {
            AskedNode::Instruction(instruction) => &instruction.text,
            AskedNode::Choice(choice) => &choice.text,
            AskedNode::Delayed(delayed) => &delayed.text,
            AskedNode::Counted { text, .. } => text,
        }
    }

    /// `Asked::bound()` : la liaison écrite à cette place — dans ce que l'effet a fait, puis dans ce que son
    /// événement a lié.
    pub fn bound(&self, at: &str) -> Option<&'a Binding> {
        self.done
            .iter()
            .chain(self.received.iter())
            .find(|binding| binding.at == at)
    }

    /// `Asked::eachActs()` : « Each player … » — un acteur `players: [player]` avec `quantifier: each`.
    pub fn each_acts(&self) -> bool {
        match &self.node {
            AskedNode::Instruction(instruction) => matches!(
                &instruction.actor,
                Some(actor)
                    if actor.players.as_deref() == Some([crate::cards::ast::Player::Player].as_slice())
                        && actor.quantifier == Some(Quantifier::Each)
            ),
            _ => false,
        }
    }

    /// `Asked::place()` : la place de la réponse d'un rôle — `effects.0.target`, ou `effects.0.target.by.1`
    /// pour le siège demandé quand chaque joueur agit.
    pub fn place(&self, role: &str) -> String {
        let place = format!("{}.{role}", self.next);
        match self.seat {
            Some(seat) if self.each_acts() => format!("{place}.by.{seat}"),
            _ => place,
        }
    }

    /// `Asked::role()` : le nœud d'un rôle, rôles implicites compris — rendu possédé, car `holder`,
    /// `measured`, l'allégeance d'un `steal` et le `chosenAt` retiré d'un « the next time » se
    /// synthétisent. `Ok(None)` quand le nœud n'a pas ce rôle.
    pub fn role_node(&self, role: &str) -> Result<Option<Target>, NotPorted> {
        let instruction = match &self.node {
            AskedNode::Instruction(instruction) => Some(*instruction),
            _ => None,
        };
        let mut node = match &self.node {
            // Le nœud synthétique de `Counting` : seule sa cible décrite se lit, au rôle `target`.
            AskedNode::Counted { target, .. } if role == "target" => Some(target.as_ref().clone()),
            _ => match role {
                "actor" => instruction.and_then(|i| i.actor.clone()),
                "target" => instruction.and_then(|i| i.target.clone()),
                "object" => instruction.and_then(|i| i.object.clone()),
                "forEach" => instruction.and_then(|i| i.for_each.clone()),
                HOLDER => {
                    let Some(instruction) = instruction else {
                        return Ok(None);
                    };
                    if instruction.verb != Verb::Play {
                        return Ok(None);
                    }
                    // `Asked::holds()` : l'`object` de l'instruction suivante quand elle étroit « Equip it only
                    // to … » (`EquipHandler::narrows`), sinon la forme que la règle écrit (4.10.1).
                    let following = paths::node(self.ability, &paths::after(self.next));
                    let narrowed = match following {
                        Some(Node::Instruction(next)) if equip_narrows(next) => next.object.clone(),
                        _ => None,
                    };
                    Some(narrowed.unwrap_or_else(holds_form))
                }
                MEASURED => instruction.and_then(measured_form).cloned(),
                AWAITED => match &self.node {
                    AskedNode::Delayed(delayed) => awaited_form(delayed),
                    _ => None,
                },
                _ => None,
            },
        };
        // E8/2.23.3, 11.5.1 : « it also steals a Gig » — la cible d'un `steal` sans allégeance est rivale,
        // par la règle.
        if role == "target"
            && instruction.is_some_and(|i| i.verb == Verb::Steal)
            && let Some(target) = node.as_mut()
            && target.allegiance.is_none()
        {
            target.allegiance = Some(Allegiance::Rival);
        }
        Ok(node)
    }

    /// `EffectOffer::span()` : combien de pièces le rôle demande — le span de son nœud, multiplié pour la
    /// cible d'une instruction qui compte `forEach` à la résolution (E8/2.23.1), sauf quand il multiplie une
    /// power ou un montant (« +1 power for each … » compte cela).
    pub fn span(&self, role: &str) -> Result<Option<TargetSpan>, NotPorted> {
        let span = TargetSpan::of(self.role_node(role)?.as_ref());
        let for_each = self.role_node("forEach")?;
        let counts = match &self.node {
            AskedNode::Instruction(instruction) => {
                instruction.power.is_some() || instruction.amount.as_ref().and_then(|amount| amount.value).is_some()
            }
            _ => false,
        };
        let (Some(span), Some(for_each)) = (span, for_each) else {
            return Ok(span);
        };
        if role != "target" || counts {
            return Ok(Some(span));
        }
        let count = if gig_values::pair_form(&for_each) {
            gig_values::pairs(self.state, self.effect.controller, &for_each)
        } else {
            self.candidates("forEach")?.designations.len() as i64
        };
        Ok(Some(span.times(count)))
    }

    /// `PayableTargets::candidates()` — le port que `EffectOffer` construit : les candidats du rôle, dont un
    /// `play` qui n'est pas « for free » ne garde que les cartes que son contrôleur peut payer (E8/2.23.6,
    /// 11.7.1.1, ADR 0707).
    pub fn candidates(&self, role: &str) -> Result<Candidates, NotPorted> {
        let inner = self.printed_candidates(role)?;
        let AskedNode::Instruction(instruction) = &self.node else {
            return Ok(inner);
        };
        if role != "target" || instruction.verb != Verb::Play || instruction.free == Some(true) {
            return Ok(inner);
        }
        let seat = self.effect.controller;
        let payable = Payment::new(self.book)
            .payable(&self.state.seats[seat as usize], None)
            .map_err(NotPorted::new)?;
        let mut kept = Vec::new();
        for id in &inner.designations {
            let card =
                find_card(self.state, id).ok_or_else(|| NotPorted::new(format!("{id} is a candidate of no seat.")))?;
            let read = characteristics(self.book, &card.card)?;
            // `PayableTargets::cost()` : un coût `null` ne se paie pas (3.11.2.1), `PHP_INT_MAX` en PHP.
            let cost = match read.cost {
                None => i64::MAX,
                Some(printed) => play_rules::cost(self.state, &card.card, read.card_type, printed)?,
            };
            if cost <= payable {
                kept.push(id.clone());
            }
        }
        Ok(Candidates {
            designations: kept,
            may_fail_to_find: inner.may_fail_to_find,
        })
    }

    /// `PrintedTargets::candidates()` : les pièces du rôle dans l'ordre écrit, filtrées par ce que le nœud
    /// garde, et si choisir parmi elles lit une information non publique. Sans la décoration `PayableTargets` :
    /// `Designated` et `Counting` lisent les candidats imprimés seuls.
    pub fn printed_candidates(&self, role: &str) -> Result<Candidates, NotPorted> {
        let Some(target) = self.role_node(role)? else {
            return Err(self.unread(role, "the instruction has no such node"));
        };
        check_read_keys(self, role, &target)?;
        let pieces = self.pieces(role, &target)?;
        let kept = keep(self, role, &target, &pieces)?;
        // Une zone cachée (5.3.2.1) et un critère : le siège peut ne pas trouver (5.3.2.4.1, 11.17.4.1).
        let hidden = pieces
            .iter()
            .any(|piece| matches!(piece.zone, ZoneKind::Hand | ZoneKind::Deck));
        Ok(Candidates {
            designations: kept.iter().map(Piece::designation).collect(),
            may_fail_to_find: hidden && has_criterion(&target),
        })
    }

    /// Le refus `UnreadTarget` du PHP, en garde défensive : le PHP lève, la ligne serait sautée en amont.
    pub fn unread(&self, role: &str, what: &str) -> NotPorted {
        NotPorted::new(format!(
            "The target `{role}` of {} (line {}, {}) is not read yet: {what}.",
            self.effect.source.card, self.effect.line, self.next
        ))
    }

    /// `PrintedTargets::pieces()` : où les pièces gisent, première correspondance.
    fn pieces(&self, role: &str, target: &Target) -> Result<Vec<Piece<'a>>, NotPorted> {
        let instruction = match &self.node {
            AskedNode::Instruction(instruction) => Some(*instruction),
            _ => None,
        };
        let source = instruction.and_then(|i| i.source.as_ref());
        if let Some(source) = source
            && source.reference == Some(Ref::This)
            && role == "target"
        {
            // « a Gear from this Legend » (E8/2.16).
            return Ok(self.equipped_to_source());
        }
        if let Some(source) = source
            && !matches!(role, "object" | "forEach")
        {
            // Les pièces qu'une instruction plus tôt a rencontrées (`source`, ADR 0537).
            return self.met(role, source);
        }
        let controller = self.effect.controller;
        if instruction.is_some_and(|i| i.verb == Verb::Call) && role == "target" {
            return Ok(callable(self.state, controller));
        }
        // `from` est la carte, pas la cible ; le rôle `holder` ne nomme pas de zone.
        let named = if role == HOLDER {
            None
        } else {
            named_zones(target, instruction)
        };
        if let Some(zones) = named {
            let holder = self.holder(target, instruction)?;
            return Ok(self.in_areas(&[holder], &zones));
        }
        let zones = of_type(self, role, target)?;
        if zones == [ZoneKind::Eddies] && target.allegiance.is_none() && target.owner.is_none() {
            // 5.8.1 : « 1 Eddie » est un de vos Eddies.
            return Ok(self.in_areas(&[controller], &zones));
        }
        Ok(self.in_areas(&[controller, 1 - controller], &zones))
    }

    /// `PrintedTargets::holder()` : le siège dont on lit les zones nommées — celui qui écarte pour un
    /// `discard`, le rival pour un `owner: rival`, le contrôleur sinon.
    fn holder(&self, target: &Target, instruction: Option<&Instruction>) -> Result<i64, NotPorted> {
        let controller = self.effect.controller;
        if instruction.is_some_and(|i| i.verb == Verb::Discard) {
            let actor = self.role_node("actor")?;
            let turn = self.state.active_seat.unwrap_or(controller);
            return Ok(asked::chooser_seats(actor.as_ref(), controller, turn)[0]);
        }
        Ok(if target.owner == Some(Owner::Rival) {
            1 - controller
        } else {
            controller
        })
    }

    /// `PrintedTargets::inAreas()` : les pièces des zones, siège par siège, zone par zone, dans leur ordre.
    fn in_areas(&self, seats: &[i64], zones: &[ZoneKind]) -> Vec<Piece<'a>> {
        let mut pieces = Vec::new();
        for seat in seats {
            let seat_state = &self.state.seats[*seat as usize];
            for zone in zones {
                if zone.holds_dice() {
                    for die in dice_of(seat_state, *zone) {
                        pieces.push(Piece {
                            seat: *seat,
                            zone: *zone,
                            card: None,
                            die: Some(die),
                        });
                    }
                    continue;
                }
                for card in cards_of(seat_state, *zone) {
                    pieces.push(Piece {
                        seat: *seat,
                        zone: *zone,
                        card: Some(card),
                        die: None,
                    });
                }
            }
        }
        pieces
    }

    /// `PrintedTargets::met()` : les cartes qu'une instruction plus tôt a rencontrées — celle dont la cible
    /// est ce `source` — là où elles gisent maintenant (E8/2.23.1 : « the top 3 cards of your deck » sont
    /// celles qui y sont encore).
    fn met(&self, role: &str, source: &Target) -> Result<Vec<Piece<'a>>, NotPorted> {
        let mut place: Option<String> = None;
        if source.reference == Some(Ref::AmongThem) {
            // « from among them » (E8/2.14) : l'instruction juste avant.
            place = paths::before(self.next);
        }
        if place.is_none() {
            for (index, node) in self.ability.effects.iter().enumerate() {
                if place.is_some() {
                    break;
                }
                let Node::Instruction(earlier) = node else {
                    continue;
                };
                if earlier.target.as_ref() == Some(source) {
                    place = Some(format!("effects.{index}"));
                }
            }
        }
        let Some(place) = place else {
            return Err(self.unread(role, "its `source` names no earlier instruction of the line"));
        };
        let zone = source.zone.map(zone_kind);
        let mut pieces = Vec::new();
        for id in self
            .bound(&place)
            .map(|binding| binding.cards.as_slice())
            .unwrap_or(&[])
        {
            let Some(piece) = located(self.state, id) else {
                continue;
            };
            if zone.is_none() || Some(piece.zone) == zone {
                pieces.push(piece);
            }
        }
        Ok(pieces)
    }

    /// `PrintedTargets::equippedToSource()` : « a Gear from this Legend » — les cartes équipées à la source
    /// de l'effet, là où elles gisent.
    fn equipped_to_source(&self) -> Vec<Piece<'a>> {
        let mut pieces = Vec::new();
        for seat in &self.state.seats {
            for zone in [ZoneKind::Field, ZoneKind::Legends] {
                for card in cards_of(seat, zone) {
                    if card.equipped_to.as_deref() == Some(self.effect.source.id.as_str()) {
                        pieces.push(Piece {
                            seat: seat.seat,
                            zone,
                            card: Some(card),
                            die: None,
                        });
                    }
                }
            }
        }
        pieces
    }
}

/// `PrintedTargets::named()` : les zones que le texte nomme (`from`, puis le `zone` de la cible), la main
/// d'un `discard` — `None` quand il n'en nomme aucune.
fn named_zones(target: &Target, instruction: Option<&Instruction>) -> Option<Vec<ZoneKind>> {
    let names: Option<Vec<Zone>> = match instruction.and_then(|i| i.from.as_deref()) {
        Some(from) => Some(from.to_vec()),
        None => target.zone.map(|zone| vec![zone]),
    };
    match names {
        Some(names) => Some(names.iter().map(|zone| zone_kind(*zone)).collect()),
        None if instruction.is_some_and(|i| i.verb == Verb::Discard) => Some(vec![ZoneKind::Hand]),
        None => None,
    }
}

/// `EquipHandler::narrows()` : « Equip it only to another friendly Unit » — l'`object` de l'instruction
/// suivante étroit le porteur que la règle écrirait (E8/2.23.5, Viktor Vektor).
fn equip_narrows(instruction: &Instruction) -> bool {
    instruction.verb == Verb::Equip
        && instruction.modality == Some(crate::cards::ast::Modality::Only)
        && instruction.link.is_none()
        && instruction.target.as_ref().and_then(|t| t.reference) == Some(Ref::It)
        && instruction.object.is_some()
        && instruction
            .target
            .as_ref()
            .and_then(|t| t.antecedent.as_ref())
            .is_some_and(|antecedent| {
                antecedent.verbs.as_deref() == Some([Verb::Play].as_slice())
                    && antecedent.role == crate::cards::ast::Role::Target
            })
}

/// `Asked::HOLDS` — « a friendly Unit or face-up Legend » (4.10.1), la forme que la règle écrit.
fn holds_form() -> Target {
    Target {
        quantifier: Some(Quantifier::A),
        types: Some(vec![TargetType::Unit, TargetType::Legend]),
        allegiance: Some(Allegiance::Friendly),
        states: Some(vec![State::FaceUp]),
        text: "a friendly Unit or face-up Legend".to_owned(),
        ..Target::default()
    }
}

/// `Awaited::awaited()` puis `Awaited::chosen()` : la pièce qu'un « the next time » attend — l'acteur de
/// l'événement du déclencheur créé, sa forme lue (`chosenAt: resolution`, `a`, `unit`, une allégeance, rien
/// d'autre), rendu sans son `chosenAt`.
pub(crate) fn awaited_form(delayed: &crate::cards::ast::Delayed) -> Option<Target> {
    let crate::cards::ast::OnlyText::Text(trigger) = &delayed.trigger;
    if trigger.timing != crate::cards::ast::Timing::NextTimeThisTurn {
        return None;
    }
    let Some(crate::cards::ast::EventNode::Event(event)) = &trigger.event else {
        return None;
    };
    let actor = event.actor.as_ref()?;
    let read = actor.chosen_at.is_some()
        && actor.quantifier == Some(Quantifier::A)
        && actor.types.as_deref() == Some([TargetType::Unit].as_slice())
        && matches!(actor.allegiance, Some(Allegiance::Friendly | Allegiance::Rival))
        && actor.reference.is_none()
        && actor.other.is_none()
        && actor.count.is_none()
        && actor.players.is_none()
        && actor.owner.is_none()
        && actor.states.is_none()
        && actor.tags.is_none()
        && actor.colors.is_none()
        && actor.dice.is_none()
        && actor.keyword.is_none()
        && actor.verb.is_none()
        && actor.name.is_none()
        && actor.filters.is_none()
        && actor.zone.is_none()
        && actor.position.is_none()
        && actor.designates.is_none()
        && actor.antecedent.is_none()
        && actor.allegiance_by_rule.is_none();
    if !read {
        return None;
    }
    let mut node = actor.clone();
    node.chosen_at = None;
    Some(node)
}

/// `Asked::measured()` : le nœud `of` d'un montant « equal to a Gig » (`types: [gig]`, `quantifier: a`) —
/// la forme du rôle implicite `measured` (E8/2.16), lue par l'offre et par les rôles d'un verbe de power.
pub(crate) fn measured_form(instruction: &Instruction) -> Option<&Target> {
    instruction
        .amount
        .as_ref()
        .and_then(|amount| amount.equal_to.as_ref())
        .and_then(|quantity| quantity.of.as_deref())
        .filter(|of| of.types.as_deref() == Some([TargetType::Gig].as_slice()) && of.quantifier == Some(Quantifier::A))
}

/// Une pièce qu'une cible peut désigner, là où elle gist — une carte ou un dé, le siège dont la zone la
/// tient et cette zone (`Piece` du PHP).
#[derive(Debug, Clone, Copy)]
pub struct Piece<'a> {
    pub seat: i64,
    pub zone: ZoneKind,
    pub card: Option<&'a CardInstance>,
    pub die: Option<&'a GigDie>,
}

impl Piece<'_> {
    /// `Piece::designation()` : l'identité d'une carte, le `s0-d6` d'un dé (`Designation::die()`).
    pub fn designation(&self) -> String {
        match (self.card, self.die) {
            (Some(card), None) => card.id.clone(),
            (None, Some(die)) => designation::die(&DieIdentity {
                owner: die.owner,
                shape: die.shape,
            }),
            _ => unreachable!("une pièce est une carte ou un dé"),
        }
    }
}

/// `Candidates` — les désignations des pièces qu'une cible peut désigner, dans l'ordre écrit, et si choisir
/// parmi elles lit une information non publique (une zone cachée et un critère : le siège peut ne pas
/// trouver, 5.3.2.4.1, 11.17.4.1).
pub struct Candidates {
    pub designations: Vec<String>,
    pub may_fail_to_find: bool,
}

/// Les clefs d'un nœud de cible que `PrintedTargets` lit — toute autre est une forme à lire d'abord (le PHP
/// lève `UnreadTarget`).
fn check_read_keys(reading: &Reading, role: &str, target: &Target) -> Result<(), NotPorted> {
    let unread = [
        (target.reference.is_some(), "ref"),
        (target.players.is_some(), "players"),
        (target.colors.is_some(), "colors"),
        (target.keyword.is_some(), "keyword"),
        (target.verb.is_some(), "verb"),
        (target.name.is_some(), "name"),
        (target.position.is_some(), "position"),
        (target.chosen_at.is_some(), "chosenAt"),
        (target.designates.is_some(), "designates"),
        (target.antecedent.is_some(), "antecedent"),
        (target.allegiance_by_rule.is_some(), "allegianceByRule"),
    ];
    for (present, key) in unread {
        if present {
            return Err(reading.unread(role, &format!("its key `{key}`")));
        }
    }
    Ok(())
}

/// `PieceFilter::hasCriterion()` : choisir parmi les cartes d'une zone cachée lit une information non
/// publique dès que la cible a un critère — un type autre que `card`, un filtre, un état, un tag.
fn has_criterion(target: &Target) -> bool {
    target
        .types
        .as_deref()
        .is_some_and(|types| types != [TargetType::Card].as_slice())
        || target.filters.is_some()
        || target.states.is_some()
        || target.tags.is_some()
}

/// `PrintedTargets::ofType()` : les zones d'un type — une Unit au field (une Legend y est une Unit, 4.2.1),
/// une Legend au Legends area puis au field, un Gear au field puis au Legends area (un Gear équipé gist
/// dans la zone de son porteur, 11.9.1.3), un Gig aux zones de Gig (6.1).
fn of_type(reading: &Reading, role: &str, target: &Target) -> Result<Vec<ZoneKind>, NotPorted> {
    let types = target.types.clone().unwrap_or_else(|| vec![TargetType::Card]);
    let zones = match types.as_slice() {
        [TargetType::Gig] => vec![ZoneKind::Gig],
        [TargetType::Unit] => vec![ZoneKind::Field],
        [TargetType::Legend] => vec![ZoneKind::Legends, ZoneKind::Field],
        [TargetType::Gear] | [TargetType::Unit, TargetType::Legend] => {
            vec![ZoneKind::Field, ZoneKind::Legends]
        }
        [TargetType::Eddie] => vec![ZoneKind::Eddies],
        _ => {
            let names = types.iter().map(target_type_str).collect::<Vec<_>>().join(", ");
            return Err(reading.unread(role, &format!("the areas of [{names}]")));
        }
    };
    Ok(zones)
}

/// `PrintedTargets::callable()` : les Legends qu'un siège peut appeler — les siennes face cachée du Legends
/// area, aucune une fois qu'il a appelé ce tour (E8/2.23, 11.14.1.1, 11.14.2).
fn callable(state: &GameState, seat: i64) -> Vec<Piece<'_>> {
    let owner = &state.seats[seat as usize];
    if owner.called_this_turn.is_some() {
        return Vec::new();
    }
    owner
        .zones
        .legends
        .iter()
        .filter(|card| !card.face_up && card.equipped_to.is_none())
        .map(|card| Piece {
            seat,
            zone: ZoneKind::Legends,
            card: Some(card),
            die: None,
        })
        .collect()
}

/// `PrintedTargets::located()` : la pièce de cette identité, là où elle gist maintenant.
pub fn located<'a>(state: &'a GameState, id: &str) -> Option<Piece<'a>> {
    for seat in &state.seats {
        for zone in [
            ZoneKind::Hand,
            ZoneKind::Deck,
            ZoneKind::Field,
            ZoneKind::Legends,
            ZoneKind::Eddies,
            ZoneKind::Trash,
            ZoneKind::Removed,
        ] {
            for card in cards_of(seat, zone) {
                if card.id == id {
                    return Some(Piece {
                        seat: seat.seat,
                        zone,
                        card: Some(card),
                        die: None,
                    });
                }
            }
        }
    }
    None
}

/// La première carte de cet id, tous sièges et toutes zones.
pub fn find_card<'a>(state: &'a GameState, id: &str) -> Option<&'a CardInstance> {
    state.seats.iter().flat_map(all_cards).find(|card| card.id == id)
}

/// `SeatState::allCards()` : chaque carte du siège, dés exclus.
pub fn all_cards(seat: &crate::state::SeatState) -> impl Iterator<Item = &CardInstance> {
    [
        &seat.zones.hand,
        &seat.zones.deck,
        &seat.zones.field,
        &seat.zones.legends,
        &seat.zones.eddies,
        &seat.zones.trash,
        &seat.zones.removed,
    ]
    .into_iter()
    .flatten()
}

/// Les cartes d'une zone de cartes.
pub fn cards_of(seat: &crate::state::SeatState, zone: ZoneKind) -> &[CardInstance] {
    match zone {
        ZoneKind::Hand => &seat.zones.hand,
        ZoneKind::Deck => &seat.zones.deck,
        ZoneKind::Field => &seat.zones.field,
        ZoneKind::Legends => &seat.zones.legends,
        ZoneKind::Eddies => &seat.zones.eddies,
        ZoneKind::Trash => &seat.zones.trash,
        ZoneKind::Removed => &seat.zones.removed,
        ZoneKind::Fixer | ZoneKind::Gig => &[],
    }
}

/// Les dés d'une zone de dés.
pub fn dice_of(seat: &crate::state::SeatState, zone: ZoneKind) -> &[GigDie] {
    match zone {
        ZoneKind::Fixer => &seat.zones.fixer,
        ZoneKind::Gig => &seat.zones.gig,
        _ => &[],
    }
}

/// La `ZoneKind` d'une `Zone` du CardAst.
fn zone_kind(zone: Zone) -> ZoneKind {
    match zone {
        Zone::Hand => ZoneKind::Hand,
        Zone::Deck => ZoneKind::Deck,
        Zone::Trash => ZoneKind::Trash,
        Zone::Field => ZoneKind::Field,
        Zone::LegendsArea => ZoneKind::Legends,
        Zone::FixerArea => ZoneKind::Fixer,
        Zone::GigArea => ZoneKind::Gig,
    }
}

/// La chaîne d'un type de cible, comme le JSON du CardAst l'écrit.
pub fn target_type_str(target_type: &TargetType) -> &'static str {
    match target_type {
        TargetType::Unit => "unit",
        TargetType::Legend => "legend",
        TargetType::Gear => "gear",
        TargetType::Program => "program",
        TargetType::Card => "card",
        TargetType::Gig => "gig",
        TargetType::Eddie => "eddie",
        TargetType::ValuePair => "value_pair",
        TargetType::CardType => "card_type",
        TargetType::Effect => "effect",
        TargetType::Result => "result",
    }
}

/// `PieceFilter::keep()` : ce que le nœud garde des pièces, `lowest_power` comprise — la power la plus basse
/// parmi les autres gardées.
fn keep<'a>(
    reading: &Reading<'a>,
    role: &str,
    target: &Target,
    pieces: &[Piece<'a>],
) -> Result<Vec<Piece<'a>>, NotPorted> {
    let mut kept: Vec<Piece<'a>> = Vec::new();
    for piece in pieces {
        if accepts(reading, role, target, piece)? {
            kept.push(*piece);
        }
    }
    let lowest = target
        .states
        .as_deref()
        .is_some_and(|states| states.contains(&State::LowestPower));
    if !lowest || kept.is_empty() {
        return Ok(kept);
    }
    let mut powers: Vec<i64> = Vec::new();
    for piece in &kept {
        if let Some(power) = value(reading, piece, Property::Power)? {
            powers.push(power);
        }
    }
    let lowest = powers.iter().min().copied().unwrap_or(0);
    let mut filtered = Vec::new();
    for piece in kept {
        if value(reading, &piece, Property::Power)? == Some(lowest) {
            filtered.push(piece);
        }
    }
    Ok(filtered)
}

/// `PieceFilter::accepts()` : une pièce est gardée quand chaque lecture du nœud la garde.
fn accepts(reading: &Reading, role: &str, target: &Target, piece: &Piece) -> Result<bool, NotPorted> {
    Ok(typed(reading, role, target, piece)?
        && side(reading, role, target, piece)?
        && states_hold(reading, target, piece)
        && filters_hold(reading, role, target, piece)?
        && dice_hold(target, piece)
        && tagged(reading, target, piece)?
        && other_hold(reading, role, target, piece)?
        && turnable(reading, role, target, piece))
}

/// `PieceFilter::typed()` : une carte d'un des types, un dé pour `gig` ; un Gear équipé est un Gear, jamais
/// une Unit ; une Unit est une Unit là où elle gist (une Legend au field en est une, 4.2.1).
fn typed(reading: &Reading, role: &str, target: &Target, piece: &Piece) -> Result<bool, NotPorted> {
    let types = target.types.clone().unwrap_or_else(|| vec![TargetType::Card]);
    let Some(card) = piece.card else {
        return Ok(types.contains(&TargetType::Gig));
    };
    let read = characteristics(reading.book, &card.card)?;
    for target_type in &types {
        let is = match target_type {
            TargetType::Card => true,
            TargetType::Gig => false,
            TargetType::Unit => card.equipped_to.is_none() && is_unit_in(&read, piece.zone),
            TargetType::Legend => read.card_type == crate::cards::ast::CardType::Legend,
            TargetType::Gear => read.card_type == crate::cards::ast::CardType::Gear,
            TargetType::Program => read.card_type == crate::cards::ast::CardType::Program,
            // 5.8.1.1 : toutes les cartes de la zone des Eddies sont des Eddies.
            TargetType::Eddie => piece.zone == ZoneKind::Eddies,
            _ => {
                return Err(reading.unread(role, &format!("the type `{}`", target_type_str(target_type))));
            }
        };
        if is {
            return Ok(true);
        }
    }
    Ok(false)
}

/// `Characteristics::isUnitIn()` : une Unit partout, une Legend au field seulement (4.2.1).
pub fn is_unit_in(read: &Characteristics, zone: ZoneKind) -> bool {
    read.card_type == crate::cards::ast::CardType::Unit
        || (read.card_type == crate::cards::ast::CardType::Legend && zone == ZoneKind::Field)
}

/// `PieceFilter::side()` : l'allégeance et le propriétaire — `another_player` le côté où la cible de la
/// même instruction n'a PAS été choisie, `their` le côté du siège qui agit (E8/2.23.1).
fn side(reading: &Reading, role: &str, target: &Target, piece: &Piece) -> Result<bool, NotPorted> {
    let controller = reading.effect.controller;
    let friendly = piece.seat == controller;
    match target.owner {
        Some(Owner::AnotherPlayer) => {
            let chosen = reading.bound(&reading.place("target"));
            let seat = chosen.and_then(|binding| seat_of(reading.state, binding));
            return Ok(seat.is_none() || Some(piece.seat) != seat);
        }
        Some(Owner::Their) => {
            return Ok(piece.seat == reading.seat.unwrap_or(controller));
        }
        Some(Owner::You | Owner::Rival | Owner::Player) | None => {}
        Some(_) => {
            return Err(reading.unread(role, "the owner"));
        }
    }
    Ok(match (target.allegiance, target.owner) {
        (Some(Allegiance::Friendly), _) | (_, Some(Owner::You)) => friendly,
        (Some(Allegiance::Rival), _) | (_, Some(Owner::Rival)) => !friendly,
        _ => true,
    })
}

/// `PieceFilter::seatOf()` : le siège dont la zone tient la première pièce d'une liaison — la zone de Gig
/// d'un dé (6.8), le contrôleur d'une carte (`GameState::controllerOf()`, 1.7.2 : le siège dont une zone
/// CONTRÔLÉE tient la carte, `null` en main, deck, trash, hors jeu ou nulle part — jamais le propriétaire).
fn seat_of(state: &GameState, chosen: &Binding) -> Option<i64> {
    for seat in &state.seats {
        for die in &seat.zones.gig {
            if chosen.dice.first().is_some_and(|identity| names(identity, die)) {
                return Some(seat.seat);
            }
        }
    }
    let piece = located(state, chosen.cards.first()?)?;
    piece.zone.is_controlled().then_some(piece.seat)
}

/// L'identité d'un dé nomme un dé : propriétaire et forme, valeur ignorée (`DieIdentity::names()`).
pub fn names(identity: &DieIdentity, die: &GigDie) -> bool {
    identity.owner == die.owner && identity.shape == die.shape
}

/// `PieceFilter::states()` : les états demandés — `min` et `max` se lisent sur la face du dé (6.3.1, 6.3.2).
fn states_hold(reading: &Reading, target: &Target, piece: &Piece) -> bool {
    let Some(wanted) = target.states.as_deref() else {
        return true;
    };
    for state in wanted {
        let card = piece.card;
        let holds = match state {
            State::Ready => card.is_some_and(|card| card.state == Some(crate::state::Readiness::Ready)),
            State::Spent => card.is_some_and(|card| card.state == Some(crate::state::Readiness::Spent)),
            State::FaceUp => card.is_some_and(|card| card.face_up),
            State::FaceDown => card.is_some_and(|card| !card.face_up),
            State::Equipped => equipped(reading.state, piece),
            State::Unequipped => !equipped(reading.state, piece),
            State::Min => piece.die.is_some_and(|die| die.value == 1),
            State::Max => piece.die.is_some_and(|die| die.value == die.shape.sides()),
            State::LowestPower => true,
        };
        if !holds {
            return false;
        }
    }
    true
}

/// `PieceFilter::equipped()` : une carte de la même zone est équipée à la pièce.
fn equipped(state: &GameState, piece: &Piece) -> bool {
    let Some(card) = piece.card else {
        return false;
    };
    cards_of(&state.seats[piece.seat as usize], piece.zone)
        .iter()
        .any(|one| one.equipped_to.as_deref() == Some(card.id.as_str()))
}

/// `PieceFilter::filters()` : coût, power ou valeur contre un nombre, ou contre une référence — une
/// référence à un antécédent (« that Gig's value », E8/2.21) ne se lit qu'en `eq`.
fn filters_hold(reading: &Reading, role: &str, target: &Target, piece: &Piece) -> Result<bool, NotPorted> {
    let Some(filters) = target.filters.as_deref() else {
        return Ok(true);
    };
    for filter in filters {
        let value = match filter.property {
            Some(property) => value(reading, piece, property)?,
            None => None,
        };
        if let Some(quantity) = filter.reference.as_ref()
            && let Some(at) = gig_values::referred_at(quantity)
            && filter.comparison == Some(crate::cards::ast::Comparison::Eq)
        {
            // E8/2.21 : « that Gig's value » — la valeur du Gig lié à la place nommée.
            let bound_values = bound_die_values(reading, at);
            if value.is_none() || !value.is_some_and(|v| bound_values.contains(&v)) {
                return Ok(false);
            }
            continue;
        }
        let among = match filter.reference.as_ref() {
            Some(quantity) => reference_values(reading, quantity)?,
            None => Some(Vec::new()),
        };
        let readable = matches!(
            filter.property,
            Some(Property::Cost | Property::Power | Property::Value)
        );
        if !readable || among.is_none() {
            return Err(reading.unread(role, &format!("the filter « {} »", filter.text)));
        }
        if filter.reference.is_some() {
            let Some(among) = among else {
                return Err(reading.unread(role, &format!("the filter « {} »", filter.text)));
            };
            match value {
                None => return Ok(false),
                Some(value) => {
                    if !against(reading, role, value, filter, &among)? {
                        return Ok(false);
                    }
                }
            }
            continue;
        }
        match value {
            None => return Ok(false),
            Some(value) => {
                if !compares(reading, role, value, filter)? {
                    return Ok(false);
                }
            }
        }
    }
    Ok(true)
}

/// `PieceFilter::bound()` : les valeurs des Gigs liés à cette place (le Gig qu'un événement de remplacement
/// nomme), maintenant — ce que l'effet a fait, puis ce que son événement a lié, qui remplace.
fn bound_die_values(reading: &Reading, at: &str) -> Vec<i64> {
    let mut bound = reading.done.iter().find(|binding| binding.at == at);
    for binding in &reading.effect.bound {
        if binding.at == at {
            bound = Some(binding);
        }
    }
    let mut values = Vec::new();
    if let Some(binding) = bound {
        for identity in &binding.dice {
            if let Some((_, die)) = gig_values::located(reading.state, identity) {
                values.push(die.value);
            }
        }
    }
    values
}

/// `PieceFilter::against()` (E8/2.23.1) : une valeur contre les nombres qu'une référence représente —
/// `not_shared` aucune d'elles (Gorilla Arms), toute autre comparaison vraie pour l'une d'elles (« less
/// power than a friendly Unit » : une Unit friendly a plus).
fn against(
    reading: &Reading,
    role: &str,
    value: i64,
    filter: &crate::cards::ast::Filter,
    among: &[i64],
) -> Result<bool, NotPorted> {
    if filter.comparison == Some(crate::cards::ast::Comparison::NotShared) {
        return Ok(!among.contains(&value));
    }
    for than in among {
        let mut narrowed = filter.clone();
        narrowed.value = Some(*than);
        if compares(reading, role, value, &narrowed)? {
            return Ok(true);
        }
    }
    Ok(false)
}

/// `PieceFilter::compares()` : la comparaison d'une valeur à un nombre — une comparaison que le port ne lit
/// pas lève `UnreadTarget` en PHP.
fn compares(reading: &Reading, role: &str, value: i64, filter: &crate::cards::ast::Filter) -> Result<bool, NotPorted> {
    use crate::cards::ast::Comparison;
    let than = filter.value.unwrap_or(0);
    match filter.comparison {
        Some(Comparison::Le) => Ok(value <= than),
        Some(Comparison::Ge) => Ok(value >= than),
        Some(Comparison::Lt) => Ok(value < than),
        Some(Comparison::Gt) => Ok(value > than),
        Some(Comparison::Eq) => Ok(value == than),
        Some(Comparison::Even) => Ok(value % 2 == 0),
        Some(Comparison::Odd) => Ok(value % 2 == 1),
        _ => Err(reading.unread(role, &format!("the comparison of « {} »", filter.text))),
    }
}

/// `PieceFilter::value()` : le coût, la power ou la valeur d'une pièce — un `null` n'est pas un nombre et
/// compare faux (2.10.2).
fn value(reading: &Reading, piece: &Piece, property: Property) -> Result<Option<i64>, NotPorted> {
    if let Some(die) = piece.die {
        return Ok(if property == Property::Value {
            Some(die.value)
        } else {
            None
        });
    }
    let Some(card) = piece.card else {
        return Ok(None);
    };
    let read = characteristics(reading.book, &card.card)?;
    match property {
        Property::Cost => Ok(read.cost),
        Property::Power => power(reading, piece, &read),
        _ => Ok(None),
    }
}

/// `PieceFilter::power()` : la power courante au field ou au Legends area (3.17.2, la power d'un Gear par
/// 3.17.3.2), l'imprimée ailleurs, `None` pour un Program. La power courante se lit par `turn::power::of`,
/// précédée de la même garde que `turn/fight.rs` et `effect/condition.rs` posent (review 3.19) : un lecteur
/// persistant qui pourrait couvrir la carte (fiche 3.25), un combat retenu sur une marque de défaite
/// (fiche 3.26).
fn power(reading: &Reading, piece: &Piece, read: &Characteristics) -> Result<Option<i64>, NotPorted> {
    if read.card_type == crate::cards::ast::CardType::Program {
        return Ok(None);
    }
    let Some(card) = piece.card else {
        return Ok(None);
    };
    if !matches!(piece.zone, ZoneKind::Field | ZoneKind::Legends) {
        return Ok(read.power);
    }
    power_guard(reading.state, piece.seat, piece.zone, card)?;
    crate::turn::power::of(reading.state, &card.id).map(Some)
}

/// La garde des lectures que `CurrentPower::of()` fait sans nous, posée pour la carte lue — la
/// généralisation de `effect/condition.rs::power_readers()` à une pièce quelconque :
/// - le combat retenu sur la marque de défaite de la carte, que `Attack::fought()` lirait quand l'état n'a
///   plus d'attaque (ADR 0880) — fiche 3.26 ;
/// - une ligne persistante de power qui pourrait couvrir la carte (`PersistentPower::modifiers()`) : une
///   classe face visible du siège de la carte, la carte au terrain, ou la ligne « this » de la carte
///   elle-même, face visible — fiche 3.25.
pub(crate) fn power_guard(state: &GameState, seat: i64, zone: ZoneKind, card: &CardInstance) -> Result<(), NotPorted> {
    if state.attack.is_none()
        && state
            .effects
            .replaced
            .iter()
            .any(|mark| mark.fight.is_some() && mark.cards.iter().any(|id| id == &card.id))
    {
        return Err(NotPorted::new(format!(
            "le combat retenu sur la marque de défaite de `{}` (`Attack::fought()`, fiche 3.26)",
            card.id
        )));
    }
    let readers = &*crate::turn::heard::FIGHT_PERSISTENT_READERS;
    for one in &state.seats {
        for area in [&one.zones.field, &one.zones.legends] {
            for reader in area {
                // `PersistentPower::covers()` sur une classe : le terrain du contrôleur de la ligne — les
                // tags et la condition de la ligne se lisent en 3.25, la garde refuse dès qu'elle pourrait
                // couvrir.
                if reader.face_up
                    && readers.power_class.contains(&reader.card)
                    && one.seat == seat
                    && zone == ZoneKind::Field
                {
                    return Err(NotPorted::new(format!(
                        "la ligne persistante de power de `{}`, une classe qui pourrait couvrir `{}` (`PersistentPower::modifiers()`, fiche 3.25)",
                        reader.card, card.id
                    )));
                }
                if reader.id != card.id || !reader.face_up {
                    continue;
                }
                let self_readers = &readers.power_self;
                if self_readers.during_your_turn.contains(&reader.card) && one.seat == crate::turn::active(state) {
                    return Err(NotPorted::new(format!(
                        "la ligne persistante de power de `{}` pendant son tour (`PersistentPower::modifiers()`, fiche 3.25)",
                        reader.card
                    )));
                }
                if self_readers.other.contains(&reader.card) {
                    return Err(NotPorted::new(format!(
                        "la ligne persistante de power de `{}` (`PersistentPower::modifiers()`, fiche 3.25)",
                        reader.card
                    )));
                }
                if self_readers.while_fighting_legend.contains(&reader.card)
                    && let Some(attack) = &state.attack
                    && attack.step == crate::state::AttackStep::Fight
                {
                    // `PersistentPower::applies()` : au pas `fight`, l'adversaire une Legend IMPRIMÉE
                    // (`PersistentPower::legend()` lit le type, pas `isUnitIn`).
                    let opponent = if attack.attacker == card.id {
                        attack.target.as_deref()
                    } else {
                        Some(attack.attacker.as_str())
                    };
                    let legend = match opponent.and_then(|id| find_card(state, id)) {
                        Some(instance) => {
                            play_rules::characteristics(&instance.card)?.card_type
                                == crate::cards::ast::CardType::Legend
                        }
                        None => false,
                    };
                    if legend {
                        return Err(NotPorted::new(format!(
                            "la ligne persistante de power de `{}` contre une Legend (`PersistentPower::modifiers()`, fiche 3.25)",
                            reader.card
                        )));
                    }
                }
            }
        }
    }
    Ok(())
}

/// `PieceFilter::tagged()` : une carte qui imprime l'un des tags nommés, la casse à part (3.13, E8/2.14).
fn tagged(reading: &Reading, target: &Target, piece: &Piece) -> Result<bool, NotPorted> {
    let Some(tags) = target.tags.as_deref() else {
        return Ok(true);
    };
    if tags.is_empty() {
        return Ok(true);
    }
    let Some(card) = piece.card else {
        return Ok(false);
    };
    let read = characteristics(reading.book, &card.card)?;
    let printed: Vec<String> = read.tags.iter().map(|tag| tag.to_lowercase()).collect();
    Ok(tags.iter().any(|tag| printed.contains(&tag.to_lowercase())))
}

/// `PieceFilter::dice()` : les formes nommées (« a d6 »).
fn dice_hold(target: &Target, piece: &Piece) -> bool {
    let Some(dice) = target.dice.as_deref() else {
        return true;
    };
    match piece.die {
        Some(die) => dice.iter().any(|shape| die_shape(*shape) == die.shape),
        None => false,
    }
}

/// La `DieShape` d'un `Die` du CardAst.
fn die_shape(die: crate::cards::ast::Die) -> crate::state::DieShape {
    match die {
        crate::cards::ast::Die::D4 => crate::state::DieShape::D4,
        crate::cards::ast::Die::D6 => crate::state::DieShape::D6,
        crate::cards::ast::Die::D20 => crate::state::DieShape::D20,
    }
}

/// `PieceFilter::other()` et `same()` : `other`, ou le quantificateur `another` (E8/2.14) — pas la source de
/// l'effet, et pour un dé pas le dé que la cible de la même instruction désigne (E8/2.16).
fn other_hold(reading: &Reading, role: &str, target: &Target, piece: &Piece) -> Result<bool, NotPorted> {
    let other = target.other == Some(true) || target.quantifier == Some(Quantifier::Another);
    if !other {
        return Ok(true);
    }
    Ok(!same(reading, role, piece)?)
}

/// `PieceFilter::same()` : la pièce que « another » exclut — la source de l'effet pour une carte (pour la
/// ligne d'un Gear, son porteur porté, `bearer: equipped_card`, 4.11.3), le dé désigné par la cible de la
/// même instruction pour un dé.
fn same(reading: &Reading, role: &str, piece: &Piece) -> Result<bool, NotPorted> {
    if let Some(card) = piece.card {
        let bearer_line = reading
            .line
            .bearer
            .as_ref()
            .is_some_and(|bearer| bearer.by == crate::cards::ast::BearerBy::EquippedCard);
        let self_id = if bearer_line {
            bearer(reading.state, reading.effect)
        } else {
            Some(reading.effect.source.id.clone())
        };
        return Ok(self_id.as_deref() == Some(card.id.as_str()));
    }
    let chosen = if role == "target" {
        None
    } else {
        gig_values::chosen(reading, "target")?
    };
    Ok(match (chosen, piece.die) {
        (Some(chosen), Some(die)) => names(&chosen, die),
        _ => false,
    })
}

/// `PieceFilter::turnable()` (E8/2.23.1, 10.5, 10.31.2) : la cible d'un `ready`, ou d'un `spend` qui n'est
/// pas rival, est une carte qu'on peut tourner — une carte déjà ainsi tournée n'est pas une cible valide
/// (« ready 2 Eddies » choisit des dépensées). « Spend a rival Unit » offre chaque Unit rivale, prête ou
/// déjà dépensée (E8/2.23.8, ADR 0803, FAQ A66, A172).
fn turnable(reading: &Reading, role: &str, target: &Target, piece: &Piece) -> bool {
    let to = match reading.verb() {
        Some(Verb::Ready) => Some(crate::state::Readiness::Ready),
        Some(Verb::Spend) if target.allegiance != Some(Allegiance::Rival) => Some(crate::state::Readiness::Spent),
        _ => None,
    };
    let Some(to) = to else {
        return true;
    };
    if role != "target" {
        return true;
    }
    match piece.card {
        None => true,
        Some(card) => card.state != Some(to),
    }
}

/// `Reference::values()` : les nombres qu'une référence représente — les valeurs des Gigs d'un côté, les
/// powers courantes des Units d'un côté, le coût de la carte écartée par le `discard` le plus proche.
/// `Ok(None)` pour une forme non lue (le PHP lève alors `UnreadTarget`).
fn reference_values(reading: &Reading, quantity: &crate::cards::ast::Quantity) -> Result<Option<Vec<i64>>, NotPorted> {
    if let Some(of) = gig_values::reference_of(quantity) {
        return Ok(Some(gig_values::values_of(
            reading.state,
            reading.effect.controller,
            of,
        )));
    }
    let Some(of) = quantity.of.as_deref() else {
        return Ok(None);
    };
    // `Reference::form()` : un `of` qui n'est pas un tableau ou qui porte un `ref` n'est d'aucune forme lue.
    if of.reference.is_some() {
        return Ok(None);
    }
    match quantity.property {
        Property::Power
            if of.types.as_deref() == Some([TargetType::Unit].as_slice())
                && of.quantifier == Some(Quantifier::A)
                && of.other.is_none()
                && of.count.is_none()
                && of.players.is_none()
                && of.owner.is_none()
                && of.states.is_none()
                && of.tags.is_none()
                && of.colors.is_none()
                && of.dice.is_none()
                && of.keyword.is_none()
                && of.verb.is_none()
                && of.name.is_none()
                && of.filters.is_none()
                && of.zone.is_none()
                && of.position.is_none()
                && of.chosen_at.is_none()
                && of.designates.is_none()
                && of.antecedent.is_none()
                && of.allegiance_by_rule.is_none() =>
        {
            Ok(Some(reference_units(reading, of)?))
        }
        Property::Cost if of.verb == Some(Verb::Discard) && of.quantifier == Some(Quantifier::The) => {
            Ok(Some(reference_discarded(reading)?))
        }
        _ => Ok(None),
    }
}

/// `Reference::units()` : les powers courantes des Units d'un côté au field (« less power than a friendly
/// Unit », 3.17.2, une Legend au field en est une, 4.2.1) — chacune lue par `turn::power::of` sous la même
/// garde que `power()`.
fn reference_units(reading: &Reading, of: &Target) -> Result<Vec<i64>, NotPorted> {
    let controller = reading.effect.controller;
    let seats: Vec<i64> = match of.allegiance {
        Some(Allegiance::Friendly) => vec![controller],
        Some(Allegiance::Rival) => vec![1 - controller],
        _ => vec![controller, 1 - controller],
    };
    let mut powers = Vec::new();
    for seat in seats {
        for card in &reading.state.seats[seat as usize].zones.field {
            let read = characteristics(reading.book, &card.card)?;
            if card.equipped_to.is_none() && is_unit_in(&read, ZoneKind::Field) {
                power_guard(reading.state, seat, ZoneKind::Field, card)?;
                powers.push(crate::turn::power::of(reading.state, &card.id)?);
            }
        }
    }
    Ok(powers)
}

/// `Reference::discarded()` : le coût imprimé de la carte que le `discard` le plus proche de la ligne a
/// écartée (« cost equal to or less than the discarded card's cost ») — le `discard` précédent, remontant
/// les instructions ; aucun écarté, aucun nombre (10.6.1).
fn reference_discarded(reading: &Reading) -> Result<Vec<i64>, NotPorted> {
    let mut place = paths::before(reading.next);
    while let Some(at) = place {
        let node = paths::node(reading.ability, &at);
        if let Some(Node::Instruction(instruction)) = node
            && instruction.verb == Verb::Discard
        {
            let mut costs = Vec::new();
            for id in reading
                .bound(&at)
                .map(|binding| binding.cards.as_slice())
                .unwrap_or(&[])
            {
                if let Some(card) = find_card(reading.state, id) {
                    let read = characteristics(reading.book, &card.card)?;
                    if let Some(cost) = read.cost {
                        costs.push(cost);
                    }
                }
            }
            return Ok(costs);
        }
        place = paths::before(&at);
    }
    Ok(Vec::new())
}

/// `CharacteristicsReader::characteristics()` sur le livre de la lecture — le message que le PHP lève pour
/// une carte qu'il ne sait pas décrire.
pub fn characteristics(book: &CardBook, slug: &str) -> Result<Characteristics, NotPorted> {
    let card = book
        .card_of(slug)
        .ok_or_else(|| NotPorted::new(format!("la carte `{slug}`, absente du corpus suivi")))?;
    card.characteristics()
        .map_err(|error| NotPorted::new(format!("la carte `{slug}` ({error})")))
}

/// `Designated::bearer()` : la carte à qui la source — un Gear — est équipée maintenant ; sinon la carte à
/// qui elle l'était quand son `{Defeated}` a rencontré (E8/2.23.5, 11.23.2, 11.6.3 : le Gear va au trash
/// avec son porteur, plus équipé, 4.12.1), que l'effet en attente garde à la place de ce déclencheur
/// (`triggers.N`, contrat 1.14) ; `None` pour aucune.
pub fn bearer(state: &GameState, effect: &EffectInstance) -> Option<String> {
    for seat in &state.seats {
        for card in all_cards(seat) {
            if card.id == effect.source.id && card.equipped_to.is_some() {
                return card.equipped_to.clone();
            }
        }
    }
    let place = effect.trigger.map(|trigger| format!("triggers.{trigger}"));
    for binding in &effect.bound {
        if Some(binding.at.as_str()) == place.as_deref() {
            return binding.cards.first().cloned();
        }
    }
    None
}
