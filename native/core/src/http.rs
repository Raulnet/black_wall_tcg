//! Le serveur HTTP du core : il reçoit une requête `/{slug}/{route}` et l'adresse au moteur du jeu nommé.
//!
//! Le travail est coupé en deux pour être testable sans réseau : [`route`] est une fonction pure (une requête en
//! entrée, une [`Reply`] en sortie, rien d'écrit nulle part) ; [`Service`] ne fait que lire le socket, appeler
//! [`route`] et écrire la réponse. Le serveur est synchrone : une requête à la fois, dans l'ordre d'arrivée.

use std::error::Error;

use serde_json::{Value, json};
use tiny_http::{Header, Response, Server};

use crate::engine::EngineRequest;
use crate::registry::Registry;

/// La réponse HTTP que le core rend : un statut et un corps JSON.
#[derive(Debug, Clone, PartialEq)]
pub struct Reply {
    pub status: u16,
    pub body: Value,
}

impl Reply {
    /// Une erreur du SERVICE (requête illisible, jeu sans moteur, chemin inconnu) — une forme distincte d'un refus
    /// rendu par un moteur (`{"refusal": …}`), pour qu'un appelant ne confonde jamais les deux.
    fn error(status: u16, code: &str, message: String) -> Self {
        Self {
            status,
            body: json!({ "error": { "code": code, "message": message } }),
        }
    }
}

/// Adresse une requête au moteur du jeu qu'elle nomme.
///
/// - `GET /health` → 200, la version du service et les jeux enregistrés ;
/// - `/{slug}/…` d'un jeu sans moteur → 404 `no_engine` ;
/// - un corps qui n'est pas du JSON → 400 `bad_request` ;
/// - le moteur répond → 200 et sa réponse telle quelle ;
/// - le moteur refuse → 422 `{"refusal": {"code", "message"}}`.
pub fn route(registry: &Registry, version: &str, method: &str, url: &str, body: &str) -> Reply {
    // Le chemin sans la chaîne de requête, sans les barres obliques des bords : `/cyberpunk_tcg/advance?x=1` donne
    // le slug `cyberpunk_tcg` et la route `advance`.
    let path = url.split('?').next().unwrap_or_default().trim_matches('/');
    let (slug, rest) = path.split_once('/').unwrap_or((path, ""));

    if slug == "health" && rest.is_empty() {
        return health(registry, version, method);
    }
    if slug.is_empty() {
        return Reply::error(404, "not_found", "aucun jeu n'est nommé dans le chemin".to_owned());
    }
    // `let … else` : si le registre rend `None`, on sort tout de suite avec la réponse « pas de moteur ».
    let Some(engine) = registry.engine(slug) else {
        return Reply::error(
            404,
            "no_engine",
            format!("le jeu « {slug} » n'a pas de moteur enregistré"),
        );
    };
    let body = match parse_body(body) {
        Ok(body) => body,
        Err(message) => return Reply::error(400, "bad_request", message),
    };
    let request = EngineRequest {
        method: method.to_owned(),
        route: rest.to_owned(),
        body,
    };

    // `match` doit traiter tous les cas du `Result` : le compilateur refuse d'oublier le refus.
    match engine.handle(&request) {
        Ok(answer) => Reply {
            status: 200,
            body: answer,
        },
        Err(refusal) => Reply {
            status: 422,
            body: json!({ "refusal": { "code": refusal.code, "message": refusal.message } }),
        },
    }
}

fn health(registry: &Registry, version: &str, method: &str) -> Reply {
    if method != "GET" {
        return Reply::error(
            405,
            "method_not_allowed",
            format!("/health ne répond qu'à GET, pas à {method}"),
        );
    }

    Reply {
        status: 200,
        body: json!({ "service": "engine", "version": version, "games": registry.slugs() }),
    }
}

/// Un corps vide est `null` ; sinon il doit être du JSON.
fn parse_body(body: &str) -> Result<Value, String> {
    if body.trim().is_empty() {
        return Ok(Value::Null);
    }

    serde_json::from_str(body).map_err(|error| format!("le corps de la requête n'est pas du JSON : {error}"))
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

    /// Sert les requêtes, une à la fois, sans jamais rendre la main. Une réponse qui ne s'écrit pas (le client a
    /// raccroché) est signalée sur la sortie d'erreur et n'arrête pas le service.
    pub fn run(self, registry: &Registry, version: &str) {
        for mut request in self.server.incoming_requests() {
            let mut body = String::new();
            let reply = match request.as_reader().read_to_string(&mut body) {
                Ok(_) => route(registry, version, request.method().as_str(), request.url(), &body),
                Err(error) => Reply::error(400, "bad_request", format!("le corps ne se lit pas en UTF-8 : {error}")),
            };
            let header = Header::from_bytes("Content-Type", "application/json").expect("un en-tête ASCII constant");
            let response = Response::from_string(reply.body.to_string())
                .with_status_code(reply.status)
                .with_header(header);
            if let Err(error) = request.respond(response) {
                eprintln!("engine: la réponse ne s'est pas écrite : {error}");
            }
        }
    }
}

#[cfg(test)]
mod tests {
    use std::sync::{Arc, Mutex};

    use super::*;
    use crate::engine::{GameEngine, Refusal};

    /// Un moteur factice : il garde chaque requête reçue et refuse la route `refuse`. Le core ne le connaît que par
    /// le trait — c'est ce que ces tests prouvent.
    struct FakeEngine {
        received: Arc<Mutex<Vec<EngineRequest>>>,
    }

    impl GameEngine for FakeEngine {
        fn slug(&self) -> &str {
            "fake_game"
        }

        fn handle(&self, request: &EngineRequest) -> Result<Value, Refusal> {
            self.received.lock().unwrap().push(request.clone());
            if request.route == "refuse" {
                return Err(Refusal {
                    code: "fake_rule".to_owned(),
                    message: "refusé par le moteur factice".to_owned(),
                });
            }

            Ok(json!({ "echo": request.body }))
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

    #[test]
    fn le_moteur_enregistre_recoit_sa_requete_sans_que_le_core_le_nomme() {
        let (registry, received) = registry();

        let reply = route(
            &registry,
            "0.1.0",
            "POST",
            "/fake_game/advance?trace=1",
            r#"{"turn":3}"#,
        );

        assert_eq!(
            reply,
            Reply {
                status: 200,
                body: json!({ "echo": { "turn": 3 } })
            }
        );
        assert_eq!(
            *received.lock().unwrap(),
            vec![EngineRequest {
                method: "POST".to_owned(),
                route: "advance".to_owned(),
                body: json!({ "turn": 3 }),
            }]
        );
    }

    #[test]
    fn un_jeu_sans_moteur_n_est_pas_un_refus() {
        let (registry, received) = registry();

        let no_engine = route(&registry, "0.1.0", "POST", "/unknown_game/advance", "{}");
        let refused = route(&registry, "0.1.0", "POST", "/fake_game/refuse", "");

        assert_eq!(no_engine.status, 404);
        assert_eq!(no_engine.body["error"]["code"], "no_engine");
        assert_eq!(refused.status, 422);
        assert_eq!(
            refused.body,
            json!({ "refusal": { "code": "fake_rule", "message": "refusé par le moteur factice" } })
        );
        // Seule la requête adressée au jeu enregistré l'a atteint, avec un corps vide lu comme `null`.
        assert_eq!(received.lock().unwrap().len(), 1);
        assert_eq!(received.lock().unwrap()[0].body, Value::Null);
    }

    #[test]
    fn health_rend_la_version_et_les_jeux_enregistres() {
        let (registry, _) = registry();

        let reply = route(&registry, "9.9.9", "GET", "/health", "");

        assert_eq!(
            reply,
            Reply {
                status: 200,
                body: json!({ "service": "engine", "version": "9.9.9", "games": ["fake_game"] })
            }
        );
        assert_eq!(route(&registry, "9.9.9", "POST", "/health", "").status, 405);
    }

    #[test]
    fn un_corps_illisible_et_un_chemin_sans_jeu_sont_des_erreurs_du_service() {
        let (registry, received) = registry();

        let unreadable = route(&registry, "0.1.0", "POST", "/fake_game/advance", "{pas du json");
        let nowhere = route(&registry, "0.1.0", "GET", "/", "");

        assert_eq!(unreadable.status, 400);
        assert_eq!(unreadable.body["error"]["code"], "bad_request");
        assert_eq!(nowhere.status, 404);
        assert_eq!(nowhere.body["error"]["code"], "not_found");
        assert!(received.lock().unwrap().is_empty());
    }
}
