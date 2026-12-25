//! Les parties de référence de Cyberpunk TCG, que le banc du core joue (cyberpunk E13/1.1) : les 81 paires de
//! `Native\Measure\MeasuredPairs`, `baseline` contre `baseline`.
//!
//! **La graine d'une paire est le rang de ses listes triées par nom de fichier** : le couple ordonné `(i, j)` des `n` listes
//! de `Resources/Decks/*.txt` se joue à la graine `n·i + j`. Ajouter, retirer ou renommer une liste décale donc les graines des
//! autres paires, et `measure.md` se réécrit en entier. Le deck lu du même texte compte autant que la graine : une liste
//! modifiée donne une autre partie.
//!
//! **L'attendu d'une partie est le rapport suivi.** Préparée, elle est jouée une fois avec son empreinte, qui doit commencer
//! par les douze caractères que `document/engine/measure.md` publie pour sa paire ; ses faits et sa fin deviennent alors
//! ce que chaque passage du banc doit retrouver. Le banc la joue sans empreinte ([`whole_game::play_unrecorded`]).

use std::collections::BTreeMap;
use std::fs;
use std::path::Path;

use engine_core::bench::{ReferenceGame, ReferenceGames, Verdict};

use crate::cards::CardBook;
use crate::deck::{self, GameDeck};
use crate::fact::Fact;
use crate::policy::CpuBehaviour;
use crate::setup::{self, Imposed};
use crate::state::GameState;
use crate::whole_game::{self, Interrupted, MAX_TURNS};

/// Où le plugin range ses listes et son rapport, depuis `src/Plugin`.
pub const DECKS: &str = "CyberpunkTCG/Resources/Decks";
pub const REPORT: &str = "CyberpunkTCG/document/engine/measure.md";

/// L'ancre de la section « Partie par partie » du rapport : une table plus haut nomme les mêmes paires.
const GAMES: &str = "<a id=\"parties\"></a>";

pub const BEHAVIOURS: [CpuBehaviour; 2] = [CpuBehaviour::Baseline; 2];

/// Une partie de la mesure, et ce qu'elle doit donner.
#[derive(Debug)]
pub struct MeasuredGame {
    pub name: String,
    pub origin: GameState,
    pub facts: Vec<Fact>,
    pub end: GameState,
}

impl ReferenceGame for MeasuredGame {
    fn name(&self) -> &str {
        &self.name
    }

    fn play(&self) -> Verdict<'_> {
        let played = whole_game::play_unrecorded(&self.origin, BEHAVIOURS, &self.name, MAX_TURNS);

        Box::new(move || {
            played
                .map_err(interruption)
                .and_then(|(facts, end)| self.expects(&facts, &end))
        })
    }

    /// Les comptes sont ceux du siège 0 ; ils ne changent ni les faits ni la fin.
    fn play_counted(&self) -> Option<Verdict<'_>> {
        let played = whole_game::play_counted(&self.origin, Imposed::NOTHING, BEHAVIOURS, 0, &self.name, MAX_TURNS);

        Some(Box::new(move || {
            played
                .map_err(interruption)
                .and_then(|(facts, end, _count)| self.expects(&facts, &end))
        }))
    }
}

impl MeasuredGame {
    fn expects(&self, facts: &[Fact], end: &GameState) -> Result<(), String> {
        if facts != self.facts {
            return Err("d'autres faits".to_owned());
        }
        if *end != self.end {
            return Err("les mêmes faits, un autre état d'arrivée".to_owned());
        }

        Ok(())
    }
}

fn interruption(interrupted: Interrupted) -> String {
    match interrupted {
        Interrupted::Guard(guard) => guard.to_string(),
        Interrupted::Defect(what) => what,
    }
}

/// [`games`], chaque partie sous la forme que le core connaît.
pub fn boxed(plugins: &Path) -> ReferenceGames {
    let boxed = |game| Box::new(game) as Box<dyn ReferenceGame>;

    Ok(games(plugins)?.into_iter().map(boxed).collect())
}

/// Les parties de la mesure, dans l'ordre de leurs graines. Le rapport et les listes doivent nommer les mêmes.
pub fn games(plugins: &Path) -> Result<Vec<MeasuredGame>, String> {
    let book = CardBook::tracked().map_err(|error| format!("{error}"))?;
    let lists = lists(&plugins.join(DECKS))?;
    let decks: Vec<(&str, GameDeck<'_>)> = lists
        .iter()
        .map(|(name, text)| match deck::read(text, &book) {
            Ok(deck) => Ok((name.as_str(), deck)),
            Err(refused) => Err(format!("{name} : {refused}")),
        })
        .collect::<Result<_, _>>()?;
    let published = published(&read(&plugins.join(REPORT))?);

    let pairs = decks
        .iter()
        .flat_map(|first| decks.iter().map(move |second| (first, second)));
    let games: Vec<MeasuredGame> = pairs
        .zip(0..)
        .map(|((first, second), seed)| {
            let row = format!("| `{}` | `{}` | {seed} |", first.0, second.0);
            game(
                &row,
                setup::origin(&first.1, &second.1, Some(seed)),
                published.get(&row),
            )
        })
        .collect::<Result<_, _>>()?;
    if games.len() != published.len() {
        let (listed, played) = (published.len(), games.len());
        return Err(format!(
            "{REPORT} publie {listed} parties, les listes en donnent {played}"
        ));
    }

    Ok(games)
}

/// Une partie préparée : jouée avec son empreinte, qui doit être la publiée.
fn game(row: &str, origin: GameState, published: Option<&String>) -> Result<MeasuredGame, String> {
    let name = format!("la partie {row}");
    let published = published.ok_or_else(|| format!("{name} n'est pas dans {REPORT}"))?;
    let played =
        whole_game::play(origin, Imposed::NOTHING, BEHAVIOURS, false, &name, MAX_TURNS).map_err(interruption)?;
    if !played.fingerprint.starts_with(published.as_str()) {
        let got = &played.fingerprint[..12];
        return Err(format!("{name} : empreinte {got}, le rapport publie {published}"));
    }

    Ok(MeasuredGame {
        name,
        origin: played.origin,
        facts: played.facts,
        end: played.end,
    })
}

/// Les listes suivies, triées par nom de fichier : leur nom sans `.txt`, leur texte.
pub fn lists(folder: &Path) -> Result<Vec<(String, String)>, String> {
    let entries = fs::read_dir(folder).map_err(|error| format!("{} : {error}", folder.display()))?;
    let mut files: Vec<_> = entries.flatten().map(|entry| entry.path()).collect();
    files.retain(|file| file.extension().is_some_and(|extension| extension == "txt"));
    files.sort();

    files
        .iter()
        .map(|file| {
            let name = file.file_stem().unwrap_or_default().to_string_lossy().into_owned();
            Ok((name, read(file)?))
        })
        .collect()
}

/// Les empreintes de « Partie par partie », par le début de leur ligne : les deux listes et la graine.
pub fn published(report: &str) -> BTreeMap<String, String> {
    let table = report.split_once(GAMES).map_or("", |(_, table)| table);

    table
        .lines()
        .filter(|line| line.starts_with("| `"))
        .filter_map(|line| {
            let cells: Vec<&str> = line.split('|').map(str::trim).collect();
            let [_, first, second, seed, .., fingerprint, _, _] = cells.as_slice() else {
                return None;
            };
            let row = format!("| {first} | {second} | {seed} |");

            Some((row, fingerprint.trim_matches('`').to_owned()))
        })
        .collect()
}

fn read(file: &Path) -> Result<String, String> {
    fs::read_to_string(file).map_err(|error| format!("{} : {error}", file.display()))
}

#[cfg(test)]
mod tests {
    use std::path::PathBuf;

    use serde_json::Value;

    use super::*;

    /// Un faux `src/Plugin` : la liste acceptée du vecteur, seule (une paire, la graine 0), et le rapport donné.
    fn plugins(test: &str, report: &str) -> PathBuf {
        let folder = std::env::temp_dir().join(format!("reference-{test}-{}", std::process::id()));
        fs::create_dir_all(folder.join(DECKS)).unwrap();
        fs::create_dir_all(folder.join(REPORT).parent().unwrap()).unwrap();
        fs::write(folder.join(DECKS).join("a.txt"), list()).unwrap();
        fs::write(folder.join(DECKS).join("notes.md"), "pas une liste").unwrap();
        fs::write(folder.join(REPORT), report).unwrap();

        folder
    }

    fn list() -> String {
        let vector: Value = serde_json::from_str(include_str!("../tests/whole-game-vector.json")).unwrap();
        vector["decks"]["accepted"]["text"].as_str().unwrap().to_owned()
    }

    fn fingerprint() -> String {
        let book = CardBook::tracked().unwrap();
        let deck = deck::read(&list(), &book).unwrap();
        let origin = setup::origin(&deck, &deck, Some(0));
        let mut played = whole_game::play(origin, Imposed::NOTHING, BEHAVIOURS, false, "", MAX_TURNS).unwrap();
        played.fingerprint.truncate(12);

        played.fingerprint
    }

    fn report(rows: &[(&str, &str)]) -> String {
        let row = |(pair, print): &(&str, &str)| format!("| {pair} | 1 | 14 | `{print}` | oui |\n");
        let rows: String = rows.iter().map(row).collect();
        // La table des mises en place, plus haut, nomme la même paire sous une autre empreinte : elle n'est pas lue.
        format!("| `a` | `a` | 0 | 4 | `000000000000` | oui |\n{GAMES}\n## Partie par partie\n\n{rows}")
    }

    #[test]
    fn une_partie_est_celle_du_rapport_et_se_rejoue_sans_empreinte() {
        let folder = plugins("good", &report(&[("`a` | `a` | 0", &fingerprint())]));
        let mut games = games(&folder).unwrap();
        fs::remove_dir_all(folder).unwrap();

        assert_eq!(games.len(), 1);
        assert_eq!(games[0].name(), "la partie | `a` | `a` | 0 |");
        assert_eq!(games[0].play()(), Ok(()));
        assert_eq!(games[0].play_counted().unwrap()(), Ok(()));

        games[0].end.turn += 1;
        let reason = "les mêmes faits, un autre état d'arrivée".to_owned();
        assert_eq!(games[0].play()(), Err(reason));
        games[0].facts.pop();
        assert_eq!(games[0].play()(), Err("d'autres faits".to_owned()));
    }

    #[test]
    fn une_partie_qui_n_est_pas_celle_du_rapport_est_refusee() {
        let print = fingerprint();
        let row = "`a` | `a` | 0";
        for (test, rows, expected) in [
            ("other", vec![(row, "0123456789ab")], "le rapport publie 0123456789ab"),
            ("absent", vec![("`b` | `a` | 0", print.as_str())], "n'est pas dans"),
            (
                "more",
                vec![(row, print.as_str()), ("`a` | `b` | 1", "0123456789ab")],
                "publie 2 parties, les listes en donnent 1",
            ),
        ] {
            let folder = plugins(test, &report(&rows));
            let refused = games(&folder).unwrap_err();
            fs::remove_dir_all(folder).unwrap();
            assert!(refused.contains(expected), "{test} : {refused}");
        }
        assert!(games(Path::new("/nulle/part")).unwrap_err().contains("/nulle/part"));
    }
}
