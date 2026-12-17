//! Le moteur Rust de Cyberpunk TCG (cyberpunk E11). Il implémente le trait [`GameEngine`] du core et ne dépend que de
//! lui (ADR 0818, ADR 0064).
//!
//! Aucune règle n'est encore portée : le moteur PHP (`src/Plugin/CyberpunkTCG/Game/`) fait foi, et chaque route de
//! jeu arrive avec sa fiche (contrat HTTP 1.5, actions en V3). Jusque-là toute requête reçoit un refus nommé
//! `not_migrated` — une réponse du moteur, distincte de « ce jeu n'a pas de moteur » que rend le core.

pub mod cards;
pub mod chance;
pub mod state;

use engine_core::{EngineRequest, GameEngine, Refusal};
use serde_json::Value;

/// Le slug du jeu, celui de la table `game`.
pub const SLUG: &str = "cyberpunk_tcg";

/// Le moteur de Cyberpunk TCG. Une structure sans champ : le service ne garde aucun état entre deux requêtes.
pub struct CyberpunkEngine;

impl GameEngine for CyberpunkEngine {
    fn slug(&self) -> &str {
        SLUG
    }

    fn handle(&self, request: &EngineRequest) -> Result<Value, Refusal> {
        Err(Refusal {
            code: "not_migrated".to_owned(),
            message: format!(
                "la route {} /{} de Cyberpunk TCG n'est pas encore migrée en Rust",
                request.method, request.route
            ),
        })
    }
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn le_moteur_sert_cyberpunk_et_ne_porte_encore_aucune_route() {
        let request = EngineRequest {
            method: "POST".to_owned(),
            route: "advance".to_owned(),
            body: Value::Null,
        };

        assert_eq!(CyberpunkEngine.slug(), "cyberpunk_tcg");
        assert_eq!(CyberpunkEngine.handle(&request).unwrap_err().code, "not_migrated");
    }
}
