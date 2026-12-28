//! Le CONTENU des routes de jeu de Cyberpunk TCG (cyberpunk E11/1.5) : ce que chaque route lit, vérifié, puis
//! ce que l'arbitre ([`Referee`]) en répond.
//!
//! Le document suivi est `src/Plugin/CyberpunkTCG/document/engine/http.md` (la forme commune, l'enveloppe et les
//! statuts, est `native/core/CONTRACT.md`). Chaque route lit son corps entièrement — clefs exactes, types, et l'état
//! par le contrat d'état de la fiche 1.2 ([`state::read_value`]) —, puis demande à l'arbitre : `200`, ou `422` pour un
//! refus de règle, écrit à l'octet comme le PHP ; une garde nommée, `400 invalid_state` ou `400 unserved_form`
//! ([`Guard`]). La route `play` joue la partie entière ([`whole_game`], fiche 4.2).

pub mod campaign;
mod concede;
mod decide;
mod journal;

use std::num::{NonZeroU32, NonZeroUsize};
use std::time::Instant;

use engine_core::{EngineRequest, GameRoute, Outcome, RawJson, Refusal, Tell};
use serde_json::{Map, Value};

use crate::cards::CardBook;
use crate::chance::{Chance, DrawList};
use crate::deck::{self, GameDeck};
use crate::policy::{CpuBehaviour, CpuSeats};
use crate::referee::{Guard, Referee, write_rest, write_state};
use crate::search::SearchSettings;
use crate::setup;
use crate::state::{self, GameState, to_php_json};
use crate::step::{self, By};
use crate::turn;
use crate::view::Reading;
use crate::whole_game::{self, Interrupted, MAX_TURNS};

/// La version du contenu des routes de Cyberpunk, `MAJEUR.MINEUR` — celle du document `http.md`.
pub const CONTENT: &str = "2.1";

/// `advance` : l'état d'où avancer d'un pas, et la déclaration d'une partie sans graine.
#[derive(Debug, Clone, PartialEq)]
pub struct StepRequest {
    pub state: GameState,
    /// `Declared\Declaration::toArray()` du PHP, `None` pour une partie à graine, lue entière en forme et traduite en
    /// rangs pour la mise en place ([`setup::declared_draws`]) : les jets, les ordres des piles et des mulligans.
    pub declared: Option<Map<String, Value>>,
}

/// `answer` : l'état, sa déclaration, le siège qui répond et l'identifiant de l'action qu'il prend.
#[derive(Debug, Clone, PartialEq)]
pub struct AnswerRequest {
    pub state: GameState,
    pub declared: Option<Map<String, Value>>,
    /// Tout entier : un siège qui n'est pas demandé est un refus de règle (`Offer::judge()`), pas une requête fausse.
    pub seat: i64,
    pub action: String,
}

/// `view` : l'état, le siège qui le lit et l'identifiant qu'il a composé depuis sa vue.
#[derive(Debug, Clone, PartialEq)]
pub struct ViewRequest {
    pub state: GameState,
    /// `None` : un appelant du serveur, qui lit l'état entier.
    pub seat: Option<i64>,
    pub action: Option<String>,
}

/// `step` : les deux états qu'un rang sépare, la déclaration, le siège qui lit et ce qui a écrit le rang.
#[derive(Debug, Clone, PartialEq)]
pub struct RankRequest {
    pub before: GameState,
    pub after: GameState,
    pub declared: Option<Map<String, Value>>,
    /// `None` : un appelant du serveur, à qui rien n'est caché.
    pub seat: Option<i64>,
    pub by: By,
}

/// Une liste de deck : son nom (le nom du fichier sans `.txt`, celui de `cyberpunk:game:measure`) et son texte.
#[derive(Debug, Clone, PartialEq)]
pub struct DeckList {
    pub name: String,
    pub list: String,
}

/// `origin` : les deux listes (siège 0 puis siège 1), et l'une de la graine ou de la déclaration, jamais les deux.
#[derive(Debug, Clone, PartialEq)]
pub struct OriginRequest {
    pub decks: [DeckList; 2],
    pub seed: Option<i64>,
    /// Sa forme est jugée ; ses ordres le sont contre l'origine, une fois les listes lues ([`serve_origin`]).
    pub declared: Option<Map<String, Value>>,
}

/// `play` : les deux listes (siège 0 puis siège 1), la graine, qui joue chaque siège, l'empreinte et la
/// trace demandées.
#[derive(Debug, Clone, PartialEq)]
pub struct PlayRequest {
    pub decks: [DeckList; 2],
    pub seed: i64,
    pub seats: CpuSeats,
    pub trace: bool,
    /// Vrai quand la requête n'en dit rien ; faux, aucun état n'est écrit ni haché en route (fiche E13/1.2).
    pub fingerprint: bool,
}

/// Une lecture qui échoue rend directement l'issue à renvoyer (`bad_request` ou `unreadable_state`).
type Read<T> = Result<T, Outcome>;

/// Lit le corps de la route, puis le sert. `ceiling` est le nombre de fils que la requête peut prendre : seule une campagne en
/// prend plus d'un, et elle seule se sert de `tell`, quand sa requête le demande.
pub fn handle(request: &EngineRequest, ceiling: NonZeroUsize, tell: &Tell<'_>) -> Outcome {
    let body = &request.body;
    let served = match request.route {
        GameRoute::Advance => advance(body).and_then(|read| serve_advance(&read)),
        GameRoute::Answer => answer(body).and_then(|read| serve_answer(&read)),
        GameRoute::LegalActions => legal_actions(body).and_then(|state| serve_offer(&state)),
        GameRoute::Play => play(body).and_then(|read| serve_play(&read)),
        GameRoute::Origin => origin(body).and_then(|read| serve_origin(&read)),
        GameRoute::View => view(body).and_then(|read| serve_view(&read)),
        GameRoute::Decide => decide::read(body).and_then(|read| decide::serve(&read)),
        GameRoute::Step => rank(body).and_then(|read| serve_step(&read)),
        GameRoute::Journal => journal::read(body).and_then(|read| journal::serve(&read)),
        GameRoute::Concede => concede::read(body).and_then(|read| concede::serve(&read)),
        GameRoute::Campaign => campaign::read(body)
            .and_then(|read| campaign::serve(&read, ceiling, campaign::every(body)?.map(|every| (every, tell)))),
    };

    served.unwrap_or_else(|outcome| outcome)
}

/// `Referee::advance()` : un pas pris → `200` ; un état au repos (aucun pas : une demande ouverte, ou la partie
/// finie) → `200` avec la forme `{"step":null,"skipped":[],"state":…}` (fiche 4.1, [`crate::referee::write_rest`]) ;
/// un tirage que la déclaration ne donne pas → `400 bad_request` : l'état et la déclaration envoyés ne sont pas ceux
/// d'une même partie (le PHP lève `UndeclaredDraw` ou `RefusedDraw`) ; un état sur lequel le PHP lève → `400
/// bad_request` avec le message de son exception (fiche 4.1) ; une garde → son erreur nommée.
fn serve_advance(read: &StepRequest) -> Read<Outcome> {
    let referee = Referee::new(chance(&read.state, read.declared.as_ref())?);
    let step = referee.advance(&read.state)?;

    Ok(answered(
        step.map_or_else(|| write_rest(&read.state), |step| step.write()),
    ))
}

/// `Referee::offer()` : `{"offer": …}` d'une demande portée ; `{"offer": null}` quand personne n'est demandé
/// (`LegalActions.php:46-48`, fiche 4.1).
fn serve_offer(state: &GameState) -> Read<Outcome> {
    let offer = resting(state)?.offer(state)?;

    Ok(answered(offer.map_or_else(
        || "{\"offer\":null}".to_owned(),
        |offer| format!("{{\"offer\":{}}}", offer.write()),
    )))
}

/// L'arbitre d'un état qu'on ne fait que lire. Une offre ne tire jamais : son hasard est celui de la graine, ou une
/// déclaration sans tirage.
fn resting(state: &GameState) -> Read<Referee> {
    Chance::for_game(state.seed, state.seed.is_none().then(DrawList::default))
        .map(Referee::new)
        .map_err(|error| bad_request(error.to_string()))
}

fn answered(result: String) -> Outcome {
    Outcome::Answered(RawJson::new(result))
}

/// `CyberpunkProjection::project()` (fiche E12/2.4) : ce que le siège voit de l'état. L'offre est lue une fois,
/// comme en PHP : un état sur lequel elle lève n'a pas de vue.
fn serve_view(read: &ViewRequest) -> Read<Outcome> {
    let referee = resting(&read.state)?;
    let book = CardBook::shared().ok_or_else(Guard::unreadable_cards)?;
    let offer = referee.offer(&read.state)?;
    let view = Reading::of(&read.state, book, read.seat, offer.as_ref())?.write(read.action.as_deref())?;

    Ok(answered(view))
}

/// `CyberpunkStepReplay::of()` (fiche E12/2.7) : `{"step": …}`, `null` quand le rejouer ne laisse pas l'état d'après — ou
/// quand rien ne donne les tirages d'une partie sans graine : sa déclaration absente, ou refusée contre son origine (le
/// PHP rattrape `SessionActionRefusedException`). Un tirage que la déclaration ne donne pas et un état sur lequel le PHP
/// lève restent `400 bad_request`, comme pour `advance`.
fn serve_step(read: &RankRequest) -> Read<Outcome> {
    let referee = chance(&read.before, read.declared.as_ref()).ok().map(Referee::new);
    let step = step::of(&read.before, &read.after, &read.by, referee.as_ref(), read.seat)?;

    Ok(answered(format!("{{\"step\":{}}}", to_php_json(&step))))
}

/// `Referee::answer()` : acceptée → `200` ; refusée par la règle → `422 refusal`, code `action_refused` ; un tirage que
/// la déclaration ne donne pas → `400 bad_request`, comme pour `advance` ; un état sur lequel le PHP lève → `400
/// bad_request` avec le message de son exception (fiche 4.1).
fn serve_answer(read: &AnswerRequest) -> Read<Outcome> {
    let referee = Referee::new(chance(&read.state, read.declared.as_ref())?);
    let answer = referee.answer(&read.state, read.seat, &read.action)?;
    if let Some(result) = answer.write() {
        return Ok(answered(result));
    }

    Ok(Outcome::Refused(Refusal {
        code: "action_refused".to_owned(),
        rule: answer.verdict.rule().map(str::to_owned),
        message: answer.verdict.reason().unwrap_or_default().to_owned(),
    }))
}

/// `GameOrigin::of()` des deux listes, sans prendre un pas → `200 {"state": …}` ; une liste refusée → `422 refusal`,
/// comme pour `play`. L'ordre des refus d'une partie déclarée est celui de `CyberpunkDeclaredGames::start()` : la forme
/// de la déclaration ([`origin`]), les listes, puis ses ordres contre l'origine (`DeclaredGame::of()`), en
/// `400 bad_request` avec le message de `DeclarationRefused`.
fn serve_origin(read: &OriginRequest) -> Read<Outcome> {
    let [first, second] = read_decks(&read.decks)?;
    let origin = setup::origin(&first, &second, read.seed);
    if let Some(declared) = &read.declared {
        setup::declared_draws(declared, &origin).map_err(bad_request)?;
    }

    Ok(answered(write_state(&origin)))
}

/// Les deux listes lues et tenues à 7.3 par `GameDeckReader`, le siège 0 d'abord : la première refusée est le refus.
fn read_decks(decks: &[DeckList; 2]) -> Read<[GameDeck<'static>; 2]> {
    let [first, second] = decks;

    Ok([read_deck(first)?, read_deck(second)?])
}

/// Une liste lue et tenue à 7.3 ; refusée → `422 deck_refused`.
fn read_deck(list: &DeckList) -> Read<GameDeck<'static>> {
    let book = turn::cards().ok_or_else(Guard::unreadable_cards)?;

    deck::read(&list.list, book).map_err(|refused| {
        Outcome::Refused(Refusal {
            code: "deck_refused".to_owned(),
            rule: refused.rule().map(str::to_owned),
            message: refused.to_string(),
        })
    })
}

/// `GameMeasure::play()` sur `GameOrigin::of()` des deux listes : la partie jouée jusqu'à son résultat → `200` ; une
/// liste que `GameDeckReader` refuse → `422 refusal`, code `deck_refused` ; une garde rencontrée en route → son
/// erreur nommée, un défaut du moteur puisque l'état est le sien. La durée du moteur
/// ([`whole_game::WholeGame::engine`]) part à côté du `result`.
///
/// # Panics
///
/// Sur un défaut du moteur ([`Interrupted::Defect`]), que le PHP lève : le core le rend en `500 engine_failure`, son
/// message dans le journal du service. L'état vient du moteur, jamais de l'appelant : ce n'est pas un `400`.
fn serve_play(read: &PlayRequest) -> Read<Outcome> {
    let [first, second] = read_decks(&read.decks)?;
    let origin = setup::origin(&first, &second, Some(read.seed));
    let [first, second] = &read.decks;
    let pair = format!("{} contre {}, graine {}", first.name, second.name, read.seed);
    let played = if read.fingerprint {
        whole_game::play(
            origin,
            setup::Imposed::NOTHING,
            read.seats,
            read.trace,
            &pair,
            MAX_TURNS,
        )
        .map(|game| (game.write(), game.engine))
    } else {
        let started = Instant::now();
        whole_game::play_unrecorded(&origin, read.seats, &pair, MAX_TURNS).map(|(facts, end)| {
            let engine = started.elapsed();
            (whole_game::write_unrecorded(&origin, &facts, &end), engine)
        })
    };
    match played {
        Ok((result, engine)) => Ok(Outcome::Measured {
            result: RawJson::new(result),
            engine,
            peak_memory: None,
        }),
        Err(Interrupted::Guard(guard)) => Err(guard.into()),
        Err(Interrupted::Defect(message)) => panic!("{message}"),
    }
}

pub fn advance(body: &Map<String, Value>) -> Read<StepRequest> {
    exact_keys(body, &["state", "declared"])?;
    let state = game_state(body)?;
    let declared = declared(body, &state)?;

    Ok(StepRequest { state, declared })
}

pub fn answer(body: &Map<String, Value>) -> Read<AnswerRequest> {
    exact_keys(body, &["state", "declared", "seat", "action"])?;
    let state = game_state(body)?;
    let declared = declared(body, &state)?;
    let seat = integer(body, "seat")?;
    let action = string(&body["action"], "action")?;

    Ok(AnswerRequest {
        state,
        declared,
        seat,
        action,
    })
}

/// `legal-actions` : l'état seul. Une offre ne tire jamais au hasard, elle n'a pas besoin de la déclaration.
pub fn legal_actions(body: &Map<String, Value>) -> Read<GameState> {
    exact_keys(body, &["state"])?;
    game_state(body)
}

/// `origin` : la graine OU la déclaration (`ChanceSource::for()`, avec son message), puis la forme de la déclaration.
pub fn origin(body: &Map<String, Value>) -> Read<OriginRequest> {
    exact_keys(body, &["decks", "seed", "declared"])?;
    let decks = deck_lists(body)?;
    let seed = match &body["seed"] {
        Value::Null => None,
        seed => Some(
            seed.as_i64()
                .ok_or_else(|| bad_request("« seed » est un entier ou null".to_owned()))?,
        ),
    };
    let declared = declaration(body)?;
    Chance::for_game(seed, declared.as_ref().map(|_| DrawList::default()))
        .map_err(|error| bad_request(error.to_string()))?;
    if let Some(declared) = &declared {
        setup::check_declaration(declared).map_err(bad_request)?;
    }

    Ok(OriginRequest { decks, seed, declared })
}

/// `view` : l'état, le siège qui lit (`null` : tout), et un identifiant à relire en identités (`null` : aucun).
pub fn view(body: &Map<String, Value>) -> Read<ViewRequest> {
    exact_keys(body, &["state", "seat", "action"])?;
    let state = game_state(body)?;
    let seat = reader(body)?;
    let action = match &body["action"] {
        Value::Null => None,
        action => Some(string(action, "action")?),
    };

    Ok(ViewRequest { state, seat, action })
}

/// Le siège qui lit : `0`, `1`, ou `null` pour un appelant du serveur, à qui rien n'est caché.
fn reader(body: &Map<String, Value>) -> Read<Option<i64>> {
    if body["seat"].is_null() {
        return Ok(None);
    }
    match integer(body, "seat")? {
        seat @ (0 | 1) => Ok(Some(seat)),
        other => Err(bad_request(format!("A seat is 0 or 1, not {other}."))),
    }
}

/// `step` : les deux états, la déclaration, le siège qui lit et `by`. Une graine ET une déclaration sont refusées comme
/// partout ; ni l'une ni l'autre est une question que la route sait répondre ([`serve_step`]).
pub fn rank(body: &Map<String, Value>) -> Read<RankRequest> {
    exact_keys(body, &["before", "after", "declared", "seat", "by"])?;
    let before = wrapped_state(body, "before")?;
    let after = wrapped_state(body, "after")?;
    let declared = declaration(body)?;
    if let Some(declared) = &declared {
        Chance::for_game(before.seed, Some(DrawList::default())).map_err(|error| bad_request(error.to_string()))?;
        setup::check_declaration(declared).map_err(bad_request)?;
    }
    let seat = reader(body)?;
    let by = by(&body["by"])?;

    Ok(RankRequest {
        before,
        after,
        declared,
        seat,
        by,
    })
}

/// Ce qui a écrit le rang : `imposed`, `answer` ou `concession`, chacune avec ses seules clefs.
fn by(value: &Value) -> Read<By> {
    let form = || bad_request("« by » est un objet dont « kind » vaut imposed, answer ou concession".to_owned());
    let Value::Object(by) = value else {
        return Err(form());
    };
    match by.get("kind").and_then(Value::as_str) {
        Some("imposed") => exact_keys(by, &["kind"]).map(|()| By::Imposed),
        Some("answer") => {
            exact_keys(by, &["kind", "seat", "action", "decidedBy"])?;
            Ok(By::Answer {
                seat: integer(by, "seat")?,
                action: string(&by["action"], "by.action")?,
                decided_by: match &by["decidedBy"] {
                    Value::Null => None,
                    decided_by => Some(string(decided_by, "by.decidedBy")?),
                },
            })
        }
        Some("concession") => {
            exact_keys(by, &["kind", "seat"])?;
            Ok(By::Concession {
                seat: integer(by, "seat")?,
            })
        }
        _ => Err(form()),
    }
}

pub fn play(body: &Map<String, Value>) -> Read<PlayRequest> {
    keys(
        body,
        &["decks", "seed", "behaviours", "trace"],
        &["fingerprint", "search"],
    )?;
    let decks = deck_lists(body)?;
    let seed = integer(body, "seed")?;
    let [first, second] = pair(&body["behaviours"], "behaviours")?;
    let behaviours = [behaviour(first)?, behaviour(second)?];
    let seats = CpuSeats::new(behaviours, search(body)?).map_err(|error| bad_request(error.message))?;
    let Value::Bool(trace) = body["trace"] else {
        return Err(bad_request("« trace » est un booléen".to_owned()));
    };
    let fingerprint = match body.get("fingerprint") {
        None => true,
        Some(&Value::Bool(fingerprint)) => fingerprint,
        Some(_) => return Err(bad_request("« fingerprint » est un booléen".to_owned())),
    };
    if trace && !fingerprint {
        return Err(bad_request(
            "« trace » demande chaque état écrit, « fingerprint » à false le refuse".to_owned(),
        ));
    }

    Ok(PlayRequest {
        decks,
        seed,
        seats,
        trace,
        fingerprint,
    })
}

fn bad_request(message: String) -> Outcome {
    Outcome::BadRequest { message }
}

/// Les clefs d'un objet, exactement : aucune manquante, aucune en trop — `StateReader::exactKeys()` du PHP.
fn exact_keys(object: &Map<String, Value>, expected: &[&str]) -> Read<()> {
    keys(object, expected, &[])
}

/// Les mêmes, plus celles qu'un corps peut taire : `optional` n'est jamais manquante ni inconnue.
fn keys(object: &Map<String, Value>, expected: &[&str], optional: &[&str]) -> Read<()> {
    let missing: Vec<&str> = expected
        .iter()
        .copied()
        .filter(|key| !object.contains_key(*key))
        .collect();
    let unknown: Vec<&str> = object
        .keys()
        .map(String::as_str)
        .filter(|key| !expected.contains(key) && !optional.contains(key))
        .collect();
    if missing.is_empty() && unknown.is_empty() {
        return Ok(());
    }

    Err(bad_request(format!(
        "les clefs attendues sont {} ; manquantes : [{}], inconnues : [{}]",
        expected.join(", "),
        missing.join(", "),
        unknown.join(", ")
    )))
}

/// `{"version": "1.17", "payload": {…}}` relu par le contrat d'état : la version à côté du payload, comme
/// `game_snapshots.schema_version` à côté de `game_snapshots.state`.
fn game_state(body: &Map<String, Value>) -> Read<GameState> {
    wrapped_state(body, "state")
}

/// Le même sous la clef `key` : `step` en porte deux, `before` et `after`.
fn wrapped_state(body: &Map<String, Value>, key: &str) -> Read<GameState> {
    let Value::Object(wrapped) = &body[key] else {
        return Err(bad_request(format!("« {key} » est un objet {{version, payload}}")));
    };
    exact_keys(wrapped, &["version", "payload"])?;
    let version = string(&wrapped["version"], &format!("{key}.version"))?;
    if !wrapped["payload"].is_object() {
        return Err(bad_request(format!(
            "« {key}.payload » est un objet, l'état de la partie"
        )));
    }

    state::read_value(&version, wrapped["payload"].clone()).map_err(|refused| Outcome::UnreadableState {
        message: refused.message,
    })
}

/// La déclaration : `null` pour une partie à graine, un objet pour une partie sans graine — jamais les deux ni aucune,
/// le contrôle de `ChanceSource::for()`, avec son message —, puis ses jets relus ([`chance`]).
fn declared(body: &Map<String, Value>, state: &GameState) -> Read<Option<Map<String, Value>>> {
    let declared = declaration(body)?;
    chance(state, declared.as_ref())?;

    Ok(declared)
}

/// La clef `declared`, `null` ou un objet, sans juger ce qu'il porte.
fn declaration(body: &Map<String, Value>) -> Read<Option<Map<String, Value>>> {
    match &body["declared"] {
        Value::Null => Ok(None),
        Value::Object(declared) => Ok(Some(declared.clone())),
        _ => Err(bad_request("« declared » est null ou un objet".to_owned())),
    }
}

/// Le hasard de la partie (`ChanceSource::for()`) : la graine de l'état, ou la déclaration traduite en rangs
/// ([`setup::declared_draws`]) et ses jets du tour ([`setup::declared_gig_rolls`]). Le contrôle « graine OU
/// déclaration » passe d'abord, avec son message ; une déclaration refusée l'est ensuite avec celui de
/// `DeclarationRefused` — tous deux `400 bad_request`.
pub(crate) fn chance(state: &GameState, declared: Option<&Map<String, Value>>) -> Read<Chance> {
    Chance::for_game(state.seed, declared.map(|_| DrawList::default()))
        .map_err(|error| bad_request(error.to_string()))?;
    let draws = declared
        .map(|declared| setup::declared_draws(declared, state))
        .transpose()
        .map_err(bad_request)?;
    // Les jets du tour (`gigs`), lus à l'état par la Roll In (fiche 3.4) ; une partie à graine n'en a pas.
    let rolls = declared
        .map(setup::declared_gig_rolls)
        .transpose()
        .map_err(bad_request)?
        .unwrap_or_default();

    Chance::for_game(state.seed, draws)
        .map(|chance| chance.with_gig_rolls(rolls))
        .map_err(|error| bad_request(error.to_string()))
}

fn integer(body: &Map<String, Value>, key: &str) -> Read<i64> {
    body[key]
        .as_i64()
        .ok_or_else(|| bad_request(format!("« {key} » est un entier")))
}

fn string(value: &Value, key: &str) -> Read<String> {
    value
        .as_str()
        .map(str::to_owned)
        .ok_or_else(|| bad_request(format!("« {key} » est une chaîne")))
}

/// Une liste de deux valeurs, siège 0 puis siège 1.
fn pair<'a>(value: &'a Value, key: &str) -> Read<[&'a Value; 2]> {
    match value.as_array().map(Vec::as_slice) {
        Some([first, second]) => Ok([first, second]),
        _ => Err(bad_request(format!(
            "« {key} » est une liste de deux, siège 0 puis siège 1"
        ))),
    }
}

/// La clef `decks` : les deux listes, siège 0 puis siège 1.
fn deck_lists(body: &Map<String, Value>) -> Read<[DeckList; 2]> {
    let [first, second] = pair(&body["decks"], "decks")?;

    Ok([deck_list(first)?, deck_list(second)?])
}

fn deck_list(value: &Value) -> Read<DeckList> {
    let Value::Object(deck) = value else {
        return Err(bad_request(
            "une liste de « decks » est un objet {name, list}".to_owned(),
        ));
    };
    exact_keys(deck, &["name", "list"])?;

    Ok(DeckList {
        name: string(&deck["name"], "decks[].name")?,
        list: string(&deck["list"], "decks[].list")?,
    })
}

/// Un comportement de la liste fermée, refusé sinon avec le message de `UnknownCpuBehaviour::named()`.
fn behaviour(value: &Value) -> Read<CpuBehaviour> {
    let name = string(value, "behaviours[]")?;

    CpuBehaviour::from_name(&name).map_err(|unknown| bad_request(unknown.message))
}

/// <a id="search"></a>
/// La clef `search` : les réglages de la recherche, `{"playouts": …, "exploration": …}`, que seul `mcts` lit. Elle se tait quand
/// aucun siège ne cherche. L'appelant les prend de `native_config.json` : le moteur n'a aucun budget à lui (ADR 0913).
fn search(body: &Map<String, Value>) -> Read<Option<SearchSettings>> {
    let Some(search) = body.get("search") else {
        return Ok(None);
    };
    let Value::Object(search) = search else {
        return Err(bad_request(
            "« search » est un objet {playouts, exploration}".to_owned(),
        ));
    };
    exact_keys(search, &["playouts", "exploration"])?;
    let playouts = search["playouts"]
        .as_u64()
        .and_then(|playouts| u32::try_from(playouts).ok());
    let playouts = playouts
        .and_then(NonZeroU32::new)
        .ok_or_else(|| bad_request(format!("« search.playouts » est un entier de 1 à {}", u32::MAX)))?;
    let exploration = search["exploration"].as_f64().filter(|exploration| *exploration >= 0.0);
    let exploration =
        exploration.ok_or_else(|| bad_request("« search.exploration » est un nombre d'au moins 0".to_owned()))?;

    Ok(Some(SearchSettings { playouts, exploration }))
}
