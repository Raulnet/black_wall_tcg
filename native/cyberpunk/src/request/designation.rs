//! `Designation` — comment une action nomme ce qui n'est pas une carte (E8/1.5) et ce qu'une réponse à un effet
//! désigne (E8/1.8). Des chaînes, écrites et relues ; une carte est nommée par son identité d'instance (`s0-m12`),
//! jamais par ce module.
//!
//! - un dé : `s0-d6`, le siège de son propriétaire et sa forme ; un Gig area : `s1-gig` ;
//! - un effet en attente `e4`, une option `o1`, un nombre `n3` ou `n-1`, un remplacement `r2`, une ligne `l2`.
//!
//! <a id="le-dollar-du-php"></a>
//! **Les expressions du PHP finissent par `$`, qui accepte aussi UN `\n` final** (`preg_match('/^s([01])-gig$/',
//! "s1-gig\n")` vaut 1) : les relectures ci-dessous l'acceptent de même. Un entier trop grand pour 64 bits est lu par
//! `(int)` du PHP comme la borne la plus proche (`PHP_INT_MAX`) : [`index_of`] sature de même.

use crate::state::{DieIdentity, DieShape};

/// `Designation::die()` — `s{propriétaire}-{forme}`.
pub fn die(die: &DieIdentity) -> String {
    format!("s{}-{}", die.owner, shape_str(die.shape))
}

/// `Designation::dieOf()` — `/^s([01])-(d\d+)$/`, puis `DieShape::tryFrom()` : `None` quand elle ne nomme aucun dé.
pub fn die_of(designation: &str) -> Option<DieIdentity> {
    let body = php_line(designation);
    let owner = seat_prefix(body)?;
    let shape = &body[3..];
    let digits = shape.strip_prefix('d')?;
    if digits.is_empty() || !digits.bytes().all(|byte| byte.is_ascii_digit()) {
        return None;
    }
    Some(DieIdentity {
        owner,
        shape: shape_of(shape)?,
    })
}

/// `Designation::gigArea()` — `s{siège}-gig`.
pub fn gig_area(seat: i64) -> String {
    format!("s{seat}-gig")
}

/// `Designation::gigAreaOf()` — `/^s([01])-gig$/` : le siège dont elle nomme le Gig area.
pub fn gig_area_of(designation: &str) -> Option<i64> {
    let body = php_line(designation);
    let seat = seat_prefix(body)?;
    (&body[3..] == "gig").then_some(seat)
}

/// `Designation::effect()` — `e{rang}`.
pub fn effect(id: i64) -> String {
    format!("e{id}")
}

/// `Designation::option()` — `o{index}`.
pub fn option(index: i64) -> String {
    format!("o{index}")
}

/// `Designation::number()` — `n{nombre}`, signé.
pub fn number(number: i64) -> String {
    format!("n{number}")
}

/// `Designation::replacement()` — `r{place}`.
pub fn replacement(index: i64) -> String {
    format!("r{index}")
}

/// `Designation::line()` — `l{index}`.
pub fn line(index: i64) -> String {
    format!("l{index}")
}

/// `Designation::indexOf()` — le nombre derrière la lettre : `/^n(-?\d+)$/` pour `n`, `/^{lettre}(\d+)$/` sinon.
pub fn index_of(letter: &str, designation: &str) -> Option<i64> {
    let digits = php_line(designation).strip_prefix(letter)?;
    let (negative, unsigned) = match digits.strip_prefix('-') {
        Some(rest) if letter == "n" => (true, rest),
        _ => (false, digits),
    };
    if unsigned.is_empty() || !unsigned.bytes().all(|byte| byte.is_ascii_digit()) {
        return None;
    }
    // `(int) "…"` : la valeur, ou la borne du côté de son signe quand elle dépasse 64 bits.
    let signed = if negative {
        format!("-{unsigned}")
    } else {
        unsigned.to_owned()
    };
    Some(
        signed
            .parse::<i64>()
            .unwrap_or(if negative { i64::MIN } else { i64::MAX }),
    )
}

/// Le `$` du PHP : un `\n` final, un seul, est ignoré.
fn php_line(designation: &str) -> &str {
    designation.strip_suffix('\n').unwrap_or(designation)
}

/// `^s([01])-` : le siège, quand la chaîne commence ainsi.
fn seat_prefix(body: &str) -> Option<i64> {
    match body.as_bytes() {
        [b's', b'0', b'-', ..] => Some(0),
        [b's', b'1', b'-', ..] => Some(1),
        _ => None,
    }
}

fn shape_str(shape: DieShape) -> &'static str {
    match shape {
        DieShape::D4 => "d4",
        DieShape::D6 => "d6",
        DieShape::D8 => "d8",
        DieShape::D10 => "d10",
        DieShape::D12 => "d12",
        DieShape::D20 => "d20",
    }
}

/// `DieShape::tryFrom()`.
fn shape_of(value: &str) -> Option<DieShape> {
    match value {
        "d4" => Some(DieShape::D4),
        "d6" => Some(DieShape::D6),
        "d8" => Some(DieShape::D8),
        "d10" => Some(DieShape::D10),
        "d12" => Some(DieShape::D12),
        "d20" => Some(DieShape::D20),
        _ => None,
    }
}
