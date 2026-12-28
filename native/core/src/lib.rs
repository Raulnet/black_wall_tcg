//! Le core du moteur natif (cyberpunk E11/1.1, ADR 0818).
//!
//! Sept morceaux, l'équivalent de ce que `src/Core` porte pour les contrats optionnels PHP :
//!
//! - [`GameEngine`] — le contrat qu'un moteur de jeu implémente (un *trait* Rust = une `interface` PHP) ;
//! - [`Registry`] — les moteurs enregistrés, rendus par le slug de leur jeu ;
//! - [`Service`] et [`route`] — le serveur HTTP, qui adresse une requête `/{slug}/…` au moteur de ce jeu ;
//! - [`bench`] — le banc de vitesse, qui joue les parties de référence d'un moteur sans HTTP (ADR 0892) ;
//! - [`threads`] — les fils sur lesquels le service et le banc font travailler un moteur ;
//! - [`config`] — les réglages de la machine, `native_config.json` : le plafond de fils, et les clefs de chaque jeu ;
//! - [`memory`] — la mémoire du processus au plus haut pendant un travail.
//!
//! Le core ne nomme aucun jeu. Il distingue quatre formes de réponse et ne les confond jamais : une erreur
//! (`error` — requête illisible, jeu sans moteur, état refusé…), un refus de règle (422 `refusal`), une route pas
//! encore migrée (501 `not_migrated`), une réponse (200 `result`). Le service ne garde aucun état entre deux
//! requêtes : l'état d'une partie voyage dans la requête.
//!
//! Le contrat HTTP (fiche 1.5, `native/core/CONTRACT.md`) : ce crate en porte la FORME — les routes de jeu,
//! l'enveloppe, les statuts, les codes d'erreur, la version [`CONTRACT`] ; le CONTENU de chaque route (ce qu'un moteur
//! lit et rend) appartient au crate du jeu et reste opaque ici.

pub mod bench;
pub mod config;
mod contract;
mod engine;
mod http;
pub mod memory;
mod registry;
pub mod threads;

pub use contract::{CONTRACT, GameRoute, accepts};
pub use engine::{EngineRequest, GameEngine, Outcome, Progress, RawJson, Refusal, Tell};
pub use http::{Machine, Reply, Service, route};
pub use registry::{DuplicateSlug, Registry};
