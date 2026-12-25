//! L'état d'où part une partie — `Setup\GameOrigin::of()` (fiche 4.2) : deux decks lus et une graine, AVANT la mise en
//! place (7.4). Rien n'est mélangé, pioché, lancé ni demandé. Une graine `None` est une partie déclarée (ADR 0665).
//!
//! Le main deck de chaque siège est dans l'ordre de sa liste, ses trois Legends face cachée et prêtes, ses six dés au
//! fixer, le d20 dessus, chacun sur sa plus haute face (7.8.1, ADR 0666). Les identités suivent la liste :
//! `s{siège}-l{n}` et `s{siège}-m{nn}`.

use crate::deck::GameDeck;
use crate::state::{CardInstance, DieShape, Effects, GameState, GigDie, RandomDraws, Readiness, SeatState, Zones};

/// Le fixer du dessus vers le dessous — `array_reverse(DieShape::cases())`.
const FIXER: [DieShape; 6] = [
    DieShape::D20,
    DieShape::D12,
    DieShape::D10,
    DieShape::D8,
    DieShape::D6,
    DieShape::D4,
];

pub fn origin(first: &GameDeck<'_>, second: &GameDeck<'_>, seed: Option<i64>) -> GameState {
    GameState {
        seed,
        random_draws: RandomDraws::default(),
        turn: 0,
        first_player: None,
        active_seat: None,
        phase: None,
        seats: vec![seat(0, first), seat(1, second)],
        request: None,
        attack: None,
        empty_fixer_turns: 0,
        overtime: false,
        result: None,
        phase_step: None,
        effects: Effects {
            sequence: 0,
            pending: Vec::new(),
            resolving: None,
            lasting: Vec::new(),
            delayed: Vec::new(),
            once_per_turn: Vec::new(),
            resolver: None,
            replaced: Vec::new(),
            suspended: None,
        },
    }
}

fn seat(seat: i64, deck: &GameDeck<'_>) -> SeatState {
    let card = |id: String, slug: &str, state: Option<Readiness>| CardInstance {
        id,
        card: slug.into(),
        owner: seat,
        face_up: false,
        state,
        lag: false,
        equipped_to: None,
    };
    let legends = deck.legends.iter().enumerate().map(|(index, legend)| {
        let id = format!("s{seat}-l{}", index + 1);
        card(id, &legend.printed.slug, Some(Readiness::Ready))
    });
    let main = deck.main.iter().enumerate().map(|(index, one)| {
        let id = format!("s{seat}-m{:02}", index + 1);
        card(id, &one.printed.slug, None)
    });
    let fixer = FIXER.map(|shape| GigDie {
        owner: seat,
        shape,
        value: shape.sides(),
    });

    SeatState {
        seat,
        zones: Zones {
            hand: Vec::new(),
            deck: main.collect(),
            field: Vec::new(),
            legends: legends.collect(),
            eddies: Vec::new(),
            trash: Vec::new(),
            fixer: fixer.to_vec(),
            gig: Vec::new(),
            removed: Vec::new(),
        },
        sold_this_turn: None,
        called_this_turn: None,
    }
}
