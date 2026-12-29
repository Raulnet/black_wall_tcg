//! Une partie ENTIÈRE jouée sans aucun aller-retour avec le PHP (cyberpunk E11/4.2) — la boucle de
//! `Game\Measure\GameMeasure::play()` : un pas imposé tant que l'arbitre en rend un, sinon le siège demandé répond par
//! son comportement, jusqu'au résultat.
//!
//! <a id="empreinte"></a>
//! **L'empreinte** est celle du PHP : le SHA-256 de `json_encode(origine)` puis, entrée par entrée, de
//! `{"step": …, "state": …}` pour un pas et `{"fact": …, "state": …}` pour une réponse, l'état sans sa version.
//! `document/engine/measure.md` en publie les douze premiers caractères par paire. Une simulation la refuse
//! ([`play_unrecorded`], fiche E13/1.2) : la même partie, aucun état écrit ni haché en route.
//!
//! <a id="la-borne"></a>
//! **La borne** : une partie sans fin après [`MAX_TURNS`] tours est un défaut du moteur ou de la politique, jamais une
//! longue partie ; de même un moteur qui ne demande rien sans avoir fini, ou une politique qui répond hors de son
//! offre. Le PHP LÈVE dans chacun de ces cas ; ici, [`Interrupted::Defect`].
//!
//! <a id="la-duree"></a>
//! **La durée du moteur** ([`WholeGame::engine`], fiche 4.4) compte ce que `Game\Measure\EngineSpeed` compte du PHP
//! pour une partie entière : l'arbitre bâti, les pas, les offres, les réponses du comportement et la liste des faits, de
//! l'origine au résultat. Le temps de la trace — chaque état écrit en JSON, haché, gardé — en est retiré : la partie en
//! a besoin pour son empreinte, `EngineSpeed` n'en tient pas. Les listes lues et l'origine bâtie sont avant, le
//! `result` écrit est après.

use std::time::{Duration, Instant};

use serde::Serialize;
use sha2::{Digest, Sha256};

use crate::chance::Chance;
use crate::count::{Counter, GameCount, Plays, SeatPlays, Unwatched, ValueCount, Values, Watch};
use crate::fact::{Fact, FactPayload};
use crate::policy::{CpuSeats, PolicyError, Respondent};
use crate::referee::{Advanced, Guard, Referee, StepPayload, Unserved, Versioned};
use crate::setup::Imposed;
use crate::state::{GameState, to_php_json};

/// `GameMeasure::MAX_TURNS`.
pub const MAX_TURNS: i64 = 200;

/// Une partie jouée jusqu'à son résultat.
#[derive(Debug, Clone, PartialEq)]
pub struct WholeGame {
    pub origin: GameState,
    pub facts: Vec<Fact>,
    pub end: GameState,
    /// Le SHA-256 hexadécimal de la trace ([l'empreinte](#empreinte)).
    pub fingerprint: String,
    /// Chaque entrée de la trace, déjà écrite, quand elle est demandée.
    pub trace: Option<Vec<String>>,
    /// Le temps du moteur seul ([ce qu'il compte](#la-duree)).
    pub engine: Duration,
}

/// Pourquoi une partie n'arrive pas à son résultat.
#[derive(Debug, Clone, PartialEq, Eq)]
pub enum Interrupted {
    /// Une garde nommée : le moteur a joué jusqu'à un état ou une forme qu'il ne sert pas.
    Guard(Guard),
    /// Ce que le PHP lève : la borne dépassée, un moteur arrêté sans fin, une réponse hors de l'offre.
    Defect(String),
}

impl From<Unserved> for Interrupted {
    fn from(unserved: Unserved) -> Interrupted {
        match unserved {
            Unserved::Guard(Guard::Raised(raised)) => Interrupted::Defect(raised.message),
            Unserved::Guard(guard) => Interrupted::Guard(guard),
            Unserved::Chance(error) => Interrupted::Defect(error.to_string()),
        }
    }
}

impl From<PolicyError> for Interrupted {
    fn from(error: PolicyError) -> Interrupted {
        Interrupted::Defect(error.message)
    }
}

/// Une entrée de la trace : ce qui a bougé, puis l'état laissé.
#[derive(Serialize)]
#[serde(untagged)]
enum Entry<'a> {
    Step {
        step: StepPayload<'a>,
        state: &'a GameState,
    },
    Answer {
        fact: FactPayload<'a>,
        state: &'a GameState,
    },
}

/// La trace en cours : hachée au fil de la partie, gardée seulement si elle est demandée.
struct Trace {
    hash: Sha256,
    entries: Option<Vec<String>>,
    /// Ce que la trace a coûté jusqu'ici, à retirer de [la durée du moteur](#la-duree).
    spent: Duration,
}

impl Trace {
    fn of(origin: &GameState, keep: bool) -> Trace {
        let started = Instant::now();
        Trace {
            hash: Sha256::new_with_prefix(to_php_json(origin)),
            entries: keep.then(Vec::new),
            spent: started.elapsed(),
        }
    }

    /// `watch` dit ce que l'entrée a fondé : écrit à côté d'elle, jamais haché — l'empreinte est celle de la partie seule.
    fn push<W: Watch>(&mut self, entry: &Entry<'_>, watch: &W) {
        let started = Instant::now();
        let mut written = to_php_json(entry);
        self.hash.update(&written);
        if let Some(entries) = &mut self.entries {
            if let Some(noted) = watch.noted() {
                written.pop(); // l'accolade fermante, remise après ces clefs
                written.push(',');
                written.push_str(&noted);
                written.push('}');
            }
            entries.push(written);
        }
        self.spent += started.elapsed();
    }

    fn fingerprint(self) -> (String, Option<Vec<String>>) {
        let digest = self.hash.finalize();
        (digest.iter().map(|byte| format!("{byte:02x}")).collect(), self.entries)
    }
}

/// Joue l'origine jusqu'à son résultat, chaque siège répondant par son comportement, et prend [l'empreinte](#empreinte). `seats` :
/// deux comportements, ou un [`CpuSeats`] quand l'un d'eux cherche.
/// `imposed` dit ce que les sièges et la graine n'y décident pas, [`Imposed::NOTHING`] hors d'une campagne. `pair` nomme la
/// partie dans un défaut ; `max_turns` est [`MAX_TURNS`] hors des tests.
pub fn play(
    origin: GameState,
    imposed: Imposed,
    seats: impl Into<CpuSeats>,
    keep_trace: bool,
    pair: &str,
    max_turns: i64,
) -> Result<WholeGame, Interrupted> {
    record(
        origin,
        imposed,
        seats.into(),
        keep_trace,
        &mut Unwatched,
        pair,
        max_turns,
    )
}

/// La partie de [`play`], sa trace gardée, et à côté de chaque entrée [les liens réels](crate::count) qu'elle fonde : ses clefs
/// `links` et `brought`, et ce qu'elle prend à l'adversaire, `counters`, écrites quand il y en a. Son empreinte est la même.
pub(crate) fn play_linked(
    origin: GameState,
    imposed: Imposed,
    seats: CpuSeats,
    pair: &str,
) -> Result<WholeGame, Interrupted> {
    let mut watch = Plays::of(&origin, true).map_err(Unserved::from)?;

    record(origin, imposed, seats, true, &mut watch, pair, MAX_TURNS)
}

fn record<W: Watch>(
    origin: GameState,
    imposed: Imposed,
    seats: CpuSeats,
    keep_trace: bool,
    watch: &mut W,
    pair: &str,
    max_turns: i64,
) -> Result<WholeGame, Interrupted> {
    let started = Instant::now();
    let mut trace = Trace::of(&origin, keep_trace);
    let (facts, end) = run(&origin, imposed, seats, Some(&mut trace), watch, pair, max_turns)?;
    let engine = started.elapsed().saturating_sub(trace.spent);
    let (fingerprint, trace) = trace.fingerprint();

    Ok(WholeGame {
        origin,
        facts,
        end,
        fingerprint,
        trace,
        engine,
    })
}

/// La même partie, rien d'imposé, sans empreinte ni trace : aucun état n'est écrit ni haché. Ses faits et sa fin, ceux de [`play`].
pub fn play_unrecorded(
    origin: &GameState,
    seats: impl Into<CpuSeats>,
    pair: &str,
    max_turns: i64,
) -> Result<(Vec<Fact>, GameState), Interrupted> {
    run(
        origin,
        Imposed::NOTHING,
        seats.into(),
        None,
        &mut Unwatched,
        pair,
        max_turns,
    )
}

/// La partie de [`play_unrecorded`], regardée par `watch` : la mesure du budget (cyberpunk E15/4.1) y chronomètre chaque décision.
pub(crate) fn play_watched<W: Watch>(
    origin: &GameState,
    seats: CpuSeats,
    watch: &mut W,
    pair: &str,
) -> Result<(Vec<Fact>, GameState), Interrupted> {
    run(origin, Imposed::NOTHING, seats, None, watch, pair, MAX_TURNS)
}

/// Une partie sans empreinte ni trace, et les [comptes](crate::count) du deck que joue le siège `deck` (0 ou 1). C'est
/// l'entrée d'une campagne : `imposed` est la variante qu'elle joue.
pub fn play_counted(
    origin: &GameState,
    imposed: Imposed,
    seats: impl Into<CpuSeats>,
    deck: i64,
    pair: &str,
    max_turns: i64,
) -> Result<(Vec<Fact>, GameState, GameCount), Interrupted> {
    let mut counter = Counter::of(deck).map_err(Unserved::from)?;
    let (facts, end) = run(origin, imposed, seats.into(), None, &mut counter, pair, max_turns)?;
    let count = counter.settled(&end).map_err(Unserved::from)?;

    Ok((facts, end, count))
}

/// La partie de [`play_counted`], et les [values](crate::count::Values) de ses deux sièges à chaque fin de tour (cyberpunk
/// E16/2.1), rangées du point de vue du siège `deck`. Mêmes faits, même fin, mêmes comptes.
pub fn play_valued(
    origin: &GameState,
    imposed: Imposed,
    seats: impl Into<CpuSeats>,
    deck: i64,
    pair: &str,
    max_turns: i64,
) -> Result<(Vec<Fact>, GameState, GameCount, ValueCount), Interrupted> {
    let mut watch = (
        Counter::of(deck).map_err(Unserved::from)?,
        Values::of(origin).map_err(Unserved::from)?,
    );
    let (facts, end) = run(origin, imposed, seats.into(), None, &mut watch, pair, max_turns)?;
    let count = watch.0.settled(&end).map_err(Unserved::from)?;
    let values = watch.1.settled(&end, deck).map_err(Unserved::from)?;

    Ok((facts, end, count, values))
}

/// La partie de [`play_valued`], et ce que ses deux sièges y ont joué tour par tour ([`Plays`], cyberpunk E15/3.3), par numéro de
/// siège, avec ce que leurs cartes ont pris à l'adversaire si `counters`. Mêmes comptes, mêmes values.
pub(crate) fn play_turned(
    origin: &GameState,
    imposed: Imposed,
    seats: CpuSeats,
    deck: i64,
    counters: bool,
    pair: &str,
) -> Result<(GameCount, ValueCount, [SeatPlays; 2]), Interrupted> {
    let mut watch = (
        Counter::of(deck).map_err(Unserved::from)?,
        Plays::of(origin, counters).map_err(Unserved::from)?,
    );
    let (_facts, end) = run(origin, imposed, seats, None, &mut watch, pair, MAX_TURNS)?;
    let count = watch.0.settled(&end).map_err(Unserved::from)?;
    let (turns, values) = watch.1.settled(&end, deck).map_err(Unserved::from)?;

    Ok((count, values, turns))
}

/// La boucle, une seule pour toutes : les faits et l'état d'arrivée, chaque entrée confiée à la trace s'il y en a une.
/// `watch` la regarde sans rien y changer ; elle est compilée une fois par observateur
/// ([`crate::count`](crate::count#le-cout-nul)).
fn run<W: Watch>(
    origin: &GameState,
    imposed: Imposed,
    seats: CpuSeats,
    mut trace: Option<&mut Trace>,
    watch: &mut W,
    pair: &str,
    max_turns: i64,
) -> Result<(Vec<Fact>, GameState), Interrupted> {
    let chance = Chance::for_game(origin.seed, None)
        .and_then(|chance| imposed.chance(chance))
        .map_err(|error| Interrupted::Defect(error.to_string()))?;
    let referee = Referee::new(chance);
    let respondents = seats.respondents()?;
    let mut state = origin.clone();
    let mut facts = Vec::new();
    while state.result.is_none() {
        if state.turn > max_turns {
            return Err(Interrupted::Defect(format!(
                "{pair} : aucune fin après {max_turns} tours."
            )));
        }
        // L'état passe de main en main : la boucle le possède, aucun pas ni aucune réponse ne le recopie.
        let rested = match referee.advance_owned(state)? {
            Advanced::Taken(step) => {
                watch.stepped(&step).map_err(Unserved::from)?;
                if let Some(trace) = &mut trace {
                    let entry = Entry::Step {
                        step: step.payload(),
                        state: &step.state,
                    };
                    trace.push(&entry, watch);
                }
                state = step.state;
                continue;
            }
            Advanced::Rest(state) => state,
        };
        let (fact, after) = answer(&referee, imposed, &respondents, rested, watch, pair)?;
        if let Some(trace) = &mut trace {
            let entry = Entry::Answer {
                fact: fact.payload(),
                state: &after,
            };
            trace.push(&entry, watch);
        }
        facts.push(fact);
        state = after;
    }

    Ok((facts, state))
}

/// `GameMeasure::answer()` : l'offre de la demande ouverte, le choix du siège demandé, la réponse jugée. Une réponse imposée
/// remplace ce choix, et n'en est pas un pour `watch` ; elle est jugée comme une autre.
fn answer<W: Watch>(
    referee: &Referee,
    imposed: Imposed,
    respondents: &[Respondent; 2],
    state: GameState,
    watch: &mut W,
    pair: &str,
) -> Result<(Fact, GameState), Interrupted> {
    let offer = referee
        .offer(&state)
        .map_err(Unserved::from)?
        .ok_or_else(|| Interrupted::Defect(format!("{pair}: nothing asked, no step, no end — the engine stalls.")))?;
    let seat = offer.request().seat;
    let action = if let Some(answer) = imposed.answer(offer.request()) {
        answer.as_str().to_owned()
    } else {
        let respondent = if seat == 0 { &respondents[0] } else { &respondents[1] };
        watch.asked();
        let answer = respondent.answer(&state, &offer)?;
        watch.choosing(&state, &offer, &answer).map_err(Unserved::from)?;
        answer.action_id
    };
    let answer = referee.answer_owned(state, seat, &action)?;
    let reason = answer.verdict.reason().unwrap_or_default().to_owned();
    let fact = answer
        .fact
        .ok_or_else(|| Interrupted::Defect(format!("{pair}: a CPU seat answered off its offer: {reason}")))?;
    watch
        .answered(&fact, &answer.paid, &answer.state)
        .map_err(Unserved::from)?;

    Ok((fact, answer.state))
}

/// Le `result` de la route `play`, la trace à part : ses entrées sont déjà écrites.
#[derive(Serialize)]
struct PlayedPayload<'a> {
    origin: Versioned<'a>,
    facts: Vec<FactPayload<'a>>,
    end: Versioned<'a>,
    fingerprint: Option<&'a str>,
}

impl WholeGame {
    /// `{"origin", "facts", "end", "fingerprint", "trace"}`, à l'octet de `json_encode()`.
    pub fn write(&self) -> String {
        let trace = self.trace.as_deref();
        write(&self.origin, &self.facts, &self.end, Some(&self.fingerprint), trace)
    }
}

/// Le `result` d'une partie jouée sans empreinte ([`play_unrecorded`]) : les mêmes clefs, `fingerprint` et `trace` à
/// `null` — ce qui n'a pas été calculé ne ressemble jamais à une empreinte.
pub fn write_unrecorded(origin: &GameState, facts: &[Fact], end: &GameState) -> String {
    write(origin, facts, end, None, None)
}

fn write(
    origin: &GameState,
    facts: &[Fact],
    end: &GameState,
    fingerprint: Option<&str>,
    trace: Option<&[String]>,
) -> String {
    let mut written = to_php_json(&PlayedPayload {
        origin: Versioned::of(origin),
        facts: facts.iter().map(Fact::payload).collect(),
        end: Versioned::of(end),
        fingerprint,
    });
    written.pop(); // l'accolade fermante, remise après la trace
    written.push_str(",\"trace\":");
    match trace {
        None => written.push_str("null"),
        Some(entries) => {
            written.push('[');
            written.push_str(&entries.join(","));
            written.push(']');
        }
    }
    written.push('}');

    written
}
