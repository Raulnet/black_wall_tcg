//! Chaque forme du contrat (`native/core/CONTRACT.md`) tenue sur un moteur factice, que le core ne connaît que par le
//! trait. Les attendus sont des TEXTES : l'ordre des clefs et l'octet de chaque réponse font partie du contrat.

use std::sync::{Arc, Mutex};

use serde_json::json;

use super::*;

/// Un moteur factice : il garde chaque requête reçue, et rend l'issue que nomme la clef `outcome` du corps.
struct FakeEngine {
    received: Arc<Mutex<Vec<EngineRequest>>>,
}

impl GameEngine for FakeEngine {
    fn slug(&self) -> &str {
        "fake_game"
    }

    fn content(&self) -> &str {
        "2.3"
    }

    fn handle(&self, request: &EngineRequest) -> Outcome {
        self.received.lock().unwrap().push(request.clone());
        let message = || "dit par le moteur factice".to_owned();
        match request.body.get("outcome").and_then(Value::as_str).unwrap_or_default() {
            // Un ordre de clefs que `serde_json::Value` ne garderait pas : le core le recopie tel quel.
            "answered" => Outcome::Answered(RawJson::new(r#"{"zeta":1,"alpha":"é\/"}"#)),
            "refused" => Outcome::Refused(Refusal {
                code: "fake_rule".to_owned(),
                rule: Some("8.10".to_owned()),
                message: message(),
            }),
            "refused_without_rule" => Outcome::Refused(Refusal {
                code: "fake_list".to_owned(),
                rule: None,
                message: message(),
            }),
            "not_migrated" => Outcome::NotMigrated { message: message() },
            "invalid_state" => Outcome::InvalidState {
                guard: "fake_guard".to_owned(),
                message: message(),
            },
            "unserved_form" => Outcome::UnservedForm {
                form: "fake_form".to_owned(),
                message: message(),
            },
            "unreadable" => Outcome::UnreadableState { message: message() },
            "measured" => Outcome::Measured {
                result: RawJson::new(r#"{"zeta":1,"alpha":"é\/"}"#),
                engine: Duration::from_micros(4213),
                peak_memory: None,
            },
            "measured_memory" => Outcome::Measured {
                result: RawJson::new(r#"{"zeta":1,"alpha":"é\/"}"#),
                engine: Duration::from_micros(4213),
                peak_memory: Some(65_536),
            },
            "measured_not_json" => Outcome::Measured {
                result: RawJson::new("{pas du json"),
                engine: Duration::from_micros(4213),
                peak_memory: None,
            },
            "not_json" => Outcome::Answered(RawJson::new("{pas du json")),
            "panic" => panic!("le moteur factice panique"),
            _ => Outcome::BadRequest { message: message() },
        }
    }
}

fn registry() -> (Registry, Arc<Mutex<Vec<EngineRequest>>>) {
    let received = Arc::new(Mutex::new(Vec::new()));
    let mut registry = Registry::new();
    registry
        .register(Box::new(FakeEngine {
            received: Arc::clone(&received),
        }))
        .unwrap();

    (registry, received)
}

/// Un service de `threads` fils sur les réglages par défaut : douze fils au plafond.
fn machine(registry: &Registry, threads: usize) -> Machine {
    Machine {
        version: "9.9.9".to_owned(),
        threads: NonZeroUsize::new(threads).unwrap(),
        config: Config::defaults(registry).unwrap(),
    }
}

/// `POST /fake_game/{route}` avec l'enveloppe attendue et une issue demandée au moteur factice.
fn post(registry: &Registry, route_path: &str, outcome: &str) -> Reply {
    let body = format!(r#"{{"contract":"1.5","content":"2.3","outcome":"{outcome}"}}"#);
    route(
        registry,
        &machine(registry, 1),
        "POST",
        &format!("/fake_game/{route_path}"),
        &body,
    )
}

fn reply(status: u16, body: &str) -> Reply {
    Reply {
        status,
        body: body.to_owned(),
        engine: None,
    }
}

#[test]
fn la_duree_du_moteur_est_a_cote_d_un_corps_inchange() {
    let (registry, _) = registry();

    let measured = post(&registry, "play", "measured");

    assert_eq!(measured.engine, Some(Duration::from_micros(4213)));
    let body = measured.body.clone();
    assert_eq!(reply(200, &body), post(&registry, "play", "answered"));
    // Un `result` qui n'est pas du JSON reste un défaut, mesuré ou non.
    assert_eq!(post(&registry, "play", "measured_not_json").status, 500);
}

/// La clef est avant la dernière, qui dit toujours laquelle des quatre formes c'est.
#[test]
fn la_memoire_mesuree_est_a_cote_du_result_qu_elle_ne_change_pas() {
    let (registry, _) = registry();

    assert_eq!(
        post(&registry, "campaign", "measured_memory").body,
        r#"{"contract":"1.5","content":"2.3","peakMemory":65536,"result":{"zeta":1,"alpha":"é\/"}}"#
    );
}

#[test]
fn server_timing_dit_le_moteur_s_il_s_est_mesure_puis_le_service() {
    let service = Duration::from_nanos(15_000_021);
    assert_eq!(server_timing(None, service), "service;dur=15.000021");
    assert_eq!(
        server_timing(Some(Duration::from_micros(4213)), service),
        "engine;dur=4.213000, service;dur=15.000021"
    );
}

#[test]
fn le_moteur_recoit_sa_route_et_son_contenu_sans_l_enveloppe() {
    let (registry, received) = registry();

    let answered = route(
        &registry,
        &machine(&registry, 1),
        "POST",
        "/fake_game/legal-actions?trace=1",
        r#"{"content":"2.1","outcome":"answered","contract":"1.5","state":{"turn":3}}"#,
    );

    assert_eq!(
        answered,
        reply(
            200,
            r#"{"contract":"1.5","content":"2.3","result":{"zeta":1,"alpha":"é\/"}}"#
        )
    );
    let mut body = Map::new();
    body.insert("outcome".to_owned(), json!("answered"));
    body.insert("state".to_owned(), json!({ "turn": 3 }));
    assert_eq!(
        *received.lock().unwrap(),
        vec![EngineRequest {
            route: GameRoute::LegalActions,
            body,
        }]
    );
}

#[test]
fn chaque_route_atteint_le_moteur() {
    let (registry, received) = registry();

    for game_route in GameRoute::ALL {
        assert_eq!(post(&registry, game_route.path(), "answered").status, 200);
    }

    let routes: Vec<GameRoute> = received.lock().unwrap().iter().map(|request| request.route).collect();
    assert_eq!(routes, GameRoute::ALL.to_vec());
}

#[test]
fn un_refus_de_regle_une_route_non_migree_et_une_erreur_ont_trois_formes() {
    let (registry, _) = registry();

    assert_eq!(
        post(&registry, "answer", "refused"),
        reply(
            422,
            r#"{"contract":"1.5","content":"2.3","refusal":{"code":"fake_rule","rule":"8.10","message":"dit par le moteur factice"}}"#
        )
    );
    assert_eq!(
        post(&registry, "play", "refused_without_rule"),
        reply(
            422,
            r#"{"contract":"1.5","content":"2.3","refusal":{"code":"fake_list","rule":null,"message":"dit par le moteur factice"}}"#
        )
    );
    assert_eq!(
        post(&registry, "advance", "not_migrated"),
        reply(
            501,
            r#"{"contract":"1.5","content":"2.3","not_migrated":{"route":"advance","message":"dit par le moteur factice"}}"#
        )
    );
    assert_eq!(
        post(&registry, "advance", "unreadable"),
        reply(
            400,
            r#"{"contract":"1.5","error":{"code":"unreadable_state","message":"dit par le moteur factice"}}"#
        )
    );
    assert_eq!(
        post(&registry, "advance", "anything_else"),
        reply(
            400,
            r#"{"contract":"1.5","error":{"code":"bad_request","message":"dit par le moteur factice"}}"#
        )
    );
}

/// Les six routes qu'E12 ajoute sont reconnues : un moteur qui ne les sert pas encore le dit, sous leur nom, au lieu
/// d'un `404` ou d'une panique — et le service sert encore ensuite.
#[test]
fn une_route_ecrite_et_pas_encore_servie_repond_qu_elle_ne_l_est_pas() {
    let (registry, received) = registry();

    for path in ["origin", "decide", "view", "step", "journal", "concede"] {
        assert_eq!(
            post(&registry, path, "not_migrated"),
            reply(
                501,
                &format!(
                    r#"{{"contract":"1.5","content":"2.3","not_migrated":{{"route":"{path}","message":"dit par le moteur factice"}}}}"#
                )
            )
        );
        // Reconnue veut dire tenue comme les autres : la méthode est vérifiée avant le moteur.
        let get = route(
            &registry,
            &machine(&registry, 1),
            "GET",
            &format!("/fake_game/{path}"),
            "",
        );
        assert_eq!((get.status, error_code(&get)), (405, "method_not_allowed".to_owned()));
    }

    assert_eq!(received.lock().unwrap().len(), 6);
    assert_eq!(post(&registry, "play", "answered").status, 200);
}

#[test]
fn un_etat_invalide_et_une_forme_non_servie_sont_deux_erreurs_nommees() {
    let (registry, _) = registry();

    assert_eq!(
        post(&registry, "advance", "invalid_state"),
        reply(
            400,
            r#"{"contract":"1.5","error":{"code":"invalid_state","message":"fake_guard : dit par le moteur factice"}}"#
        )
    );
    assert_eq!(
        post(&registry, "advance", "unserved_form"),
        reply(
            400,
            r#"{"contract":"1.5","error":{"code":"unserved_form","message":"fake_form : dit par le moteur factice"}}"#
        )
    );
}

#[test]
fn un_moteur_qui_panique_ou_n_ecrit_pas_du_json_est_un_echec_du_moteur_et_le_service_continue() {
    let (registry, _) = registry();

    let panicked = post(&registry, "play", "panic");
    let not_json = post(&registry, "play", "not_json");

    assert_eq!(panicked.status, 500);
    assert_eq!(error_code(&panicked), "engine_failure");
    assert_eq!(not_json.status, 500);
    assert_eq!(error_code(&not_json), "engine_failure");
    // Le registre sert encore après une panique.
    assert_eq!(post(&registry, "play", "answered").status, 200);
}

fn error_code(reply: &Reply) -> String {
    let body: Value = serde_json::from_str(&reply.body).unwrap();
    assert_eq!(body["contract"], "1.5");
    body["error"]["code"].as_str().unwrap().to_owned()
}

#[test]
fn le_chemin_et_la_methode_sont_verifies_avant_le_moteur() {
    let (registry, received) = registry();
    let envelope = r#"{"contract":"1.5","content":"2.3"}"#;

    let no_engine = route(
        &registry,
        &machine(&registry, 1),
        "POST",
        "/unknown_game/advance",
        envelope,
    );
    let nowhere = route(&registry, &machine(&registry, 1), "POST", "/", envelope);
    let no_route = route(
        &registry,
        &machine(&registry, 1),
        "POST",
        "/fake_game/legal_actions",
        envelope,
    );
    let no_route_at_all = route(&registry, &machine(&registry, 1), "POST", "/fake_game", envelope);
    let get = route(&registry, &machine(&registry, 1), "GET", "/fake_game/advance", "");

    assert_eq!(
        no_engine,
        reply(
            404,
            r#"{"contract":"1.5","error":{"code":"no_engine","message":"le jeu « unknown_game » n'a pas de moteur enregistré"}}"#
        )
    );
    assert_eq!((nowhere.status, error_code(&nowhere)), (404, "not_found".to_owned()));
    assert_eq!(
        no_route,
        reply(
            404,
            r#"{"contract":"1.5","error":{"code":"no_route","message":"« legal_actions » n'est pas une route de jeu ; les routes : advance, answer, legal-actions, play, origin, decide, view, step, journal, concede, campaign"}}"#
        )
    );
    assert_eq!(
        (no_route_at_all.status, error_code(&no_route_at_all)),
        (404, "no_route".to_owned())
    );
    assert_eq!((get.status, error_code(&get)), (405, "method_not_allowed".to_owned()));
    assert!(received.lock().unwrap().is_empty());
}

#[test]
fn l_enveloppe_est_lue_avant_le_moteur() {
    let (registry, received) = registry();
    let at = |body: &str| {
        let reply = route(&registry, &machine(&registry, 1), "POST", "/fake_game/advance", body);
        (reply.status, error_code(&reply))
    };
    let bad = (400, "bad_request".to_owned());

    assert_eq!(at(""), bad);
    assert_eq!(at("{pas du json"), bad);
    assert_eq!(at(r#"["contract","1.5"]"#), bad);
    assert_eq!(at(r#"{"content":"2.3"}"#), bad);
    assert_eq!(at(r#"{"contract":1.0,"content":"2.3"}"#), bad);
    assert_eq!(at(r#"{"contract":"1.5"}"#), bad);
    assert_eq!(
        at(r#"{"contract":"1.6","content":"2.3"}"#),
        (400, "unsupported_contract".to_owned())
    );
    assert_eq!(
        at(r#"{"contract":"1.5","content":"3.0"}"#),
        (400, "unsupported_content".to_owned())
    );
    assert!(received.lock().unwrap().is_empty());
    // Un mineur de contenu plus ancien que celui du moteur est accepté.
    assert_eq!(
        route(
            &registry,
            &machine(&registry, 1),
            "POST",
            "/fake_game/advance",
            r#"{"contract":"1.5","content":"2.0","outcome":"answered"}"#
        )
        .status,
        200
    );
}

#[test]
fn health_rend_les_versions_les_jeux_enregistres_et_les_reglages_lus() {
    let (registry, _) = registry();

    assert_eq!(
        route(&registry, &machine(&registry, 4), "GET", "/health", ""),
        reply(
            200,
            r#"{"service":"engine","version":"9.9.9","contract":"1.5","games":{"fake_game":"2.3"},"threads":4,"settings":{"fake_game":{"maxThreads":12}}}"#
        )
    );
    assert_eq!(
        route(&registry, &machine(&registry, 1), "POST", "/health", "").status,
        405
    );
}

/// Un moteur qui dit combien de fils sa requête peut prendre.
struct CeilingEngine;

impl GameEngine for CeilingEngine {
    fn slug(&self) -> &str {
        "ceiling_game"
    }

    fn content(&self) -> &str {
        "1.0"
    }

    fn handle(&self, request: &EngineRequest) -> Outcome {
        self.handle_within(request, NonZeroUsize::MIN, &|_| {})
    }

    fn handle_within(&self, _request: &EngineRequest, ceiling: NonZeroUsize, _tell: &Tell<'_>) -> Outcome {
        Outcome::Answered(RawJson::new(ceiling.to_string()))
    }
}

#[test]
fn le_moteur_sait_combien_de_fils_sa_requete_peut_prendre() {
    let mut registry = Registry::new();
    registry.register(Box::new(CeilingEngine)).unwrap();
    let body = r#"{"contract":"1.5","content":"1.0"}"#;
    let granted = |threads| {
        route(
            &registry,
            &machine(&registry, threads),
            "POST",
            "/ceiling_game/campaign",
            body,
        )
        .body
    };

    assert_eq!(granted(1), r#"{"contract":"1.5","content":"1.0","result":12}"#);
    assert_eq!(granted(5), r#"{"contract":"1.5","content":"1.0","result":2}"#);
}
