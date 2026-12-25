//! Le registre des moteurs, rendus par le slug de leur jeu — l'équivalent du service PHP qui résout un fournisseur par
//! `supports(Game)`.

use std::collections::BTreeMap;
use std::fmt;

use crate::engine::GameEngine;

/// Les moteurs enregistrés. `Box<dyn GameEngine>` est « un objet qui implémente l'interface `GameEngine` », sans que
/// le registre sache lequel ; le `BTreeMap` (un tableau associatif trié) rend les slugs dans un ordre stable.
#[derive(Default)]
pub struct Registry {
    engines: BTreeMap<String, Box<dyn GameEngine>>,
}

/// Deux moteurs pour un même slug : l'enregistrement est refusé, jamais remplacé en silence.
#[derive(Debug, Clone, PartialEq)]
pub struct DuplicateSlug(pub String);

impl fmt::Display for DuplicateSlug {
    fn fmt(&self, f: &mut fmt::Formatter<'_>) -> fmt::Result {
        write!(f, "un moteur est déjà enregistré pour le jeu « {} »", self.0)
    }
}

impl std::error::Error for DuplicateSlug {}

impl Registry {
    pub fn new() -> Self {
        Self::default()
    }

    /// Enregistre un moteur sous son slug. `&mut self` : la méthode modifie le registre, ce que Rust exige d'écrire.
    pub fn register(&mut self, engine: Box<dyn GameEngine>) -> Result<(), DuplicateSlug> {
        let slug = engine.slug().to_owned();
        if self.engines.contains_key(&slug) {
            return Err(DuplicateSlug(slug));
        }
        self.engines.insert(slug, engine);

        Ok(())
    }

    /// Le moteur d'un jeu. `Option` est le `?GameEngine` de PHP : `None` dit « ce jeu n'a pas de moteur », une réponse
    /// et non une erreur, distincte d'un refus du moteur.
    pub fn engine(&self, slug: &str) -> Option<&dyn GameEngine> {
        self.engines.get(slug).map(|engine| engine.as_ref())
    }

    /// Les moteurs enregistrés, dans l'ordre de leurs slugs.
    pub fn engines(&self) -> impl Iterator<Item = &dyn GameEngine> {
        self.engines.values().map(|engine| engine.as_ref())
    }

    /// Les slugs enregistrés, triés.
    pub fn slugs(&self) -> Vec<&str> {
        self.engines.keys().map(String::as_str).collect()
    }
}

#[cfg(test)]
mod tests {
    use super::*;
    use crate::engine::{EngineRequest, Outcome};

    struct Named(&'static str);

    impl GameEngine for Named {
        fn slug(&self) -> &str {
            self.0
        }

        fn content(&self) -> &str {
            "1.0"
        }

        fn handle(&self, _request: &EngineRequest) -> Outcome {
            Outcome::NotMigrated { message: String::new() }
        }
    }

    #[test]
    fn un_moteur_enregistre_se_rend_par_son_slug() {
        let mut registry = Registry::new();
        registry.register(Box::new(Named("b_game"))).unwrap();
        registry.register(Box::new(Named("a_game"))).unwrap();

        assert_eq!(registry.slugs(), vec!["a_game", "b_game"]);
        assert_eq!(registry.engine("a_game").map(|e| e.slug()), Some("a_game"));
        assert!(registry.engine("unknown").is_none());
    }

    #[test]
    fn un_second_moteur_pour_le_meme_slug_est_refuse() {
        let mut registry = Registry::new();
        registry.register(Box::new(Named("a_game"))).unwrap();

        assert_eq!(
            registry.register(Box::new(Named("a_game"))),
            Err(DuplicateSlug("a_game".to_owned()))
        );
    }
}
