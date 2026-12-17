//! Le moteur Rust de Cyberpunk TCG (cyberpunk E11). Il implémente le trait [`GameEngine`] du core et ne dépend que de
//! lui (ADR 0818, ADR 0064).
//!
//! Une seule règle est portée, comme fonction pure que rien n'appelle encore : le paiement ([`pay`], fiche 2.4). Le
//! moteur PHP (`src/Plugin/CyberpunkTCG/Game/`) fait foi. Les quatre routes de
//! jeu du contrat HTTP (fiche 1.5) lisent leur corps entièrement ([`routes`]) puis répondent `501 not_migrated` —
//! une réponse nommée du moteur, distincte d'une erreur et d'un refus de règle — jusqu'aux fiches 4.1 et 4.2.

pub mod cards;
pub mod chance;
pub mod fact;
pub mod invariants;
pub mod pay;
mod php_array;
pub mod request;
pub mod routes;
pub mod state;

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
