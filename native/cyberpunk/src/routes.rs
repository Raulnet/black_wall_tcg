//! Le CONTENU des quatre routes de jeu de Cyberpunk TCG (cyberpunk E11/1.5) : ce que chaque route lit, vérifié, et
//! aucune règle.
//!
//! Le document suivi est `src/Plugin/CyberpunkTCG/document/engine/http.md` (la forme commune, l'enveloppe et les
//! statuts, est `native/core/CONTRACT.md`). Chaque route lit son corps entièrement — clefs exactes, types, et l'état
//! par le contrat d'état de la fiche 1.2 ([`state::read_value`]) — puis répond « non migré » : les règles arrivent
//! avec les fiches de V3, et les routes répondent avec la 4.1 et la 4.2. Lire avant de refuser a un sens : un appelant
//! qui envoie un état faux l'apprend dès aujourd'hui (`400 unreadable_state`), et la forme qu'il envoie est celle que
//! le moteur lira.

use engine_core::{EngineRequest, GameRoute, Outcome};
use serde_json::{Map, Value};

use crate::chance::{Chance, DrawList};
use crate::state::{self, GameState};

/// La version du contenu des routes de Cyberpunk, `MAJEUR.MINEUR` — celle du document `http.md`.
pub const CONTENT: &str = "1.0";

/// Les comportements de siège CPU que la route `play` accepte : la liste fermée de `Game/Policy/CpuBehaviour`.
pub const BEHAVIOURS: [&str; 1] = ["baseline"];

/// `advance` : l'état d'où avancer d'un pas, et la déclaration d'une partie sans graine.
#[derive(Debug, Clone, PartialEq)]
pub struct StepRequest {
    pub state: GameState,
    /// `Declared\Declaration::toArray()` du PHP, `None` pour une partie à graine. Son contenu n'est pas encore lu :
    /// il le sera par la fiche qui sert la première partie déclarée.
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

/// Une liste de deck : son nom (le nom du fichier sans `.txt`, celui de `cyberpunk:game:measure`) et son texte.
#[derive(Debug, Clone, PartialEq)]
pub struct DeckList {
    pub name: String,
    pub list: String,
}

/// `play` : les deux listes (siège 0 puis siège 1), la graine, le comportement de chaque siège, la trace demandée.
#[derive(Debug, Clone, PartialEq)]
pub struct PlayRequest {
    pub decks: [DeckList; 2],
    pub seed: i64,
    pub behaviours: [String; 2],
    pub trace: bool,
}

/// Une lecture qui échoue rend directement l'issue à renvoyer (`bad_request` ou `unreadable_state`).
type Read<T> = Result<T, Outcome>;

/// Lit le corps de la route, puis répond « non migré ».
pub fn handle(request: &EngineRequest) -> Outcome {
    let body = &request.body;
    let read = match request.route {
        GameRoute::Advance => advance(body).map(drop),
        GameRoute::Answer => answer(body).map(drop),
        GameRoute::LegalActions => legal_actions(body).map(drop),
        GameRoute::Play => play(body).map(drop),
    };

    match read {
        Err(outcome) => outcome,
        Ok(()) => Outcome::NotMigrated {
            message: format!(
                "la route {} de Cyberpunk TCG n'est pas encore migrée en Rust",
                request.route.path()
            ),
        },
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

pub fn play(body: &Map<String, Value>) -> Read<PlayRequest> {
    exact_keys(body, &["decks", "seed", "behaviours", "trace"])?;
    let [first, second] = pair(&body["decks"], "decks")?;
    let decks = [deck_list(first)?, deck_list(second)?];
    let seed = integer(body, "seed")?;
    let [first, second] = pair(&body["behaviours"], "behaviours")?;
    let behaviours = [behaviour(first)?, behaviour(second)?];
    let Value::Bool(trace) = body["trace"] else {
        return Err(bad_request("« trace » est un booléen".to_owned()));
    };

    Ok(PlayRequest {
        decks,
        seed,
        behaviours,
        trace,
    })
}

fn bad_request(message: String) -> Outcome {
    Outcome::BadRequest { message }
}

/// Les clefs d'un objet, exactement : aucune manquante, aucune en trop — `StateReader::exactKeys()` du PHP.
fn exact_keys(object: &Map<String, Value>, keys: &[&str]) -> Read<()> {
    let missing: Vec<&str> = keys.iter().copied().filter(|key| !object.contains_key(*key)).collect();
    let unknown: Vec<&str> = object
        .keys()
        .map(String::as_str)
        .filter(|key| !keys.contains(key))
        .collect();
    if missing.is_empty() && unknown.is_empty() {
        return Ok(());
    }

    Err(bad_request(format!(
        "les clefs attendues sont {} ; manquantes : [{}], inconnues : [{}]",
        keys.join(", "),
        missing.join(", "),
        unknown.join(", ")
    )))
}

/// `{"version": "1.14", "payload": {…}}` relu par le contrat d'état : la version à côté du payload, comme
/// `game_snapshots.schema_version` à côté de `game_snapshots.state`.
fn game_state(body: &Map<String, Value>) -> Read<GameState> {
    let Value::Object(wrapped) = &body["state"] else {
        return Err(bad_request("« state » est un objet {version, payload}".to_owned()));
    };
    exact_keys(wrapped, &["version", "payload"])?;
    let version = string(&wrapped["version"], "state.version")?;
    if !wrapped["payload"].is_object() {
        return Err(bad_request(
            "« state.payload » est un objet, l'état de la partie".to_owned(),
        ));
    }

    state::read_value(&version, wrapped["payload"].clone()).map_err(|refused| Outcome::UnreadableState {
        message: refused.message,
    })
}

/// La déclaration : `null` pour une partie à graine, un objet pour une partie sans graine — jamais les deux ni aucune,
/// le contrôle de `ChanceSource::for()`, avec son message. Le contenu de la déclaration n'est pas encore lu : la
/// liste vide passée à [`Chance::for_game`] ne sert qu'à ce contrôle.
fn declared(body: &Map<String, Value>, state: &GameState) -> Read<Option<Map<String, Value>>> {
    let declared = match &body["declared"] {
        Value::Null => None,
        Value::Object(declared) => Some(declared.clone()),
        _ => return Err(bad_request("« declared » est null ou un objet".to_owned())),
    };
    Chance::for_game(state.seed, declared.as_ref().map(|_| DrawList::default()))
        .map_err(|error| bad_request(error.to_string()))?;

    Ok(declared)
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
fn behaviour(value: &Value) -> Read<String> {
    let name = string(value, "behaviours[]")?;
    if !BEHAVIOURS.contains(&name.as_str()) {
        return Err(bad_request(format!(
            "Unknown CPU behaviour \"{name}\": expected {}.",
            BEHAVIOURS.join(", ")
        )));
    }

    Ok(name)
}
