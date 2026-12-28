//! Les moteurs du workspace, enregistrés une fois pour ses deux exécutables : `engine`, le service HTTP, et `bench`, le
//! banc de vitesse.
//!
//! C'est la seule place du workspace qui nomme un jeu — l'équivalent de `config/services.yaml`. Un second jeu
//! s'ajoute ici par une ligne `registry.register(…)`, sans toucher au core : il est alors servi et mesurable.
//!
//! C'est aussi la seule qui nomme leur allocateur (ADR 0893) : un moteur ne le choisit pas, l'exécutable le choisit.

use engine_core::{DuplicateSlug, Registry};
use engine_cyberpunk::CyberpunkEngine;

/// L'allocateur de tout exécutable qui lie cette bibliothèque : `engine`, `bench`, et le profil d'une partie sauf quand il
/// compte les allocations (`profile-alloc`), où il pose le sien.
#[cfg(not(feature = "profile-alloc"))]
#[global_allocator]
static GLOBAL: mimalloc::MiMalloc = mimalloc::MiMalloc;

/// Son nom, `None` quand cette bibliothèque laisse sa place. Un exécutable qui le lit lie cette bibliothèque, donc reçoit
/// l'allocateur : une dépendance déclarée et jamais nommée dans le code n'est pas liée, et garde celui du système.
pub const ALLOCATOR: Option<&str> = if cfg!(feature = "profile-alloc") {
    None
} else {
    Some("mimalloc")
};

/// Rend au système la mémoire que mimalloc garde libre pour s'en resservir : ce qu'une grosse campagne lui a fait prendre y
/// resterait jusqu'au milieu de la suivante. Le service le donne au core (`engine_core::memory::given_back_by`), qui
/// l'appelle avant chaque campagne et jamais pendant.
pub fn give_back() {
    #[cfg(not(feature = "profile-alloc"))]
    {
        // Déclarée ici : `libmimalloc-sys` ne la publie que sous une option qui ajoute une dépendance.
        unsafe extern "C" {
            fn mi_collect(force: bool);
        }
        // SAFETY : `mi_collect` ne prend aucun pointeur, s'appelle de n'importe quel fil et ne touche à aucun bloc alloué.
        unsafe { mi_collect(true) };
    }
}

/// Le registre de tous les moteurs.
pub fn registry() -> Result<Registry, DuplicateSlug> {
    let mut registry = Registry::new();
    registry.register(Box::new(CyberpunkEngine))?;

    Ok(registry)
}
