//! L'exécutable `engine` : il enregistre chaque moteur de jeu dans le registre du core, puis démarre le serveur HTTP.
//!
//! C'est la seule place du workspace qui nomme un jeu — l'équivalent de `config/services.yaml`. Un second jeu
//! s'ajoute ici par une ligne `registry.register(…)`, sans toucher au core.
//!
//! L'adresse d'écoute vient de la variable d'environnement `ENGINE_ADDR` (`0.0.0.0:8080` par défaut).

use std::env;
use std::process::ExitCode;

use engine_core::{Registry, Service};
use engine_cyberpunk::CyberpunkEngine;

/// La version du service, celle du workspace (`native/Cargo.toml`), lue à la compilation.
const VERSION: &str = env!("CARGO_PKG_VERSION");
const DEFAULT_ADDRESS: &str = "0.0.0.0:8080";

fn main() -> ExitCode {
    let mut registry = Registry::new();
    if let Err(error) = registry.register(Box::new(CyberpunkEngine)) {
        eprintln!("engine: {error}");
        return ExitCode::FAILURE;
    }

    let address = env::var("ENGINE_ADDR").unwrap_or_else(|_| DEFAULT_ADDRESS.to_owned());
    let service = match Service::bind(&address) {
        Ok(service) => service,
        Err(error) => {
            eprintln!("engine: impossible d'écouter sur {address} : {error}");
            return ExitCode::FAILURE;
        }
    };
    eprintln!(
        "engine {VERSION} écoute sur {address}, jeux : {}",
        registry.slugs().join(", ")
    );
    service.run(&registry, VERSION);

    ExitCode::SUCCESS
}
