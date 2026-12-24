//! Les clefs FACULTATIVES qu'un nœud du CardAst porte, sous leur nom du JSON (cyberpunk E12/3.6) — ce que le PHP
//! obtient par `array_keys($node->fields)`.
//!
//! Un gestionnaire déclare les clefs qu'il lit ; un nœud qui en porte une autre n'est pas lu, et sa ligne est sautée.
//! Un champ `Some` est une clef présente : le compilateur du texte n'écrit pas de clef nulle dans un nœud. Les clefs
//! toujours présentes (`kind`, `verb`, `verbs`, `test`, `text`) ne sont pas rendues : chaque gestionnaire les lit.
//!
//! [`keyed!`] déstructure le type champ par champ, sans `..` : un champ ajouté au CardAst ne compile pas tant que sa
//! clef n'est pas écrite ici — il ne peut pas passer pour lu en silence.

use serde::Serialize;

use super::ast::{Amount, Condition, Event, Instruction, Target};

/// Le nom d'une valeur d'une `enum` fermée, tel que le JSON l'écrit (`Verb::BottomDeck` → `bottom_deck`).
pub fn id<T: Serialize>(value: &T) -> String {
    match serde_json::to_value(value) {
        Ok(serde_json::Value::String(name)) => name,
        _ => unreachable!("une enum fermée du CardAst s'écrit comme une chaîne"),
    }
}

/// Un nœud dont on lit les clefs.
pub trait Keyed {
    /// Toutes les clefs facultatives du type.
    const KEYS: &'static [&'static str];

    /// Celles que ce nœud porte, dans l'ordre du type.
    fn keys(&self) -> Vec<&'static str>;

    /// Celles qu'il porte au-delà de `read` — `array_diff(array_keys($node), [...])`.
    fn beyond(&self, read: &[&str]) -> Vec<&'static str> {
        debug_assert!(
            read.iter().all(|key| Self::KEYS.contains(key)),
            "une clef lue que le type n'a pas : {read:?}"
        );
        self.keys().into_iter().filter(|key| !read.contains(key)).collect()
    }

    /// Ne porte-t-il aucune clef au-delà de `read` ?
    fn only(&self, read: &[&str]) -> bool {
        self.beyond(read).is_empty()
    }
}

macro_rules! keyed {
    ($type:ident { $($field:ident: $key:literal),+ $(,)? } $(always $($always:ident),+)?) => {
        impl Keyed for $type {
            const KEYS: &'static [&'static str] = &[$($key),+];

            fn keys(&self) -> Vec<&'static str> {
                let $type { $($field,)+ $($($always: _,)+)? } = self;
                let mut keys = Vec::new();
                $(if $field.is_some() { keys.push($key); })+
                keys
            }
        }
    };
}

keyed!(Instruction {
    modality: "modality",
    actor: "actor",
    target: "target",
    object: "object",
    amount: "amount",
    power: "power",
    cost_change: "costChange",
    keyword: "keyword",
    source: "source",
    from: "from",
    to: "to",
    zone_owner: "zoneOwner",
    passive: "passive",
    in_fight: "inFight",
    duration: "duration",
    for_each: "forEach",
    counted_at: "countedAt",
    minimum: "minimum",
    free: "free",
    order: "order",
    frequency: "frequency",
    during: "while",
    condition: "condition",
    link: "link",
    instead_of: "insteadOf",
    bound: "bound",
    options: "options",
} always verb, text);

keyed!(Target {
    reference: "ref",
    quantifier: "quantifier",
    other: "other",
    count: "count",
    players: "players",
    owner: "owner",
    allegiance: "allegiance",
    types: "types",
    states: "states",
    tags: "tags",
    colors: "colors",
    dice: "dice",
    keyword: "keyword",
    verb: "verb",
    name: "name",
    filters: "filters",
    zone: "zone",
    position: "position",
    chosen_at: "chosenAt",
    designates: "designates",
    antecedent: "antecedent",
    allegiance_by_rule: "allegianceByRule",
} always text);

keyed!(Condition {
    negated: "negated",
    subject: "subject",
    object: "object",
    than: "than",
    margin: "margin",
    left: "left",
    right: "right",
    comparison: "comparison",
    difference: "difference",
    checked_at: "checkedAt",
    when_none: "whenNone",
    since: "since",
    value: "value",
    keyword: "keyword",
    event: "event",
    name: "name",
    zone: "zone",
    conditions: "conditions",
} always test, text);

keyed!(Event {
    actor: "actor",
    target: "target",
    object: "object",
    keyword: "keyword",
    passive: "passive",
    would: "would",
    margin: "margin",
    duration: "duration",
} always verbs, text);

keyed!(Amount {
    value: "value",
    up_to: "upTo",
    more: "more",
    fewer: "fewer",
    equal_to: "equalTo",
});

#[cfg(test)]
mod tests {
    use super::*;
    use crate::cards::ast::Verb;

    #[test]
    fn les_clefs_portees_sont_celles_du_json() {
        let written = r#"{"verb":"draw","text":"…","countedAt":"resolution","while":"while_attacking","free":true}"#;
        let node: Instruction = serde_json::from_str(written).expect("une instruction");

        assert_eq!(node.keys(), ["countedAt", "free", "while"]);
        assert_eq!(node.beyond(&["free"]), ["countedAt", "while"]);
        assert!(node.only(&["free", "while", "countedAt"]));
        assert_eq!(id(&Verb::BottomDeck), "bottom_deck");
    }
}
