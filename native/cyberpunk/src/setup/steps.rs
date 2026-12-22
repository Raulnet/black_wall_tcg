//! `Setup\SetupStep` et `Setup\SetupSteps` : les pas imposés de la mise en place, de l'origine au premier tour.
//!
//! **L'état seul nomme le pas suivant** (`SetupSteps::next()`, ancre `le-pas-suivant`) : aucun pas tant qu'une demande
//! est ouverte ou que le premier tour a commencé ; personne de choisi → un jet de d20 ; le premier joueur connu et les
//! deux mains vides → les mélanges et les mains de départ ; une main vide → son mulligan ; les deux mains pleines, la
//! Legend la plus à gauche du premier joueur encore prête → 7.7.4 ; dépensée → le tour 1.
//!
//! **L'ordre des tirages fixe leurs rangs** (`SetupSteps`, ancre `l-ordre-des-tirages`) : par jet, le d20 du siège 0
//! puis du siège 1 ; puis le deck du siège 0, du siège 1, les Legends du siège 0, du siège 1, un mélange chacun ; puis,
//! pour chaque mulligan, premier joueur d'abord, un mélange du deck de ce siège, sa main rendue dessus.
//!
//! Aucun pas de la mise en place ne montre rien que l'état oublie, sauf le jet (`revealed` : `[]` partout ailleurs,
//! comme le PHP, qui passe `[]` à `StepTaken`).

use crate::chance::{Chance, Draw};
use crate::referee::{ImposedStep, Revealed, StepTaken, Unserved};
use crate::state::{CardInstance, GameState, PendingRequest, Phase, Readiness, RequestKind};

/// `SetupSteps::OPENING_HAND` : six cartes (7.9.1).
const OPENING_HAND: usize = 6;

/// Les cinq pas imposés de la mise en place, dans l'ordre de l'`enum` PHP.
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
pub enum SetupStep {
    RollForChooser,
    ShuffleAndDraw,
    MulliganRedraw,
    SpendLegends,
    BeginFirstTurn,
}

impl SetupStep {
    /// La `value` du `case` PHP, celle que `StepTaken::toArray()` écrit sous `step`.
    pub fn as_str(self) -> &'static str {
        match self {
            SetupStep::RollForChooser => "roll_for_chooser",
            SetupStep::ShuffleAndDraw => "shuffle_and_draw",
            SetupStep::MulliganRedraw => "mulligan_redraw",
            SetupStep::SpendLegends => "spend_legends",
            SetupStep::BeginFirstTurn => "begin_first_turn",
        }
    }

    /// `SetupStep::rules()` : les règles numérotées que le pas applique, dans l'ordre où il les applique.
    pub fn rules(self) -> &'static [&'static str] {
        match self {
            SetupStep::RollForChooser => &["7.5.1"],
            SetupStep::ShuffleAndDraw => &["7.6.1", "7.7.1", "7.9.1"],
            SetupStep::MulliganRedraw => &["7.9.3.2", "7.9.3.3"],
            SetupStep::SpendLegends => &["7.7.4"],
            SetupStep::BeginFirstTurn => &["8.2.1"],
        }
    }
}

/// Les deux zones qu'un pas de la mise en place mélange.
#[derive(Debug, Clone, Copy)]
enum Pile {
    Deck,
    Legends,
}

/// `SetupSteps::next()` : le pas imposé suivant, pris — `Ok(None)` quand l'état attend un siège ou que la mise en place
/// est finie ; `Err` quand le hasard refuse un tirage (une déclaration qui ne le donne pas).
pub fn next(state: &GameState, chance: &Chance) -> Result<Option<StepTaken>, Unserved> {
    if state.request.is_some() || state.turn > 0 {
        return Ok(None);
    }
    let Some(first) = state.first_player else {
        return roll_for_chooser(state, chance).map(Some);
    };
    // Les sièges dont la main est vide, siège 0 puis siège 1 — le `array_filter` du PHP.
    let empty: Vec<usize> = (0..2).filter(|&seat| state.seats[seat].zones.hand.is_empty()).collect();
    let step = match empty.as_slice() {
        [_, _] => shuffle_and_draw(state, chance, first)?,
        [seat] => mulligan_redraw(state, chance, *seat, first)?,
        _ => {
            // `$state->seat($first)->cards(ZoneKind::Legends)[0]->readiness` : la Legend la plus à gauche.
            let leftmost = state.seats[index(first)].zones.legends.first();
            if leftmost.and_then(|card| card.state) == Some(Readiness::Ready) {
                spend_legends(state, first)
            } else {
                begin_first_turn(state, first)
            }
        }
    };

    Ok(Some(step))
}

/// Un siège (`0` ou `1`, vérifié par le contrat d'état à la lecture) comme indice de `seats`.
fn index(seat: i64) -> usize {
    usize::from(seat == 1)
}

/// 7.5.1, ADR 0670 : un d20 par siège, le siège 0 d'abord ; le plus haut est demandé 7.5.2, une égalité ne demande
/// personne (le pas suivant relance).
///
/// Chaque tirage lit le rang `randomDraws` de l'état puis l'avance d'un cran — `Drawn::at()` du PHP : le hasard ne
/// garde rien, c'est l'état qui compte les tirages.
fn roll_for_chooser(state: &GameState, chance: &Chance) -> Result<StepTaken, Unserved> {
    let mut after = state.clone();
    let zero = draw_d20(&mut after, chance)?;
    let one = draw_d20(&mut after, chance)?;
    let rolls = [zero.0, one.0];
    let chooser = match rolls[0].cmp(&rolls[1]) {
        std::cmp::Ordering::Equal => None,
        std::cmp::Ordering::Greater => Some(0),
        std::cmp::Ordering::Less => Some(1),
    };
    if let Some(seat) = chooser {
        after.request = Some(PendingRequest {
            seat,
            kind: RequestKind::FirstOrSecond,
        });
    }

    Ok(StepTaken {
        step: ImposedStep::Setup(SetupStep::RollForChooser),
        seat: chooser,
        state: after,
        revealed: Revealed::Throw { rolls, chooser },
        draws: vec![zero.1, one.1],
        skipped: Vec::new(),
    })
}

/// 7.6, 7.7.1 : chaque deck principal, puis chaque jeu de Legends, siège 0 puis siège 1 ; 7.9.1 : six cartes du
/// sommet, siège 0 puis siège 1 ; 7.9.2 : le joueur qui commence déclare le premier. Le pas ne parle d'aucun siège.
fn shuffle_and_draw(state: &GameState, chance: &Chance, first: i64) -> Result<StepTaken, Unserved> {
    let mut after = state.clone();
    let mut ranks = Vec::with_capacity(4);
    for pile in [Pile::Deck, Pile::Legends] {
        for seat in [0, 1] {
            ranks.push(after.random_draws);
            shuffle(&mut after, chance, seat, pile)?;
        }
    }
    draw(&mut after, 0);
    draw(&mut after, 1);
    after.request = Some(PendingRequest {
        seat: first,
        kind: RequestKind::Mulligan,
    });

    Ok(taken(SetupStep::ShuffleAndDraw, None, after, ranks))
}

/// 7.9.3.2 : le deck, la main déjà rendue dedans (`use_mulligan`), mélangé ; 7.9.3.3 : six cartes piochées ; puis le
/// second joueur est demandé si ce mulligan était celui du premier.
fn mulligan_redraw(state: &GameState, chance: &Chance, seat: usize, first: i64) -> Result<StepTaken, Unserved> {
    let mut after = state.clone();
    let rank = after.random_draws;
    shuffle(&mut after, chance, seat, Pile::Deck)?;
    draw(&mut after, seat);
    let seat = seat as i64;
    after.request = (seat == first).then_some(PendingRequest {
        seat: 1 - first,
        kind: RequestKind::Mulligan,
    });

    Ok(taken(SetupStep::MulliganRedraw, Some(seat), after, vec![rank]))
}

/// 7.7.4, ADR 0674 : après le dernier mulligan, le joueur qui commence dépense ses deux Legends les plus à gauche.
fn spend_legends(state: &GameState, first: i64) -> StepTaken {
    let mut after = state.clone();
    // `foreach ([0, 1] as $left)` : les deux premières, quand elles existent (trois Legends par deck, 7.3).
    for legend in after.seats[index(first)].zones.legends.iter_mut().take(2) {
        legend.state = Some(Readiness::Spent);
    }

    taken(SetupStep::SpendLegends, Some(first), after, Vec::new())
}

/// 8.2.1 : le premier tour du premier joueur commence, AVANT toute action de sa Start Phase (8.6), dont les pas
/// suivent (`Turn\TurnStep`, fiche 3.3). `withTurn(1, $first, Phase::Start)` remet aussi le pas de la phase à `null`.
fn begin_first_turn(state: &GameState, first: i64) -> StepTaken {
    let mut after = state.clone();
    after.turn = 1;
    after.active_seat = Some(first);
    after.phase = Some(Phase::Start);
    after.phase_step = None;

    taken(SetupStep::BeginFirstTurn, Some(first), after, Vec::new())
}

/// `new StepTaken($step, $seat, $state, [], $draws)` : un pas qui ne montre rien.
fn taken(step: SetupStep, seat: Option<i64>, state: GameState, draws: Vec<i64>) -> StepTaken {
    StepTaken {
        step: ImposedStep::Setup(step),
        seat,
        state,
        revealed: Revealed::Nothing,
        draws,
        skipped: Vec::new(),
    }
}

/// `SetupSteps::shuffle()` : la zone d'un siège dans un nouvel ordre, par UN tirage du hasard — une partie déclarée y
/// lit l'ordre de ses cartes (`PileOrder`), d'où leurs identités données au hasard.
fn shuffle(state: &mut GameState, chance: &Chance, seat: usize, pile: Pile) -> Result<(), Unserved> {
    let draw = rank_of(state);
    let zones = &mut state.seats[seat].zones;
    let cards: &mut Vec<CardInstance> = match pile {
        Pile::Deck => &mut zones.deck,
        Pile::Legends => &mut zones.legends,
    };
    // Mise en place (tour 0) : la déclaration se lit par rang, jamais à l'état.
    *cards = chance
        .shuffle_identified(draw, None, cards, |card| card.id.as_str())
        .map_err(Unserved::Chance)?;
    state.random_draws += 1;

    Ok(())
}

/// `SetupSteps::draw()` : six cartes du sommet du deck (l'indice 0) vers la main, dans l'ordre piochées — moins quand
/// le deck en a moins, comme `array_slice`.
fn draw(state: &mut GameState, seat: usize) {
    let zones = &mut state.seats[seat].zones;
    let drawn: Vec<CardInstance> = zones.deck.drain(..OPENING_HAND.min(zones.deck.len())).collect();
    zones.hand.extend(drawn);
}

/// `$this->chance->between($state, 1, 20)` : la valeur et le rang du tirage ; l'état compte un tirage de plus.
fn draw_d20(state: &mut GameState, chance: &Chance) -> Result<(i64, i64), Unserved> {
    let rank = state.random_draws;
    let value = chance.between(rank_of(state), 1, 20).map_err(Unserved::Chance)?;
    state.random_draws = rank + 1;

    Ok((value, rank))
}

/// Les deux moitiés du hasard de l'état : sa graine et le rang du prochain tirage.
fn rank_of(state: &GameState) -> Draw {
    Draw {
        seed: state.seed,
        // Un rang négatif ne se relit pas (`check` de la 1.2 le refuse) : la conversion ne peut pas échouer ici.
        rank: u64::try_from(state.random_draws).unwrap_or_default(),
    }
}
