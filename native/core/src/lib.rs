//! Le core du moteur natif (cyberpunk E11/1.1, ADR 0818).
//!
//! Trois morceaux, l'équivalent de ce que `src/Core` porte pour les contrats optionnels PHP :
//!
//! - [`GameEngine`] — le contrat qu'un moteur de jeu implémente (un *trait* Rust = une `interface` PHP) ;
//! - [`Registry`] — les moteurs enregistrés, rendus par le slug de leur jeu ;
//! - [`Service`] et [`route`] — le serveur HTTP, qui adresse une requête `/{slug}/…` au moteur de ce jeu.
//!
//! Le core ne nomme aucun jeu. Il distingue trois issues et ne les confond jamais :
//! « ce jeu n'a pas de moteur » (404 `no_engine`), « ce moteur a refusé » (422 `refusal`), « ce moteur a répondu »
//! (200). Le service ne garde aucun état entre deux requêtes : l'état d'une partie voyage dans la requête.
//!
//! Le contrat des routes de jeu (ce que PHP envoie, ce que le moteur rend) est la fiche 1.5 ; ce crate n'en porte que
//! la forme d'acheminement.

mod engine;
mod http;
mod registry;

pub use engine::{EngineRequest, GameEngine, Refusal};
pub use http::{Reply, Service, route};
pub use registry::{DuplicateSlug, Registry};
