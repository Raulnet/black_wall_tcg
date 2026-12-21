//! `Effect\Handler\Counting` et `Counted` (fiche 3.20) — les pièces qu'une condition ou un coût nomme,
//! comptées maintenant (« you control 2 or more Gigs with 8+ value », « for each Unit in your trash »), et
//! ce que « for each … » compte à la résolution. Le nœud est lu comme une cible de l'effet qui se résout :
//! le même `PrintedTargets` qu'un choix offre, sur le nœud synthétique d'une instruction sans verbe — une
//! pièce comptée est une pièce qu'une instruction pourrait choisir.
//!
//! **Ce que ce port ne lit pas** : `Counted::times()` n'a qu'un appelant au PHP, le verbe `draw`
//! (`DrawHandler::resolve`, fiches 3.21 à 3.24) — porté ici fidèle, aucune branche servie ne le prouve
//! encore ; sa preuve viendra avec ce verbe.

use crate::cards::ast::{AntecedentRef, ConditionNode, ConditionTest, Node, Ref, Target};
use crate::referee::NotPorted;

use super::asked::Asked;
use super::condition::Resolving;
use super::targets::Reading;
use super::{ability, designated, gig_values};

/// `Counting::described()` : le nœud comme cible — son quantificateur et son compte disent COMBIEN, pas
/// lesquelles (« 2 or more Gigs »).
pub fn described(node: &Target) -> Target {
    let mut described = node.clone();
    described.quantifier = None;
    described.count = None;
    described
}

/// `Counting::pieces()` : les désignations des pièces décrites, dans l'ordre des zones — le `PrintedTargets`
/// d'une instruction synthétique dont seul le rôle `target` est lu, à la place `next` de l'effet qui se
/// résout, avec ce que l'effet a fait puis ce que son événement a lié (`Designated::asked()`).
pub fn pieces(context: &Resolving, node: &Target) -> Result<Vec<String>, NotPorted> {
    let line = ability::line(
        context.book,
        &context.effect.source.card,
        context.line_index,
        context.effect.id,
    )?;
    let reading = Reading::counted(
        context.state,
        context.book,
        context.effect,
        line,
        context.ability,
        context.next,
        context.done,
        &node.text,
        described(node),
    );
    Ok(reading.printed_candidates("target")?.designations)
}

/// `Counting::count()` : combien de pièces le nœud nomme, comptées maintenant.
pub fn count(context: &Resolving, node: &Target) -> Result<i64, NotPorted> {
    Ok(pieces(context, node)?.len() as i64)
}

/// `Counted::times()` : « for each … » compté à la résolution (`forEach`, `countedAt: resolution`) — les
/// paires de valeur d'un côté (6.6, 6.6.1), les pièces que le `ref` du nœud désigne (E8/2.23.1 : « for
/// each of its equipped Gear »), ou celles que son nœud désigne. Seul le verbe `draw` l'appelle au PHP
/// (fiches 3.21 à 3.24).
pub fn times<'a>(context: &Resolving<'a>, node: &'a Node, at: &'a str) -> Result<i64, NotPorted> {
    let for_each = designated::role_of(node, "forEach");
    if let Some(for_each) = for_each.as_ref()
        && gig_values::pair_form(for_each)
    {
        return Ok(gig_values::pairs(
            context.state,
            context.effect.controller,
            for_each,
        ));
    }
    if let Some(for_each) = for_each.as_ref()
        && for_each.reference.is_some()
    {
        // E8/2.23.1 : « for each of its equipped Gear », les Gears que son antécédent tient.
        let actors = super::asked::actors(context.state, context.effect, node);
        return Ok(designated::referred_by(context, &actors, for_each)?.len() as i64);
    }
    let line = ability::line(
        context.book,
        &context.effect.source.card,
        context.line_index,
        context.effect.id,
    )?;
    let asked = Asked::at_resolution(
        context.effect,
        line,
        context.ability,
        at,
        node,
        context.done,
    );
    let reading = Reading::of(context.state, context.book, &asked)?;
    Ok(reading.printed_candidates("forEach")?.designations.len() as i64)
}

/// `IsCondition::named()` : `this` pour la source, `antecedent` pour les pièces d'une instruction plus tôt,
/// `None` pour des pièces décrites.
fn named(subject: &Target) -> Option<&'static str> {
    match subject.reference {
        Some(Ref::This) => Some("this"),
        Some(Ref::It | Ref::That) => {
            let antecedent = subject.antecedent.as_ref()?;
            if antecedent.reference == Some(AntecedentRef::This) {
                return Some("this");
            }
            antecedent.at.starts_with("effects.").then_some("antecedent")
        }
        _ => None,
    }
}

/// `IsCondition::merged()` : le sujet décrit, augmenté de ce que l'objet dit qu'il est — states, types
/// (dédupliqués, la première occurrence gardée) et tags concaténés. Le `whenNone` que le PHP retire du
/// sujet fusionné n'existe pas dans le CardAst typé (il est porté par la condition, pas par son sujet).
pub fn merged(subject: &Target, object: Option<&Target>) -> Target {
    let mut merged = subject.clone();
    if let Some(object) = object {
        if let Some(states) = &object.states {
            merged
                .states
                .get_or_insert_with(Vec::new)
                .extend(states.iter().cloned());
        }
        if let Some(types) = &object.types {
            let all = merged.types.get_or_insert_with(Vec::new);
            for one in types {
                if !all.contains(one) {
                    all.push(*one);
                }
            }
        }
        if let Some(tags) = &object.tags {
            merged
                .tags
                .get_or_insert_with(Vec::new)
                .extend(tags.iter().cloned());
        }
    }
    merged
}

/// `IsCondition::described()` (E8/2.20) : les pièces que la condition de tête a décrites — ce qu'un
/// antécédent `condition.subject` désigne (« ready them »). Une condition qui n'est pas un `is`, ou dont le
/// sujet est nommé, ne décrit rien.
pub fn is_described(context: &Resolving, node: &ConditionNode) -> Result<Vec<String>, NotPorted> {
    let ConditionNode::Condition(condition) = node else {
        // Une condition non lue ne se résout jamais : sa ligne est sautée avant de devenir en attente.
        return Err(NotPorted::new(
            "une condition non lue du CardAst, que le PHP refuse en levant".to_owned(),
        ));
    };
    if condition.test != ConditionTest::Is {
        return Ok(Vec::new());
    }
    let subject = condition.subject.clone().unwrap_or_default();
    if named(&subject).is_some() {
        return Ok(Vec::new());
    }
    pieces(context, &merged(&subject, condition.object.as_ref()))
}
