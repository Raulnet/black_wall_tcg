//! Les scénarios des tests du moteur PHP, rejoués par le Rust (cyberpunk E12/3.2, ADR 0898 point 3) : chaque cas
//! suivi de `tests/scenarios/` — son état de départ, sa déclaration, son livre de cartes, ses gestes — joué par les
//! routes du moteur et comparé à l'octet. Le format est `src/Plugin/CyberpunkTCG/document/engine/scenario.md`.
//!
//! **Des tests, et rien d'autre** : le module entier est sous `#[cfg(test)]`, l'exécutable du service ne le connaît
//! pas. Il vit dans `src/` et non dans `tests/` pour cela : un test d'intégration se lie au moteur de production, qui
//! n'a pas d'endroit où recevoir le livre d'un cas ([`book`]).
//!
//! **Le résultat est un registre** ([`register`]), `tests/scenarios-replay.json` : `make cyberpunk-rust-scenarios` le
//! réécrit, `make cyberpunk-rust-scenarios-check` et tout `cargo test` échouent quand il n'est plus ce que le rejeu
//! donne.

pub mod book;
mod ordered;
mod register;
mod replay;

use std::any::Any;
use std::collections::BTreeMap;
use std::panic::{AssertUnwindSafe, catch_unwind};
use std::path::{Path, PathBuf};
use std::sync::Mutex;
use std::sync::atomic::{AtomicUsize, Ordering};
use std::{fs, thread};

use self::book::Book;
use self::ordered::Ordered;
use self::register::{Difference, Found, Totals};
use self::replay::Books;

const CASES: &str = concat!(env!("CARGO_MANIFEST_DIR"), "/tests/scenarios");
const REGISTER: &str = concat!(env!("CARGO_MANIFEST_DIR"), "/tests/scenarios-replay.json");

/// Posée par `make cyberpunk-rust-scenarios` : réécrire le registre au lieu de le tenir.
const WRITE: &str = "SCENARIOS_WRITE";

type Shelf = BTreeMap<String, &'static Book>;

#[test]
fn chaque_cas_suivi_se_rejoue_comme_le_registre_le_dit() {
    let found = replayed();
    let written = register::written(&found);
    println!("{}", Totals::of(&found).summary());
    if std::env::var_os(WRITE).is_some() {
        return fs::write(REGISTER, written).expect("le registre s'écrit");
    }
    let tracked = fs::read_to_string(REGISTER).unwrap_or_default();
    let (was, is): (Vec<&str>, Vec<&str>) = (tracked.lines().collect(), written.lines().collect());
    let mut moved: Vec<String> = was
        .iter()
        .filter(|line| !is.contains(line))
        .map(|line| format!("- {line}"))
        .collect();
    moved.extend(
        is.iter()
            .filter(|line| !was.contains(line))
            .map(|line| format!("+ {line}")),
    );
    assert!(
        tracked == written,
        "tests/scenarios-replay.json n'est plus ce que le rejeu donne ; un cas perdu se comprend avant de réécrire le \
         registre (make cyberpunk-rust-scenarios) :\n{}",
        moved.join("\n")
    );
}

/// Un registre tout vert ne prouve rien si la comparaison ne voit rien : une empreinte, un refus et une offre faussés
/// d'un caractère, chacun trouvé à son geste.
#[test]
fn un_attendu_fausse_est_un_ecart_a_son_geste() {
    let books = shelf();
    let path = "Turn/StealTest";
    let mut falsified = 0;
    for path in files(&Path::new(CASES).join(path)) {
        let text = fs::read_to_string(&path).expect("un cas se lit");
        for (key, route) in [
            ("\"sha256\":\"", "advance"),
            ("\"actionId\":\"", "answer"),
            ("\"offer\":{\"", "legal-actions"),
        ] {
            let Some((before, after)) = text.split_once(key) else {
                continue;
            };
            let wrong = format!("{before}{key}~{after}");
            let case: Ordered = serde_json::from_str(&wrong).expect("un cas faussé reste du JSON");
            let gesture = before.matches("\"route\":").count() - 1;
            match replay::play(&case, books_of(&case, &books).expect("ses livres")) {
                Ok(Found::Differs { gesture: at, .. }) => assert_eq!(at, gesture, "{route} de {}", path.display()),
                other => panic!("{} faussé : {other:?}", path.display()),
            }
            falsified += 1;
        }
    }
    assert!(falsified > 3, "{falsified} cas faussés seulement");
}

/// Chaque cas joué, dans l'ordre des chemins, sur tous les fils de la machine.
fn replayed() -> Vec<(String, Found)> {
    let books = shelf();
    let root = Path::new(CASES);
    let mut cases = files(root);
    cases.retain(|path| !path.starts_with(root.join("books")));
    let next = AtomicUsize::new(0);
    let found = Mutex::new(Vec::new());
    thread::scope(|scope| {
        for _ in 0..thread::available_parallelism().map_or(1, usize::from) {
            scope.spawn(|| {
                while let Some(path) = cases.get(next.fetch_add(1, Ordering::Relaxed)) {
                    let name = path
                        .strip_prefix(root)
                        .expect("un cas du dossier")
                        .display()
                        .to_string();
                    let one = one(path, &books).unwrap_or_else(|error| panic!("{name} : {error}"));
                    found.lock().expect("les résultats").push((name, one));
                }
            });
        }
    });
    let mut found = found.into_inner().expect("les résultats");
    found.sort_by(|(one, _), (other, _)| one.cmp(other));

    found
}

/// Un cas. Une panique du moteur, que le service rendrait en `500`, est un écart.
fn one(path: &Path, books: &Shelf) -> Result<Found, String> {
    let text = fs::read_to_string(path).map_err(|error| error.to_string())?;
    let case: Ordered = serde_json::from_str(&text).map_err(|error| error.to_string())?;
    let books = books_of(&case, books)?;

    catch_unwind(AssertUnwindSafe(|| replay::play(&case, books))).unwrap_or_else(|panicked| {
        Ok(Found::Differs {
            gesture: 0,
            of: 0,
            route: "panique".to_owned(),
            difference: Difference::between("\"aucune panique\"", &said(&*panicked)),
        })
    })
}

fn said(panicked: &(dyn Any + Send)) -> String {
    let text = panicked.downcast_ref::<String>().map(String::as_str);

    text.or(panicked.downcast_ref::<&str>().copied())
        .unwrap_or("sans message")
        .to_owned()
}

/// Ce que `cards` d'un cas donne à lire au moteur ([la table](book)).
fn books_of(case: &Ordered, books: &Shelf) -> Result<Books, String> {
    let (played, offered) = match case.get("cards") {
        Some(Ordered::Null) => (None, None),
        Some(Ordered::Bool(false)) => {
            let start = serde_json::to_value(case.get("start")).map_err(|error| error.to_string())?;
            (Some(book::blank(&start)?), Some(book::none()?))
        }
        Some(Ordered::Text(name)) => {
            let book = books.get(name).copied().ok_or_else(|| format!("aucun livre {name}"))?;
            (Some(book), Some(book))
        }
        other => return Err(format!("« cards » : {other:?}")),
    };

    Ok(Books { played, offered })
}

/// Les livres suivis, par nom.
fn shelf() -> Shelf {
    files(&Path::new(CASES).join("books"))
        .into_iter()
        .map(|path| {
            let name = path
                .file_stem()
                .expect("un livre a un nom")
                .to_string_lossy()
                .into_owned();
            let text = fs::read_to_string(&path).expect("un livre se lit");
            let book = book::read(&text).unwrap_or_else(|error| panic!("le livre {name} : {error}"));
            (name, book)
        })
        .collect()
}

/// Chaque fichier sous un dossier, trié.
fn files(directory: &Path) -> Vec<PathBuf> {
    let mut found = Vec::new();
    for entry in fs::read_dir(directory).expect("un dossier de cas") {
        let path = entry.expect("une entrée").path();
        if path.is_dir() {
            found.extend(files(&path));
        } else {
            found.push(path);
        }
    }
    found.sort();

    found
}
