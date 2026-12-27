//! Ce qu'une partie laisse aux combos (cyberpunk E15/3.3, `document/engine/combos.md`) : pour chaque siège et chacun de ses
//! propres tours, ses coups dans l'ordre, ses quatre mesures et son relevé de values. **Aucune combo n'est comptée ici** : la
//! campagne les lit de ces tours, une fois toutes les parties jouées ([`crate::campaign`]).
//!
//! <a id="un-coup"></a>
//! **Un coup** est une carte jouée, une Legend appelée ou la carte d'une ligne activée, par son siège, pendant son propre tour
//! (`combos.md#action`). Il prend sa place quand sa réponse est jouée ; une carte qu'un effet fait jouer ou appeler, quand son
//! instruction est résolue, donc après sa source.
//!
//! <a id="un-tour"></a>
//! **Un tour existe si sa Main Phase s'est ouverte** (8.8) : une partie finie avant n'en laisse rien. Finie pendant, elle le
//! coupe : [`Values::cut`] le relève à cet instant, hors de la partie `values`.

use std::collections::HashMap;
use std::sync::LazyLock;

use super::measured::Measured;
use super::{ValueCount, ValueTurn, Values, Watch};
use crate::cards::CardBook;
use crate::effect::targets;
use crate::fact::Fact;
use crate::policy::PolicyAnswer;
use crate::referee::{Guard, ImposedStep, InstructionBody, Revealed, StepTaken};
use crate::request::{ActionKind, Offer};
use crate::state::GameState;
use crate::turn::TurnStep;

/// Les clefs de toutes les cartes, par octets : la place d'une carte y est son numéro dans une suite, dont l'ordre est donc
/// celui des lignes de la synthèse.
static CATALOGUE: LazyLock<Vec<&'static str>> = LazyLock::new(|| {
    let cards = CardBook::shared().map(CardBook::cards).unwrap_or_default();
    let mut slugs: Vec<&str> = cards.iter().map(|card| card.printed.slug.as_str()).collect();
    slugs.sort_unstable();

    slugs
});

pub(crate) fn catalogue() -> &'static [&'static str] {
    &CATALOGUE
}

/// Les propres tours d'un siège, le premier d'abord.
pub(crate) type SeatPlays = Vec<OwnTurn>;

#[derive(Debug, Clone, PartialEq, Eq)]
pub(crate) struct OwnTurn {
    /// Le relevé de CE siège à la fin de ce tour.
    pub(crate) reading: ValueTurn,
    /// Power jouée, €$ dépensés, Power adverse vaincue, Gigs volés, de son début au début du tour adverse.
    pub(crate) measures: [i64; 4],
    /// [Ses coups](self#un-coup), dans l'ordre, chacun par sa place dans [`catalogue`].
    pub(crate) cards: Vec<u16>,
}

/// L'observateur d'une partie en cours. Il tient les [`Values`], dont il lit chaque fin de tour.
pub(crate) struct Plays {
    values: Values,
    /// La carte de chaque identité : un Program qui se résout n'est dans aucune zone (4.14.2).
    pub(super) cards: HashMap<String, u16>,
    seats: [Seat; 2],
    /// La Main Phase du tour en cours s'est ouverte ([pourquoi](self#un-tour)).
    open: bool,
}

struct Seat {
    measured: Measured,
    /// Les coups du propre tour en cours.
    playing: Vec<u16>,
    turns: SeatPlays,
}

impl Plays {
    pub(crate) fn of(origin: &GameState) -> Result<Plays, Guard> {
        let mut cards = HashMap::new();
        for card in origin.seats.iter().flat_map(targets::all_cards) {
            let slug = card.card.slug();
            let number = CATALOGUE
                .binary_search(&slug)
                .ok()
                .and_then(|at| u16::try_from(at).ok());
            let number =
                number.ok_or_else(|| Guard::invalid("unknown_card", format!("{slug} n'est pas au corpus")))?;
            cards.insert(card.id.clone(), number);
        }
        let seat = |seat| {
            Ok::<_, Guard>(Seat {
                measured: Measured::of(seat)?,
                playing: Vec::new(),
                turns: Vec::new(),
            })
        };

        Ok(Plays {
            values: Values::of(origin)?,
            cards,
            seats: [seat(0)?, seat(1)?],
            open: false,
        })
    }

    /// Les tours des deux sièges d'une partie finie, par numéro de siège, et ses values vues du siège `deck`.
    pub(crate) fn settled(mut self, end: &GameState, deck: i64) -> Result<([SeatPlays; 2], ValueCount), Guard> {
        if let Some(active) = end.active_seat.filter(|_| self.open) {
            let seat = usize::from(active == 1);
            let reading = self.values.cut(end, seat)?;
            self.seats[seat].ends(reading);
        }
        let turns = self.seats.map(|seat| seat.turns);

        Ok((turns, self.values.settled(end, deck)?))
    }

    /// Ces cartes viennent d'être jouées, appelées ou activées par `seat` : des coups si c'est son tour.
    fn plays<'a>(
        &mut self,
        state: &GameState,
        seat: i64,
        cards: impl IntoIterator<Item = &'a String>,
    ) -> Result<(), Guard> {
        if state.active_seat != Some(seat) {
            return Ok(());
        }
        let playing = &mut self.seats[usize::from(seat == 1)].playing;
        for id in cards {
            let number = self.cards.get(id);
            playing.push(*number.ok_or_else(|| Guard::invalid("unknown_card", format!("{id} n'est d'aucun deck")))?);
        }

        Ok(())
    }

    /// Le tour qui finit a son relevé ; ce que l'autre siège y a mesuré n'est d'aucun de ses tours.
    fn turn_ended(&mut self, state: &GameState) -> Result<(), Guard> {
        let Some(active) = state.active_seat else {
            return Ok(());
        };
        let ended = usize::from(active == 0);
        let rows = &self.values.seats[ended].values.own_turn_end;
        let (_, &reading) = rows
            .last_key_value()
            .ok_or_else(|| Guard::invalid("unread_turn", "un tour fini sans relevé"))?;
        self.seats[ended].ends(reading);
        self.seats[1 - ended].measured.take();
        self.open = false;

        Ok(())
    }
}

impl Seat {
    fn ends(&mut self, reading: ValueTurn) {
        self.turns.push(OwnTurn {
            reading,
            measures: self.measured.take(),
            cards: std::mem::take(&mut self.playing),
        });
    }
}

impl Watch for Plays {
    fn stepped(&mut self, step: &StepTaken) -> Result<(), Guard> {
        self.values.stepped(step)?;
        for seat in &mut self.seats {
            seat.measured.stepped(step)?;
        }
        if let (Revealed::InstructionResolved { body, .. }, Some(seat)) = (&step.revealed, step.seat) {
            match body {
                InstructionBody::Played { cards, .. } => self.plays(&step.state, seat, cards)?,
                InstructionBody::Called { card, .. } => self.plays(&step.state, seat, [card])?,
                _ => {}
            }
        }
        match step.step {
            ImposedStep::Turn(TurnStep::OpenMainPhase) => self.open = true,
            ImposedStep::Turn(TurnStep::BeginTurn) => self.turn_ended(&step.state)?,
            _ => {}
        }

        Ok(())
    }

    fn choosing(&mut self, state: &GameState, offer: &Offer, answer: &PolicyAnswer) -> Result<(), Guard> {
        self.values.choosing(state, offer, answer)
    }

    fn answered(&mut self, fact: &Fact, paid: &[String], after: &GameState) -> Result<(), Guard> {
        use ActionKind::*;
        self.values.answered(fact, paid, after)?;
        for seat in &mut self.seats {
            seat.measured.answered(fact, paid, after)?;
        }
        match fact.option() {
            PlayUnit | PlayGear | PlayProgram | PlayLegend | GoSolo | CallLegend | Activate => {
                self.plays(after, fact.seat(), fact.designates().first())
            }
            _ => Ok(()),
        }
    }
}
