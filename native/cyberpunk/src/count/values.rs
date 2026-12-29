//! Les values d'UNE partie (cyberpunk E16/2.1, ADR 0910) : ce que chaque siège possède à la fin de chaque tour, la partie
//! `values` de `document/engine/synthesis.md`. Ce que chaque relevé veut dire est dans `document/values/README.md`.
//!
//! <a id="le-moment"></a>
//! **Un tour est fini quand le suivant commence.** Le relevé se prend sur l'état que laisse `begin_turn` (8.18), qui ne
//! touche ni aux zones ni aux cartes : les effets de fin de tour y sont résolus (8.16.1), les €$ redressés compris. Une
//! partie gagnée avant ce pas, même à l'ouverture de l'overtime (8.17), ne laisse rien pour son dernier tour.
//!
//! <a id="a-pu-attaquer"></a>
//! **« Peut attaquer » se demande au moteur** ([`attack_rules::able`]), à chaque demande de la Main Phase : une Unit
//! compte dès que rien ne l'en empêche, qu'il y ait ou non quelque chose à attaquer (ADR 0910, point 15). Lag,
//! {Adrenaline}, {Go Solo}, permissions et interdictions sont jugés là-bas, jamais ici. On n'attaque que depuis cette
//! demande (9.2) : aucune occasion n'échappe au relevé.
//!
//! <a id="sa-power"></a>
//! **Sa Power est celle avec laquelle elle attaque ou attaquerait** ([`power::summed`]) : les bonus « while attacking »
//! y sont, qu'elle attaque ou non (ADR 0910, point 17). C'est celle d'avant la fin des effets « this turn » (8.16.2), ou
//! la dernière vue sur le field si l'Unit l'a quitté avant. Elle est donc relue après chaque pas et chaque réponse, tant
//! que l'Unit est là. Une Unit compte une fois, quel que soit le nombre de ses attaques.
//!
//! <a id="le-bonus-declenche"></a>
//! **Un bonus que son {Attack} lui donne suit sa condition DU MOMENT** ([`power::summed`]), relue à chaque lecture, que
//! l'Unit ait attaqué ou non (ADR 0910, points 19 et 20) : il vient quand elle est remplie, part quand elle ne l'est plus.
//! **La value s'écarte ici de la Power du jeu**, où un bonus reçu dure « this turn » (FAQ A104) ; le moteur ne joue pas
//! avec elle.

use std::collections::BTreeMap;

use serde::{Serialize, Serializer};

use super::{Fielded, Watch, add_rows, paid_by_answer, paid_by_effect};
use crate::cards::CardBook;
use crate::effect::persistent::Question;
use crate::fact::Fact;
use crate::pay::Payment;
use crate::policy::PolicyAnswer;
use crate::referee::{Guard, ImposedStep, Revealed, StepTaken};
use crate::request::Offer;
use crate::state::{GameState, RequestKind, SeatState};
use crate::turn::{TurnStep, attack_rules, play_rules, power};

/// `opponents[].values[]`, sans sa variante.
#[derive(Debug, Clone, Default, PartialEq, Eq, Serialize)]
pub struct ValueCount {
    pub games: i64,
    pub deck: SeatValues,
    pub opponent: SeatValues,
}

/// Les relevés d'un siège, rangés sous le tour de CE joueur.
#[derive(Debug, Clone, Default, PartialEq, Eq, Serialize)]
#[serde(rename_all = "camelCase")]
pub struct SeatValues {
    #[serde(serialize_with = "turns")]
    pub own_turn_end: BTreeMap<i64, ValueTurn>,
    #[serde(serialize_with = "turns")]
    pub rival_turn_end: BTreeMap<i64, ValueTurn>,
}

/// Une ligne de tour, sans son numéro, dans l'ordre des clefs du schéma.
#[derive(Debug, Clone, Copy, Default, PartialEq, Eq, Serialize)]
#[serde(rename_all = "camelCase")]
pub struct ValueTurn {
    pub games: i64,
    pub eddies: Reading,
    pub cards_received: Reading,
    pub hand_size: Reading,
    pub attack_power: Reading,
    /// Toujours relevé, écrit si la campagne le demande ([`ValueCount::without_field`]).
    #[serde(flatten)]
    pub field: Option<Fielded>,
    pub gigs: Reading,
    pub gigs_in_play: Reading,
}

/// Un entier par partie : la somme, et celle des carrés, chacun fait dans sa partie.
#[derive(Debug, Clone, Copy, Default, PartialEq, Eq, Serialize)]
pub struct Reading {
    pub sum: i64,
    pub squares: i64,
}

impl ValueCount {
    /// Ajoute d'autres parties de la même variante à la même position, chaque ligne de tour à celle du même tour. Le résultat
    /// ne dépend ni de l'ordre des additions, ni de leur regroupement.
    pub fn add(&mut self, other: ValueCount) {
        self.games += other.games;
        self.deck.add(other.deck);
        self.opponent.add(other.opponent);
    }

    /// Les mêmes, sans [les deux relevés du field](Fielded) : leurs clefs ne sont pas écrites.
    pub(crate) fn without_field(mut self) -> ValueCount {
        for seat in [&mut self.deck, &mut self.opponent] {
            let rows = seat.own_turn_end.values_mut().chain(seat.rival_turn_end.values_mut());
            rows.for_each(|row| row.field = None);
        }

        self
    }
}

impl SeatValues {
    fn add(&mut self, other: SeatValues) {
        add_rows(&mut self.own_turn_end, other.own_turn_end, ValueTurn::add);
        add_rows(&mut self.rival_turn_end, other.rival_turn_end, ValueTurn::add);
    }
}

impl ValueTurn {
    fn add(&mut self, other: ValueTurn) {
        self.games += other.games;
        self.eddies.add(other.eddies);
        self.cards_received.add(other.cards_received);
        self.hand_size.add(other.hand_size);
        self.attack_power.add(other.attack_power);
        if let Some(field) = other.field {
            self.field.get_or_insert_default().add(field);
        }
        self.gigs.add(other.gigs);
        self.gigs_in_play.add(other.gigs_in_play);
    }
}

impl Reading {
    /// Le relevé d'UNE partie : c'est ici, et jamais sur une somme, que le carré se fait.
    pub(super) fn of(value: i64) -> Reading {
        Reading {
            sum: value,
            squares: value * value,
        }
    }

    pub(super) fn add(&mut self, other: Reading) {
        self.sum += other.sum;
        self.squares += other.squares;
    }
}

/// Le relevé d'une partie en cours, des deux sièges à la fois.
pub(crate) struct Values {
    book: &'static CardBook,
    pub(super) seats: [Held; 2],
    /// Les Units du joueur du tour qui ont pu attaquer depuis qu'il a commencé.
    attackers: Vec<Attacker>,
}

/// Ce que l'état d'une fin de tour ne dit plus d'un siège.
#[derive(Default)]
pub(super) struct Held {
    /// Les identités de sa main, telle que vue en dernier.
    hand: Vec<String>,
    received: i64,
    /// Les €$ payés depuis le début du tour de la partie.
    paid: i64,
    pub(super) values: SeatValues,
}

struct Attacker {
    id: String,
    power: i64,
    /// Sa Power peut encore bouger : elle est sur le field, et les effets « this turn » durent encore.
    live: bool,
}

impl Values {
    /// Le relevé d'une partie qui part de cet état ; sa main, s'il en a déjà une, est reçue.
    pub(crate) fn of(origin: &GameState) -> Result<Values, Guard> {
        let mut values = Values {
            book: play_rules::book()?,
            seats: Default::default(),
            attackers: Vec::new(),
        };
        values.hands(origin);

        Ok(values)
    }

    /// Les values d'une partie finie, vues du siège `deck`.
    pub(crate) fn settled(self, end: &GameState, deck: i64) -> Result<ValueCount, Guard> {
        if end.result.is_none() {
            return Err(Guard::invalid("unfinished_game", "les values d'une partie sans fin"));
        }
        let [zero, one] = self.seats.map(|held| held.values);
        let (deck, opponent) = if deck == 0 { (zero, one) } else { (one, zero) };

        Ok(ValueCount {
            games: 1,
            deck,
            opponent,
        })
    }

    /// Le relevé du joueur dont la partie a coupé le tour ([`super::Plays`]), pris à la fin de la partie. **Il n'entre pas dans
    /// `values`**, dont un tour coupé [ne laisse rien](self#le-moment).
    pub(super) fn cut(&self, end: &GameState, seat: usize) -> Result<ValueTurn, Guard> {
        let (held, state) = (&self.seats[seat], &end.seats[seat]);

        Ok(ValueTurn {
            games: 1,
            eddies: Reading::of(held.paid + payable(self.book, state)?),
            cards_received: Reading::of(held.received),
            hand_size: Reading::of(state.zones.hand.len() as i64),
            attack_power: Reading::of(self.attackers.iter().map(|attacker| attacker.power).sum()),
            field: Some(Fielded::of(self.attackers.iter().map(|attacker| attacker.power))),
            gigs: Reading::of(state.zones.gig.len() as i64),
            gigs_in_play: Reading::of(gigs_in_play(end)),
        })
    }

    /// Les cartes arrivées dans chaque main depuis la dernière lecture. Avant le premier tour, la main EST ce qui a été reçu :
    /// le mulligan la remplace, il n'ajoute rien (7.9.3).
    fn hands(&mut self, state: &GameState) {
        for (held, seat) in self.seats.iter_mut().zip(&state.seats) {
            let hand = &seat.zones.hand;
            if hand.iter().map(|card| &card.id).eq(&held.hand) {
                continue;
            }
            held.received = if state.turn == 0 {
                hand.len() as i64
            } else {
                held.received + hand.iter().filter(|card| !held.hand.contains(&card.id)).count() as i64
            };
            held.hand = hand.iter().map(|card| card.id.clone()).collect();
        }
    }

    /// La Power de chaque attaquant encore sur le field ; celui qui l'a quitté garde la dernière.
    fn powers(&mut self, state: &GameState) -> Result<(), Guard> {
        let Some(active) = state.active_seat else {
            return Ok(());
        };
        let field = &state.seats[usize::from(active == 1)].zones.field;
        let question = Question::of(state, self.book);
        for attacker in self.attackers.iter_mut().filter(|attacker| attacker.live) {
            attacker.live = field.iter().any(|card| card.id == attacker.id);
            if attacker.live {
                attacker.power = power::summed(&question, &attacker.id)?;
            }
        }

        Ok(())
    }

    fn pays(&mut self, seat: i64, eddies: i64) {
        self.seats[usize::from(seat == 1)].paid += eddies;
    }

    /// Un tour vient de finir ([quand](self#le-moment)) : les deux sièges relevés, et le tour suivant part de zéro.
    fn turn_ended(&mut self, state: &GameState) -> Result<(), Guard> {
        let ended = state.turn - 1;
        let in_play = gigs_in_play(state);
        let attackers = self.attackers.iter().map(|attacker| attacker.power);
        let (attack_power, field) = (attackers.clone().sum(), Fielded::of(attackers));
        self.attackers.clear();
        for (held, seat) in self.seats.iter_mut().zip(&state.seats) {
            let payable = payable(self.book, seat)?;
            let own = state.active_seat != Some(seat.seat);
            let row = ValueTurn {
                games: 1,
                eddies: Reading::of(std::mem::take(&mut held.paid) + payable),
                cards_received: Reading::of(held.received),
                hand_size: Reading::of(seat.zones.hand.len() as i64),
                attack_power: Reading::of(if own { attack_power } else { 0 }),
                field: Some(if own { field } else { Fielded::default() }),
                gigs: Reading::of(seat.zones.gig.len() as i64),
                gigs_in_play: Reading::of(in_play),
            };
            // `synthesis.md#le-tour` : les tours impairs sont ceux de qui joue premier, d'où une seule division pour les deux.
            if own {
                held.values.own_turn_end.insert((ended + 1) / 2, row);
            } else {
                held.values.rival_turn_end.insert(ended / 2, row);
            }
        }

        Ok(())
    }
}

/// Les €$ que ce siège peut encore payer.
fn payable(book: &CardBook, seat: &SeatState) -> Result<i64, Guard> {
    Payment::new(book)
        .payable(seat, None)
        .map_err(|error| Guard::invalid("unreadable_payer", error))
}

fn gigs_in_play(state: &GameState) -> i64 {
    state.seats.iter().map(|seat| seat.zones.gig.len() as i64).sum()
}

impl Watch for Values {
    fn stepped(&mut self, step: &StepTaken) -> Result<(), Guard> {
        self.hands(&step.state);
        if let (Revealed::InstructionResolved { body, .. }, Some(seat)) = (&step.revealed, step.seat) {
            self.pays(seat, paid_by_effect(body));
        }
        match step.step {
            ImposedStep::Turn(TurnStep::EndOfTurnEffects) => {
                self.attackers.iter_mut().for_each(|attacker| attacker.live = false);
                Ok(())
            }
            ImposedStep::Turn(TurnStep::BeginTurn) => self.turn_ended(&step.state),
            _ => self.powers(&step.state),
        }
    }

    fn choosing(&mut self, state: &GameState, offer: &Offer, _answer: &PolicyAnswer) -> Result<(), Guard> {
        let request = offer.request();
        if request.kind != RequestKind::MainPhase {
            return Ok(());
        }
        let question = Question::of(state, self.book);
        for unit in attack_rules::able(&question, request.seat)? {
            let id = &unit.id;
            let seen = self.attackers.iter_mut().find(|attacker| attacker.id == *id);
            if seen.as_ref().is_some_and(|attacker| attacker.live) {
                continue;
            }
            let power = power::summed(&question, id)?;
            match seen {
                // Revenue sur le field, et capable d'attaquer de nouveau : la même Unit, comptée une fois.
                Some(attacker) => (attacker.power, attacker.live) = (power, true),
                None => self.attackers.push(Attacker {
                    id: id.clone(),
                    power,
                    live: true,
                }),
            }
        }

        Ok(())
    }

    fn answered(&mut self, fact: &Fact, paid: &[String], after: &GameState) -> Result<(), Guard> {
        self.hands(after);
        self.pays(fact.seat(), paid_by_answer(self.book, fact, paid, after)?);
        self.powers(after)
    }
}

/// `ownTurnEnd[]` et `rivalTurnEnd[]`.
#[derive(Serialize)]
struct TurnRow {
    turn: i64,
    #[serde(flatten)]
    readings: ValueTurn,
}

fn turns<S: Serializer>(turns: &BTreeMap<i64, ValueTurn>, serializer: S) -> Result<S::Ok, S::Error> {
    serializer.collect_seq(turns.iter().map(|(&turn, &readings)| TurnRow { turn, readings }))
}
