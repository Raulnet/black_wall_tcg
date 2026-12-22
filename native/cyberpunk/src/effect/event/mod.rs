//! Les événements entendus — `Game\Effect\Event\` du PHP (cyberpunk E8/2.18, fiche E11/3.29) : une occurrence de ce
//! que le moteur fait ([`Occurrence`]), une pièce telle qu'elle ÉTAIT ([`Seen`]), qui entend ([`Listener`] et
//! [`Hearing`]), si le déclencheur écrit en mots est rencontré ([`EventMatch`]) et ce que les déclencheurs créés
//! attendent ([`Awaited`]).
//!
//! Le moteur PHP fait foi : chaque lecture est reproduite telle qu'elle, messages compris. Ce que ce module ne lit
//! pas rend « non porté » en nommant la fiche qui le portera : les lecteurs persistants de power (3.25). Les
//! lectures syntaxiques que `Hearing` et `Awaited` font dans `EventCondition` (`lookedBack()`, `since()`) sont
//! portées avec eux — sans elles l'audition ne peut pas être servie ; l'évaluation d'une condition est la fiche
//! 3.19 ([`condition`](crate::effect::condition)), qui lit les marques que ce module écrit.

pub mod awaited;
pub mod hearing;
pub mod listener;
pub mod matching;
pub mod occurrence;
pub mod seen;
pub mod triggered;

pub use hearing::Hearing;
pub use listener::Listener;
pub use matching::EventMatch;
pub use occurrence::{EventDie, Occurrence, VERBS};
pub use seen::Seen;
