//! Ce que la recherche lit (cyberpunk E15/1.1) : sur chaque état de deux des 81 parties de référence, rien de ce qui est
//! caché au siège n'y change un octet ([`twin`]) ; puis les cas que ces parties ne montrent pas. Les 81 parties entières et
//! les fixtures sont lues par `make cyberpunk-rust-search-check`.

#[path = "../src/bin/corpus/twin.rs"]
mod twin;

use engine_cyberpunk::cards::CardBook;
use engine_cyberpunk::chance::Chance;
use engine_cyberpunk::deck::{self, GameDeck};
use engine_cyberpunk::referee::Referee;
use engine_cyberpunk::reference::BEHAVIOURS;
use engine_cyberpunk::search::SearchInput;
use engine_cyberpunk::setup::{self, Imposed};
use engine_cyberpunk::state::{self, CURRENT, EffectInstance, EffectSource, GameState, ZoneKind};
use engine_cyberpunk::view::Reading;
use engine_cyberpunk::whole_game::{self, MAX_TURNS};
use serde_json::Value;
use twin::{Proof, Tally};

/// Deux des 81 parties, leurs listes recopiées (`counted-games.json`) : les decks, et chaque état.
struct Game<'a> {
    decks: [GameDeck<'a>; 2],
    states: Vec<GameState>,
}

fn games(book: &CardBook) -> Vec<Game<'_>> {
    let data: Value = serde_json::from_str(include_str!("counted-games.json")).unwrap();
    let deck = |name: &Value| deck::read(data["lists"][name.as_str().unwrap()].as_str().unwrap(), book).unwrap();
    let games = data["games"].as_array().unwrap().iter();

    games
        .map(|game| {
            let decks = [deck(&game["lists"][0]), deck(&game["lists"][1])];
            let origin = setup::origin(&decks[0], &decks[1], game["seed"].as_i64());
            let whole = whole_game::play(origin.clone(), Imposed::NOTHING, BEHAVIOURS, true, "", MAX_TURNS).unwrap();
            assert!(whole.fingerprint.starts_with(game["fingerprint"].as_str().unwrap()));
            let left = whole.trace.unwrap().into_iter().map(|entry| {
                let entry: Value = serde_json::from_str(&entry).unwrap();
                state::read(CURRENT, &entry["state"].to_string()).unwrap()
            });

            Game {
                decks,
                states: std::iter::once(origin).chain(left).collect(),
            }
        })
        .collect()
}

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
        source: EffectSource {
            id: card.id.clone(),
            card: card.card.slug().to_owned(),
            owner: 1,
            seat: None,
            zone: None,
            face_up: true,
            power: None,
        },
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
