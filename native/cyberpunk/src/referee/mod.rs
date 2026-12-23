//! L'arbitre — `Game/Engine/Referee.php` : la boucle du moteur. Un pas imposé à la fois (`advance`), l'offre de la
//! demande ouverte (`offer`), une réponse jugée par l'offre puis sa conséquence (`answer`), et l'application d'un fait
//! (`FactApplier`), qui avance jusqu'au repos avant et après la réponse.
//!
//! <a id="porte-ou-non"></a>
//! **Ce qui est porté répond, le reste le dit.** Chaque méthode rend `Err(Unserved::NotPorted(…))` pour un état dont la
//! règle n'est pas encore écrite en Rust, en nommant ce qui manque ; la route traduit cela en `501 not_migrated`.
//! Une fiche E11/3.x ajoute sa règle en remplaçant une de ces branches, jamais en devinant. L'état courant :
//!
//! | Méthode | Servi | « Non porté » |
//! |---|---|---|
//! | `advance` | les cinq pas de la mise en place, jusqu'à `begin_first_turn` ; la Start Phase entière (ses effets depuis la fiche 3.29), `lose_lag`, `reset_turn_actions`, `begin_overtime`, `begin_turn` et `open_react_step` (fiche 3.12, [ce qui est servi](crate::turn)), le pas `fight` (fiche 3.14), `open_steal_step` et `steal` (fiche 3.15), `end_of_turn_triggers` et `end_of_turn_effects` (fiche 3.29) | les autres pas du tour, nommés par [`turn::next`] |
//! | `offer` | `first_or_second`, `mulligan` ; `roll_in` (3.4) ; `react` (3.13) ; `steal` (3.15) | une autre demande |
//! | `answer` | une réponse à `first_or_second` ou à `mulligan`, acceptée ou refusée ; à `roll_in` (3.4), refusée, ou acceptée quand aucune carte n'entend le jet ; `pass_turn` à `main_phase` (fiche 3.5, [ses refus](crate::turn)) ; `sell_for_turn`, acceptée ou refusée (fiche 3.6) ; `play_unit` (fiche 3.7) ; `play_gear` (fiche 3.8) ; `call_legend` (fiche 3.10) ; `play_legend` et `go_solo` (fiche 3.11) ; `attack` (fiche 3.12) ; `react_call_legend`, `end_react_step`, `block` et `react_play_program` à `react` (fiche 3.13) ; `steal_gig` à `steal` (fiche 3.15) ; un jet entendu, un `{Play}`, un `{Call}`, un `play` entendu ou une Legend dépensée entendue (fiche 3.29) ; `activate` à `main_phase` et `react_activate` à `react` (fiche 3.28) | une autre demande, une autre réponse à `main_phase`, `react` ou `steal`, ou aucune demande |
//!
//! Le hasard est composé UNE fois, avec l'arbitre (`Referee::for()` → `ChanceSource::for()`), depuis la graine de
//! l'état ou la déclaration d'une partie déclarée.
//!
//! **La concession à la fiche 3.16** : [`concession::of`] porte `Concession::of()` en fonction pure — l'état gelé où il
//! en est, `result` écrit (le Rival gagnant, cause `concession`) et la demande fermée, les deux refus du PHP avec leur
//! message. Servie par aucune route : le contrat HTTP (fiche 1.5) n'a pas de route de concession et le harnais de
//! parité ne la rencontre jamais (aucune des parties rejouées ne concède) ; sa parité est prouvée par le vecteur
//! déclaré `tests/concession-vector.json`. Le PHP ne la branche pas non plus : elle porte sur une session, et aucune
//! session ne passe par le Rust (fiche 4.3). Son branchement est à cadrer avec l'étape E12.

mod answer;
pub mod concession;
mod step_taken;

use std::fmt;

pub use answer::Answer;
pub use step_taken::{
    ChoiceRevealed, CreatedTrigger, EndedEffect, FightDefeated, FiredTrigger, ImposedStep, InstructionBody,
    InstructionDefeated, InstructionGig, InstructionMoved, InstructionReplaced, InstructionReplacedDie, LapsedTrigger,
    MarkRevealed, Powers, PreventedDie, ReplacementOpened, RestrictedEntry, Revealed, RevealedProgram, StepTaken,
    StolenDie, write_rest, write_state,
};
pub(crate) use step_taken::{StepPayload, Versioned};

use crate::chance::{Chance, ChanceError};
use crate::effect::lasting;
use crate::fact::{Fact, FactApplier, FactNotApplied};
use crate::request::{ActionKind, ActionVerdict, LegalAction, Offer, PendingRequest, RequestKind};
use crate::setup;
use crate::state::GameState;
use crate::turn;

/// Une règle que l'état appelle et que le Rust ne porte pas encore : `what` la nomme (« le pas imposé
/// `shuffle_and_draw` (fiche 3.2) »). Jamais une erreur : une réponse nommée, que la route rend en `501`.
///
/// `raised` porte l'exception que le PHP LÈVE sur le même état (fiche 4.1) — classe et message, rendus mot
/// pour mot : la garde n'est alors plus « non portée », la route rend `400 bad_request` avec le message du
/// PHP, comme pour un tirage qu'une déclaration refuse (le PHP lève aussi, `http.md`). Le contrat fermé ne
/// donne au moteur aucun `500` — celui du core perdrait le message dans un texte générique —, et ces gardes
/// sont des défauts de l'appelant (fiche 3.18) : un état que le moteur ne peut pas traiter.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct NotPorted {
    pub what: String,
    pub raised: Option<Raised>,
}

/// L'exception que le PHP lève sur le même état (fiche 4.1) : sa classe et son message, mot pour mot.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct Raised {
    pub class: String,
    pub message: String,
}

impl NotPorted {
    pub fn new(what: String) -> NotPorted {
        NotPorted { what, raised: None }
    }

    /// Le PHP lève sur le même état : la garde porte son exception, classe et message (fiche 4.1).
    pub fn raised(class: &str, message: String) -> NotPorted {
        NotPorted {
            what: message.clone(),
            raised: Some(Raised {
                class: class.to_owned(),
                message,
            }),
        }
    }
}

impl fmt::Display for NotPorted {
    fn fmt(&self, formatter: &mut fmt::Formatter<'_>) -> fmt::Result {
        write!(formatter, "{} n'est pas encore porté en Rust", self.what)
    }
}

/// Pourquoi l'arbitre ne sert pas un état : la règle n'est pas portée, le hasard refuse le tirage (une partie
/// déclarée dont la déclaration ne donne pas ce tirage — en PHP, `UndeclaredDraw` ou `RefusedDraw`, levées),
/// ou le PHP lève sur cet état (`Raised`, fiche 4.1).
#[derive(Debug, Clone, PartialEq, Eq)]
pub enum Unserved {
    NotPorted(NotPorted),
    Chance(ChanceError),
    Raised(Raised),
}

impl From<NotPorted> for Unserved {
    fn from(not_ported: NotPorted) -> Unserved {
        let NotPorted { what, raised } = not_ported;
        match raised {
            Some(raised) => Unserved::Raised(raised),
            None => Unserved::NotPorted(NotPorted { what, raised: None }),
        }
    }
}

impl From<ChanceError> for Unserved {
    fn from(error: ChanceError) -> Unserved {
        Unserved::Chance(error)
    }
}

impl fmt::Display for Unserved {
    fn fmt(&self, formatter: &mut fmt::Formatter<'_>) -> fmt::Result {
        match self {
            Unserved::NotPorted(not_ported) => not_ported.fmt(formatter),
            Unserved::Chance(error) => error.fmt(formatter),
            Unserved::Raised(raised) => formatter.write_str(&raised.message),
        }
    }
}

/// L'arbitre d'UNE partie : son hasard. En PHP il porte aussi les lecteurs des cartes et de leurs CardAst, dont la
/// mise en place n'a pas besoin ; ils arriveront avec la première fiche qui les lit.
pub struct Referee {
    chance: Chance,
}

/// Ce que [`Referee::advance_owned`] fait de l'état qu'on lui donne : un pas le modifie, ou il revient tel quel.
#[derive(Debug, Clone, PartialEq)]
#[allow(clippy::large_enum_variant)] // les deux tiennent un état entier : une boîte serait une allocation par pas
pub enum Advanced {
    /// Un pas imposé, pris ; l'état qu'il laisse est dans [`StepTaken::state`].
    Taken(StepTaken),
    /// Aucun pas ne s'applique : l'état reçu, rendu sans qu'un champ en ait bougé.
    Rest(GameState),
}

impl Referee {
    pub fn new(chance: Chance) -> Referee {
        Referee { chance }
    }

    /// `advance()` : UN pas imposé — ceux de la mise en place jusqu'au premier tour, puis ceux du tour
    /// ([`turn::next`]) —, ou `Ok(None)` quand l'état est au repos (une demande ouverte, ou la partie finie).
    ///
    /// Le pas pris passe par [`kept`], comme en PHP : la boucle est le seul endroit que chaque mouvement traverse.
    ///
    /// **L'état de l'appelant reste le sien** : le pas travaille sur UNE copie, prise ici, et une erreur au milieu
    /// d'un effet la jette. C'est l'entrée du service ; une boucle qui possède son état prend
    /// [`Referee::advance_owned`], sans copie. Un état au repos n'est pas copié.
    pub fn advance(&self, state: &GameState) -> Result<Option<StepTaken>, Unserved> {
        if state.result.is_some() || state.request.is_some() {
            return Ok(None); // 1.13, 1.17 : la partie est finie ; ou un siège est demandé
        }

        Ok(match self.advance_owned(state.clone())? {
            Advanced::Taken(step) => Some(step),
            Advanced::Rest(_) => None,
        })
    }

    /// `advance()` sur un état POSSÉDÉ, modifié en place : aucune copie. Au repos, il revient tel quel. **Une erreur le
    /// consomme** : un état à moitié modifié n'est jamais rendu, le type l'interdit ; qui doit pouvoir y revenir garde
    /// sa copie, ou appelle [`Referee::advance`].
    pub fn advance_owned(&self, state: GameState) -> Result<Advanced, Unserved> {
        if state.result.is_some() {
            return Ok(Advanced::Rest(state)); // 1.13, 1.17 : la partie est finie
        }
        let advanced = match setup::next(state, &self.chance)? {
            Advanced::Rest(state) => turn::next(state, Some(&self.chance))?,
            taken => taken,
        };

        Ok(match advanced {
            Advanced::Taken(step) => Advanced::Taken(StepTaken {
                state: kept(step.state),
                ..step
            }),
            rest => rest,
        })
    }

    /// `offer()` : l'offre de la demande ouverte ; `Ok(None)` quand personne n'est demandé.
    ///
    /// `LegalActions::offer()` : pour une demande de la mise en place, l'offre est chaque genre de réponse qu'elle
    /// admet, sans désignation — `go_first` et `go_second` pour `first_or_second`, `keep_hand` et `use_mulligan` pour
    /// `mulligan` —, triés par identifiant par l'offre.
    pub fn offer(&self, state: &GameState) -> Result<Option<Offer>, NotPorted> {
        let Some(request) = &state.request else {
            return Ok(None);
        };
        if request.kind == RequestKind::RollIn {
            // `TurnOffer::offer()` (fiche 3.4). Une offre vide, que le PHP refuse en levant, n'est jamais servie.
            return turn::roll_in_offer(state, request)
                .map(Some)
                .ok_or_else(|| NotPorted::new("une offre `roll_in` vide, que le PHP refuse en levant".to_owned()));
        }
        if request.kind == RequestKind::React {
            // `TurnOffer::offer()` (fiche 3.13) : l'offre entière de la React Step, servie ou « non portée » entière.
            return turn::react_offer(state, request).map(Some);
        }
        if request.kind == RequestKind::Steal {
            // `TurnOffer::offer()` (fiche 3.15) : chaque dé adverse non déjà choisi, trié par identifiant.
            return turn::steal_offer(state, request).map(Some);
        }
        if request.kind == RequestKind::MainPhase {
            // `TurnOffer::offer()` (fiche 4.1) : l'offre entière de la Main Phase — les candidats de ses sept
            // règles gardés par leurs refus, triés par identifiant —, servie ou « non portée » entière.
            return turn::main_phase_offer(state, request).map(Some);
        }
        if request.kind.is_effect() {
            // `EffectOffer::offer()` (fiche 3.18) : `order_effects`, `optional_effect` et, depuis la fiche 3.20,
            // `choose_targets`, `choose_option` et `choose_number` servis ; `order_replacements` servi depuis la
            // fiche 3.26.
            let book = turn::cards().ok_or_else(|| {
                NotPorted::new("l'offre d'une demande d'effet lit les cartes et leur CardAst".to_owned())
            })?;
            return match crate::effect::offer::offer(state, request, book)? {
                Some(served) => Ok(Some(served.offer)),
                // `LegalActions.php:76` : le PHP LÈVE — une demande d'effet ouverte sans option légale (10.7)
                // ne rend pas `{"offer":null}`, elle lève sa `LogicException` (review 4.1, P3 : le cas
                // `offer-measured-rival-max` l'épingle). Le `None` reste légal dans l'exécuteur, qui lit
                // l'offre pour ses « may » et ses « no_choice ».
                None => Err(NotPorted::raised(
                    "LogicException",
                    format!(
                        "The `{}` request is open with no legal option: 10.7 asks nothing.",
                        request.kind.as_str()
                    ),
                )),
            };
        }
        if !request.kind.is_setup() {
            return Err(NotPorted::new(format!("l'offre de `{}`", request.kind.as_str())));
        }
        let actions = request.kind.answers().into_iter().map(LegalAction::bare).collect();
        // `Offer::new` ne refuse qu'une offre incohérente (vide, en double, d'une autre demande) : celle-ci ne l'est pas.
        let offer = Offer::new(request.clone(), actions, None).expect("l'offre d'une demande de la mise en place");

        Ok(Some(offer))
    }

    /// `answer()` : la réponse d'un siège jugée par l'offre de l'état (`Offer::judge()`, la seule définition de
    /// « légal ») ; refusée, l'état reste tel quel ; acceptée, elle devient un [`Fact`] et sa conséquence est appliquée,
    /// SANS les pas imposés qui suivent.
    ///
    /// Une réponse du TOUR est jugée avec la lecture de ses règles (la `\Closure` de `TurnOffer`) — `roll_in` par
    /// son offre (fiche 3.4), `main_phase`, `react` et `steal` sans leur offre entière (fiches 3.5, 3.13 et 3.15) —, et l'état que sa
    /// conséquence laisse passe par [`kept`], comme en PHP ; une réponse de la mise en place n'y passe pas.
    ///
    /// **L'état de l'appelant reste le sien**, comme pour [`Referee::advance`] : UNE copie, prise ici.
    pub fn answer(&self, state: &GameState, seat: i64, action_id: &str) -> Result<Answer, Unserved> {
        self.answer_owned(state.clone(), seat, action_id)
    }

    /// `answer()` sur un état POSSÉDÉ, modifié en place : aucune copie. **Le verdict précède la première écriture** —
    /// chaque jugement lit `&GameState` —, si bien qu'un refus rend dans [`Answer::state`] l'état reçu lui-même. Une
    /// erreur le consomme, comme pour [`Referee::advance_owned`].
    pub fn answer_owned(&self, state: GameState, seat: i64, action_id: &str) -> Result<Answer, Unserved> {
        if let Some(request) = state.request.clone() {
            // Fiche 3.18 : une demande d'effet se juge par son offre reconstruite, puis `EffectAnswers::consequence()`.
            if request.kind.is_effect() {
                return Ok(answer_effect(state, &request, seat, action_id)?);
            }
            match request.kind {
                // Fiche 3.5 : la demande `main_phase` se juge sans son offre entière.
                RequestKind::MainPhase => return Ok(answer_main_phase(state, &request, seat, action_id)?),
                // Fiche 3.13 : la demande `react` se juge sans son offre entière ([`turn::judge_react`]).
                RequestKind::React => return Ok(answer_react(state, &request, seat, action_id)?),
                // Fiche 3.15 : la demande `steal` se juge par `StealRules`, sans lire la power pour ses candidats.
                RequestKind::Steal => return Ok(answer_steal(state, &request, seat, action_id)?),
                _ => {}
            }
        }
        let Some(offer) = self.offer(&state)? else {
            // `Referee::answer()` sans demande ouverte (`Referee.php:137-143`, fiche 4.1) : le refus de
            // `ActionVerdict::nothing_asked` — 7.4 au tour 0, 8.1 ensuite, la partie finie comprise —, l'état
            // inchangé. Ce n'est pas une levée : la route le rend en `422 refusal`.
            return Ok(Answer::refused(
                ActionVerdict::nothing_asked(state.turn, seat, action_id),
                state,
            ));
        };
        let asked = offer.request().seat;
        let verdict = match offer.request().kind {
            RequestKind::RollIn => offer.judge_reading(
                seat,
                action_id,
                &turn::RollInReading {
                    state: &state,
                    seat: asked,
                },
            ),
            _ => offer.judge(seat, action_id),
        };
        let Some(action) = verdict.action() else {
            return Ok(Answer::refused(verdict, state));
        };
        let kind = offer.request().kind;
        // Le siège est celui de la demande (le jugement l'a vérifié) et l'action est de cette demande : `Fact::new`
        // ne refuse donc rien ici.
        let fact = Fact::new(seat, kind, action.kind(), action.designates().to_vec()).expect("un fait accepté");
        let (after, skipped) = if kind.is_setup() {
            (setup::consequence(state, &fact)?, Vec::new())
        } else {
            // `$this->answers->consequence()` puis `self::kept()` : seule `roll_gig` est portée parmi les réponses du tour.
            let played = turn::roll_in(state, &fact, &self.chance)?;
            (kept(played.state), played.skipped)
        };

        let mut answer = Answer::accepted(verdict, fact, after);
        answer.skipped = skipped;

        Ok(answer)
    }

    /// `settle()` : les pas imposés jusqu'au repos.
    pub fn settle(&self, state: &GameState) -> Result<GameState, Unserved> {
        self.settle_owned(state.clone())
    }

    fn settle_owned(&self, mut state: GameState) -> Result<GameState, Unserved> {
        loop {
            match self.advance_owned(state)? {
                Advanced::Taken(step) => state = step.state,
                Advanced::Rest(state) => return Ok(state),
            }
        }
    }
}

/// `answer()` sur la demande `main_phase` (fiche 3.5) : le verdict de `turn::judge_main_phase` ; accepté, le fait et
/// sa conséquence — `EndOfTurnSteps::pass()` (3.5) et `SellForTurn::consequence()` (3.6), qui ne paient ni ne sautent
/// d'effet, ou `PlayACard::consequence()` (3.7 pour une Unit, 3.8 pour un Gear), `PlayACard::legend()` (3.11 pour une
/// Legend au field) et `CallALegend::consequence()` (3.10), les cartes payées sous `paid`, et `AttackAnswers::declare()`
/// (3.12) —, `ActivateAnEffect::consequence()` (3.28) pour `activate`, passée par [`kept`] comme toute réponse du
/// tour en PHP (`self::kept($played->state)`).
fn answer_main_phase(
    state: GameState,
    request: &PendingRequest,
    seat: i64,
    action_id: &str,
) -> Result<Answer, NotPorted> {
    let verdict = turn::judge_main_phase(&state, request, seat, action_id)?;
    let Some(action) = verdict.action() else {
        return Ok(Answer::refused(verdict, state));
    };
    let fact = Fact::new(seat, request.kind, action.kind(), action.designates().to_vec()).expect("un fait accepté");
    let (after, paid, skipped) = match action.kind() {
        // Fiche 3.6 : le jugement a trouvé la carte dans la main ; le PHP lèverait sinon.
        ActionKind::SellForTurn => {
            let sold = turn::sell(state, seat, &action.designates()[0])
                .ok_or_else(|| NotPorted::new("une vente d'une carte absente de la main".to_owned()))?;
            (sold, Vec::new(), Vec::new())
        }
        // Fiches 3.7, 3.9 : `PlayACard::consequence()`, les cartes payées rendues sous `paid`, les effets
        // rencontrés sans être résolus sous `skipped` (fiche 3.29).
        // Fiche 3.8 : le même geste pour `play_gear`, le Gear équipé à son porteur.
        ActionKind::PlayUnit | ActionKind::PlayGear | ActionKind::PlayProgram => {
            let played = turn::play_from_hand(state, &fact)?;
            (played.state, played.paid, played.skipped)
        }
        // Fiche 3.10 : `CallALegend::consequence()`, les cartes payées rendues sous `paid`.
        ActionKind::CallLegend => {
            let called = turn::call_legend(state, &fact)?;
            (called.state, called.paid, called.skipped)
        }
        // Fiche 3.11 : `PlayACard::legend()`, la Legend et ses Gears au field, les cartes payées sous `paid`.
        ActionKind::PlayLegend | ActionKind::GoSolo => {
            let played = turn::play_legend(state, &fact)?;
            (played.state, played.paid, played.skipped)
        }
        // Fiche 3.12 : `AttackAnswers::declare()`, qui ne paie rien (9.3.3).
        ActionKind::Attack => {
            let played = turn::declare_attack(state, &fact)?;
            (played.state, played.paid, played.skipped)
        }
        // Fiche 3.28 : `ActivateAnEffect::consequence()` — les coûts payés dans l'ordre imprimé, la carte
        // dépensée, les déclencheurs `spend` entendus, l'effet ouvert aussitôt, la demande fermée.
        ActionKind::Activate => {
            let played = turn::activate_effect(state, &fact)?;
            (played.state, played.paid, played.skipped)
        }
        _ => (turn::pass(state), Vec::new(), Vec::new()),
    };
    let mut answer = Answer::accepted(verdict, fact, kept(after));
    answer.paid = paid;
    answer.skipped = skipped;

    Ok(answer)
}

/// `answer()` sur la demande `react` (fiche 3.13) : le verdict de `turn::judge_react` ; accepté, le fait et sa
/// conséquence — `CallALegend::consequence()` pour `react_call_legend` (fiche 3.10, la demande `react` restant
/// ouverte, 9.8), `AttackAnswers::endReactStep()` pour `end_react_step`, `Block::consequence()` pour `block`, et
/// `PlayACard::fromHand()` pour `react_play_program`, joué comme un `play_program` (11.30.3, fiche 3.9) —,
/// `ActivateAnEffect::consequence()` pour `react_activate` (fiche 3.28), passée par [`kept`] comme toute réponse du
/// tour en PHP (`self::kept($played->state)`).
fn answer_react(state: GameState, request: &PendingRequest, seat: i64, action_id: &str) -> Result<Answer, NotPorted> {
    let verdict = turn::judge_react(&state, request, seat, action_id)?;
    let Some(action) = verdict.action() else {
        return Ok(Answer::refused(verdict, state));
    };
    let fact = Fact::new(seat, request.kind, action.kind(), action.designates().to_vec()).expect("un fait accepté");
    let (after, paid, skipped) = match action.kind() {
        // Fiche 3.10 : `CallALegend::consequence()`, les cartes payées rendues sous `paid`.
        ActionKind::ReactCallLegend => {
            let called = turn::call_legend(state, &fact)?;
            (called.state, called.paid, called.skipped)
        }
        // `AttackAnswers::endReactStep()`, qui ne paie rien.
        ActionKind::EndReactStep => (turn::end_react_step(state)?, Vec::new(), Vec::new()),
        // `Block::consequence()`, qui ne paie rien (11.28.1 : spending the Unit is its cost).
        ActionKind::Block => {
            let played = turn::block_unit(state, &fact)?;
            (played.state, played.paid, played.skipped)
        }
        // Fiche 3.9 : `PlayACard::fromHand()` d'un Program, les cartes payées rendues sous `paid`.
        ActionKind::ReactPlayProgram => {
            let played = turn::play_from_hand(state, &fact)?;
            (played.state, played.paid, played.skipped)
        }
        // Fiche 3.28 : `ActivateAnEffect::consequence()` pour `react_activate`, comme pour `activate`.
        ActionKind::ReactActivate => {
            let played = turn::activate_effect(state, &fact)?;
            (played.state, played.paid, played.skipped)
        }
        // `judge_react` n'accepte que ces cinq genres.
        _ => unreachable!("une réponse acceptée de la demande `react`"),
    };
    let mut answer = Answer::accepted(verdict, fact, kept(after));
    answer.paid = paid;
    answer.skipped = skipped;

    Ok(answer)
}

/// `answer()` sur une demande d'effet (fiche 3.18) : l'offre reconstruite de l'état (`LegalActions::offer()`),
/// jugée par elle (`Offer::judge()`, la seule définition de « légal »), puis `EffectAnswers::consequence()` — passé
/// par `kept()` comme toute réponse en PHP (`Referee::answer()`).
fn answer_effect(state: GameState, request: &PendingRequest, seat: i64, action_id: &str) -> Result<Answer, NotPorted> {
    let book = turn::cards()
        .ok_or_else(|| NotPorted::new("la réponse à une demande d'effet lit les cartes et leur CardAst".to_owned()))?;
    let Some(served) = crate::effect::offer::offer(&state, request, book)? else {
        // `Referee::answer()` calcule l'offre d'abord (`LegalActions::offer()`), qui lève (LegalActions.php:76) :
        // la même `LogicException`, portée (review 4.1, P3).
        return Err(NotPorted::raised(
            "LogicException",
            format!(
                "The `{}` request is open with no legal option: 10.7 asks nothing.",
                request.kind.as_str()
            ),
        ));
    };
    let verdict = served.offer.judge_reading(seat, action_id, &served.rules);
    let Some(action) = verdict.action() else {
        return Ok(Answer::refused(verdict, state));
    };
    // Le siège est celui de la demande (le jugement l'a vérifié) et l'action est de cette demande.
    let fact = Fact::new(seat, request.kind, action.kind(), action.designates().to_vec()).expect("un fait accepté");
    let after = crate::effect::answers::consequence(state, &fact, served.offer.ask(), book)?;
    Ok(Answer::accepted(verdict, fact, kept(after)))
}

/// `answer()` sur la demande `steal` (fiche 3.15) : le verdict de `StealRules`, puis `AttackAnswers::steal()` qui
/// ajoute le dé à `attack.chosen` sans le déplacer et rouvre la demande tant qu'il reste un choix. Passé par `kept()`.
fn answer_steal(state: GameState, request: &PendingRequest, seat: i64, action_id: &str) -> Result<Answer, NotPorted> {
    let verdict = turn::judge_steal(&state, request, seat, action_id);
    let Some(action) = verdict.action() else {
        return Ok(Answer::refused(verdict, state));
    };
    let fact = Fact::new(seat, request.kind, action.kind(), action.designates().to_vec()).expect("un fait accepté");
    let after = turn::choose_steal(state, &fact)?;

    Ok(Answer::accepted(verdict, fact, kept(after)))
}

/// `Referee::kept()` : ce que chaque pas laisse derrière lui — une attaque dont l'attaquant ou l'Unit qui défend a
/// quitté le terrain finit aussitôt (9.13, [`turn::left`]), puis les effets à durée ne nomment plus que des cartes en
/// jeu ([`lasting::kept`]). Les deux rendent l'état tel quel quand rien n'est parti.
///
/// Une réponse acceptée du tour y passe aussi : `roll_gig` ([`Referee::answer`], fiche 3.4), `pass_turn` et
/// `sell_for_turn` ([`answer_main_phase`], fiches 3.5 et 3.6), et les réponses de la React Step ([`answer_react`],
/// fiche 3.13).
fn kept(state: GameState) -> GameState {
    lasting::kept(turn::left(state))
}

/// `Referee::apply()`, le `FactApplier` du rejeu : l'état avancé jusqu'au repos, le fait jugé contre l'offre (un fait
/// qui n'y est pas légal est refusé : un journal qui ne se rejoue pas n'est pas une partie), sa conséquence, puis de
/// nouveau le repos. Ce qui n'est pas porté sur ce chemin refuse aussi, en le nommant : depuis la fiche 3.2, les faits
/// de la mise en place s'appliquent jusqu'au repos suivant (`go_first` jusqu'à la demande `mulligan`) ; le dernier
/// `keep_hand` traverse `begin_first_turn` puis la Start Phase entière — `check_seven_gigs`, `start_of_turn_effects`
/// (fiche 3.29), `ready`, `draw` — et se repose sur la demande `main_phase` qu'`open_main_phase` offre.
impl FactApplier for Referee {
    fn apply(&self, state: &GameState, fact: &Fact) -> Result<GameState, FactNotApplied> {
        let not_applied = |why: String| FactNotApplied {
            message: format!(
                "The fact \"{}\" of seat {} does not replay here: {why}",
                fact.action_id(),
                fact.seat()
            ),
        };
        let settled = self
            .settle(state)
            .map_err(|unserved| not_applied(unserved.to_string()))?;
        let answer = self
            .answer_owned(settled, fact.seat(), fact.action_id())
            .map_err(|unserved| not_applied(unserved.to_string()))?;
        match (&answer.fact, &answer.verdict) {
            (Some(applied), _) if applied.kind() == fact.kind() => {}
            (_, ActionVerdict::Refused { reason, .. }) => return Err(not_applied(reason.clone())),
            _ => return Err(not_applied(format!("it answers `{}`.", fact.kind().as_str()))),
        }

        self.settle_owned(answer.state)
            .map_err(|unserved| not_applied(unserved.to_string()))
    }
}
