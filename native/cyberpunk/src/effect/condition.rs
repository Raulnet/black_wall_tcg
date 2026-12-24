//! Les conditions (fiche 3.19), portées depuis `src/Plugin/CyberpunkTCG/Game/Effect/Handler/*Condition.php` :
//! `Becomes`, `Combined`, `Compare`, `Control`, `ControlMore`, `Empty`, `Event`, `Has`, `Is`, `Named` — ce que
//! `Handlers::conditions()` enregistre par son `test`, lu quand sa part se résout (10.3.3, 10.15.1, 10.16.1.1),
//! jamais stocké.
//!
//! **Ce que ce port lit, et ce qui reste « non porté ».** Une condition ne se rencontre à la résolution que dans
//! une ligne que le PHP a jugée lue entière (`Handlers::unread()`, `null`) — sinon la ligne est sautée et
//! l'effet ne devient jamais en attente. Chaque gestionnaire ci-dessous reproduit sa lecture ; depuis la fiche
//! 3.20, les formes qui demandent `Counting`, `Designated` ou `GigValues` sont servies par
//! [`super::counting`], [`super::designated`] et [`super::gig_values`]. Les formes que le PHP ne lit pas ne se
//! rencontrent jamais : le « non porté » défensif qui les rencontre le dit, sans fiche.
//!
//! | Gestionnaire | Formes évaluées ici | Formes « non portées » (fiche) |
//! |---|---|---|
//! | `empty` | `zone: fixer_area` | une autre forme (le PHP ne la lit pas) |
//! | `control_more` | `subject.players: [rival]`, `than.ref: you`, `object.types: [gig]`, `margin` ou `comparison: gt` | une autre forme (le PHP ne la lit pas) |
//! | `becomes` | l'antécédent `effects.N.target`, l'objet `gig` `min` ou `max` | une autre forme (le PHP ne la lit pas) |
//! | `compare` | `street_cred` de `you` et de `rival` (dont `difference`), `even`/`odd`, le coût du `discard` précédent, le compte des `discard`, la power de `this`, depuis la 3.20 le côté droit `gigs` (`GigValues::of`), le coût `referred` et la valeur `gig` d'un antécédent, la power du porteur `holder` | servi — les lecteurs persistants de power depuis la 3.25, le combat retenu sur une marque depuis la 3.26 (review 3.19, remarque 1, levée) |
//! | `is` | le sujet nommé `this` (sans `designates`), les formes `dice` (« it's a d20 ») et `ref: chosen`, depuis la 3.20 le sujet décrit (`Counting`), l'antécédent (`Designated::referredBy`) et `designates: equipped_card` (`Designated::holder`) | une autre forme (le PHP ne la lit pas) |
//! | `control` | le filtre `comparison: different` (« Gigs with different values »), depuis la 3.20 le `value_pair` (`GigValues::pairs`) et les objets comptés (`Counting`) | une autre forme (le PHP ne la lit pas) |
//! | `event` | `since: resolution`, « within this effect » (verbes `DONE`), `this_turn` — sur une ligne à porteur, le porteur lu depuis la 3.20 quand `this` nomme l'acteur ou la cible (le PHP calcule le porteur sans s'en servir sinon, review 3.19) | la lecture de forme `EventMatch` est la 3.29 |
//! | `has` | le sujet `this` (sans `designates`), un mot-clef de `Handlers::KEYWORDS`, depuis la 3.20 le sujet à antécédent ou `designates` | une autre forme (le PHP ne la lit pas) |
//! | `named` | le sujet `this` (sans `designates`), depuis la 3.20 le sujet à antécédent ou `designates` | une autre forme (le PHP ne la lit pas) |
//! | `all` / `any` | la jointure, chaque membre par son gestionnaire, dans l'ordre et avec le court-circuit du PHP | un membre « non porté » propage son « non porté » |

use crate::cards::CardBook;
use crate::cards::ast::{
    Ability, CardType, Comparison, Condition, ConditionNode, ConditionTest, Designates, Die, Duration, Event, Keyword,
    LineGenre, OnlyCondition, OnlyEvent, Property, Quantifier, Ref, State, Target, TargetType, Timing, Verb, Zone,
};
use crate::cards::keys::{Keyed, id};
use crate::referee::NotPorted;
use crate::state::{
    Binding, CardInstance, DieIdentity, DieShape, EffectInstance, GameState, GigDie, Readiness, SeatState, ZoneKind,
};

use super::event::EventMatch;
use super::event::matching::{EventRead, Worded};
use super::forms::{self, Unread, read_or};
use super::handlers::{ConditionHandler, KEYWORDS};
use super::{counting, designated, gig_values, paths, targets};

/// Les clefs d'une condition au-delà de celles que le gestionnaire lit — `array_diff(array_keys($condition),
/// KEYS)` : un champ `Some` est une clef présente (les artefacts n'écrivent pas les champs nuls).
macro_rules! extra_condition_keys {
    ($condition:expr, [$($field:ident),* $(,)?]) => {
        false $(|| $condition.$field.is_some())*
    };
}

/// Les clefs d'un groupe nominal au-delà de celles lues — même raisonnement pour un `Target`.
macro_rules! extra_target_keys {
    ($target:expr, [$($field:ident),* $(,)?]) => {
        false $(|| $target.$field.is_some())*
    };
}

/// `Resolving` — ce qu'une condition lit : l'état, l'effet qui se résout, la capacité de sa ligne, ce que
/// l'effet a déjà lié (`Resolving::bound()` : dans ce qu'il a fait, puis dans ce qu'il a reçu).
pub struct Resolving<'a> {
    pub state: &'a GameState,
    pub book: &'a CardBook,
    pub effect: &'a EffectInstance,
    pub ability: &'a Ability,
    /// `AbilityLine::$index` — l'index de la ligne, celui de l'effet.
    pub line_index: i64,
    /// `AbilityLine::$bearer` — une ligne à porteur lit son « this » par `Designated::holder` (3.20).
    pub line_bearer: bool,
    /// `Resolution::$next` — la place de l'instruction en cours.
    pub next: &'a str,
    /// `Resolution::$done` — ce que l'effet a fait.
    pub done: &'a [Binding],
    /// `Resolving::$chance` — le hasard que l'arbitre a composé UNE fois et threadé jusqu'ici, celui
    /// qu'un gestionnaire mélange avec (11.15.1.3, E8/2.14 — fiche 3.21, le bas de deck) ou tire avec
    /// (6.2 — fiche 3.23, le `reroll`) ; `None` pour un moteur composé sans lui (l'activation, la
    /// réponse à une demande d'effet), comme le PHP.
    pub chance: Option<&'a crate::chance::Chance>,
}

/// Un [`Resolving`] SANS son état (E13/2.3) : ce qu'un gestionnaire reçoit à côté de l'état qu'il POSSÈDE et modifie en
/// place. Il lit par [`Frame::on`] tant qu'il n'a rien écrit ; le compilateur refuse de relire cette lecture après.
#[derive(Clone, Copy)]
pub struct Frame<'a> {
    pub book: &'a CardBook,
    pub effect: &'a EffectInstance,
    pub ability: &'a Ability,
    pub line_index: i64,
    pub line_bearer: bool,
    pub next: &'a str,
    pub done: &'a [Binding],
    pub chance: Option<&'a crate::chance::Chance>,
}

impl<'a> Frame<'a> {
    /// Ce qu'une lecture voit de cet état.
    pub fn on<'s>(&self, state: &'s GameState) -> Resolving<'s>
    where
        'a: 's,
    {
        Resolving {
            state,
            book: self.book,
            effect: self.effect,
            ability: self.ability,
            line_index: self.line_index,
            line_bearer: self.line_bearer,
            next: self.next,
            done: self.done,
            chance: self.chance,
        }
    }

    /// `Resolving::bound()` — la liaison écrite à cette place, qui ne lit pas l'état.
    pub fn bound(&self, at: &str) -> Option<&'a Binding> {
        self.done
            .iter()
            .chain(self.effect.bound.iter())
            .find(|binding| binding.at == at)
    }
}

impl<'a> Resolving<'a> {
    /// `Resolving::bound()` : la liaison écrite à cette place, dans ce que l'effet a fait puis dans ce qu'il a reçu.
    pub fn bound(&self, at: &str) -> Option<&'a Binding> {
        self.done
            .iter()
            .chain(self.effect.bound.iter())
            .find(|binding| binding.at == at)
    }

    fn controller(&self) -> i64 {
        self.effect.controller
    }
}

/// `Handlers::conditions()` : ce que chaque gestionnaire de condition ne lit pas, et son verdict. Un test hors de cette
/// table n'est ni déclaré ni vérifié ([`super::handlers`]).
pub static HANDLERS: [ConditionHandler; 11] = [
    handler(ConditionTest::Compare, compare_unread, compare),
    handler(ConditionTest::Control, control_unread, control),
    handler(ConditionTest::ControlMore, control_more_unread, control_more),
    handler(ConditionTest::Is, is_unread, is),
    handler(ConditionTest::Event, event_unread, event),
    handler(ConditionTest::Has, has_unread, has),
    handler(ConditionTest::Named, named_unread, named),
    handler(ConditionTest::Empty, empty_unread, empty),
    handler(ConditionTest::Becomes, becomes_unread, becomes),
    handler(ConditionTest::All, combined_unread, combined),
    handler(ConditionTest::Any, combined_unread, combined),
];

const fn handler(
    test: ConditionTest,
    unread: fn(&Condition) -> Unread,
    holds: fn(&Resolving, &Condition) -> Result<bool, NotPorted>,
) -> ConditionHandler {
    ConditionHandler { test, unread, holds }
}

/// `Handlers::condition($test)->holds($context, $condition)` : le verdict d'une condition, lu maintenant.
pub fn holds(context: &Resolving, node: &ConditionNode) -> Result<bool, NotPorted> {
    let ConditionNode::Condition(condition) = node else {
        // Une condition non lue ne se résout jamais : sa ligne est sautée avant de devenir en attente.
        return Err(NotPorted::new(
            "une condition non lue du CardAst, que le PHP refuse en levant".to_owned(),
        ));
    };
    let handler = HANDLERS.iter().find(|handler| handler.test == condition.test);

    handler.map_or_else(
        || {
            Err(NotPorted::new(format!(
                "aucun gestionnaire ne vérifie `{:?}`",
                condition.test
            )))
        },
        |handler| (handler.holds)(context, condition),
    )
}

fn empty_unread(condition: &Condition) -> Unread {
    let read = condition.only(&["zone"]) && condition.zone == Some(Zone::FixerArea);

    read_or(read, "empty: its area")
}

/// `EmptyCondition` — « If your fixer area is empty » (E8/2.23.3, 5.10, FAQ A193) : aucun dé de Gig dans le
/// Fixer area du contrôleur de l'effet.
fn empty(context: &Resolving, condition: &Condition) -> Result<bool, NotPorted> {
    let read = !extra_condition_keys!(
        condition,
        [
            negated, subject, object, than, margin, left, right, comparison, difference, checked_at, when_none, since,
            value, keyword, event, name, conditions
        ]
    ) && condition.zone == Some(Zone::FixerArea);
    if !read {
        return Err(unread("empty", "sa zone"));
    }
    Ok(context.state.seats[context.controller() as usize]
        .zones
        .fixer
        .is_empty())
}

fn control_more_unread(condition: &Condition) -> Unread {
    let rival = |subject: &Target| subject.players.as_deref() == Some([crate::cards::ast::Player::Rival].as_slice());
    let gigs = |object: &Target| forms::typed(object, &[TargetType::Gig]) && object.only(&["types"]);
    let read = condition.only(&["subject", "object", "than", "margin", "comparison"])
        && condition.subject.as_ref().is_some_and(rival)
        && condition.than.as_ref().and_then(|than| than.reference) == Some(Ref::You)
        && condition.object.as_ref().is_some_and(gigs)
        && (condition.margin.is_some() != (condition.comparison == Some(Comparison::Gt)));

    read_or(read, "control_more: its form")
}

/// `ControlMoreCondition` — « a Rival controls more Gigs than you », « … at least N more » (E8/2.20) : les dés
/// du Gig area du Rival contre ceux du contrôleur, chaque dé compté, les volés compris.
fn control_more(context: &Resolving, condition: &Condition) -> Result<bool, NotPorted> {
    let read = !extra_condition_keys!(condition, [negated, left, right, difference, checked_at, when_none, since, value, keyword, event, name, zone, conditions])
        && condition.subject.as_ref().is_some_and(|subject| {
            subject.players.as_deref() == Some([crate::cards::ast::Player::Rival].as_slice())
        })
        && condition
            .than
            .as_ref()
            .is_some_and(|than| than.reference == Some(Ref::You))
        && condition.object.as_ref().is_some_and(|object| {
            object.types.as_deref() == Some([TargetType::Gig].as_slice())
                && !extra_target_keys!(object, [reference, quantifier, other, count, players, owner, allegiance, states, tags, colors, dice, keyword, verb, name, filters, zone, position, chosen_at, designates, antecedent, allegiance_by_rule])
        })
        // `is_int($condition['margin'] ?? null) xor 'gt' === ($condition['comparison'] ?? null)`
        && (condition.margin.is_some() != (condition.comparison == Some(Comparison::Gt)));
    if !read {
        return Err(unread("control_more", "sa forme"));
    }
    let controller = context.controller();
    let gap = context.state.seats[(1 - controller) as usize].zones.gig.len() as i64
        - context.state.seats[controller as usize].zones.gig.len() as i64;

    Ok(gap >= condition.margin.unwrap_or(1))
}

fn becomes_unread(condition: &Condition) -> Unread {
    let extreme = |object: &Target| {
        forms::typed(object, &[TargetType::Gig])
            && matches!(object.states.as_deref(), Some([State::Min] | [State::Max]))
            && object.only(&["quantifier", "states", "types"])
    };
    let read = condition.only(&["subject", "object"])
        && instruction_at(condition).is_some()
        && condition.object.as_ref().is_some_and(extreme);

    read_or(read, "becomes: its subject or its object")
}

/// `BecomesCondition` — « If it becomes a min Gig » (E8/2.23.3, 6.3.1, FAQ A129) : le Gig qu'une instruction
/// précédente de la ligne a changé montre maintenant sa plus basse (`min`) ou sa plus haute (`max`) valeur.
fn becomes(context: &Resolving, condition: &Condition) -> Result<bool, NotPorted> {
    let read = !extra_condition_keys!(
        condition,
        [
            negated, than, margin, left, right, comparison, difference, checked_at, when_none, since, value, keyword,
            event, name, zone, conditions
        ]
    );
    let at = instruction_at(condition);
    let object_read = condition.object.as_ref().is_some_and(|object| {
        object.types.as_deref() == Some([TargetType::Gig].as_slice())
            && matches!(object.states.as_deref(), Some([State::Min]) | Some([State::Max]))
            && !extra_target_keys!(
                object,
                [
                    reference,
                    other,
                    count,
                    players,
                    owner,
                    allegiance,
                    tags,
                    colors,
                    dice,
                    keyword,
                    verb,
                    name,
                    filters,
                    zone,
                    position,
                    chosen_at,
                    designates,
                    antecedent,
                    allegiance_by_rule
                ]
            )
    });
    let (Some(at), true) = (at, read && object_read) else {
        return Err(unread("becomes", "son sujet ou son objet"));
    };
    let object = condition.object.as_ref().expect("lu plus haut");
    let max = object.states.as_deref() == Some([State::Max].as_slice());
    let changed: Vec<DieIdentity> = context
        .bound(&at)
        .map(|binding| binding.dice.clone())
        .unwrap_or_default();
    for identity in &changed {
        // Le PHP parcourt les deux sièges et garde la DERNIÈRE valeur trouvée (`$shows = … ? $die->value : $shows`).
        let mut shows: Option<i64> = None;
        for seat in &context.state.seats {
            for die in &seat.zones.gig {
                if names(identity, die) {
                    shows = Some(die.value);
                }
            }
        }
        let expected = if max { identity.shape.sides() } else { 1 };
        if shows != Some(expected) {
            return Ok(false);
        }
    }

    Ok(!changed.is_empty())
}

/// `BecomesCondition::instruction()` : la place de l'instruction dont le sujet est la cible (`effects.0` pour
/// `effects.0.target`), `None` pour une autre forme.
fn instruction_at(condition: &Condition) -> Option<String> {
    let subject = condition.subject.as_ref()?;
    if !matches!(subject.reference, Some(Ref::It) | Some(Ref::That)) {
        return None;
    }
    let at = &subject.antecedent.as_ref()?.at;
    let rest = at.strip_prefix("effects.")?;
    let (index, suffix) = rest.split_once('.')?;
    if suffix != "target" || index.is_empty() || !index.bytes().all(|byte| byte.is_ascii_digit()) {
        return None;
    }
    Some(format!("effects.{index}"))
}

/// `DieIdentity::names()` : le même propriétaire et la même forme.
fn names(identity: &DieIdentity, die: &GigDie) -> bool {
    identity.owner == die.owner && identity.shape == die.shape
}

/// `CompareCondition::unread()` : ses clefs, puis une différence ou une comparaison entre deux côtés lus par [`side`].
fn compare_unread(condition: &Condition) -> Unread {
    let extra = condition.beyond(&["left", "right", "comparison", "value", "difference"]);
    if !extra.is_empty() {
        return Some(format!("compare: « {} »", extra.join(", ")));
    }
    let (left, right) = (side(condition.left.as_ref()), side(condition.right.as_ref()));
    let ordered = matches!(
        condition.comparison,
        Some(Comparison::Gt | Comparison::Lt | Comparison::Ge | Comparison::Le | Comparison::Eq)
    );
    if let Some(difference) = condition.difference {
        let sides = left == Some(Side::You) && right == Some(Side::Rival);
        return read_or(
            difference && sides && condition.value.is_some() && ordered,
            "compare: its difference",
        );
    }
    let parity = matches!(condition.comparison, Some(Comparison::Even | Comparison::Odd));
    if !ordered && !parity {
        let comparison = condition.comparison.as_ref().map_or_else(|| "?".to_owned(), id);
        return Some(format!("compare: the comparison « {comparison} »"));
    }
    if matches!(left, None | Some(Side::Rival | Side::Gigs)) {
        return Some("compare: its left side".to_owned());
    }
    let alone = condition.right.is_none() && condition.value.is_none();
    let against = match right {
        None => condition.right.is_none(),
        Some(Side::Rival) => true,
        Some(Side::Gigs) => condition.comparison == Some(Comparison::Eq),
        Some(_) => false,
    };

    read_or(parity == alone && against, "compare: its right side")
}

/// `CompareCondition` — un nombre de la partie contre un nombre imprimé ou un autre (E8/2.12, 10.3.3).
fn compare(context: &Resolving, condition: &Condition) -> Result<bool, NotPorted> {
    // `unread()` d'abord, dans l'ordre du PHP : les clefs en trop, la `difference`, la comparaison, les côtés.
    if extra_condition_keys!(
        condition,
        [
            negated, subject, object, than, margin, checked_at, when_none, since, keyword, event, name, zone,
            conditions
        ]
    ) {
        return Err(unread("compare", "ses clefs"));
    }
    if condition.difference.is_some() {
        return differs(context, condition);
    }
    let Some(comparison) = condition.comparison else {
        return Err(unread("compare", "sa comparaison"));
    };
    if !matches!(
        comparison,
        Comparison::Even
            | Comparison::Odd
            | Comparison::Gt
            | Comparison::Lt
            | Comparison::Ge
            | Comparison::Le
            | Comparison::Eq
    ) {
        return Err(unread("compare", "sa comparaison"));
    }
    let left_side = condition.left.as_ref().and_then(|quantity| side(Some(quantity)));
    if !matches!(
        left_side,
        Some(Side::You | Side::This | Side::Holder | Side::Discarded | Side::Referred | Side::Gig | Side::Discards)
    ) {
        return Err(unread("compare", "son côté gauche"));
    }
    let parity = matches!(comparison, Comparison::Even | Comparison::Odd);
    // `$parity !== (null === $right && !isset($condition['value']))`
    if parity != (condition.right.is_none() && condition.value.is_none()) {
        return Err(unread("compare", "son côté droit"));
    }
    if let Some(right) = condition.right.as_ref() {
        match side(Some(right)) {
            Some(Side::Rival) => {}
            Some(Side::Gigs) if comparison == Comparison::Eq => {}
            _ => return Err(unread("compare", "son côté droit")),
        }
    }

    // `holds()` : le nombre de gauche, `null` — 11.2.3, 2.10.2 : Null is no number.
    let Some(left) = number(context, left_side, condition.left.as_ref())? else {
        return Ok(false);
    };
    if condition.right.as_ref().and_then(|right| side(Some(right))) == Some(Side::Gigs) {
        // « the value of a friendly Gig » — les valeurs des Gigs d'un côté (`GigValues::of()`, E8/2.14 :
        // `eq` contre l'une d'elles).
        let of = condition
            .right
            .as_ref()
            .and_then(gig_values::reference_of)
            .ok_or_else(|| unread("compare", "son côté droit"))?;
        return Ok(gig_values::values_of(context.state, context.controller(), of).contains(&left));
    }
    let right: Option<i64> = match condition.right.as_ref() {
        None => condition.value,
        Some(_) => street_cred(context.state, 1 - context.controller()),
    };

    Ok(match comparison {
        Comparison::Even => left % 2 == 0,
        Comparison::Odd => left % 2 != 0,
        _ => match right {
            Some(right) => compared(left, comparison, right),
            None => false,
        },
    })
}

/// `CompareCondition::differenceUnread()` puis `differs()` — « your ☆ differs from a Rival's by 10+ » (E8/2.16).
fn differs(context: &Resolving, condition: &Condition) -> Result<bool, NotPorted> {
    let sides = [
        condition.left.as_ref().and_then(|quantity| side(Some(quantity))),
        condition.right.as_ref().and_then(|quantity| side(Some(quantity))),
    ];
    let read = condition.difference == Some(true)
        && sides == [Some(Side::You), Some(Side::Rival)]
        && condition.value.is_some()
        && matches!(
            condition.comparison,
            Some(Comparison::Gt | Comparison::Lt | Comparison::Ge | Comparison::Le | Comparison::Eq)
        );
    if !read {
        return Err(unread("compare", "sa difference"));
    }
    let controller = context.controller();
    let (Some(mine), Some(theirs)) = (
        street_cred(context.state, controller),
        street_cred(context.state, 1 - controller),
    ) else {
        return Ok(false);
    };

    Ok(compared(
        (mine - theirs).abs(),
        condition.comparison.expect("lue plus haut"),
        condition.value.expect("lue plus haut"),
    ))
}

/// `CompareCondition::compared()`.
fn compared(left: i64, comparison: Comparison, right: i64) -> bool {
    match comparison {
        Comparison::Gt => left > right,
        Comparison::Lt => left < right,
        Comparison::Ge => left >= right,
        Comparison::Le => left <= right,
        _ => left == right,
    }
}

/// Le côté lu d'un `left`/`right` — `CompareCondition::side()`.
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
enum Side {
    You,
    This,
    Holder,
    Discarded,
    Referred,
    Gig,
    Discards,
    Rival,
    Gigs,
}

/// `CompareCondition::side()` : `you`, `this`, `holder`, `discarded`, `referred`, `gig`, `discards`, `rival`,
/// `gigs` — le côté lu —, `None` pour une forme non lue.
fn side(quantity: Option<&crate::cards::ast::Quantity>) -> Option<Side> {
    let quantity = quantity?;
    let of = quantity.of.as_deref()?;
    match quantity.property {
        Property::StreetCred if of.reference == Some(Ref::You) => Some(Side::You),
        Property::Power if of.reference == Some(Ref::This) => {
            Some(if of.designates == Some(Designates::EquippedCard) {
                Side::Holder
            } else {
                Side::This
            })
        }
        Property::StreetCred if of.players.as_deref() == Some([crate::cards::ast::Player::Rival].as_slice()) => {
            Some(Side::Rival)
        }
        Property::Cost if of.verb == Some(Verb::Discard) && of.quantifier == Some(Quantifier::The) => {
            Some(Side::Discarded)
        }
        Property::Cost if of.antecedent.is_some() => Some(Side::Referred),
        Property::Value if of.antecedent.is_some() => Some(Side::Gig),
        Property::Count if of.verb == Some(Verb::Discard) && of.quantifier == Some(Quantifier::All) => {
            Some(Side::Discards)
        }
        Property::Value if gigs_reference(of) => Some(Side::Gigs),
        _ => None,
    }
}

/// `GigValues::reference()` : la forme « the value of a friendly Gig » — un `of` sans `ref`, `types: [gig]` ou
/// des `dice` sans `types`, `quantifier: any` ou `a` (le `property: value` est celui de l'appelant).
fn gigs_reference(of: &Target) -> bool {
    let dice = of.dice.is_some() && of.types.is_none();
    (of.types.as_deref() == Some([TargetType::Gig].as_slice()) || dice)
        && of.reference.is_none()
        && matches!(of.quantifier, Some(Quantifier::Any) | Some(Quantifier::A))
}

/// `CompareCondition::number()` : le nombre du côté gauche.
fn number(
    context: &Resolving,
    side: Option<Side>,
    left: Option<&crate::cards::ast::Quantity>,
) -> Result<Option<i64>, NotPorted> {
    match side {
        Some(Side::Discarded) => discarded(context),
        Some(Side::Referred) => {
            // E8/2.23 : le coût imprimé de la carte qu'une instruction plus tôt a rencontrée — « If its
            // cost equals the value of a friendly Gig » (Heywood Ripperdoc : le Gear vaincu, au trash),
            // `null` quand elle n'en a rencontré aucune (10.6.1). Le nœud synthétique du PHP n'a pas
            // d'acteur : `Chooser::seats()` rend le contrôleur.
            let target = Target {
                reference: Some(Ref::That),
                antecedent: left
                    .and_then(|quantity| quantity.of.as_deref())
                    .and_then(|of| of.antecedent.clone()),
                ..Target::default()
            };
            for id in designated::referred_by(context, &[context.controller()], &target)? {
                if let Some(card) = targets::find_card(context.state, &id) {
                    return Ok(targets::characteristics(context.book, &card.card)?.cost);
                }
            }
            Ok(None)
        }
        Some(Side::Gig) => {
            // E8/2.23.1 : la valeur du Gig qu'un antécédent nomme — « if its value is even » (Rogue
            // Amendiares : Preem Solo, le Gig que son événement a volé), lue où le dé gist maintenant
            // (11.5.1.2 : un Gig volé garde sa valeur) ; `null` quand la liaison ne nomme aucun dé
            // encore en zone de Gig (10.6.1).
            let at = left
                .and_then(|quantity| quantity.of.as_deref())
                .and_then(|of| of.antecedent.as_ref())
                .map(|antecedent| antecedent.at.as_str())
                .unwrap_or("");
            let die = context.bound(at).and_then(|binding| binding.dice.first());
            match die {
                None => Ok(None),
                Some(identity) => Ok(gig_values::located(context.state, identity).map(|(_, die)| die.value)),
            }
        }
        Some(Side::Discards) => Ok(Some(discards(context)?)),
        Some(Side::Holder) => {
            // `Designated::holder()` puis `CurrentPower::of()` du porteur — la power du porteur est lue comme celle de
            // `this` : la garde de la review 3.19 (remarque 1) est levée par les fiches 3.25 et 3.26.
            let Some(holder) = designated::holder(context) else {
                return Ok(None);
            };
            crate::turn::power::of(context.state, &holder).map(Some)
        }
        Some(Side::This) => {
            let source = &context.effect.source;
            let board = matches!(source.zone, Some(ZoneKind::Field) | Some(ZoneKind::Legends));
            let there = source
                .seat
                .is_some_and(|seat| zone_of(&context.state.seats[seat as usize], &source.id) == source.zone);
            if !board || !there {
                // 10.10.1, 11.23.3 : la power qu'elle avait quand elle y était encore (`EffectSource::$power`).
                return Ok(source.power);
            }
            // `CurrentPower::of()` — `power::of` lit les modificateurs des effets à durée, les lecteurs
            // persistants (3.25) et le combat retenu sur une marque (3.26, via `Attack::fought`) : la garde
            // de la review 3.19 (remarque 1) est levée par les fiches 3.25 et 3.26.
            crate::turn::power::of(context.state, &source.id).map(Some)
        }
        // `you` — et tout côté que `number()` ne distingue pas : le Street Cred du contrôleur.
        _ => Ok(street_cred(context.state, context.controller())),
    }
}

/// `StreetCred::of()` — la somme des valeurs des Gigs du Gig area, `null` s'il n'y en a aucun (11.2.3).
fn street_cred(state: &GameState, seat: i64) -> Option<i64> {
    let gigs = &state.seats[seat as usize].zones.gig;
    if gigs.is_empty() {
        None
    } else {
        Some(gigs.iter().map(|die| die.value).sum())
    }
}

/// `CompareCondition::discarded()` — le coût imprimé de la carte que le `discard` précédent de la ligne a
/// écartée, `null` quand il n'y en a pas (10.6.1).
fn discarded(context: &Resolving) -> Result<Option<i64>, NotPorted> {
    let mut place = paths::before(context.next);
    while let Some(at) = place {
        let card = context.bound(&at).and_then(|binding| binding.cards.first());
        let verb = paths::node(context.ability, &at).and_then(super::asked::node_verb);
        if verb == Some(Verb::Discard) {
            let Some(id) = card else {
                return Ok(None);
            };
            // Le PHP rend `null` quand la carte n'est nulle part, et lève pour une carte que le corpus ne
            // décrit pas (`characteristics()` la nomme) — « non porté » plutôt qu'une valeur silencieuse
            // (review 3.19, nit).
            return match find_card(context.state, id) {
                Some(instance) => Ok(crate::turn::play_rules::characteristics(&instance.card)?.cost),
                None => Ok(None),
            };
        }
        place = paths::before(&at);
    }
    Ok(None)
}

/// `CompareCondition::discards()` — « the total number of discarded cards » (Shattered Memories) : les cartes
/// que chaque `discard` de la résolution a écartées, ceux de cette ligne et ceux des lignes précédentes du même
/// Program, que sa mémoire donne à `lines.{L}.effects.{N}`.
fn discards(context: &Resolving) -> Result<i64, NotPorted> {
    let mut count = 0;
    for (index, effect) in context.ability.effects.iter().enumerate() {
        if super::asked::node_verb(effect) == Some(Verb::Discard) {
            count += context
                .bound(&format!("effects.{index}"))
                .map(|binding| binding.cards.len() as i64)
                .unwrap_or(0);
        }
    }
    // La mémoire d'un Program : `foreach ($context->effect()->bound as $binding)` — ses liaisons reçues.
    for binding in &context.effect.bound {
        let Some(rest) = binding.at.strip_prefix("lines.") else {
            continue;
        };
        let Some((line, place)) = rest.split_once('.') else {
            continue;
        };
        // `/^lines\.(\d+)\.(effects\.\d+)$/`
        let Some(digits) = place.strip_prefix("effects.") else {
            continue;
        };
        if line.is_empty()
            || !line.bytes().all(|byte| byte.is_ascii_digit())
            || digits.is_empty()
            || !digits.bytes().all(|byte| byte.is_ascii_digit())
        {
            continue;
        }
        let Ok(line) = line.parse::<i64>() else {
            continue;
        };
        // `Abilities::abilities()` lève pour une carte sans artefact lisible — « non porté » plutôt qu'un
        // silence (review 3.19, nit).
        let lines = super::ability::lines(context.book, &context.effect.source.card)?;
        for candidate in lines {
            if candidate.index != line {
                continue;
            }
            let Some(ability) = candidate.ability.as_ref() else {
                continue;
            };
            if paths::node(ability, place).and_then(super::asked::node_verb) == Some(Verb::Discard) {
                count += binding.cards.len() as i64;
            }
        }
    }
    Ok(count)
}

/// `IsCondition::unread()` : un dé d'une forme, le type choisi, une pièce nommée dans un état, ou des pièces comptées.
fn is_unread(condition: &Condition) -> Unread {
    let (subject, object) = (condition.subject.as_ref(), condition.object.as_ref());
    let named = subject.and_then(named_subject).is_some();
    if object.is_some_and(|object| object.dice.is_some()) {
        return read_or(shapes(condition).is_some(), "is: its shape");
    }
    if named && object.is_some_and(chosen_type_form) {
        return None;
    }
    let (Some(subject), Some(object)) = (subject, object) else {
        return Some("is: its object".to_owned());
    };
    if !object.only(&["quantifier", "states", "types", "tags"]) {
        return Some("is: its object".to_owned());
    }
    if named {
        let unread = |state: &&State| matches!(state, State::Min | State::Max | State::LowestPower);
        let state = object.states.iter().flatten().find(unread);
        return state.map(|state| format!("is: the state « {} »", id(state)));
    }
    let all = subject.quantifier == Some(Quantifier::All);
    let counted = all || matches!(subject.quantifier, Some(Quantifier::A | Quantifier::AtLeast));
    let alone = !all || forms::pieces(&counting::merged(subject, None)).is_none();
    let read = counted && alone && forms::pieces(&counting::merged(subject, Some(object))).is_none();

    read_or(read, "is: its subject")
}

/// `IsCondition` — ce qu'une pièce EST maintenant (E8/2.20, 10.3.3).
fn is(context: &Resolving, condition: &Condition) -> Result<bool, NotPorted> {
    let subject = condition.subject.as_ref();
    let object = condition.object.as_ref();
    // E8/2.23.3 : « If it's a d20 » — un dé qu'un déclencheur a lié, de l'une de ces formes.
    if object.is_some_and(|object| object.dice.is_some()) {
        let Some((at, shapes)) = shapes(condition) else {
            return Err(unread("is", "sa forme"));
        };
        let dice: Vec<DieIdentity> = context
            .bound(&at)
            .map(|binding| binding.dice.clone())
            .unwrap_or_default();
        let other = dice
            .iter()
            .filter(|die| !shapes.iter().any(|shape| die_name(die.shape) == shape.as_str()))
            .count();
        return Ok(!dice.is_empty() && other == 0);
    }
    // E8/2.23.1 : « If it's the chosen type » (Misty) — le type qu'un `choose` de la ligne a choisi. `holds()`
    // le lit dès que l'objet a cette forme, sujet nommé ou non.
    let mut types: Vec<TargetType> = object
        .map(|object| object.types.clone().unwrap_or_default())
        .unwrap_or_default();
    let mut states: Vec<State> = object_states(condition);
    let mut tags: Vec<String> = object_tags(condition);
    let chosen_form = object.is_some_and(chosen_type_form);
    if chosen_form {
        let Some(card_type) = chosen(context) else {
            return Ok(false); // 10.6.1 : no type was chosen
        };
        types = vec![match card_type {
            CardType::Legend => TargetType::Legend,
            CardType::Unit => TargetType::Unit,
            CardType::Gear => TargetType::Gear,
            CardType::Program => TargetType::Program,
        }];
        states = Vec::new();
        tags = Vec::new();
    }
    let named = subject.and_then(named_subject);
    if let Some(named) = named {
        // Un sujet nommé : l'objet doit être lu (ses clefs, ses états) — `unread()` le vérifie avant, SAUF pour
        // la forme « chosen type », qu'il retourne avant ce contrôle et que `holds()` remplace.
        let Some(object) = object else {
            return Err(unread("is", "son objet"));
        };
        if !chosen_form {
            if extra_target_keys!(
                object,
                [
                    reference,
                    other,
                    count,
                    players,
                    owner,
                    allegiance,
                    colors,
                    dice,
                    keyword,
                    verb,
                    name,
                    filters,
                    zone,
                    position,
                    chosen_at,
                    designates,
                    antecedent,
                    allegiance_by_rule
                ]
            ) {
                return Err(unread("is", "son objet"));
            }
            if states.iter().any(|state| {
                !matches!(
                    state,
                    State::Ready
                        | State::Spent
                        | State::FaceUp
                        | State::FaceDown
                        | State::Equipped
                        | State::Unequipped
                )
            }) {
                return Err(unread("is", "son état"));
            }
        }
        let ids = is_ids(context, subject.expect("lu plus haut"), named)?;
        let mut not = 0;
        for id in &ids {
            if !is_piece(context.state, id, &types, &states, &tags)? {
                not += 1;
            }
        }
        return Ok(!ids.is_empty() && not == 0);
    }
    // Un sujet décrit : les pièces que `Counting` compte (E8/2.20). `unread()` du PHP d'abord, dans son
    // ordre : le sujet et l'objet sont des tableaux, les clefs de l'objet parmi `quantifier, text,
    // states, types, tags`, le quantificateur du sujet parmi `a, all, at_least` — les formes que
    // `Counting` ne lit pas propagent leur garde dans `count()`.
    let (Some(subject), Some(object)) = (subject, object) else {
        return Err(unread("is", "son objet"));
    };
    if extra_target_keys!(
        object,
        [
            reference,
            other,
            count,
            players,
            owner,
            allegiance,
            colors,
            dice,
            keyword,
            verb,
            name,
            filters,
            zone,
            position,
            chosen_at,
            designates,
            antecedent,
            allegiance_by_rule
        ]
    ) {
        return Err(unread("is", "son objet"));
    }
    if !matches!(
        subject.quantifier,
        Some(Quantifier::A | Quantifier::All | Quantifier::AtLeast)
    ) {
        return Err(unread("is", "son sujet"));
    }
    let are = counting::count(context, &counting::merged(subject, Some(object)))?;
    if subject.quantifier == Some(Quantifier::All) {
        let all = counting::count(context, &counting::merged(subject, None))?;
        return Ok(all == are && (all > 0 || condition.when_none != Some(false)));
    }
    Ok(match subject.quantifier {
        Some(Quantifier::AtLeast) => are >= subject.count.unwrap_or(1),
        _ => are >= 1,
    })
}

/// `IsCondition::shapes()` — « If it's a d20 » (Kerry Eurodyne) : la place de la liaison et les formes lues.
fn shapes(condition: &Condition) -> Option<(String, Vec<String>)> {
    let subject = condition.subject.as_ref()?;
    if subject.reference != Some(Ref::It) {
        return None;
    }
    let at = &subject.antecedent.as_ref()?.at;
    // `/^triggers\.\d+\.event\.target$/`
    let rest = at.strip_prefix("triggers.")?;
    let (index, suffix) = rest.split_once('.')?;
    if suffix != "event.target" || index.is_empty() || !index.bytes().all(|byte| byte.is_ascii_digit()) {
        return None;
    }
    let object = condition.object.as_ref()?;
    if extra_target_keys!(
        object,
        [
            reference,
            other,
            count,
            players,
            owner,
            allegiance,
            types,
            states,
            tags,
            colors,
            keyword,
            verb,
            name,
            filters,
            zone,
            position,
            chosen_at,
            designates,
            antecedent,
            allegiance_by_rule
        ]
    ) || object.dice.is_none()
    {
        return None;
    }
    Some((
        at.clone(),
        object
            .dice
            .as_ref()
            .expect("lu plus haut")
            .iter()
            .map(die_str)
            .collect(),
    ))
}

/// `IsCondition::chosenType()` — « the chosen type » : `ref: chosen` d'un type de carte.
fn chosen_type_form(object: &Target) -> bool {
    object.reference == Some(Ref::Chosen)
        && object.types.as_deref() == Some([TargetType::CardType].as_slice())
        && !extra_target_keys!(
            object,
            [
                quantifier,
                other,
                count,
                players,
                owner,
                allegiance,
                states,
                tags,
                colors,
                dice,
                keyword,
                verb,
                name,
                filters,
                zone,
                position,
                chosen_at,
                designates,
                antecedent,
                allegiance_by_rule
            ]
        )
}

/// `IsCondition::chosen()` — le type de carte que le `choose` de la ligne a choisi, `None` quand aucun ne l'a été.
fn chosen(context: &Resolving) -> Option<CardType> {
    for (index, effect) in context.ability.effects.iter().enumerate() {
        if super::asked::node_verb(effect) != Some(Verb::Choose) {
            continue;
        }
        let option = context
            .bound(&format!("effects.{index}.target"))
            .and_then(|binding| binding.option);
        let Some(option) = option else {
            continue;
        };
        // `CardType::cases()[$option] ?? null` — l'ordre de l'enum PHP : Legend, Unit, Gear, Program.
        return match option {
            0 => Some(CardType::Legend),
            1 => Some(CardType::Unit),
            2 => Some(CardType::Gear),
            3 => Some(CardType::Program),
            _ => None,
        };
    }
    None
}

/// `IsCondition::named()` — `this` pour la source, `antecedent` pour les pièces d'une instruction précédente,
/// `None` pour des pièces décrites.
fn named_subject(subject: &Target) -> Option<Named> {
    match subject.reference {
        Some(Ref::This) => return Some(Named::This),
        Some(Ref::It) | Some(Ref::That) => {}
        _ => return None,
    }
    let antecedent = subject.antecedent.as_ref()?;
    if antecedent.reference == Some(crate::cards::ast::AntecedentRef::This) {
        return Some(Named::This);
    }
    antecedent.at.starts_with("effects.").then_some(Named::Antecedent)
}

#[derive(Debug, Clone, Copy, PartialEq, Eq)]
enum Named {
    This,
    Antecedent,
}

/// `IsCondition::ids()` : `this` — la source, ou le porteur d'un Gear pour son « this Unit »
/// (`designates: equipped_card`, lu dans le sujet PUIS dans son antécédent) ; un antécédent — les pièces
/// que la liaison de son instruction désigne (`Designated::referredBy`, le nœud synthétique du PHP n'ayant
/// pas d'acteur, `Chooser::seats()` rend le contrôleur).
fn is_ids(context: &Resolving, subject: &Target, named: Named) -> Result<Vec<String>, NotPorted> {
    match named {
        Named::This => {
            let designates = subject
                .designates
                .or(subject.antecedent.as_ref().and_then(|antecedent| antecedent.designates));
            if designates == Some(Designates::EquippedCard) {
                return Ok(designated::holder(context).into_iter().collect());
            }
            Ok(vec![context.effect.source.id.clone()])
        }
        Named::Antecedent => designated::referred_by(context, &[context.controller()], subject),
    }
}

/// `NamedPiece::ids()` — pour `has` et `named` : le `designates` se lit dans le sujet SEUL, contrairement
/// à `IsCondition::ids()`, et le porteur se replie sur celui que le déclencheur créé a lié
/// (`NamedPiece::held()`, 10.10.1).
fn named_piece_ids(context: &Resolving, subject: &Target) -> Result<Vec<String>, NotPorted> {
    if subject.reference == Some(Ref::This) {
        if subject.designates == Some(Designates::EquippedCard) {
            return Ok(designated::holder(context)
                .or_else(|| held(context))
                .into_iter()
                .collect());
        }
        return Ok(vec![context.effect.source.id.clone()]);
    }
    designated::referred_by(context, &[context.controller()], subject)
}

/// `NamedPiece::held()` (10.10.1) : le porteur qu'un Gear avait quand le déclencheur qui apporte cet
/// effet a été créé, lié à `{node}.holder` — `None` pour un effet qu'aucun déclencheur créé n'apporte.
fn held(context: &Resolving) -> Option<String> {
    let node = context.effect.node.as_ref()?;
    context
        .bound(&format!("{node}.holder"))
        .and_then(|binding| binding.cards.first().cloned())
}

/// `IsCondition::is()` — la pièce trouvée dans une zone d'un siège ou de l'autre, typée et dans l'état dit.
fn is_piece(
    state: &GameState,
    id: &str,
    types: &[TargetType],
    states: &[State],
    tags: &[String],
) -> Result<bool, NotPorted> {
    for seat in &state.seats {
        let Some(zone) = zone_of(seat, id) else {
            continue;
        };
        let area = cards_of(seat, zone);
        for card in area {
            if card.id == id {
                return Ok(typed(card, zone, types, tags)? && stated(card, area, states));
            }
        }
    }
    Ok(false)
}

/// `IsCondition::typed()` — les types (« unit » : `isUnitIn`, 4.2.1 ; « card » : toujours ; les autres : le type
/// imprimé) et les tags, l'un d'eux nommé, la casse à part (E8/2.23.1, 3.13). `characteristics()` lève pour une
/// carte que le corpus ne décrit pas : « non porté » plutôt qu'un faux silencieux (review 3.19, nit).
fn typed(card: &CardInstance, zone: ZoneKind, types: &[TargetType], tags: &[String]) -> Result<bool, NotPorted> {
    let read = crate::turn::play_rules::characteristics(&card.card)?;
    for target_type in types {
        let holds = match target_type {
            TargetType::Unit => {
                read.card_type == CardType::Unit || (read.card_type == CardType::Legend && zone == ZoneKind::Field)
            }
            TargetType::Card => true,
            TargetType::Legend => read.card_type == CardType::Legend,
            TargetType::Gear => read.card_type == CardType::Gear,
            TargetType::Program => read.card_type == CardType::Program,
            _ => false,
        };
        if !holds {
            return Ok(false);
        }
    }
    if tags.is_empty() {
        return Ok(true);
    }
    let lowered: Vec<String> = read.tags.iter().map(|tag| tag.to_lowercase()).collect();
    Ok(tags
        .iter()
        .map(|tag| tag.to_lowercase())
        .any(|tag| lowered.contains(&tag)))
}

/// `IsCondition::stated()` — ready, spent, face up ou down, équipé — le `default` du PHP est « pas équipé ».
fn stated(card: &CardInstance, area: &[CardInstance], states: &[State]) -> bool {
    let equipped = area
        .iter()
        .any(|gear| gear.equipped_to.as_deref() == Some(card.id.as_str()));
    for state in states {
        let holds = match state {
            State::Ready => card.state == Some(Readiness::Ready),
            State::Spent => card.state == Some(Readiness::Spent),
            State::FaceUp => card.face_up,
            State::FaceDown => !card.face_up,
            State::Equipped => equipped,
            _ => !equipped,
        };
        if !holds {
            return false;
        }
    }
    true
}

/// Les `states` de l'objet d'une condition.
fn object_states(condition: &Condition) -> Vec<State> {
    condition
        .object
        .as_ref()
        .and_then(|object| object.states.clone())
        .unwrap_or_default()
}

/// Les `tags` de l'objet d'une condition.
fn object_tags(condition: &Condition) -> Vec<String> {
    condition
        .object
        .as_ref()
        .and_then(|object| object.tags.clone())
        .unwrap_or_default()
}

/// `ControlCondition::unread()` : « you », puis des pièces que [`counting`] compte, une paire de valeurs, ou des Gigs de
/// valeurs différentes.
fn control_unread(condition: &Condition) -> Unread {
    let you = condition.subject.as_ref().and_then(|subject| subject.reference) == Some(Ref::You);
    if !condition.only(&["subject", "object"]) || !you {
        return Some("control: its subject".to_owned());
    }
    let one = |object: &&Target| {
        matches!(object.quantifier, Some(Quantifier::A | Quantifier::AtLeast))
            && object.allegiance.is_none()
            && object.owner.is_none()
    };
    let Some(object) = condition.object.as_ref().filter(one) else {
        return Some("control: its object".to_owned());
    };
    if forms::typed(object, &[TargetType::ValuePair]) {
        return read_or(object.quantifier == Some(Quantifier::A), "control: its value-pairs");
    }
    if distinct(object).is_some() {
        return read_or(forms::typed(object, &[TargetType::Gig]), "control: « different »");
    }

    read_or(forms::pieces(object).is_none(), "control: its object")
}

/// `ControlCondition` — « you control … » (E8/2.20, 3.18.2) : ce que le contrôleur de l'effet a, compté maintenant.
fn control(context: &Resolving, condition: &Condition) -> Result<bool, NotPorted> {
    if extra_condition_keys!(
        condition,
        [
            negated, than, margin, left, right, comparison, difference, checked_at, when_none, since, value, keyword,
            event, name, zone, conditions
        ]
    ) || !condition
        .subject
        .as_ref()
        .is_some_and(|subject| subject.reference == Some(Ref::You))
    {
        return Err(unread("control", "son sujet"));
    }
    let Some(object) = condition.object.as_ref() else {
        return Err(unread("control", "son objet"));
    };
    if !matches!(object.quantifier, Some(Quantifier::A) | Some(Quantifier::AtLeast))
        || object.allegiance.is_some()
        || object.owner.is_some()
    {
        return Err(unread("control", "son objet"));
    }
    let controller = context.controller();
    let least = if object.quantifier == Some(Quantifier::AtLeast) {
        object.count.unwrap_or(1)
    } else {
        1
    };
    if object.types.as_deref() == Some([TargetType::ValuePair].as_slice()) {
        if object.quantifier != Some(Quantifier::A) {
            return Err(unread("control", "ses paires de valeur"));
        }
        // « a value-pair of Gigs » (6.6) — `GigValues::pairs()` sur le côté ami, au moins une paire.
        let friendly = Target {
            allegiance: Some(crate::cards::ast::Allegiance::Friendly),
            ..Target::default()
        };
        return Ok(gig_values::pairs(context.state, controller, &friendly) >= 1);
    }
    if distinct(object).is_some() {
        if object.types.as_deref() != Some([TargetType::Gig].as_slice()) {
            return Err(unread("control", "« different »"));
        }
        // « 2 or more Gigs with different values » : les valeurs distinctes des Gigs du contrôleur.
        let mut values: Vec<i64> = context.state.seats[controller as usize]
            .zones
            .gig
            .iter()
            .map(|die| die.value)
            .collect();
        values.sort_unstable();
        values.dedup();
        return Ok(values.len() as i64 >= least);
    }
    // Les objets que `Counting` compte : l'objet augmenté de l'allégeance amie (`['allegiance' =>
    // 'friendly', ...$object]` du PHP — l'objet n'en porte pas, `unread()` l'interdit).
    let mut counted = object.clone();
    counted.allegiance = Some(crate::cards::ast::Allegiance::Friendly);
    Ok(counting::count(context, &counted)? >= least)
}

/// `ControlCondition::distinct()` — le filtre « with different values », `None` quand l'objet n'en a pas.
fn distinct(object: &Target) -> Option<&crate::cards::ast::Filter> {
    object
        .filters
        .as_ref()?
        .iter()
        .find(|filter| filter.comparison == Some(Comparison::Different))
}

/// `EventCondition::DONE` : ce qu'une instruction de l'effet a fait, regardé en arrière sans qu'aucun événement ne soit
/// émis (« within this effect »).
pub const DONE: [Verb; 1] = [Verb::Trash];

fn event_unread(condition: &Condition) -> Unread {
    let looked = || match condition.event.as_ref() {
        Some(OnlyEvent::Event(event)) if event.duration == Some(Duration::ThisTurn) => {
            // `EventCondition::trigger()` : l'événement sans sa durée, lu comme celui de « the first time … each turn ».
            let heard = Event {
                duration: None,
                ..event.clone()
            };
            EventMatch::unread(&Worded {
                timing: Timing::FirstTimeEachTurn,
                event: EventRead::Event(&heard),
                text: &heard.text,
            })
            .is_none()
        }
        _ => false,
    };
    let read = condition.only(&["event", "negated", "since"])
        && (within(condition).is_some() || since(condition).is_some() || looked());

    read_or(read, "event: an event not looked back over this turn")
}

/// `EventCondition` — un événement regardé en arrière (E8/2.23.2, E8/2.23.3, 10.3.3, 10.22).
fn event(context: &Resolving, condition: &Condition) -> Result<bool, NotPorted> {
    if extra_condition_keys!(
        condition,
        [
            subject, object, than, margin, left, right, comparison, difference, checked_at, when_none, value, keyword,
            name, zone, conditions
        ]
    ) {
        return Err(unread("event", "ses clefs"));
    }
    // « Within this effect » — sans `since` ni `duration`.
    if let Some(verbs) = within(condition) {
        return Ok(did(context, &context.ability.effects, "effects", &verbs));
    }
    // « Since the resolution » — la condition d'un déclencheur créé, vraie à sa création.
    if let Some((_verbs, at)) = since(condition) {
        return Ok(marked(context, &at));
    }
    // « This turn » — la marque de la première occurrence du tour, écrite par `Event\Hearing` (3.29) ;
    // la condition ne fait que la LIRE.
    this_turn(context, condition)
}

/// `EventCondition::within()` — les verbes regardés dans cet effet, `None` pour une autre forme.
fn within(condition: &Condition) -> Option<Vec<Verb>> {
    if condition.since.is_some() {
        return None;
    }
    let OnlyEvent::Event(event) = condition.event.as_ref()?;
    if event.duration.is_some() {
        return None;
    }
    // `[] === array_diff(array_keys($event), ['kind', 'verbs', 'actor', 'target', 'text'])`
    if event.object.is_some()
        || event.keyword.is_some()
        || event.passive.is_some()
        || event.would.is_some()
        || event.margin.is_some()
    {
        return None;
    }
    let verbs = event.verbs.clone();
    let read = !verbs.is_empty()
        && verbs.iter().all(|verb| DONE.contains(verb))
        && event
            .actor
            .as_ref()
            .is_some_and(|actor| actor.reference == Some(Ref::You))
        && event.target.as_ref().is_some_and(|target| {
            target
                .antecedent
                .as_ref()
                .is_some_and(|antecedent| antecedent.at.starts_with("effects."))
        });
    read.then_some(verbs)
}

/// `EventCondition::since()` — les verbes attendus et la place qui nomme la pièce, `None` pour une autre forme.
/// Lu aussi par `Effect\Event\Awaited` (fiche 3.29), qui écrit la marque que cette condition lira.
pub(crate) fn since(condition: &Condition) -> Option<(Vec<Verb>, String)> {
    if condition.test != ConditionTest::Event || condition.since != Some(crate::cards::ast::Resolution::Resolution) {
        return None;
    }
    let OnlyEvent::Event(event) = condition.event.as_ref()?;
    // `[] === array_diff(array_keys($event), ['kind', 'verbs', 'actor', 'text'])`
    if event.target.is_some()
        || event.object.is_some()
        || event.keyword.is_some()
        || event.passive.is_some()
        || event.would.is_some()
        || event.margin.is_some()
        || event.duration.is_some()
    {
        return None;
    }
    let verbs = event.verbs.clone();
    let actor = event.actor.as_ref()?;
    let at = &actor.antecedent.as_ref()?.at;
    // `/^effects\.\d+\.target$/`
    let rest = at.strip_prefix("effects.")?;
    let (index, suffix) = rest.split_once('.')?;
    let read = !verbs.is_empty()
        && verbs.iter().all(|verb| crate::effect::event::VERBS.contains(verb))
        && matches!(actor.reference, Some(Ref::It) | Some(Ref::That))
        && suffix == "target"
        && !index.is_empty()
        && index.bytes().all(|byte| byte.is_ascii_digit());
    read.then_some((verbs, at.clone()))
}

/// `EventCondition::did()` — une instruction de ces verbes a eu lieu dans cet effet, une option d'un choix comprise.
fn did(context: &Resolving, effects: &[crate::cards::ast::Node], place: &str, verbs: &[Verb]) -> bool {
    for (index, effect) in effects.iter().enumerate() {
        let at = format!("{place}.{index}");
        if super::asked::node_verb(effect).is_some_and(|verb| verbs.contains(&verb)) && context.bound(&at).is_some() {
            return true;
        }
        for (option, choice) in paths::node_options(effect).iter().enumerate() {
            if did(
                context,
                &choice.effects,
                &format!("{at}.options.{option}.effects"),
                verbs,
            ) {
                return true;
            }
        }
    }
    false
}

/// `EventCondition::marked()` — vrai tant que le déclencheur est créé, puis si la pièce que son antécédent nomme
/// a fait l'un des événements depuis.
fn marked(context: &Resolving, at: &str) -> bool {
    let effect = context.effect;
    if effect.node.is_none() {
        return true;
    }
    let pieces: Vec<String> = context
        .bound(at)
        .map(|binding| binding.cards.clone())
        .unwrap_or_default();
    context.state.effects.once_per_turn.iter().any(|mark| {
        mark.card == effect.source.card
            && mark.line == effect.line
            && mark.seat == effect.controller
            && mark.about.as_ref().is_some_and(|about| pieces.contains(about))
            && mark.turn == context.state.turn
    })
}

/// `EventCondition::holds()` sur « this turn » — la marque du tour est là, ou, `negated`, elle n'y est pas.
fn this_turn(context: &Resolving, condition: &Condition) -> Result<bool, NotPorted> {
    let Some(OnlyEvent::Event(event)) = condition.event.as_ref() else {
        return Err(unread("event", "son événement"));
    };
    if event.duration != Some(Duration::ThisTurn) {
        return Err(unread("event", "son événement"));
    }
    let source = &context.effect.source;
    let named = event
        .actor
        .as_ref()
        .is_some_and(|actor| actor.reference == Some(Ref::This))
        || event
            .target
            .as_ref()
            .is_some_and(|target| target.reference == Some(Ref::This));
    // `$self = null === $context->line->bearer ? $source->id : Designated::holder($context)` : le PHP
    // calcule le porteur sur une ligne à porteur SANS s'en servir quand ni l'acteur ni la cible n'est
    // `this` (`$about` vaut alors null) — `Designated::holder()` ne lève jamais, il rend null. Le porteur
    // ne se lit (3.20) que quand `this` le nomme (review 3.19, nit) ; absent, `about` est null comme au PHP.
    let about: Option<String> = if named {
        if context.line_bearer {
            designated::holder(context)
        } else {
            Some(source.id.clone())
        }
    } else {
        None
    };
    let marked = context.state.effects.once_per_turn.iter().any(|mark| {
        mark.card == source.card
            && mark.line == context.line_index
            && mark.seat == context.effect.controller
            && mark.about == about
            && mark.turn == context.state.turn
    });

    Ok(marked != (condition.negated == Some(true)))
}

fn has_unread(condition: &Condition) -> Unread {
    let read = condition.only(&["subject", "keyword"])
        && condition.subject.as_ref().is_some_and(named_piece_reads)
        && condition.keyword.is_some_and(|keyword| KEYWORDS.contains(&keyword));

    read_or(read, "has: its subject or its keyword")
}

/// `HasCondition` — « If that Legend is ARASAKA or has {Go Solo} » (E8/2.23.3, 3.3, 11.29) : la pièce nommée
/// imprime le mot-clef parmi ses lignes de mot-clef.
fn has(context: &Resolving, condition: &Condition) -> Result<bool, NotPorted> {
    let read = !extra_condition_keys!(
        condition,
        [
            negated, object, than, margin, left, right, comparison, difference, checked_at, when_none, since, value,
            event, name, zone, conditions
        ]
    ) && condition.subject.as_ref().is_some_and(named_piece_reads)
        && condition.keyword.is_some_and(|keyword| KEYWORDS.contains(&keyword));
    if !read {
        return Err(unread("has", "son sujet ou son mot-clef"));
    }
    let keyword = condition.keyword.expect("lu plus haut");
    let ids = named_piece_ids(context, condition.subject.as_ref().expect("lu plus haut"))?;
    for id in &ids {
        let Some(instance) = find_card(context.state, id) else {
            return Ok(false);
        };
        if !prints(context, &instance.card, keyword)? {
            return Ok(false);
        }
    }
    Ok(!ids.is_empty())
}

/// `NamedPiece::reads()` — `this`, ou un pronom dont l'antécédent est une instruction de la ligne.
fn named_piece_reads(subject: &Target) -> bool {
    if subject.reference == Some(Ref::This) {
        return true;
    }
    matches!(subject.reference, Some(Ref::It) | Some(Ref::That))
        && subject
            .antecedent
            .as_ref()
            .is_some_and(|antecedent| antecedent.at.starts_with("effects."))
}

/// `HasCondition::prints()` — une ligne de genre `keyword` porte le mot-clef. `Abilities::abilities()` lève pour
/// une carte sans artefact lisible : « non porté » plutôt qu'un faux silencieux (review 3.19, nit).
fn prints(context: &Resolving, card: &str, keyword: Keyword) -> Result<bool, NotPorted> {
    let lines = super::ability::lines(context.book, card)?;
    Ok(lines.iter().any(|line| {
        line.genre == LineGenre::Keyword
            && line
                .keywords
                .as_ref()
                .is_some_and(|keywords| keywords.contains(&keyword))
    }))
}

fn named_unread(condition: &Condition) -> Unread {
    let read = condition.only(&["subject", "name", "checkedAt"])
        && condition.subject.as_ref().is_some_and(named_piece_reads)
        && condition.name.is_some();

    read_or(read, "named: its subject")
}

/// `NamedCondition` — « if this Unit is named "V" » (E8/2.23.3, 3.9) : le nom imprimé de la pièce nommée, la
/// casse à part, jamais son sous-titre (3.10).
fn named(context: &Resolving, condition: &Condition) -> Result<bool, NotPorted> {
    let read = !extra_condition_keys!(
        condition,
        [
            negated, object, than, margin, left, right, comparison, difference, when_none, since, value, keyword,
            event, zone, conditions
        ]
    ) && condition.subject.as_ref().is_some_and(named_piece_reads)
        && condition.name.is_some();
    if !read {
        return Err(unread("named", "son sujet"));
    }
    let name = condition.name.as_ref().expect("lu plus haut").to_lowercase();
    let ids = named_piece_ids(context, condition.subject.as_ref().expect("lu plus haut"))?;
    for id in &ids {
        // Le PHP rend faux quand la pièce n'est nulle part (`NamedPiece::card()` null), et lève pour une carte
        // que le corpus ne décrit pas (`characteristics()` la nomme) — « non porté » plutôt qu'un silence
        // (review 3.19, nit).
        let printed = match find_card(context.state, id) {
            Some(instance) => Some(&crate::turn::play_rules::characteristics(&instance.card)?.name),
            None => None,
        };
        match printed {
            Some(printed) if printed.to_lowercase() == name => {}
            _ => return Ok(false),
        }
    }
    Ok(!ids.is_empty())
}

/// `CombinedCondition::unread()` : chaque membre par son gestionnaire ; un `all` ou un `any` n'est pas un membre.
fn combined_unread(condition: &Condition) -> Unread {
    let members = condition.conditions.as_deref().unwrap_or_default();
    if members.is_empty() {
        return Some(format!("{}: its conditions", id(&condition.test)));
    }
    members.iter().find_map(|OnlyCondition::Condition(member)| {
        let leaf = !matches!(member.test, ConditionTest::All | ConditionTest::Any);
        match HANDLERS.iter().find(|handler| leaf && handler.test == member.test) {
            Some(handler) => (handler.unread)(member),
            None => Some(format!("the condition « {} »", id(&member.test))),
        }
    })
}

/// `CombinedCondition` — `all` / `any` : les conditions jointes, chacune lue par son gestionnaire, dans l'ordre
/// et avec le court-circuit du PHP (`if ($holds === ('any' === $this->test)) return $holds;`).
fn combined(context: &Resolving, condition: &Condition) -> Result<bool, NotPorted> {
    let any = condition.test == ConditionTest::Any;
    let Some(conditions) = condition.conditions.as_ref() else {
        return Err(unread(if any { "any" } else { "all" }, "ses conditions"));
    };
    if conditions.is_empty() {
        return Err(unread(if any { "any" } else { "all" }, "ses conditions"));
    }
    for member in conditions {
        let OnlyCondition::Condition(member) = member;
        if matches!(member.test, ConditionTest::All | ConditionTest::Any) {
            // Les feuilles du PHP sont les neuf gestionnaires simples : un `all`/`any` imbriqué n'y est pas.
            return Err(unread(if any { "any" } else { "all" }, "un membre imbriqué"));
        }
        let node = ConditionNode::Condition(Box::new(member.clone()));
        let holds = holds(context, &node)?;
        if holds == any {
            return Ok(holds);
        }
    }
    Ok(!any)
}

/// `NamedPiece::card()` — la carte `$id` où qu'elle soit maintenant, `None` nulle part.
fn find_card<'a>(state: &'a GameState, id: &str) -> Option<&'a CardInstance> {
    state.seats.iter().flat_map(all_cards).find(|card| card.id == id)
}

/// `SeatState::allCards()` — les cartes de toutes les zones de cartes, dans l'ordre des zones.
fn all_cards(seat: &SeatState) -> Vec<&CardInstance> {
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
    .collect()
}

/// `SeatState::zoneOf()` — la zone de cartes qui tient cette carte, `None` nulle part.
fn zone_of(seat: &SeatState, id: &str) -> Option<ZoneKind> {
    for (zone, cards) in [
        (ZoneKind::Hand, &seat.zones.hand),
        (ZoneKind::Deck, &seat.zones.deck),
        (ZoneKind::Field, &seat.zones.field),
        (ZoneKind::Legends, &seat.zones.legends),
        (ZoneKind::Eddies, &seat.zones.eddies),
        (ZoneKind::Trash, &seat.zones.trash),
        (ZoneKind::Removed, &seat.zones.removed),
    ] {
        if cards.iter().any(|card| card.id == id) {
            return Some(zone);
        }
    }
    None
}

/// `SeatState::cards()` — les cartes d'une zone.
fn cards_of(seat: &SeatState, zone: ZoneKind) -> &[CardInstance] {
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

/// Le nom d'une forme de dé, comme le PHP l'écrit (`d4`, `d20`).
fn die_name(shape: DieShape) -> &'static str {
    match shape {
        DieShape::D4 => "d4",
        DieShape::D6 => "d6",
        DieShape::D8 => "d8",
        DieShape::D10 => "d10",
        DieShape::D12 => "d12",
        DieShape::D20 => "d20",
    }
}

/// Le nom d'un dé du CardAst (`Die`), comme le PHP l'écrit.
fn die_str(die: &Die) -> String {
    match die {
        Die::D4 => "d4".to_owned(),
        Die::D6 => "d6".to_owned(),
        Die::D20 => "d20".to_owned(),
    }
}

/// Une forme que le PHP ne lit pas : sa ligne est sautée, elle ne se rencontre jamais à la résolution.
fn unread(test: &str, what: &str) -> NotPorted {
    NotPorted::new(format!(
        "une forme de « {test} » que le PHP ne lit pas : {what} (sa ligne serait sautée)"
    ))
}

/// `Executor::refers()` — si un nœud nomme, par un antécédent, une pièce qu'un rôle de l'instruction à
/// `$prefix` choisit (« If that Gear's cost equals …, you may play it for free instead »). Marché dans le nœud
/// typé comme le PHP marche dans le tableau brut : toute clef `antecedent` dont le `at` commence par le préfixe.
pub fn refers_node(node: &crate::cards::ast::Node, prefix: &str) -> bool {
    match node {
        crate::cards::ast::Node::Instruction(instruction) => refers_instruction(instruction, prefix),
        crate::cards::ast::Node::Choice(choice) => {
            choice
                .chooser
                .as_ref()
                .is_some_and(|target| refers_target(target, prefix))
                || choice
                    .condition
                    .as_ref()
                    .is_some_and(|condition| refers_condition_node(condition, prefix))
                || choice
                    .options
                    .iter()
                    .any(|option| option.effects.iter().any(|node| refers_node(node, prefix)))
        }
        crate::cards::ast::Node::Delayed(delayed) => {
            refers_text_trigger(&delayed.trigger, prefix)
                || delayed
                    .condition
                    .as_ref()
                    .is_some_and(|condition| refers_condition_node(condition, prefix))
                || delayed.effects.iter().any(|node| refers_node(node, prefix))
        }
        crate::cards::ast::Node::Unparsed(_) => false,
    }
}

/// `Executor::refers()` sur une instruction.
fn refers_instruction(instruction: &crate::cards::ast::Instruction, prefix: &str) -> bool {
    [
        instruction.actor.as_ref(),
        instruction.target.as_ref(),
        instruction.object.as_ref(),
        instruction.source.as_ref(),
        instruction.for_each.as_ref(),
    ]
    .into_iter()
    .flatten()
    .any(|target| refers_target(target, prefix))
        || [&instruction.amount, &instruction.power, &instruction.cost_change]
            .into_iter()
            .flatten()
            .any(|amount| {
                amount
                    .equal_to
                    .as_ref()
                    .is_some_and(|quantity| refers_quantity(quantity, prefix))
            })
        || instruction
            .condition
            .as_ref()
            .is_some_and(|condition| refers_condition_node(condition, prefix))
        || instruction.options.as_ref().is_some_and(|options| {
            options
                .iter()
                .any(|option| option.effects.iter().any(|node| refers_node(node, prefix)))
        })
        || instruction
            .bound
            .as_ref()
            .is_some_and(|bound| refers_only_event(&bound.event, prefix))
}

fn refers_text_trigger(trigger: &crate::cards::ast::OnlyText, prefix: &str) -> bool {
    let crate::cards::ast::OnlyText::Text(trigger) = trigger;
    trigger
        .event
        .as_ref()
        .is_some_and(|event| refers_event_node(event, prefix))
}

fn refers_event_node(node: &crate::cards::ast::EventNode, prefix: &str) -> bool {
    match node {
        crate::cards::ast::EventNode::Event(event) => refers_event_inner(event, prefix),
        crate::cards::ast::EventNode::Unparsed(_) => false,
    }
}

fn refers_only_event(event: &OnlyEvent, prefix: &str) -> bool {
    let OnlyEvent::Event(event) = event;
    refers_event_inner(event, prefix)
}

fn refers_event_inner(event: &crate::cards::ast::Event, prefix: &str) -> bool {
    [&event.actor, &event.target, &event.object]
        .into_iter()
        .flatten()
        .any(|target| refers_target(target, prefix))
        || event
            .margin
            .as_ref()
            .is_some_and(|filter| refers_filter(filter, prefix))
}

fn refers_condition_node(node: &ConditionNode, prefix: &str) -> bool {
    match node {
        ConditionNode::Condition(condition) => refers_condition(condition, prefix),
        ConditionNode::Unparsed(_) => false,
    }
}

fn refers_condition(condition: &Condition, prefix: &str) -> bool {
    [&condition.subject, &condition.object, &condition.than]
        .into_iter()
        .flatten()
        .any(|target| refers_target(target, prefix))
        || [&condition.left, &condition.right]
            .into_iter()
            .flatten()
            .any(|quantity| refers_quantity(quantity, prefix))
        || condition
            .event
            .as_ref()
            .is_some_and(|event| refers_only_event(event, prefix))
        || condition.conditions.as_ref().is_some_and(|conditions| {
            conditions.iter().any(|member| {
                let OnlyCondition::Condition(member) = member;
                refers_condition(member, prefix)
            })
        })
}

fn refers_quantity(quantity: &crate::cards::ast::Quantity, prefix: &str) -> bool {
    quantity
        .of
        .as_deref()
        .is_some_and(|target| refers_target(target, prefix))
}

fn refers_filter(filter: &crate::cards::ast::Filter, prefix: &str) -> bool {
    filter
        .reference
        .as_ref()
        .is_some_and(|quantity| refers_quantity(quantity, prefix))
}

fn refers_target(target: &Target, prefix: &str) -> bool {
    if target
        .antecedent
        .as_ref()
        .is_some_and(|antecedent| antecedent.at.starts_with(prefix))
    {
        return true;
    }
    target
        .filters
        .as_ref()
        .is_some_and(|filters| filters.iter().any(|filter| refers_filter(filter, prefix)))
}
