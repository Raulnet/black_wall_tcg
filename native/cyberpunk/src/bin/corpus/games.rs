//! Les parties exportées par `state-export`, chacune avec ses deux listes : ce que `search-corpus`,
//! `world-corpus` et `decision-corpus` lisent.
//!
//! Les deux listes d'une partie se retrouvent par ses cartes : le seul couple des listes suivies dont l'origine les a toutes.

use std::fs;
use std::num::NonZeroUsize;
use std::path::Path;
use std::thread;

use engine_core::threads;
use engine_cyberpunk::cards::CardBook;
use engine_cyberpunk::deck::{self, GameDeck};
use engine_cyberpunk::invariants;
use engine_cyberpunk::reference;
use engine_cyberpunk::setup;
use engine_cyberpunk::state::{self, GameState};
use serde_json::Value;

/// Le plus de fils que la lecture du corpus prend à la machine.
const MOST_THREADS: usize = 12;

/// Une partie du corpus : son fichier, ses listes, chacun de ses états.
pub struct Game<'a> {
    pub path: &'a str,
    pub decks: [&'a GameDeck<'a>; 2],
    pub states: Vec<GameState>,
}

impl Game<'_> {
    /// Le dossier du corpus qui la porte : `games` ou `fixtures`.
    pub fn group(&self) -> &str {
        self.path.split('/').next().unwrap_or(self.path)
    }
}

/// Ce que `visit` rend de chaque partie de `dir`, dans l'ordre du manifeste ; `plugins`, `src/Plugin`, porte les listes
/// suivies. `threads` : combien de parties lues à la fois, `None` pour ce que la machine permet — une seule pour chronométrer.
pub fn each<T: Send>(
    dir: &Path,
    plugins: &Path,
    book: &CardBook,
    threads: Option<NonZeroUsize>,
    visit: impl Fn(&Game) -> T + Sync,
) -> Result<Vec<T>, String> {
    let manifest = fs::read_to_string(dir.join("manifest.json")).map_err(|e| format!("manifest.json : {e}"))?;
    let manifest: Value = serde_json::from_str(&manifest).map_err(|e| format!("manifest.json : {e}"))?;
    let version = manifest["version"].as_str().ok_or("manifest.json : pas de version")?;
    let files = manifest["files"].as_array().ok_or("manifest.json : pas de fichiers")?;
    let lists = reference::lists(&plugins.join(reference::DECKS))?;
    let decks: Vec<GameDeck<'_>> = lists
        .iter()
        .map(|(name, text)| deck::read(text, book).map_err(|refused| format!("{name} : {refused}")))
        .collect::<Result<_, _>>()?;
    let threads = threads.unwrap_or_else(|| {
        let most = thread::available_parallelism().map_or(1, NonZeroUsize::get);
        NonZeroUsize::new(most.min(MOST_THREADS)).unwrap_or(NonZeroUsize::MIN)
    });
    let visited = threads::fold(threads, files.len(), Vec::new, |visited, rank| {
        let path = files[rank]["path"]
            .as_str()
            .ok_or("manifest.json : un fichier sans chemin")?;
        let content = fs::read_to_string(dir.join(path)).map_err(|e| format!("{path} : {e}"))?;
        let states: Vec<GameState> = content
            .lines()
            .map(|line| state::read(version, line).map_err(|refusal| format!("{path} : {refusal}")))
            .collect::<Result<_, _>>()?;
        let first = states.first().ok_or_else(|| format!("{path} : aucun état"))?;
        let decks = pair(&decks, first).ok_or_else(|| format!("{path} : aucun couple de listes suivies"))?;
        visited.push((rank, visit(&Game { path, decks, states })));

        Ok::<(), String>(())
    })?;
    let mut visited: Vec<(usize, T)> = visited.into_iter().flatten().collect();
    visited.sort_by_key(|(rank, _)| *rank);

    Ok(visited.into_iter().map(|(_, one)| one).collect())
}

/// Les deux listes dont l'origine a exactement les cartes de cet état.
fn pair<'a>(decks: &'a [GameDeck<'a>], state: &GameState) -> Option<[&'a GameDeck<'a>; 2]> {
    let pairs = decks
        .iter()
        .flat_map(|first| decks.iter().map(move |second| [first, second]));

    pairs
        .into_iter()
        .find(|[first, second]| invariants::conservation(&setup::origin(first, second, None), state).is_empty())
}
