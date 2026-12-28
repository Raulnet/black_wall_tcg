//! Le serveur HTTP du core : il reçoit une requête `/{slug}/{route}` et l'adresse au moteur du jeu nommé.
//!
//! Le travail est coupé en deux pour être testable sans réseau : [`route`] est une fonction pure (une requête en
//! entrée, une [`Reply`] en sortie, rien d'écrit nulle part) ; [`Service`] ne fait que lire le socket, appeler
//! [`route`] et écrire la réponse. Le serveur est synchrone : chacun de ses fils ([`crate::threads`]) traite une requête
//! du début à la fin, puis prend la suivante dans l'ordre d'arrivée. Il en sert donc autant à la fois qu'il a de fils.
//!
//! Le contrat que ce module tient — chemins, enveloppe, statuts, codes d'erreur — est `native/core/CONTRACT.md`.

use std::error::Error;
use std::io::{self, Write};
use std::num::NonZeroUsize;
use std::panic::{self, AssertUnwindSafe};
use std::sync::Mutex;
use std::time::{Duration, Instant};

use serde::de::IgnoredAny;
use serde_json::{Map, Value};
use tiny_http::{HTTPVersion, Header, Request, Response, Server};

use crate::config::Config;
use crate::contract::{self, CONTRACT, GameRoute};
use crate::engine::{EngineRequest, GameEngine, Outcome, Progress, RawJson, Refusal, Tell};
use crate::registry::Registry;
use crate::threads::{on_each, share};

/// La réponse HTTP que le core rend : un statut et un corps, du JSON déjà écrit.
///
/// Le corps est un texte et non un `serde_json::Value` : le `result` d'un moteur y est recopié à l'octet, dans l'ordre
/// de clefs qu'il a choisi (voir [`crate::RawJson`]).
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct Reply {
    pub status: u16,
    pub body: String,
    /// Ce que le moteur a chronométré de son propre travail ([`Outcome::Measured`]), `None` s'il n'a rien mesuré.
    pub engine: Option<Duration>,
}

impl Reply {
    /// Une ERREUR : la requête n'a pas été traitée (illisible, sans moteur, chemin inconnu, état refusé…). Une forme
    /// distincte d'un refus de règle (`refusal`) et d'une route pas encore migrée (`not_migrated`), pour qu'un
    /// appelant ne confonde jamais les trois.
    fn error(status: u16, code: &str, message: &str) -> Self {
        Self {
            status,
            body: format!(
                r#"{{"contract":{},"error":{{"code":{},"message":{}}}}}"#,
                quoted(CONTRACT),
                quoted(code),
                quoted(message)
            ),
            engine: None,
        }
    }

    /// Une réponse d'un moteur (`result`, `refusal`, `not_migrated`) : l'enveloppe porte les deux versions, puis une
    /// seule clef, qui dit laquelle des trois c'est.
    fn engine(status: u16, content: &str, key: &str, payload: &str) -> Self {
        Self::beside(status, content, "", key, payload)
    }

    /// [`Reply::engine`], et `beside`, ce qui se dit à côté du contenu : des clefs déjà écrites, chacune suivie d'une virgule.
    fn beside(status: u16, content: &str, beside: &str, key: &str, payload: &str) -> Self {
        Self {
            status,
            body: format!(
                r#"{{"contract":{},"content":{},{beside}"{key}":{payload}}}"#,
                quoted(CONTRACT),
                quoted(content)
            ),
            engine: None,
        }
    }
}

/// Le service tel qu'il tourne sur cette machine : ce que `GET /health` dit de lui, à côté des jeux enregistrés.
#[derive(Debug, Clone)]
pub struct Machine {
    /// La version du service, celle du workspace.
    pub version: String,
    /// Les fils qu'il a vraiment : la demande d'`ENGINE_THREADS`, déjà ramenée au plafond.
    pub threads: NonZeroUsize,
    /// Les réglages qu'il a lus au démarrage, leurs défauts compris.
    pub config: Config,
}

impl Machine {
    /// Le nombre de fils qu'une requête peut prendre pour elle seule ([`share`]).
    fn ceiling(&self) -> NonZeroUsize {
        share(self.config.ceiling(), self.threads)
    }
}

/// Une chaîne écrite en JSON, guillemets et échappements compris.
fn quoted(text: &str) -> String {
    serde_json::to_string(text).expect("une chaîne s'écrit toujours en JSON")
}

/// Adresse une requête au moteur du jeu qu'elle nomme. Chaque issue, dans l'ordre où elle est vérifiée :
///
/// - `GET /health` → 200, la version du service, celle du contrat, les jeux enregistrés avec la version de leur
///   contenu, les fils du service et les réglages qu'il a lus ; une autre méthode → 405 `method_not_allowed` ;
/// - un chemin sans jeu → 404 `not_found` ; un jeu sans moteur → 404 `no_engine` ; une route qui n'est pas l'une des
///   liste fermée → 404 `no_route` ; une méthode autre que `POST` → 405 `method_not_allowed` ;
/// - un corps qui n'est pas un objet JSON, ou dont `contract` / `content` manquent → 400 `bad_request` ; une version
///   non acceptée → 400 `unsupported_contract` / `unsupported_content` ;
/// - puis ce que le moteur rend ([`Outcome`]) : 200 `result`, 422 `refusal`, 501 `not_migrated`, 400 `bad_request`
///   ou `unreadable_state` ; un moteur qui panique ou écrit autre chose que du JSON → 500 `engine_failure`.
///
/// `machine` dit combien de fils cette requête peut prendre pour elle seule ; aucune réponse d'un moteur n'en dépend. Ce qu'un
/// moteur dit de sa progression est perdu ici : [`route_telling`] le reçoit.
pub fn route(registry: &Registry, machine: &Machine, method: &str, url: &str, body: &str) -> Reply {
    route_telling(registry, machine, method, url, body, &|_, _| {})
}

/// [`route`], et ce que le moteur dit de sa progression remis à `tell` pendant qu'il travaille, sous la version de son contenu.
/// La réponse rendue est la même.
fn route_telling(
    registry: &Registry,
    machine: &Machine,
    method: &str,
    url: &str,
    body: &str,
    tell: &(dyn Fn(&str, Progress) + Sync),
) -> Reply {
    // Le chemin sans la chaîne de requête, sans les barres obliques des bords : `/cyberpunk_tcg/advance?x=1` donne
    // le slug `cyberpunk_tcg` et la route `advance`.
    let path = url.split('?').next().unwrap_or_default().trim_matches('/');
    let (slug, rest) = path.split_once('/').unwrap_or((path, ""));

    if slug == "health" && rest.is_empty() {
        return health(registry, machine, method);
    }
    if slug.is_empty() {
        return Reply::error(404, "not_found", "aucun jeu n'est nommé dans le chemin");
    }
    // `let … else` : si le registre rend `None`, on sort tout de suite avec la réponse « pas de moteur ».
    let Some(engine) = registry.engine(slug) else {
        return Reply::error(
            404,
            "no_engine",
            &format!("le jeu « {slug} » n'a pas de moteur enregistré"),
        );
    };
    let Some(game_route) = GameRoute::from_path(rest) else {
        let routes: Vec<&str> = GameRoute::ALL.iter().map(|route| route.path()).collect();
        let message = format!(
            "« {rest} » n'est pas une route de jeu ; les routes : {}",
            routes.join(", ")
        );
        return Reply::error(404, "no_route", &message);
    };
    if method != "POST" {
        let message = format!("/{slug}/{rest} ne répond qu'à POST, pas à {method}");
        return Reply::error(405, "method_not_allowed", &message);
    }
    let body = match envelope(body, engine.content()) {
        Ok(body) => body,
        Err(reply) => return reply,
    };

    dispatch(
        engine,
        &EngineRequest {
            route: game_route,
            body,
        },
        machine.ceiling(),
        &|progress| tell(engine.content(), progress),
    )
}

fn health(registry: &Registry, machine: &Machine, method: &str) -> Reply {
    if method != "GET" {
        let message = format!("/health ne répond qu'à GET, pas à {method}");
        return Reply::error(405, "method_not_allowed", &message);
    }
    let games: Vec<String> = registry
        .slugs()
        .into_iter()
        .filter_map(|slug| registry.engine(slug))
        .map(|engine| format!("{}:{}", quoted(engine.slug()), quoted(engine.content())))
        .collect();

    Reply {
        status: 200,
        body: format!(
            r#"{{"service":"engine","version":{},"contract":{},"games":{{{}}},"threads":{},"settings":{}}}"#,
            quoted(&machine.version),
            quoted(CONTRACT),
            games.join(","),
            machine.threads,
            machine.config.sections()
        ),
        engine: None,
    }
}

/// Lit l'enveloppe d'une requête de jeu : un objet JSON qui porte `contract` et `content`, deux versions acceptées.
/// Rend le reste de l'objet, le contenu de la route, ou la réponse d'erreur.
fn envelope(body: &str, content: &str) -> Result<Map<String, Value>, Reply> {
    let bad_request = |message: String| Reply::error(400, "bad_request", &message);
    let parsed: Value = serde_json::from_str(body)
        .map_err(|error| bad_request(format!("le corps de la requête n'est pas du JSON : {error}")))?;
    let Value::Object(mut body) = parsed else {
        return Err(bad_request("le corps d'une route de jeu est un objet JSON".to_owned()));
    };
    for (key, served, code) in [
        ("contract", CONTRACT, "unsupported_contract"),
        ("content", content, "unsupported_content"),
    ] {
        let asked = match body.remove(key) {
            Some(Value::String(asked)) => asked,
            Some(_) => return Err(bad_request(format!("la clef « {key} » est une version, une chaîne"))),
            None => return Err(bad_request(format!("la clef « {key} » manque à l'enveloppe"))),
        };
        if !contract::accepts(served, &asked) {
            let message = format!("le service sert « {key} » en {served}, la requête demande {asked}");
            return Err(Reply::error(400, code, &message));
        }
    }

    Ok(body)
}

/// Appelle le moteur et traduit ce qu'il rend. `catch_unwind` rattrape une panique (l'équivalent d'une exception non
/// prévue) : le service répond `500` et continue de servir, au lieu de s'arrêter.
fn dispatch(engine: &dyn GameEngine, request: &EngineRequest, ceiling: NonZeroUsize, tell: &Tell<'_>) -> Reply {
    let content = engine.content();
    let route = request.route.path();
    let Ok(outcome) = panic::catch_unwind(AssertUnwindSafe(|| engine.handle_within(request, ceiling, tell))) else {
        let message = format!("le moteur a échoué en traitant la route {route} (voir le journal du service)");
        return Reply::error(500, "engine_failure", &message);
    };

    let answered = |result: &RawJson, peak_memory: Option<u64>| {
        if let Err(error) = serde_json::from_str::<IgnoredAny>(result.as_str()) {
            let message = format!("le moteur a rendu, pour la route {route}, autre chose que du JSON : {error}");
            return Reply::error(500, "engine_failure", &message);
        }
        let beside = peak_memory.map_or_else(String::new, |bytes| format!(r#""peakMemory":{bytes},"#));
        Reply::beside(200, content, &beside, "result", result.as_str())
    };

    match outcome {
        Outcome::Answered(result) => answered(&result, None),
        Outcome::Measured {
            result,
            engine,
            peak_memory,
        } => Reply {
            engine: Some(engine),
            ..answered(&result, peak_memory)
        },
        Outcome::Refused(Refusal { code, rule, message }) => {
            let rule = rule.as_deref().map_or_else(|| "null".to_owned(), quoted);
            let refusal = format!(
                r#"{{"code":{},"rule":{rule},"message":{}}}"#,
                quoted(&code),
                quoted(&message)
            );
            Reply::engine(422, content, "refusal", &refusal)
        }
        Outcome::NotMigrated { message } => {
            let not_migrated = format!(r#"{{"route":{},"message":{}}}"#, quoted(route), quoted(&message));
            Reply::engine(501, content, "not_migrated", &not_migrated)
        }
        Outcome::BadRequest { message } => Reply::error(400, "bad_request", &message),
        Outcome::UnreadableState { message } => Reply::error(400, "unreadable_state", &message),
        Outcome::InvalidState { guard, message } => {
            Reply::error(400, "invalid_state", &format!("{guard} : {message}"))
        }
        Outcome::UnservedForm { form, message } => Reply::error(400, "unserved_form", &format!("{form} : {message}")),
    }
}

/// L'en-tête `Server-Timing` (W3C) de chaque réponse : `engine;dur=…`, seulement quand le moteur a mesuré son propre
/// travail, puis `service;dur=…`, tout le travail du service ([`Service::run`]). En millisecondes, à la nanoseconde.
fn server_timing(engine: Option<Duration>, service: Duration) -> String {
    let metric = |name: &str, spent: Duration| format!("{name};dur={:.6}", spent.as_secs_f64() * 1e3);
    let service = metric("service", service);

    match engine {
        Some(engine) => format!("{}, {service}", metric("engine", engine)),
        None => service,
    }
}

/// Le serveur ouvert sur une adresse. `Box<dyn Error + Send + Sync>` est « n'importe quelle erreur » : celle que la
/// bibliothèque HTTP rend quand le port est pris ou l'adresse illisible.
pub struct Service {
    server: Server,
}

impl Service {
    /// Ouvre l'adresse (`0.0.0.0:8080`). Le port `0` laisse le système en choisir un libre, ce que font les tests.
    pub fn bind(address: &str) -> Result<Self, Box<dyn Error + Send + Sync>> {
        Ok(Self {
            server: Server::http(address)?,
        })
    }

    /// Le port effectivement ouvert.
    pub fn port(&self) -> Option<u16> {
        self.server.server_addr().to_ip().map(|address| address.port())
    }

    /// Sert les requêtes sur les fils de `machine`, sans jamais rendre la main ; le fil appelant est l'un d'eux. Rien ne passe
    /// d'une requête à l'autre : un fil lit la sienne, appelle [`route`] et rend la réponse à qui l'a posée.
    ///
    /// Une requête qui prend plusieurs fils pour elle seule n'a que sa part du plafond ([`share`]), donc toutes ensemble ne
    /// le dépassent pas.
    ///
    /// Si le port se ferme, le premier fil qui l'apprend réveille le suivant, et tous s'arrêtent.
    pub fn run(self, registry: &Registry, machine: &Machine) {
        on_each(machine.threads, || {
            for request in self.server.incoming_requests() {
                // La panique d'un moteur est rattrapée par `dispatch`, qui répond `500`. Ce second filet garde le fil :
                // sans lui, une panique ailleurs le perdrait, et le service en servirait un de moins sans le dire. La
                // requête abandonnée reçoit de `tiny_http` un `500` sans corps.
                if panic::catch_unwind(AssertUnwindSafe(|| serve(request, registry, machine))).is_err() {
                    eprintln!("engine: une requête a échoué hors du moteur, le fil continue de servir");
                }
            }
            self.server.unblock();
        });
    }
}

/// Une requête, de son corps lu à sa réponse envoyée. Une réponse qui ne s'écrit pas (le client a raccroché) est signalée
/// sur la sortie d'erreur et n'arrête pas le service.
///
/// Le temps du service ([`server_timing`]) court de la lecture du corps au corps de la réponse écrit en mémoire :
/// ni la lecture des en-têtes de la requête, ni l'envoi de la réponse, qu'un en-tête envoyé avant elle ne peut pas
/// compter, ni l'attente d'un fil libre.
///
/// Un moteur qui dit sa progression change la réponse en [`Stream`].
fn serve(mut request: Request, registry: &Registry, machine: &Machine) {
    let started = Instant::now();
    let mut body = String::new();
    let read = request.as_reader().read_to_string(&mut body);
    let (method, url) = (request.method().clone(), request.url().to_owned());
    let stream = Stream::new(request);
    let reply = match read {
        Ok(_) => route_telling(registry, machine, method.as_str(), &url, &body, &|content, progress| {
            stream.tell(content, progress);
        }),
        Err(error) => Reply::error(
            400,
            "bad_request",
            &format!("le corps ne se lit pas en UTF-8 : {error}"),
        ),
    };
    let Some(request) = stream.close(&reply) else {
        return;
    };
    let timing = server_timing(reply.engine, started.elapsed());
    let header = |name: &str, value: &str| Header::from_bytes(name, value).expect("un en-tête ASCII");
    let response = Response::from_string(reply.body)
        .with_status_code(reply.status)
        .with_header(header("Content-Type", "application/json"))
        .with_header(header("Server-Timing", &timing));
    if let Err(error) = request.respond(response) {
        eprintln!("engine: la réponse ne s'est pas écrite : {error}");
    }
}

/// La réponse d'une requête tant que rien n'en est parti, puis un flux dès que le moteur dit sa progression
/// (`native/core/CONTRACT.md#flux`) : une ligne JSON par appel, et pour la dernière le corps qu'aurait eu la réponse.
///
/// `tiny_http` n'envoie une réponse que d'un corps déjà lisible ; ses morceaux (`Transfer-Encoding: chunked`) sont donc écrits
/// ici, chacun parti aussitôt.
struct Stream(Mutex<Sending>);

enum Sending {
    /// Rien n'est parti.
    Nothing(Request),
    Lines(Box<dyn Write + Send>),
    /// Le client a raccroché : le travail continue, plus rien ne s'écrit.
    Gone,
}

impl Stream {
    fn new(request: Request) -> Self {
        Self(Mutex::new(Sending::Nothing(request)))
    }

    /// Une ligne de progression. Un client en HTTP/1.0 ne sait pas lire de morceaux : il n'a que la réponse.
    fn tell(&self, content: &str, Progress { done, total }: Progress) {
        let mut sending = self.0.lock().expect("aucun fil ne panique en écrivant");
        *sending = match std::mem::replace(&mut *sending, Sending::Gone) {
            Sending::Nothing(request) if *request.http_version() < HTTPVersion(1, 1) => Sending::Nothing(request),
            Sending::Nothing(request) => {
                let mut client = request.into_writer();
                let head =
                    "HTTP/1.1 200 OK\r\nContent-Type: application/x-ndjson\r\nTransfer-Encoding: chunked\r\n\r\n";
                match client.write_all(head.as_bytes()) {
                    Ok(()) => Sending::Lines(client),
                    Err(_) => Sending::Gone,
                }
            }
            other => other,
        };
        if let Sending::Lines(client) = &mut *sending {
            let progress = format!(r#"{{"done":{done},"total":{total}}}"#);
            let line = Reply::engine(200, content, "progress", &progress).body;
            if write_line(client, &line).is_err() {
                eprintln!("engine: le client d'un flux a raccroché, son travail continue");
                *sending = Sending::Gone;
            }
        }
    }

    /// Finit le flux par la réponse, ou rend la requête à qui y répondra d'un coup, quand rien n'est parti.
    fn close(self, reply: &Reply) -> Option<Request> {
        match self.0.into_inner().expect("aucun fil ne panique en écrivant") {
            Sending::Nothing(request) => return Some(request),
            Sending::Lines(mut client) => {
                // Un morceau vide finit la réponse.
                let sent = write_line(&mut client, &reply.body).and_then(|()| client.write_all(b"0\r\n\r\n"));
                if let Err(error) = sent.and_then(|()| client.flush()) {
                    eprintln!("engine: la réponse ne s'est pas écrite : {error}");
                }
            }
            Sending::Gone => {}
        }

        None
    }
}

/// Une ligne, en un morceau, envoyée tout de suite.
fn write_line(client: &mut impl Write, line: &str) -> io::Result<()> {
    write!(client, "{:x}\r\n{line}\n\r\n", line.len() + 1)?;
    client.flush()
}

#[cfg(test)]
mod tests;
