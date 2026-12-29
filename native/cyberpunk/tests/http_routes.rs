//! Le contrat HTTP de Cyberpunk TCG (cyberpunk E11/1.5), route par route, à travers le VRAI service : une requête
//! écrite à la main traverse un socket, le core et `CyberpunkEngine`. Chaque route lit son corps (l'état par le
//! contrat d'état de la 1.2), puis répond `200` pour ce qui est porté (fiche 3.1 : `tests/setup_contract.rs`) ; un corps
//! faux, un état qu'aucune partie ne produit ou une forme non servie est une erreur.
//! Les exemples de `src/Plugin/CyberpunkTCG/document/engine/http.md` sont ces requêtes et ces réponses.

#[path = "frozen/version.rs"]
mod version;

use std::io::{Read, Write};
use std::net::TcpStream;
use std::num::NonZeroUsize;
use std::sync::OnceLock;
use std::thread;

use engine_core::config::Config;
use engine_core::{Machine, Registry, Service};
use engine_cyberpunk::CyberpunkEngine;
use engine_cyberpunk::state::CURRENT;
use serde_json::{Value, json};
use sha2::{Digest, Sha256};

/// Le port d'un service démarré une fois, sur quatre fils, pour tous les tests de ce fichier, qui tournent ensemble.
fn port() -> u16 {
    static PORT: OnceLock<u16> = OnceLock::new();
    *PORT.get_or_init(|| {
        let mut registry = Registry::new();
        registry.register(Box::new(CyberpunkEngine)).unwrap();
        let service = Service::bind("127.0.0.1:0").unwrap();
        let port = service.port().unwrap();
        // Seize fils au plus pour une campagne : quatre à chacune des quatre requêtes servies ensemble.
        let machine = Machine {
            version: "0.1.0".to_owned(),
            threads: NonZeroUsize::new(4).unwrap(),
            config: Config::parse(r#"{"cyberpunk_tcg":{"maxThreads":16}}"#, &registry).unwrap(),
        };
        thread::spawn(move || service.run(&registry, &machine));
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
    let status = head.split(' ').nth(1).unwrap().parse().unwrap();
    if !head.to_lowercase().contains("transfer-encoding: chunked") {
        return (status, payload.to_owned());
    }
    // Une longue réponse (`play`) arrive par morceaux : sa taille en hexadécimal, puis ses octets (de l'ASCII).
    let (mut rest, mut whole) = (payload, String::new());
    while let Some((size, after)) = rest.split_once("\r\n") {
        let size = usize::from_str_radix(size, 16).unwrap();
        whole.push_str(&after[..size]);
        rest = &after[(size + 2).min(after.len())..];
    }

    (status, whole)
}

/// Ce qu'une campagne recopie : les fils du service, le plafond et les défauts de la recherche, tels qu'il les a lus.
#[test]
fn health_rend_les_reglages_du_jeu_que_le_service_a_lus() {
    let mut stream = TcpStream::connect(("127.0.0.1", port())).unwrap();
    stream
        .write_all(b"GET /health HTTP/1.1\r\nHost: engine\r\nConnection: close\r\n\r\n")
        .unwrap();
    let mut raw = String::new();
    stream.read_to_string(&mut raw).unwrap();
    let (_, body) = raw.split_once("\r\n\r\n").unwrap();

    assert_eq!(
        body,
        r#"{"service":"engine","version":"0.1.0","contract":"1.5","games":{"cyberpunk_tcg":"3.3"},"threads":4,"settings":{"cyberpunk_tcg":{"budgetMeasure":{"againstBaseline":{"playouts1000":90,"playouts200":360,"playouts50":360,"playouts5000":36},"againstBudgetBelow":{"playouts1000":90,"playouts200":180,"playouts5000":36}},"combos":{"countersLimit":100,"limit":100},"maxThreads":16,"search":{"campaignPlayouts":200,"exploration":1.4142135623730951,"playouts":1000},"searchStudy":{"gamesPerPair":32}}}}"#
    );
}

/// Un état suivi par la 1.2 (`tests/states/`), enveloppé comme une route le reçoit.
fn state(name: &str) -> Value {
    let path = format!("{}/tests/states/{name}.json", env!("CARGO_MANIFEST_DIR"));
    let payload: Value = serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap();
    json!({ "version": CURRENT, "payload": payload })
}

/// L'enveloppe du contrat, puis le contenu de la route.
fn request(content: Value) -> Value {
    let mut body = json!({ "contract": "1.5", "content": "3.3" });
    body.as_object_mut()
        .unwrap()
        .extend(content.as_object().unwrap().clone());
    body
}

fn error(code: &str, message: &str) -> (u16, String) {
    let body = json!({ "code": code, "message": message }).to_string();
    (400, format!(r#"{{"contract":"1.5","error":{body}}}"#))
}

fn whole_games() -> Value {
    let path = format!("{}/tests/whole-game-vector.json", env!("CARGO_MANIFEST_DIR"));
    serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap()
}

/// Une liste suivie, telle que `tests/whole-game-vector.json` la porte.
fn list(name: &str) -> Value {
    let vector = whole_games();
    let decks = vector["games"][0]["decks"].as_array().unwrap();
    decks.iter().find(|deck| deck["name"] == name).unwrap()["list"].clone()
}

fn play() -> Value {
    json!({
        "decks": [
            { "name": "gig_control_ggy", "list": list("gig_control_ggy") },
            { "name": "hanako_control_bbg", "list": list("hanako_control_bbg") }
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

/// `journal` (fiche E12/2.8) : une ligne d'un siège et l'offre qu'il a reçue, à travers le service ;
/// `tests/journal_vector.rs` tient le reste.
#[test]
fn le_journal_rend_une_ligne_de_ses_deux_etats() {
    let action =
        json!({ "id": "keep_hand", "kind": "keep_hand", "label": "Garder", "rule": "7.9.2", "designates": [] });
    let fact = json!({
        "seat": 0, "kind": "mulligan", "option": "keep_hand", "designates": [], "actionId": "keep_hand"
    });
    let mut body = request(json!({
        "states": [
            { "sequence": 4, "state": state("setup-mulligan") },
            { "sequence": 5, "state": state("setup-mulligan") }
        ],
        "rows": [{
            "sequence": 5, "seat": 0, "kind": "mulligan", "rule": "7.9.2", "actionId": "keep_hand",
            "alternatives": [action], "detail": { "fact": fact }, "outcome": "accepted"
        }],
        "steps": [], "declared": null, "seat": 1
    }));

    let expected = concat!(
        r#"{"contract":"1.5","content":"3.3","result":{"rows":[{"sequence":5,"actionId":"keep_hand","alternatives":null,"#,
        r#""detail":{"fact":{"seat":0,"kind":"mulligan","option":"keep_hand","designates":[],"actionId":"keep_hand"}},"#,
        r#""publicBy":"7.9.2","masked":true,"turn":0,"pieces":[],"hand":6}],"steps":[]}}"#
    );
    assert_eq!(post("journal", &body), (200, expected.to_owned()));

    body["states"] = json!([]);
    let expected = "l'état du rang 5 manque à « states »";
    assert_eq!(post("journal", &body), error("bad_request", expected));
}

/// Un état qu'aucune partie ne produit : `400 invalid_state`, la garde rencontrée dans son message (fiche E12/3.3).
#[test]
fn un_etat_qu_aucune_partie_ne_produit_nomme_sa_garde() {
    let mut asked = state("steal-chosen");
    asked["payload"]["request"] = json!({ "seat": 0, "kind": "order_effects" });
    assert_eq!(
        post("legal-actions", &request(json!({ "state": asked }))),
        error(
            "invalid_state",
            "empty_offer : The `order_effects` request is open with no legal option: 10.7 asks nothing."
        )
    );
}

/// Une forme que le moteur ne sert pas : la seule ligne activée du corpus que le compilateur ne lit pas, qu'aucune partie
/// ne résout, puisqu'elle n'est jamais offerte (8.14).
#[test]
fn une_forme_que_le_moteur_ne_sert_pas_est_nommee() {
    let mut asked = state("delayed-trigger");
    let resolving = &mut asked["payload"]["effects"]["resolving"];
    resolving["effect"]["source"]["card"] = json!("wired-reaver");
    resolving["next"] = json!("effects.0");
    resolving["done"] = json!([]);
    assert_eq!(
        post("advance", &request(json!({ "state": asked, "declared": null }))),
        error(
            "unserved_form",
            "node/unparsed : « [BREACH] If you do, a Rival discards 1 » is no choice nor created trigger."
        )
    );
}

/// `concede` (fiche E12/3.4) : acceptée pendant la mise en place, refusée par la règle de sa fin sur une partie finie ;
/// `tests/concede_vector.rs` tient le reste.
#[test]
fn conceder_finit_la_partie_et_se_refuse_quand_elle_est_finie() {
    let (status, conceded) = post(
        "concede",
        &request(json!({ "state": state("setup-mulligan"), "seat": 1 })),
    );
    let expected = concat!(
        r#"{"contract":"1.5","content":"3.3","result":{"result":{"winner":0,"cause":"concession","rule":"1.16"},"#,
        r#""state":{"version":"1.17","payload":{"#
    );
    assert_eq!((status, &conceded[..expected.len()]), (200, expected));

    let (status, refused) = post(
        "concede",
        &request(json!({ "state": state("overtime-won"), "seat": 0 })),
    );
    let refused: Value = serde_json::from_str(&refused).unwrap();
    let expected = json!({
        "code": "game_over",
        "rule": "1.11",
        "message": "The game has already ended (overtime): seat 0 has nothing to concede (1.16)."
    });
    assert_eq!((status, &refused["refusal"]), (422, &expected));
}

/// `origin` (fiche E12/2.1) : l'état d'origine de deux listes et d'une graine ; `tests/origin_vector.rs` tient le reste.
#[test]
fn l_origine_rend_l_etat_sans_jouer_et_refuse_une_liste() {
    let mut body = request(json!({ "decks": play()["decks"], "seed": 1, "declared": null }));

    let (status, reply) = post("origin", &body);
    assert_eq!(status, 200);
    assert!(reply.starts_with(
        r#"{"contract":"1.5","content":"3.3","result":{"state":{"version":"1.17","payload":{"seed":1,"randomDraws":{"chooser":0,"decks":[0,0],"dice":0},"turn":0,"#
    ));

    body["decks"][1]["list"] = json!("# t");
    let (status, reply) = post("origin", &body);
    let refused: Value = serde_json::from_str(&reply).unwrap();
    assert_eq!((status, &refused["refusal"]["code"]), (422, &json!("deck_refused")));
}

/// La vue (fiche E12/2.4) : la main de l'autre siège par ses places, une action composée depuis la vue relue en
/// identités. Ses octets sont à `tests/view_vector.rs`.
#[test]
fn voir_masque_l_etat_pour_le_siege_et_relit_son_action() {
    let hand = |view: &Value, seat: usize| view["state"]["seats"][seat]["zones"]["hand"][0].clone();
    let ask = |seat: Value, action: Value| {
        let body = json!({ "state": state("setup-first-turn"), "seat": seat, "action": action });
        let (status, payload) = post("view", &request(body));
        assert_eq!(status, 200, "{payload}");
        serde_json::from_str::<Value>(&payload).unwrap()["result"].clone()
    };
    let whole = ask(Value::Null, Value::Null);
    let real = hand(&whole, 0)["id"].as_str().unwrap().to_owned();
    assert_eq!((&whole["masked"], &whole["action"]), (&json!(false), &Value::Null));
    assert!(whole["state"].get("seed").is_some());

    // Le siège 1 ne voit de cette carte que sa place ; l'action qu'il compose avec elle désigne la même carte.
    let rival = ask(json!(1), json!("call_legend:s0-hand-00"));
    assert_eq!(
        hand(&rival, 0),
        json!({ "id": "s0-hand-00", "hidden": true, "state": null })
    );
    assert_eq!(rival["action"], json!(format!("call_legend:{real}")));
    assert!(rival["state"].get("seed").is_none());
    // Sans place, ou sans action du jeu, l'identifiant revient tel quel.
    for action in ["keep_hand", "no_such_action:s0-hand-00"] {
        assert_eq!(ask(json!(1), json!(action))["action"], json!(action));
    }

    // L'offre est au seul siège demandé (fiche E12/2.6) : la clef est là, vide, pour l'autre.
    assert_eq!(rival["legalActions"], json!([]));
    assert_eq!(whole["legalActions"], json!([]));
    assert!(rival.get("unserved").is_none());
}

#[test]
fn voir_refuse_un_siege_ou_une_action_qui_n_en_est_pas_un() {
    for (seat, action, expected) in [
        (json!(2), Value::Null, "A seat is 0 or 1, not 2."),
        (json!("0"), Value::Null, "« seat » est un entier"),
        (json!(0), json!(7), "« action » est une chaîne"),
    ] {
        let body = json!({ "state": state("setup-first-turn"), "seat": seat, "action": action });
        assert_eq!(post("view", &request(body)), error("bad_request", expected));
    }
}

/// `decide` (fiche E12/2.2) : la réponse d'un siège, sans l'appliquer ; `tests/decide_vector.rs` tient le reste.
#[test]
fn decider_rend_la_reponse_d_un_siege_et_refuse_un_siege_non_demande() {
    let mut body = request(json!({
        "state": state("setup-first-or-second"), "declared": declaration(), "seat": 0, "behaviour": null, "answered": 0
    }));
    let answered =
        r#"{"contract":"1.5","content":"3.3","result":{"decision":{"actionId":"go_first","decidedBy":"declared"}}}"#;
    assert_eq!(post("decide", &body), (200, answered.to_owned()));

    body["seat"] = json!(1);
    let refused = r#"{"contract":"1.5","content":"3.3","refusal":{"code":"action_refused","rule":"7.5.2","message":"Seat 1 is not asked: the `first_or_second` request waits for seat 0."}}"#;
    assert_eq!(post("decide", &body), (422, refused.to_owned()));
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
fn repondre_a_first_or_second_rend_200_et_sans_demande_le_refus_de_rien_demande() {
    let body = request(json!({
        "state": state("setup-first-or-second"),
        "declared": declaration(),
        "seat": 0,
        "action": "go_first"
    }));
    let (status, reply) = post("answer", &body);
    assert_eq!(status, 200);
    assert!(reply.starts_with(r#"{"contract":"1.5","content":"3.3","result":{"fact":{"seat":0,"kind":"first_or_second","option":"go_first","designates":[],"actionId":"go_first"},"paid":[],"skipped":[],"state":{"version":"1.17","payload":{"seed":null,"randomDraws":{"chooser":2,"decks":[0,0],"dice":0},"turn":0,"firstPlayer":0,"#));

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
            r#"{"contract":"1.5","content":"3.3","refusal":{"code":"action_refused","rule":"7.5.2","message":"Seat 1 is not asked: the `first_or_second` request waits for seat 0."}}"#.to_owned()
        )
    );

    // Fiche 4.1, D.2 : `steal-chosen` n'a AUCUNE demande ouverte (request null, tour 6) — `Referee::answer()`
    // rend le refus de `ActionVerdict::nothing_asked` (Referee.php:137-143), règle 8.1 hors de la mise en place.
    let later = request(json!({ "state": state("steal-chosen"), "declared": null, "seat": 0, "action": "go_first" }));
    assert_eq!(
        post("answer", &later),
        (
            422,
            r#"{"contract":"1.5","content":"3.3","refusal":{"code":"action_refused","rule":"8.1","message":"No seat is asked anything: \"go_first\" from seat 0 answers nothing."}}"#.to_owned()
        )
    );
    // Contre-cas de borne (D.2) : le même état au tour 0 tombe sur la règle 7.4 — seul le tour de l'état décide.
    let mut turn_zero = state("steal-chosen");
    turn_zero["payload"]["turn"] = json!(0);
    let at_zero = request(json!({ "state": turn_zero, "declared": null, "seat": 0, "action": "go_first" }));
    assert_eq!(
        post("answer", &at_zero),
        (
            422,
            r#"{"contract":"1.5","content":"3.3","refusal":{"code":"action_refused","rule":"7.4","message":"No seat is asked anything: \"go_first\" from seat 0 answers nothing."}}"#.to_owned()
        )
    );
}

#[test]
fn lister_les_actions_legales_sans_demande_rend_offer_null() {
    // Fiche 4.1, D.2 : `steal-chosen` n'a aucune demande ouverte — `LegalActions::offer()` rend null
    // (LegalActions.php:46-48), la route rend `{"offer":null}`.
    let body = request(json!({ "state": state("steal-chosen") }));

    assert_eq!(
        post("legal-actions", &body),
        (
            200,
            r#"{"contract":"1.5","content":"3.3","result":{"offer":null}}"#.to_owned()
        )
    );
}

/// Le payload d'un état suivi, tel que le fichier l'écrit (json_encode du PHP, l'ordre de `toArray()`).
fn payload_bytes(name: &str) -> String {
    let path = format!("{}/tests/states/{name}.json", env!("CARGO_MANIFEST_DIR"));
    std::fs::read_to_string(path).unwrap().trim().to_owned()
}

/// La forme `{"step":null,"skipped":[],"state":…}` d'un `advance` au repos (fiche 4.1), l'état reçu réécrit
/// sous sa version courante — ce que `ParityBodies::atRest()` écrit côté harnais.
fn at_rest(name: &str) -> (u16, String) {
    (
        200,
        format!(
            "{{\"contract\":\"1.5\",\"content\":\"3.2\",\"result\":{{\"step\":null,\"skipped\":[],\"state\":{{\"version\":\"{CURRENT}\",\"payload\":{}}}}}}}",
            payload_bytes(name)
        ),
    )
}

#[test]
fn avancer_sur_un_etat_au_repos_rend_la_forme_step_null() {
    // Fiche 4.1, D.2 : une demande ouverte (`setup-first-or-second`, partie déclarée) — `Referee::advance()`
    // rend null, la route rend la forme au repos, l'état reçu réécrit à l'octet.
    let resting = request(json!({
        "state": state("setup-first-or-second"),
        "declared": declaration()
    }));
    assert_eq!(post("advance", &resting), at_rest("setup-first-or-second"));

    // Une partie FINIE (result non nul) est au repos aussi : `overtime-won`, graine posée pour que le hasard
    // se compose sans déclaration (une partie finie ne tire jamais, la graine est inerte).
    let mut finished = state("overtime-won");
    finished["payload"]["seed"] = json!(15);
    let done = request(json!({ "state": finished, "declared": null }));
    let (status, reply) = post("advance", &done);
    assert_eq!(status, 200, "{reply}");
    let result: Value = serde_json::from_str(&reply).unwrap();
    assert_eq!(result["result"]["step"], Value::Null);
    assert_eq!(result["result"]["skipped"], json!([]));
    assert_eq!(
        result["result"]["state"]["payload"]["result"]["cause"],
        json!("overtime")
    );

    // Contre-cas (D.2) : `delayed-trigger` (graine 15, aucune demande) PREND un pas — `finish_effect`, prouvé
    // par le premier test de ce fichier —, tandis que le même état avec une demande ouverte se repose.
    let mut asked = state("delayed-trigger");
    asked["payload"]["request"] = json!({ "seat": 1, "kind": "main_phase" });
    let resting = request(json!({ "state": asked, "declared": null }));
    let (status, reply) = post("advance", &resting);
    assert_eq!(status, 200, "{reply}");
    let result: Value = serde_json::from_str(&reply).unwrap();
    assert_eq!(result["result"]["step"], Value::Null);

    // D.2, `activeSeat` nul contre `activeSeat = 0` (TurnSteps.php:65, la correction de `turn/attack.rs`) :
    // Main Phase sans attaque ni remplacement ni demande — `activeSeat` nul, c'est le repos ;
    // `activeSeat = 0`, `EffectEngine::next()` sert `resume_main_phase` avant.
    let mut no_seat = state("delayed-trigger");
    no_seat["payload"]["effects"]["resolving"] = Value::Null;
    no_seat["payload"]["effects"]["resolver"] = Value::Null;
    no_seat["payload"]["effects"]["pending"] = json!([]);
    no_seat["payload"]["activeSeat"] = Value::Null;
    let resting = request(json!({ "state": no_seat.clone(), "declared": null }));
    let (status, reply) = post("advance", &resting);
    assert_eq!(status, 200, "{reply}");
    let result: Value = serde_json::from_str(&reply).unwrap();
    assert_eq!(result["result"]["step"], Value::Null, "activeSeat nul : le repos");

    let mut with_seat = no_seat;
    with_seat["payload"]["activeSeat"] = json!(1);
    let resuming = request(json!({ "state": with_seat, "declared": null }));
    let (status, reply) = post("advance", &resuming);
    assert_eq!(status, 200, "{reply}");
    let result: Value = serde_json::from_str(&reply).unwrap();
    assert_eq!(
        result["result"]["step"]["step"],
        json!("resume_main_phase"),
        "activeSeat posé : resume_main_phase"
    );
}

#[test]
fn jouer_une_partie_la_rend_de_l_origine_a_la_fin() {
    // Fiche 4.2 : l'empreinte est comparée au PHP par `tests/whole_game_vector.rs` et par le harnais de parité ; ici,
    // la forme du `result` à travers le socket.
    let (status, reply) = post("play", &request(play()));
    assert_eq!(status, 200, "{reply}");
    assert!(reply.starts_with(
        r#"{"contract":"1.5","content":"3.3","result":{"origin":{"version":"1.17","payload":{"seed":7,"randomDraws":{"chooser":0,"decks":[0,0],"dice":0},"turn":0,"#
    ));
    assert!(reply.ends_with(r#"","trace":null}}"#));

    let mut traced = play();
    traced["trace"] = json!(true);
    let (status, with_trace) = post("play", &request(traced));
    assert_eq!(status, 200);
    let read = |reply: &str| serde_json::from_str::<Value>(reply).unwrap()["result"].clone();
    let (mut kept, result) = (read(&with_trace), read(&reply));
    assert_eq!(kept["trace"][0]["step"]["step"], json!("roll_for_chooser"));
    assert_eq!(
        kept["trace"].as_array().unwrap().last().unwrap()["state"],
        result["end"]["payload"]
    );
    kept["trace"] = Value::Null;
    assert_eq!(kept, result, "la trace ne change rien d'autre");
}

#[test]
fn une_partie_sans_empreinte_rend_les_memes_faits_et_la_meme_fin() {
    // Fiche E13/1.2 : `fingerprint: true` est le corps d'aujourd'hui à l'octet, `false` les mêmes faits et la même fin.
    let asking = |fingerprint: Value| {
        let mut body = play();
        body["fingerprint"] = fingerprint;
        body
    };
    let (_, said_nothing) = post("play", &request(play()));
    assert_eq!(post("play", &request(asking(json!(true)))), (200, said_nothing.clone()));

    let (status, refused) = post("play", &request(asking(json!(false))));
    assert_eq!(status, 200, "{refused}");
    let print = serde_json::from_str::<Value>(&said_nothing).unwrap()["result"]["fingerprint"].clone();
    assert_eq!(print.as_str().unwrap().len(), 64);
    // À l'octet : seule l'empreinte diffère, `null` à sa place, jamais une chaîne qui y ressemble.
    assert_eq!(refused, said_nothing.replace(&print.to_string(), "null"));

    let mut traced = asking(json!(false));
    traced["trace"] = json!(true);
    assert_eq!(
        post("play", &request(traced)),
        error(
            "bad_request",
            "« trace » demande chaque état écrit, « fingerprint » à false le refuse"
        )
    );
    assert_eq!(
        post("play", &request(asking(Value::Null))),
        error("bad_request", "« fingerprint » est un booléen")
    );
    // Une clef inconnue reste refusée par le message d'avant.
    let mut unknown = play();
    unknown["empreinte"] = json!(false);
    assert_eq!(
        post("play", &request(unknown)),
        error(
            "bad_request",
            "les clefs attendues sont decks, seed, behaviours, trace ; manquantes : [], inconnues : [empreinte]"
        )
    );
}

#[test]
fn une_liste_refusee_est_un_422_avec_sa_regle() {
    let mut body = play();
    body["decks"][1]["list"] = json!("# court\n// Legends\n1 Padre: Man of the Cross\n");
    assert_eq!(
        post("play", &request(body.clone())),
        (
            422,
            r#"{"contract":"1.5","content":"3.3","refusal":{"code":"deck_refused","rule":"7.3","message":"The deck « court » is refused: rule 7.3: 1 Legend card(s), a deck contains 3 (line 3); rule 7.3.2: a main deck of 0 cards, not 40 to 50."}}"#.to_owned()
        )
    );
    body["decks"][1]["list"] = json!("1 Padre: Man of the Cross\n");
    let (status, reply) = post("play", &request(body));
    assert_eq!(status, 422);
    assert!(reply.contains(r#""code":"deck_refused","rule":null,"#), "{reply}");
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
        error(
            "bad_request",
            "Unknown CPU behaviour \"aggro\": expected baseline, random, mcts."
        )
    );
    assert_eq!(
        post("play", &one_deck),
        error("bad_request", "« decks » est une liste de deux, siège 0 puis siège 1")
    );
}

/// Deux parties ne partagent rien : vingt requêtes posées ensemble, sur les quatre fils du service, rendent chacune la
/// partie de SA graine, à l'octet celle du PHP (`tests/whole-game-vector.json`, clef `untraced`).
#[test]
fn des_parties_jouees_en_meme_temps_rendent_chacune_leurs_octets() {
    let vector = whole_games();
    let games = vector["games"].as_array().unwrap();
    thread::scope(|scope| {
        for case in games.iter().cycle().take(4 * games.len()) {
            scope.spawn(move || {
                let mut body = play();
                body["decks"] = case["decks"].clone();
                body["seed"] = case["seed"].clone();
                let (status, answer) = post("play", &request(body));
                assert_eq!(status, 200, "{answer}");
                let result = answer
                    .strip_prefix(r#"{"contract":"1.5","content":"3.3","result":"#)
                    .and_then(|rest| rest.strip_suffix('}'))
                    .unwrap();
                let hash: String = Sha256::digest(version::as_hashed(result))
                    .iter()
                    .map(|byte| format!("{byte:02x}"))
                    .collect();
                assert_eq!(json!(hash), case["untraced"], "graine {}", case["seed"]);
            });
        }
    });
}

/// La route `step` à travers le socket : le pas que les règles imposent, `null` vers un autre état, et ses erreurs. Le
/// pas à l'octet est à `tests/step_vector.rs`.
#[test]
fn step_rend_le_pas_d_un_rang() {
    let mut before = state("setup-first-turn");
    before["payload"]["seed"] = json!(7);
    let (status, taken) = post("advance", &request(json!({ "state": before, "declared": null })));
    assert_eq!(status, 200, "{taken}");
    let taken = serde_json::from_str::<Value>(&taken).unwrap()["result"].take();
    let ask = |after: &Value, seat: Value, by: Value| {
        let body = json!({ "before": before, "after": after, "declared": null, "seat": seat, "by": by });
        post("step", &request(body))
    };
    let imposed = json!({ "kind": "imposed" });
    let (status, payload) = ask(&taken["state"], json!(0), imposed.clone());
    let answered: Value = serde_json::from_str(&payload).unwrap();
    assert_eq!(
        (status, &answered["result"]["step"]["step"]),
        (200, &taken["step"]["step"]),
        "{payload}"
    );
    let (status, payload) = ask(&before, Value::Null, imposed);
    let answered: Value = serde_json::from_str(&payload).unwrap();
    assert_eq!((status, &answered["result"]), (200, &json!({ "step": null })));
    let form = "« by » est un objet dont « kind » vaut imposed, answer ou concession";
    assert_eq!(
        ask(&before, Value::Null, json!({ "kind": "origin" })),
        error("bad_request", form)
    );
}

fn campaign(seeds: u64, threads: u64) -> Value {
    let list = |name: &str, signature: &str| json!({ "name": name, "list": list(name), "signature": signature });
    json!({
        "configuration": {
            "format": "1.0",
            "deck": "gig_control_ggy",
            "opponents": { "lists": ["hanako_control_bbg"] },
            "behaviours": { "deck": "baseline", "opponent": "baseline" },
            "seeds": seeds,
            "variants": [
                { "deckHand": "mulligan", "opponentHand": null, "first": "deck" },
                { "deckHand": "keep", "opponentHand": null, "first": "deck" }
            ],
            "synthesis": ["measures", "variants"],
            "threads": threads
        },
        "seed": 7,
        "deck": list("gig_control_ggy", "ggy"),
        "opponents": [list("hanako_control_bbg", "bbg")]
    })
}

/// Une campagne jouée : sa mémoire au plus haut, et le corps sans elle, le même d'un appel à l'autre.
fn measured((status, body): (u16, String)) -> (u16, String) {
    let (before, after) = body
        .split_once(r#""peakMemory":"#)
        .expect("une campagne dit sa mémoire");
    let (bytes, after) = after.split_once(',').unwrap();
    assert!(bytes.parse::<u64>().unwrap() > 1024 * 1024, "{bytes} octets");

    (status, format!("{before}{after}"))
}

/// La synthèse seule sous `result`, la même à l'octet quel que soit le nombre de fils demandé ; ses comptes sont tenus par
/// `src/campaign/tests.rs`.
#[test]
fn une_campagne_rend_sa_synthese_seule() {
    let (status, alone) = measured(post("campaign", &request(campaign(4, 1))));

    assert_eq!(status, 200);
    assert!(alone.starts_with(
        r#"{"contract":"1.5","content":"3.3","result":{"format":"1.1","games":8,"opponents":[{"signature":"bbg","lists":["hanako_control_bbg"],"first":{"games":8,"wins":"#
    ));
    assert!(alone.contains(
        r#""second":{"games":0,"wins":0,"draws":0,"actions":null,"measures":{"powerPlayed":{"total":0,"inWins":0},"#
    ));
    assert_eq!(
        measured(post("campaign", &request(campaign(4, 16)))),
        (200, alone.clone())
    );

    // Un client écrit pour la forme d'avant la mémoire (E17/2.7) est servi de même ; un contenu d'une autre version majeure, non.
    let mut before = request(campaign(4, 1));
    before["contract"] = json!("1.4");
    assert_eq!(measured(post("campaign", &before)), (200, alone));
    before["content"] = json!("2.1");
    assert_eq!(post("campaign", &before).0, 400);
}

#[test]
fn une_campagne_mal_dite_est_une_erreur_et_une_liste_refusee_un_422() {
    let mut body = campaign(1, 1);
    body["deck"]["list"] = json!("# court\n// Legends\n1 Padre: Man of the Cross\n");
    let (status, reply) = post("campaign", &request(body));
    let refused: Value = serde_json::from_str(&reply).unwrap();
    assert_eq!((status, &refused["refusal"]["code"]), (422, &json!("deck_refused")));

    let mut body = campaign(1, 1);
    body["opponents"][0].as_object_mut().unwrap().remove("signature");
    assert_eq!(
        post("campaign", &request(body)),
        error(
            "bad_request",
            "les clefs attendues sont name, list, signature ; manquantes : [signature], inconnues : []"
        )
    );

    let mut body = campaign(1, 1);
    body["configuration"]["opponents"] = json!({ "lists": ["yyr"] });
    assert_eq!(
        post("campaign", &request(body)),
        error(
            "bad_request",
            "« opponents » porte [hanako_control_bbg], la configuration demande [yyr]"
        )
    );
}

/// `progressEvery` dit d'abord le total, et finit par la réponse ordinaire, à l'octet, sa mémoire exceptée ;
/// un rythme qui n'en est pas un est refusé avant de jouer.
#[test]
fn une_campagne_qui_dit_sa_progression_rend_la_meme_reponse() {
    let asked = |every: Value| {
        let mut body = campaign(4, 2);
        body["progressEvery"] = every;

        post("campaign", &request(body))
    };

    let (status, lines) = asked(json!(1));
    let (first, answer) = lines.split_once('\n').unwrap();
    assert_eq!(
        first,
        r#"{"contract":"1.5","content":"3.3","progress":{"done":0,"total":8}}"#
    );
    let answer = answer.lines().last().unwrap().to_owned();
    assert_eq!(
        measured((status, answer)),
        measured(post("campaign", &request(campaign(4, 2))))
    );
    for wrong in [json!(0), json!(-1), json!(4_294_967_296_u64)] {
        assert_eq!(
            asked(wrong),
            error("bad_request", "« progressEvery » est un nombre de secondes, au moins 1")
        );
    }
    assert_eq!(
        asked(json!("1")),
        error("bad_request", "« progressEvery » est un entier")
    );
}
