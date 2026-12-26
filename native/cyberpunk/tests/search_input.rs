//! Ce que la recherche lit (cyberpunk E15/1.1) : sur chaque état de deux des 81 parties de référence, rien de ce qui est
//! caché au siège n'y change un octet ([`twin`]) ; puis les cas que ces parties ne montrent pas. Les 81 parties entières et
//! les fixtures sont lues par `make cyberpunk-rust-search-check`.

#[path = "../src/bin/corpus/twin.rs"]
mod twin;

mod played;

use engine_cyberpunk::cards::CardBook;
use engine_cyberpunk::chance::Chance;
use engine_cyberpunk::deck::GameDeck;
use engine_cyberpunk::referee::Referee;
use engine_cyberpunk::search::SearchInput;
use engine_cyberpunk::state::{
    CardInstance, DepartedThief, EffectDuration, EffectInstance, EffectSource, GameState, LastingEffect, TurnMark,
    ZoneKind,
};
use engine_cyberpunk::view::Reading;
use played::{Game, games};
use serde_json::Value;
use twin::{Proof, Tally};

/// L'entrée du siège, sans offre, et ce que `read` en dit.
fn read<T>(
    state: &GameState,
    viewer: Option<i64>,
    decks: [&GameDeck<'_>; 2],
    read: impl Fn(&SearchInput) -> T,
) -> Result<T, String> {
    let book = CardBook::shared().unwrap();
    let reading = Reading::of(state, book, viewer, None).unwrap();

    SearchInput::of(&reading, decks)
        .map(|input| read(&input))
        .map_err(|guard| guard.to_string())
}

/// Le premier état d'une partie où le siège 1 a une carte vendue ce tour.
fn after_a_sale<'a, 'b>(games: &'b [Game<'a>]) -> (&'b Game<'a>, GameState) {
    let sold = |state: &&GameState| state.seats[1].sold_this_turn.is_some();
    let found = games
        .iter()
        .find_map(|game| Some((game, game.states.iter().find(sold)?.clone())));

    found.expect("une vente du siège 1")
}

#[test]
fn ce_qui_est_cache_au_siege_ne_change_pas_un_octet_de_son_entree() {
    let book = CardBook::shared().unwrap();
    let referee = Referee::new(Chance::for_game(Some(0), None).unwrap());
    let mut tally = Tally::default();
    for game in games(book) {
        let proof = Proof {
            book,
            referee: &referee,
            decks: [&game.decks[0], &game.decks[1]],
        };
        for (rank, state) in game.states.iter().enumerate() {
            tally.add(proof.of(state).unwrap_or_else(|why| panic!("état {rank}, {why}")));
        }
    }

    // La preuve a bien battu des cartes différentes, que l'adversaire voit.
    assert_eq!(tally.twins, 2 * tally.readings);
    assert!(tally.offers > 0);
    assert!(tally.other_cards * 10 > tally.twins * 9, "{tally:?}");
    assert!(tally.told_apart * 2 > tally.twins, "{tally:?}");
}

#[test]
fn a_l_origine_tout_est_cache_et_se_tire_de_sa_liste() {
    let book = CardBook::shared().unwrap();
    for game in games(book) {
        let decks = [&game.decks[0], &game.decks[1]];
        read(&game.states[0], Some(0), decks, |input| {
            assert_eq!(input.viewer(), 0);
            assert!(input.actions().is_empty());
            for (owner, deck) in (0..).zip(decks) {
                let unseen = input.unseen(owner);
                let slugs = |cards: &[&engine_cyberpunk::cards::Card]| -> Vec<String> {
                    cards.iter().map(|card| card.printed.slug.clone()).collect()
                };
                let told = |cards: &[engine_cyberpunk::search::UnseenCard]| -> Vec<String> {
                    cards.iter().map(|one| one.card.clone()).collect()
                };
                assert_eq!(told(&unseen.legends.cards), slugs(&deck.legends));
                assert_eq!(told(&unseen.main.cards), slugs(&deck.main));
                assert_eq!(unseen.legends.hidden_in(ZoneKind::Legends), 3);
                assert_eq!(unseen.main.hidden_in(ZoneKind::Deck), deck.main.len());
                assert_eq!(unseen.main.places[0].name, format!("s{owner}-deck-00"));
            }
        })
        .unwrap();
    }
}

#[test]
fn sa_main_est_vue_celle_de_l_autre_est_comptee() {
    let games = games(CardBook::shared().unwrap());
    let (game, state) = after_a_sale(&games);
    let hands = [0, 1].map(|seat: usize| state.seats[seat].zones.hand.len());
    for viewer in [0, 1] {
        let hidden = read(&state, Some(viewer), [&game.decks[0], &game.decks[1]], |input| {
            [0, 1].map(|owner| input.unseen(owner).main.hidden_in(ZoneKind::Hand))
        });
        let mut expected = hands;
        expected[viewer as usize] = 0;
        assert_eq!(hidden, Ok(expected));
    }
}

/// La vue sert `soldThisTurn` par son identité ; remise au deck, la carte vendue s'y suivrait.
#[test]
fn une_carte_vendue_remise_au_deck_se_nomme_par_sa_place() {
    let games = games(CardBook::shared().unwrap());
    let (game, mut state) = after_a_sale(&games);
    let decks = [&game.decks[0], &game.decks[1]];
    let id = state.seats[1].sold_this_turn.clone().unwrap();
    let sold = |state: &GameState| {
        let entry = read(state, Some(0), decks, |input| input.write()).unwrap();
        let entry: Value = serde_json::from_str(&entry).unwrap();
        entry["state"]["seats"][1]["soldThisTurn"].as_str().unwrap().to_owned()
    };
    assert_eq!(sold(&state), id);

    let zones = &mut state.seats[1].zones;
    let at = zones.eddies.iter().position(|card| card.id == id).unwrap();
    let mut card = zones.eddies.remove(at);
    card.face_up = false;
    card.state = None;
    zones.deck.push(card);
    let last = zones.deck.len() - 1;
    assert_eq!(sold(&state), format!("s1-deck-{last:02}"));
}

/// 4.14.2 : la carte d'un Program en cours de jeu n'est dans aucune zone ; son effet la montre, elle n'est pas non vue.
#[test]
fn un_program_en_cours_de_jeu_est_vu() {
    let games = games(CardBook::shared().unwrap());
    let (game, mut state) = after_a_sale(&games);
    let card = state.seats[1].zones.hand.remove(0);
    state.effects.pending.push(EffectInstance {
        id: 1,
        controller: 1,
        source: program(&card),
        line: 0,
        trigger: None,
        node: None,
        bound: Vec::new(),
        thief: None,
    });
    let unseen = read(&state, Some(0), [&game.decks[0], &game.decks[1]], |input| {
        input.unseen(1).main.cards.iter().any(|one| one.id == card.id)
    });
    assert_eq!(unseen, Ok(false));
}

#[test]
fn une_lecture_sans_siege_ou_d_autres_listes_sont_refusees() {
    let games = games(CardBook::shared().unwrap());
    let (game, state) = after_a_sale(&games);
    let [first, second] = &game.decks;
    let refused = |viewer, decks| read(&state, viewer, decks, |_| ()).unwrap_err();

    assert!(refused(None, [first, second]).starts_with("search_without_seat"));
    assert!(refused(Some(0), [second, first]).starts_with("not_these_lists"));
}

/// La source d'un Program joué : hors de toute zone, face visible (4.14.2).
fn program(card: &CardInstance) -> EffectSource {
    EffectSource {
        id: card.id.clone(),
        card: card.card.slug().to_owned(),
        owner: card.owner,
        seat: None,
        zone: None,
        face_up: true,
        power: None,
    }
}

/// Un Program joué par le siège 1, remis sous son deck, dont l'effet « ce tour » dure : comme Pyramid Song.
fn after_a_lasting_program(state: &mut GameState) -> CardInstance {
    let card = state.seats[1].zones.hand.remove(0);
    state.seats[1].zones.deck.push(card.clone());
    state.effects.lasting.push(LastingEffect {
        source: program(&card),
        controller: 1,
        line: 0,
        at: "effects.0".to_owned(),
        cards: Vec::new(),
        amount: None,
        duration: EffectDuration::ThisTurn,
        while_: None,
        turn: state.turn,
    });

    card
}

#[test]
fn la_carte_d_un_effet_qui_dure_se_lit_au_deck_et_redevient_non_vue_quand_il_finit() {
    let games = games(CardBook::shared().unwrap());
    let (game, mut state) = after_a_sale(&games);
    let decks = [&game.decks[0], &game.decks[1]];
    let card = after_a_lasting_program(&mut state);
    let place = format!("s1-deck-{:02}", state.seats[1].zones.deck.len() - 1);
    let told = |state: &GameState| {
        read(state, Some(0), decks, |input| {
            let unseen = input.unseen(1);
            let known = unseen.known.iter();
            let known: Vec<_> = known
                .map(|one| (one.place.name.clone(), one.card.id.clone(), one.card.card.clone()))
                .collect();
            let drawn = unseen.main.cards.iter().any(|one| one.id == card.id);
            let to_fill = unseen.main.places.iter().any(|one| one.name == place);

            (known, drawn, to_fill)
        })
        .unwrap()
    };

    let slug = card.card.slug().to_owned();
    assert_eq!(
        told(&state),
        (vec![(place.clone(), card.id.clone(), slug)], false, false)
    );

    state.effects.lasting.clear();
    assert_eq!(told(&state), (Vec::new(), true, true));
}

#[test]
fn une_premiere_fois_passee_entre_sauf_quand_elle_parle_d_une_piece_cachee() {
    let games = games(CardBook::shared().unwrap());
    let (game, mut state) = after_a_sale(&games);
    let hidden = state.seats[1].zones.hand[0].clone();
    let seen = state.seats[0].zones.hand[0].id.clone();
    let mark = |about: Option<&str>| TurnMark {
        card: hidden.card.slug().to_owned(),
        line: 0,
        seat: 1,
        about: about.map(str::to_owned),
        turn: 3,
    };
    state.effects.once_per_turn = vec![mark(None), mark(Some(&seen)), mark(Some(&hidden.id))];
    let entry = read(&state, Some(0), [&game.decks[0], &game.decks[1]], |input| input.write()).unwrap();
    let entry: Value = serde_json::from_str(&entry).unwrap();
    let marks = entry["state"]["effects"]["oncePerTurn"].as_array().unwrap();

    let abouts: Vec<Option<&str>> = marks.iter().map(|mark| mark["about"].as_str()).collect();
    assert_eq!(abouts, [None, Some(seen.as_str())]);
}

#[test]
fn la_derniere_power_d_un_voleur_parti_entre() {
    let games = games(CardBook::shared().unwrap());
    let (game, mut state) = after_a_sale(&games);
    let card = state.seats[1].zones.hand.remove(0);
    state.effects.pending.push(EffectInstance {
        id: 4,
        controller: 1,
        source: program(&card),
        line: 0,
        trigger: None,
        node: None,
        bound: Vec::new(),
        thief: Some(DepartedThief {
            zone: ZoneKind::Field,
            power: 7,
        }),
    });
    let entry = read(&state, Some(0), [&game.decks[0], &game.decks[1]], |input| input.write()).unwrap();
    let entry: Value = serde_json::from_str(&entry).unwrap();

    assert_eq!(
        entry["departed"],
        serde_json::json!([{"effect": 4, "zone": "field", "power": 7}])
    );
}
