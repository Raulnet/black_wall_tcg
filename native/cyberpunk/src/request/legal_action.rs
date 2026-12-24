//! `LegalAction` — une réponse qu'un siège peut donner à la demande ouverte : ce qu'elle fait, et ce qu'elle désigne.
//!
//! **L'identifiant est DÉRIVÉ du contenu**, jamais numéroté ni tiré : le genre, puis `:` et les identités désignées
//! jointes par `,` quand il y en a — `go_first`, `attack:s0-m12,s1-gig`. Le même état rend donc les mêmes
//! identifiants, quelles que soient la graine et l'ordre de construction.
//!
//! Comme [`crate::fact::Fact`], les champs sont privés et le seul chemin vers une `LegalAction` est [`LegalAction::new`]
//! (ou [`LegalAction::parse`], qui l'appelle) : une action qui existe a des identités valides et son identifiant.

use serde::Serialize;
use serde_json::Value;

use super::{ACTION_KIND_CLASS, ActionKind, InvalidRequest, invalid};
use crate::php_array::{exact_keys, object, string};
use crate::state::to_php_json;

/// Les clefs d'une action servie, dans l'ordre où `LegalAction::toArray()` les écrit.
pub(crate) const KEYS: [&str; 5] = ["id", "kind", "label", "rule", "designates"];

#[derive(Debug, Clone, PartialEq, Eq)]
pub struct LegalAction {
    kind: ActionKind,
    designates: Vec<String>,
    id: String,
}

/// La forme servie au siège qui répond, champ par champ dans l'ordre de `toArray()`, chaque clef toujours présente.
#[derive(Serialize)]
pub(crate) struct LegalActionPayload<'a> {
    id: &'a str,
    kind: &'static str,
    label: &'static str,
    rule: &'static str,
    designates: &'a [String],
}

impl LegalAction {
    /// `new LegalAction($kind, $designates)` : chaque identité non vide et sans blanc, `:`, `,` ni `=` (l'expression
    /// `/[\s:,=]/` du PHP, où `\s` est, sans le drapeau `u`, l'un des six octets espace, `\t`, `\n`, `\v`, `\f`, `\r`),
    /// puis l'identifiant dérivé. Le message du refus est celui de l'`InvalidArgumentException` du PHP.
    pub fn new(kind: ActionKind, designates: Vec<String>) -> Result<LegalAction, InvalidRequest> {
        for identity in &designates {
            let forbidden =
                |byte: &u8| matches!(byte, b' ' | b'\t' | b'\n' | 0x0b | 0x0c | b'\r' | b':' | b',' | b'=');
            if identity.is_empty() || identity.as_bytes().iter().any(forbidden) {
                return Err(invalid(format!(
                    "The action \"{}\" designates \"{identity}\", which is not an identity.",
                    kind.as_str()
                )));
            }
        }
        let id = if designates.is_empty() {
            kind.as_str().to_owned()
        } else {
            format!("{}:{}", kind.as_str(), designates.join(","))
        };
        Ok(LegalAction { kind, designates, id })
    }

    /// Une action qui ne désigne rien — `new LegalAction($kind)`, qui ne peut pas échouer.
    pub fn bare(kind: ActionKind) -> LegalAction {
        LegalAction {
            kind,
            designates: Vec::new(),
            id: kind.as_str().to_owned(),
        }
    }

    /// `LegalAction::parse()` : l'action qu'un identifiant nomme, relue — `None` quand il n'en nomme aucune (un genre
    /// inconnu, une désignation qui n'est pas une identité). Elle ne dit rien de la légalité : seule l'offre le dit.
    ///
    /// `explode(':', $id, 2)` coupe au premier `:` ; `explode(',', '')` rend `['']`, une identité vide, donc refusée :
    /// `split_once` et `split` font de même.
    pub fn parse(id: &str) -> Option<LegalAction> {
        let (kind, designates) = match id.split_once(':') {
            Some((kind, rest)) => (kind, rest.split(',').map(str::to_owned).collect()),
            None => (id, Vec::new()),
        };
        LegalAction::new(ActionKind::parse(kind)?, designates).ok()
    }

    /// L'identifiant recomposé, chaque désignation renommée par `name` ; tel quel quand il ne nomme aucune action, ou une
    /// action qui ne désigne rien.
    pub fn rename(id: &str, name: impl Fn(&str) -> String) -> String {
        let named = LegalAction::parse(id).and_then(|read| {
            let designates = read.designates.iter().map(|piece| name(piece)).collect();
            LegalAction::new(read.kind, designates).ok()
        });

        named.map_or_else(|| id.to_owned(), |named| named.id)
    }

    pub fn kind(&self) -> ActionKind {
        self.kind
    }

    pub fn designates(&self) -> &[String] {
        &self.designates
    }

    pub fn id(&self) -> &str {
        &self.id
    }

    pub(crate) fn payload(&self) -> LegalActionPayload<'_> {
        LegalActionPayload {
            id: &self.id,
            kind: self.kind.as_str(),
            label: self.kind.label(),
            rule: self.kind.rule(),
            designates: &self.designates,
        }
    }

    /// `json_encode($action->toArray())`, à l'octet.
    pub fn write(&self) -> String {
        to_php_json(&self.payload())
    }

    /// Relit une action servie (`toArray()`) : le PHP n'a pas de `fromArray()`, il recalcule l'offre ; cette lecture
    /// refuse donc tout ce que `toArray()` n'écrirait pas — une clef en plus ou en moins, un genre inconnu, des mots,
    /// une règle ou un identifiant qui ne sont pas ceux du genre et des désignations.
    pub fn read_value(value: &Value) -> Result<LegalAction, InvalidRequest> {
        let data = object(value, "legal action")?;
        exact_keys(data, &KEYS, "legal action")?;
        let kind_value = string(data, "kind")?;
        let kind = ActionKind::parse(kind_value).ok_or_else(|| {
            invalid(format!(
                "\"{kind_value}\" is not a valid backing value for enum {ACTION_KIND_CLASS}"
            ))
        })?;
        let refused = || invalid("Legal action key \"designates\" must be a list of identities.".to_owned());
        let designates = match &data["designates"] {
            Value::Array(list) => list
                .iter()
                .map(|identity| identity.as_str().map(str::to_owned).ok_or_else(refused))
                .collect::<Result<Vec<String>, InvalidRequest>>()?,
            _ => return Err(refused()),
        };
        let action = LegalAction::new(kind, designates)?;
        let written = (string(data, "id")?, string(data, "label")?, string(data, "rule")?);
        if written != (action.id(), kind.label(), kind.rule()) {
            return Err(invalid(format!(
                "The legal action \"{}\" is not what its kind and designations write: \"{}\", \"{}\", \"{}\".",
                written.0,
                action.id(),
                kind.label(),
                kind.rule()
            )));
        }
        Ok(action)
    }
}
