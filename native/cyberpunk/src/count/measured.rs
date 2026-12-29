//! Les quatre mesures d'UN siège, prises pas à pas (`synthesis.md#mesures`) : la Power jouée, les €$ dépensés, la Power adverse
//! vaincue, les Gigs volés. [`super::Counter`] les tient d'une partie entière, [`super::Plays`] de chaque propre tour.

use super::{located, paid_by_answer, paid_by_effect};
use crate::cards::CardBook;
use crate::cards::ast::CardType;
use crate::effect::{ability, targets};
use crate::fact::Fact;
use crate::referee::{Guard, InstructionBody, Revealed, StepTaken};
use crate::request::ActionKind;
use crate::state::{CardInstance, GameState, ZoneKind};
use crate::turn::play_rules;

pub(super) struct Measured {
    seat: i64,
    book: &'static CardBook,
    pub(super) power_played: i64,
    pub(super) eddies_spent: i64,
    pub(super) rival_power_defeated: i64,
    pub(super) gigs_stolen: i64,
}

impl Measured {
    pub(super) fn of(seat: i64) -> Result<Measured, Guard> {
        Ok(Measured {
            seat,
            book: play_rules::book()?,
            power_played: 0,
            eddies_spent: 0,
            rival_power_defeated: 0,
            gigs_stolen: 0,
        })
    }

    /// Ce qui a été mesuré depuis la dernière fois, dans l'ordre des clefs de la synthèse ; le compte repart de zéro.
    pub(super) fn take(&mut self) -> [i64; 4] {
        [
            std::mem::take(&mut self.power_played),
            std::mem::take(&mut self.eddies_spent),
            std::mem::take(&mut self.rival_power_defeated),
            std::mem::take(&mut self.gigs_stolen),
        ]
    }

    pub(super) fn stepped(&mut self, step: &StepTaken) -> Result<(), Guard> {
        match &step.revealed {
            Revealed::Fight { defeated, .. } | Revealed::FightResumed { defeated, .. } => {
                for piece in defeated {
                    self.defeated(&step.state, &piece.card, &piece.gears)?;
                }
            }
            Revealed::Steal { stolen, .. } if step.seat == Some(self.seat) => self.gigs_stolen += stolen.len() as i64,
            Revealed::InstructionResolved { verb, body, .. } => self.resolved(step, verb, body)?,
            _ => {}
        }

        Ok(())
    }

    pub(super) fn answered(&mut self, fact: &Fact, paid: &[String], after: &GameState) -> Result<(), Guard> {
        if fact.seat() != self.seat {
            return Ok(());
        }
        self.eddies_spent += paid_by_answer(self.book, fact, paid, after)?;
        match fact.option() {
            ActionKind::PlayUnit | ActionKind::PlayGear | ActionKind::PlayLegend | ActionKind::GoSolo => {
                self.entered(after, &fact.designates()[..1])
            }
            _ => Ok(()),
        }
    }

    /// Ces cartes viennent d'être jouées par ce siège : leur Power. Un Program, qui n'en a pas, n'est dans aucune
    /// zone tant qu'il se résout (4.14.2).
    fn entered(&mut self, state: &GameState, cards: &[String]) -> Result<(), Guard> {
        for card in cards.iter().filter_map(|id| targets::find_card(state, id)) {
            self.power_played += printed(self.book, card)?;
        }

        Ok(())
    }

    /// Une pièce vaincue du field, avec les Gears partis avec elle (11.6.3) : comptée si c'est une Unit adverse, ou une
    /// Legend, qui en est une au field (4.2.1).
    fn defeated(&mut self, after: &GameState, id: &str, gears: &[String]) -> Result<(), Guard> {
        if located(after, id)?.owner != self.seat {
            self.rival_power_defeated += power_left(self.book, after, id, gears)?.unwrap_or(0);
        }

        Ok(())
    }

    /// Une instruction de l'un des deux sièges, résolue.
    fn resolved(&mut self, step: &StepTaken, verb: &str, body: &InstructionBody) -> Result<(), Guard> {
        let own = step.seat == Some(self.seat);
        if own {
            self.eddies_spent += paid_by_effect(body);
        }
        match body {
            InstructionBody::Defeated { defeated, .. } => {
                // Une Legend vaincue au Legends area n'est pas une Unit (4.2.1).
                for piece in defeated.iter().filter(|piece| piece.from == ZoneKind::Field) {
                    self.defeated(&step.state, &piece.card, &piece.gears)?;
                }
            }
            InstructionBody::Played { cards, .. } if own => self.entered(&step.state, cards)?,
            InstructionBody::Gigs { gigs: Some(gigs), .. } if own && verb == "steal" => {
                self.gigs_stolen += gigs.len() as i64;
            }
            _ => {}
        }

        Ok(())
    }
}

/// La Power imprimée d'une carte (3.17.4) ; une carte qui n'en imprime pas n'ajoute rien.
pub(super) fn printed(book: &CardBook, card: &CardInstance) -> Result<i64, Guard> {
    Ok(ability::card(book, &card.card)?.printed.power.unwrap_or(0))
}

/// Celle d'une pièce partie du field et des Gears partis avec elle (11.6.3), `after` les tenant où ils sont allés ; `None` si la
/// pièce est un Gear seul, qui n'est pas une Unit.
pub(super) fn power_left(
    book: &CardBook,
    after: &GameState,
    id: &str,
    gears: &[String],
) -> Result<Option<i64>, Guard> {
    let piece = located(after, id)?;
    if play_rules::characteristics(&piece.card)?.card_type == CardType::Gear {
        return Ok(None);
    }
    let mut left = printed(book, piece)?;
    for gear in gears {
        left += printed(book, located(after, gear)?)?;
    }

    Ok(Some(left))
}
