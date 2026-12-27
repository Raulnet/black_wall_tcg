//! La recherche décide (cyberpunk E15/2.2) : sur des demandes de deux parties de `baseline`, [ce qu'une décision
//! doit](decided#ce-qui-est-tenu), rejeu et jumeaux compris ; puis une position où une seule action gagne tout de suite, et
//! ce qui ne se cherche pas. Un choix de chaque genre par partie du corpus est tenu par `make cyberpunk-rust-decision-check`.

#[path = "../src/bin/corpus/decided.rs"]
mod decided;
#[allow(dead_code)] // la preuve de l'entrée (1.1) y est aussi, que `search_input.rs` joue
#[path = "../src/bin/corpus/twin.rs"]
mod twin;

mod played;

use std::collections::BTreeMap;
use std::num::NonZeroU32;

use decided::Asked;
use engine_cyberpunk::cards::CardBook;
use engine_cyberpunk::chance::Chance;
use engine_cyberpunk::invariants;
use engine_cyberpunk::policy::CpuBehaviour;
use engine_cyberpunk::referee::Referee;
use engine_cyberpunk::request::Offer;
use engine_cyberpunk::search::{self, Count, SearchInput, SearchSettings};
use engine_cyberpunk::state::{GameEnd, GameState, Readiness, RequestKind};
use engine_cyberpunk::view::Reading;
use engine_cyberpunk::whole_game::{self, Interrupted, MAX_TURNS};
use played::{Game, games};

fn asked<'a>(game: &'a Game<'a>, state: &'a GameState) -> Asked<'a> {
    Asked {
        book: CardBook::shared().unwrap(),
        decks: [&game.decks[0], &game.decks[1]],
        state,
    }
}

fn budget(playouts: u32) -> NonZeroU32 {
    NonZeroU32::new(playouts).unwrap()
}

/// Combien d'actions la demande ouverte offre, zéro sans demande.
fn offered(state: &GameState) -> usize {
    let offer = Referee::new(Chance::Seeded).offer(state).unwrap();

    offer.map_or(0, |offer| offer.actions().len())
}

/// Overtime, six Gigs partout : la seule Unit prête du siège 0 vole le septième en attaquant (1.11, 1.13). S'il passe, les deux
/// Units prêtes du siège 1, prises au dessus de son deck, en font autant. Les autres actions retardent l'attaque.
fn one_attack_from_winning(game: &Game) -> GameState {
    let asked = |state: &&GameState| {
        let request = state.request.as_ref();
        state.turn == 7 && request.is_some_and(|request| request.kind == RequestKind::MainPhase)
    };
    let mut state = game.states.iter().find(asked).expect("la Main Phase du tour 7").clone();
    let fixers: Vec<_> = state
        .seats
        .iter_mut()
        .flat_map(|seat| std::mem::take(&mut seat.zones.fixer))
        .collect();
    state.overtime = true;
    state.empty_fixer_turns = 2;
    let [first, second] = state.seats.as_mut_slice() else {
        unreachable!("deux sièges")
    };
    first.zones.gig.push(second.zones.gig.remove(0));
    second.zones.gig.extend(fixers);
    first.zones.field[0].state = Some(Readiness::Spent);
    for mut unit in second.zones.deck.drain(..2).collect::<Vec<_>>() {
        unit.face_up = true;
        unit.state = Some(Readiness::Ready);
        second.zones.field.push(unit);
    }
    assert_eq!((first.zones.gig.len(), second.zones.gig.len()), (6, 6));
    assert_eq!(invariants::messages(&invariants::violations(&state)), [""; 0]);

    state
}

#[test]
fn la_meme_graine_rend_les_memes_comptes_quoi_qu_il_y_ait_de_cache() {
    let games = games(CardBook::shared().unwrap());
    let mut kinds = BTreeMap::new();
    let mut others = 0;
    for game in &games {
        let mut choices: BTreeMap<&str, Vec<&GameState>> = BTreeMap::new();
        for state in game.states.iter().filter(|state| offered(state) > 1) {
            let kind = state.request.as_ref().unwrap().kind.as_str();
            choices.entry(kind).or_default().push(state);
        }
        for (kind, states) in choices {
            let state = states[states.len() / 2];
            let (_, twins) = asked(game, state)
                .held(budget(12), 5)
                .unwrap_or_else(|why| panic!("`{kind}` : {why}"));
            others += twins;
            *kinds.entry(kind).or_insert(0) += 1;
        }
    }

    assert!(kinds.len() > 5, "{kinds:?}");
    assert!(others > kinds.len(), "{others} jumeaux portent d'autres cartes");
}

#[test]
fn une_autre_graine_rend_d_autres_comptes() {
    let games = games(CardBook::shared().unwrap());
    let state = one_attack_from_winning(&games[0]);
    let asked = asked(&games[0], &state);

    assert_ne!(
        asked.decide(budget(60), 1).unwrap().tried,
        asked.decide(budget(60), 2).unwrap().tried
    );
}

/// Au budget publié, 200 tirages, et quelle que soit la graine parmi cinq.
#[test]
fn la_seule_action_qui_gagne_tout_de_suite_est_choisie_a_200_tirages() {
    let games = games(CardBook::shared().unwrap());
    let state = one_attack_from_winning(&games[0]);
    let turn = state.turn;
    // `baseline` la joue aussi, tôt ou tard dans ce tour : la partie s'y finit.
    let (_, end) = whole_game::play_unrecorded(&state, [CpuBehaviour::Baseline; 2], "", MAX_TURNS).unwrap();
    let result = end.result.unwrap();
    assert_eq!(
        (end.turn, result.winner, result.cause),
        (turn, Some(0), GameEnd::Overtime)
    );

    for seed in 1..=5 {
        let decision = asked(&games[0], &state).decide(budget(200), seed).unwrap();
        let attacks = decision
            .tried
            .iter()
            .filter(|one| one.action.id().starts_with("attack:"));
        assert_eq!(attacks.count(), 1);
        assert!(decision.tried.len() > 10);
        assert_eq!(
            decision.action().id(),
            "attack:s0-m07,s1-gig",
            "graine {seed} : {:?}",
            decision.tried
        );
        let count = decision.tried[decision.chosen].count;
        assert_eq!((count.draws, count.losses), (0, 0));
    }
}

/// Deux exemplaires d'une carte de la main qu'une demande offre de jouer, et l'état d'après le premier joué s'il offre encore le
/// second dans le même tour.
fn both_copies(state: &GameState) -> Option<([String; 2], GameState)> {
    let referee = Referee::new(Chance::Seeded);
    let offer = referee.offer(state).unwrap()?;
    let seat = offer.request().seat;
    let hand = &state.seats[seat as usize].zones.hand;
    let copies = hand.iter().enumerate().flat_map(|(at, one)| {
        let others = hand[at + 1..].iter().filter(move |other| other.card == one.card);
        others.map(move |other| {
            ["play_unit:", "play_program:"].map(|kind| [one, other].map(|card| format!("{kind}{}", card.id)))
        })
    });
    let offers = |offer: &Offer, id: &String| offer.actions().iter().any(|action| action.id() == id);

    copies.flatten().find_map(|mut pair| {
        if !pair.iter().all(|id| offers(&offer, id)) {
            return None;
        }
        pair.sort();
        let mut after = referee.answer(state, seat, &pair[0]).unwrap().state;
        while let Some(step) = referee.advance(&after).unwrap() {
            after = step.state;
        }
        let again = referee.offer(&after).unwrap()?;

        (after.turn == state.turn && again.request().seat == seat && offers(&again, &pair[1])).then_some((pair, after))
    })
}

/// La réunion vaut pour UNE décision : le premier exemplaire joué, le second s'offre et s'essaie à la suivante.
#[test]
fn deux_exemplaires_en_main_sont_une_seule_action_et_se_jouent_tous_les_deux() {
    let games = games(CardBook::shared().unwrap());
    let states = games
        .iter()
        .flat_map(|game| game.states.iter().map(move |state| (game, state)));
    let (game, state, ([first, second], after)) = states
        .into_iter()
        .find_map(|(game, state)| both_copies(state).map(|both| (game, state, both)))
        .expect("deux exemplaires jouables dans un même tour");
    let playouts = |state: &GameState, id: &str| {
        let (decision, _) = asked(game, state).held(budget(60), 9).unwrap();
        let tried = decision.tried.iter().find(|one| one.action.id() == id).unwrap();
        tried.count.playouts()
    };

    assert!(playouts(state, &first) > 0);
    assert_eq!(playouts(state, &second), 0);
    assert!(playouts(&after, &second) > 0);
}

#[test]
fn une_seule_action_offerte_se_rend_sans_chercher() {
    let games = games(CardBook::shared().unwrap());
    let states = games
        .iter()
        .flat_map(|game| game.states.iter().map(move |state| (game, state)));
    let (game, state) = states
        .into_iter()
        .find(|(_, state)| offered(state) == 1)
        .expect("une demande à une seule action");
    let decision = asked(game, state).decide(budget(1_000_000), 3).unwrap();

    assert_eq!((decision.tried.len(), decision.chosen, decision.unfinished), (1, 0, 0));
    assert_eq!(decision.tried[0].count, Count::default());
}

/// Un budget plus petit que l'offre laisse des actions sans tirage, et leur somme est encore le budget.
#[test]
fn un_budget_d_un_tirage_joue_l_action_essayee() {
    let games = games(CardBook::shared().unwrap());
    let state = one_attack_from_winning(&games[0]);
    let (decision, _) = asked(&games[0], &state).held(budget(1), 4).unwrap();

    assert_eq!(decision.tried[decision.chosen].count.playouts(), 1);
}

#[test]
fn sans_demande_a_ce_siege_ou_sans_constante_utilisable_la_recherche_refuse() {
    let games = games(CardBook::shared().unwrap());
    let state = one_attack_from_winning(&games[0]);
    let refused = |interrupted: Interrupted| match interrupted {
        Interrupted::Guard(guard) => guard.to_string(),
        Interrupted::Defect(defect) => defect,
    };
    let reading = Reading::of(&state, CardBook::shared().unwrap(), Some(1), None).unwrap();
    let input = SearchInput::of(&reading, [&games[0].decks[0], &games[0].decks[1]]).unwrap();
    let error = search::decide(&input, SearchSettings::of(budget(10)), 1).unwrap_err();
    assert!(refused(error).starts_with("search_without_request"));

    for exploration in [f64::NAN, f64::INFINITY, -1.0] {
        let settings = SearchSettings {
            playouts: budget(10),
            exploration,
        };
        let refusal = asked(&games[0], &state).read(&state, |input| {
            Ok(refused(search::decide(input, settings, 1).unwrap_err()))
        });
        assert!(refusal.unwrap().starts_with("search_exploration"));
    }
}
