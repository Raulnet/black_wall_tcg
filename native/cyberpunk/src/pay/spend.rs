//! `Turn\Pay` — le geste que partage chaque coût du tour (11.11.1) : dépenser autant de cartes que le coût, chacune
//! payant 1 €$, prises dans l'ordre de [`Payment::payers`].
//!
//! **Tout ou rien** (11.1.2) : les cartes sont comptées AVANT d'en dépenser une, et un coût qui ne se paie pas en
//! entier est refusé — l'offre l'a déjà refusé (`Payment::shortfall()`), donc l'atteindre est un défaut, jamais un
//! coût payé à moitié. Le PHP lève une `LogicException` ; le Rust rend [`Spent::Short`] avec son message mot pour mot.
//! Une carte dépensée garde sa face (ADR 0689).

use crate::state::{CardInstance, Readiness, SeatState};

use super::{Payment, SellTags};

/// Ce que `spend` ne rend pas comme un paiement.
#[derive(Debug, Clone, PartialEq, Eq)]
pub enum Spent {
    /// Le coût ne se paie pas en entier : la `LogicException` du PHP, son message.
    Short(String),
    /// Le lecteur des cartes n'a pas su décrire une Legend face visible : ce que le PHP lève, son message.
    Unreadable(String),
}

/// `Pay::spend()` sur une copie du siège : le siège avec ses payeurs dépensés, et leurs identités dans l'ordre. Pour
/// qui garde le siège d'avant ; le moteur, qui possède l'état, paie en place ([`pay`]).
pub fn spend<R: SellTags + ?Sized>(
    payment: &Payment<'_, R>,
    seat: &SeatState,
    cost: i64,
    except: Option<&str>,
) -> Result<(SeatState, Vec<String>), Spent> {
    let mut after = seat.clone();
    let spent = pay(payment, &mut after, cost, except)?;

    Ok((after, spent))
}

/// `Pay::spend()` en place : les payeurs du siège dépensés, leurs identités dans l'ordre. **Le verdict précède
/// l'écriture** — un coût refusé laisse le siège tel quel, à la carte près.
pub fn pay<R: SellTags + ?Sized>(
    payment: &Payment<'_, R>,
    seat: &mut SeatState,
    cost: i64,
    except: Option<&str>,
) -> Result<Vec<String>, Spent> {
    let payers = payment.payers(seat, except).map_err(Spent::Unreadable)?;
    // `array_slice($payers, 0, $cost)`, y compris son sens d'une longueur négative (« tout sauf les |cost|
    // derniers ») : aucun appelant ne donne un coût négatif, mais le Rust reproduit le PHP tel qu'il est.
    let count = payers.len() as i64;
    let taken = if cost >= 0 {
        cost.min(count)
    } else {
        (count + cost).max(0)
    } as usize;
    if (taken as i64) < cost {
        return Err(Spent::Short(format!(
            "Seat {} cannot pay {cost} €$ in full (11.1.2): the offer refuses that cost.",
            seat.seat
        )));
    }
    let spent: Vec<String> = payers[..taken].iter().map(|card| card.id.clone()).collect();
    for card in seat.zones.eddies.iter_mut().chain(seat.zones.legends.iter_mut()) {
        spend_if(card, &spent);
    }
    Ok(spent)
}

/// `$card->withReadiness(Readiness::Spent)` pour une carte qui a payé.
fn spend_if(card: &mut CardInstance, spent: &[String]) {
    if spent.contains(&card.id) {
        card.state = Some(Readiness::Spent);
    }
}
