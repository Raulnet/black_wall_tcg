//! Le banc de vitesse (ADR 0891, ADR 0892) : N passages des parties de référence d'un moteur, jouées
//! dans le processus, sans HTTP, et le temps par partie de chaque passage.
//!
//! Le core tient le chronomètre, la boucle, le contrôle et le rapport ; il ne nomme aucun jeu. Un moteur n'apporte que
//! ses parties, par [`GameEngine::reference_games`] : préparées avant le chronomètre, jouées dedans, jugées après.
//!
//! <a id="ce-qui-est-compte"></a>
//! **Ce qui est compté** : [`ReferenceGame::play`], et rien d'autre. Ce qui se lit avant une partie (les listes, les
//! cartes, l'origine) appartient à [`GameEngine::reference_games`] ; ce qui la compare à son attendu, à son
//! [`Verdict`] ; la mémoire de son dernier état est rendue avec lui. Un passage est la somme de ses parties.
//!
//! <a id="plusieurs-fils"></a>
//! **Sur plusieurs fils** ([`crate::threads`]), un passage joue les parties autant de fois qu'il a de fils, chaque fil
//! prenant la suivante dès qu'il a fini la sienne : un fil lent en joue moins, il ne fait pas attendre les autres. La
//! durée du passage est alors le temps de jeu du fil le plus occupé. À un fil, c'est la somme de ses parties.
//!
//! **Une partie qui ne finit pas comme attendu arrête le banc** : un temps ne se publie que des bonnes parties.

use std::fmt;
use std::num::NonZeroUsize;
use std::path::Path;
use std::sync::atomic::{AtomicUsize, Ordering::Relaxed};
use std::time::{Duration, Instant};

use crate::engine::GameEngine;
use crate::registry::Registry;
use crate::threads::on_each;

/// Ce qu'une partie jouée dit d'elle-même, demandé HORS du chronomètre : `Ok` si elle a fini comme attendu, sinon ce
/// qui diffère. `Box<dyn FnOnce…>` est une fonction anonyme PHP, qu'on ne peut appeler qu'une fois ; elle garde la fin
/// de la partie sans que le core en connaisse le type.
pub type Verdict<'a> = Box<dyn FnOnce() -> Result<(), String> + 'a>;

/// Une partie de référence d'un moteur : prête à jouer, son attendu connu.
///
/// `Send + Sync` pour la même raison que [`GameEngine`] : le banc joue la même partie sur plusieurs fils à la fois. Une
/// partie qui ne le permettrait pas est refusée à la compilation.
pub trait ReferenceGame: Send + Sync {
    /// Son nom, dans le message d'une partie qui ne finit pas comme attendu.
    fn name(&self) -> &str;

    /// Joue la partie entière, de son origine à son résultat : c'est CE travail que le banc chronomètre. Rien n'y est
    /// écrit ni haché, et ce qui la contrôle attend dans le [`Verdict`] rendu, une interruption comprise.
    fn play(&self) -> Verdict<'_>;

    /// La même partie, dont le moteur tient les comptes d'une simulation pendant qu'elle se joue ; `None` pour un moteur
    /// qui n'en tient pas. Le banc la chronomètre à la place de [`play`](Self::play) quand on le lui demande.
    fn play_counted(&self) -> Option<Verdict<'_>> {
        None
    }
}

/// Les parties de référence d'un moteur, ou pourquoi elles ne se lisent pas.
pub type ReferenceGames = Result<Vec<Box<dyn ReferenceGame>>, String>;

/// Pourquoi le banc ne rend aucun temps.
#[derive(Debug, Clone, PartialEq, Eq)]
pub enum BenchError {
    /// Le jeu n'a pas de moteur enregistré.
    NoEngine(String),
    /// Son moteur n'a pas de partie de référence : une réponse, distincte de parties illisibles.
    NoReferenceGames(String),
    /// Le moteur en a, qui ne se lisent pas, ou n'en rend aucune.
    Unreadable(String),
    /// Le banc doit compter, et une partie de ce moteur ne se compte pas.
    NoCount(String),
    /// Zéro passage demandé.
    NoPass,
    /// Une partie n'a pas fini comme attendu.
    WrongEnd { game: String, reason: String },
    /// La ligne de commande ne se lit pas.
    Usage,
}

impl fmt::Display for BenchError {
    fn fmt(&self, f: &mut fmt::Formatter<'_>) -> fmt::Result {
        match self {
            BenchError::NoEngine(slug) => write!(f, "le jeu « {slug} » n'a pas de moteur enregistré"),
            BenchError::NoReferenceGames(slug) => {
                write!(f, "le moteur de « {slug} » ne fournit pas de parties de référence")
            }
            BenchError::Unreadable(reason) => write!(f, "les parties de référence ne se lisent pas : {reason}"),
            BenchError::NoCount(slug) => write!(f, "le moteur de « {slug} » ne compte pas ses parties"),
            BenchError::NoPass => f.write_str("un banc joue au moins un passage"),
            BenchError::WrongEnd { game, reason } => {
                write!(f, "{game} n'a pas fini comme attendu : {reason}")
            }
            BenchError::Usage => f.write_str("bench SLUG DOSSIER_DES_PLUGINS PASSAGES FILS [count]"),
        }
    }
}

impl std::error::Error for BenchError {}

/// Les parties d'un moteur, prêtes : les préparer est séparé de les jouer, pour qu'un outil qui observe le jeu (un
/// échantillonneur) n'observe pas la préparation.
pub struct Bench {
    slug: String,
    games: Vec<Box<dyn ReferenceGame>>,
    counted: bool,
}

impl fmt::Debug for Bench {
    fn fmt(&self, f: &mut fmt::Formatter<'_>) -> fmt::Result {
        write!(f, "Bench({}, {} parties)", self.slug, self.games.len())
    }
}

impl Bench {
    /// Demande ses parties au moteur ; `plugins` est le dossier `src/Plugin` du dépôt, où il trouve les siennes.
    pub fn prepare(engine: &dyn GameEngine, plugins: &Path) -> Result<Self, BenchError> {
        let slug = engine.slug().to_owned();
        let games = match engine.reference_games(plugins) {
            None => return Err(BenchError::NoReferenceGames(slug)),
            Some(games) => games.map_err(BenchError::Unreadable)?,
        };
        if games.is_empty() {
            return Err(BenchError::Unreadable("le moteur n'en rend aucune".to_owned()));
        }

        Ok(Self {
            slug,
            games,
            counted: false,
        })
    }

    /// Le même banc, sur les parties comptées ([`ReferenceGame::play_counted`]).
    pub fn counted(self) -> Self {
        Self { counted: true, ..self }
    }

    /// Joue `passes` passages sur `threads` fils ([ce qu'est un passage](self#plusieurs-fils)).
    pub fn run(&self, passes: usize, threads: NonZeroUsize) -> Result<Report, BenchError> {
        if passes == 0 {
            return Err(BenchError::NoPass);
        }
        let passes = (0..passes).map(|_| self.pass(threads)).collect::<Result<_, _>>()?;

        Ok(Report {
            slug: self.slug.clone(),
            games: self.games.len() * threads.get(),
            counted: self.counted,
            threads,
            passes,
        })
    }

    fn pass(&self, threads: NonZeroUsize) -> Result<Pass, BenchError> {
        // Le rang de la prochaine partie, que les fils se partagent : `fetch_add` rend un rang différent à chacun.
        let next = AtomicUsize::new(0);
        let mut played = on_each(threads, || self.play_from(&next, self.games.len() * threads.get()));
        // De deux parties fausses, celle du plus petit rang : le message ne dépend pas de qui a fini d'abord.
        played.sort_by_key(|thread| thread.as_ref().err().map_or(usize::MAX, |&(rank, _)| rank));
        let spent: Vec<Duration> = played
            .into_iter()
            .collect::<Result<_, _>>()
            .map_err(|(_, error)| error)?;

        Ok(Pass {
            elapsed: spent.iter().copied().max().unwrap_or_default(),
            played: spent.iter().sum(),
        })
    }

    /// Ce que fait UN fil : prendre la partie suivante, la jouer, la juger, jusqu'à la dernière. Rend son temps de jeu,
    /// ou la partie qui a mal fini et son rang ; les autres fils finissent alors la leur et n'en prennent plus.
    fn play_from(&self, next: &AtomicUsize, last: usize) -> Result<Duration, (usize, BenchError)> {
        let mut spent = Duration::ZERO;
        loop {
            let rank = next.fetch_add(1, Relaxed);
            if rank >= last {
                return Ok(spent);
            }
            let game = &self.games[rank % self.games.len()];
            let started = Instant::now();
            let verdict = if self.counted {
                game.play_counted()
            } else {
                Some(game.play())
            };
            spent += started.elapsed();
            let Some(verdict) = verdict else {
                return Err((rank, BenchError::NoCount(self.slug.clone())));
            };
            if let Err(reason) = verdict() {
                next.store(last, Relaxed);
                let game = game.name().to_owned();
                return Err((rank, BenchError::WrongEnd { game, reason }));
            }
        }
    }
}

/// Un passage : ce qu'il a duré ([le fil le plus occupé](self#plusieurs-fils)), et le temps de jeu de tous ses fils
/// ensemble. Les deux sont égaux à un seul fil.
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
pub struct Pass {
    pub elapsed: Duration,
    pub played: Duration,
}

/// Ce que le banc a mesuré : chaque passage, dans l'ordre joué, jamais vide.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct Report {
    pub slug: String,
    /// Les parties d'UN passage, tous fils ensemble.
    pub games: usize,
    /// Si les comptes de chaque partie étaient tenus pendant qu'elle se jouait.
    pub counted: bool,
    pub threads: NonZeroUsize,
    pub passes: Vec<Pass>,
}

/// La médiane, le minimum et le maximum des passages.
#[derive(Debug, Clone, Copy, PartialEq)]
pub struct Spread {
    pub median: f64,
    pub min: f64,
    pub max: f64,
}

impl Spread {
    fn of(mut values: Vec<f64>) -> Self {
        values.sort_by(f64::total_cmp);
        let last = values.len() - 1;

        Self {
            // Le milieu, ou la moyenne des deux milieux d'un nombre pair de passages.
            median: f64::midpoint(values[last / 2], values[last.div_ceil(2)]),
            min: values[0],
            max: values[last],
        }
    }
}

impl Report {
    /// La durée d'un passage rapportée à une partie, en millisecondes : l'inverse du débit.
    pub fn per_game(&self) -> Spread {
        self.spread(|pass| self.ms(pass.elapsed))
    }

    /// Le débit, en parties par seconde.
    pub fn per_second(&self) -> Spread {
        self.spread(|pass| self.rate(pass))
    }

    /// Ce qu'une partie prend au fil qui la joue, en millisecondes : il monte quand les fils se gênent.
    pub fn on_its_thread(&self) -> Spread {
        self.spread(|pass| self.ms(pass.played))
    }

    fn spread(&self, value: impl Fn(&Pass) -> f64) -> Spread {
        Spread::of(self.passes.iter().map(value).collect())
    }

    fn ms(&self, spent: Duration) -> f64 {
        spent.as_secs_f64() * 1e3 / self.games as f64
    }

    fn rate(&self, pass: &Pass) -> f64 {
        self.games as f64 / pass.elapsed.as_secs_f64()
    }

    /// Une ligne du tableau. La dernière colonne n'existe qu'à plusieurs fils : à un seul, elle répéterait la première.
    fn row(&self, f: &mut fmt::Formatter<'_>, name: &str, [time, rate, own]: [f64; 3]) -> fmt::Result {
        write!(f, "{name:>10} {time:>12.2} {rate:>12.2}")?;
        if self.threads.get() > 1 {
            write!(f, " {own:>12.2}")?;
        }

        Ok(())
    }
}

impl fmt::Display for Report {
    fn fmt(&self, f: &mut fmt::Formatter<'_>) -> fmt::Result {
        let (slug, games, passes) = (&self.slug, self.games, self.passes.len());
        let (threads, own) = match self.threads.get() {
            1 => ("un fil".to_owned(), ""),
            threads => (format!("{threads} fils"), "       ms/fil"),
        };
        writeln!(
            f,
            "{slug} : {games} parties par passage, {passes} passage(s), {threads}"
        )?;
        let counted = if self.counted { ", ses comptes tenus" } else { "" };
        writeln!(f, "chaque partie a fini comme attendu{counted}")?;
        writeln!(f)?;
        writeln!(f, "{:>10} {:>12} {:>12}{own}", "passage", "ms/partie", "parties/s")?;
        for (rank, pass) in (1..).zip(&self.passes) {
            let row = [self.ms(pass.elapsed), self.rate(pass), self.ms(pass.played)];
            self.row(f, &rank.to_string(), row)?;
            writeln!(f)?;
        }
        let (time, rate, own) = (self.per_game(), self.per_second(), self.on_its_thread());
        self.row(f, "médiane", [time.median, rate.median, own.median])?;
        writeln!(f)?;
        self.row(f, "minimum", [time.min, rate.min, own.min])?;
        writeln!(f)?;
        self.row(f, "maximum", [time.max, rate.max, own.max])
    }
}

/// La ligne de commande du banc, sans le nom de l'exécutable : `SLUG DOSSIER_DES_PLUGINS PASSAGES FILS`, puis
/// `count` pour chronométrer les parties comptées.
pub fn command(registry: &Registry, args: &[String]) -> Result<Report, BenchError> {
    let (args, counted) = match args {
        [args @ .., last] if last == "count" => (args, true),
        args => (args, false),
    };
    let [slug, plugins, passes, threads] = args else {
        return Err(BenchError::Usage);
    };
    let passes = passes.parse().map_err(|_| BenchError::Usage)?;
    let threads = threads.parse().map_err(|_| BenchError::Usage)?;
    let engine = registry
        .engine(slug)
        .ok_or_else(|| BenchError::NoEngine(slug.clone()))?;

    let bench = Bench::prepare(engine, Path::new(plugins))?;
    let bench = if counted { bench.counted() } else { bench };

    bench.run(passes, threads)
}

#[cfg(test)]
mod tests;
