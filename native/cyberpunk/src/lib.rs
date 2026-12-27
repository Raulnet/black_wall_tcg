//! Le moteur Rust de Cyberpunk TCG (cyberpunk E11). Il implémente le trait [`GameEngine`] du core et ne dépend que de
//! lui (ADR 0818, ADR 0064).
//!
//! **C'est la seule référence des règles** (E12/5.3) : le rapport suivi `document/engine/measure.md`, les vecteurs et les
//! cas figés de `tests/` disent ce qu'il doit rendre. Il a été porté d'un moteur PHP, une fiche E11/3.x à la fois (ADR 0817),
//! puis comparé à lui à l'octet ; ce moteur est retiré. **Une classe ou un fichier PHP nommé dans ce crate (`Referee::answer()`,
//! `Paths.php:97`, `Game/Effect/`), « le PHP rend » et « le harnais de parité » le désignent** : l'origine d'une lecture, lisible
//! dans l'historique au commit `2c0654008`, jamais un fichier du dépôt.
//! L'arbitre ([`referee`]) sert chaque pas, offre et réponse, et une partie
//! entière se joue ici de ses deux listes ([`deck`]) à son résultat ([`whole_game`], fiche 4.2). Les routes `advance`,
//! `answer`, `legal-actions` et `play` du contrat HTTP (fiche 1.5) lisent leur corps entièrement
//! ([`routes`]) et répondent `200`, `422`, ou `400` avec la garde rencontrée ([`referee::Guard`], E12/3.3). E12 ajoute `origin` (fiche 2.1), `decide` (2.2), `view`, ce qu'un
//! siège voit d'un état ([`view`], 2.4), `step`, ce qu'un rang a fait ([`step`], 2.7), et `journal`, les lignes d'une
//! partie pour un siège ([`journal`], 2.8). E14 ajoute `campaign`, une campagne de simulations et sa synthèse ([`campaign`], 3.1). E15 ajoute
//! [`search`], ce que la recherche d'un siège lit d'une partie (1.1), les mondes qu'elle en tire (2.1) et comment elle décide (2.2), et
//! [`budget`], la mesure de ce que chaque budget lui coûte et lui fait gagner (4.1).

pub mod budget;
pub mod campaign;
pub mod cards;
pub mod chance;
pub mod count;
pub mod coverage;
pub mod deck;
pub mod effect;
pub mod fact;
pub mod invariants;
pub mod journal;
pub mod ordered;
pub mod pay;
mod php_array;
pub mod policy;
pub mod referee;
pub mod reference;
pub mod request;
pub mod routes;
#[cfg(test)]
mod scenarios;
pub mod search;
pub mod settings;
pub mod setup;
pub mod state;
pub mod step;
pub mod turn;
pub mod view;
pub mod whole_game;

use std::num::NonZeroUsize;
use std::path::Path;

use engine_core::bench::ReferenceGames;
use engine_core::{EngineRequest, GameEngine, Outcome, Tell};
use serde_json::{Map, Value};

/// Le slug du jeu, celui de la table `game`.
pub const SLUG: &str = "cyberpunk_tcg";

/// Le moteur de Cyberpunk TCG. Une structure sans champ : le service ne garde aucun état entre deux requêtes.
pub struct CyberpunkEngine;

impl GameEngine for CyberpunkEngine {
    fn slug(&self) -> &str {
        SLUG
    }

    fn content(&self) -> &str {
        routes::CONTENT
    }

    fn handle(&self, request: &EngineRequest) -> Outcome {
        self.handle_within(request, NonZeroUsize::MIN, &|_| {})
    }

    fn handle_within(&self, request: &EngineRequest, ceiling: NonZeroUsize, tell: &Tell<'_>) -> Outcome {
        routes::handle(request, ceiling, tell)
    }

    fn settings(&self, section: Map<String, Value>) -> Result<Map<String, Value>, String> {
        settings::read(section)
    }

    fn reference_games(&self, plugins: &Path) -> Option<ReferenceGames> {
        Some(reference::boxed(plugins))
    }
}

#[cfg(test)]
mod tests {
    use engine_core::GameRoute;

    use super::*;

    #[test]
    fn le_moteur_sert_cyberpunk_et_lit_le_corps_avant_de_repondre() {
        let request = EngineRequest {
            route: GameRoute::Advance,
            body: Map::new(),
        };

        assert_eq!(CyberpunkEngine.slug(), "cyberpunk_tcg");
        assert_eq!(CyberpunkEngine.content(), "1.12");
        // Un corps vide est refusé avant tout.
        assert!(matches!(CyberpunkEngine.handle(&request), Outcome::BadRequest { .. }));
    }
}
