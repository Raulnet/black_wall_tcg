//! Une ligne du corpus des paiements : son entrée, et ce que le moteur en calcule — écrite par `state-export`, relue et
//! recalculée par `pay-corpus`.

use engine_cyberpunk::cards::CardBook;
use engine_cyberpunk::pay::{Payment, Spent, spend};
use engine_cyberpunk::state::{SeatState, to_php_json};
use serde::{Deserialize, Serialize};

/// L'entrée d'une ligne : les champs que le Rust relit. Le reste de la ligne est ce qu'il doit recalculer.
#[derive(Deserialize)]
pub struct Input {
    pub caller: String,
    pub seat: SeatState,
    pub cost: i64,
    pub except: Option<String>,
    pub what: String,
}

/// Une ligne telle que le PHP l'écrit, ses clefs dans l'ordre de `NativePayments::line()`.
#[derive(Serialize)]
struct Line<'a> {
    caller: &'a str,
    seat: &'a SeatState,
    cost: i64,
    except: Option<&'a str>,
    what: &'a str,
    after: SeatState,
    paid: Vec<String>,
    payable: i64,
    refusal: Refusal,
    raised: Option<String>,
}

#[derive(Serialize)]
struct Refusal {
    rule: Option<String>,
    reason: Option<String>,
}

/// La ligne d'un paiement et les cartes qu'il dépense ; `Err` quand il ne se paie pas.
pub fn line(book: &CardBook, input: &Input) -> Result<(String, Vec<String>), String> {
    let payment = Payment::new(book);
    let except = input.except.as_deref();
    let (after, paid) = spend(&payment, &input.seat, input.cost, except).map_err(|spent| format!("{spent:?}"))?;
    let payable = payment.payable(&input.seat, except)?;
    if payment
        .shortfall(&input.seat, input.cost, &input.what, except)?
        .is_some()
    {
        return Err("le coût payé est refusé par shortfall()".to_owned());
    }
    let refusal = payment.shortfall(&input.seat, payable + 1, &input.what, except)?;
    let raised = match spend(&payment, &input.seat, payable + 1, except) {
        Ok(_) => None,
        Err(Spent::Short(message)) => Some(message),
        Err(Spent::Unreadable(message)) => return Err(message),
    };
    let spent = paid.clone();
    let line = Line {
        caller: &input.caller,
        seat: &input.seat,
        cost: input.cost,
        except,
        what: &input.what,
        after,
        paid,
        payable,
        refusal: Refusal {
            rule: refusal.as_ref().and_then(|verdict| verdict.rule().map(str::to_owned)),
            reason: refusal.as_ref().and_then(|verdict| verdict.reason().map(str::to_owned)),
        },
        raised,
    };
    Ok((to_php_json(&line), spent))
}
