//! La mesure du budget de la recherche (cyberpunk E15/4.1, ADR 0913, ADR 0920) : à chaque budget, ce qu'une décision et une partie
//! prennent, et combien de parties `mcts` gagne. Un outil : aucune route ne l'appelle, il ne lit ni base ni service, et ne
//! retient aucun budget. L'exécutable est `search-budget` (crate `service`, pour l'allocateur du service, ADR 0893) ; ce qu'il a
//! rendu est `src/Plugin/CyberpunkTCG/document/engine/search-budget.md`.
//!
//! <a id="les-series"></a>
//! **Sept séries**, dans l'ordre de [`series`] : `mcts` à chacun des [`BUDGETS`] contre `baseline`, puis à chacun sauf le plus
//! petit contre `mcts` au budget juste en dessous. Le siège ÉTUDIÉ est celui du plus grand budget. Leur nombre de parties est
//! un réglage de la machine ([`BudgetMeasure`]).
//!
//! <a id="les-listes"></a>
//! **Ses listes sont [`LISTS`], jamais tout `Resources/Decks/`** : une partie est nommée par son rang, qui les compte. Une liste
//! ajoutée au dossier donnerait d'autres parties sous les mêmes rangs, et le journal d'une mesure finie ne se rejouerait plus.
//!
//! <a id="la-repartition"></a>
//! **La partie de rang `r`** ([`Pairing::of`]), la même dans toutes les séries, par blocs de [`BLOCK`] = 18 :
//!
//! | Ce qu'elle a | D'où |
//! |---|---|
//! | la liste étudiée | `r mod 9` : chacune des neuf, deux fois par bloc |
//! | la liste adverse | `d` listes plus loin, `d` montant d'un par bloc : chacune des neuf, deux fois par bloc ; elle-même au neuvième |
//! | le siège étudié | 0 et 1 une fois par paire : la seconde moitié d'un bloc rejoue la première, sièges échangés |
//! | la graine | celle de la paire, la même pour ses deux parties, donc le même jet du premier joueur |
//!
//! Un nombre de parties multiple de 18 joue donc chaque liste autant de fois de chaque côté et à chaque siège. Rien n'est imposé à
//! une partie : qui gagne le jet choisit de commencer ou non, comme partout.
//!
//! <a id="le-chronometre"></a>
//! **Les [`TIMED`] premières parties contre `baseline` se jouent seules**, un fil, avant les autres : ce sont les seules dont les
//! temps se publient. Elles comptent aussi dans les taux, un temps ne changeant aucune partie.

mod game;
mod ledger;
mod report;

use std::collections::BTreeSet;
use std::num::NonZeroU32;
use std::path::Path;
use std::sync::Mutex;
use std::sync::atomic::{AtomicUsize, Ordering::Relaxed};
use std::time::{Duration, Instant};

use serde_json::Value;

use crate::cards::CardBook;
use crate::deck::{self, GameDeck};
use crate::reference;
use crate::search::SearchSettings;
use crate::settings::{self, BudgetMeasure};
use ledger::Ledger;

/// Les budgets mesurés (ADR 0913, point 8).
pub const BUDGETS: [u32; 4] = [50, 200, 1_000, 5_000];

/// [Les listes de la mesure](self#les-listes), triées par nom de fichier.
pub const LISTS: [&str; 9] = [
    "gig_control_ggy",
    "hanako_control_bbg",
    "ideal_blue_mono_bbb",
    "ola_rrg",
    "ola_rrg_jackie",
    "ola_rry",
    "relic_smasher_yyy",
    "yyr",
    "yyr_river",
];

/// [Un bloc](self#la-repartition).
pub const BLOCK: usize = 2 * LISTS.len();

/// Combien de parties [se chronomètrent](self#le-chronometre) par budget.
pub const TIMED: usize = 18;

/// La graine de la première paire ; chaque paire suivante prend la suivante.
const FIRST_SEED: i64 = 11;

/// [Une série](self#les-series).
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
pub struct Series {
    pub playouts: u32,
    /// Le budget du siège adverse, `None` pour `baseline`.
    pub rival: Option<u32>,
    pub games: usize,
}

impl Series {
    /// Son nom dans le journal des parties.
    pub fn name(&self) -> String {
        match self.rival {
            None => format!("{}/baseline", self.playouts),
            Some(rival) => format!("{}/{rival}", self.playouts),
        }
    }
}

/// Les sept séries aux volumes de la machine.
pub fn series(volume: &BudgetMeasure) -> [Series; 7] {
    let (baseline, below) = (volume.against_baseline, volume.against_budget_below);
    let of = |playouts, rival, games: u32| Series {
        playouts,
        rival,
        games: games as usize,
    };
    let [one, two, three, four] = BUDGETS;

    [
        of(one, None, baseline.playouts50),
        of(two, None, baseline.playouts200),
        of(three, None, baseline.playouts1000),
        of(four, None, baseline.playouts5000),
        of(two, Some(one), below.playouts200),
        of(three, Some(two), below.playouts1000),
        of(four, Some(three), below.playouts5000),
    ]
}

/// [Ce que joue une partie](self#la-repartition).
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
pub struct Pairing {
    /// La liste du siège étudié, puis celle de l'autre : des places dans les listes suivies.
    pub lists: [usize; 2],
    pub seat: usize,
    pub seed: i64,
}

impl Pairing {
    pub fn of(rank: usize, lists: usize) -> Pairing {
        let (block, within) = (rank / (2 * lists), rank % (2 * lists));
        let studied = within % lists;

        Pairing {
            lists: [studied, (studied + block + 1) % lists],
            seat: (studied + within / lists) % 2,
            seed: FIRST_SEED + (block * lists + studied) as i64,
        }
    }
}

/// Une partie à jouer.
#[derive(Clone, Copy)]
struct Job {
    series: Series,
    rank: usize,
}

/// Ce que la ligne de commande demande de changer à [`play`] et [`replay`].
#[derive(Debug, Clone, Copy)]
pub struct Options {
    /// Les fils des parties qui ne se chronomètrent pas, au plus le plafond de la machine.
    pub threads: usize,
    /// Après cette durée, plus aucune partie n'est commencée : celles en cours finissent, puis la machine se repose.
    pub pass: Duration,
    pub pause: Duration,
    /// Au plus ce nombre de parties par série, et aucune série au-dessus de ce budget : une tranche.
    pub limit: usize,
    pub budget: u32,
}

impl Options {
    fn job(&self, series: Series) -> impl Iterator<Item = Job> + use<> {
        let games = if series.playouts <= self.budget {
            series.games
        } else {
            0
        };

        (0..games.min(self.limit)).map(move |rank| Job { series, rank })
    }
}

/// La mesure sur cette machine : ses listes, ses volumes et la constante d'exploration lus de `section`, la section de ce jeu
/// dans `native_config.json`.
pub struct Measure<'a> {
    names: Vec<String>,
    decks: Vec<GameDeck<'a>>,
    series: [Series; 7],
    exploration: f64,
}

impl<'a> Measure<'a> {
    pub fn read(plugins: &Path, section: &Value, book: &'a CardBook) -> Result<Measure<'a>, String> {
        let (volume, exploration) = settings::measured(section)?;
        let mut lists = reference::lists(&plugins.join(reference::DECKS))?;
        lists.retain(|(name, _)| LISTS.contains(&name.as_str()));
        if let Some(absent) = LISTS.iter().find(|list| lists.iter().all(|(name, _)| name != *list)) {
            return Err(format!(
                "{absent} : la liste manque, et sans elle aucun rang n'est la même partie"
            ));
        }
        let read =
            |(name, text): &(String, String)| deck::read(text, book).map_err(|refused| format!("{name} : {refused}"));

        Ok(Measure {
            decks: lists.iter().map(read).collect::<Result<_, _>>()?,
            names: lists.into_iter().map(|(name, _)| name).collect(),
            series: series(&volume),
            exploration,
        })
    }

    /// Joue les parties que le journal n'a pas encore, [les chronométrées](self#le-chronometre) d'abord, puis les plus longues.
    pub fn play(&self, file: &Path, options: Options) -> Result<(), String> {
        let ledger = Ledger::open(file, self.exploration)?;
        let known: BTreeSet<(String, usize)> = ledger
            .games()?
            .into_iter()
            .map(|game| (game.series, game.rank))
            .collect();
        let timed = |job: &Job| job.series.rival.is_none() && job.rank < TIMED;
        let mut jobs: Vec<Job> = self.series.into_iter().flat_map(|series| options.job(series)).collect();
        jobs.retain(|job| !known.contains(&(job.series.name(), job.rank)));
        let (alone, mut others): (Vec<Job>, Vec<Job>) = jobs.into_iter().partition(timed);
        others.sort_by_key(|job| std::cmp::Reverse(job.series.playouts + job.series.rival.unwrap_or_default()));
        println!(
            "{} parties au journal ; {} à jouer sur un fil, {} sur {}",
            known.len(),
            alone.len(),
            others.len(),
            options.threads
        );
        self.passes(&alone, 1, options, &ledger)?;
        self.passes(&others, options.threads, options, &ledger)
    }

    /// Rejoue des parties du journal, et compare tout ce qui n'est pas un temps.
    pub fn replay(&self, file: &Path, options: Options) -> Result<(), String> {
        let games = Ledger::open_any(file)?.games()?;
        let mut replayed = 0;
        for job in self.series.into_iter().flat_map(|series| options.job(series)) {
            let name = job.series.name();
            let known = games.iter().find(|game| game.series == name && game.rank == job.rank);
            let known = known.ok_or_else(|| format!("{name}, rang {} : pas au journal", job.rank))?;
            let game = self.game(job, 1);
            if game.untimed() != known.untimed() {
                return Err(format!(
                    "{name}, rang {} : une autre partie\n{game:?}\n{known:?}",
                    job.rank
                ));
            }
            println!("{name}, rang {} : {} la même", job.rank, game.fingerprint);
            replayed += 1;
        }
        println!("{replayed} parties rejouées, les mêmes");

        Ok(())
    }

    /// Les tables du rapport, en Markdown.
    pub fn tables(&self, file: &Path) -> Result<String, String> {
        Ok(report::tables(
            &self.series,
            self.exploration,
            &Ledger::open_any(file)?.games()?,
        ))
    }

    fn passes(&self, jobs: &[Job], threads: usize, options: Options, ledger: &Ledger) -> Result<(), String> {
        let next = AtomicUsize::new(0);
        let failed = Mutex::new(None);
        while next.load(Relaxed) < jobs.len() {
            if next.load(Relaxed) > 0 {
                std::thread::sleep(options.pause);
            }
            let started = Instant::now();
            std::thread::scope(|scope| {
                for _ in 0..threads {
                    scope.spawn(|| {
                        while started.elapsed() < options.pass && failed.lock().unwrap().is_none() {
                            let Some(job) = jobs.get(next.fetch_add(1, Relaxed)) else {
                                break;
                            };
                            if let Err(error) = ledger.write(&self.game(*job, threads)) {
                                *failed.lock().unwrap() = Some(error);
                            }
                        }
                    });
                }
            });
            if let Some(error) = failed.lock().unwrap().take() {
                return Err(error);
            }
            let done = next.load(Relaxed).min(jobs.len());
            println!(
                "{done} / {} sur {threads} fil(s), passe de {:.0} s",
                jobs.len(),
                started.elapsed().as_secs_f64()
            );
        }

        Ok(())
    }

    fn game(&self, job: Job, threads: usize) -> game::Game {
        let pairing = Pairing::of(job.rank, self.decks.len());
        let search = |playouts| {
            NonZeroU32::new(playouts).map(|playouts| SearchSettings {
                playouts,
                exploration: self.exploration,
            })
        };
        let mut seats = [search(job.series.playouts), job.series.rival.and_then(search)];
        let mut lists = pairing.lists;
        if pairing.seat == 1 {
            seats.reverse();
            lists.reverse();
        }
        let game = game::Game {
            series: job.series.name(),
            rank: job.rank,
            seed: pairing.seed,
            lists: lists.map(|list| self.names[list].clone()),
            seat: pairing.seat,
            threads,
            ..game::Game::default()
        };

        game.play(lists.map(|list| &self.decks[list]), seats)
    }
}

#[cfg(test)]
mod tests;
