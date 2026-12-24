//! Un JSON compact coupé sans toucher à ses octets, et les trois lecteurs d'une partie, pour `journal_vector.rs`.

/// Chaque lecteur : son nom, sa clef dans le vecteur, son siège.
pub const READERS: [(&str, &str, Option<i64>); 3] = [
    ("siège 0", "seat0", Some(0)),
    ("siège 1", "seat1", Some(1)),
    ("sans siège", "whole", None),
];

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
