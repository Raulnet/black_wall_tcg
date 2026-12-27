//! Le serveur réellement ouvert sur un port : une requête HTTP écrite à la main traverse le socket, le core et le
//! moteur factice, et sa réponse revient. Un test placé dans `tests/` ne voit le crate que de l'extérieur, comme le
//! service qui l'emploie.

use std::io::{Read, Write};
use std::net::TcpStream;
use std::num::NonZeroUsize;
use std::thread;

use engine_core::config::Config;
use engine_core::{EngineRequest, GameEngine, Machine, Outcome, Progress, RawJson, Registry, Service, Tell};
use serde_json::Value;

/// Rend la route reçue et son contenu, écrits dans l'ordre `route` puis `body`.
struct EchoEngine;

impl GameEngine for EchoEngine {
    fn slug(&self) -> &str {
        "echo_game"
    }

    fn content(&self) -> &str {
        "1.0"
    }

    fn handle(&self, request: &EngineRequest) -> Outcome {
        let body = serde_json::to_string(&request.body).unwrap();
        Outcome::Answered(RawJson::new(format!(
            r#"{{"route":"{}","body":{body}}}"#,
            request.route.path()
        )))
    }
}

/// Le statut et le corps, tel qu'il a traversé le socket.
fn send(port: u16, method: &str, path: &str, body: &str) -> (u16, String) {
    let (head, payload) = exchange(port, method, path, body);
    // Chaque réponse, erreur comprise, dit la durée du service ; ce moteur ne se mesure pas.
    let timing = head
        .lines()
        .find_map(|line| line.strip_prefix("Server-Timing: "))
        .unwrap();
    let spent: f64 = timing.strip_prefix("service;dur=").unwrap().parse().unwrap();
    assert!(spent > 0.0, "{timing}");

    (head.split(' ').nth(1).unwrap().parse().unwrap(), payload)
}

fn exchange(port: u16, method: &str, path: &str, body: &str) -> (String, String) {
    let mut stream = TcpStream::connect(("127.0.0.1", port)).unwrap();
    let request = format!(
        "{method} {path} HTTP/1.1\r\nHost: localhost\r\nConnection: close\r\nContent-Length: {}\r\n\r\n{body}",
        body.len()
    );
    stream.write_all(request.as_bytes()).unwrap();
    let mut raw = String::new();
    stream.read_to_string(&mut raw).unwrap();

    let (head, payload) = raw.split_once("\r\n\r\n").unwrap();

    (head.to_owned(), payload.to_owned())
}

#[test]
fn le_service_adresse_une_requete_http_au_moteur_du_jeu_nomme() {
    let mut registry = Registry::new();
    registry.register(Box::new(EchoEngine)).unwrap();
    let service = Service::bind("127.0.0.1:0").unwrap();
    let port = service.port().unwrap();
    // Le serveur ne rend jamais la main : il tourne dans un fil d'exécution à part, arrêté avec le test.
    thread::spawn(move || {
        let machine = Machine {
            version: "0.1.0".to_owned(),
            threads: NonZeroUsize::MIN,
            config: Config::defaults(&registry).unwrap(),
        };
        service.run(&registry, &machine)
    });

    assert_eq!(
        send(port, "GET", "/health", ""),
        (
            200,
            r#"{"service":"engine","version":"0.1.0","contract":"1.4","games":{"echo_game":"1.0"},"threads":1,"settings":{"echo_game":{"maxThreads":12}}}"#.to_owned()
        )
    );
    assert_eq!(
        send(
            port,
            "POST",
            "/echo_game/legal-actions",
            r#"{"contract":"1.4","content":"1.0","seat":0}"#
        ),
        (
            200,
            r#"{"contract":"1.4","content":"1.0","result":{"route":"legal-actions","body":{"seat":0}}}"#.to_owned()
        )
    );
    let (status, body) = send(port, "POST", "/other_game/advance", "{}");
    let body: Value = serde_json::from_str(&body).unwrap();
    assert_eq!((status, body["error"]["code"].as_str()), (404, Some("no_engine")));
}

/// Dit deux fois sa progression, puis rend ce que la requête nomme ; `silent`, il ne dit rien.
struct TellingEngine;

impl GameEngine for TellingEngine {
    fn slug(&self) -> &str {
        "telling_game"
    }

    fn content(&self) -> &str {
        "2.1"
    }

    fn handle(&self, request: &EngineRequest) -> Outcome {
        self.handle_within(request, NonZeroUsize::MIN, &|_| {})
    }

    fn handle_within(&self, request: &EngineRequest, _ceiling: NonZeroUsize, tell: &Tell<'_>) -> Outcome {
        let asked = request.body["outcome"].as_str().unwrap();
        if asked != "silent" {
            tell(Progress { done: 0, total: 20 });
            tell(Progress { done: 12, total: 20 });
        }
        match asked {
            "bad" => Outcome::BadRequest {
                message: "dit trop tard".to_owned(),
            },
            "panic" => panic!("le moteur panique"),
            _ => Outcome::Answered(RawJson::new("[1,2]")),
        }
    }
}

/// Un flux (`CONTRACT.md#flux`) : une ligne par progression, puis le corps ordinaire, un morceau chacun ; sans progression, la
/// réponse ordinaire, et un client en HTTP/1.0 n'a qu'elle.
#[test]
fn une_progression_change_la_reponse_en_lignes_dont_la_derniere_est_la_reponse() {
    let mut registry = Registry::new();
    registry.register(Box::new(TellingEngine)).unwrap();
    let service = Service::bind("127.0.0.1:0").unwrap();
    let port = service.port().unwrap();
    thread::spawn(move || {
        let machine = Machine {
            version: "0.1.0".to_owned(),
            threads: NonZeroUsize::MIN,
            config: Config::defaults(&registry).unwrap(),
        };
        service.run(&registry, &machine)
    });
    let body = |outcome: &str| format!(r#"{{"contract":"1.4","content":"2.1","outcome":"{outcome}"}}"#);
    let path = "/telling_game/campaign";

    let answer = r#"{"contract":"1.4","content":"2.1","result":[1,2]}"#;
    let late = r#"{"contract":"1.4","error":{"code":"bad_request","message":"dit trop tard"}}"#;
    let panicked = r#"{"contract":"1.4","error":{"code":"engine_failure","message":"le moteur a échoué en traitant la route campaign (voir le journal du service)"}}"#;
    for (outcome, last) in [("answered", answer), ("bad", late), ("panic", panicked)] {
        let (head, payload) = exchange(port, "POST", path, &body(outcome));
        assert_eq!(
            head,
            "HTTP/1.1 200 OK\r\nContent-Type: application/x-ndjson\r\nTransfer-Encoding: chunked"
        );
        let told = |done| format!(r#"{{"contract":"1.4","content":"2.1","progress":{{"done":{done},"total":20}}}}"#);
        let chunks: String = [told(0), told(12), last.to_owned()]
            .iter()
            .map(|line| format!("{:x}\r\n{line}\n\r\n", line.len() + 1))
            .collect();
        assert_eq!(payload, chunks + "0\r\n\r\n");
    }

    assert_eq!(send(port, "POST", path, &body("silent")), (200, answer.to_owned()));

    // Le client raccroche avant la fin : le service répond au suivant.
    let mut gone = TcpStream::connect(("127.0.0.1", port)).unwrap();
    let asked = body("answered");
    write!(
        gone,
        "POST {path} HTTP/1.1\r\nHost: x\r\nContent-Length: {}\r\n\r\n{asked}",
        asked.len()
    )
    .unwrap();
    drop(gone);
    assert_eq!(send(port, "POST", path, &body("silent")).0, 200);

    let mut old = TcpStream::connect(("127.0.0.1", port)).unwrap();
    write!(
        old,
        "POST {path} HTTP/1.0\r\nContent-Length: {}\r\n\r\n{asked}",
        asked.len()
    )
    .unwrap();
    let mut raw = String::new();
    old.read_to_string(&mut raw).unwrap();
    assert!(raw.ends_with(&format!("\r\n\r\n{answer}")), "{raw}");
}
