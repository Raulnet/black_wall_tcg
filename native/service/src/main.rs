//! L'exécutable `engine` : il démarre le serveur HTTP du core sur les moteurs enregistrés ([`engine_service::registry`]).
//!
//! L'adresse d'écoute vient de la variable d'environnement `ENGINE_ADDR` (`0.0.0.0:8080` par défaut), le nombre de fils
//! d'`ENGINE_THREADS` (un par cœur par défaut, [`engine_core::threads::requested`]).

use std::env;
use std::process::ExitCode;

use engine_core::{Service, threads};

/// La version du service, celle du workspace (`native/Cargo.toml`), lue à la compilation.
const VERSION: &str = env!("CARGO_PKG_VERSION");
const DEFAULT_ADDRESS: &str = "0.0.0.0:8080";

fn main() -> ExitCode {
    let registry = match engine_service::registry() {
        Ok(registry) => registry,
        Err(error) => {
            eprintln!("engine: {error}");
            return ExitCode::FAILURE;
        }
    };

    let threads = match threads::requested(env::var(threads::VARIABLE).ok().as_deref()) {
        Ok(threads) => threads,
        Err(error) => {
            eprintln!("engine: {error}");
            return ExitCode::FAILURE;
        }
    };
    let address = env::var("ENGINE_ADDR").unwrap_or_else(|_| DEFAULT_ADDRESS.to_owned());
    let service = match Service::bind(&address) {
        Ok(service) => service,
        Err(error) => {
            eprintln!("engine: impossible d'écouter sur {address} : {error}");
            return ExitCode::FAILURE;
        }
    };
    eprintln!(
        "engine {VERSION} écoute sur {address}, {threads} fil(s), jeux : {}",
        registry.slugs().join(", ")
    );
    service.run(&registry, VERSION, threads);

    ExitCode::SUCCESS
}
