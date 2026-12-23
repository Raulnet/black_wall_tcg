//! Les moteurs du workspace, enregistrés une fois pour ses deux exécutables : `engine`, le service HTTP, et `bench`, le
//! banc de vitesse.
//!
//! C'est la seule place du workspace qui nomme un jeu — l'équivalent de `config/services.yaml`. Un second jeu
//! s'ajoute ici par une ligne `registry.register(…)`, sans toucher au core : il est alors servi et mesurable.

use engine_core::{DuplicateSlug, Registry};
use engine_cyberpunk::CyberpunkEngine;

/// Le registre de tous les moteurs.
pub fn registry() -> Result<Registry, DuplicateSlug> {
    let mut registry = Registry::new();
    registry.register(Box::new(CyberpunkEngine))?;

    Ok(registry)
}
