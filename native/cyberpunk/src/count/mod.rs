//! Les comptes d'UNE partie (cyberpunk E14/2.2, 2.4), pris pendant qu'elle se joue : ce que
//! `document/engine/synthesis.md` compte du deck étudié. Rien de brut n'en reste (ADR 0897).
//!
//! <a id="ce-qu-il-lit"></a>
//! **Il lit ce que le moteur montre déjà**, et ne juge aucune règle : l'offre et la réponse d'un siège
//! ([`Watch::choosing`]), le fait et les cartes dépensées ([`Watch::answered`]), ce qu'un pas imposé révèle
//! ([`Watch::stepped`]). Deux faits que la trace n'écrit pas lui sont laissés par le verbe qui les connaît : les €$ payés
//! pour une carte jouée par un effet, et la zone qu'une pièce vaincue a quittée.
//!
//! <a id="le-cout-nul"></a>
//! **Une partie qui ne compte pas ne paie rien.** La boucle de [`crate::whole_game`] est générique sur ce qui la regarde :
//! `rustc` en compile une version par observateur, comme si elle était écrite deux fois. Celle d'[`Unwatched`], une
//! structure sans champ aux méthodes vides, ne garde ni appel, ni branche, ni allocation.
//!
//! <a id="une-reponse-imposee"></a>
//! **Un choix et une réponse sont deux appels.** Une réponse que la variante impose ([`crate::setup::Imposed`]) n'est pas un
//! choix : la boucle n'appelle alors que [`Watch::answered`], et le reste se compte comme d'habitude.
//!
//! <a id="la-main-de-depart"></a>
//! **La main de départ se lit dans l'état que laissent deux pas** : `shuffle_and_draw` la distribue (7.9.1),
//! `mulligan_redraw` du siège étudié en donne une autre (7.9.3.3). Que le mulligan soit choisi ou imposé n'y change rien.
//!
//! **La forme est celle d'une position de la synthèse** ([`PositionCount`]) : la partie y vaut 1, et une campagne
//! ([`crate::campaign`]) additionne les positions, ligne de même nom par ligne de même nom ([`PositionCount::add`]).
//!
//! <a id="deux-observateurs"></a>
//! **Les values ont leur propre observateur** ([`Values`], cyberpunk E16/2.1) : elles se relèvent des deux sièges, à chaque
//! fin de tour. Un couple d'observateurs en est un ; [`crate::whole_game::play_valued`] fait donc regarder une même partie par
//! les deux, et [`crate::whole_game::play_counted`] ne paie pas les values.

mod form;
mod hand;
#[cfg(test)]
mod hand_tests;
mod search;
#[cfg(test)]
mod search_tests;
#[cfg(test)]
mod tests;
mod values;
#[cfg(test)]
mod values_tests;

pub(crate) use form::add_rows;
pub use form::{Acts, KindCount, Measure, Measures, PositionCount, TurnCount};
pub use hand::{Fates, OpeningHandCount, Outcome, Shape};
pub use search::{Compared, Estimate, OptionalEffect, RequestSearch, SearchCount, SeatSearch};
pub(crate) use values::Values;
pub use values::{Reading, SeatValues, ValueCount, ValueTurn};

use crate::cards::CardBook;
use crate::cards::ast::CardType;
use crate::effect::{ability, targets};
use crate::fact::Fact;
use crate::policy::PolicyAnswer;
use crate::referee::{Guard, ImposedStep, InstructionBody, Revealed, StepTaken};
use crate::request::{ActionKind, LegalAction, Offer, designation};
use crate::setup::SetupStep;
use crate::state::{CardInstance, GameState, ZoneKind};
use crate::turn::play_rules;

/// Ce qui regarde une partie se jouer. Chaque méthode vaut « rien » par défaut.
pub(crate) trait Watch {
    /// Un pas imposé est pris ; `step.state` est l'état qu'il laisse.
    fn stepped(&mut self, _step: &StepTaken) -> Result<(), Guard> {
        Ok(())
    }

    /// Un siège va choisir : ce qui suit, jusqu'à [`Watch::choosing`], est le temps de sa réponse.
    fn asked(&mut self) {}

    /// Un siège choisit dans `offer` l'action de `answer`, l'état étant encore celui de la demande.
    fn choosing(&mut self, _state: &GameState, _offer: &Offer, _answer: &PolicyAnswer) -> Result<(), Guard> {
        Ok(())
    }

    /// Une réponse, choisie ou imposée, est jouée : les cartes dépensées pour elle, l'état qu'elle laisse.
    fn answered(&mut self, _fact: &Fact, _paid: &[String], _after: &GameState) -> Result<(), Guard> {
        Ok(())
    }
}

/// Personne ne regarde ([ce que cela coûte](self#le-cout-nul)).
pub(crate) struct Unwatched;

impl Watch for Unwatched {}

/// Deux observateurs de la même partie, prévenus l'un après l'autre ([pourquoi deux](self#deux-observateurs)).
impl<A: Watch, B: Watch> Watch for (A, B) {
    fn stepped(&mut self, step: &StepTaken) -> Result<(), Guard> {
        self.0.stepped(step)?;
        self.1.stepped(step)
    }

    fn asked(&mut self) {
        self.0.asked();
        self.1.asked();
    }

    fn choosing(&mut self, state: &GameState, offer: &Offer, answer: &PolicyAnswer) -> Result<(), Guard> {
        self.0.choosing(state, offer, answer)?;
        self.1.choosing(state, offer, answer)
    }

    fn answered(&mut self, fact: &Fact, paid: &[String], after: &GameState) -> Result<(), Guard> {
        self.0.answered(fact, paid, after)?;
        self.1.answered(fact, paid, after)
    }
}

/// Une partie comptée : la position du deck étudié et ses comptes.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct GameCount {
    /// S'il a joué premier (7.5) : ses comptes vont dans `first`, sinon dans `second`.
    pub first: bool,
    pub position: PositionCount,
}

/// Le compteur d'une partie en cours, pour le deck du siège `deck`.
pub(crate) struct Counter {
    deck: i64,
    book: &'static CardBook,
    /// La main distribuée, puis celle du mulligan ([où elles se lisent](self#la-main-de-depart)).
    dealt: Option<Vec<String>>,
    received: Option<Vec<String>>,
    turns: Vec<TurnCount>,
    power_played: i64,
    eddies_spent: i64,
    rival_power_defeated: i64,
    gigs_stolen: i64,
    /// Ce que chaque siège a [cherché](search#les-deux-sieges).
    search: SearchCount,
}

impl Counter {
    pub(crate) fn of(deck: i64) -> Result<Counter, Guard> {
        Ok(Counter {
            deck,
            book: play_rules::book()?,
            dealt: None,
            received: None,
            turns: Vec::new(),
            power_played: 0,
            eddies_spent: 0,
            rival_power_defeated: 0,
            gigs_stolen: 0,
            search: SearchCount::default(),
        })
    }

    /// Les comptes d'une partie finie : chaque tour atteint y est, même sans un choix du deck étudié.
    pub(crate) fn settled(mut self, end: &GameState) -> Result<GameCount, Guard> {
        let (Some(result), Some(first)) = (&end.result, end.first_player) else {
            return Err(Guard::invalid("unfinished_game", "les comptes d'une partie sans fin"));
        };
        self.reach(end.turn);
        let won = result.winner == Some(self.deck);
        for turn in &mut self.turns {
            turn.settle(won);
        }
        let sum = |total| Measure::of(total, won);
        let dealt = self.dealt.as_deref();
        let opening_hand = dealt
            .map(|dealt| OpeningHandCount::of(dealt, self.received.as_deref(), won))
            .transpose()?;

        Ok(GameCount {
            first: first == self.deck,
            position: PositionCount {
                games: 1,
                wins: i64::from(won),
                draws: i64::from(result.winner.is_none()),
                measures: Measures {
                    power_played: sum(self.power_played),
                    eddies_spent: sum(self.eddies_spent),
                    rival_power_defeated: sum(self.rival_power_defeated),
                    gigs_stolen: sum(self.gigs_stolen),
                },
                actions: self.turns,
                opening_hand,
                search: self.search,
            },
        })
    }

    /// Les cartes de la main du deck étudié, dans l'ordre de leurs clefs.
    fn hand(&self, state: &GameState) -> Vec<String> {
        let hand = &state.seats[usize::from(self.deck == 1)].zones.hand;
        let mut cards: Vec<String> = hand.iter().map(|card| card.card.slug().to_owned()).collect();
        cards.sort_unstable();

        cards
    }

    /// Le compte de ce tour, ceux d'avant écrits au besoin.
    fn reach(&mut self, turn: i64) -> &mut TurnCount {
        while self.turns.len() as i64 <= turn {
            self.turns.push(TurnCount::of(self.turns.len() as i64));
        }

        &mut self.turns[turn as usize]
    }

    /// La Power imprimée d'une carte (3.17.4) ; une carte qui n'en imprime pas n'ajoute rien.
    fn power(&self, card: &CardInstance) -> Result<i64, Guard> {
        Ok(ability::card(self.book, &card.card)?.printed.power.unwrap_or(0))
    }

    /// Ces cartes viennent d'être jouées par le deck étudié : leur Power. Un Program, qui n'en a pas, n'est dans aucune
    /// zone tant qu'il se résout (4.14.2).
    fn entered(&mut self, state: &GameState, cards: &[String]) -> Result<(), Guard> {
        for card in cards.iter().filter_map(|id| targets::find_card(state, id)) {
            self.power_played += self.power(card)?;
        }

        Ok(())
    }

    /// Une pièce vaincue du field, avec les Gears partis avec elle (11.6.3) : comptée si c'est une Unit adverse, ou une
    /// Legend, qui en est une au field (4.2.1).
    fn defeated(&mut self, after: &GameState, id: &str, gears: &[String]) -> Result<(), Guard> {
        let piece = located(after, id)?;
        if piece.owner == self.deck || play_rules::characteristics(&piece.card)?.card_type == CardType::Gear {
            return Ok(());
        }
        self.rival_power_defeated += self.power(piece)?;
        for gear in gears {
            self.rival_power_defeated += self.power(located(after, gear)?)?;
        }

        Ok(())
    }

    /// Une instruction du deck étudié ou de l'adversaire, résolue.
    fn resolved(&mut self, step: &StepTaken, verb: &str, body: &InstructionBody) -> Result<(), Guard> {
        let own = step.seat == Some(self.deck);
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

impl Watch for Counter {
    fn stepped(&mut self, step: &StepTaken) -> Result<(), Guard> {
        match step.step {
            ImposedStep::Setup(SetupStep::ShuffleAndDraw) => self.dealt = Some(self.hand(&step.state)),
            ImposedStep::Setup(SetupStep::MulliganRedraw) if step.seat == Some(self.deck) => {
                self.received = Some(self.hand(&step.state));
            }
            _ => {}
        }
        match &step.revealed {
            Revealed::Fight { defeated, .. } | Revealed::FightResumed { defeated, .. } => {
                for piece in defeated {
                    self.defeated(&step.state, &piece.card, &piece.gears)?;
                }
            }
            Revealed::Steal { stolen, .. } if step.seat == Some(self.deck) => self.gigs_stolen += stolen.len() as i64,
            Revealed::InstructionResolved { verb, body, .. } => self.resolved(step, verb, body)?,
            _ => {}
        }

        Ok(())
    }

    fn choosing(&mut self, state: &GameState, offer: &Offer, answer: &PolicyAnswer) -> Result<(), Guard> {
        let studied = offer.request().seat == self.deck;
        if let Some(scores) = &answer.scores {
            let seat = if studied {
                &mut self.search.deck
            } else {
                &mut self.search.opponent
            };
            seat.take_in(state, offer, answer, scores)?;
        }
        let action = answer.action_id.as_str();
        if !studied {
            return Ok(());
        }
        // Chaque genre avec chacune de ses cartes, une fois par choix quel que soit le nombre d'actions.
        let mut offered = offer
            .actions()
            .iter()
            .map(|one| Ok((one.kind().as_str(), card_of(state, offer, one)?)))
            .collect::<Result<Vec<_>, Guard>>()?;
        offered.sort_unstable();
        offered.dedup();
        let chosen = offer
            .actions()
            .iter()
            .find(|one| one.id() == action)
            .ok_or_else(|| Guard::invalid("answer_off_offer", format!("{action} n'est pas offerte")))?;
        let chosen = (chosen.kind().as_str(), card_of(state, offer, chosen)?);
        let turn = self.reach(state.turn);
        let mut before = None;
        for (kind, card) in offered {
            let row = turn.kinds.entry(kind).or_default();
            if before != Some(kind) {
                row.acts.take_in(kind == chosen.0);
            }
            if let Some(card) = card {
                row.card(card).take_in((kind, Some(card)) == chosen);
            }
            before = Some(kind);
        }

        Ok(())
    }

    fn answered(&mut self, fact: &Fact, paid: &[String], after: &GameState) -> Result<(), Guard> {
        if fact.seat() != self.deck {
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
}

/// Les €$ payés par une réponse : chaque carte dépensée en paie un (11.11.1), sauf celle que `{Spend}` tourne.
fn paid_by_answer(book: &CardBook, fact: &Fact, paid: &[String], after: &GameState) -> Result<i64, Guard> {
    Ok(paid.len() as i64 - i64::from(spends(book, fact, after)?))
}

/// Les €$ payés pendant la résolution d'une instruction : ceux d'une carte jouée par un effet, ou ceux de « You may pay
/// N €$ » (ADR 0905), zéro quand ils n'ont pas pu l'être en entier (11.1.2).
fn paid_by_effect(body: &InstructionBody) -> i64 {
    match body {
        InstructionBody::Played { eddies, .. } => *eddies as i64,
        InstructionBody::Paid { paid, .. } => *paid,
        _ => 0,
    }
}

/// Si cette réponse active une ligne dont le coût porte `{Spend}` : la carte tournée est alors parmi les payeurs.
fn spends(book: &CardBook, fact: &Fact, after: &GameState) -> Result<bool, Guard> {
    let (ActionKind::Activate | ActionKind::ReactActivate, [card, line, ..]) = (fact.option(), fact.designates())
    else {
        return Ok(false);
    };
    let lines = ability::lines(book, &located(after, card)?.card)?;
    let index = designation::index_of("l", line);
    let cost = lines
        .iter()
        .find(|line| Some(line.index) == index)
        .and_then(|line| line.ability.as_ref()?.cost.as_ref());

    Ok(cost.is_some_and(|cost| cost.spend))
}

/// La carte d'un genre d'action (`synthesis.md#actions`) : celle que l'action désigne, la source de l'effet, ou aucune.
fn card_of<'a>(state: &'a GameState, offer: &'a Offer, action: &LegalAction) -> Result<Option<&'a str>, Guard> {
    use ActionKind::*;
    let first = action.designates().first().map(String::as_str).unwrap_or_default();
    let card = match action.kind() {
        SellForTurn | CallLegend | ReactCallLegend | PlayUnit | PlayGear | PlayProgram | ReactPlayProgram
        | PlayLegend | GoSolo | Block | Attack | Activate | ReactActivate => located(state, first)?.card.slug(),
        ApplyEffect | DeclineEffect | ChooseTargets | ChooseNoTarget | ChooseOption | ChooseNumber => {
            let ask = offer.ask().ok_or_else(|| unsourced(action))?;
            &ask.card
        }
        ResolveEffect => {
            let id = designation::index_of("e", first);
            let pending = &state.effects.pending;
            let effect = pending.iter().find(|effect| Some(effect.id) == id);
            &effect.ok_or_else(|| unsourced(action))?.source.card
        }
        ApplyReplacement => {
            let index = designation::index_of("r", first).and_then(|index| usize::try_from(index).ok());
            let mark = index.and_then(|index| state.effects.replaced.get(index));
            located(state, &mark.ok_or_else(|| unsourced(action))?.card)?
                .card
                .slug()
        }
        GoFirst | GoSecond | KeepHand | UseMulligan | RollGig | StealGig | PassTurn | EndReactStep => return Ok(None),
    };

    Ok(Some(card))
}

fn unsourced(action: &LegalAction) -> Guard {
    Guard::invalid(
        "effect_without_source",
        format!("l'effet de {} n'est pas dans l'état", action.id()),
    )
}

fn located<'a>(state: &'a GameState, id: &str) -> Result<&'a CardInstance, Guard> {
    targets::find_card(state, id)
        .ok_or_else(|| Guard::invalid("card_in_no_area", format!("{id} n'est dans aucune zone")))
}
