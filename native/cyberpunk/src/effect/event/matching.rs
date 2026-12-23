//! `Effect\Event\EventMatch` — si un déclencheur écrit en mots est rencontré par un événement (10.16.1) : son verbe,
//! puis son acteur et sa cible lus pour la copie qui attend ([`Listener`]) — « friendly » son siège, « this » ce
//! qu'elle désigne, « another » pas elle —, sur ce que les pièces ÉTAIENT ([`Seen`], 10.10.1).
//!
//! **Une fois par occurrence** (10.16.3) : une cible « a Gig » est rencontrée une fois par Gig déplacé ou changé,
//! chacune liant son propre Gig ; « 1 or more Gigs » une fois pour l'événement. Chaque rencontre lie ce que
//! l'événement nomme à sa place (`triggers.N.event.actor`, `…target`).
//!
//! [`unread`] nomme chaque forme que ce module ne lit pas : la ligne reste sautée, sa cause `form` (E8/2.13).

use crate::cards::ast::{
    Allegiance, Color, Comparison, Die, Event, Keyword, Property, Quantifier, Ref, State, Target, TargetType, Timing,
    TriggerKeyword, Verb, Zone,
};
use crate::cards::{CardBook, CardKey, Characteristics};
use crate::referee::NotPorted;
use crate::state::{Binding, DieIdentity, DieShape, GameState, ZoneKind};

use super::{Listener, Occurrence, Seen, VERBS};

/// Les moments d'un déclencheur qui attend un événement (10.17) — `EventMatch::EVENTS`.
pub const EVENTS: [Timing; 2] = [Timing::When, Timing::FirstTimeEachTurn];

/// Les moments d'un tour qu'un déclencheur attend (8.6.2.2, 8.16.1) — `EventMatch::MOMENTS`.
pub const MOMENTS: [Timing; 2] = [Timing::StartOfYourTurn, Timing::EndOfYourTurn];

/// L'événement attendu d'un déclencheur en mots, tel que le PHP le lit : le nœud `event` du CardAst, `null` pour un
/// moment du tour, ou un nœud non lu (ses verbes sont alors vides, comme le tableau PHP sans clef `verbs`).
#[derive(Debug, Clone, Copy)]
pub enum EventRead<'a> {
    Null,
    Event(&'a Event),
    Unparsed,
}

impl<'a> EventRead<'a> {
    /// Les verbes de l'événement attendu — `AbilityTrigger::eventVerbs()`.
    fn verbs(self) -> &'a [Verb] {
        match self {
            EventRead::Event(event) => &event.verbs,
            EventRead::Null | EventRead::Unparsed => &[],
        }
    }

    fn node(self) -> Option<&'a Event> {
        match self {
            EventRead::Event(event) => Some(event),
            EventRead::Null | EventRead::Unparsed => None,
        }
    }
}

/// Un déclencheur écrit en mots, tel que `Hearing` et `EventCondition` le lisent : son `timing` et son événement.
#[derive(Debug, Clone, Copy)]
pub struct Worded<'a> {
    pub timing: Timing,
    pub event: EventRead<'a>,
    pub text: &'a str,
}

/// Le `timing` d'un déclencheur, écrit comme le PHP l'écrit (`when`, `first_time_each_turn`, …).
pub fn timing_str(timing: Timing) -> &'static str {
    match timing {
        Timing::When => "when",
        Timing::FirstTimeEachTurn => "first_time_each_turn",
        Timing::NextTimeThisTurn => "next_time_this_turn",
        Timing::EndOfThisTurn => "end_of_this_turn",
        Timing::EndOfYourTurn => "end_of_your_turn",
        Timing::StartOfYourTurn => "start_of_your_turn",
    }
}

/// Le nom d'un type de carte, en minuscules comme le PHP le compare (`strtolower($printed->type->value)`).
pub(crate) fn type_name(card_type: crate::cards::ast::CardType) -> &'static str {
    match card_type {
        crate::cards::ast::CardType::Unit => "unit",
        crate::cards::ast::CardType::Legend => "legend",
        crate::cards::ast::CardType::Gear => "gear",
        crate::cards::ast::CardType::Program => "program",
    }
}

/// Le nom d'un type visé par un nœud, en minuscules.
pub(crate) fn target_type_name(target_type: TargetType) -> &'static str {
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

/// La forme d'un dé d'un nœud, dans la forme des dés de l'état.
fn die_shape(die: Die) -> DieShape {
    match die {
        Die::D4 => DieShape::D4,
        Die::D6 => DieShape::D6,
        Die::D20 => DieShape::D20,
    }
}

/// `EventMatch` — les lectures statiques et celles qui lisent les cartes.
pub struct EventMatch;

impl EventMatch {
    /// Le déclencheur attend-il ce verbe et ce mot-clef : la première question de [`Self::times`], sans la copie qui
    /// écoute. L'audition la pose avant de bâtir un [`Listener`] (E13/2.4) : `false`, il n'aurait rien entendu.
    pub fn awaits(worded: &Worded, occurrence: &Occurrence) -> bool {
        worded
            .event
            .node()
            .is_some_and(|event| event.verbs.contains(&occurrence.verb) && event.keyword == occurrence.keyword)
    }

    /// `EventMatch::times()` : chaque fois que le déclencheur `$index` d'une ligne est rencontré par l'événement, pour
    /// la copie `$listener`, avec ce qu'il lie. Le `book` lit les caractéristiques imprimées des pièces.
    pub fn times(
        worded: &Worded,
        index: i64,
        occurrence: &Occurrence,
        listener: &Listener,
        book: &CardBook,
        read: &GameState,
    ) -> Result<Vec<Vec<Binding>>, NotPorted> {
        let Some(event) = worded.event.node() else {
            // Un moment du tour, ou un nœud non lu : aucun verbe, donc aucun rencontre (`eventVerbs()` vide).
            return Ok(Vec::new());
        };
        if !Self::awaits(worded, occurrence) {
            return Ok(Vec::new());
        }
        let at = format!("triggers.{index}.event");
        let mut bound: Vec<Binding> = Vec::new();
        if let Some(actor) = &event.actor {
            if !Self::actor(actor, occurrence, listener, book)? {
                return Ok(Vec::new());
            }
            if let Some(piece) = &occurrence.actor {
                bound.push(Binding {
                    at: format!("{at}.actor"),
                    cards: vec![piece.id.clone()],
                    dice: Vec::new(),
                    seats: Vec::new(),
                    amount: None,
                    option: None,
                });
            }
        }
        let Some(target) = &event.target else {
            // E8/2.23.1 : un combat lie l'Unit adverse, ce que « the opposing rival Unit » désigne.
            let fight = matches!(occurrence.verb, Verb::Fight | Verb::WinFight | Verb::LoseFight)
                && occurrence.target.is_some();
            if fight {
                let piece = occurrence.target.as_ref().expect("la cible vient d'être lue");
                bound.push(Binding {
                    at: format!("{at}.target"),
                    cards: vec![piece.id.clone()],
                    dice: Vec::new(),
                    seats: Vec::new(),
                    amount: None,
                    option: None,
                });
            }
            return Ok(vec![bound]);
        };
        if Self::dice(target) {
            return Self::gigs(target, occurrence, listener, &format!("{at}.target"), bound, read);
        }
        let Some(piece) = &occurrence.target else {
            return Ok(Vec::new());
        };
        if !Self::piece(target, piece, listener, book)? {
            return Ok(Vec::new());
        }
        bound.push(Binding {
            at: format!("{at}.target"),
            cards: vec![piece.id.clone()],
            dice: Vec::new(),
            seats: Vec::new(),
            amount: None,
            option: None,
        });

        Ok(vec![bound])
    }

    /// `EventMatch::about()` : la pièce que « this » désigne quand l'événement est celui de la copie
    /// (« The first time this Unit … »), l'identité qu'une marque de première fois garde ; `None` pour une classe.
    pub fn about(worded: &Worded, listener: &Listener) -> Option<String> {
        let event = worded.event.node()?;
        for role in [&event.actor, &event.target] {
            if let Some(node) = role
                && node.reference == Some(Ref::This)
            {
                return Some(listener.self_.clone());
            }
        }

        None
    }

    /// `EventMatch::unread()` — ce que ce déclencheur ne lit pas, `None` quand tout l'est : un moment hors
    /// [`EVENTS`] et [`MOMENTS`], un verbe que le moteur n'émet pas, un mot-clef ou une durée de l'événement — mais
    /// « uses {Blocker} » (E8/2.22), le seul mot-clef qu'une pièce utilise —, un acteur ou une cible dont les mots ne
    /// sont pas lus.
    pub fn unread(worded: &Worded) -> Option<String> {
        let timing = timing_str(worded.timing);
        if MOMENTS.contains(&worded.timing) {
            return match worded.event {
                EventRead::Null => None,
                _ => Some(format!("the moment « {timing} » with an event")),
            };
        }
        if !EVENTS.contains(&worded.timing) || matches!(worded.event, EventRead::Null) {
            return Some(format!("the moment « {timing} »"));
        }
        let verbs = worded.event.verbs();
        if verbs.is_empty() || verbs.iter().any(|verb| !VERBS.contains(verb)) {
            let named = verbs.iter().map(|verb| verb_str(*verb)).collect::<Vec<_>>().join(", ");
            return Some(format!("the event « {named} »"));
        }
        let event = worded.event.node().expect("un événement lu plus haut");
        let use_alone = verbs == [Verb::Use];
        // Les clefs que le PHP autorise : pour « use », kind/verbs/actor/keyword/text ; sinon
        // kind/verbs/actor/target/passive/text. Un champ typé présent est une clef présente.
        let extra = if use_alone {
            event.target.is_some()
                || event.passive.is_some()
                || event.object.is_some()
                || event.would.is_some()
                || event.margin.is_some()
                || event.duration.is_some()
        } else {
            event.object.is_some()
                || event.keyword.is_some()
                || event.would.is_some()
                || event.margin.is_some()
                || event.duration.is_some()
        };
        let used = !use_alone || event.keyword == Some(Keyword::Blocker);
        if extra || !used {
            return Some(format!("the event « {} »: a keyword or a duration", event.text));
        }

        Self::role_unread(event.actor.as_ref(), true).or_else(|| Self::role_unread(event.target.as_ref(), false))
    }

    /// `EventMatch::roleUnread()` — les mots d'un acteur ou d'une cible que ce module ne lit pas.
    fn role_unread(node: Option<&Target>, actor: bool) -> Option<String> {
        let node = node?;
        let text = node.text.as_str();
        if actor && (node.players.is_some() || node.reference == Some(Ref::You)) {
            return match &node.players {
                None => None,
                Some(players) if players.as_slice() == [crate::cards::ast::Player::Rival] => None,
                Some(_) => Some(format!("the player « {text} »")),
            };
        }
        let dice = Self::dice(node);
        let quantifiers: &[Option<Quantifier>] = if dice {
            &[Some(Quantifier::A), Some(Quantifier::AtLeast)]
        } else {
            &[Some(Quantifier::A), Some(Quantifier::Another), None]
        };
        let states_kept: &[State] = if dice {
            &[State::Min, State::Max]
        } else {
            &[State::Equipped]
        };
        let states: Vec<State> = node
            .states
            .clone()
            .unwrap_or_default()
            .into_iter()
            .filter(|state| !states_kept.contains(state))
            .collect();
        if dice && node.zone.unwrap_or(Zone::FixerArea) != Zone::FixerArea {
            // E8/2.23.3 : « roll in a Gig from your fixer area ».
            return Some(format!("the Gig « {text} »: its area"));
        }
        let extra = Self::extra_keys(node, dice);
        let quantifier_refused = !quantifiers.contains(&node.quantifier);
        let ref_refused = node.reference.is_some() && node.reference != Some(Ref::This);
        if extra || quantifier_refused || ref_refused || !states.is_empty() {
            return Some(format!("the piece « {text} »"));
        }
        for filter in node.filters.clone().unwrap_or_default() {
            if Self::power_filter(&filter).is_none() {
                return Some(format!("the Gig « {text} »: its filter"));
            }
        }

        None
    }

    /// Les clefs d'un nœud que les listes du PHP n'autorisent pas — un champ typé présent est une clef présente.
    fn extra_keys(node: &Target, dice: bool) -> bool {
        if dice {
            // DICE_KEYS : quantifier, count, allegiance, types, dice, filters, states, zone, text.
            node.reference.is_some()
                || node.other.is_some()
                || node.players.is_some()
                || node.owner.is_some()
                || node.tags.is_some()
                || node.colors.is_some()
                || node.keyword.is_some()
                || node.verb.is_some()
                || node.name.is_some()
                || node.position.is_some()
                || node.chosen_at.is_some()
                || node.designates.is_some()
                || node.antecedent.is_some()
                || node.allegiance_by_rule.is_some()
        } else {
            // PIECE_KEYS : ref, quantifier, allegiance, types, tags, designates, states, colors, text.
            node.other.is_some()
                || node.count.is_some()
                || node.players.is_some()
                || node.owner.is_some()
                || node.dice.is_some()
                || node.keyword.is_some()
                || node.verb.is_some()
                || node.name.is_some()
                || node.filters.is_some()
                || node.zone.is_some()
                || node.position.is_some()
                || node.chosen_at.is_some()
                || node.antecedent.is_some()
                || node.allegiance_by_rule.is_some()
        }
    }

    /// `EventMatch::actor()` — l'acteur du nœud est-il celui de l'événement, pour la copie qui écoute.
    fn actor(node: &Target, occurrence: &Occurrence, listener: &Listener, book: &CardBook) -> Result<bool, NotPorted> {
        if node.reference == Some(Ref::You) {
            return Ok(occurrence.seat == listener.seat);
        }
        if let Some(players) = &node.players {
            return Ok(players.as_slice() == [crate::cards::ast::Player::Rival] && occurrence.seat != listener.seat);
        }

        match &occurrence.actor {
            None => Ok(false),
            Some(piece) => Self::piece(node, piece, listener, book),
        }
    }

    /// `EventMatch::piece()` — la pièce de l'événement rencontre-t-elle les mots du nœud, pour la copie qui écoute.
    fn piece(node: &Target, piece: &Seen, listener: &Listener, book: &CardBook) -> Result<bool, NotPorted> {
        if let Some(reference) = node.reference {
            return Ok(reference == Ref::This && piece.id == listener.self_);
        }
        if node.quantifier == Some(Quantifier::Another) && piece.id == listener.self_ {
            return Ok(false);
        }
        let printed = characteristics(book, &piece.card)?;
        let types: Vec<&str> = node
            .types
            .clone()
            .unwrap_or_default()
            .iter()
            .map(|one| target_type_name(*one))
            .collect();
        let tags: Vec<String> = node
            .tags
            .clone()
            .unwrap_or_default()
            .iter()
            .map(|tag| tag.to_lowercase())
            .collect();
        let own: Vec<String> = printed.tags.iter().map(|tag| tag.to_lowercase()).collect();

        Ok(Self::allied(node, piece.seat, listener.seat)
            && (types.is_empty() || Self::typed(&types, printed, piece.zone))
            && (tags.is_empty() || tags.iter().any(|tag| own.contains(tag)))
            && Self::coloured(node, printed.color.as_deref())
            && (!node.states.clone().unwrap_or_default().contains(&State::Equipped) || piece.equipped))
    }

    /// `EventMatch::typed()` — E8/2.23.9 : un des types nommés, une Legend du terrain étant aussi une Unit (4.2.1,
    /// ADR 0802).
    fn typed(types: &[&str], printed: &Characteristics, zone: Option<ZoneKind>) -> bool {
        types.contains(&type_name(printed.card_type))
            || (types.contains(&"unit")
                && zone.is_some()
                && (printed.card_type == crate::cards::ast::CardType::Unit
                    || (printed.card_type == crate::cards::ast::CardType::Legend && zone == Some(ZoneKind::Field))))
    }

    /// `EventMatch::coloured()` — E8/2.23.3 : la couleur imprimée parmi celles nommées.
    fn coloured(node: &Target, color: Option<&str>) -> bool {
        let colors: Vec<String> = node
            .colors
            .clone()
            .unwrap_or_default()
            .iter()
            .map(|one| match one {
                Color::Blue => "blue".to_owned(),
            })
            .collect();

        colors.is_empty() || color.is_some_and(|color| colors.iter().any(|one| one == color))
    }

    /// `EventMatch::gigs()` — une cible « a Gig » : une rencontre par Gig de l'événement, chacune liant son dé ;
    /// « at least N » une seule, groupée.
    fn gigs(
        node: &Target,
        occurrence: &Occurrence,
        listener: &Listener,
        at: &str,
        bound: Vec<Binding>,
        read: &GameState,
    ) -> Result<Vec<Vec<Binding>>, NotPorted> {
        let shapes: Vec<DieShape> = node
            .dice
            .clone()
            .unwrap_or_default()
            .iter()
            .map(|one| die_shape(*one))
            .collect();
        let mut met: Vec<DieIdentity> = Vec::new();
        for die in &occurrence.dice {
            if !Self::allied(node, die.seat, listener.seat)
                || (!shapes.is_empty() && !shapes.contains(&die.die.shape))
                || !Self::faced(node, die.value, die.die.shape.sides())
                || !Self::filtered(node, die.value, occurrence, read)?
            {
                continue;
            }
            met.push(die.die.clone());
        }
        let binding = |dice: Vec<DieIdentity>| Binding {
            at: at.to_owned(),
            cards: Vec::new(),
            dice,
            seats: Vec::new(),
            amount: None,
            option: None,
        };
        if node.quantifier == Some(Quantifier::AtLeast) {
            let count = node.count.unwrap_or(1);
            return Ok(if met.len() as i64 >= count {
                vec![[bound, vec![binding(met)]].concat()]
            } else {
                Vec::new()
            });
        }

        Ok(met
            .into_iter()
            .map(|die| [bound.clone(), vec![binding(vec![die])]].concat())
            .collect())
    }

    /// `EventMatch::faced()` — E8/2.23.3, 6.3.1 : « a min or max value », la face basse (1) ou haute (ses côtés).
    fn faced(node: &Target, value: i64, sides: i64) -> bool {
        let faces = node.states.clone().unwrap_or_default();

        faces.is_empty()
            || (faces.contains(&State::Min) && value == 1)
            || (faces.contains(&State::Max) && sides == value)
    }

    /// `EventMatch::filtered()` — « a Gig with value less than its power » : la valeur contre la Power de l'acteur,
    /// lue PARESSEUSEMENT sur `read` (l'état où l'acteur a été vu), seulement quand un filtre la demande.
    fn filtered(node: &Target, value: i64, occurrence: &Occurrence, read: &GameState) -> Result<bool, NotPorted> {
        for filter in node.filters.clone().unwrap_or_default() {
            let comparison = Self::power_filter(&filter);
            let power = match &occurrence.actor {
                Some(actor) => actor.power(read)?,
                None => None,
            };
            let Some(comparison) = comparison else {
                return Ok(false);
            };
            let Some(power) = power else {
                return Ok(false);
            };
            let met = match comparison {
                Comparison::Lt => value < power,
                Comparison::Le => value <= power,
                Comparison::Gt => value > power,
                Comparison::Ge => value >= power,
                _ => value == power,
            };
            if !met {
                return Ok(false);
            }
        }

        Ok(true)
    }

    /// « a Gig with value less than its power » : la comparaison, `None` pour tout autre filtre.
    fn power_filter(filter: &crate::cards::ast::Filter) -> Option<Comparison> {
        let reference = filter.reference.as_ref()?;
        let of = reference.of.as_ref()?;
        let antecedent = of.antecedent.as_ref()?;
        let comparison = filter.comparison?;

        (filter.property == Some(Property::Value)
            && reference.property == Property::Power
            && antecedent.at.ends_with(".event.actor")
            && matches!(
                comparison,
                Comparison::Lt | Comparison::Le | Comparison::Gt | Comparison::Ge | Comparison::Eq
            ))
        .then_some(comparison)
    }

    /// `EventMatch::allied()` — « friendly » le siège de la copie, « rival » l'autre.
    fn allied(node: &Target, seat: i64, listener: i64) -> bool {
        match node.allegiance {
            Some(Allegiance::Friendly) => seat == listener,
            Some(Allegiance::Rival) => seat != listener,
            None => true,
        }
    }

    /// `EventMatch::dice()` — une cible de Gigs : un nœud `dice`, ou des types reduits à `gig`.
    fn dice(node: &Target) -> bool {
        node.dice.is_some() || node.types.as_deref() == Some([TargetType::Gig].as_slice())
    }
}

/// `CharacteristicsReader::characteristics()` — ce que le moteur PHP lit d'une carte, ou le message qu'il lève.
pub fn characteristics<'a, K: CardKey + ?Sized>(
    book: &'a CardBook,
    slug: &K,
) -> Result<&'a Characteristics, NotPorted> {
    let card = book
        .card_of(slug)
        .ok_or_else(|| NotPorted::new(format!("la carte `{}`, absente du corpus suivi", slug.slug())))?;
    card.characteristics()
        .map_err(|error| NotPorted::new(format!("la carte `{}` ({error})", slug.slug())))
}

/// Le nom d'un verbe, écrit comme le JSON l'écrit (`win_fight`) — la sérialisation `snake_case` du vocabulaire fermé.
pub fn verb_str(verb: Verb) -> String {
    serde_json::to_value(verb)
        .ok()
        .and_then(|value| value.as_str().map(str::to_owned))
        .unwrap_or_default()
}

/// Le mot-clef d'un déclencheur à mot-clef, tel que `Triggered::pend()` le cherche (`play`, `call`, `attack`,
/// `defeated`).
pub fn keyword_str(keyword: TriggerKeyword) -> &'static str {
    match keyword {
        TriggerKeyword::Play => "play",
        TriggerKeyword::Attack => "attack",
        TriggerKeyword::Call => "call",
        TriggerKeyword::Defeated => "defeated",
    }
}
