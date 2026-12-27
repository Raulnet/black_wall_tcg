use std::collections::{BTreeMap, HashMap, HashSet};

use super::game::{Copies, Game, Outcome, copies};
use super::*;
use crate::request::{ActionKind, LegalAction, Offer, PendingRequest};
use crate::state::RequestKind;
use crate::whole_game::{self, MAX_TURNS};

fn lists(book: &CardBook) -> Vec<GameDeck<'_>> {
    let data: Value = serde_json::from_str(include_str!("../../tests/counted-games.json")).unwrap();
    let lists = data["lists"].as_object().unwrap().values();

    lists
        .map(|text| deck::read(text.as_str().unwrap(), book).unwrap())
        .collect()
}

fn measure(book: &CardBook, games: u32) -> Measure<'_> {
    let decks = lists(book);
    let mut volume = BudgetMeasure::default();
    volume.against_baseline.playouts50 = games;

    Measure {
        names: (0..decks.len()).map(|list| format!("liste {list}")).collect(),
        decks,
        series: series(&volume),
        exploration: 1.5,
    }
}

/// Une liste ajoutée au dossier n'entre pas dans la mesure, et une liste qui manque la refuse.
#[test]
fn les_listes_de_la_mesure_sont_figees() {
    let book = CardBook::shared().unwrap();
    let data: Value = serde_json::from_str(include_str!("../../tests/counted-games.json")).unwrap();
    let text = data["lists"].as_object().unwrap().values().next().unwrap();
    let plugins = std::env::temp_dir().join(format!("budget-lists-{}", std::process::id()));
    let folder = plugins.join(reference::DECKS);
    std::fs::create_dir_all(&folder).unwrap();
    for name in LISTS.iter().chain(&["a_new_list", "zz_new_list"]) {
        std::fs::write(folder.join(format!("{name}.txt")), text.as_str().unwrap()).unwrap();
    }
    let read = || Measure::read(&plugins, &Value::Null, book).map(|measure| (measure.names, measure.decks.len()));

    assert_eq!(read().unwrap(), (LISTS.map(str::to_owned).to_vec(), LISTS.len()));
    std::fs::remove_file(folder.join("yyr.txt")).unwrap();
    assert!(read().unwrap_err().starts_with("yyr : "));
    std::fs::remove_dir_all(&plugins).unwrap();
}

/// Un bloc joue chaque liste deux fois de chaque côté, une fois à chaque siège ; neuf blocs jouent toutes les paires.
#[test]
fn un_bloc_repartit_les_listes_et_les_sieges() {
    for block in 0..10 {
        let games: Vec<Pairing> = (block * BLOCK..(block + 1) * BLOCK)
            .map(|rank| Pairing::of(rank, 9))
            .collect();
        for side in 0..2 {
            let mut seats: BTreeMap<usize, Vec<usize>> = BTreeMap::new();
            games
                .iter()
                .for_each(|game| seats.entry(game.lists[side]).or_default().push(game.seat));
            assert_eq!(seats.len(), 9);
            assert!(
                seats
                    .values()
                    .all(|seats| seats.iter().sum::<usize>() == 1 && seats.len() == 2)
            );
        }
        for (one, other) in games[..9].iter().zip(&games[9..]) {
            assert_eq!((one.lists, one.seed), (other.lists, other.seed));
        }
    }
    let pairs: HashSet<[usize; 2]> = (0..9 * BLOCK).map(|rank| Pairing::of(rank, 9).lists).collect();
    assert_eq!(pairs.len(), 81);
}

/// Sièges échangés, le même siège gagne le jet : chacun des deux joueurs d'une paire le gagne donc une fois. `baseline` choisit
/// toujours de commencer (7.5.2), donc qui joue premier dit qui l'a gagné.
#[test]
fn les_deux_parties_d_une_paire_ont_le_meme_jet() {
    let book = CardBook::shared().unwrap();
    let decks = lists(book);
    let first = |rank| {
        let pairing = Pairing::of(rank, decks.len());
        let mut lists = pairing.lists;
        if pairing.seat == 1 {
            lists.reverse();
        }
        let origin = crate::setup::origin(&decks[lists[0]], &decks[lists[1]], Some(pairing.seed));
        let (_, end) = whole_game::play_unrecorded(&origin, reference::BEHAVIOURS, "", MAX_TURNS).unwrap();
        (pairing.seat, end.first_player.unwrap())
    };
    let mut won = HashSet::new();
    for block in 0..10 {
        for pair in 0..decks.len() {
            let rank = 2 * block * decks.len() + pair;
            let ((seat, toss), (swapped, again)) = (first(rank), first(rank + decks.len()));
            assert_eq!((seat, toss), (1 - swapped, again));
            won.insert(toss);
        }
    }
    assert_eq!(won.len(), 2);
}

#[test]
fn le_volume_par_defaut_est_le_moyen() {
    let volumes = series(&BudgetMeasure::default()).map(|one| (one.name(), one.games));

    assert_eq!(volumes.iter().map(|(_, games)| games).sum::<usize>(), 1_152);
    assert_eq!(volumes[3], ("5000/baseline".to_owned(), 36));
    assert_eq!(volumes[4], ("200/50".to_owned(), 180));
    assert!(volumes.iter().all(|(_, games)| games % BLOCK == 0));
}

/// Une partie de la mesure est celle que `whole_game` joue, chaque décision de `mcts` et d'elle seule chronométrée ; rejouée,
/// c'est la même.
#[test]
fn une_partie_regardee_est_la_meme() {
    let book = CardBook::shared().unwrap();
    let measure = measure(book, 1);
    let job = Job {
        series: Series {
            playouts: 3,
            rival: Some(2),
            games: 1,
        },
        rank: 1,
    };
    let game = measure.game(job, 1);

    assert_eq!(game.untimed(), measure.game(job, 4).untimed());
    assert_ne!(game.outcome, Outcome::Interrupted);
    assert!(
        game.searches
            .iter()
            .all(|one| one.micros.len() > 5 && (one.split, one.changed) == (0, 0))
    );

    let pairing = Pairing::of(1, measure.decks.len());
    let settings = |playouts| SearchSettings {
        playouts: NonZeroU32::new(playouts).unwrap(),
        exploration: 1.5,
    };
    let mut budgets = [Some(settings(3)), Some(settings(2))];
    let mut decks = pairing.lists.map(|list| &measure.decks[list]);
    if pairing.seat == 1 {
        budgets.reverse();
        decks.reverse();
    }
    let origin = crate::setup::origin(decks[0], decks[1], Some(pairing.seed));
    let seats = crate::policy::CpuSeats::each(budgets);
    let (_, end) = whole_game::play_unrecorded(&origin, seats, "", MAX_TURNS).unwrap();
    assert_eq!(
        (game.turns, game.first),
        (end.turn, end.first_player.map(|first| first as usize == pairing.seat))
    );
}

#[test]
fn les_exemplaires_d_une_carte_en_main_se_reunissent() {
    let book = CardBook::shared().unwrap();
    let decks = lists(book);
    let mut state = crate::setup::origin(&decks[0], &decks[0], Some(1));
    let zones = &mut state.seats[0].zones;
    let slug = |at: usize| zones.deck[at].card.slug().to_owned();
    let twin = (1..zones.deck.len()).find(|at| slug(*at) == slug(0)).unwrap();
    let other = (1..zones.deck.len()).find(|at| slug(*at) != slug(0)).unwrap();
    let hand: Vec<_> = [0, twin, other].iter().map(|at| zones.deck[*at].clone()).collect();
    zones.hand = hand.clone();
    let act = |card: usize| LegalAction::new(ActionKind::SellForTurn, vec![hand[card].id.clone()]).unwrap();
    let request = PendingRequest {
        seat: 0,
        kind: RequestKind::MainPhase,
    };
    let offer =
        |cards: &[usize]| Offer::new(request.clone(), cards.iter().map(|card| act(*card)).collect(), None).unwrap();
    let ids: Vec<String> = (0..3).map(|card| act(card).id().to_owned()).collect();
    let count = |each: [u32; 3]| -> HashMap<&str, u32> { ids.iter().map(String::as_str).zip(each).collect() };
    let played = |chosen: usize, cards: &[usize], each| copies(&state, &offer(cards), &ids[chosen], &count(each));
    let judged = |cards: &[usize], each| played(2, cards, each);

    let said = |split, changed| Copies { split, changed };
    assert_eq!(judged(&[0, 1, 2], [30, 30, 40]), said(true, true));
    assert_eq!(judged(&[0, 1, 2], [20, 20, 40]), said(true, false));
    assert_eq!(judged(&[0, 2], [40, 0, 60]), said(false, false));
    // Ce que la recherche écrit d'exemplaires réunis.
    assert_eq!(played(0, &[0, 1, 2], [60, 0, 40]), said(false, false));
}

/// Coupée puis reprise, une mesure ne rejoue rien ; ses parties se rejouent ; un journal d'une autre constante est refusé.
#[test]
fn une_mesure_se_reprend_et_se_rejoue() {
    let book = CardBook::shared().unwrap();
    let mut measure = measure(book, 3);
    measure.series[0].playouts = 2;
    let folder = std::env::temp_dir().join(format!("budget-{}", std::process::id()));
    let file = folder.join("games.jsonl");
    let options = |limit| Options {
        threads: 2,
        pass: Duration::from_secs(60),
        pause: Duration::ZERO,
        limit,
        budget: 2,
    };
    measure.play(&file, options(1)).unwrap();
    let first = std::fs::read_to_string(&file).unwrap();
    measure.play(&file, options(9)).unwrap();
    let all = std::fs::read_to_string(&file).unwrap();

    assert!(all.starts_with(&first));
    assert_eq!((first.lines().count(), all.lines().count()), (2, 4));
    measure.replay(&file, options(9)).unwrap();
    assert!(measure.tables(&file).unwrap().contains("| 2/baseline | 3 | 3 |"));

    let mut games: Vec<Game> = all
        .lines()
        .skip(1)
        .map(|line| serde_json::from_str(line).unwrap())
        .collect();
    games[1].turns += 1;
    let lines: Vec<String> = games.iter().map(|game| serde_json::to_string(game).unwrap()).collect();
    std::fs::write(&file, format!("{{}}\n{}\n", lines.join("\n"))).unwrap();
    assert!(
        measure
            .replay(&file, options(9))
            .unwrap_err()
            .contains("une autre partie")
    );
    std::fs::write(&file, &all).unwrap();
    measure.exploration = 1.0;
    assert!(measure.play(&file, options(9)).unwrap_err().contains("le supprimer"));
    std::fs::remove_dir_all(&folder).unwrap();
}
