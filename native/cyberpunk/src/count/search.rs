//! Les comptes de la recherche (cyberpunk E15/3.2) : ce que les tirages d'un siège qui cherche ont donné à l'action qu'il a
//! choisie et à la meilleure de celles qu'il a écartées, `synthesis.md#recherche`.
//!
//! <a id="les-deux-sieges"></a>
//! **Les deux sièges se comptent**, à part l'un de l'autre : `mcts` peut jouer l'un, l'autre, ou les deux. Un siège qui ne cherche
//! pas n'a pas de note ([`PolicyAnswer::scores`]) : il ne compte rien, et une partie sans recherche ne paie que cette lecture.
//!
//! <a id="l-ecartee"></a>
//! **La meilleure écartée est la plus essayée des autres**, la règle qui a choisi : une action essayée une fois et gagnée
//! aurait la plus haute estimation. Une action sans aucun tirage n'a pas d'estimation et n'est jamais retenue : c'est le cas de
//! chaque exemplaire que [la clef](crate::search) réunit au premier, qui ne passe donc pas pour une alternative.

use std::collections::BTreeMap;

use serde::{Serialize, Serializer};

use super::{add_rows, card_of};
use crate::policy::{PolicyAnswer, Score};
use crate::referee::Guard;
use crate::request::{ActionKind, Offer, request_str};
use crate::search::Count;
use crate::state::GameState;

/// Une estimation de 100 % : `estimates` s'écrit en dix-millièmes, pour rester une somme d'entiers.
const WHOLE: i64 = 10_000;

/// Les deux sièges d'une position, du point de vue du deck étudié.
#[derive(Debug, Clone, Default, PartialEq, Eq)]
pub struct SearchCount {
    pub deck: SeatSearch,
    pub opponent: SeatSearch,
}

/// `search.deck` ou `search.opponent`.
#[derive(Debug, Clone, Default, PartialEq, Eq, Serialize)]
#[serde(rename_all = "camelCase")]
pub struct SeatSearch {
    #[serde(serialize_with = "requests")]
    pub requests: BTreeMap<&'static str, RequestSearch>,
    /// Par tour, genre et carte de l'action choisie : le grain d'`actions`.
    #[serde(serialize_with = "choices")]
    pub choices: BTreeMap<(i64, &'static str, Option<String>), Compared>,
    #[serde(serialize_with = "optional_effects")]
    pub optional_effects: BTreeMap<String, OptionalEffect>,
}

/// `requests[]`, sans son nom.
#[derive(Debug, Clone, Copy, Default, PartialEq, Eq, Serialize)]
pub struct RequestSearch {
    pub decisions: i64,
    pub playouts: i64,
    /// Parmi eux, ceux [que le moteur a arrêtés](crate::search::mcts#sans-fin), comptés en nulles.
    pub unfinished: i64,
}

/// L'action choisie et [la meilleure écartée](self#l-ecartee), lues dans les mêmes décisions.
#[derive(Debug, Clone, Copy, Default, PartialEq, Eq, Serialize)]
pub struct Compared {
    pub chosen: Estimate,
    /// Moins de décisions que `chosen` quand aucune autre action n'avait de tirage.
    pub rejected: Estimate,
}

/// Ce que des tirages ont donné à une action, sur plusieurs décisions.
#[derive(Debug, Clone, Copy, Default, PartialEq, Eq, Serialize)]
pub struct Estimate {
    pub decisions: i64,
    pub playouts: i64,
    pub won: i64,
    pub drawn: i64,
    /// L'estimation de chaque décision, en dix-millièmes, additionnées : une décision y pèse autant qu'une autre, quel que soit
    /// le nombre de ses tirages.
    pub estimates: i64,
}

/// `optionalEffects[]`, sans sa carte.
#[derive(Debug, Clone, Copy, Default, PartialEq, Eq, Serialize)]
pub struct OptionalEffect {
    pub applied: Compared,
    pub declined: Compared,
}

impl SearchCount {
    pub(super) fn add(&mut self, other: SearchCount) {
        self.deck.add(other.deck);
        self.opponent.add(other.opponent);
    }
}

impl SeatSearch {
    /// Une décision cherchée, l'état étant encore celui de la demande.
    pub(super) fn take_in(
        &mut self,
        state: &GameState,
        offer: &Offer,
        answer: &PolicyAnswer,
        scores: &[Score],
    ) -> Result<(), Guard> {
        let action = offer.actions().iter().find(|one| one.id() == answer.action_id);
        let action = action
            .ok_or_else(|| Guard::invalid("answer_off_offer", format!("{} n'est pas offerte", answer.action_id)))?;
        let compared = Compared::of(scores, &answer.action_id);
        self.requests
            .entry(request_str(offer.request().kind))
            .or_default()
            .add(RequestSearch {
                decisions: 1,
                playouts: scores.iter().map(|score| i64::from(score.count.playouts())).sum(),
                unfinished: i64::from(answer.unfinished),
            });
        let card = card_of(state, offer, action)?.map(str::to_owned);
        if let Some(card) = &card {
            match action.kind() {
                ActionKind::ApplyEffect => self.optional(card).applied.add(compared),
                ActionKind::DeclineEffect => self.optional(card).declined.add(compared),
                _ => {}
            }
        }
        let name = (state.turn, action.kind().as_str(), card);
        self.choices.entry(name).or_default().add(compared);

        Ok(())
    }

    fn optional(&mut self, card: &str) -> &mut OptionalEffect {
        self.optional_effects.entry(card.to_owned()).or_default()
    }

    fn add(&mut self, other: SeatSearch) {
        add_rows(&mut self.requests, other.requests, RequestSearch::add);
        add_rows(&mut self.choices, other.choices, Compared::add);
        add_rows(&mut self.optional_effects, other.optional_effects, |effect, other| {
            effect.applied.add(other.applied);
            effect.declined.add(other.declined);
        });
    }
}

impl RequestSearch {
    fn add(&mut self, other: RequestSearch) {
        self.decisions += other.decisions;
        self.playouts += other.playouts;
        self.unfinished += other.unfinished;
    }
}

impl Compared {
    /// Une décision : l'action `chosen` contre [la meilleure écartée](self#l-ecartee), à égalité la première des notes.
    pub(super) fn of(scores: &[Score], chosen: &str) -> Compared {
        let mut rejected = Count::default();
        for score in scores.iter().filter(|score| score.action_id != chosen) {
            if score.count.playouts() > rejected.playouts() {
                rejected = score.count;
            }
        }
        let chosen = scores.iter().find(|score| score.action_id == chosen);

        Compared {
            chosen: chosen.map_or_else(Estimate::default, |score| Estimate::of(score.count)),
            rejected: Estimate::of(rejected),
        }
    }

    pub(super) fn add(&mut self, other: Compared) {
        self.chosen.add(other.chosen);
        self.rejected.add(other.rejected);
    }
}

impl Estimate {
    /// Une décision ; rien sans tirage. L'estimation, une nulle valant une demi-victoire (ADR 0913), est arrondie au plus proche.
    fn of(count: Count) -> Estimate {
        let [playouts, won, drawn] = [count.playouts(), count.wins, count.draws].map(i64::from);
        if playouts == 0 {
            return Estimate::default();
        }

        Estimate {
            decisions: 1,
            playouts,
            won,
            drawn,
            estimates: ((2 * won + drawn) * WHOLE + playouts) / (2 * playouts),
        }
    }

    fn add(&mut self, other: Estimate) {
        self.decisions += other.decisions;
        self.playouts += other.playouts;
        self.won += other.won;
        self.drawn += other.drawn;
        self.estimates += other.estimates;
    }
}

#[derive(Serialize)]
struct RequestRow<'a> {
    request: &'a str,
    #[serde(flatten)]
    count: &'a RequestSearch,
}

#[derive(Serialize)]
struct ChoiceRow<'a> {
    turn: i64,
    kind: &'a str,
    card: Option<&'a str>,
    #[serde(flatten)]
    compared: &'a Compared,
}

#[derive(Serialize)]
struct EffectRow<'a> {
    card: &'a str,
    #[serde(flatten)]
    effect: &'a OptionalEffect,
}

fn requests<S: Serializer>(rows: &BTreeMap<&'static str, RequestSearch>, to: S) -> Result<S::Ok, S::Error> {
    to.collect_seq(rows.iter().map(|(request, count)| RequestRow { request, count }))
}

fn choices<S: Serializer>(
    rows: &BTreeMap<(i64, &'static str, Option<String>), Compared>,
    to: S,
) -> Result<S::Ok, S::Error> {
    to.collect_seq(rows.iter().map(|((turn, kind, card), compared)| ChoiceRow {
        turn: *turn,
        kind,
        card: card.as_deref(),
        compared,
    }))
}

fn optional_effects<S: Serializer>(rows: &BTreeMap<String, OptionalEffect>, to: S) -> Result<S::Ok, S::Error> {
    to.collect_seq(rows.iter().map(|(card, effect)| EffectRow { card, effect }))
}
