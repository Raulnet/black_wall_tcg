//! `Request\PendingRequest` — la demande ouverte qu'un état porte, `{seat, kind}`. La `struct` est celle de l'état
//! ([`crate::state::PendingRequest`], fiche 1.2), lue là par `serde` avec l'état entier ; ces deux fonctions la lisent
//! SEULE, dans l'ordre et avec les messages de `PendingRequest::fromArray()` et de son constructeur.

use serde_json::Value;

use super::{InvalidRequest, REQUEST_KIND_CLASS, invalid};
use crate::php_array::{exact_keys, int, object, string};
use crate::state::{PendingRequest, RequestKind, to_php_json};

const KEYS: [&str; 2] = ["seat", "kind"];

/// `PendingRequest::fromArray()` : les clefs exactes, le siège (un entier), le genre (`RequestKind::from()`, sa
/// `ValueError`), puis le constructeur, qui refuse un siège autre que 0 ou 1.
pub fn read_pending(value: &Value) -> Result<PendingRequest, InvalidRequest> {
    let data = object(value, "pending request")?;
    exact_keys(data, &KEYS, "pending request")?;
    let seat = int(data, "seat")?;
    let kind_value = string(data, "kind")?;
    let kind = RequestKind::parse(kind_value).ok_or_else(|| {
        invalid(format!(
            "\"{kind_value}\" is not a valid backing value for enum {REQUEST_KIND_CLASS}"
        ))
    })?;
    if seat != 0 && seat != 1 {
        return Err(invalid(format!("A request is asked to seat 0 or 1, not {seat}.")));
    }
    Ok(PendingRequest { seat, kind })
}

/// `json_encode($request->toArray())`, à l'octet.
pub fn write_pending(request: &PendingRequest) -> String {
    to_php_json(request)
}
