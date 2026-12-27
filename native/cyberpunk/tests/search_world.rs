//! Les mondes que la recherche tire (cyberpunk E15/2.1) : sur chaque état de deux parties de `baseline`, un monde tiré tient tout
//! ce qu'il doit ([`drawn`]) ; puis l'étendue du tirage, son hasard, et les cas que ces parties ne montrent pas. Les
//! parties de référence et les fixtures sont lues par `make cyberpunk-rust-world-check`.

#[path = "../src/bin/corpus/drawn.rs"]
mod drawn;

mod played;

use std::collections::BTreeSet;

use drawn::Drawn;
use engine_cyberpunk::cards::CardBook;
use engine_cyberpunk::chance::Chance;
use engine_cyberpunk::deck;
use engine_cyberpunk::policy::CpuBehaviour;
use engine_cyberpunk::referee::Referee;
use engine_cyberpunk::search::{SearchInput, World, Worlds};
use engine_cyberpunk::state::{
    self, CURRENT, DepartedThief, EffectDuration, EffectInstance, EffectSource, GameState, LastingEffect,
    PendingRequest, RequestKind, TurnMark, ZoneKind,
};
use engine_cyberpunk::view::Reading;
use engine_cyberpunk::whole_game::{self, MAX_TURNS};
use played::{Game, games};

fn drawn<'a>(game: &'a Game<'a>, state: &'a GameState, viewer: i64) -> Drawn<'a> {
    Drawn {
        book: CardBook::shared().unwrap(),
        decks: [&game.decks[0], &game.decks[1]],
        state,
        viewer,
    }
}

/// L'état de Main Phase demandé au siège 0, au milieu de la partie.
fn main_phase<'a>(game: &'a Game) -> &'a GameState {
    let asked = |state: &&GameState| {
        let request = state.request.as_ref();
        request.is_some_and(|request| request.seat == 0 && request.kind == RequestKind::MainPhase)
    };
    let asked: Vec<&GameState> = game.states.iter().filter(asked).collect();

    asked[asked.len() / 2]
}

#[test]
fn un_monde_tire_a_chaque_etat_ne_differe_que_par_ce_qui_est_cache() {
    let games = games(CardBook::shared().unwrap());
    let mut others = 0;
    for game in &games {
        for (rank, state) in (0..).zip(&game.states) {
            for viewer in [0, 1] {
                let world = drawn(game, state, viewer)
                    .worlds(rank, 1)
                    .unwrap_or_else(|why| panic!("état {rank}, siège {viewer} : {why}"))
                    .remove(0);
                others += usize::from(
                    world.state.seats[(1 - viewer) as usize].zones != state.seats[(1 - viewer) as usize].zones,
                );
            }
        }
    }

    let readings: usize = games.iter().map(|game| 2 * game.states.len()).sum();
    assert!(
        others * 10 > readings * 9,
        "{others} mondes sur {readings} changent l'adversaire"
    );
}

#[test]
fn la_meme_graine_rend_les_memes_mondes_et_un_autre_rang_un_autre() {
    let games = games(CardBook::shared().unwrap());
    let state = main_phase(&games[0]);
    let reading = drawn(&games[0], state, 0);
    let worlds = reading.worlds(11, 3).unwrap();

    assert_eq!(reading.worlds(11, 3).unwrap(), worlds);
    assert_ne!(worlds[0], worlds[1]);
    assert_ne!(reading.worlds(12, 1).unwrap()[0], worlds[0]);
    // Le hasard de la suite est celui du monde, jamais celui de la partie.
    assert_ne!(worlds[0].state.seed, state.seed);
    assert_ne!(worlds[0].state.seed, worlds[1].state.seed);
}

/// Un monde ne lit rien de caché : deux parties qu'on ne distingue pas du siège donnent les mêmes mondes.
#[test]
fn le_deck_battu_autrement_donne_les_memes_mondes() {
    let games = games(CardBook::shared().unwrap());
    let state = main_phase(&games[0]);
    let mut other = state.clone();
    let zones = &mut other.seats[1].zones;
    zones.deck.reverse();
    std::mem::swap(&mut zones.deck[0], &mut zones.hand[0]);
    other.seed = Some(99);
    other.random_draws.dice += 4;

    assert_eq!(
        drawn(&games[0], state, 0).worlds(5, 4).unwrap(),
        drawn(&games[0], &other, 0).worlds(5, 4).unwrap()
    );
}

/// Sur 4 000 mondes, une case attend une centaine de tirages : chacune reçoit entre la moitié et une fois et demie sa part.
#[test]
fn chaque_carte_non_vue_tombe_a_chaque_place_a_parts_egales() {
    let games = games(CardBook::shared().unwrap());
    for game in &games {
        let (least, most) = drawn(game, main_phase(game), 0).spread(3, 4_000).unwrap().unwrap();
        assert!(least > 0.5 && most < 1.5, "de {least:.2} à {most:.2} de l'attendu");
    }
}

#[test]
fn un_monde_se_joue_jusqu_a_sa_fin() {
    let games = games(CardBook::shared().unwrap());
    for game in &games {
        for world in drawn(game, main_phase(game), 0).worlds(1, 5).unwrap() {
            for behaviour in [CpuBehaviour::Baseline, CpuBehaviour::Random] {
                let (_, end) =
                    whole_game::play_unrecorded(&world.state, [behaviour; 2], "un monde", MAX_TURNS).unwrap();
                assert!(end.result.is_some());
            }
        }
    }
}

/// Un Program du siège 1 remis sous son deck pendant que son effet dure, une première fois passée d'une carte que le siège 0
/// ne voit nulle part, et un voleur parti : trois faits publics, que chaque monde porte justes.
#[test]
fn un_monde_porte_les_faits_que_les_deux_joueurs_ont_vus() {
    let games = games(CardBook::shared().unwrap());
    let game = &games[0];
    let mut state = main_phase(game).clone();
    // Un effet attend : la Main Phase ne se demande pas pendant ce temps (10.11.1).
    state.request = None;
    let turn = state.turn;
    let card = state.seats[1].zones.hand.remove(0);
    let source = EffectSource {
        id: card.id.clone(),
        card: card.card.slug().to_owned(),
        owner: 1,
        seat: None,
        zone: None,
        face_up: true,
        power: None,
    };
    state.seats[1].zones.deck.push(card.clone());
    let effects = &mut state.effects;
    effects.lasting.push(LastingEffect {
        source: source.clone(),
        controller: 1,
        line: 0,
        at: "effects.0".to_owned(),
        cards: vec![card.id.clone()],
        amount: None,
        duration: EffectDuration::ThisTurn,
        while_: None,
        turn,
    });
    effects.sequence += 1;
    effects.pending.push(EffectInstance {
        id: effects.sequence,
        controller: 1,
        source,
        line: 0,
        trigger: None,
        node: None,
        bound: Vec::new(),
        thief: Some(DepartedThief {
            zone: ZoneKind::Field,
            power: 7,
        }),
    });
    let slug = state.seats[1].zones.hand[0].card.slug().to_owned();
    state.effects.once_per_turn = vec![TurnMark {
        card: slug,
        line: 0,
        seat: 1,
        about: None,
        turn,
    }];

    for world in drawn(game, &state, 0).worlds(2, 50).unwrap() {
        assert_eq!(world.state.seats[1].zones.deck.last(), Some(&card));
        assert_eq!(world.state.effects, state.effects);
    }
}

/// *Pepe Najarro* demande au siège 1 quelles Legends MERC redresser, dont une est face cachée : l'offre ne la lui montre pas (3.4.1,
/// ADR 0921). Le premier monde tiré tient donc toujours, et les deux Legends face cachée y échangent leurs places.
#[test]
fn une_legend_merc_face_cachee_n_est_pas_offerte_et_ses_places_se_tirent() {
    let book = CardBook::shared().unwrap();
    let mut state = state::read(CURRENT, include_str!("search-merc-legends.json").trim()).unwrap();
    let offered = |state: &GameState| {
        let offer = Referee::new(Chance::Seeded).offer(state).unwrap().unwrap();
        let pieces = offer.actions().iter().flat_map(|action| action.designates().to_vec());
        pieces.collect::<BTreeSet<String>>()
    };
    let named = |ids: &[&str]| ids.iter().map(|id| (*id).to_owned()).collect::<BTreeSet<String>>();
    assert_eq!(offered(&state), named(&["s1-l1"]));

    let [first, second] = deck::of_state(&state, book).unwrap();
    let drawn = Drawn {
        book,
        decks: [&first, &second],
        state: &state,
        viewer: 1,
    };
    let worlds = drawn.worlds(3, 50).unwrap();
    assert!(worlds.iter().all(|world| world.refused == 0));
    let merc = |world: &World| world.state.seats[1].zones.legends[0].id.clone();
    let places: BTreeSet<String> = worlds.iter().map(merc).collect();
    assert_eq!(places, named(&["s1-l2", "s1-l3"]));

    state.seats[1].zones.legends[0].face_up = true;
    assert_eq!(offered(&state), named(&["s1-l1", "s1-l3"]));
}

/// Une demande que le siège 1 ne tient dans aucun monde : le tirage renonce avec le refus du moteur, il ne rend jamais un
/// monde qui ne se joue pas.
#[test]
fn une_demande_qu_aucun_monde_ne_tient_est_refusee() {
    let book = CardBook::shared().unwrap();
    let games = games(book);
    let mut state = main_phase(&games[0]).clone();
    state.request = Some(PendingRequest {
        seat: 1,
        kind: RequestKind::OrderEffects,
    });
    let reading = Reading::of(&state, book, Some(0), None).unwrap();
    let input = SearchInput::of(&reading, [&games[0].decks[0], &games[0].decks[1]]).unwrap();
    let refused = Worlds::of(&input, 1).draw().unwrap_err();

    assert!(refused.to_string().starts_with("empty_offer"), "{refused}");
}
