//! Ce qu'une partie laisse aux combos, un pas à la fois sur l'origine d'une partie de référence, puis sur des parties entières.

use serde_json::Value;

use super::tests::{BASELINE, games};
use super::*;
use crate::effect::EffectStep;
use crate::policy::{CpuBehaviour, CpuSeats};
use crate::referee::Revealed;
use crate::setup::Imposed;
use crate::state::{GameEnd, GameResult, RequestKind};
use crate::turn::TurnStep;
use crate::whole_game::{self, MAX_TURNS};

struct Table {
    plays: Plays,
    state: GameState,
}

impl Table {
    /// Le tour 1, au siège 0, avant sa Main Phase.
    fn new() -> Table {
        let mut state = games().swap_remove(0).0;
        state.first_player = Some(0);
        state.turn = 1;
        state.active_seat = Some(0);

        Table {
            plays: Plays::of(&state).unwrap(),
            state,
        }
    }

    fn step(&mut self, step: ImposedStep, seat: i64, revealed: Revealed) -> &mut Table {
        let taken = StepTaken {
            step,
            seat: Some(seat),
            state: self.state.clone(),
            revealed,
            draws: Vec::new(),
            skipped: Vec::new(),
        };
        self.plays.stepped(&taken).unwrap();

        self
    }

    fn opens(&mut self) -> &mut Table {
        let seat = self.state.active_seat.unwrap();
        self.step(ImposedStep::Turn(TurnStep::OpenMainPhase), seat, Revealed::Nothing)
    }

    fn passes(&mut self) -> &mut Table {
        let next = 1 - self.state.active_seat.unwrap();
        self.state.turn += 1;
        self.state.active_seat = Some(next);
        self.step(ImposedStep::Turn(TurnStep::BeginTurn), next, Revealed::Nothing)
    }

    fn effect(&mut self, seat: i64, verb: &str, body: InstructionBody) -> &mut Table {
        let revealed = Revealed::InstructionResolved {
            effect: 1,
            at: "effects.0".to_owned(),
            verb: verb.to_owned(),
            done: true,
            body,
        };
        self.step(ImposedStep::Effect(EffectStep::ResolveInstruction), seat, revealed)
    }

    fn answers(&mut self, seat: i64, kind: RequestKind, option: ActionKind, designated: &str) -> &mut Table {
        let fact = Fact::new(seat, kind, option, vec![designated.to_owned()]).unwrap();
        self.plays.answered(&fact, &[], &self.state).unwrap();

        self
    }

    /// Les plays de chaque tour d'un siège, la partie finissant ici.
    fn ends(self) -> [Vec<Vec<&'static str>>; 2] {
        self.turns().map(|turns| {
            let cards = |turn: &OwnTurn| turn.cards.iter().map(|&card| catalogue()[usize::from(card)]).collect();
            turns.turns.iter().map(cards).collect()
        })
    }

    fn turns(mut self) -> [SeatPlays; 2] {
        self.state.result = Some(GameResult {
            winner: Some(0),
            cause: GameEnd::Overtime,
        });

        self.plays.settled(&self.state, 0).unwrap().0
    }

    fn slug(&self, id: &str) -> &'static str {
        catalogue()[usize::from(self.plays.cards[id])]
    }
}

/// Un Program est joué, son effet en joue un autre puis appelle une Legend : la source d'abord, bien qu'il ne soit dans aucune zone.
#[test]
fn une_carte_jouee_par_un_effet_vient_apres_sa_source() {
    let mut table = Table::new();
    table.state.seats[0].zones.deck.retain(|card| card.id != "s0-m01");
    let played = InstructionBody::Played {
        cards: vec!["s0-m02".to_owned()],
        holder: None,
        eddies: 0,
    };
    let called = InstructionBody::Called {
        card: "s0-l1".to_owned(),
        pending: 0,
    };
    table
        .opens()
        .answers(0, RequestKind::MainPhase, ActionKind::PlayProgram, "s0-m01")
        .effect(0, "play", played)
        .effect(0, "call", called);
    let expected = ["s0-m01", "s0-m02", "s0-l1"].map(|id| table.slug(id));

    assert_eq!(table.ends(), [vec![expected.to_vec()], vec![]]);
}

/// Ce que l'autre siège joue pendant ce tour, en réaction ou par un effet, n'est d'aucun de ses tours ; ce qu'il y a dépensé non plus.
#[test]
fn une_reaction_n_est_d_aucun_tour() {
    let mut table = Table::new();
    let played = InstructionBody::Played {
        cards: vec!["s1-m03".to_owned()],
        holder: None,
        eddies: 5,
    };
    table
        .opens()
        .answers(1, RequestKind::React, ActionKind::ReactPlayProgram, "s1-m01")
        .answers(1, RequestKind::React, ActionKind::ReactCallLegend, "s1-l1")
        .effect(1, "play", played)
        .passes()
        .opens()
        .answers(1, RequestKind::MainPhase, ActionKind::CallLegend, "s1-l2");
    let called = table.slug("s1-l2");

    assert_eq!(
        table.ends(),
        [vec![vec![]], vec![vec![called]]],
        "le tour vide du siège 0 existe"
    );
}

/// 5 €$ dépensés pendant le tour adverse, 2 pendant le sien.
#[test]
fn les_mesures_d_un_tour_sont_celles_de_ce_tour_seul() {
    let paid = |eddies| InstructionBody::Paid {
        paid: eddies,
        spent: None,
        pending: None,
    };
    let mut table = Table::new();
    table
        .opens()
        .effect(1, "pay", paid(5))
        .passes()
        .opens()
        .effect(1, "pay", paid(2));

    assert_eq!(table.turns()[1].turns[0].measures, [0, 2, 0, 0]);
}

#[test]
fn un_tour_dont_la_main_phase_ne_s_ouvre_pas_n_existe_pas_et_un_tour_coupe_si() {
    let mut table = Table::new();
    table.opens().passes();
    let nothing: Vec<&str> = Vec::new();
    assert_eq!(
        table.ends(),
        [vec![nothing], vec![]],
        "la partie finit à la Start Phase"
    );

    let mut table = Table::new();
    table.opens().passes().opens();
    assert_eq!(table.ends().map(|turns| turns.len()), [1, 1]);
}

/// Sur les parties de référence : chaque tour fini a le relevé que les values en gardent, un tour coupé n'y ajoute rien, et les
/// mesures des tours ne dépassent pas celles de la partie. Regarder ne change ni les comptes, ni les values.
#[test]
fn les_tours_d_une_partie_entiere_sont_ceux_de_ses_values() {
    let mut cut = 0;
    for behaviours in [BASELINE, [CpuBehaviour::Random; 2]] {
        for ((origin, _), deck) in games().iter().zip([0, 1]) {
            let (_, _, count, values) =
                whole_game::play_valued(origin, Imposed::NOTHING, behaviours, deck, "", MAX_TURNS).unwrap();
            let (same, still, turns) =
                whole_game::play_turned(origin, Imposed::NOTHING, CpuSeats::from(behaviours), deck, "").unwrap();
            assert_eq!((&same, &still), (&count, &values));
            let mine = &turns[usize::from(deck == 1)].turns;
            let rival = &turns[usize::from(deck == 0)].turns;
            for (turns, rows) in [
                (mine, &values.deck.own_turn_end),
                (rival, &values.opponent.own_turn_end),
            ] {
                assert!(turns.len() == rows.len() || turns.len() == rows.len() + 1);
                cut += turns.len() - rows.len();
                assert!(rows.iter().all(|(&turn, row)| turns[turn as usize - 1].reading == *row));
            }
            let whole: Value = serde_json::to_value(&count.position.measures).unwrap();
            for (at, key) in ["powerPlayed", "eddiesSpent", "rivalPowerDefeated", "gigsStolen"]
                .iter()
                .enumerate()
            {
                let turned: i64 = mine.iter().map(|turn| turn.measures[at]).sum();
                assert!(turned <= whole[key]["total"].as_i64().unwrap(), "{key}");
            }
        }
    }
    assert!(cut > 0, "aucune de ces parties ne finit pendant un tour");
}
