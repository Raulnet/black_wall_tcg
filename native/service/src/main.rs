//! L'exécutable `engine` : il démarre le serveur HTTP du core sur les moteurs enregistrés ([`engine_service::registry`]).
//!
//! L'adresse d'écoute vient de la variable d'environnement `ENGINE_ADDR` (`0.0.0.0:8080` par défaut), le nombre de fils
//! d'`ENGINE_THREADS` (un seul par défaut, [`engine_core::threads::requested`]), ramené au plafond du fichier de réglages
//! que nomme `ENGINE_CONFIG` ([`engine_core::config`]).
//!
//! `engine --default-config` écrit ce fichier, à ses défauts, sur la sortie standard, et ne démarre rien.

use std::env;
use std::path::PathBuf;
use std::process::ExitCode;

use engine_core::config::{self, Config};
use engine_core::{Machine, Registry, Service, memory, threads};

/// La version du service, celle du workspace (`native/Cargo.toml`), lue à la compilation.
const VERSION: &str = env!("CARGO_PKG_VERSION");
const DEFAULT_ADDRESS: &str = "0.0.0.0:8080";
const DEFAULT_CONFIG: &str = "/etc/engine/native_config.json";

fn main() -> ExitCode {
    match run() {
        Ok(()) => ExitCode::SUCCESS,
        Err(error) => {
            eprintln!("engine: {error}");
            ExitCode::FAILURE
        }
    }
}

fn run() -> Result<(), String> {
    let registry = engine_service::registry().map_err(|error| error.to_string())?;
    match env::args().nth(1).as_deref() {
        None => serve(&registry),
        Some("--default-config") => {
            print!("{}", Config::defaults(&registry)?.to_json());
            Ok(())
        }
        Some(other) => Err(format!("argument inconnu « {other} » ; le seul est --default-config")),
    }
}

fn serve(registry: &Registry) -> Result<(), String> {
    let config = config(registry)?;
    let asked = threads::requested(env::var(threads::VARIABLE).ok().as_deref())?;
    let threads = threads::granted(asked, config.ceiling());
    if threads < asked {
        eprintln!("engine: {asked} fils demandés, ramenés au plafond de {threads}");
    }

    let address = env::var("ENGINE_ADDR").unwrap_or_else(|_| DEFAULT_ADDRESS.to_owned());
    let service = Service::bind(&address).map_err(|error| format!("impossible d'écouter sur {address} : {error}"))?;
    eprintln!(
        "engine {VERSION} écoute sur {address}, {threads} fil(s), jeux : {}",
        registry.slugs().join(", ")
    );
    let machine = Machine {
        version: VERSION.to_owned(),
        threads,
        config,
    };
    memory::given_back_by(engine_service::give_back);
    service.run(registry, &machine);

    Ok(())
}

/// Les réglages du fichier, ou les défauts s'il n'existe pas ; le journal dit lesquels.
fn config(registry: &Registry) -> Result<Config, String> {
    let path = PathBuf::from(env::var(config::VARIABLE).unwrap_or_else(|_| DEFAULT_CONFIG.to_owned()));
    match Config::load(&path, registry)? {
        Some(config) => {
            eprintln!("engine: réglages lus dans {}", path.display());
            Ok(config)
        }
        None => {
            eprintln!("engine: {} n'existe pas, réglages par défaut", path.display());
            Config::defaults(registry)
        }
    }
}
