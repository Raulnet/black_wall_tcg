//! Ce qu'une partie laisse aux combos (cyberpunk E15/3.3, `document/engine/combos.md`) : pour chaque siège et chacun de ses
//! propres tours, ses plays dans l'ordre, ses quatre mesures et son relevé de values ; et les [liens](super::links) de ses cartes.
//! **Aucune chaîne n'est comptée ici** : la campagne les lit de ces tours, une fois toutes les parties jouées ([`crate::campaign`]).
//!
//! <a id="un-play"></a>
//! **Un play** est une carte jouée, une Legend appelée ou la carte d'une ligne activée, par son siège, à quelque tour que ce soit
//! (`combos.md#action`). Celui du tour adverse se range au propre tour suivant, avant les siens (ADR 0939). Il prend
//! sa place quand sa réponse est jouée ; une carte qu'un effet fait jouer ou appeler, quand son instruction est résolue, donc après
//! sa source.
//!
//! <a id="un-tour"></a>
//! **Un tour existe si sa Main Phase s'est ouverte** (8.8) : une partie finie avant n'en laisse rien. Finie pendant, elle le
//! coupe : [`Values::cut`] le relève à cet instant, hors de la partie `values`. Finie pendant le tour adverse, ce qu'un siège y a joué
//! n'a pas de propre tour où se ranger : ce n'est d'aucune chaîne.

use std::collections::HashMap;
use std::sync::LazyLock;

use serde::Serialize;

use super::counters::{Act, Counters, SeatActs, Stance, Target};
use super::links::{Form, Links, SeatLinks};
use super::measured::Measured;
use super::{Lost, ValueCount, ValueTurn, Values, Watch};
use crate::cards::CardBook;
use crate::effect::targets;
use crate::fact::Fact;
use crate::policy::PolicyAnswer;
use crate::referee::{Guard, ImposedStep, InstructionBody, Revealed, StepTaken};
use crate::request::{ActionKind, Offer};
use crate::state::{GameState, to_php_json};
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

/// Ce qu'un siège a joué.
#[derive(Debug, Clone, Default, PartialEq, Eq)]
pub(crate) struct SeatPlays {
    /// Ses propres tours, le premier d'abord.
    pub(crate) turns: Vec<OwnTurn>,
    /// La partie a fini pendant le dernier : il est [coupé](self#un-tour).
    pub(crate) cut: bool,
    /// Ce que ses cartes se sont fait, chacune par le rang de son play dans tous ces tours mis bout à bout.
    pub(crate) links: SeatLinks,
    /// Ce qu'elles ont pris à l'adversaire ; vide quand personne ne le demande.
    pub(crate) acts: SeatActs,
}

#[derive(Debug, Clone, PartialEq, Eq)]
pub(crate) struct OwnTurn {
    /// Le relevé de CE siège à la fin de ce tour.
    pub(crate) reading: ValueTurn,
    /// Power jouée, €$ dépensés, Power adverse vaincue, Gigs volés, de son début au début du tour adverse.
    pub(crate) measures: [i64; 4],
    /// [Ses plays](self#un-play), dans l'ordre, chacun par sa place dans [`catalogue`].
    pub(crate) cards: Vec<u16>,
    /// Combien des premiers ont été joués pendant le tour adverse d'avant : c'est là que se situe un DRIFT qui y commence.
    pub(crate) ahead: usize,
}

/// L'observateur d'une partie en cours. Il tient les [`Values`], dont il lit chaque fin de tour.
pub(crate) struct Plays {
    values: Values,
    /// La carte de chaque identité : un Program qui se résout n'est dans aucune zone (4.14.2).
    pub(super) cards: HashMap<String, u16>,
    seats: [Seat; 2],
    links: Links,
    counters: Option<Counters>,
    /// La Main Phase du tour en cours s'est ouverte ([pourquoi](self#un-tour)).
    pub(super) open: bool,
    /// Le tour que la dernière entrée a fini ou coupé, pour [la trace](Watch::noted).
    ended: Option<NotedTurn>,
}

struct Seat {
    measured: Measured,
    /// Les plays du propre tour en cours, ou du prochain : ceux du tour adverse qui le précède y sont déjà.
    playing: Vec<u16>,
    /// Combien l'ont été pendant le tour adverse.
    ahead: usize,
    turns: Vec<OwnTurn>,
}

impl Plays {
    /// `counters` : relever aussi [les actes](super::counters), qui coûtent quelques lectures de plus par pas.
    pub(crate) fn of(origin: &GameState, counters: bool) -> Result<Plays, Guard> {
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
                ahead: 0,
                turns: Vec::new(),
            })
        };

        Ok(Plays {
            values: Values::of(origin)?,
            cards,
            seats: [seat(0)?, seat(1)?],
            links: Links::new()?,
            counters: counters.then(Counters::new).transpose()?,
            open: false,
            ended: None,
        })
    }

    /// Les tours des deux sièges d'une partie finie, par numéro de siège, et ses values vues du siège `deck`.
    pub(crate) fn settled(mut self, end: &GameState, deck: i64) -> Result<([SeatPlays; 2], ValueCount), Guard> {
        let cut = end
            .active_seat
            .filter(|_| self.open)
            .map(|active| usize::from(active == 1));
        if let Some(seat) = cut {
            let reading = self.values.cut(end, seat)?;
            self.seats[seat].ends(reading);
        }
        let acts = match self.counters {
            Some(counters) => {
                let turns = [0, 1].map(|seat| (self.seats[seat].turns.len(), cut == Some(seat)));
                let [zero, one] = [0, 1].map(|seat: usize| self.seats[seat].cards());
                counters.settled(&self.links, turns, [&zero, &one])
            }
            None => Default::default(),
        };
        let [zero, one] = self.seats.map(|seat| seat.turns);
        let links = self
            .links
            .settled([&zero, &one].map(|turns| turns.iter().map(|turn| turn.cards.len()).sum()));
        let ([zeros, ones], [zero_acts, one_acts]) = (links, acts);
        let plays =
            [(0, zero, zeros, zero_acts), (1, one, ones, one_acts)].map(|(seat, turns, links, acts)| SeatPlays {
                turns,
                cut: cut == Some(seat),
                links,
                acts,
            });

        Ok((plays, self.values.settled(end, deck)?))
    }

    /// Ces cartes viennent d'être jouées, appelées ou activées par `seat`.
    fn plays<'a>(
        &mut self,
        state: &GameState,
        seat: i64,
        cards: impl IntoIterator<Item = &'a String>,
    ) -> Result<(), Guard> {
        let of = &mut self.seats[usize::from(seat == 1)];
        for id in cards {
            let number = self.cards.get(id);
            of.playing
                .push(*number.ok_or_else(|| Guard::invalid("unknown_card", format!("{id} n'est d'aucun deck")))?);
            of.ahead += usize::from(state.active_seat != Some(seat));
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
        self.links.turn_ended(ended);
        self.open = false;
        self.ended = Some(NotedTurn::of(ended, self.seats[ended].turns.len(), &reading));

        Ok(())
    }

    /// La partie vient de finir pendant un tour ouvert : il ne laissera pas d'autre entrée.
    fn cut(&mut self, state: &GameState) -> Result<(), Guard> {
        self.ended = None;
        if let (Some(_), Some(active), true) = (&state.result, state.active_seat, self.open) {
            let seat = usize::from(active == 1);
            let reading = self.values.cut(state, seat)?;
            self.ended = Some(NotedTurn::of(seat, self.seats[seat].turns.len() + 1, &reading));
        }

        Ok(())
    }
}

/// Un play, dit dans la trace ; `rival` : fait pendant le tour adverse, rangé au tour `turn` qui le suit.
#[derive(Serialize)]
struct Named {
    play: u16,
    turn: usize,
    card: &'static str,
    #[serde(skip_serializing_if = "std::ops::Not::not")]
    rival: bool,
}

/// Un lien à côté du fait qui le fonde ([`Watch::noted`]) ; `late` : fait après le tour de la seconde carte, aucune chaîne ne le lit.
#[derive(Serialize)]
struct NotedLink {
    seat: usize,
    form: Form,
    from: Named,
    to: Named,
    late: bool,
}

/// Une carte qu'un effet vient de mettre en main.
#[derive(Serialize)]
struct NotedBrought {
    seat: usize,
    card: &'static str,
    by: Named,
    with: Option<Named>,
}

/// Un acte à côté du fait qui le fonde ; `late` : hors de la fenêtre de sa carte, il n'est pas compté.
#[derive(Serialize)]
struct NotedAct {
    seat: i64,
    form: Stance,
    by: Named,
    /// Le propre tour du siège où il se range, si ce tour a lieu.
    turn: u16,
    reduced: Vec<NotedAmount>,
    /// Les Units retirées ou retenues, et ce qu'elles pouvaient voler ; ni l'un ni l'autre, la clef n'est pas écrite.
    #[serde(skip_serializing_if = "Lost::is_none")]
    lost: Lost,
    /// Les cartes adverses qui viennent de quitter le jeu : si l'une casse une chaîne ne se sait qu'à la fin.
    #[serde(skip_serializing_if = "Vec::is_empty")]
    removed: Vec<Named>,
    /// Un combat qu'aucun blocage n'a ouvert : compté s'il casse une chaîne, et seulement alors.
    #[serde(skip_serializing_if = "std::ops::Not::not")]
    ordinary: bool,
    #[serde(skip_serializing_if = "std::ops::Not::not")]
    rival: bool,
    late: bool,
}

/// Ce qu'un siège avait au field pour attaquer pendant son tour qui vient de finir, ou que la partie vient de couper.
#[derive(Serialize)]
#[serde(rename_all = "camelCase")]
struct NotedTurn {
    seat: usize,
    turn: usize,
    attack_power: i64,
    attack_units: i64,
    possible_steals: i64,
}

#[derive(Serialize)]
struct NotedAmount {
    target: Target,
    amount: u16,
}

impl NotedTurn {
    fn of(seat: usize, turn: usize, reading: &ValueTurn) -> NotedTurn {
        let field = reading.field.unwrap_or_default();

        NotedTurn {
            seat,
            turn,
            attack_power: reading.attack_power.sum,
            attack_units: field.attack_units.sum,
            possible_steals: field.possible_steals.sum,
        }
    }
}

impl Plays {
    fn noted_act(&self, act: &Act) -> NotedAct {
        let seat = usize::from(act.seat == 1);
        let amounts = Target::ALL.into_iter().zip(act.reduced);
        let amounts = amounts.filter(|&(_, amount)| amount > 0);

        NotedAct {
            seat: act.seat,
            form: act.stance,
            by: self.named(seat, act.play),
            turn: act.turn,
            reduced: amounts.map(|(target, amount)| NotedAmount { target, amount }).collect(),
            lost: act.lost,
            removed: act.removed.iter().map(|&play| self.named(1 - seat, play)).collect(),
            ordinary: act.ordinary,
            rival: act.rival,
            late: act.late(),
        }
    }

    /// Le play de ce rang, qui est au plus celui qui vient d'être joué.
    fn named(&self, seat: usize, play: u16) -> Named {
        let Seat {
            playing, ahead, turns, ..
        } = &self.seats[seat];
        let turns = turns.iter().map(|turn| (&turn.cards, turn.ahead));
        let mut plays = turns
            .chain([(playing, *ahead)])
            .zip(1..)
            .flat_map(|((cards, ahead), turn)| {
                let cards = cards.iter().enumerate();
                cards.map(move |(at, &card)| (turn, card, at < ahead))
            });
        let (turn, card, rival) = plays.nth(usize::from(play)).expect("un lien nomme deux cartes jouées");

        Named {
            play,
            turn,
            card: catalogue()[usize::from(card)],
            rival,
        }
    }
}

impl Seat {
    /// La carte de chacun de ses plays, ceux qui n'ont pas de tour compris.
    fn cards(&self) -> Vec<u16> {
        let turns = self.turns.iter().flat_map(|turn| &turn.cards);

        turns.chain(&self.playing).copied().collect()
    }

    fn ends(&mut self, reading: ValueTurn) {
        self.turns.push(OwnTurn {
            reading,
            measures: self.measured.take(),
            cards: std::mem::take(&mut self.playing),
            ahead: std::mem::take(&mut self.ahead),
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
        if let Some(counters) = &mut self.counters {
            counters.stepped(&self.links, step)?;
        }
        self.links.stepped(step)?;
        self.cut(&step.state)?;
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
        if let Some(counters) = &mut self.counters {
            counters.answered(&self.links, fact, after)?;
        }
        self.links.answered(fact, after)?;
        self.cut(after)?;
        match fact.option() {
            PlayUnit | PlayGear | PlayProgram | PlayLegend | GoSolo | CallLegend | Activate | ReactCallLegend
            | ReactPlayProgram | ReactActivate => self.plays(after, fact.seat(), fact.designates().first()),
            _ => Ok(()),
        }
    }

    fn noted(&self) -> Option<String> {
        let mut links = Vec::new();
        let mut brought = Vec::new();
        for seat in [0, 1] {
            let (founded, taken) = self.links.last(seat);
            links.extend(founded.into_iter().map(|link| NotedLink {
                seat,
                form: link.form,
                from: self.named(seat, link.from),
                to: self.named(seat, link.to),
                late: self.named(seat, link.from.max(link.to)).turn < usize::from(link.turn),
            }));
            brought.extend(taken.into_iter().map(|(card, by, with)| NotedBrought {
                seat,
                card: catalogue()[usize::from(self.cards[card])],
                by: self.named(seat, by),
                with: with.map(|with| self.named(seat, with)),
            }));
        }
        let last = self.counters.iter().flat_map(|counters| counters.last(&self.links));
        let counters: Vec<NotedAct> = last.map(|act| self.noted_act(act)).collect();
        let written = [
            (!links.is_empty()).then(|| format!("\"links\":{}", to_php_json(&links))),
            (!brought.is_empty()).then(|| format!("\"brought\":{}", to_php_json(&brought))),
            (!counters.is_empty()).then(|| format!("\"counters\":{}", to_php_json(&counters))),
            self.ended
                .as_ref()
                .map(|turn| format!("\"turnEnd\":{}", to_php_json(turn))),
        ];

        written
            .into_iter()
            .flatten()
            .reduce(|one, other| format!("{one},{other}"))
    }
}
