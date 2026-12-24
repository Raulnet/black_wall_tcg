//! Le corpus des paiements, tel que `Service\Native\NativePayments` l'écrit : chaque paiement d'une réponse ou d'une
//! instruction `pay`, REBÂTI du siège d'avant et payé de nouveau, qui doit dépenser les cartes que le moteur a dépensées.

use std::collections::{BTreeMap, BTreeSet};

use engine_cyberpunk::cards::CardBook;
use engine_cyberpunk::cards::ast::{Ability, LineGenre};
use engine_cyberpunk::fact::Fact;
use engine_cyberpunk::referee::{Answer, InstructionBody, Revealed, StepTaken};
use engine_cyberpunk::request::{ActionKind, Offer, designation};
use engine_cyberpunk::state::{CardInstance, GameState, Readiness, SeatState};
use engine_cyberpunk::turn::activation_cost;

use super::payment::{self, Input};
use super::walk::Recorder;

/// Le verbe dont l'instruction paie, l'appelant de ses lignes.
const VERB: &str = "pay";

pub struct Payments<'a> {
    book: &'a CardBook,
    pub lines: Vec<String>,
    pub by_caller: BTreeMap<String, i64>,
    pub refused_by_effect: i64,
    pub unexplained: BTreeMap<String, i64>,
}

impl<'a> Payments<'a> {
    pub fn new(book: &'a CardBook) -> Payments<'a> {
        Payments {
            book,
            lines: Vec::new(),
            by_caller: BTreeMap::new(),
            refused_by_effect: 0,
            unexplained: BTreeMap::new(),
        }
    }

    fn pay(&mut self, input: Input, expected: &[String]) -> Result<(), String> {
        let (line, spent) = payment::line(self.book, &input)?;
        if spent != expected {
            return Err(format!(
                "le paiement « {} » rebâti dépense [{}], le moteur a payé [{}]",
                input.caller,
                spent.join(", "),
                expected.join(", ")
            ));
        }
        self.lines.push(line);
        *self.by_caller.entry(input.caller).or_default() += 1;

        Ok(())
    }

    /// Les cartes des Eddies et des Legends prêtes avant, dépensées après, qu'aucun paiement noté n'explique.
    fn unexplained(&mut self, before: &GameState, after: &GameState, explained: &[String], by: &str) {
        let of = |state: &GameState, readiness: Readiness| -> BTreeSet<String> {
            let cards = state
                .seats
                .iter()
                .flat_map(|seat| seat.zones.eddies.iter().chain(&seat.zones.legends));
            cards
                .filter(|card| card.state == Some(readiness))
                .map(|card| card.id.clone())
                .collect()
        };
        let ready = of(before, Readiness::Ready);
        let spent = of(after, Readiness::Spent);
        let count = spent.intersection(&ready).filter(|id| !explained.contains(id)).count() as i64;
        if count > 0 {
            *self.unexplained.entry(by.to_owned()).or_default() += count;
        }
    }

    /// L'entrée du paiement d'une réponse, telle que sa conséquence la bâtit — `None` quand elle ne paie aucun €$ —, et la
    /// carte qu'une activation dépense en plus.
    fn input(
        &self,
        state: &GameState,
        fact: &Fact,
        paid: &[String],
    ) -> Result<(Option<Input>, Option<String>), String> {
        let owner = &state.seats[fact.seat() as usize];
        let id = fact.designates().first().cloned().unwrap_or_default();
        let input = |seat: SeatState, except: Option<String>, what: &str| Input {
            caller: fact.option().as_str().to_owned(),
            seat,
            cost: paid.len() as i64,
            except,
            what: what.to_owned(),
        };
        Ok(match fact.option() {
            ActionKind::CallLegend | ActionKind::ReactCallLegend => {
                (Some(input(owner.clone(), None, "Call a Legend")), None)
            }
            ActionKind::PlayUnit | ActionKind::PlayGear | ActionKind::PlayProgram | ActionKind::ReactPlayProgram => {
                let mut seat = owner.clone();
                seat.zones.hand.retain(|card| card.id != id);
                (Some(input(seat, None, &id)), None)
            }
            ActionKind::PlayLegend => (Some(input(owner.clone(), Some(id.clone()), &id)), None),
            ActionKind::GoSolo => (Some(input(owner.clone(), None, &id)), None),
            ActionKind::Activate | ActionKind::ReactActivate => {
                let (cost, spender) = self.activation(owner, fact, &id)?;
                let costly = || Input {
                    cost,
                    ..input(owner.clone(), spender.clone(), "This effect")
                };
                ((cost > 0).then(costly), spender)
            }
            _ if paid.is_empty() => (None, None),
            _ => return Err(format!("« {} » a payé sans appelant connu", fact.action_id())),
        })
    }

    /// Les €$ de la ligne activée, lus de sa carte, et la carte que son `{Spend}` dépense : elle, ou l'Unit qui la porte.
    fn activation(&self, owner: &SeatState, fact: &Fact, id: &str) -> Result<(i64, Option<String>), String> {
        let card = [&owner.zones.field, &owner.zones.legends]
            .into_iter()
            .flatten()
            .find(|card| card.id == id)
            .ok_or_else(|| format!("{id} : ni au terrain ni aux Legends"))?;
        let ability = self
            .ability(card, fact.designates().get(1))
            .ok_or_else(|| format!("{id} : aucune ligne activée « {} »", fact.action_id()))?;
        let spends = ability.cost.as_ref().is_some_and(|cost| cost.spend);
        let spender = spends.then(|| card.equipped_to.as_ref().unwrap_or(&card.id).clone());
        let cost = activation_cost(ability, owner).map_err(|guard| guard.to_string())?;

        Ok((cost, spender))
    }

    fn ability(&self, card: &CardInstance, line: Option<&String>) -> Option<&Ability> {
        let index = designation::index_of("l", line?)?;
        let lines = &self.book.card_of(&card.card)?.ast.lines;

        lines
            .iter()
            .find(|line| line.index == index && line.genre == LineGenre::Activated)?
            .ability
            .as_ref()
    }
}

impl Recorder for Payments<'_> {
    fn step(&mut self, before: &GameState, step: &StepTaken) -> Result<(), String> {
        let mut explained = Vec::new();
        if let Revealed::InstructionResolved {
            body: InstructionBody::Paid { paid, spent, .. },
            ..
        } = &step.revealed
        {
            match (spent, step.seat) {
                (Some(spent), Some(seat)) => {
                    let input = Input {
                        caller: VERB.to_owned(),
                        seat: before.seats[seat as usize].clone(),
                        cost: *paid,
                        except: None,
                        what: "the payment".to_owned(),
                    };
                    self.pay(input, spent)?;
                    explained.clone_from(spent);
                }
                _ => self.refused_by_effect += 1,
            }
        }
        let by = format!("step:{}", step.step.as_str());
        self.unexplained(before, &step.state, &explained, &by);

        Ok(())
    }

    fn answer(&mut self, state: &GameState, _offer: &Offer, answer: &Answer) -> Result<(), String> {
        let fact = answer.fact.as_ref().ok_or("une réponse acceptée sans fait")?;
        let (input, spender) = self.input(state, fact, &answer.paid)?;
        let mut explained = answer.paid.clone();
        if let Some(input) = input {
            let expected: Vec<String> = answer
                .paid
                .iter()
                .filter(|id| Some(*id) != spender.as_ref())
                .cloned()
                .collect();
            self.pay(input, &expected)?;
        }
        explained.extend(spender);
        self.unexplained(state, &answer.state, &explained, fact.option().as_str());

        Ok(())
    }
}
