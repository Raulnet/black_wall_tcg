//! Le moteur Rust de Cyberpunk TCG (cyberpunk E11). Il implémente le trait [`GameEngine`] du core et ne dépend que de
//! lui (ADR 0818, ADR 0064).
//!
//! Le moteur PHP (`src/Plugin/CyberpunkTCG/Game/`) fait foi ; ses règles sont portées une fiche E11/3.x à la fois,
//! dans l'ordre d'une partie (ADR 0817). Portés : le paiement ([`pay`], fiche 2.4, une fonction pure que rien
//! n'appelle encore), la mise en place entière ([`setup`], fiches 3.1 et 3.2) et le début du tour ([`turn`], fiche
//! 3.3 : la Start Phase sans ses effets, `begin_overtime`, `begin_turn`), que l'arbitre ([`referee`]) sert. Les quatre routes du contrat HTTP (fiche 1.5) lisent leur
//! corps entièrement ([`routes`]), répondent `200` pour un état dont la règle est portée, et `501 not_migrated` — une
//! réponse nommée, distincte d'une erreur et d'un refus de règle — pour tout autre.

pub mod cards;
pub mod chance;
pub mod effect;
pub mod fact;
pub mod invariants;
pub mod pay;
mod php_array;
pub mod policy;
pub mod referee;
pub mod request;
pub mod routes;
pub mod setup;
pub mod state;
pub mod turn;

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
