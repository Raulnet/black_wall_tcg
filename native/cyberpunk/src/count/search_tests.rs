//! Les comptes d'une recherche : une décision comptée à la main, puis une partie jouée dont les notes, gardées une à une par un
//! autre observateur, refont chaque compte par un autre chemin.

use std::collections::BTreeMap;
use std::num::NonZeroU32;

use super::search::{Compared, Estimate, SeatSearch};
use super::tests::games;
use super::*;
use crate::policy::{CpuBehaviour, CpuSeats, Score};
use crate::search::{Count, SearchSettings};
use crate::whole_game;

fn score(action: &str, [wins, draws, losses]: [u32; 3]) -> Score {
    Score {
        action_id: action.to_owned(),
        count: Count { wins, draws, losses },
    }
}

/// `[décisions, tirages, gagnés, nuls, estimations]`.
fn five(estimate: Estimate) -> [i64; 5] {
    [
        estimate.decisions,
        estimate.playouts,
        estimate.won,
        estimate.drawn,
        estimate.estimates,
    ]
}

#[test]
fn la_meilleure_ecartee_est_la_plus_essayee_des_autres_et_un_exemplaire_reuni_n_en_est_pas_une() {
    // `play b` est un exemplaire que la clef réunit à `play a` : aucun tirage. `gamble`, gagné une fois sur une, est à 100 %.
    let scores = [
        score("play a", [5, 1, 1]),
        score("play b", [0, 0, 0]),
        score("gamble", [1, 0, 0]),
        score("pass", [1, 0, 2]),
        score("sell", [2, 0, 1]),
    ];
    let compared = Compared::of(&scores, "play a");
    // (5 + 1/2) / 7 = 78,571… % ; `pass` et `sell` à égalité de tirages : la première. 1/3 = 33,33 %.
    assert_eq!(five(compared.chosen), [1, 7, 5, 1, 7857]);
    assert_eq!(five(compared.rejected), [1, 3, 1, 0, 3333]);

    // Rien que des exemplaires réunis : aucune alternative, et non une alternative à 0 %.
    let alone = Compared::of(&scores[..2], "play a");
    assert_eq!(five(alone.rejected), [0; 5]);
    assert_eq!(alone.chosen, compared.chosen);
}

#[test]
fn deux_decisions_pesent_autant_quel_que_soit_le_nombre_de_leurs_tirages() {
    let mut seat = Compared::of(&[score("a", [1, 0, 0]), score("b", [0, 0, 1])], "a");
    let longer = Compared::of(&[score("a", [10, 0, 30]), score("b", [5, 0, 15])], "a");
    seat.add(longer);

    // 100 % et 25 % font 62,5 % de moyenne, quand 11 tirages gagnés sur 41 en feraient 26,8 %.
    assert_eq!(five(seat.chosen), [2, 41, 11, 0, 12_500]);
    assert_eq!(five(seat.rejected), [2, 21, 5, 0, 2_500]);
}

/// Chaque décision cherchée : le siège, la demande, `(tour, genre, carte)`, et les notes de l'action choisie puis des autres.
type KeptDecision = (i64, String, (i64, String, Option<String>), Count, Vec<Count>);

#[derive(Default)]
struct Kept(Vec<KeptDecision>);

impl Watch for Kept {
    fn choosing(&mut self, state: &GameState, offer: &Offer, answer: &PolicyAnswer) -> Result<(), Guard> {
        let Some(scores) = &answer.scores else { return Ok(()) };
        let action = offer.actions().iter().find(|one| one.id() == answer.action_id).unwrap();
        let card = card_of(state, offer, action)?.map(str::to_owned);
        let (chosen, others): (Vec<&Score>, Vec<&Score>) =
            scores.iter().partition(|score| score.action_id == answer.action_id);
        self.0.push((
            offer.request().seat,
            crate::request::request_str(offer.request().kind).to_owned(),
            (state.turn, action.kind().as_str().to_owned(), card),
            chosen[0].count,
            others.iter().map(|score| score.count).collect(),
        ));

        Ok(())
    }
}

const PLAYOUTS: u32 = 6;

fn played(origin: &GameState, behaviours: [CpuBehaviour; 2], deck: i64) -> (GameCount, Kept) {
    let settings = SearchSettings::of(NonZeroU32::new(PLAYOUTS).unwrap());
    let seats = CpuSeats::new(behaviours, Some(settings)).unwrap();
    let mut watch = (Counter::of(deck).unwrap(), Kept::default());
    let (_, end) = whole_game::play_watched(origin, seats, &mut watch, "").unwrap();

    (watch.0.settled(&end).unwrap(), watch.1)
}

/// Une partie `mcts` contre `mcts` : chaque ligne de chaque siège est la somme des notes gardées pour elle.
#[test]
fn les_comptes_d_une_partie_sont_la_somme_de_ses_notes() {
    let (origin, _) = games().swap_remove(0);
    let (count, Kept(kept)) = played(&origin, [CpuBehaviour::Mcts; 2], 0);
    let search = &count.position.search;
    for (seat, counted) in [(0, &search.deck), (1, &search.opponent)] {
        let own: Vec<_> = kept.iter().filter(|one| one.0 == seat).collect();
        assert!(own.len() > 10);
        for (request, row) in &counted.requests {
            let decisions = own.iter().filter(|one| one.1 == **request).count() as i64;
            assert_eq!(
                [row.decisions, row.playouts],
                [decisions, decisions * i64::from(PLAYOUTS)]
            );
        }
        let mut rows = BTreeMap::new();
        for (_, _, name, chosen, others) in &own {
            let row: &mut [[i64; 5]; 2] = rows.entry(name.clone()).or_default();
            let most = others.iter().map(Count::playouts).max().unwrap_or(0);
            let rejected = others.iter().find(|one| most > 0 && one.playouts() == most);
            for (side, count) in [(0, Some(chosen)), (1, rejected)] {
                let Some(count) = count else { continue };
                let share = (f64::from(count.wins) + f64::from(count.draws) / 2.0) / f64::from(count.playouts());
                let one = [1, count.playouts().into(), count.wins.into(), count.draws.into()];
                let one = [one[0], one[1], one[2], one[3], (share * 10_000.0).round() as i64];
                (0..5).for_each(|at| row[side][at] += one[at]);
            }
        }
        let written: BTreeMap<_, _> = counted
            .choices
            .iter()
            .map(|((turn, kind, card), row)| {
                let name = (*turn, (*kind).to_owned(), card.clone());
                (name, [five(row.chosen), five(row.rejected)])
            })
            .collect();
        assert_eq!(written, rows);
        holds_together(counted);
    }
    // Le grain est celui d'`actions` : jamais plus de choix cherchés que de choix.
    for ((turn, kind, card), row) in &search.deck.choices {
        let kind = &count.position.actions[*turn as usize].kinds[kind];
        let acts = card.as_ref().map_or(kind.acts, |card| kind.cards[card]);
        assert!((1..=acts.chosen).contains(&row.chosen.decisions));
    }
}

/// Les effets optionnels ne sont que les choix `apply_effect` et `decline_effect`, tous tours réunis.
fn holds_together(seat: &SeatSearch) {
    let decisions: i64 = seat.requests.values().map(|row| row.decisions).sum();
    assert_eq!(
        decisions,
        seat.choices.values().map(|row| row.chosen.decisions).sum::<i64>()
    );
    let (mut applied, mut declined) = (BTreeMap::new(), BTreeMap::new());
    for ((_, kind, card), row) in &seat.choices {
        let into = match *kind {
            "apply_effect" => &mut applied,
            "decline_effect" => &mut declined,
            _ => continue,
        };
        into.entry(card.clone().unwrap())
            .or_insert_with(Compared::default)
            .add(*row);
    }
    for (card, effect) in &seat.optional_effects {
        assert_eq!(applied.remove(card).unwrap_or_default(), effect.applied);
        assert_eq!(declined.remove(card).unwrap_or_default(), effect.declined);
    }
    assert!(applied.is_empty() && declined.is_empty());
}

#[test]
fn un_siege_qui_ne_cherche_pas_ne_compte_rien_et_le_deck_etudie_donne_le_nom() {
    let (origin, _) = games().swap_remove(0);
    let behaviours = [CpuBehaviour::Mcts, CpuBehaviour::Baseline];
    let (as_deck, _) = played(&origin, behaviours, 0);
    let (as_opponent, _) = played(&origin, behaviours, 1);

    assert_eq!(as_deck.position.search.opponent, SeatSearch::default());
    assert_eq!(as_opponent.position.search.deck, SeatSearch::default());
    assert_eq!(as_deck.position.search.deck, as_opponent.position.search.opponent);
    assert!(!as_deck.position.search.deck.choices.is_empty());
}
