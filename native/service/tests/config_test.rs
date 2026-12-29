//! L'exécutable `engine` lui-même, lancé sur un fichier de réglages : ce qu'il applique, ce qu'il refuse, ce qu'il écrit
//! par défaut. Il annonce ses fils au démarrage et n'en reçoit aucun travail : rien n'est chargé ici.

use std::fs;
use std::io::{BufRead, BufReader};
use std::path::PathBuf;
use std::process::{Command, Output, Stdio};

const DEFAULTS: &str = r#"{
  "cyberpunk_tcg": {
    "budgetMeasure": {
      "againstBaseline": {
        "playouts1000": 90,
        "playouts200": 360,
        "playouts50": 360,
        "playouts5000": 36
      },
      "againstBudgetBelow": {
        "playouts1000": 90,
        "playouts200": 180,
        "playouts5000": 36
      }
    },
    "combos": {
      "countersLimit": 100,
      "limit": 100
    },
    "maxThreads": 12,
    "search": {
      "campaignPlayouts": 200,
      "exploration": 1.4142135623730951,
      "playouts": 1000
    },
    "searchStudy": {
      "gamesPerPair": 32
    }
  }
}
"#;

fn engine() -> Command {
    let mut command = Command::new(env!("CARGO_BIN_EXE_engine"));
    command.env_remove("ENGINE_THREADS").env("ENGINE_ADDR", "127.0.0.1:0");

    command
}

/// Un fichier de réglages propre au test, dans le dossier que Cargo donne aux tests ; `None` : son chemin, sans fichier.
fn config(name: &str, text: Option<&str>) -> PathBuf {
    let path = PathBuf::from(env!("CARGO_TARGET_TMPDIR")).join(format!("{name}.json"));
    let _ = fs::remove_file(&path);
    if let Some(text) = text {
        fs::write(&path, text).unwrap();
    }

    path
}

/// Démarre le service, lit son journal jusqu'à la ligne qui dit qu'il écoute, puis l'arrête.
fn started(name: &str, text: Option<&str>, threads: Option<&str>) -> String {
    let mut command = engine();
    command.env("ENGINE_CONFIG", config(name, text));
    if let Some(threads) = threads {
        command.env("ENGINE_THREADS", threads);
    }
    let mut child = command.stderr(Stdio::piped()).spawn().unwrap();
    let mut log = String::new();
    for line in BufReader::new(child.stderr.take().unwrap()).lines() {
        let line = line.unwrap();
        log.push_str(&line);
        log.push('\n');
        if line.contains("écoute sur") {
            break;
        }
    }
    child.kill().unwrap();
    child.wait().unwrap();

    log
}

fn refused(name: &str, text: &str) -> String {
    let Output { status, stderr, .. } = engine()
        .env("ENGINE_CONFIG", config(name, Some(text)))
        .output()
        .unwrap();
    assert_eq!(status.code(), Some(1));

    String::from_utf8(stderr).unwrap()
}

#[test]
fn le_fichier_par_defaut_a_cette_forme_et_se_relit() {
    let output = engine().arg("--default-config").output().unwrap();

    assert!(output.status.success());
    assert_eq!(String::from_utf8(output.stdout).unwrap(), DEFAULTS);
    let log = started("defaults", Some(DEFAULTS), Some("16"));
    assert!(log.contains("réglages lus dans"), "{log}");
    assert!(log.contains("16 fils demandés, ramenés au plafond de 12"), "{log}");
    assert!(log.contains(", 12 fil(s)"), "{log}");
}

#[test]
fn le_meme_executable_applique_un_fichier_modifie() {
    let modified = r#"{"cyberpunk_tcg":{"maxThreads":3}}"#;

    assert!(started("modified_above", Some(modified), Some("16")).contains(", 3 fil(s)"));
    assert!(started("modified_below", Some(modified), Some("2")).contains(", 2 fil(s)"));
}

#[test]
fn sans_demande_le_service_reste_a_un_fil_avec_ou_sans_fichier() {
    assert!(started("one_thread", Some(DEFAULTS), None).contains(", 1 fil(s)"));

    let log = started("absent", None, None);
    assert!(log.contains("n'existe pas, réglages par défaut"), "{log}");
    assert!(log.contains(", 1 fil(s)"), "{log}");
    assert!(started("absent_above", None, Some("16")).contains(", 12 fil(s)"));
}

#[test]
fn un_fichier_malforme_ou_une_clef_inconnue_arrete_le_service_en_le_nommant() {
    for (name, text, named) in [
        ("malformed", "{\"cyberpunk_tcg\": {", "JSON attendu"),
        ("unknown_game", r#"{"other_game":{}}"#, "section « other_game »"),
        (
            "unknown_key",
            r#"{"cyberpunk_tcg":{"maxThread":4}}"#,
            "(le plafond de fils s'écrit maxThreads)",
        ),
        (
            "wrong_value",
            r#"{"cyberpunk_tcg":{"maxThreads":0}}"#,
            "maxThreads vaut 0",
        ),
    ] {
        let log = refused(name, text);
        assert!(log.contains(&format!("{name}.json est refusé")), "{log}");
        assert!(log.contains(named), "{log}");
    }
}
