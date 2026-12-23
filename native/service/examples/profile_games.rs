//! Le profil d'une partie jouée en Rust (cyberpunk E13/0.1) : où va le temps du moteur seul sur les 81 parties de
//! référence. Un outil de mesure : ni le service ni `cargo test` ne le compilent (`required-features = ["profile"]`).
//!
//! ```text
//! profile_games DOSSIER_DES_PLUGINS time   PASSAGES            le temps de chaque appel de l'arbitre
//! profile_games DOSSIER_DES_PLUGINS alloc  PASSAGES            les allocations et les copies de l'état
//! profile_games DOSSIER_DES_PLUGINS sample PASSAGES [FICHIER]  la part de chaque famille et de chaque poste
//! ```
//!
//! **Il dit OÙ va le temps, jamais combien prend une partie** : ce nombre-là est celui du banc du core
//! (`make engine-bench GAME=cyberpunk_tcg`, fiche E13/1.1), qui ne connaît ni l'arbitre ni un poste. `sample` observe le
//! banc lui-même ; `time` et `alloc` rejouent la boucle de `whole_game` pour en compter chaque appel. Les parties et
//! leur attendu sont ceux du banc ([`reference::games`]). Les résultats de la première mesure :
//! `docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/0.1-le-profil-d-une-partie-jouee-en-rust.md`.
//!
//! **L'allocateur mesuré** est dit en première ligne : `time` et `sample` ont celui du service, dont ce crate est la
//! place ; `alloc` pose le sien pour compter, d'où sa feature à lui (`profile-alloc`).

use std::collections::BTreeMap;
use std::hint::black_box;
use std::num::NonZeroUsize;
use std::path::Path;
use std::sync::atomic::{AtomicBool, AtomicU64, Ordering::Relaxed};
use std::time::{Duration, Instant};

use engine_core::bench::Bench;
use engine_cyberpunk::CyberpunkEngine;
use engine_cyberpunk::chance::Chance;
use engine_cyberpunk::policy::SeatProfile;
use engine_cyberpunk::referee::{Advanced, Referee};
use engine_cyberpunk::reference::{self, BEHAVIOURS};
use engine_cyberpunk::state::GameState;

/// Le compteur de `alloc`, compilé avec `--features profile-alloc` seulement : l'allocateur du système, qui compte quand
/// on le lui demande les allocations, les octets et les copies de l'état.
#[cfg(feature = "profile-alloc")]
mod counting {
    use std::alloc::{GlobalAlloc, Layout, System};
    use std::sync::atomic::Ordering::Relaxed;

    use engine_cyberpunk::state::SeatState;

    use super::{COUNTING, COUNTS};

    struct Counting;

    fn count(size: usize) {
        if COUNTING.load(Relaxed) {
            COUNTS[0].fetch_add(1, Relaxed);
            COUNTS[1].fetch_add(size as u64, Relaxed);
            // Une copie de `GameState` alloue une fois ses deux sièges d'un bloc, et rien d'autre n'a cette taille.
            COUNTS[2].fetch_add(u64::from(size == 2 * size_of::<SeatState>()), Relaxed);
        }
    }

    // SAFETY : chaque appel est transmis tel quel à l'allocateur du système.
    unsafe impl GlobalAlloc for Counting {
        unsafe fn alloc(&self, layout: Layout) -> *mut u8 {
            count(layout.size());
            unsafe { System.alloc(layout) }
        }

        unsafe fn dealloc(&self, block: *mut u8, layout: Layout) {
            unsafe { System.dealloc(block, layout) }
        }

        unsafe fn realloc(&self, block: *mut u8, layout: Layout, size: usize) -> *mut u8 {
            count(size);
            unsafe { System.realloc(block, layout, size) }
        }
    }

    #[global_allocator]
    static ALLOCATOR: Counting = Counting;
}

/// Ce que `alloc` compte ; toujours nul sans son compteur.
static COUNTING: AtomicBool = AtomicBool::new(false);
static COUNTS: [AtomicU64; 3] = [AtomicU64::new(0), AtomicU64::new(0), AtomicU64::new(0)];

fn counts() -> [u64; 3] {
    [0, 1, 2].map(|index| COUNTS[index].load(Relaxed))
}

/// Ce qu'un genre d'appel a coûté.
#[derive(Default, Clone, Copy)]
struct Cost {
    calls: u64,
    time: Duration,
    counts: [u64; 3],
}

impl Cost {
    fn of<T>(&mut self, call: impl FnOnce() -> T) -> T {
        let (before, started) = (counts(), Instant::now());
        let answer = call();
        self.time += started.elapsed();
        self.calls += 1;
        for (total, (after, before)) in self.counts.iter_mut().zip(counts().into_iter().zip(before)) {
            *total += after - before;
        }
        answer
    }
}

const CALLS: [&str; 4] = ["advance", "offer", "politique", "answer"];

/// Un passage : le coût de chaque genre d'appel, celui d'une copie de l'état par état rencontré (`alloc`), les pas.
#[derive(Default)]
struct Pass {
    calls: [Cost; 4],
    copy: Cost,
    steps: u64,
}

/// La boucle de `whole_game`, chaque état jeté compté dans l'appel qui le remplace.
fn play(origin: &GameState, profile: &SeatProfile, copies: bool, pass: &mut Pass) -> GameState {
    let referee = Referee::new(Chance::for_game(origin.seed, None).expect("une partie à graine"));
    let mut state = origin.clone();
    while state.result.is_none() {
        if copies {
            pass.copy.of(|| black_box(state.clone()));
        }
        let [advance, offer, policy, answer] = &mut pass.calls;
        let advanced = advance.of(|| referee.advance_owned(state).expect("un pas servi"));
        state = match advanced {
            Advanced::Taken(step) => {
                pass.steps += 1;
                state = step.state;
                continue;
            }
            Advanced::Rest(state) => state,
        };
        let open = offer.of(|| {
            referee
                .offer(&state)
                .expect("une offre servie")
                .expect("une demande ouverte")
        });
        let (seat, action) = policy.of(|| {
            let action = profile.answer(&open).expect("une réponse de `baseline`").action_id;
            let seat = open.request().seat;
            drop(open);
            (seat, action)
        });
        state = answer.of(|| {
            referee
                .answer_owned(state, seat, &action)
                .expect("une réponse jugée")
                .state
        });
    }

    state
}

/// La famille d'une pile, au sens de la fiche, et son poste ; la première ligne qui la reconnaît l'emporte.
fn classify(stack: &[String]) -> (&'static str, &'static str) {
    let has = |parts: &[&str]| stack.iter().any(|name| parts.iter().any(|part| name.contains(part)));
    let first = |rules: &[(&'static str, &[&str])], other| {
        let found = rules.iter().find(|(_, parts)| has(parts));
        found.map_or(other, |(name, _)| *name)
    };
    let copy: &[&str] = &["model::GameState as core::clone", "model::SeatState as core::clone"];
    let drop: &[&str] = &[
        "drop_glue::<engine_cyberpunk::state::model::GameState",
        "drop_glue::<engine_cyberpunk::state::model::SeatState",
    ];
    let family = first(
        &[
            ("copies de l'état", copy),
            ("états jetés", drop),
            ("sérialisation (serde)", &["serde"]),
            ("tirage", &["engine_cyberpunk::chance"]),
            ("invariants", &["invariants::violations", "invariants::conservation"]),
            (
                "offres et verdicts",
                &["Referee>::offer", "::judge", "::refusal", "effect::offer::offer"],
            ),
            ("effets", &["engine_cyberpunk::effect::", "turn::triggering"]),
            ("application des pas et des faits", &["Referee>::"]),
        ],
        "autre (politique, boucle)",
    );
    let post = if !has(copy) && !has(drop) && has(&["reader::active"]) {
        first(
            &[(
                "3a lecteur persistant : sous un refus d'attaque",
                &["attack_rules::refusal"],
            )],
            "3b lecteur persistant : ailleurs",
        )
    } else {
        first(
            &[
                ("1 copies de l'état", copy),
                ("2 états jetés", drop),
                ("4a audition : les auditeurs d'un événement", &["Hearing>::listeners"]),
                ("4b audition : les conditions en arrière", &["Hearing>::looking_back"]),
                ("4c audition : le reste", &["Hearing>::", "Triggering>::"]),
            ],
            "5 le reste, aucun poste",
        )
    };

    (family, post)
}

/// Une fonction de l'allocateur, celui du système (`malloc`) ou mimalloc (`mi_malloc`, `_mi_page_malloc`).
fn allocates(name: &str) -> bool {
    matches!(name, "malloc" | "free" | "realloc" | "calloc") || name.starts_with("mi_") || name.starts_with("_mi_")
}

/// Les parts des piles échantillonnées, et ce que l'allocateur y prend ; `folded` les garde au format « flamegraph ».
fn shares(report: &pprof::Report, folded: Option<&String>) {
    let (mut families, mut posts) = (BTreeMap::new(), BTreeMap::new());
    let (mut total, mut allocator, mut lines) = (0, 0, String::new());
    for (frames, &samples) in &report.data {
        let symbols = frames.frames.iter().rev().flat_map(|frame| frame.iter().rev());
        let stack: Vec<String> = symbols.map(pprof::Symbol::name).collect();
        let (family, post) = classify(&stack);
        *families.entry(family).or_insert(0) += samples;
        *posts.entry(post).or_insert(0) += samples;
        total += samples;
        let leaf = stack.last().map_or("", String::as_str);
        allocator += if allocates(leaf) { samples } else { 0 };
        lines += &format!("{} {samples}\n", stack.join(";"));
    }
    let share = |samples: isize| 100.0 * samples as f64 / total as f64;
    println!("{total} échantillons, dont l'allocateur : {:.1} %", share(allocator));
    for table in [families, posts] {
        println!();
        table
            .iter()
            .for_each(|(name, &samples)| println!("{:6.2} %  {name}", share(samples)));
    }
    if let Some(path) = folded {
        std::fs::write(path, lines).expect("le fichier des piles");
    }
}

/// `time` et `alloc` : chaque appel de l'arbitre d'un passage, compté à part.
fn calls(plugins: &Path, passes: usize, copies: bool) {
    let games = reference::games(plugins).expect("les parties de référence");
    let profile = BEHAVIOURS[0].profile().expect("le profil `baseline`");
    COUNTING.store(copies, Relaxed);
    for _ in 0..passes {
        let mut pass = Pass::default();
        for game in &games {
            assert!(
                play(&game.origin, &profile, copies, &mut pass) == game.end,
                "une autre partie"
            );
        }
        println!("passage : {} pas, {} faits", pass.steps, pass.calls[3].calls);
        for (name, cost) in CALLS.iter().zip(&pass.calls).chain([(&"une copie", &pass.copy)]) {
            let [blocks, bytes, copies] = cost.counts.map(|count| count as f64 / games.len() as f64);
            let (time, calls) = (cost.time.as_secs_f64() * 1e3 / games.len() as f64, cost.calls);
            print!("  {name:9} {calls:6} appels, par partie : {time:5.2} ms");
            println!(", {blocks:6.0} allocations, {bytes:8.0} octets, {copies:6.1} copies de l'état");
        }
    }
}

/// `sample` : le banc du core sous l'échantillonneur, sa préparation tenue à l'écart.
fn sample(plugins: &Path, passes: usize, folded: Option<&String>) {
    let bench = Bench::prepare(&CyberpunkEngine, plugins).expect("le banc");
    let sampler = pprof::ProfilerGuard::new(997).expect("l'échantillonneur");
    let report = bench.run(passes, NonZeroUsize::MIN).expect("les parties attendues");
    let stacks = sampler.report().build().expect("le rapport");
    println!("{report}\n");
    shares(&stacks, folded);
}

fn main() {
    const USAGE: &str = "profile_games DOSSIER_DES_PLUGINS time|alloc|sample PASSAGES [FICHIER]";
    let args: Vec<String> = std::env::args().collect();
    let [_, plugins, mode, passes, folded @ ..] = args.as_slice() else {
        panic!("{USAGE}");
    };
    let (plugins, passes) = (Path::new(plugins), passes.parse().expect(USAGE));
    // Lire ce nom LIE la bibliothèque du service, et donc son allocateur : voir `engine_service::ALLOCATOR`.
    match engine_service::ALLOCATOR {
        Some(name) => println!("allocateur : {name}, celui du service\n"),
        None => println!("allocateur : celui du système, qui compte ; ces temps ne sont pas ceux du service\n"),
    }
    match mode.as_str() {
        "time" => calls(plugins, passes, false),
        "alloc" if !cfg!(feature = "profile-alloc") => panic!("`alloc` compte sous `--features profile-alloc`"),
        "alloc" => calls(plugins, passes, true),
        "sample" => sample(plugins, passes, folded.first()),
        _ => panic!("{USAGE}"),
    }
}
