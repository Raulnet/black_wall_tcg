//! Le moteur Rust de Cyberpunk TCG (cyberpunk E11). Il implémente le trait [`GameEngine`] du core et ne dépend que de
//! lui (ADR 0818, ADR 0064).
//!
//! Le moteur PHP (`src/Plugin/CyberpunkTCG/Game/`) fait foi ; ses règles sont portées une fiche E11/3.x à la fois,
//! dans l'ordre d'une partie (ADR 0817). L'arbitre ([`referee`]) sert chaque pas, offre et réponse, et une partie
//! entière se joue ici de ses deux listes ([`deck`]) à son résultat ([`whole_game`], fiche 4.2). Les routes `advance`,
//! `answer`, `legal-actions` et `play` du contrat HTTP (fiche 1.5) lisent leur corps entièrement
//! ([`routes`]) et répondent `200` ou `422` ; `501 not_migrated` — une réponse nommée, distincte d'une erreur et d'un
//! refus de règle — reste aux gardes de la fiche 4.1 et aux routes qu'E12 ajoute, écrites et pas encore servies ; le
//! sont déjà `origin` (fiche E12/2.1), `decide` (fiche E12/2.2), `view`, ce qu'un siège voit d'un état ([`view`],
//! fiche E12/2.4), et `step`, ce qu'un rang a fait ([`step`], fiche E12/2.7).

pub mod cards;
pub mod chance;
pub mod coverage;
pub mod deck;
pub mod effect;
pub mod fact;
pub mod invariants;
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
pub mod setup;
pub mod state;
pub mod step;
pub mod turn;
pub mod view;
pub mod whole_game;

use std::path::Path;

use engine_core::bench::ReferenceGames;
use engine_core::{EngineRequest, GameEngine, Outcome};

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
        routes::handle(request)
    }

    fn reference_games(&self, plugins: &Path) -> Option<ReferenceGames> {
        Some(reference::boxed(plugins))
    }
}

#[cfg(test)]
mod tests {
    use engine_core::GameRoute;
    use serde_json::Map;

    use super::*;

    #[test]
    fn le_moteur_sert_cyberpunk_et_lit_le_corps_avant_de_repondre() {
        let request = EngineRequest {
            route: GameRoute::Advance,
            body: Map::new(),
        };

        assert_eq!(CyberpunkEngine.slug(), "cyberpunk_tcg");
        assert_eq!(CyberpunkEngine.content(), "1.0");
        // Un corps vide n'est pas « non migré » : il est d'abord refusé, la route ne l'ayant pas lu.
        assert!(matches!(CyberpunkEngine.handle(&request), Outcome::BadRequest { .. }));
    }
}
