//! Les effets persistants (fiche 3.25), portés depuis `src/Plugin/CyberpunkTCG/Game/Effect/Persistent/` et
//! `Game/Effect/ProgramCost.php` : ce qui se RELIT à chaque lecture de l'état, jamais stocké (10.22) — le lecteur
//! [`reader`](reader) (`Persistents::active()`, `Standing::holds()`), la power persistante
//! [`power`](power) (`PersistentPower::modifiers()`, lue par `Card\CurrentPower`), les gestes du tour
//! [`gestures`](gestures) (`Gestures` : combat gagné, blocage interdit, appel gratuit, coût changé, marques),
//! le coût d'une carte de la main [`cost`](cost) (`ProgramCost::of()`) et le vol réduit
//! [`steals`](steals) (`StealsFewer::of()`). Une règle qui juge plusieurs actions sur le même état pose une
//! [`Question`] : la lecture y est faite une fois (E13/2.6).
//!
//! **D'où vient ce qui est exécuté.** Une ligne persistante ne s'applique que si le registre la dit exécutée
//! (ADR 0692) : le verdict BRUT de chaque ligne est lu dans l'export suivi [`crate::cards::coverage`], écrit par le
//! moteur PHP — `Handlers::persistentUnread()` y a déjà jugé chaque forme (coût changé par `ProgramCost::unread()`,
//! instruction par `PersistentForms::unread()`, condition par un gestionnaire), si bien qu'une ligne au verdict
//! `executed` ne porte que des formes lues, et les censures de formes que le PHP fait avant toute partie ne sont
//! pas reportées ici. En retour, le lecteur ne sert QUE les formes que le recensement suivi épingle
//! ([`reader`], review 3.25) : une forme qu'aucune carte du corpus n'imprime et qu'aucun cas ne prouve rend
//! « non porté » (garde défensive), jamais le silence.
//!
//! **Ce qui reste « non porté ».** Le combat retenu sur la
//! marque d'une défaite (`Attack::fought()`, branche des marques) est lu depuis la fiche 3.26 — [`power::fought`]
//! appelle le port unique [`crate::state::Attack::fought`]. Les permissions d'attaque (`AttackPermits`) sont
//! lues depuis la fiche 3.27 par [`crate::turn::restrictions`], qui sert les lignes persistantes par ce
//! même lecteur.

mod cost;
mod gestures;
mod power;
mod question;
mod reader;
mod steals;

pub use cost::{gigs_by, matches, of as program_cost};
pub use gestures::{call_cost, next_program, play_cost, played, unblockable, wins_fight};
pub use power::{fought, modifiers};
pub use question::Question;
pub use reader::{
    Active, active, given, has_keyword, inherits_unexecuted, lasting_node, soloed, standing_holds, use_cost,
};
pub(crate) use reader::{PersistentLine, prepared, self_form};
pub use steals::of as steals_fewer;
