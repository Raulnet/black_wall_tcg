//! Le service sur plusieurs fils (cyberpunk E13/3.1), à travers de vrais sockets : des requêtes servies en même temps,
//! chacune rendue à qui l'a posée, au corps près celui d'un seul fil ; et des paniques qui ne coûtent aucun fil.

use std::io::{BufRead, BufReader, Read, Write};
use std::net::TcpStream;
use std::num::NonZeroUsize;
use std::sync::{Condvar, Mutex};
use std::thread;
use std::time::Duration;

use engine_core::config::Config;
use engine_core::{EngineRequest, GameEngine, GameRoute, Machine, Outcome, RawJson, Registry, Service, route};
use serde_json::Value;

/// Assez long pour qu'une machine chargée y tienne, assez court pour qu'un service bloqué rougisse.
const PATIENCE: Duration = Duration::from_secs(20);

/// Un moteur factice. `advance` rend son corps, répété `times` fois, après un travail qui varie ; `play` attend que
/// `meet` requêtes soient dans le moteur à la fois et dit si elles l'ont été ; `answer` panique.
#[derive(Default)]
struct MeetingEngine {
    inside: Mutex<usize>,
    changed: Condvar,
}

impl MeetingEngine {
    fn meet(&self, expected: usize) -> bool {
        let mut inside = self.inside.lock().unwrap();
        *inside += 1;
        self.changed.notify_all();
        let (_guard, waited) = self
            .changed
            .wait_timeout_while(inside, PATIENCE, |inside| *inside < expected)
            .unwrap();

        !waited.timed_out()
    }
}

impl GameEngine for MeetingEngine {
    fn slug(&self) -> &str {
        "meeting_game"
    }

    fn content(&self) -> &str {
        "1.0"
    }

    fn handle(&self, request: &EngineRequest) -> Outcome {
        let number = |key: &str| usize::try_from(request.body[key].as_u64().unwrap()).unwrap();
        match request.route {
            GameRoute::Play => Outcome::Answered(RawJson::new(self.meet(number("meet")).to_string())),
            GameRoute::Answer => panic!("le moteur factice panique"),
            _ => {
                thread::sleep(Duration::from_micros(
                    request.body["client"].as_u64().unwrap() % 7 * 100,
                ));
                let own = serde_json::to_string(&request.body).unwrap();
                Outcome::Answered(RawJson::new(format!("[{}]", vec![own; number("times")].join(","))))
            }
        }
    }
}

/// Un moteur dont la version panique : le core la lit hors de l'appel qu'il protège.
struct BrokenEngine;

impl GameEngine for BrokenEngine {
    fn slug(&self) -> &str {
        "broken_game"
    }

    fn content(&self) -> &str {
        panic!("la version du moteur factice panique")
    }

    fn handle(&self, _request: &EngineRequest) -> Outcome {
        unreachable!("sa version a paniqué avant")
    }
}

fn registry() -> Registry {
    let mut registry = Registry::new();
    registry.register(Box::new(MeetingEngine::default())).unwrap();
    registry.register(Box::new(BrokenEngine)).unwrap();

    registry
}

/// Un service de `threads` fils, sans réglage à lui : aucun des moteurs factices n'en lit.
fn machine(threads: usize) -> Machine {
    Machine {
        version: "0.1.0".to_owned(),
        threads: NonZeroUsize::new(threads).unwrap(),
        config: Config::defaults(&Registry::new()).unwrap(),
    }
}

fn serve(threads: usize) -> u16 {
    let service = Service::bind("127.0.0.1:0").unwrap();
    let port = service.port().unwrap();
    thread::spawn(move || service.run(&registry(), &machine(threads)));

    port
}

/// Une connexion gardée ouverte d'une requête à la suivante, comme le client HTTP de PHP garde la sienne.
struct Client(BufReader<TcpStream>);

impl Client {
    fn new(port: u16) -> Self {
        let stream = TcpStream::connect(("127.0.0.1", port)).unwrap();
        stream.set_read_timeout(Some(PATIENCE)).unwrap();

        Self(BufReader::new(stream))
    }

    fn post(&mut self, path: &str, body: &str) -> (u16, String) {
        let request = format!(
            "POST {path} HTTP/1.1\r\nHost: engine\r\nContent-Length: {}\r\n\r\n{body}",
            body.len()
        );
        self.0.get_mut().write_all(request.as_bytes()).unwrap();
        let status = self.line().split(' ').nth(1).unwrap().parse().unwrap();
        let (mut length, mut chunked) = (0, false);
        loop {
            let header = self.line().to_lowercase();
            if header.is_empty() {
                break;
            }
            if let Some(announced) = header.strip_prefix("content-length: ") {
                length = announced.parse().unwrap();
            }
            chunked |= header == "transfer-encoding: chunked";
        }
        let mut whole = Vec::new();
        if !chunked {
            self.read(length, &mut whole);
        }
        while chunked {
            let size = usize::from_str_radix(&self.line(), 16).unwrap();
            self.read(size, &mut whole);
            self.line();
            chunked = size > 0;
        }

        (status, String::from_utf8(whole).unwrap())
    }

    fn line(&mut self) -> String {
        let mut line = String::new();
        self.0.read_line(&mut line).unwrap();

        line.trim_end().to_owned()
    }

    fn read(&mut self, size: usize, whole: &mut Vec<u8>) {
        let start = whole.len();
        whole.resize(start + size, 0);
        self.0.read_exact(&mut whole[start..]).unwrap();
    }
}

fn enveloped(content: &str) -> String {
    format!(r#"{{"contract":"1.3","content":"1.0",{content}}}"#)
}

/// `clients` connexions ouvertes à la fois, chacune sur son fil : ce que rend chacune, dans l'ordre de leur numéro.
fn at_once<T: Send>(clients: usize, port: u16, ask: impl Fn(usize, &mut Client) -> T + Sync) -> Vec<T> {
    let ask = &ask;
    thread::scope(|scope| {
        let asked: Vec<_> = (0..clients)
            .map(|client| scope.spawn(move || ask(client, &mut Client::new(port))))
            .collect();

        asked.into_iter().map(|client| client.join().unwrap()).collect()
    })
}

/// Autant de requêtes que de fils se rencontrent dans le moteur : le service en sert bien ce nombre en même temps.
fn meet(port: u16, threads: usize) {
    let met = at_once(threads, port, |_, client| {
        client.post("/meeting_game/play", &enveloped(&format!(r#""meet":{threads}"#)))
    });

    let expected = r#"{"contract":"1.3","content":"1.0","result":true}"#;
    assert!(
        met.iter()
            .all(|(status, body)| (*status, body.as_str()) == (200, expected)),
        "{met:?}"
    );
}

#[test]
fn autant_de_requetes_que_de_fils_sont_servies_en_meme_temps() {
    meet(serve(4), 4);
}

#[test]
fn chaque_reponse_revient_a_qui_l_a_demandee_au_corps_pres_celui_d_un_seul_fil() {
    let request = |client: usize, turn: usize| {
        // Des réponses de quelques octets à plus de 32 Kio, que `tiny_http` envoie par morceaux.
        let times = [1, 40, 900][turn % 3];
        enveloped(&format!(r#""client":{client},"turn":{turn},"times":{times}"#))
    };
    let alone = registry();
    let expected = |client, turn| {
        let reply = route(
            &alone,
            &machine(1),
            "POST",
            "/meeting_game/advance",
            &request(client, turn),
        );
        (reply.status, reply.body)
    };

    for threads in [1, 2, 16] {
        let answers = at_once(32, serve(threads), |client, connection| {
            let ask = |turn| connection.post("/meeting_game/advance", &request(client, turn));
            (0..12).map(ask).collect::<Vec<_>>()
        });
        for (client, turns) in answers.into_iter().enumerate() {
            for (turn, answer) in turns.into_iter().enumerate() {
                assert_eq!(
                    answer,
                    expected(client, turn),
                    "{threads} fils, client {client}, requête {turn}"
                );
            }
        }
    }
}

#[test]
fn une_panique_ne_coute_ni_le_service_ni_un_fil() {
    let port = serve(3);
    // Trois fois plus de paniques que de fils, dans le moteur puis hors de lui, d'autres requêtes au milieu.
    let answers = at_once(18, port, |client, connection| match client % 3 {
        0 => connection.post("/meeting_game/answer", &enveloped(r#""seat":0"#)),
        1 => connection.post("/broken_game/advance", &enveloped(r#""seat":0"#)),
        _ => connection.post("/meeting_game/advance", &enveloped(r#""client":2,"times":1"#)),
    });

    for (client, (status, body)) in answers.into_iter().enumerate() {
        let body: Value = serde_json::from_str(&body).unwrap_or_default();
        match client % 3 {
            0 => assert_eq!((status, body["error"]["code"].as_str()), (500, Some("engine_failure"))),
            1 => assert_eq!((status, body), (500, Value::Null)),
            _ => assert_eq!((status, body["result"][0]["client"].as_u64()), (200, Some(2))),
        }
    }
    meet(port, 3);
}

/// Ce que `tiny_http` tel qu'il est publié ne tient pas (`native/patched/README.md`) : des connexions ouvertes d'un coup,
/// aucune ne se fermant avant que toutes aient leur réponse.
#[test]
fn des_connexions_ouvertes_d_un_coup_ont_toutes_leur_reponse() {
    for round in 0..40 {
        let port = serve(2);
        let mut open: Vec<Client> = (0..8).map(|_| Client::new(port)).collect();
        for client in &mut open {
            let stream = client.0.get_mut();
            stream.set_read_timeout(Some(Duration::from_secs(2))).unwrap();
            stream
                .write_all(b"GET /nobody/advance HTTP/1.1\r\nHost: engine\r\n\r\n")
                .unwrap();
        }
        for (rank, client) in open.iter_mut().enumerate() {
            let answered = client.0.fill_buf().map(|bytes| bytes.starts_with(b"HTTP/1.1 404"));
            assert!(
                matches!(answered, Ok(true)),
                "ronde {round}, connexion {rank} : {answered:?}"
            );
        }
    }
}
