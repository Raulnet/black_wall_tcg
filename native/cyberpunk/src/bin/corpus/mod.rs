//! Le corpus des vues écrit par le PHP (`cyberpunk:state:export --views`, fiche E12/1.3), lu par ses trois contrôles,
//! `view-corpus`, `step-corpus` et `journal-corpus` : ses fichiers tenus à leur empreinte, ses lignes coupées sans toucher à leurs octets.

use std::fs;
use std::path::Path;

use serde_json::Value;
use sha2::{Digest, Sha256};

/// Chaque lecteur : son nom, le suffixe de ses vues, son siège.
pub const READERS: [(&str, &str, Option<i64>); 3] = [
    ("siège 0", "seat0", Some(0)),
    ("siège 1", "seat1", Some(1)),
    ("sans siège", "whole", None),
];

/// `views.json`, ce que l'export a écrit.
pub fn manifest(dir: &Path) -> Result<Value, String> {
    let manifest = fs::read_to_string(dir.join("views.json")).map_err(|e| format!("views.json : {e}"))?;

    serde_json::from_str(&manifest).map_err(|e| format!("views.json : {e}"))
}

/// Un fichier du corpus, refusé quand ses octets ne sont plus ceux que `views.json` décrit.
pub fn read(dir: &Path, path: &str, sum: &Value) -> Result<String, String> {
    let content = fs::read_to_string(dir.join(path)).map_err(|e| format!("{path} : {e}"))?;
    let digest: String = Sha256::digest(content.as_bytes())
        .iter()
        .map(|byte| format!("{byte:02x}"))
        .collect();
    if sum.as_str() != Some(&digest) {
        return Err(format!(
            "{path} n'est pas celui de views.json : rejouer `make cyberpunk-view-export`"
        ));
    }

    Ok(content)
}

/// Les membres d'un objet JSON compact, `(clef, valeur)`, sans toucher à leurs octets.
pub fn members(object: &str) -> Vec<(&str, &str)> {
    let inside = object.strip_prefix('{').and_then(|rest| rest.strip_suffix('}'));
    let split = |member| -> (&str, &str) {
        let member: &str = member;
        let end = member[1..].find('"').expect("une clef est une chaîne") + 1;
        (&member[1..end], &member[end + 2..])
    };

    parts(inside.unwrap_or_default()).into_iter().map(split).collect()
}

pub fn member<'a>(object: &'a str, key: &str) -> Option<&'a str> {
    members(object)
        .into_iter()
        .find(|(name, _)| *name == key)
        .map(|(_, raw)| raw)
}

/// Les éléments d'une liste JSON compacte, tels qu'écrits.
#[allow(
    dead_code,
    reason = "un seul des trois exécutables qui portent ce module lit des listes"
)]
pub fn items(list: &str) -> Vec<String> {
    let inside = list.strip_prefix('[').and_then(|rest| rest.strip_suffix(']'));

    parts(inside.unwrap_or_default())
        .into_iter()
        .map(str::to_owned)
        .collect()
}

/// Le texte coupé à ses virgules de premier niveau.
fn parts(inside: &str) -> Vec<&str> {
    let (mut found, mut depth, mut quoted, mut escaped, mut start) = (Vec::new(), 0, false, false, 0);
    for (at, byte) in inside.bytes().enumerate() {
        if quoted {
            quoted = escaped || byte != b'"';
            escaped = !escaped && byte == b'\\';
            continue;
        }
        match byte {
            b'"' => quoted = true,
            b'{' | b'[' => depth += 1,
            b'}' | b']' => depth -= 1,
            b',' if depth == 0 => {
                found.push(&inside[start..at]);
                start = at + 1;
            }
            _ => {}
        }
    }
    if start < inside.len() {
        found.push(&inside[start..]);
    }

    found
}

/// Le JSON sans les chemins donnés (`awaiting.effect.name` ; une liste ne compte pas dans le chemin), tout autre octet
/// gardé.
pub fn strip(raw: &str, at: &str, removed: &[&str]) -> String {
    let below = |path: &str| at.is_empty() || removed.iter().any(|one| one.starts_with(&format!("{path}.")));
    if !below(at) {
        return raw.to_owned();
    }
    if let Some(list) = raw.strip_prefix('[').and_then(|rest| rest.strip_suffix(']')) {
        let items: Vec<String> = parts(list).into_iter().map(|item| strip(item, at, removed)).collect();
        return format!("[{}]", items.join(","));
    }
    if !raw.starts_with('{') {
        return raw.to_owned();
    }
    let mut kept = Vec::new();
    for (key, value) in members(raw) {
        let path = if at.is_empty() {
            key.to_owned()
        } else {
            format!("{at}.{key}")
        };
        if !removed.contains(&path.as_str()) {
            kept.push(format!("\"{key}\":{}", strip(value, &path, removed)));
        }
    }

    format!("{{{}}}", kept.join(","))
}
