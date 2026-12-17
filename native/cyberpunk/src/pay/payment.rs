//! `Request\Turn\Payment` — ce qu'un siège peut payer.
//!
//! **Les €$ payables** (11.11.1) : chaque carte PRÊTE de l'Eddies area, quelle que soit sa face (la carte vendue ce
//! tour paie dès le tour de sa vente, ADR 0689), puis chaque Legend PRÊTE de la Legends area, face cachée, ou face
//! visible avec une Sell Tag (5.7.2, 5.7.2.2, 3.12.2). Un Gear équipé n'en est pas : il est rangé ailleurs.
//!
//! **L'ordre** est celui du kit (`pay()`, ADR 0761) : les Eddies dans l'ordre de leur zone, puis les Legends de gauche
//! à droite. Le siège ne choisit jamais quelle carte paie. `except` est la Legend jouée au terrain, qui ne paie pas
//! pour elle-même (fiche E8/1.5).

use crate::request::ActionVerdict;
use crate::state::{CardInstance, Readiness, SeatState};

use super::SellTags;

/// `Payment` : il tient le lecteur des cartes, comme le PHP tient son `CharacteristicsReader`. `?Sized` permet de lui
/// passer un `&dyn SellTags` aussi bien qu'un `&CardBook`.
pub struct Payment<'a, R: SellTags + ?Sized> {
    cards: &'a R,
}

impl<'a, R: SellTags + ?Sized> Payment<'a, R> {
    pub fn new(cards: &'a R) -> Self {
        Payment { cards }
    }

    /// `payable()` : le nombre de cartes qui paieraient.
    pub fn payable(&self, seat: &SeatState, except: Option<&str>) -> Result<i64, String> {
        Ok(self.payers(seat, except)?.len() as i64)
    }

    /// `payers()` : les cartes qui paient, dans l'ordre où elles sont dépensées. La Sell Tag n'est lue que pour une
    /// Legend face visible — le `||` du PHP court-circuite, et une carte face cachée n'est jamais décrite.
    pub fn payers<'s>(&self, seat: &'s SeatState, except: Option<&str>) -> Result<Vec<&'s CardInstance>, String> {
        let ready = |card: &CardInstance| card.state == Some(Readiness::Ready);
        let mut payers: Vec<&CardInstance> = seat.zones.eddies.iter().filter(|card| ready(card)).collect();
        for card in &seat.zones.legends {
            if !ready(card) || except == Some(card.id.as_str()) {
                continue;
            }
            if !card.face_up || self.cards.sell_tag(&card.card)? {
                payers.push(card);
            }
        }
        Ok(payers)
    }

    /// `shortfall()` (11.1.2) : `None` quand le siège paie `cost` en entier, sinon le refus qui dit ce qui manque —
    /// le message du PHP mot pour mot (kit B9).
    pub fn shortfall(
        &self,
        seat: &SeatState,
        cost: i64,
        what: &str,
        except: Option<&str>,
    ) -> Result<Option<ActionVerdict>, String> {
        let payable = self.payable(seat, except)?;
        if payable >= cost {
            return Ok(None);
        }
        Ok(Some(ActionVerdict::refuse(
            "11.1.2",
            format!(
                "Missing {} €$: {what} costs {cost}, seat {} has {payable} €$ payable. A cost is paid in full.",
                cost - payable,
                seat.seat
            ),
        )))
    }
}
