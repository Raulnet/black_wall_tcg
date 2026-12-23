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
//! **Une partie qui ne finit pas comme attendu arrête le banc** : un temps ne se publie que des bonnes parties.

use std::fmt;
use std::path::Path;
use std::time::{Duration, Instant};

use crate::engine::GameEngine;
use crate::registry::Registry;

/// Ce qu'une partie jouée dit d'elle-même, demandé HORS du chronomètre : `Ok` si elle a fini comme attendu, sinon ce
/// qui diffère. `Box<dyn FnOnce…>` est une fonction anonyme PHP, qu'on ne peut appeler qu'une fois ; elle garde la fin
/// de la partie sans que le core en connaisse le type.
pub type Verdict<'a> = Box<dyn FnOnce() -> Result<(), String> + 'a>;

/// Une partie de référence d'un moteur : prête à jouer, son attendu connu.
///
/// `Send + Sync` pour la même raison que [`GameEngine`] : une partie qu'on ne pourrait pas jouer sur un autre fil est
/// refusée à la compilation.
pub trait ReferenceGame: Send + Sync {
    /// Son nom, dans le message d'une partie qui ne finit pas comme attendu.
    fn name(&self) -> &str;

    /// Joue la partie entière, de son origine à son résultat : c'est CE travail que le banc chronomètre. Rien n'y est
    /// écrit ni haché, et ce qui la contrôle attend dans le [`Verdict`] rendu, une interruption comprise.
    fn play(&self) -> Verdict<'_>;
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
            BenchError::NoPass => f.write_str("un banc joue au moins un passage"),
            BenchError::WrongEnd { game, reason } => {
                write!(f, "{game} n'a pas fini comme attendu : {reason}")
            }
            BenchError::Usage => f.write_str("bench SLUG DOSSIER_DES_PLUGINS PASSAGES"),
        }
    }
}

impl std::error::Error for BenchError {}

/// Les parties d'un moteur, prêtes : les préparer est séparé de les jouer, pour qu'un outil qui observe le jeu (un
/// échantillonneur) n'observe pas la préparation.
pub struct Bench {
    slug: String,
    games: Vec<Box<dyn ReferenceGame>>,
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

        Ok(Self { slug, games })
    }

    /// Joue `passes` passages de toutes les parties, dans leur ordre, sur un seul fil.
    pub fn run(&self, passes: usize) -> Result<Report, BenchError> {
        if passes == 0 {
            return Err(BenchError::NoPass);
        }
        let passes = (0..passes).map(|_| self.pass()).collect::<Result<_, _>>()?;

        Ok(Report {
            slug: self.slug.clone(),
            games: self.games.len(),
            passes,
        })
    }

    fn pass(&self) -> Result<Duration, BenchError> {
        let mut spent = Duration::ZERO;
        for game in &self.games {
            let started = Instant::now();
            let verdict = game.play();
            spent += started.elapsed();
            verdict().map_err(|reason| BenchError::WrongEnd {
                game: game.name().to_owned(),
                reason,
            })?;
        }

        Ok(spent)
    }
}

/// Ce que le banc a mesuré : la durée de chaque passage, dans l'ordre joué, jamais vide.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct Report {
    pub slug: String,
    /// Les parties d'UN passage.
    pub games: usize,
    pub passes: Vec<Duration>,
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
    /// Le temps par partie, en millisecondes.
    pub fn per_game(&self) -> Spread {
        Spread::of(self.passes.iter().map(|&pass| self.ms_per_game(pass)).collect())
    }

    /// Le débit, en parties par seconde.
    pub fn per_second(&self) -> Spread {
        Spread::of(self.passes.iter().map(|&pass| self.games_per_second(pass)).collect())
    }

    fn ms_per_game(&self, pass: Duration) -> f64 {
        pass.as_secs_f64() * 1e3 / self.games as f64
    }

    fn games_per_second(&self, pass: Duration) -> f64 {
        self.games as f64 / pass.as_secs_f64()
    }
}

impl fmt::Display for Report {
    fn fmt(&self, f: &mut fmt::Formatter<'_>) -> fmt::Result {
        let (slug, games, passes) = (&self.slug, self.games, self.passes.len());
        writeln!(f, "{slug} : {games} parties par passage, {passes} passage(s), un fil")?;
        writeln!(f, "chaque partie a fini comme attendu")?;
        writeln!(f)?;
        writeln!(f, "{:>10} {:>12} {:>12}", "passage", "ms/partie", "parties/s")?;
        for (rank, &pass) in (1..).zip(&self.passes) {
            let (time, rate) = (self.ms_per_game(pass), self.games_per_second(pass));
            writeln!(f, "{rank:>10} {time:>12.2} {rate:>12.2}")?;
        }
        let (time, rate) = (self.per_game(), self.per_second());
        writeln!(f, "{:>10} {:>12.2} {:>12.2}", "médiane", time.median, rate.median)?;
        writeln!(f, "{:>10} {:>12.2} {:>12.2}", "minimum", time.min, rate.min)?;
        write!(f, "{:>10} {:>12.2} {:>12.2}", "maximum", time.max, rate.max)
    }
}

/// La ligne de commande du banc, sans le nom de l'exécutable : `SLUG DOSSIER_DES_PLUGINS PASSAGES`.
pub fn command(registry: &Registry, args: &[String]) -> Result<Report, BenchError> {
    let [slug, plugins, passes] = args else {
        return Err(BenchError::Usage);
    };
    let passes = passes.parse().map_err(|_| BenchError::Usage)?;
    let engine = registry
        .engine(slug)
        .ok_or_else(|| BenchError::NoEngine(slug.clone()))?;

    Bench::prepare(engine, Path::new(plugins))?.run(passes)
}

#[cfg(test)]
mod tests;
