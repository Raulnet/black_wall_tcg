//! Les effets, portés depuis `src/Plugin/CyberpunkTCG/Game/Effect/` et `Game/State/Effect/` — le socle de la fiche
//! 3.18 : une capacité lue dans le CardAst ([`ability`]), les places des instructions ([`paths`]), l'instruction
//! demandée ([`asked`]), la file des effets en attente ([`queue`]), l'exécuteur ([`executor`]), les offres
//! ([`offer`]) et les réponses ([`answers`]) des demandes `order_effects` et `optional_effect`, les pas imposés
//! ([`step`]) et le moteur qui les ordonne avant la phase ([`engine`]).
//!
//! À la fiche 3.3, la seule chose que la boucle de l'arbitre faisait des effets après CHAQUE pas était
//! [`lasting::kept`] (`Effect\Lasting::kept()`). Ce que le socle ne portait à sa livraison rendait « non porté »
//! en nommant la fiche qui le porterait : les cibles et les comptes (3.20) et les verbes (3.21, 3.22 le terrain,
//! 3.23, 3.24), tous servis depuis, et les restrictions (3.27), lues depuis par [`crate::turn::restrictions`]
//! pour ce qu'un effet à durée écrit comme pour une ligne persistante. Les effets
//! persistants (3.25) sont portés par [`persistent`], les remplacements servis depuis la 3.26. L'activation
//! (3.28) est servie par [`engine::activate`], jugée par `turn::activate_rules`.

pub mod ability;
pub mod answers;
pub mod asked;
pub mod choice_verbs;
pub mod condition;
pub mod counting;
pub mod delayed;
pub mod designated;
pub mod engine;
pub mod event;
pub mod executor;
pub mod forms;
pub mod gig_moves;
pub mod gig_values;
pub mod gigs;
pub mod handlers;
pub mod lasting;
pub mod offer;
pub mod paths;
pub mod persistent;
pub mod queue;
pub mod replacement;
pub mod sights;
pub mod step;
pub mod target_rules;
pub mod targets;
pub mod verbs;
pub mod zone_verbs;

pub use step::EffectStep;
