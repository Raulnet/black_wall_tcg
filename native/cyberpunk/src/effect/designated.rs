//! `Effect\Handler\Designated` (fiche 3.20) — les cartes qu'UN rôle d'une instruction acte, à sa résolution
//! (cyberpunk E8/2.14, commun aux verbes de la main et du deck). Première correspondance :
//!
//! 1. **choisie** — le siège a répondu `choose_targets` pour elle : la liaison à `{at}.{role}` (une liaison
//!    vide est « rien trouvé », 11.17.4.1) — quand chaque joueur agit, ce que chacun a choisi, à
//!    `{at}.{role}.by.{seat}` (E8/2.23.1) ;
//! 2. **un `ref`** — `this` la source (10.1.4), le porteur d'un Gear pour son « this Unit », l'Unit à qui
//!    des effets ont été donnés dans leurs options ; `its` un Gear de ce nom que son antécédent tient ;
//!    `the_rest` les cartes que la ligne a cherchées et qui gisent encore dans un deck ; `their` avec
//!    `zone: hand` la main entière de chaque joueur qui agit ; sinon (`it`, `them`, `that`) la liaison de
//!    son antécédent — les pièces choisies là, ou celles que son instruction a agies ;
//! 3. **le sommet d'un deck** — « the top 3 cards of your deck » (`position: top`, 11.17.1.1) : autant
//!    qu'il y en a, jusqu'au compte (10.2.1, 11.17.3) ;
//! 4. **chaque candidate** — un nœud qui désigne par lui-même (« all friendly face-down Legends »), dans
//!    l'ordre écrit (`PrintedTargets`).
//!
//! Un rôle que le siège choisit et auquel il n'a pas répondu ne désigne rien : l'exécuteur demande avant
//! de résoudre. **Ce que ce port ne lit pas** : `role_of()` ne lit que les rôles qui sont des groupes
//! nominaux (`actor`, `target`, `object`, `forEach`) — les autres champs d'une instruction ne sont pas des
//! cibles, et les rôles implicites (`holder`, `measured`, `trigger.event.actor`) sont la synthèse d'`Asked`,
//! pas une lecture brute.

use crate::cards::ast::{Designates, EventNode, Link, Node, Owner, Position, Ref, Target, Trigger, Verb, Zone};
use crate::referee::Guard;
use crate::state::ZoneKind;

use super::condition::Resolving;
use super::target_rules::TargetSpan;
use super::targets::{self, Reading};
use super::{ability, asked, counting, gig_values, paths};

/// `Designated::role()` : le champ brut d'un rôle, lu tel quel — sans la synthèse d'`Asked::role()` (ni
/// porteur, ni mesuré, ni l'allégeance d'un `steal`). Une instruction seule porte des rôles.
pub fn role_of(node: &Node, role: &str) -> Option<Target> {
    let Node::Instruction(instruction) = node else {
        return None;
    };
    match role {
        "actor" => instruction.actor.clone(),
        "target" => instruction.target.clone(),
        "object" => instruction.object.clone(),
        "forEach" => instruction.for_each.clone(),
        _ => None,
    }
}

/// `Designated::cards()` : les identités des cartes du rôle, dans l'ordre choisi, rencontré ou écrit.
pub fn cards<'a>(context: &Resolving<'a>, node: &'a Node, at: &'a str, role: &str) -> Result<Vec<String>, Guard> {
    // 1. choisie — la liaison à `{at}.{role}` (une liaison vide est « rien trouvé », 11.17.4.1).
    if let Some(chosen) = context.bound(&format!("{at}.{role}")) {
        return Ok(chosen.cards.clone());
    }
    // E8/2.23.1 : quand chaque joueur agit, ce que chacun a choisi, le joueur du tour d'abord (10.33).
    if asked::each_acts(node) {
        let mut cards = Vec::new();
        for seat in asked::actors(context.state, context.effect, node) {
            let place = asked::place_of(at, role, node, Some(seat));
            if let Some(binding) = context.bound(&place) {
                cards.extend(binding.cards.iter().cloned());
            }
        }
        if !cards.is_empty() || TargetSpan::of(role_of(node, role).as_ref()).is_some() {
            return Ok(cards);
        }
    }
    let Some(target) = role_of(node, role) else {
        return Ok(Vec::new());
    };
    // 2. un `ref`.
    if target.reference.is_some() {
        let actors = asked::actors(context.state, context.effect, node);
        return referred(context, &actors, &target);
    }
    // 3. le sommet d'un deck.
    if target.position == Some(Position::Top) {
        return Ok(top(context, &target));
    }
    // Un rôle à choisir que le siège n'a pas répondu ne désigne rien.
    if TargetSpan::of(Some(&target)).is_some() {
        return Ok(Vec::new());
    }
    // 4. chaque candidate — dans l'ordre écrit (`PrintedTargets`, sans la décoration `PayableTargets`).
    let line = ability::line(
        context.book,
        &context.effect.source.card,
        context.line_index,
        context.effect.id,
    )?;
    let asked = asked::Asked::at_resolution(context.effect, line, context.ability, at, node, context.done);
    let reading = Reading::of(context.state, context.book, &asked)?;
    Ok(reading.printed_candidates(role)?.designations)
}

/// `Designated::referredBy()` : les cartes qu'un nœud qui désigne par lui-même (`ref`) nomme — ce qu'un
/// montant lit « that card's cost » ou « this Unit's power » de (E8/2.15). `actors` est qui agit dans le
/// nœud lu : les acteurs de l'instruction pour `cards()` et `Counted`, le seul contrôleur pour le nœud
/// synthétique d'`IsCondition::ids()` (son `actor` est absent, `Chooser::seats()` rend le contrôleur).
pub fn referred_by(context: &Resolving, actors: &[i64], target: &Target) -> Result<Vec<String>, Guard> {
    if target.reference.is_none() {
        return Ok(Vec::new());
    }
    referred(context, actors, target)
}

/// `Designated::referred()` : la lecture d'un `ref`, dans l'ordre du `match` du PHP.
fn referred(context: &Resolving, actors: &[i64], target: &Target) -> Result<Vec<String>, Guard> {
    match target.reference {
        Some(Ref::This) => self_cards(context, target),
        Some(Ref::Its) => its(context, target),
        Some(Ref::TheRest) => Ok(rest(context)),
        Some(Ref::Opposing) => opposing(context),
        Some(Ref::Their) if target.zone == Some(Zone::Hand) => Ok(hands(context, actors)),
        // `it`, `them`, `that`, `their` hors main, et les autres `ref` : la liaison de son antécédent.
        _ => antecedent(context, target),
    }
}

/// « this » : la source (10.1.4) — mais le « this Unit » de la ligne d'un Gear (`designates:
/// equipped_card`, ADR 0558, 4.11.3) est la carte à qui il est équipé, lu où le Gear gît maintenant
/// (E8/2.15) — ou, son porteur vaincu, la carte à qui il était équipé quand son {Defeated} l'a rencontré,
/// que l'effet en attente garde (`bearer()`, E8/2.23.5). Un Gear plus équipé sinon ne désigne rien (10.6.1).
fn self_cards(context: &Resolving, target: &Target) -> Result<Vec<String>, Guard> {
    if target.designates != Some(Designates::EquippedCard) {
        // E8/2.23.2 : l'Unit à qui les effets sont donnés, dans leurs options — une liste vide (la
        // liaison absente) désigne rien, elle ne retombe pas sur la source.
        return Ok(given_holder(context)?.unwrap_or_else(|| vec![context.effect.source.id.clone()]));
    }
    Ok(holder(context).into_iter().collect())
}

/// `Designated::holder()` : la carte à qui la source — un Gear — est équipée (`bearer()`).
pub fn holder(context: &Resolving) -> Option<String> {
    targets::bearer(context.state, context.effect)
}

/// `GivenEffects::holder()` : l'Unit à qui les effets ont été donnés, quand l'instruction qui se résout
/// est dans une de leurs options ; `None` sinon. Une liaison absente rend une liste VIDE, pas `None`.
fn given_holder(context: &Resolving) -> Result<Option<Vec<String>>, Guard> {
    let Some((parent, _)) = paths::in_option(context.next) else {
        return Ok(None);
    };
    let Some(given) = given(context, &parent)? else {
        return Ok(None);
    };
    Ok(Some(
        context
            .bound(&format!("{given}.target"))
            .map(|binding| binding.cards.clone())
            .unwrap_or_default(),
    ))
}

/// `GivenEffects::given()` : la place du `give` de ces effets à qui les options à `parent` appartiennent —
/// le nœud lui-même, ou le `give` que suit un choix `instead`. Le PHP appelle `AbilityNode::at()` ici, qui lève —
/// mais ce même `at()` est toujours lu AVANT, à l'identique, par `Paths::node()` de l'exécuteur (sa branche
/// `options` appelle `at()` sur le même parent) ou par `Asked::of()` sur la place entière dont le parent est un
/// préfixe : aucun état ne l'atteint avec un parent qui ne nomme pas de nœud (review 4.1 B1). Refus défensif,
/// pas une exception que le PHP écrirait ici.
fn given(context: &Resolving, parent: &str) -> Result<Option<String>, Guard> {
    let node = paths::at(context.ability, parent).ok_or_else(|| {
        Guard::invalid(
            "unknown_place",
            format!("The place \"{parent}\" names no node of the ability."),
        )
    })?;
    if paths::given_effects(node) {
        return Ok(Some(parent.to_owned()));
    }
    let before = if asked::node_link(node) == Some(Link::Instead) {
        paths::before(parent)
    } else {
        None
    };
    let Some(before) = before else {
        return Ok(None);
    };
    Ok(match paths::node(context.ability, &before) {
        Some(previous) if paths::given_effects(previous) => Some(before),
        _ => None,
    })
}

/// `Designated::antecedent()` : les pièces de la liaison de l'antécédent — ou, pour `condition.subject`,
/// celles que la condition de tête a décrites (E8/2.20, « ready them »). Sans segment de rôle, la liaison
/// se cherche aussi au préfixe (`effects.0.target` → `effects.0`).
fn antecedent(context: &Resolving, target: &Target) -> Result<Vec<String>, Guard> {
    let Some(antecedent) = target.antecedent.as_ref() else {
        return Ok(Vec::new());
    };
    let at = antecedent.at.as_str();
    if at == "condition.subject" {
        return match context.ability.condition.as_ref() {
            None => Ok(Vec::new()),
            Some(node) => counting::is_described(context, node),
        };
    }
    let mut bound = context.bound(at);
    if bound.is_none() && !ends_with_index(at) {
        bound = context.bound(&gig_values::strip_role_segment(at));
    }
    Ok(bound.map(|binding| binding.cards.clone()).unwrap_or_default())
}

/// Le `/\.\d+$/` du PHP : la place finit par un index — le segment de rôle ne se retire pas.
fn ends_with_index(at: &str) -> bool {
    at.rsplit_once('.')
        .is_some_and(|(_, last)| !last.is_empty() && last.bytes().all(|byte| byte.is_ascii_digit()))
}

/// `Designated::its()` (E8/2.21) : « defeat its "DEADMAN TRANSMITTER" » — UN Gear de ce nom équipé à
/// l'antécédent : la source elle-même quand elle en est une, sinon le premier dans l'ordre de la zone
/// (FAQ A72). Sans nom, « each of its equipped Gear » (E8/2.23.1, Dum Dum) : tous.
fn its(context: &Resolving, target: &Target) -> Result<Vec<String>, Guard> {
    let holders = antecedent(context, target)?;
    let slug = target.name.as_deref().map(slug);
    let mut named = Vec::new();
    for seat in &context.state.seats {
        for card in targets::all_cards(seat) {
            let printed = match &slug {
                None => true,
                Some(slug) => card.card.slug() == slug || card.card.starts_with(&format!("{slug}-")),
            };
            if card.equipped_to.is_some()
                && card
                    .equipped_to
                    .as_ref()
                    .is_some_and(|equipped| holders.contains(equipped))
                && printed
            {
                named.push(card.id.clone());
            }
        }
    }
    if slug.is_none() {
        return Ok(named);
    }
    let source = &context.effect.source.id;
    Ok(if named.contains(source) {
        vec![source.clone()]
    } else {
        named.into_iter().take(1).collect()
    })
}

/// Le slug d'un nom, comme le PHP l'écrit : minuscules, chaque suite de caractères hors `[a-z0-9]` en un
/// `-`, les `-` de bout retirés.
fn slug(name: &str) -> String {
    let mut slug = String::new();
    let mut dash = false;
    for ch in name.to_lowercase().chars() {
        if ch.is_ascii_alphanumeric() {
            if dash && !slug.is_empty() {
                slug.push('-');
            }
            dash = false;
            slug.push(ch);
        } else {
            dash = true;
        }
    }
    slug
}

/// `Designated::opposing()` (E8/2.23.1) : « defeat the opposing rival Unit » — l'Unit que la source a
/// combattue, que le combat de son déclencheur a lié (`triggers.N.event.target`) — ou, pour les effets
/// qu'un « the next time » apporte, le combat qui l'a rencontré (`{node}.trigger.event.target`, E8/2.23.3).
fn opposing(context: &Resolving) -> Result<Vec<String>, Guard> {
    if let Some(node) = &context.effect.node {
        let place = format!("{node}.trigger.event.target");
        if let Some(met) = context.bound(&place) {
            return Ok(met.cards.clone());
        }
    }
    for (index, trigger) in context.ability.triggers.iter().enumerate() {
        // `AbilityTrigger::eventVerbs()` lit les verbes du tableau brut : `[]` pour un déclencheur non lu
        // (aucune clef `verbs`) — aucun verbe de combat, la boucle continue sans lever (review 3.20, nit).
        let verbs = event_verbs(trigger).unwrap_or(&[]);
        let fight = verbs
            .iter()
            .any(|verb| matches!(verb, Verb::WinFight | Verb::LoseFight));
        if !fight {
            continue;
        }
        if let Some(bound) = context.bound(&format!("triggers.{index}.event.target")) {
            return Ok(bound.cards.clone());
        }
    }
    Ok(Vec::new())
}

/// `AbilityTrigger::eventVerbs()` : les verbes de l'événement d'un déclencheur en clair — aucun pour un
/// mot-clef ; `None` pour un déclencheur non lu, que l'appelant lit comme `[]` (le PHP n'a pas de clef
/// `verbs` et n'en lève pas).
pub(crate) fn event_verbs(trigger: &Trigger) -> Option<&[Verb]> {
    match trigger {
        Trigger::Text(text) => match &text.event {
            Some(EventNode::Event(event)) => Some(&event.verbs),
            Some(EventNode::Unparsed(_)) => None,
            None => Some(&[]),
        },
        Trigger::Keyword(_) => Some(&[]),
        Trigger::Unparsed(_) => None,
    }
}

/// `Designated::rest()` : « the rest » — les cartes que la ligne a cherchées et qui gisent encore dans un
/// deck (« Bottom-deck the rest »).
fn rest(context: &Resolving) -> Vec<String> {
    let mut rest = Vec::new();
    for (index, effect) in context.ability.effects.iter().enumerate() {
        let Node::Instruction(instruction) = effect else {
            continue;
        };
        if instruction.verb != Verb::Search {
            continue;
        }
        let Some(binding) = context.bound(&format!("effects.{index}")) else {
            continue;
        };
        for id in &binding.cards {
            for seat in &context.state.seats {
                if targets::cards_of(seat, ZoneKind::Deck)
                    .iter()
                    .any(|card| card.id == *id)
                {
                    rest.push(id.clone());
                }
            }
        }
    }
    rest
}

/// `Designated::hands()` : « their » avec `zone: hand` — la main entière de chaque joueur qui agit.
fn hands(context: &Resolving, actors: &[i64]) -> Vec<String> {
    let mut cards = Vec::new();
    for seat in actors {
        for card in targets::cards_of(&context.state.seats[*seat as usize], ZoneKind::Hand) {
            cards.push(card.id.clone());
        }
    }
    cards
}

/// `Designated::top()` : « the top 3 cards of your deck » — autant qu'il y en a, jusqu'au compte
/// (10.2.1, 11.17.3) ; `owner: rival` le deck du rival.
fn top(context: &Resolving, target: &Target) -> Vec<String> {
    let controller = context.effect.controller;
    let seat = if target.owner == Some(Owner::Rival) {
        1 - controller
    } else {
        controller
    };
    let deck = targets::cards_of(&context.state.seats[seat as usize], ZoneKind::Deck);
    let count = target.count.unwrap_or(1).max(0) as usize;
    deck.iter().take(count).map(|card| card.id.clone()).collect()
}
