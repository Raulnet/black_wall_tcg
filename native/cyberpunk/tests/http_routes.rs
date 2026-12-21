//! Le contrat HTTP de Cyberpunk TCG (cyberpunk E11/1.5), route par route, à travers le VRAI service : une requête
//! écrite à la main traverse un socket, le core et `CyberpunkEngine`. Chaque route lit son corps (l'état par le
//! contrat d'état de la 1.2), puis répond `200` pour ce qui est porté (fiche 3.1 : `tests/setup_contract.rs`) et
//! `501 not_migrated` pour le reste ; un corps faux est une erreur, jamais « non migré ».
//! Les exemples de `src/Plugin/CyberpunkTCG/document/engine/http.md` sont ces requêtes et ces réponses.

use std::io::{Read, Write};
use std::net::TcpStream;
use std::sync::OnceLock;
use std::thread;

use engine_core::{Registry, Service};
use engine_cyberpunk::CyberpunkEngine;
use engine_cyberpunk::state::CURRENT;
use serde_json::{Value, json};

/// Le port d'un service démarré une fois pour tous les tests de ce fichier.
fn port() -> u16 {
    static PORT: OnceLock<u16> = OnceLock::new();
    *PORT.get_or_init(|| {
        let mut registry = Registry::new();
        registry.register(Box::new(CyberpunkEngine)).unwrap();
        let service = Service::bind("127.0.0.1:0").unwrap();
        let port = service.port().unwrap();
        thread::spawn(move || service.run(&registry, "0.1.0"));
        port
    })
}

/// `POST /cyberpunk_tcg/{route}` : le statut et le corps tels qu'ils ont traversé le socket.
fn post(route: &str, body: &Value) -> (u16, String) {
    let body = body.to_string();
    let mut stream = TcpStream::connect(("127.0.0.1", port())).unwrap();
    let request = format!(
        "POST /cyberpunk_tcg/{route} HTTP/1.1\r\nHost: engine\r\nConnection: close\r\nContent-Length: {}\r\n\r\n{body}",
        body.len()
    );
    stream.write_all(request.as_bytes()).unwrap();
    let mut raw = String::new();
    stream.read_to_string(&mut raw).unwrap();
    let (head, payload) = raw.split_once("\r\n\r\n").unwrap();

    (head.split(' ').nth(1).unwrap().parse().unwrap(), payload.to_owned())
}

/// Un état suivi par la 1.2 (`tests/states/`), enveloppé comme une route le reçoit.
fn state(name: &str) -> Value {
    let path = format!("{}/tests/states/{name}.json", env!("CARGO_MANIFEST_DIR"));
    let payload: Value = serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap();
    json!({ "version": CURRENT, "payload": payload })
}

/// L'enveloppe du contrat, puis le contenu de la route.
fn request(content: Value) -> Value {
    let mut body = json!({ "contract": "1.0", "content": "1.0" });
    body.as_object_mut()
        .unwrap()
        .extend(content.as_object().unwrap().clone());
    body
}

fn not_migrated(route: &str) -> (u16, String) {
    (
        501,
        format!(
            r#"{{"contract":"1.0","content":"1.0","not_migrated":{{"route":"{route}","message":"la route {route} de Cyberpunk TCG n'est pas encore migrée en Rust"}}}}"#
        ),
    )
}

fn error(code: &str, message: &str) -> (u16, String) {
    let body = json!({ "code": code, "message": message }).to_string();
    (400, format!(r#"{{"contract":"1.0","error":{body}}}"#))
}

fn play() -> Value {
    json!({
        "decks": [
            { "name": "gig_control", "list": "Legends\n1 Johnny Silverhand: Rockerboy\n" },
            { "name": "hanako_control", "list": "Legends\n1 Hanako Arasaka: Heir\n" }
        ],
        "seed": 7,
        "behaviours": ["baseline", "baseline"],
        "trace": false
    })
}

/// Une déclaration de partie sans graine, la forme de `Declared\Declaration::toArray()` (celle de la fixture e2e
/// `cyberpunk-setup`). Sa présence face à la graine est lue, puis ses clefs et ses jets (fiche 3.1).
fn declaration() -> Value {
    json!({
        "rolls": [[14, 9]],
        "decks": [["corpo-security", "augmented-negotiators", "maxtac-av", "riot-shield", "synapse-burnout", "take-control"], []],
        "legends": [[], []],
        "mulligans": [[], []],
        "answers": [["go_first", "keep_hand"], ["keep_hand"]],
        "gigs": [[], []]
    })
}

#[test]
fn avancer_lit_l_etat_puis_sert_le_socle_des_effets() {
    // L'état `delayed-trigger` a un effet qui se résout, `next` après sa dernière instruction : la fiche 3.18 sert
    // le pas `finish_effect` — le Program tenu entre au trash de son propriétaire (4.14.2), rendu par le moteur PHP
    // (`tests/effects-vector.json`, cas `finish-program-held`).
    let body = request(json!({ "state": state("delayed-trigger"), "declared": null }));

    let (status, payload) = post("advance", &body);
    assert_eq!(status, 200, "{payload}");
    let result: Value = serde_json::from_str(&payload).unwrap();
    assert_eq!(
        result["result"]["step"],
        json!({
            "step": "finish_effect",
            "rules": ["10.11.3", "10.2.5"],
            "seat": 1,
            "revealed": {
                "effect": 11,
                "card": "s1-m34",
                "printed": "cyberpsychosis",
                "program": {"card": "s1-m34", "printed": "cyberpsychosis", "to": "trash"}
            },
            "draws": []
        })
    );
    let payload = &result["result"]["state"]["payload"];
    assert_eq!(payload["effects"]["resolving"], Value::Null);
    assert_eq!(payload["effects"]["resolver"], Value::Null);
    assert_eq!(payload["seats"][1]["zones"]["trash"][0]["id"], json!("s1-m34"));
}

#[test]
fn repondre_a_first_or_second_rend_200_et_a_une_demande_non_portee_501() {
    let body = request(json!({
        "state": state("setup-first-or-second"),
        "declared": declaration(),
        "seat": 0,
        "action": "go_first"
    }));
    let (status, reply) = post("answer", &body);
    assert_eq!(status, 200);
    assert!(reply.starts_with(r#"{"contract":"1.0","content":"1.0","result":{"fact":{"seat":0,"kind":"first_or_second","option":"go_first","designates":[],"actionId":"go_first"},"paid":[],"skipped":[],"state":{"version":"1.15","payload":{"seed":null,"randomDraws":2,"turn":0,"firstPlayer":0,"#));

    let refused = request(json!({
        "state": state("setup-first-or-second"),
        "declared": declaration(),
        "seat": 1,
        "action": "go_first"
    }));
    assert_eq!(
        post("answer", &refused),
        (
            422,
            r#"{"contract":"1.0","content":"1.0","refusal":{"code":"action_refused","rule":"7.5.2","message":"Seat 1 is not asked: the `first_or_second` request waits for seat 0."}}"#.to_owned()
        )
    );

    let later = request(json!({ "state": state("steal-chosen"), "declared": null, "seat": 0, "action": "go_first" }));
    assert_eq!(post("answer", &later), not_migrated("answer"));
}

#[test]
fn lister_les_actions_legales_lit_l_etat_puis_repond_non_migre() {
    let body = request(json!({ "state": state("steal-chosen") }));

    assert_eq!(post("legal-actions", &body), not_migrated("legal-actions"));
}

#[test]
fn jouer_une_partie_lit_les_listes_la_graine_et_les_comportements_puis_repond_non_migre() {
    assert_eq!(post("play", &request(play())), not_migrated("play"));
}

#[test]
fn un_etat_refuse_par_le_contrat_d_etat_est_une_erreur_et_non_un_refus() {
    let mut wrapped = state("overtime-won");
    wrapped["version"] = json!("0.9");
    let body = request(json!({ "state": wrapped }));

    // Le message est celui de `UnreadableState`, la liste des versions relues comprise.
    let reads = engine_cyberpunk::state::READ.join(", ");
    assert_eq!(
        post("legal-actions", &body),
        error(
            "unreadable_state",
            &format!("State contract version \"0.9\" is unknown: this engine reads {reads}.")
        )
    );
}

#[test]
fn une_graine_et_une_declaration_ne_vont_pas_ensemble() {
    let seeded = state("delayed-trigger");
    let unseeded = state("setup-first-or-second");

    assert_eq!(
        post(
            "advance",
            &request(json!({ "state": seeded, "declared": declaration() }))
        ),
        error(
            "bad_request",
            "A game with the seed 15 draws from it; it takes no declaration (ADR 0665)."
        )
    );
    assert_eq!(
        post("advance", &request(json!({ "state": unseeded, "declared": null }))),
        error(
            "bad_request",
            "A game without a seed draws from its declaration, and none is given (ADR 0665)."
        )
    );
}

#[test]
fn un_corps_qui_n_a_pas_la_forme_de_la_route_est_une_erreur() {
    let without_seat = request(json!({ "state": state("steal-chosen"), "declared": null, "action": "go_first" }));
    let float_seat = request(json!({
        "state": state("steal-chosen"),
        "declared": null,
        "seat": 0.5,
        "action": "go_first"
    }));
    let mut unknown_behaviour = request(play());
    unknown_behaviour["behaviours"][1] = json!("aggro");
    let mut one_deck = request(play());
    one_deck["decks"].as_array_mut().unwrap().pop();

    assert_eq!(
        post("answer", &without_seat),
        error(
            "bad_request",
            "les clefs attendues sont state, declared, seat, action ; manquantes : [seat], inconnues : []"
        )
    );
    assert_eq!(
        post("answer", &float_seat),
        error("bad_request", "« seat » est un entier")
    );
    assert_eq!(
        post("play", &unknown_behaviour),
        error("bad_request", "Unknown CPU behaviour \"aggro\": expected baseline.")
    );
    assert_eq!(
        post("play", &one_deck),
        error("bad_request", "« decks » est une liste de deux, siège 0 puis siège 1")
    );
}
