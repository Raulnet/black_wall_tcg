//! Le contrat qu'un moteur de jeu implémente.

use serde_json::Value;

/// Ce que le core remet à un moteur : la méthode HTTP, le chemin qui suit le slug du jeu, le corps JSON.
///
/// Pour `POST /cyberpunk_tcg/advance` le moteur de `cyberpunk_tcg` reçoit `method = "POST"`, `route = "advance"`.
/// Un corps vide arrive en `Value::Null`. `#[derive(...)]` demande au compilateur d'écrire lui-même la copie
/// (`Clone`), la comparaison (`PartialEq`) et l'affichage de débogage (`Debug`) de la structure.
#[derive(Debug, Clone, PartialEq)]
pub struct EngineRequest {
    pub method: String,
    pub route: String,
    pub body: Value,
}

/// Un refus rendu par un moteur. Le core n'en porte que la forme : le code et le message appartiennent au jeu et lui
/// restent opaques, comme `session_decisions.kind` côté PHP.
#[derive(Debug, Clone, PartialEq)]
pub struct Refusal {
    pub code: String,
    pub message: String,
}

/// Le moteur d'un jeu — un *trait*, c'est-à-dire une `interface` PHP.
///
/// `Send + Sync` disent au compilateur qu'un moteur peut être partagé entre fils d'exécution : le serveur ne le fait
/// pas aujourd'hui (une requête à la fois), mais un moteur qui ne le permettrait pas serait refusé à la compilation
/// le jour où il le fera, plutôt que de planter.
pub trait GameEngine: Send + Sync {
    /// Le slug du jeu servi, celui de la table `game` (`cyberpunk_tcg`).
    fn slug(&self) -> &str;

    /// Traite une requête. Rust n'a pas d'exception : une fonction qui peut échouer rend un `Result`, soit
    /// `Ok(réponse)`, soit `Err(refus)`, et l'appelant est obligé de lire les deux cas — un refus ne peut pas passer
    /// pour une réponse.
    fn handle(&self, request: &EngineRequest) -> Result<Value, Refusal>;
}
