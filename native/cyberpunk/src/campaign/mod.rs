//! Une campagne de simulations (cyberpunk E14/3.1, ADR 0897, ADR 0900) : un deck joué contre des adversaires, chaque graine
//! dans chaque variante, et sa synthèse (`document/engine/synthesis.md`). Rien d'autre n'en reste.
//!
//! <a id="le-rang"></a>
//! **Le rang d'une partie** la nomme dans sa campagne, de 0 à `parties − 1`. Il se compte comme trois boucles imbriquées, la
//! dernière tournant le plus vite :
//!
//! ```text
//! pour chaque graine g, de 0 à seeds − 1
//!   pour chaque liste adverse l, dans l'ordre des noms
//!     pour chaque variante v, dans l'ordre des lignes de la synthèse
//!       rang = (g × listes + l) × variantes + v
//! ```
//!
//! Il ne dépend donc ni de l'ordre où la configuration écrit ses listes et ses variantes, ni de qui joue la partie. Les graines
//! sont la boucle du dehors : la même campagne avec plus de graines garde chacun de ses rangs et en ajoute à la fin.
//!
//! <a id="la-graine"></a>
//! **La graine d'une partie** ([`game_seed`]) se mélange de la graine de la campagne et de `g` seul. Les variantes d'un départ la
//! partagent, ce qui les rend comparables ; les adversaires aussi : le deck étudié a contre chacun les mêmes mains et les mêmes
//! piles, et ajouter un adversaire ne change aucune partie des autres.
//!
//! <a id="les-fils"></a>
//! **Le nombre de fils ne change rien à la synthèse.** Un fil prend un DÉPART entier (une graine contre une liste, toutes ses
//! variantes), qui se compte seul ; les comptes sont des entiers rangés par nom, dont l'addition ne dépend pas de l'ordre.

pub mod combos;
mod configuration;
mod synthesis;
#[cfg(test)]
mod tests;

pub use configuration::{Behaviours, Configuration, Opponents, Part, Player, Variant};
pub use synthesis::{
    FORMAT, Gap, Position, Score, Side, Synthesis, WITH_AFTER, WITH_COMBOS, WITH_COUNTERS, WITH_JOURNEYS,
    WITH_NAMED_PLAYS, WITH_RIVAL_PLAYS, WITH_SEARCH, WITH_STARTS, WITH_UNITS, WITHOUT_SEARCH,
};

use std::fmt;
use std::num::NonZeroUsize;
use std::sync::atomic::{AtomicUsize, Ordering::Relaxed};

use engine_core::threads;
use serde::Serialize;
use sha2::{Digest, Sha256};

use crate::deck::GameDeck;
use crate::policy::CpuSeats;
use crate::search::SearchSettings;
use crate::setup;
use crate::state::GameState;
use crate::whole_game::{self, Interrupted, MAX_TURNS, WholeGame};
use synthesis::{Played, Tally};

/// Une liste de la campagne, son deck lu. Sa signature est reçue, jamais calculée ici (E14/2.1).
#[derive(Debug, Clone)]
pub struct Listed {
    pub name: String,
    pub signature: String,
    pub deck: GameDeck<'static>,
}

/// Une campagne prête à jouer.
#[derive(Debug, Clone)]
pub struct Campaign {
    configuration: Configuration,
    seed: i64,
    deck: Listed,
    /// Dans l'ordre de leurs noms.
    opponents: Vec<Listed>,
    /// Dans l'ordre des lignes de la synthèse.
    variants: Vec<Variant>,
    games: usize,
    seats: CpuSeats,
    /// Écrite si et seulement si la configuration demande `combos`.
    combos: Option<combos::Asked>,
}

/// Une partie de la campagne, dite par son rang.
#[derive(Debug, Clone, Copy, PartialEq, Eq, Serialize)]
pub struct CampaignGame<'a> {
    pub rank: usize,
    /// [Sa graine](self#la-graine), celle de la partie.
    pub seed: i64,
    pub opponent: &'a str,
    pub variant: Variant,
}

/// Une partie n'est pas arrivée à son résultat : la campagne n'a pas de synthèse.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct Broken {
    pub rank: usize,
    pub why: Interrupted,
}

impl fmt::Display for CampaignGame<'_> {
    fn fmt(&self, f: &mut fmt::Formatter<'_>) -> fmt::Result {
        write!(
            f,
            "partie de rang {} contre {}, graine {}",
            self.rank, self.opponent, self.seed
        )
    }
}

/// La graine d'une partie : les 53 bits de poids fort de `sha256("{campagne}:campaign:{number}")`, lu en gros-boutiste.
///
/// SHA-256 est la fonction qui amorce déjà chaque tirage ([`crate::chance`]) : deux numéros voisins donnent deux graines sans
/// rapport. 53 bits et non 64, pour qu'un lecteur JSON qui range ses nombres en flottants (un navigateur, `jq`) la relise juste.
pub fn game_seed(campaign: i64, number: usize) -> i64 {
    let digest = Sha256::digest(format!("{campaign}:campaign:{number}"));
    let high: [u8; 8] = digest[..8].try_into().expect("un SHA-256 a 32 octets");

    (u64::from_be_bytes(high) >> 11) as i64
}

impl Campaign {
    /// La campagne que ces listes jouent. `Err` dit pourquoi elles ne sont pas celles que la configuration demande, ou pourquoi
    /// `search` ou `combos` n'est pas ce qu'elle demande : `mcts` a besoin de la première, aucun autre comportement ne la lit ; la
    /// partie `combos` de la synthèse a besoin de la seconde.
    pub fn new(
        configuration: Configuration,
        seed: i64,
        deck: Listed,
        mut opponents: Vec<Listed>,
        search: Option<SearchSettings>,
        mut combos: Option<combos::Asked>,
    ) -> Result<Campaign, String> {
        match (configuration.asks(Part::Combos), &combos) {
            (true, None) => {
                return Err("la synthèse demande « combos », la requête n'en porte pas l'échelle".to_owned());
            }
            (false, Some(_)) => return Err("« combos » ne se lit que d'une synthèse qui la demande".to_owned()),
            _ => {}
        }
        match (configuration.asks(Part::Counters), &combos) {
            (true, Some(combos)) if combos.counters.is_none() => {
                return Err(
                    "la synthèse demande « counters », « combos » n'en porte pas « countersLimit »".to_owned(),
                );
            }
            (false, Some(combos)) if combos.counters.is_some() => {
                return Err("« countersLimit » ne se lit que d'une synthèse qui demande « counters »".to_owned());
            }
            _ => {}
        }
        if let Some(combos) = &mut combos {
            combos.rival_plays = configuration.asks(Part::RivalPlays);
            combos.units = configuration.asks(Part::Units);
            combos.gains = configuration.asks(Part::Gains);
            combos.after = configuration.asks(Part::After);
            combos.name(
                configuration.plays.as_deref().unwrap_or_default(),
                configuration.journey_plays.as_deref().unwrap_or_default(),
                configuration.asks(Part::Journeys),
            )?;
        }
        opponents.sort_by(|one, other| one.name.cmp(&other.name));
        answers(&configuration, &deck, &opponents)?;
        let Behaviours {
            deck: studied,
            opponent,
        } = configuration.behaviours;
        let seats = CpuSeats::new([studied, opponent], search).map_err(|error| error.message)?;
        let mut variants = configuration.variants.clone();
        variants.sort_unstable();
        let games = configuration
            .seeds
            .get()
            .checked_mul(opponents.len() * variants.len())
            .filter(|&games| i64::try_from(games).is_ok())
            .ok_or("la campagne a plus de parties qu'un entier n'en compte")?;

        Ok(Campaign {
            configuration,
            seed,
            deck,
            opponents,
            variants,
            games,
            seats,
            combos,
        })
    }

    /// Le nombre de parties : `seeds` × listes × variantes.
    pub fn games(&self) -> usize {
        self.games
    }

    /// Les fils que la campagne joue : ceux qu'elle demande, ramenés au plafond.
    pub fn threads(&self, ceiling: NonZeroUsize) -> NonZeroUsize {
        threads::granted(self.configuration.threads, ceiling)
    }

    /// Joue chaque partie et rend leurs comptes ; le nombre de fils ne change pas un octet de la synthèse.
    pub fn play(&self, threads: NonZeroUsize) -> Result<Synthesis<'_>, Broken> {
        self.fold(threads, None)
    }

    /// La même, chaque partie finie ajoutée à `done`, dans l'ordre où elles finissent.
    pub fn play_counting(&self, threads: NonZeroUsize, done: &AtomicUsize) -> Result<Synthesis<'_>, Broken> {
        self.fold(threads, Some(done))
    }

    fn fold(&self, threads: NonZeroUsize, done: Option<&AtomicUsize>) -> Result<Synthesis<'_>, Broken> {
        let starts = self.games / self.variants.len();
        let tallies = threads::fold(threads, starts, Tally::default, |tally, start| {
            self.play_start(start, tally, done)
        })?;

        Ok(Synthesis::of(self, tallies, threads))
    }

    /// La partie de ce rang ([ce qu'il compte](self#le-rang)), `None` au-delà de la dernière.
    pub fn game(&self, rank: usize) -> Option<CampaignGame<'_>> {
        (rank < self.games).then(|| {
            let start = rank / self.variants.len();
            CampaignGame {
                rank,
                seed: game_seed(self.seed, start / self.opponents.len()),
                opponent: &self.opponents[start % self.opponents.len()].name,
                variant: self.variants[rank % self.variants.len()],
            }
        })
    }

    /// Rejoue seule la partie de ce rang, avec ses faits, son empreinte et, demandée, sa trace, où chaque lien réel et chaque acte sont à
    /// côté du fait qui les fonde.
    pub fn replay(&self, rank: usize, keep_trace: bool) -> Option<Result<WholeGame, Broken>> {
        let game = self.game(rank)?;
        let (origin, imposed, name) = (self.origin(&game), game.variant.imposed(), game.to_string());
        let played = if keep_trace {
            whole_game::play_linked(origin, imposed, self.seats, &name)
        } else {
            whole_game::play(origin, imposed, self.seats, false, &name, MAX_TURNS)
        };

        Some(played.map_err(|why| Broken { rank, why }))
    }

    /// Toutes les variantes d'un départ, à la suite, sur le fil qui l'a pris : [`Tally`] les compare entre elles.
    fn play_start<'a>(
        &'a self,
        start: usize,
        tally: &mut Tally<'a>,
        done: Option<&AtomicUsize>,
    ) -> Result<(), Broken> {
        let first = start * self.variants.len();
        let games = (first..first + self.variants.len()).filter_map(|rank| self.game(rank));
        let list = start % self.opponents.len();
        let opponent = &self.opponents[list];
        let mut origin = None;
        let mut played = Vec::with_capacity(self.variants.len());
        for game in games {
            let origin = origin.get_or_insert_with(|| self.origin(&game));
            let counted = self
                .count(origin, &game)
                .map_err(|why| Broken { rank: game.rank, why })?;
            played.push(counted);
            if let Some(done) = done {
                done.fetch_add(1, Relaxed);
            }
        }
        tally.take_in(&opponent.signature, list, self, played);

        Ok(())
    }

    /// Une partie et ses comptes. Ses values et ses tours ne se relèvent que demandés : ils coûtent un second observateur.
    fn count(&self, origin: &GameState, game: &CampaignGame<'_>) -> Result<Played, Interrupted> {
        let (variant, deck) = (game.variant, Player::Deck.seat());
        let (imposed, seats, name) = (variant.imposed(), self.seats, game.to_string());
        let asked = self.configuration.asks(Part::Values);
        let (count, values, turns) = if let Some(combos) = &self.combos {
            let counters = combos.counters.is_some();
            let (count, values, turns) = whole_game::play_turned(origin, imposed, seats, deck, counters, &name)?;
            (count, asked.then_some(values), Some(turns))
        } else if asked {
            let (_facts, _end, count, values) =
                whole_game::play_valued(origin, imposed, seats, deck, &name, MAX_TURNS)?;
            (count, Some(values), None)
        } else {
            let (_facts, _end, count) = whole_game::play_counted(origin, imposed, seats, deck, &name, MAX_TURNS)?;
            (count, None, None)
        };

        Ok(Played {
            rank: game.rank,
            variant,
            count,
            values,
            turns,
        })
    }

    fn origin(&self, game: &CampaignGame<'_>) -> GameState {
        let opponent = self.opponents.iter().find(|one| one.name == game.opponent);
        let opponent = opponent.expect("une partie de la campagne nomme une de ses listes");

        setup::origin(&self.deck.deck, &opponent.deck, Some(game.seed))
    }
}

/// Les listes données sont celles que la configuration demande : `opponents` est dans l'ordre des noms.
fn answers(configuration: &Configuration, deck: &Listed, opponents: &[Listed]) -> Result<(), String> {
    if deck.name != configuration.deck {
        let asked = &configuration.deck;
        return Err(format!(
            "« deck » est la liste {}, la configuration étudie {asked}",
            deck.name
        ));
    }
    if let Some(twice) = opponents.windows(2).find(|pair| pair[0].name == pair[1].name) {
        return Err(format!("« opponents » porte deux fois la liste {}", twice[0].name));
    }
    match &configuration.opponents {
        Opponents::Lists(asked) => {
            let mut asked: Vec<&str> = asked.iter().map(String::as_str).collect();
            asked.sort_unstable();
            let given: Vec<&str> = opponents.iter().map(|one| one.name.as_str()).collect();
            if asked != given {
                let (given, asked) = (given.join(", "), asked.join(", "));
                return Err(format!(
                    "« opponents » porte [{given}], la configuration demande [{asked}]"
                ));
            }
        }
        Opponents::Signature(asked) => {
            if let Some(other) = opponents.iter().find(|one| one.signature != *asked) {
                let (name, signature) = (&other.name, &other.signature);
                return Err(format!(
                    "la liste {name} est {signature}, la configuration demande {asked}"
                ));
            }
            if opponents.is_empty() {
                return Err(format!("« opponents » est vide : aucune liste {asked} à jouer"));
            }
        }
    }

    Ok(())
}
