//! Le serveur réellement ouvert sur un port : une requête HTTP écrite à la main traverse le socket, le core et le
//! moteur factice, et sa réponse revient. Un test placé dans `tests/` ne voit le crate que de l'extérieur, comme le
//! service qui l'emploie.

use std::io::{Read, Write};
use std::net::TcpStream;
use std::thread;

use engine_core::{EngineRequest, GameEngine, Refusal, Registry, Service};
use serde_json::{Value, json};

struct EchoEngine;

impl GameEngine for EchoEngine {
    fn slug(&self) -> &str {
        "echo_game"
    }

    fn handle(&self, request: &EngineRequest) -> Result<Value, Refusal> {
        Ok(json!({ "route": request.route, "body": request.body }))
    }
}

fn send(port: u16, method: &str, path: &str, body: &str) -> (u16, Value) {
    let mut stream = TcpStream::connect(("127.0.0.1", port)).unwrap();
    let request = format!(
        "{method} {path} HTTP/1.1\r\nHost: localhost\r\nConnection: close\r\nContent-Length: {}\r\n\r\n{body}",
        body.len()
    );
    stream.write_all(request.as_bytes()).unwrap();
    let mut raw = String::new();
    stream.read_to_string(&mut raw).unwrap();

    let (head, payload) = raw.split_once("\r\n\r\n").unwrap();
    let status = head.split(' ').nth(1).unwrap().parse().unwrap();

    (status, serde_json::from_str(payload).unwrap())
}

#[test]
fn le_service_adresse_une_requete_http_au_moteur_du_jeu_nomme() {
    let mut registry = Registry::new();
    registry.register(Box::new(EchoEngine)).unwrap();
    let service = Service::bind("127.0.0.1:0").unwrap();
    let port = service.port().unwrap();
    // Le serveur ne rend jamais la main : il tourne dans un fil d'exécution à part, arrêté avec le test.
    thread::spawn(move || service.run(&registry, "0.1.0"));

    assert_eq!(
        send(port, "GET", "/health", ""),
        (
            200,
            json!({ "service": "engine", "version": "0.1.0", "games": ["echo_game"] })
        )
    );
    assert_eq!(
        send(port, "POST", "/echo_game/legal-actions", r#"{"seat":0}"#),
        (200, json!({ "route": "legal-actions", "body": { "seat": 0 } }))
    );
    let (status, body) = send(port, "POST", "/other_game/advance", "{}");
    assert_eq!((status, &body["error"]["code"]), (404, &json!("no_engine")));
}
