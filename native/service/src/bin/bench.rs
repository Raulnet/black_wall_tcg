//! L'exécutable `bench` : le banc de vitesse du core ([`engine_core::bench`]) sur les moteurs enregistrés. Il n'entre
//! pas dans l'image du service, qui ne compile que `engine`. `make engine-bench GAME=… PASSES=… THREADS=…` le lance.

use std::env;
use std::process::ExitCode;

fn main() -> ExitCode {
    let registry = match engine_service::registry() {
        Ok(registry) => registry,
        Err(error) => {
            eprintln!("bench: {error}");
            return ExitCode::FAILURE;
        }
    };
    let args: Vec<String> = env::args().skip(1).collect();
    match engine_core::bench::command(&registry, &args) {
        Ok(report) => {
            println!("{report}");
            ExitCode::SUCCESS
        }
        Err(error) => {
            eprintln!("bench: {error}");
            ExitCode::FAILURE
        }
    }
}
