//! Le journal des parties : une ligne JSON par partie jouée, écrite dès qu'elle finit. C'est ce qui permet de reprendre une mesure
//! coupée, et ce que les tables lisent.
//!
//! **Sa première ligne dit ce qui a joué** : l'empreinte de l'exécutable et la constante d'exploration. Un autre exécutable jouerait
//! peut-être d'autres parties, et les siennes ne s'y ajoutent pas : [`Ledger::open`] le refuse. Relire, lui, est toujours permis.

use std::fs::{self, File, OpenOptions};
use std::io::Write;
use std::path::{Path, PathBuf};
use std::sync::Mutex;

use serde_json::{Value, json};
use sha2::{Digest, Sha256};

use super::game::Game;

pub struct Ledger {
    path: PathBuf,
    file: Mutex<File>,
}

impl Ledger {
    /// Pour y écrire ; créé s'il n'existe pas.
    pub fn open(path: &Path, exploration: f64) -> Result<Ledger, String> {
        let head = json!({"engine": executable()?, "exploration": exploration});
        if !path.exists() {
            let parent = path.parent().unwrap_or(Path::new("."));
            fs::create_dir_all(parent).map_err(|error| told(parent, &error))?;
            fs::write(path, format!("{head}\n")).map_err(|error| told(path, &error))?;
        }
        let ledger = Ledger::open_any(path)?;
        let known: Value = serde_json::from_str(ledger.text()?.lines().next().unwrap_or_default())
            .map_err(|error| told(path, &error))?;
        if known != head {
            return Err(format!(
                "{} a été écrit par {known}, et voici {head} : le supprimer pour tout rejouer",
                path.display()
            ));
        }

        Ok(ledger)
    }

    /// Un journal qui existe, quel que soit ce qui l'a écrit.
    pub fn open_any(path: &Path) -> Result<Ledger, String> {
        let file = OpenOptions::new()
            .append(true)
            .open(path)
            .map_err(|error| told(path, &error))?;

        Ok(Ledger {
            path: path.to_owned(),
            file: Mutex::new(file),
        })
    }

    /// Une dernière ligne coupée au milieu est refusée comme une autre qui ne se lit pas, en la nommant.
    pub fn games(&self) -> Result<Vec<Game>, String> {
        let text = self.text()?;
        let read = |(line, text): (usize, &str)| {
            serde_json::from_str(text)
                .map_err(|error| format!("{}, ligne {} : {error}", self.path.display(), line + 1))
        };

        text.lines().enumerate().skip(1).map(read).collect()
    }

    pub fn write(&self, game: &Game) -> Result<(), String> {
        let line = serde_json::to_string(game).map_err(|error| told(&self.path, &error))?;
        let mut file = self.file.lock().unwrap();

        file.write_all(format!("{line}\n").as_bytes())
            .map_err(|error| told(&self.path, &error))
    }

    fn text(&self) -> Result<String, String> {
        fs::read_to_string(&self.path).map_err(|error| told(&self.path, &error))
    }
}

fn told(path: &Path, error: &dyn std::fmt::Display) -> String {
    format!("{} : {error}", path.display())
}

/// Le SHA-256 de l'exécutable : le moteur, les cartes et leur couverture y sont compilés.
fn executable() -> Result<String, String> {
    let path = std::env::current_exe().map_err(|error| error.to_string())?;
    let digest = Sha256::digest(fs::read(&path).map_err(|error| told(&path, &error))?);

    Ok(digest[..6].iter().map(|byte| format!("{byte:02x}")).collect())
}
