//! L'exécutable `search-budget` : la mesure du budget de la recherche de Cyberpunk TCG ([`engine_cyberpunk::budget`], cyberpunk
//! E15/4.1). Il est ici et non dans le crate du jeu pour l'allocateur du service, dont ses temps dépendent (ADR 0893). Il
//! n'entre pas dans l'image du service.
//!
//! ```text
//! search-budget play|replay|tables PLUGINS RÉGLAGES JOURNAL [--threads=8] [--pass=900] [--pause=60] [--limit=N] [--budget=N]
//! ```
//!
//! `make cyberpunk-budget-play`, `-replay`, `-tables`. RÉGLAGES est `native_config.json` ; absent, ses défauts. JOURNAL est le
//! fichier des parties jouées. `--limit` : au plus N parties par série ; `--budget` : aucune série au-dessus de N tirages.

use std::path::Path;
use std::process::ExitCode;
use std::time::Duration;

use engine_core::config::Config;
use engine_cyberpunk::budget::{Measure, Options};
use engine_cyberpunk::cards::CardBook;

fn main() -> ExitCode {
    let args: Vec<String> = std::env::args().skip(1).collect();
    match run(&args) {
        Ok(()) => ExitCode::SUCCESS,
        Err(error) => {
            eprintln!("search-budget : {error}");
            ExitCode::FAILURE
        }
    }
}

fn run(args: &[String]) -> Result<(), String> {
    let [action, plugins, settings, ledger, options @ ..] = args else {
        return Err("usage : search-budget play|replay|tables PLUGINS RÉGLAGES JOURNAL [OPTIONS]".to_owned());
    };
    let registry = engine_service::registry().map_err(|error| error.to_string())?;
    let config = Config::load(Path::new(settings), &registry)?.map_or_else(|| Config::defaults(&registry), Ok)?;
    let book = CardBook::tracked().map_err(|error| error.to_string())?;
    let measure = Measure::read(Path::new(plugins), &config.sections()[engine_cyberpunk::SLUG], &book)?;
    let options = read(options, config.ceiling().get())?;
    let ledger = Path::new(ledger);
    match action.as_str() {
        "play" => measure.play(ledger, options),
        "replay" => measure.replay(ledger, options),
        "tables" => measure.tables(ledger).map(|tables| print!("{tables}")),
        other => Err(format!("« {other} » n'est ni play, ni replay, ni tables")),
    }
}

/// Au-delà du plafond de la machine, les fils y sont ramenés, comme ceux d'une campagne.
fn read(args: &[String], ceiling: usize) -> Result<Options, String> {
    let mut options = Options {
        threads: 8,
        pass: Duration::from_secs(900),
        pause: Duration::from_secs(60),
        limit: usize::MAX,
        budget: u32::MAX,
    };
    for arg in args {
        let wrong =
            || format!("« {arg} » : --threads=, --pass=, --pause=, --limit= ou --budget=, et un nombre entier");
        let (name, value) = arg.split_once('=').ok_or_else(wrong)?;
        let value: u32 = value.parse().map_err(|_| wrong())?;
        match name {
            "--threads" => options.threads = value as usize,
            "--pass" => options.pass = Duration::from_secs(value.max(1).into()),
            "--pause" => options.pause = Duration::from_secs(value.into()),
            "--limit" => options.limit = value as usize,
            "--budget" => options.budget = value,
            _ => return Err(wrong()),
        }
    }
    options.threads = options.threads.clamp(1, ceiling);

    Ok(options)
}
