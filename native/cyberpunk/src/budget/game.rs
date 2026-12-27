//! Une partie de la mesure, regardée décision par décision, et la ligne qu'elle laisse au journal.

use std::collections::{BTreeMap, HashMap};
use std::time::Instant;

use serde::{Deserialize, Serialize};
use sha2::{Digest, Sha256};

use crate::count::Watch;
use crate::deck::GameDeck;
use crate::policy::{CpuSeats, PolicyAnswer};
use crate::referee::Guard;
use crate::request::Offer;
use crate::search::SearchSettings;
use crate::setup;
use crate::state::GameState;
use crate::whole_game;

/// Ce qu'une partie a donné au siège étudié.
#[derive(Debug, Clone, Copy, Default, PartialEq, Eq, Serialize, Deserialize)]
#[serde(rename_all = "camelCase")]
pub enum Outcome {
    Win,
    Draw,
    Loss,
    /// La partie n'a pas de résultat : [`Game::interrupted`] dit pourquoi.
    #[default]
    Interrupted,
}

#[derive(Debug, Clone, Default, PartialEq, Serialize, Deserialize)]
#[serde(rename_all = "camelCase")]
pub struct Game {
    pub series: String,
    pub rank: usize,
    pub seed: i64,
    /// Celle du siège 0, puis celle du siège 1.
    pub lists: [String; 2],
    /// Le siège étudié.
    pub seat: usize,
    /// Combien de parties se jouaient à la fois.
    pub threads: usize,
    pub outcome: Outcome,
    /// Si le siège étudié a joué premier (7.5).
    pub first: Option<bool>,
    pub turns: i64,
    /// Les douze premiers caractères du SHA-256 de l'origine, des faits et de la fin.
    pub fingerprint: String,
    pub interrupted: Option<String>,
    pub micros: u64,
    /// Les décisions du siège 0, puis celles du siège 1.
    pub searches: [Searches; 2],
}

/// Les décisions qu'un siège a cherchées : celles où il avait au moins deux actions.
#[derive(Debug, Clone, Default, PartialEq, Serialize, Deserialize)]
#[serde(rename_all = "camelCase")]
pub struct Searches {
    /// Le temps de chacune, dans l'ordre : la réponse du comportement, de l'état à l'action, sans le HTTP de `decide`.
    pub micros: Vec<u64>,
    /// Les tirages [sans fin](crate::search::mcts#sans-fin) de toutes.
    pub unfinished: u64,
    /// Celles où deux [exemplaires](copies) d'une carte en main se partagent les tirages, et celles où les réunir aurait donné
    /// une autre action.
    pub split: u32,
    pub changed: u32,
}

impl Game {
    /// Joue la partie que `self` décrit. `search` : les réglages de chaque siège, `None` pour `baseline`.
    pub fn play(mut self, decks: [&GameDeck<'_>; 2], search: [Option<SearchSettings>; 2]) -> Game {
        let mut watch = Clock {
            asked: Instant::now(),
            searches: Default::default(),
        };
        let origin = setup::origin(decks[0], decks[1], Some(self.seed));
        let name = format!("{}, rang {}", self.series, self.rank);
        let started = Instant::now();
        let played = whole_game::play_watched(&origin, CpuSeats::each(search), &mut watch, &name);
        self.micros = micros(started);
        self.searches = watch.searches;
        match played {
            Err(interrupted) => self.interrupted = Some(format!("{interrupted:?}")),
            Ok((facts, end)) => {
                let seat = self.seat as i64;
                self.outcome = match end.result.as_ref().and_then(|result| result.winner) {
                    None => Outcome::Draw,
                    Some(winner) if winner == seat => Outcome::Win,
                    Some(_) => Outcome::Loss,
                };
                self.first = end.first_player.map(|first| first == seat);
                self.turns = end.turn;
                let digest = Sha256::digest(whole_game::write_unrecorded(&origin, &facts, &end));
                self.fingerprint = digest[..6].iter().map(|byte| format!("{byte:02x}")).collect();
            }
        }

        self
    }

    /// La même, sans ce qui dépend de la machine.
    pub fn untimed(&self) -> Game {
        let mut game = self.clone();
        (game.micros, game.threads) = (0, 0);
        for searches in &mut game.searches {
            searches.micros.iter_mut().for_each(|micros| *micros = 0);
        }

        game
    }
}

fn micros(started: Instant) -> u64 {
    started.elapsed().as_micros() as u64
}

struct Clock {
    asked: Instant,
    searches: [Searches; 2],
}

impl Watch for Clock {
    fn asked(&mut self) {
        self.asked = Instant::now();
    }

    fn choosing(&mut self, state: &GameState, offer: &Offer, answer: &PolicyAnswer) -> Result<(), Guard> {
        let micros = micros(self.asked);
        let Some(scores) = &answer.scores else { return Ok(()) };
        let scores = scores
            .iter()
            .map(|score| (score.action_id.as_str(), score.count.playouts()));
        let copies = copies(state, offer, &answer.action_id, &scores.collect());
        let searches = &mut self.searches[offer.request().seat as usize];
        searches.micros.push(micros);
        searches.unfinished += u64::from(answer.unfinished);
        searches.split += u32::from(copies.split);
        searches.changed += u32::from(copies.changed);

        Ok(())
    }
}

#[derive(Debug, PartialEq, Eq)]
pub(super) struct Copies {
    pub split: bool,
    pub changed: bool,
}

/// Les actions qui ne diffèrent que par l'exemplaire d'une même carte de la main du siège demandé, réunies : plusieurs d'entre
/// elles ont-elles des tirages, et l'action la plus essayée serait-elle une autre ? À égalité de tirages, celle qui a été jouée la
/// garde. Lu de l'offre et des notes, sans rien demander à [la clef de la recherche](crate::search) qui les réunit : seuls des
/// exemplaires qu'elle distingue peuvent encore se partager les tirages.
pub(super) fn copies(state: &GameState, offer: &Offer, chosen: &str, playouts: &HashMap<&str, u32>) -> Copies {
    let hand = &state.seats[offer.request().seat as usize].zones.hand;
    let slugs: HashMap<&str, &str> = hand.iter().map(|card| (card.id.as_str(), card.card.slug())).collect();
    // Le genre, ce qui n'est pas en main dans son ordre, puis les cartes de la main par leur nom : un ensemble de cibles n'a pas d'ordre.
    let of = |action: &crate::request::LegalAction| {
        let (held, others): (Vec<&str>, Vec<&str>) = action
            .designates()
            .iter()
            .map(String::as_str)
            .partition(|piece| slugs.contains_key(piece));
        let mut held: Vec<&str> = held.into_iter().map(|piece| slugs[piece]).collect();
        held.sort_unstable();

        format!("{}|{}|{}", action.kind().as_str(), others.join(","), held.join(","))
    };
    let mut groups: BTreeMap<String, (u32, u32)> = BTreeMap::new();
    let mut played = String::new();
    for action in offer.actions() {
        let group = of(action);
        if action.id() == chosen {
            played.clone_from(&group);
        }
        let playouts = playouts.get(action.id()).copied().unwrap_or_default();
        let (tried, sum) = groups.entry(group).or_default();
        *tried += u32::from(playouts > 0);
        *sum += playouts;
    }
    let kept = groups.get(&played).map_or(0, |(_, sum)| *sum);

    Copies {
        split: groups.values().any(|(tried, _)| *tried > 1),
        changed: groups.values().any(|(_, sum)| *sum > kept),
    }
}
