//! `state-export` (cyberpunk E12/4.5), sur une paire : le corpus qu'il écrit est celui que les cinq contrôles lisent, et
//! une partie qui n'est pas celle du rapport suivi le fait échouer. Que ses octets soient ceux du PHP se prouve à part,
//! sur les vraies listes ([la fiche](../../../docs/tasks/cyberpunk/E12-retrait-du-moteur-php/4.5-la-mesure-et-l-export-ecrits-par-le-rust.md#corpus)).

use std::fs;
use std::path::{Path, PathBuf};
use std::process::{Command, Output};

use engine_cyberpunk::cards::CardBook;
use engine_cyberpunk::reference::{BEHAVIOURS, DECKS, REPORT};
use engine_cyberpunk::whole_game::{self, MAX_TURNS};
use engine_cyberpunk::{deck, setup};
use serde_json::Value;

/// Un dossier de travail, retiré à la fin du test : `corpus/`, un faux `src/Plugin` d'une liste, aucune fixture.
struct Bench(PathBuf);

impl Bench {
    fn of(test: &str, fingerprint: &str) -> Bench {
        let bench = Bench(std::env::temp_dir().join(format!("state-export-{test}-{}", std::process::id())));
        let plugins = bench.0.join("plugins");
        for folder in [
            plugins.join(DECKS),
            plugins.join(REPORT).parent().unwrap().to_owned(),
            bench.0.join("fixtures"),
        ] {
            fs::create_dir_all(folder).unwrap();
        }
        fs::write(plugins.join(DECKS).join("a.txt"), list()).unwrap();
        let row = format!("<a id=\"parties\"></a>\n\n| `a` | `a` | 0 | 1 | 14 | `{fingerprint}` | oui |\n");
        fs::write(plugins.join(REPORT), row).unwrap();

        bench
    }

    fn corpus(&self) -> PathBuf {
        self.0.join("corpus")
    }

    fn export(&self) -> Output {
        run(
            env!("CARGO_BIN_EXE_state-export"),
            &[&self.corpus(), &self.0.join("plugins"), &self.0.join("fixtures")],
        )
    }
}

impl Drop for Bench {
    fn drop(&mut self) {
        let _ = fs::remove_dir_all(&self.0);
    }
}

fn run(binary: &str, arguments: &[&Path]) -> Output {
    Command::new(binary).args(arguments).output().unwrap()
}

fn list() -> String {
    let vector: Value = serde_json::from_str(include_str!("whole-game-vector.json")).unwrap();
    vector["decks"]["accepted"]["text"].as_str().unwrap().to_owned()
}

fn fingerprint() -> String {
    let book = CardBook::tracked().unwrap();
    let text = list();
    let deck = deck::read(&text, &book).unwrap();
    let origin = setup::origin(&deck, &deck, Some(0));
    let played = whole_game::play(origin, setup::Imposed::NOTHING, BEHAVIOURS, false, "", MAX_TURNS).unwrap();

    played.fingerprint[..12].to_owned()
}

#[test]
fn les_cinq_controles_passent_sur_le_corpus_ecrit() {
    let bench = Bench::of("written", &fingerprint());
    // Ce qu'un export précédent a laissé : un état d'une partie qui n'existe plus, et une vue, que le PHP seul écrit.
    for (path, kept) in [("games/99-old.jsonl", false), ("views/games/old.jsonl", true)] {
        let file = bench.corpus().join(path);
        fs::create_dir_all(file.parent().unwrap()).unwrap();
        fs::write(&file, "{}\n").unwrap();
        let exported = bench.export();
        assert!(
            exported.status.success(),
            "{}",
            String::from_utf8_lossy(&exported.stderr)
        );
        assert_eq!(file.exists(), kept, "{path}");
    }

    for control in [
        env!("CARGO_BIN_EXE_state-corpus"),
        env!("CARGO_BIN_EXE_fact-corpus"),
        env!("CARGO_BIN_EXE_offer-corpus"),
        env!("CARGO_BIN_EXE_pay-corpus"),
        env!("CARGO_BIN_EXE_invariant-corpus"),
    ] {
        let checked = run(control, &[&bench.corpus()]);
        let said = String::from_utf8_lossy(&checked.stderr).into_owned();
        assert!(checked.status.success(), "{control} : {said}");
    }
}

#[test]
fn une_partie_que_le_rapport_ne_publie_pas_fait_echouer_l_export() {
    for (test, published, expected) in [
        ("other", "0123456789ab", "publie 0123456789ab"),
        ("none", "", "publie rien"),
    ] {
        let bench = Bench::of(test, published);
        if published.is_empty() {
            fs::write(bench.0.join("plugins").join(REPORT), "").unwrap();
        }
        let exported = bench.export();
        let said = String::from_utf8_lossy(&exported.stderr).into_owned();

        assert_eq!(exported.status.code(), Some(1), "{said}");
        assert!(said.contains("games/00-a-a.jsonl : empreinte "), "{said}");
        assert!(said.contains(expected), "{said}");
        let manifest = fs::read_to_string(bench.corpus().join("manifest.json")).unwrap();
        assert!(manifest.contains(expected), "le manifeste la nomme aussi");
    }
}
