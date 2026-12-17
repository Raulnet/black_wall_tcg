//! L'écriture JSON à l'octet de `json_encode()` du PHP, avec les drapeaux que le moteur PHP emploie réellement pour un
//! état : AUCUN drapeau de forme. `GameMeasure::json()` et `SetupMeasure::json()` appellent
//! `json_encode($value, JSON_THROW_ON_ERROR)` (le drapeau ne change que la façon d'échouer), et le type Doctrine
//! `json` de `game_snapshots.state` ajoute `JSON_PRESERVE_ZERO_FRACTION`, sans effet sur un état qui ne porte aucun
//! nombre à virgule.
//!
//! `serde_json` écrit déjà le JSON compact du PHP — pas d'espace, entiers en décimal, `null`, `true`, `false`, `[]` —,
//! et échappe comme lui `"`, `\`, `\b`, `\f`, `\n`, `\r`, `\t` et les autres caractères de contrôle en `\u00XX` (hexa
//! minuscule). Il reste deux différences, que le [`PhpFormatter`] comble :
//!
//! - **`/` s'écrit `\/`** (sans `JSON_UNESCAPED_SLASHES`) ;
//! - **tout caractère hors ASCII s'écrit `\uXXXX`** en hexa minuscule (sans `JSON_UNESCAPED_UNICODE`), un caractère
//!   au-delà de U+FFFF en deux unités UTF-16 (`😀` → `😀`), comme le fait `json_encode`.
//!
//! Un `Formatter` est le point d'extension que `serde_json` prévoit pour cela : aucune dépendance de plus.

use std::io::{self, Write};

use serde::Serialize;
use serde_json::ser::{Formatter, Serializer};

/// Les règles d'écriture de `json_encode()` sans drapeau ; le reste est celui du `CompactFormatter` de `serde_json`.
pub struct PhpFormatter;

const HEX: &[u8; 16] = b"0123456789abcdef";

impl Formatter for PhpFormatter {
    /// Un morceau de chaîne que `serde_json` n'échappe pas : on y échappe `/` et tout caractère hors ASCII.
    fn write_string_fragment<W>(&mut self, writer: &mut W, fragment: &str) -> io::Result<()>
    where
        W: ?Sized + Write,
    {
        let mut start = 0;
        for (index, character) in fragment.char_indices() {
            if character != '/' && character.is_ascii() {
                continue;
            }
            writer.write_all(&fragment.as_bytes()[start..index])?;
            if character == '/' {
                writer.write_all(b"\\/")?;
            } else {
                let mut units = [0u16; 2];
                for unit in character.encode_utf16(&mut units) {
                    let u = *unit as usize;
                    writer.write_all(&[
                        b'\\',
                        b'u',
                        HEX[(u >> 12) & 0xf],
                        HEX[(u >> 8) & 0xf],
                        HEX[(u >> 4) & 0xf],
                        HEX[u & 0xf],
                    ])?;
                }
            }
            start = index + character.len_utf8();
        }
        writer.write_all(&fragment.as_bytes()[start..])
    }
}

/// Une valeur écrite comme `json_encode($value)` l'écrirait.
pub fn to_php_json<T: Serialize + ?Sized>(value: &T) -> String {
    let mut bytes = Vec::new();
    let mut serializer = Serializer::with_formatter(&mut bytes, PhpFormatter);
    value
        .serialize(&mut serializer)
        .expect("un état s'écrit toujours : il ne porte que des chaînes, entiers, listes");
    String::from_utf8(bytes).expect("le formateur n'écrit que de l'ASCII")
}

#[cfg(test)]
mod tests {
    use super::*;

    /// Chaque attendu est la sortie de `php -r 'echo json_encode(…);'` sous PHP 8.4, recopiée telle quelle.
    #[test]
    fn les_chaines_s_echappent_comme_json_encode_sans_drapeau() {
        assert_eq!(to_php_json("a/b"), r#""a\/b""#);
        assert_eq!(to_php_json("é"), r#""\u00e9""#);
        assert_eq!(to_php_json("Ø€"), r#""\u00d8\u20ac""#);
        assert_eq!(to_php_json("😀"), r#""\ud83d\ude00""#);
        assert_eq!(to_php_json("\"\\\u{8}\u{c}\n\r\t"), r#""\"\\\b\f\n\r\t""#);
        assert_eq!(to_php_json("\u{1}\u{1f}\u{7f}"), "\"\\u0001\\u001f\u{7f}\""); // DEL reste tel quel
        assert_eq!(to_php_json("<>&'"), r#""<>&'""#);
    }

    #[test]
    fn les_nombres_null_et_listes_vides_s_ecrivent_comme_json_encode() {
        let value = serde_json::json!({"a": [], "b": null, "c": -12, "d": true, "e": [1, 2]});
        assert_eq!(to_php_json(&value), r#"{"a":[],"b":null,"c":-12,"d":true,"e":[1,2]}"#);
    }
}
