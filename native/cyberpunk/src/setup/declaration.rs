//! La déclaration d'une partie SANS graine (une partie de fixture, ADR 0665), lue pour ce que la mise en place en tire
//! à la fiche 3.1 : ses jets de d20.
//!
//! En PHP, `Declared\Declaration::fromArray()` relit la déclaration entière, puis `DeclaredSetupDraws` la traduit en
//! rangs : deux rangs par jet (le d20 du siège 0 puis du siège 1), puis quatre mélanges et jusqu'à deux mulligans
//! reconnus par leurs cartes. Ici, seules les clefs et `rolls` sont lues, avec les messages de `DeclarationRefused` ;
//! la liste rendue s'arrête après le dernier jet. Les ordres des piles (`decks`, `legends`, `mulligans`) arrivent avec
//! la fiche 3.2, qui mélange ; un tirage au-delà des jets rend d'ici là « non déclaré » là où le PHP lirait un ordre.

use serde_json::{Map, Value};

use crate::chance::{Declared, DrawList};

/// Les clefs de `Declaration::KEYS`, dans leur ordre.
const KEYS: [&str; 6] = ["rolls", "decks", "legends", "mulligans", "answers", "gigs"];

/// `Declaration::fromArray()` réduit à ses clefs et à `rolls`, puis les rangs des jets : `Ok` la liste des tirages
/// déclarés, `Err` le message de `DeclarationRefused`.
pub fn declared_draws(declaration: &Map<String, Value>) -> Result<DrawList, String> {
    let unknown: Vec<&str> = declaration
        .keys()
        .map(String::as_str)
        .filter(|key| !KEYS.contains(key))
        .collect();
    if !unknown.is_empty() {
        return Err(refused(
            &unknown.join(", "),
            &format!("a declaration has the keys {} and nothing else.", KEYS.join(", ")),
        ));
    }
    let draws = rolls(declaration.get("rolls"))?
        .into_iter()
        .flat_map(|[zero, one]| [Declared::Int(zero), Declared::Int(one)])
        .collect();

    Ok(DrawList(draws))
}

/// `Declaration::rolls()` — 7.5.1, ADR 0670 : un jet au moins, chaque d20 dans [1, 20], chaque jet sauf le dernier une
/// égalité, le dernier non.
fn rolls(value: Option<&Value>) -> Result<Vec<[i64; 2]>, String> {
    let throws = match value {
        Some(Value::Array(throws)) if !throws.is_empty() => throws,
        _ => {
            return Err(refused(
                "rolls",
                "a list of one throw or more is required (7.5.1, ADR 0670).",
            ));
        }
    };
    let mut read = Vec::with_capacity(throws.len());
    for (index, throw) in throws.iter().enumerate() {
        let pair = match throw.as_array().map(Vec::as_slice) {
            Some([zero, one]) => [zero.as_i64(), one.as_i64()],
            _ => [None, None],
        };
        let [Some(zero), Some(one)] = pair else {
            return Err(not_a_throw(index));
        };
        if zero.min(one) < 1 || zero.max(one) > 20 {
            return Err(not_a_throw(index));
        }
        let last = index == throws.len() - 1;
        if last == (zero == one) {
            let why = if last {
                "the last throw is a tie: nobody would choose, and a tie is thrown again (ADR 0670)."
            } else {
                "only a tie is thrown again: this throw already names the seat that chooses (ADR 0670)."
            };
            return Err(refused(&format!("rolls.{index}"), why));
        }
        read.push([zero, one]);
    }

    Ok(read)
}

fn not_a_throw(index: usize) -> String {
    refused(&format!("rolls.{index}"), "a throw is two d20, [seat 0, seat 1].")
}

/// `new DeclarationRefused($where, $why)`.
fn refused(place: &str, why: &str) -> String {
    format!("Declaration refused at \"{place}\": {why}")
}

#[cfg(test)]
mod tests {
    use serde_json::json;

    use super::*;

    fn read(declaration: Value) -> Result<DrawList, String> {
        declared_draws(declaration.as_object().unwrap())
    }

    #[test]
    fn deux_rangs_par_jet_le_siege_0_d_abord() {
        let draws = read(json!({ "rolls": [[7, 7], [9, 14]], "answers": [[], []] })).unwrap();

        assert_eq!(
            draws,
            DrawList(vec![
                Declared::Int(7),
                Declared::Int(7),
                Declared::Int(9),
                Declared::Int(14)
            ])
        );
    }

    #[test]
    fn les_refus_de_declaration_sont_ceux_du_php() {
        let cases = [
            (
                json!({ "dice": [] }),
                "Declaration refused at \"dice\": a declaration has the keys rolls, decks, legends, mulligans, answers, gigs and nothing else.",
            ),
            (
                json!({ "rolls": [] }),
                "Declaration refused at \"rolls\": a list of one throw or more is required (7.5.1, ADR 0670).",
            ),
            (
                json!({ "rolls": [[0, 3]] }),
                "Declaration refused at \"rolls.0\": a throw is two d20, [seat 0, seat 1].",
            ),
            (
                json!({ "rolls": [[3, 3]] }),
                "Declaration refused at \"rolls.0\": the last throw is a tie: nobody would choose, and a tie is thrown again (ADR 0670).",
            ),
            (
                json!({ "rolls": [[3, 4], [5, 6]] }),
                "Declaration refused at \"rolls.0\": only a tie is thrown again: this throw already names the seat that chooses (ADR 0670).",
            ),
        ];
        for (declaration, message) in cases {
            assert_eq!(read(declaration), Err(message.to_owned()));
        }
    }
}
