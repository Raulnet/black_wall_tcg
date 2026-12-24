//! `Effect\Paths` et `Request\Effect\AbilityNode` — les places des instructions qu'un effet parcourt (cyberpunk
//! E8/2.12), écrites comme `effects.resolving.next` les stocke (`effects.1`, `effects.0.options.1.effects.0`,
//! `effects.1.effects.0`) : les instructions se résolvent dans l'ordre où elles apparaissent (10.2), et une place
//! après la dernière instruction de sa liste ne nomme rien — l'effet n'a plus d'instruction, et son pas suivant le
//! termine. L'état ne vérifie que la FORME des chemins (`AbilityPath`) ; ici ils se résolvent dans le CardAst.
//!
//! Le PHP lève une `LogicException` quand un chemin ne nomme pas un nœud (`AbilityNode::at()`) ou n'indexe pas une
//! liste d'effets (`Paths::siblings()`) : l'état et le CardAst ne s'accorderaient pas, ce qui n'arrive pas dans une
//! partie jouée. `node()` et `at()` rendent `None` là où le PHP lève ; [`node_or_raise`] distingue les deux
//! réponses du PHP pour les appelants qui doivent rendre la sienne (review 3.25).

use crate::cards::ast::{Ability, ChoiceOption, Instruction, Node};
use crate::referee::NotPorted;
use crate::state::EffectInstance;

/// Les effets d'un nœud : ceux d'un `delayed`, rien pour les autres — `Effect::$effects` du PHP, que
/// `ArtifactNodes` ne remplit que pour un `delayed`.
pub fn node_effects(node: &Node) -> &[Node] {
    match node {
        Node::Delayed(delayed) => &delayed.effects,
        _ => &[],
    }
}

/// Les options d'un nœud : celles d'un `choice` et les effets qu'une instruction donne (`Effect::$options` du PHP,
/// remplies pour tous les genres sauf `delayed`).
pub fn node_options(node: &Node) -> &[ChoiceOption] {
    match node {
        Node::Choice(choice) => &choice.options,
        Node::Instruction(instruction) => instruction.options.as_deref().unwrap_or(&[]),
        _ => &[],
    }
}

/// Un index de segment : des chiffres, comme le `preg_match('/^\d+$/', $index)` du PHP.
fn index_of(segment: &str) -> Option<usize> {
    (!segment.is_empty() && segment.bytes().all(|byte| byte.is_ascii_digit()))
        .then(|| segment.parse().ok())
        .flatten()
}

/// Le `(int)` du PHP sur un segment : le signe puis les chiffres du début, 0 sans chiffres (« 12abc »
/// vaut 12, « abc » vaut 0, « -1 » vaut -1) — ce que `Paths::node()` fait de l'indice final,
/// `Paths::siblings()` et `AbilityNode::at()` de l'indice d'option, contrairement à
/// `AbilityNode::index()` qui exige des chiffres (`preg_match`). Review 3.27 : les trois sites de
/// lecture par cast du PHP lisaient ici des chiffres seuls, un « -1 » valant 0 au lieu de -1.
fn php_int(segment: &str) -> i64 {
    let trimmed = segment.trim_start();
    let (sign, rest) = match trimmed.strip_prefix('-') {
        Some(rest) => (-1, rest),
        None => (1, trimmed.strip_prefix('+').unwrap_or(trimmed)),
    };
    let digits: String = rest.chars().take_while(|char| char.is_ascii_digit()).collect();
    if digits.is_empty() {
        0
    } else {
        sign * digits.parse::<i64>().unwrap_or(i64::MAX)
    }
}

/// L'élément d'une liste au segment courant, le segment consommé.
fn take_index<'a>(list: &'a [Node], segments: &mut Vec<&str>) -> Option<&'a Node> {
    let segment = segments.first()?;
    let index = index_of(segment)?;
    segments.remove(0);
    list.get(index)
}

/// `AbilityNode::at()` : le nœud d'une capacité à une place. `None` là où le PHP lève
/// (« The place \"%s\" names no node of the ability. »).
pub fn at<'a>(ability: &'a Ability, path: &str) -> Option<&'a Node> {
    let mut segments: Vec<&str> = path.split('.').collect();
    if segments.first() != Some(&"effects") {
        return None;
    }
    segments.remove(0);
    let mut node = take_index(&ability.effects, &mut segments)?;
    while !segments.is_empty() {
        match segments.remove(0) {
            "options" => {
                // L'indice de l'option est lu comme le `(int)` du PHP (0 sans chiffres, le signe compris) ;
                // l'option absente lève.
                let option = php_int(segments.first()?);
                segments.remove(0);
                if segments.first() != Some(&"effects") {
                    return None;
                }
                segments.remove(0);
                if option < 0 {
                    return None;
                }
                let choice = node_options(node).get(option as usize)?;
                node = take_index(&choice.effects, &mut segments)?;
            }
            "effects" => {
                node = take_index(node_effects(node), &mut segments)?;
            }
            _ => return None,
        }
    }
    Some(node)
}

/// `Paths::siblings()` : la liste que la place indexe — les `effects` de la ligne, d'une option, d'un déclencheur
/// créé. `None` là où le PHP lève (« The place \"%s\" is not an instruction of a list of effects. ») ; une option
/// absente rend la liste vide, comme le `?? []` du PHP.
fn siblings<'a>(ability: &'a Ability, path: &str) -> Option<&'a [Node]> {
    let mut segments: Vec<&str> = path.split('.').collect();
    segments.pop()?;
    if segments.pop()? != "effects" {
        return None;
    }
    if segments.is_empty() {
        return Some(&ability.effects);
    }
    let count = segments.len();
    if count >= 2 && segments[count - 2] == "options" {
        let choice = at(ability, &segments[..count - 2].join("."))?;
        let option = index_of(segments[count - 1])?;
        return Some(match node_options(choice).get(option) {
            Some(choice) => &choice.effects,
            None => &[],
        });
    }
    Some(node_effects(at(ability, &segments.join("."))?))
}

/// `Paths::node()` : l'instruction à cette place, `None` après la dernière de sa liste.
pub fn node<'a>(ability: &'a Ability, path: &str) -> Option<&'a Node> {
    let index = index_of(path.rsplit('.').next()?)?;
    siblings(ability, path)?.get(index)
}

/// `Paths::node()` en distinguant les DEUX réponses du PHP : `Err` porte le message de la `LogicException`
/// que `Paths::siblings()` ou `AbilityNode::at()` lèvent sur une place mal formée (l'état et le CardAst ne
/// s'accorderaient pas), `Ok(None)` rend le `?? null` du PHP après la dernière instruction de la liste.
/// Les appelants qui lisaient `node()` en « non porté » défensif ou en « ne nomme rien » doivent utiliser
/// celle-ci : une seule réponse, celle du PHP (review 3.25).
pub fn node_or_raise<'a>(ability: &'a Ability, path: &str) -> Result<Option<&'a Node>, NotPorted> {
    // `self::siblings($ability, $path)[(int) end($segments)] ?? null` — l'indice final est lu comme le
    // `(int)` du PHP : un non numérique vaut 0 sans lever, un négatif déborde en `null`.
    let mut segments: Vec<&str> = path.split('.').collect();
    let index = php_int(segments.pop().unwrap_or_default());
    if segments.pop() != Some("effects") {
        // `Paths::siblings()` lève une `LogicException` (Paths.php:97) : la garde la porte (fiche 4.1).
        return Err(NotPorted::raised(
            "LogicException",
            format!("The place \"{path}\" is not an instruction of a list of effects."),
        ));
    }
    let list: &[Node] = if segments.is_empty() {
        &ability.effects
    } else {
        let count = segments.len();
        if count >= 2 && segments[count - 2] == "options" {
            let choice = at_or_raise(ability, &segments[..count - 2].join("."))?;
            // L'indice de l'option est lu comme le `(int)` du PHP ; une option absente donne la liste
            // vide (`?? []`), un indice négatif aussi.
            let option = php_int(segments[count - 1]);
            match (option >= 0)
                .then(|| node_options(choice).get(option as usize))
                .flatten()
            {
                Some(option) => &option.effects,
                None => &[], // le `?? []` du PHP : une option absente donne la liste vide
            }
        } else {
            node_effects(at_or_raise(ability, &segments.join("."))?)
        }
    };
    if index < 0 {
        return Ok(None); // le `?? null` du PHP : un indice négatif ne nomme rien
    }
    Ok(list.get(index as usize))
}

/// `AbilityNode::at()` qui lève : `Err` porte la `LogicException` du PHP (AbilityNode.php:69), classe et message,
/// qui nomme la place passée à `at()` (un sous-chemin quand `Paths::siblings()` l'appelle) — fiche 4.1.
fn at_or_raise<'a>(ability: &'a Ability, path: &str) -> Result<&'a Node, NotPorted> {
    at(ability, path).ok_or_else(|| {
        NotPorted::raised(
            "LogicException",
            format!("The place \"{path}\" names no node of the ability."),
        )
    })
}

/// `Paths::first()` : la première instruction d'un effet — les `effects` de sa ligne, ou ceux du déclencheur créé
/// qu'il apporte.
pub fn first(effect: &EffectInstance) -> String {
    match &effect.node {
        None => "effects.0".to_owned(),
        Some(node) => format!("{node}.effects.0"),
    }
}

/// `Paths::after()` : la place suivante — le dernier segment incrémenté.
pub fn after(path: &str) -> String {
    let mut segments: Vec<String> = path.split('.').map(str::to_owned).collect();
    let last = segments.len() - 1;
    let next = segments[last].parse::<i64>().unwrap_or(0) + 1;
    segments[last] = next.to_string();
    segments.join(".")
}

/// `Paths::before()` : la place d'avant, `None` pour la première de sa liste.
pub fn before(path: &str) -> Option<String> {
    let mut segments: Vec<String> = path.split('.').map(str::to_owned).collect();
    let last = segments.len() - 1;
    let previous = segments[last].parse::<i64>().ok()?;
    if previous == 0 {
        return None;
    }
    segments[last] = (previous - 1).to_string();
    Some(segments.join("."))
}

/// `Paths::end()` : la place après la dernière instruction de la liste où est `$path` — plus rien à résoudre.
pub fn end(ability: &Ability, path: &str) -> Option<String> {
    let count = siblings(ability, path)?.len();
    let mut segments: Vec<String> = path.split('.').map(str::to_owned).collect();
    let last = segments.len() - 1;
    segments[last] = count.to_string();
    Some(segments.join("."))
}

/// `Paths::onward()` qui lève comme le PHP (review 4.1 B1) : sa boucle relit `node()` à chaque tour — les deux
/// messages de `node_or_raise` propagent —, et `AbilityNode::at()` sur le parent `$m[1]` lève « names no node »
/// en nommant ce SOUS-CHEMIN, pas la place entière. `Err` porte la `LogicException` du PHP, classe et message.
pub fn onward_or_raise(ability: &Ability, path: &str) -> Result<String, NotPorted> {
    let mut path = path.to_owned();
    loop {
        // La condition du `while` du PHP évalue `self::node()` D'ABORD : ses lèvent propagent.
        if node_or_raise(ability, &path)?.is_some() {
            return Ok(path);
        }
        let Some((parent, option)) = in_option(&path) else {
            return Ok(path);
        };
        // `AbilityNode::at($ability, $m[1])` : lève en nommant le parent, pas la place entière.
        let choice = at_or_raise(ability, &parent)?;
        let next_option = option + 1;
        let both = matches!(choice, Node::Choice(choice) if choice.mode == crate::cards::ast::ChoiceMode::Both)
            || given_effects(choice);
        path = match both && node_options(choice).get(next_option).is_some() {
            true => format!("{parent}.options.{next_option}.effects.0"),
            false => after(&parent),
        };
    }
}

/// `Paths::onward()` : où aller une fois `$path` passé après la dernière instruction d'une option (E8/2.17, 10.31,
/// FAQ A215, A269) — l'option suivante d'un choix « both » ou d'effets donnés, dans l'ordre imprimé, sinon le nœud
/// après le choix, en remontant tant que celui-là est passé après sa liste aussi. Une place hors de toute option est
/// rendue telle quelle.
pub fn onward(ability: &Ability, path: &str) -> Option<String> {
    let mut path = path.to_owned();
    loop {
        if node(ability, &path).is_some() {
            return Some(path);
        }
        // `/^(.+)\.options\.(\d+)\.effects\.\d+$/`
        let Some((parent, option)) = in_option(&path) else {
            return Some(path);
        };
        let choice = at(ability, &parent)?;
        let next_option = option + 1;
        let both = matches!(choice, Node::Choice(choice) if choice.mode == crate::cards::ast::ChoiceMode::Both)
            || given_effects(choice);
        path = match both && node_options(choice).get(next_option).is_some() {
            true => format!("{parent}.options.{next_option}.effects.0"),
            false => after(&parent),
        };
    }
}

/// La forme `…(parent).options(N).effects(M)` : le parent et l'index de l'option.
pub(crate) fn in_option(path: &str) -> Option<(String, usize)> {
    let (head, last) = path.rsplit_once(".effects.")?;
    index_of(last)?;
    let (parent, option) = head.rsplit_once(".options.")?;
    // Le `(.+)` de l'expression du PHP : un parent non vide.
    if parent.is_empty() {
        return None;
    }
    Some((parent.to_owned(), index_of(option)?))
}

/// `GivenEffects::is()` : « Give a friendly Unit these effects » — un `give` dont l'`object` est « these effects »
/// et dont les `options` sont les effets donnés (E8/2.23.2).
pub fn given_effects(node: &Node) -> bool {
    matches!(node, Node::Instruction(instruction) if gives_effects(instruction))
}

/// [`given_effects`] sur une instruction.
pub fn gives_effects(instruction: &Instruction) -> bool {
    use crate::cards::ast::{Ref, TargetType, Verb};

    instruction.verb == Verb::Give
        && instruction.options.as_ref().is_some_and(|options| !options.is_empty())
        && instruction.object.as_ref().is_some_and(|object| {
            object.reference == Some(Ref::This) && object.types.as_deref() == Some([TargetType::Effect].as_slice())
        })
}

#[cfg(test)]
mod tests {
    use super::*;
    use crate::cards::ast::{Ability, Instruction, Node, Verb};

    fn ability_with(effects: Vec<Node>) -> Ability {
        Ability {
            triggers: vec![],
            quick: false,
            cost: None,
            cost_changes: None,
            condition: None,
            effects,
        }
    }

    fn instruction(verb: Verb) -> Node {
        Node::Instruction(Box::new(Instruction {
            verb,
            modality: None,
            actor: None,
            target: None,
            object: None,
            amount: None,
            power: None,
            cost_change: None,
            keyword: None,
            source: None,
            from: None,
            to: None,
            zone_owner: None,
            passive: None,
            in_fight: None,
            duration: None,
            for_each: None,
            counted_at: None,
            minimum: None,
            free: None,
            order: None,
            frequency: None,
            during: None,
            condition: None,
            link: None,
            instead_of: None,
            bound: None,
            options: None,
            text: String::new(),
        }))
    }

    #[test]
    fn une_place_apres_la_derniere_ne_nomme_rien() {
        let ability = ability_with(vec![instruction(Verb::Draw), instruction(Verb::Discard)]);
        assert!(node(&ability, "effects.0").is_some());
        assert!(node(&ability, "effects.1").is_some());
        assert!(node(&ability, "effects.2").is_none());
        assert_eq!(end(&ability, "effects.2").as_deref(), Some("effects.2"));
        assert_eq!(after("effects.1"), "effects.2");
        assert_eq!(before("effects.1").as_deref(), Some("effects.0"));
        assert_eq!(before("effects.0"), None);
    }

    #[test]
    fn onward_reste_hors_d_une_option() {
        let ability = ability_with(vec![instruction(Verb::Draw)]);
        assert_eq!(onward(&ability, "effects.1").as_deref(), Some("effects.1"));
        assert_eq!(onward(&ability, "effects.0").as_deref(), Some("effects.0"));
    }
}
