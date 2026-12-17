//! [`Fact`] — `Game/Fact/Fact.php` : ce qu'une réponse ACCEPTÉE laisse, et seulement cela.
//!
//! Sa forme est `{seat, kind, option, designates, actionId}`, chaque clef toujours écrite, dans cet ordre.
//! L'identifiant est redondant avec l'option et les désignations, exprès : la relecture vérifie que les trois
//! s'accordent et refuse sinon.
//!
//! Les champs sont privés et lus par des méthodes : en PHP la classe est `readonly` et son constructeur refuse un
//! fait incohérent ; ici, le seul chemin vers un `Fact` est [`Fact::new`] (ou [`Fact::read_value`], qui l'appelle),
//! donc un `Fact` qui existe a passé les mêmes vérifications.

use serde::Serialize;
use serde_json::Value;

use super::action_kind::{ActionKind, request_from_str, request_rule, request_str};
use super::php_array::{array, exact_keys, int, object, string};
use super::{InvalidFact, invalid};
use crate::state::{RequestKind, to_php_json};

/// Les clefs d'un fait, dans l'ordre où `Fact::toArray()` les écrit.
const KEYS: [&str; 5] = ["seat", "kind", "option", "designates", "actionId"];

/// Le FQCN que cite la `ValueError` de `ActionKind::from()` / `RequestKind::from()` en PHP.
const ACTION_KIND_CLASS: &str = "App\\Plugin\\CyberpunkTCG\\Game\\Request\\ActionKind";
const REQUEST_KIND_CLASS: &str = "App\\Plugin\\CyberpunkTCG\\Game\\Request\\RequestKind";

/// Un fait : le siège qui a répondu, la demande répondue, et l'action choisie (son genre, ce qu'elle désigne, son
/// identifiant dérivé).
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct Fact {
    seat: i64,
    kind: RequestKind,
    option: ActionKind,
    designates: Vec<String>,
    action_id: String,
}

/// La forme écrite, champ par champ dans l'ordre de `toArray()` : `serde` écrit les champs d'une `struct` dans leur
/// ordre de déclaration, et les noms sont ceux des clefs PHP.
#[derive(Serialize)]
pub(super) struct FactPayload<'a> {
    seat: i64,
    kind: &'static str,
    option: &'static str,
    designates: &'a [String],
    #[serde(rename = "actionId")]
    action_id: &'a str,
}

impl Fact {
    /// `new Fact($seat, $kind, new LegalAction($option, $designates))` : chaque identité vérifiée (`LegalAction`),
    /// l'identifiant dérivé, puis le siège et l'accord de l'option avec la demande (`Fact::__construct()`).
    pub fn new(
        seat: i64,
        kind: RequestKind,
        option: ActionKind,
        designates: Vec<String>,
    ) -> Result<Fact, InvalidFact> {
        let action_id = action_id(option, &designates)?;
        Fact::checked(seat, kind, option, designates, action_id)
    }

    fn checked(
        seat: i64,
        kind: RequestKind,
        option: ActionKind,
        designates: Vec<String>,
        action_id: String,
    ) -> Result<Fact, InvalidFact> {
        if seat != 0 && seat != 1 {
            return Err(invalid(format!("A fact is a seat's answer, seat 0 or 1, not {seat}.")));
        }
        if option.request() != kind {
            return Err(invalid(format!(
                "The option \"{}\" does not answer a `{}` request.",
                option.as_str(),
                request_str(kind)
            )));
        }
        Ok(Fact {
            seat,
            kind,
            option,
            designates,
            action_id,
        })
    }

    pub fn seat(&self) -> i64 {
        self.seat
    }

    pub fn kind(&self) -> RequestKind {
        self.kind
    }

    pub fn option(&self) -> ActionKind {
        self.option
    }

    pub fn designates(&self) -> &[String] {
        &self.designates
    }

    pub fn action_id(&self) -> &str {
        &self.action_id
    }

    /// La règle de la demande répondue — `Fact::rule()`, la `rule` de sa ligne `session_decisions`.
    pub fn rule(&self) -> &'static str {
        request_rule(self.kind)
    }

    pub(super) fn payload(&self) -> FactPayload<'_> {
        FactPayload {
            seat: self.seat,
            kind: request_str(self.kind),
            option: self.option.as_str(),
            designates: &self.designates,
            action_id: &self.action_id,
        }
    }

    /// `json_encode($fact->toArray())`, à l'octet.
    pub fn write(&self) -> String {
        to_php_json(&self.payload())
    }

    /// Relit un fait écrit en JSON — `Fact::fromArray(json_decode($payload, true))`.
    pub fn read(payload: &str) -> Result<Fact, InvalidFact> {
        let decoded: Value =
            serde_json::from_str(payload).map_err(|error| invalid(format!("Not a JSON fact payload: {error}")))?;
        Fact::read_value(&decoded)
    }

    /// `Fact::fromArray()`, dans son ordre : les clefs exactes ; l'option (`ActionKind::from()`) ; les
    /// désignations, une liste de chaînes, chacune une identité (`LegalAction`) ; l'identifiant, qui doit être celui
    /// que l'option et les désignations font ; puis le siège et la demande (`RequestKind::from()`), et le
    /// constructeur.
    pub fn read_value(value: &Value) -> Result<Fact, InvalidFact> {
        let data = object(value, "fact")?;
        exact_keys(data, &KEYS, "fact")?;
        let option_value = string(data, "option")?;
        let option = ActionKind::parse(option_value).ok_or_else(|| {
            invalid(format!(
                "\"{option_value}\" is not a valid backing value for enum {ACTION_KIND_CLASS}"
            ))
        })?;
        let designates = identities(array(data, "designates")?)?;
        let made = action_id(option, &designates)?;
        let id = string(data, "actionId")?;
        if id != made {
            return Err(invalid(format!(
                "The fact names the action \"{id}\", but its option and designations make \"{made}\"."
            )));
        }
        let seat = int(data, "seat")?;
        let kind_value = string(data, "kind")?;
        let kind = request_from_str(kind_value).ok_or_else(|| {
            invalid(format!(
                "\"{kind_value}\" is not a valid backing value for enum {REQUEST_KIND_CLASS}"
            ))
        })?;
        Fact::checked(seat, kind, option, designates, made)
    }
}

/// `Fact::identities()` — une liste, et chaque élément une chaîne.
fn identities(designates: &Value) -> Result<Vec<String>, InvalidFact> {
    let refused = || invalid("Fact key \"designates\" must be a list of identities.".to_owned());
    let Value::Array(list) = designates else {
        return Err(refused());
    };
    list.iter()
        .map(|identity| identity.as_str().map(str::to_owned).ok_or_else(refused))
        .collect()
}

/// `new LegalAction($kind, $designates)` : chaque identité non vide et sans blanc, `:`, `,` ni `=` (l'expression
/// `/[\s:,=]/` du PHP, où `\s` est, sans le drapeau `u`, l'un des six octets espace, `\t`, `\n`, `\v`, `\f`, `\r`) ;
/// puis l'identifiant DÉRIVÉ — le genre, puis `:` et les identités jointes par `,` quand il y en a.
fn action_id(option: ActionKind, designates: &[String]) -> Result<String, InvalidFact> {
    for identity in designates {
        let forbidden = |byte: &u8| matches!(byte, b' ' | b'\t' | b'\n' | 0x0b | 0x0c | b'\r' | b':' | b',' | b'=');
        if identity.is_empty() || identity.as_bytes().iter().any(forbidden) {
            return Err(invalid(format!(
                "The action \"{}\" designates \"{identity}\", which is not an identity.",
                option.as_str()
            )));
        }
    }
    if designates.is_empty() {
        return Ok(option.as_str().to_owned());
    }
    Ok(format!("{}:{}", option.as_str(), designates.join(",")))
}
