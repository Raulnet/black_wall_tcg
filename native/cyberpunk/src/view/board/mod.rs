//! `CyberpunkBoard`, lu par un siège comme `CyberpunkSeatMask::board()` (cyberpunk E12/2.5) — ce que l'écran peint et que
//! l'état n'écrit pas, relu à chaque vue : `{seats, attack}`.
//!
//! | Module | Clefs | PHP |
//! |---|---|---|
//! | ici | un siège, ses comptes, ce qu'il paie, son Street Cred | `CyberpunkBoard` |
//! | [`body`] | `bodies` : la power de chaque Unit et Legend, ce qui la modifie, ce qui lui interdit d'attaquer | `CyberpunkBoard`, `CyberpunkBoardAttack` |
//! | [`attack`] | `attack` : les deux powers, les Gigs choisis, combien sont volés | `CyberpunkBoardAttack` |
//! | [`dice`] | `eddies`, `dice` | `CyberpunkBoardDice` |
//! | [`legends_away`] | `legendsAway`, le badge `goSolo` | `CyberpunkLegendsAway` |
//!
//! <a id="masque"></a>
//! **Le plateau est le même pour les deux sièges, à la source d'un modificateur près** : partie dans une zone que le
//! siège ne voit pas, elle est nommée par sa place et sa `card` est `null`. Son montant, et la power qu'il change,
//! restent servis tels quels. Le PHP renomme ensuite toute chaîne du plateau qui serait l'identité d'une carte cachée ;
//! seul un Gear face cachée équipé à un corps visible peut encore l'être — tout corps et toute Legend partie est face
//! visible dans une zone publique.

pub mod attack;
pub mod body;
pub mod dice;
pub mod legends_away;

use serde::Serialize;

use super::Reading;
use crate::cards::ast::CardType;
use crate::effect::persistent;
use crate::pay::Payment;
use crate::referee::NotPorted;
use crate::state::{CardInstance, SeatState};

#[derive(Serialize)]
pub struct Board<'a> {
    seats: Vec<Seat<'a>>,
    attack: Option<attack::Fought>,
}

#[derive(Serialize)]
#[serde(rename_all = "camelCase")]
struct Seat<'a> {
    seat: i64,
    counts: Counts,
    payable: usize,
    ready_legends: usize,
    gigs: usize,
    /// 5.11.3 : la somme de ses Gigs, `null` sans un Gig, ce qui n'est pas zéro.
    street_cred: Option<i64>,
    bodies: Vec<body::Body<'a>>,
    legends_away: Vec<legends_away::Away<'a>>,
    eddies: dice::Eddies,
    dice: dice::Dice,
}

/// Le nombre de cartes de chaque zone, public quel que soit le lecteur.
#[derive(Serialize)]
struct Counts {
    hand: usize,
    deck: usize,
    field: usize,
    legends: usize,
    eddies: usize,
    trash: usize,
    removed: usize,
}

/// `CyberpunkBoard::of()`.
pub fn of<'a>(reading: &'a Reading) -> Result<Board<'a>, NotPorted> {
    let seats = reading.state().seats.iter();

    Ok(Board {
        seats: seats.map(|held| seat(reading, held)).collect::<Result<_, _>>()?,
        attack: attack::of(reading)?,
    })
}

fn seat<'a>(reading: &'a Reading, seat: &'a SeatState) -> Result<Seat<'a>, NotPorted> {
    let zones = &seat.zones;
    let payment = Payment::new(reading.book());
    let payers = payment.payers(seat, None).map_err(NotPorted::new)?;
    let is_legend = |payer: &&&CardInstance| zones.legends.iter().any(|legend| legend.id == payer.id);

    Ok(Seat {
        seat: seat.seat,
        counts: Counts {
            hand: zones.hand.len(),
            deck: zones.deck.len(),
            field: zones.field.len(),
            legends: zones.legends.len(),
            eddies: zones.eddies.len(),
            trash: zones.trash.len(),
            removed: zones.removed.len(),
        },
        payable: payers.len(),
        ready_legends: payers.iter().filter(is_legend).count(),
        gigs: zones.gig.len(),
        street_cred: (!zones.gig.is_empty()).then(|| zones.gig.iter().map(|die| die.value).sum()),
        bodies: body::of(reading, seat)?,
        legends_away: legends_away::of(reading, seat.seat)?,
        eddies: dice::eddies(seat),
        dice: dice::of(seat),
    })
}

/// Le type imprimé d'une carte.
fn card_type(reading: &Reading, card: &CardInstance) -> Result<CardType, NotPorted> {
    persistent::characteristics(reading.book(), &card.card).map(|read| read.card_type)
}
