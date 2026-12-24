//! `json_encode($value, JSON_PRETTY_PRINT)` : quatre espaces par niveau, une liste ou un objet vide sur sa ligne, `/` et
//! l'Unicode échappés, aucun saut de ligne final — les manifestes de l'export.

use engine_cyberpunk::ordered::Ordered;
use engine_cyberpunk::state::to_php_json;

pub fn write(value: &Ordered) -> String {
    let mut out = String::new();
    put(&mut out, value, 0);

    out
}

fn put(out: &mut String, value: &Ordered, depth: usize) {
    match value {
        Ordered::List(items) if !items.is_empty() => {
            let items = items.iter().map(|item| (None, item));
            block(out, ['[', ']'], items, depth);
        }
        Ordered::Object(entries) if !entries.is_empty() => {
            let entries = entries.iter().map(|(key, item)| (Some(key.as_str()), item));
            block(out, ['{', '}'], entries, depth);
        }
        scalar_or_empty => out.push_str(&to_php_json(scalar_or_empty)),
    }
}

fn block<'a>(
    out: &mut String,
    [open, close]: [char; 2],
    items: impl Iterator<Item = (Option<&'a str>, &'a Ordered)>,
    depth: usize,
) {
    out.push(open);
    for (index, (key, item)) in items.enumerate() {
        out.push_str(if index == 0 { "\n" } else { ",\n" });
        out.push_str(&"    ".repeat(depth + 1));
        if let Some(key) = key {
            out.push_str(&to_php_json(key));
            out.push_str(": ");
        }
        put(out, item, depth + 1);
    }
    out.push('\n');
    out.push_str(&"    ".repeat(depth));
    out.push(close);
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn un_manifeste_s_ecrit_comme_le_php_l_ecrit() {
        let value: Ordered =
            serde_json::from_str(r#"{"path":"games/00","vide":[],"rien":{},"files":[{"n":1,"label":"é"},null]}"#)
                .unwrap();

        // Ce que `php -r 'echo json_encode($value, JSON_PRETTY_PRINT);'` écrit.
        let php = "{\n    \"path\": \"games\\/00\",\n    \"vide\": [],\n    \"rien\": {},\n    \"files\": [\n        \
                   {\n            \"n\": 1,\n            \"label\": \"\\u00e9\"\n        },\n        null\n    ]\n}";
        assert_eq!(write(&value), php);
    }
}
