//! Le serveur réellement ouvert sur un port : une requête HTTP écrite à la main traverse le socket, le core et le
//! moteur factice, et sa réponse revient. Un test placé dans `tests/` ne voit le crate que de l'extérieur, comme le
//! service qui l'emploie.

use std::io::{Read, Write};
use std::net::TcpStream;
use std::num::NonZeroUsize;
use std::thread;

use engine_core::config::Config;
use engine_core::{EngineRequest, GameEngine, Machine, Outcome, RawJson, Registry, Service};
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
            r#"{"service":"engine","version":"0.1.0","contract":"1.3","games":{"echo_game":"1.0"},"threads":1,"settings":{"echo_game":{"maxThreads":12}}}"#.to_owned()
        )
    );
    assert_eq!(
        send(
            port,
            "POST",
            "/echo_game/legal-actions",
            r#"{"contract":"1.3","content":"1.0","seat":0}"#
        ),
        (
            200,
            r#"{"contract":"1.3","content":"1.0","result":{"route":"legal-actions","body":{"seat":0}}}"#.to_owned()
        )
    );
    let (status, body) = send(port, "POST", "/other_game/advance", "{}");
    let body: Value = serde_json::from_str(&body).unwrap();
    assert_eq!((status, body["error"]["code"].as_str()), (404, Some("no_engine")));
}
