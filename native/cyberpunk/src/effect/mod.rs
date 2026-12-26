//! Les effets, portés depuis `Game/Effect/` du moteur PHP retiré et `Game/State/Effect/` — le socle de la fiche
//! 3.18 : une capacité lue dans le CardAst ([`ability`]), les places des instructions ([`paths`]), l'instruction
//! demandée ([`asked`]), la file des effets en attente ([`queue`]), l'exécuteur ([`executor`]), les offres
//! ([`offer`]) et les réponses ([`answers`]) des demandes `order_effects` et `optional_effect`, les pas imposés
//! ([`step`]) et le moteur qui les ordonne avant la phase ([`engine`]).
//!
//! Après CHAQUE pas, l'arbitre passe [`lasting::kept`] (`Effect\Lasting::kept()`). Les cibles et les comptes vivent
//! dans [`targets`] et [`counting`], les verbes dans les modules `*_verbs`, [`verbs`] et [`gigs`], les restrictions
//! dans [`crate::turn::restrictions`], pour ce qu'un effet à durée écrit comme pour une ligne persistante, les effets
//! persistants dans [`persistent`], les remplacements dans [`replacement`]. L'activation est servie par
//! [`engine::activate`], jugée par `turn::activate_rules`.

pub mod ability;
pub mod answers;
pub mod asked;
pub(crate) mod attack_bonus;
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
pub(crate) mod thief;
pub mod verbs;
pub mod zone_verbs;

pub use step::EffectStep;
