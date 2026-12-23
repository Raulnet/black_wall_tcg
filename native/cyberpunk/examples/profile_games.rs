//! Le profil d'une partie jouée en Rust (cyberpunk E13/0.1) : où va le temps du moteur seul sur les 81 parties de
//! référence. Un outil de mesure : ni le service ni `cargo test` ne le compilent (`required-features = ["profile"]`).
//!
//! ```text
//! profile_games DOSSIER_DES_LISTES time   PASSAGES            le temps de chaque appel de l'arbitre
//! profile_games DOSSIER_DES_LISTES alloc  PASSAGES            les allocations et les copies de l'état
//! profile_games DOSSIER_DES_LISTES sample PASSAGES [FICHIER]  la part de chaque famille et de chaque poste
//! ```
//!
//! La boucle est celle de `whole_game::play()` sans la trace ; chaque partie est comparée à celle qu'il joue. La
//! commande et les résultats : `docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/0.1-le-profil-d-une-partie-jouee-en-rust.md`.

use std::alloc::{GlobalAlloc, Layout, System};
use std::collections::BTreeMap;
use std::hint::black_box;
use std::sync::atomic::{AtomicBool, AtomicU64, Ordering::Relaxed};
use std::time::{Duration, Instant};

use engine_cyberpunk::cards::CardBook;
use engine_cyberpunk::chance::Chance;
use engine_cyberpunk::deck;
use engine_cyberpunk::policy::{CpuBehaviour, SeatProfile};
use engine_cyberpunk::referee::Referee;
use engine_cyberpunk::setup;
use engine_cyberpunk::state::{GameState, SeatState};
use engine_cyberpunk::whole_game::{self, MAX_TURNS};

/// L'allocateur du système, qui compte quand on le lui demande : allocations, octets, copies de l'état.
struct Counting;

static COUNTING: AtomicBool = AtomicBool::new(false);
static COUNTS: [AtomicU64; 3] = [AtomicU64::new(0), AtomicU64::new(0), AtomicU64::new(0)];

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

/// La boucle de `whole_game::play()`, chaque état jeté compté dans l'appel qui le remplace.
fn play(origin: &GameState, profile: &SeatProfile, copies: bool, pass: &mut Pass) -> GameState {
    let referee = Referee::new(Chance::for_game(origin.seed, None).expect("une partie à graine"));
    let mut state = origin.clone();
    while state.result.is_none() {
        if copies {
            pass.copy.of(|| black_box(state.clone()));
        }
        let [advance, offer, policy, answer] = &mut pass.calls;
        let moved = advance.of(|| match referee.advance(&state).expect("un pas servi") {
            Some(step) => {
                state = step.state;
                true
            }
            None => false,
        });
        if moved {
            pass.steps += 1;
            continue;
        }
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
        answer.of(|| state = referee.answer(&state, seat, &action).expect("une réponse jugée").state);
    }

    state
}

/// Les 81 paires de `MeasuredPairs` : les listes triées par nom de fichier, la graine `9·i + j`.
fn origins(folder: &str) -> Vec<GameState> {
    let book = CardBook::tracked().expect("les cartes suivies");
    let mut files: Vec<_> = std::fs::read_dir(folder)
        .expect("le dossier des listes")
        .map(|entry| entry.expect("une liste").path())
        .collect();
    files.sort();
    let texts = files
        .iter()
        .map(|file| std::fs::read_to_string(file).expect("une liste"));
    let decks: Vec<_> = texts
        .map(|text| deck::read(&text, &book).expect("une liste légale"))
        .collect();
    let pairs = decks
        .iter()
        .flat_map(|first| decks.iter().map(move |second| (first, second)));

    pairs
        .zip(0..)
        .map(|((first, second), seed)| setup::origin(first, second, seed))
        .collect()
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
            &[
                ("3a lecteur persistant : la carte redécrite", &["reader::holder"]),
                (
                    "3b lecteur persistant : la forme vérifiée",
                    &["reader::form_of", "reader::check_served"],
                ),
                ("3c lecteur persistant : les lignes cherchées", &["reader::lines"]),
            ],
            "3d lecteur persistant : le reste",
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
        allocator += if matches!(leaf, "malloc" | "free" | "realloc" | "calloc") {
            samples
        } else {
            0
        };
        lines += &format!("{} {samples}\n", stack.join(";"));
    }
    let share = |samples: isize| 100.0 * samples as f64 / total as f64;
    println!(
        "{total} échantillons, dont malloc, realloc et free : {:.1} %",
        share(allocator)
    );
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

fn main() {
    let args: Vec<String> = std::env::args().collect();
    let [_, folder, mode, passes, folded @ ..] = args.as_slice() else {
        panic!("profile_games DOSSIER_DES_LISTES time|alloc|sample PASSAGES [FICHIER]");
    };
    let origins = origins(folder);
    let games = origins.len() as f64;
    let per_game = |time: Duration| time.as_secs_f64() * 1e3 / games;
    let baseline = [CpuBehaviour::Baseline; 2];
    let profile = baseline[0].profile().expect("le profil `baseline`");
    // Le témoin : la partie du service, dont chaque passage doit retrouver l'état d'arrivée.
    let played = origins
        .iter()
        .map(|origin| whole_game::play(origin.clone(), baseline, false, "", MAX_TURNS));
    let witness: Vec<_> = played.map(|game| game.expect("une partie finie")).collect();
    println!(
        "témoin `whole_game::play` : {:.2} ms/partie",
        per_game(witness.iter().map(|game| game.engine).sum())
    );

    COUNTING.store(mode == "alloc", Relaxed);
    let sampler = (mode == "sample").then(|| pprof::ProfilerGuard::new(997).expect("l'échantillonneur"));
    for _ in 0..passes.parse().expect("un nombre de passages") {
        let (mut pass, started) = (Pass::default(), Instant::now());
        let ends: Vec<_> = origins
            .iter()
            .map(|origin| play(origin, &profile, mode == "alloc", &mut pass))
            .collect();
        let total = started.elapsed();
        assert!(
            ends.iter().zip(&witness).all(|(end, game)| *end == game.end),
            "une autre partie"
        );
        println!(
            "passage : {:.2} ms/partie, {} pas, {} faits",
            per_game(total),
            pass.steps,
            pass.calls[3].calls
        );
        for (name, cost) in CALLS.iter().zip(&pass.calls).chain([(&"une copie", &pass.copy)]) {
            let [blocks, bytes, copies] = cost.counts.map(|count| count as f64 / games);
            let (time, calls) = (per_game(cost.time), cost.calls);
            print!("  {name:9} {calls:6} appels, par partie : {time:5.2} ms");
            println!(", {blocks:6.0} allocations, {bytes:8.0} octets, {copies:6.1} copies de l'état");
        }
    }
    if let Some(sampler) = sampler {
        shares(&sampler.report().build().expect("le rapport"), folded.first());
    }
}
