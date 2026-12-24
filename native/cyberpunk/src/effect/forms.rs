//! Les formes communes qu'un gestionnaire déclare lire (cyberpunk E12/3.6) : ce que `NodeForm`, `Actor`, `GigTarget`,
//! `Counting`, `TargetForms` et `Reference` du PHP disent NE PAS lire d'un nœud, sans aucune partie.
//!
//! Chaque fonction rend `None` quand la forme est lue, et sinon la première chose qui ne l'est pas, dans les mots du
//! PHP : ce texte est le `missing` d'une ligne sautée pour sa `form`. Une seule liberté : quand PLUSIEURS clefs d'un
//! même nœud ne sont pas lues, le message les cite dans l'ordre du type Rust, le PHP dans celui du JSON — le verdict
//! et sa cause sont les mêmes.

use crate::cards::ast::{
    Amount, Comparison, Designates, Filter, Instruction, Player, Position, Property, Quantifier, Quantity, Ref,
    Resolution, State, Target, TargetType, Verb, Zone,
};
use crate::cards::keys::{Keyed, id};

use super::target_rules::TargetSpan;
use super::{counting, gig_values};

/// Ce qu'une déclaration répond d'un nœud : `None`, il est lu ; sinon, ce qui ne l'est pas.
pub type Unread = Option<String>;

/// `$read ? null : $message` : la forme est lue, ou ce qui ne l'est pas.
pub fn read_or(read: bool, message: &str) -> Unread {
    (!read).then(|| message.to_owned())
}

/// Un nœud a-t-il exactement ces types ?
pub fn typed(node: &Target, types: &[TargetType]) -> bool {
    node.types.as_deref() == Some(types)
}

/// `NodeForm::unread()` : les clefs de l'instruction au-delà de `read` — `modality`, `link` et `condition` sont lues
/// par l'exécuteur —, puis ses groupes nominaux.
pub fn node(instruction: &Instruction, read: &[&str]) -> Unread {
    let verb = id(&instruction.verb);
    let extra: Vec<&str> = instruction
        .beyond(read)
        .into_iter()
        .filter(|key| !["modality", "link", "condition"].contains(key))
        .collect();
    if !extra.is_empty() {
        return Some(format!("{verb}: « {} »", extra.join(", ")));
    }
    let placed = instruction.from.is_some() || instruction.source.is_some() || instruction.verb == Verb::Discard;
    let source = instruction
        .source
        .as_ref()
        .filter(|source| source.reference != Some(Ref::AmongThem));
    let for_each = instruction
        .for_each
        .as_ref()
        .filter(|each| !gig_values::pair_form(each));

    target(instruction.target.as_ref(), placed)
        .or_else(|| target(source, false))
        .or_else(|| target(for_each, false))
        .map(|unread| format!("{verb}: {unread}"))
}

/// `Actor::unread()` : le joueur d'un verbe — « you », « a Rival », « that Rival », « each player ».
pub fn actor(instruction: &Instruction) -> Unread {
    let actor = instruction.actor.as_ref()?;
    if actor.reference == Some(Ref::You) {
        return None;
    }
    let players = actor.players.as_deref();
    let one = match actor.quantifier {
        Some(quantifier) => quantifier == Quantifier::A,
        None => actor.reference == Some(Ref::That),
    };
    let rival = players == Some([Player::Rival].as_slice()) && one;
    let each = players == Some([Player::Player].as_slice()) && actor.quantifier == Some(Quantifier::Each);

    (!rival && !each).then(|| format!("{}: its actor « {} »", id(&instruction.verb), actor.text))
}

/// `GigTarget::unread()` : le rôle désigne UN Gig — repris par un pronom, ou choisi.
pub fn one_gig(instruction: &Instruction, role: &str, node: Option<&Target>) -> Unread {
    let verb = id(&instruction.verb);
    let Some(node) = node else {
        return Some(format!("{verb}: its {role}"));
    };
    if let Some(reference) = node.reference {
        return (!matches!(reference, Ref::It | Ref::That | Ref::Them))
            .then(|| format!("{verb}: its {role} « {} »", node.text));
    }
    let one = TargetSpan::of(Some(node)).is_some_and(|span| span.max == Some(1));

    (!typed(node, &[TargetType::Gig]) || !one).then(|| format!("{verb}: its {role} « {} », not one Gig", node.text))
}

/// Un « for each » se compte à la résolution, et rien d'autre ne s'y compte : `forEach` et `countedAt` vont ensemble.
pub fn counted(instruction: &Instruction) -> bool {
    instruction.for_each.is_some() == (instruction.counted_at == Some(Resolution::Resolution))
}

/// « 1 more » : un montant qui ne dit que `more`.
pub fn only_more(amount: &Amount) -> bool {
    amount.more == Some(true) && amount.only(&["more"])
}

/// `Counting::unread()` : des pièces comptées — leur quantificateur et leur compte disent combien, pas lesquelles.
pub fn pieces(node: &Target) -> Unread {
    target(Some(&counting::described(node)), true)
}

/// `TargetForms::unread()` : les mots d'un groupe nominal que les offres ne lisent pas. `placed` : l'instruction dit
/// déjà où les pièces se trouvent.
pub fn target(target: Option<&Target>, placed: bool) -> Unread {
    let target = target?;
    if let Some(reference) = target.reference {
        return referred(target, reference);
    }
    if let Some(Position::Top) = target.position {
        let read = target.zone == Some(Zone::Deck) && target.count.is_some();
        return read_or(read, "the position of its target");
    }
    let extra = target.beyond(&[
        "quantifier",
        "count",
        "types",
        "allegiance",
        "owner",
        "states",
        "filters",
        "other",
        "zone",
        "dice",
        "tags",
    ]);
    if !extra.is_empty() {
        return Some(format!("its target: « {} »", extra.join(", ")));
    }

    values(target, placed || target.zone.is_some())
}

/// `TargetForms::referred()` : un pronom, et ce qui l'accompagne.
fn referred(target: &Target, reference: Ref) -> Unread {
    use Ref::{It, Its, Opposing, That, TheRest, Their, Them, This};

    let extra = target.beyond(&["ref", "antecedent", "types", "zone"]);
    match reference {
        Opposing => read_or(extra.is_empty() || extra == ["allegiance"], "its target « opposing »"),
        Its => {
            let each = extra == ["quantifier", "states"]
                && target.quantifier == Some(Quantifier::Each)
                && target.states.as_deref() == Some([State::Equipped].as_slice())
                && typed(target, &[TargetType::Gear]);
            let read = (extra == ["name"] || each) && target.antecedent.is_some();
            read_or(read, "its target « its »")
        }
        This if extra == ["designates"] && target.designates == Some(Designates::EquippedCard) => None,
        This | It | Them | That | Their | TheRest => {
            (!extra.is_empty()).then(|| format!("its target: « {} »", extra.join(", ")))
        }
        Ref::They | Ref::You | Ref::Your | Ref::AmongThem | Ref::Chosen => {
            Some(format!("its target « {} »", id(&reference)))
        }
    }
}

/// `TargetForms::values()` : les types, l'aire où ils se cherchent, puis les filtres. Chaque état et chaque aire du
/// CardAst est lu : le PHP en garde la liste, égale à l'`enum` fermée.
fn values(target: &Target, placed: bool) -> Unread {
    use TargetType::{Card, Eddie, Gear, Gig, Legend, Program, Unit};

    let types = target.types.as_deref().unwrap_or(&[Card]);
    for one in types {
        if !matches!(one, Card | Unit | Legend | Gear | Program | Gig | Eddie) {
            return Some(format!("the type « {} »", id(one)));
        }
    }
    if !placed && !matches!(types, [Gig] | [Unit] | [Legend] | [Gear] | [Unit, Legend] | [Eddie]) {
        let named: Vec<String> = types.iter().map(id).collect();
        return Some(format!("the areas of [{}]", named.join(", ")));
    }

    target.filters.iter().flatten().find_map(filter)
}

/// `TargetForms::filter()` : un filtre de coût, de power ou de valeur, contre un nombre ou une valeur de la partie.
fn filter(filter: &Filter) -> Unread {
    let property = matches!(
        filter.property,
        Some(Property::Cost | Property::Power | Property::Value)
    );
    let compared = filter
        .comparison
        .is_some_and(|comparison| comparison != Comparison::Different);
    let shared = filter.comparison == Some(Comparison::NotShared);
    let read = property
        && compared
        && match filter.reference.as_ref() {
            None => !shared,
            Some(reference) if gig_values::referred_at(reference).is_some() => {
                filter.comparison == Some(Comparison::Eq)
            }
            Some(reference) => {
                gig_values::reference_of(reference).is_some() || (units_or_discarded(reference) && !shared)
            }
        };

    (!read).then(|| format!("the filter « {} »", filter.text))
}

/// `Reference::form()` hors des Gigs : la power d'une Unit du terrain, ou le coût de la carte défaussée.
fn units_or_discarded(reference: &Quantity) -> bool {
    let Some(of) = reference.of.as_deref().filter(|of| of.reference.is_none()) else {
        return false;
    };
    match reference.property {
        Property::Power => {
            typed(of, &[TargetType::Unit])
                && of.quantifier == Some(Quantifier::A)
                && of.only(&["quantifier", "allegiance", "types"])
        }
        Property::Cost => of.verb == Some(Verb::Discard) && of.quantifier == Some(Quantifier::The),
        _ => false,
    }
}
