//! Les effets persistants (fiche 3.25), portés depuis `Game/Effect/Persistent/` du moteur PHP retiré et
//! `Game/Effect/ProgramCost.php` : ce qui se RELIT à chaque lecture de l'état, jamais stocké (10.22) — le lecteur
//! [`reader`](reader) (`Persistents::active()`, `Standing::holds()`), la power persistante
//! [`power`](power) (`PersistentPower::modifiers()`, lue par `Card\CurrentPower`), les gestes du tour
//! [`gestures`](gestures) (`Gestures` : combat gagné, blocage interdit, appel gratuit, coût changé, marques),
//! le coût d'une carte de la main [`cost`](cost) (`ProgramCost::of()`) et le vol réduit
//! [`steals`](steals) (`StealsFewer::of()`). Une règle qui juge plusieurs actions sur le même état pose une
//! [`Question`] : la lecture y est faite une fois (E13/2.6).
//!
//! **D'où vient ce qui est exécuté.** Une ligne persistante ne s'applique que si son verdict la dit exécutée
//! (ADR 0692), lu dans [`crate::cards::coverage`]. Ce verdict est calculé par le Rust ([`crate::coverage`]) de ce que
//! ces modules déclarent lire : [`unread`] pour une instruction, [`cost_unread`] pour un coût changé, un gestionnaire
//! pour une condition. Une forme non lue est donc jugée avant toute partie. En retour, le lecteur ne sert QUE les
//! formes que le recensement suivi épingle ([`reader`], review 3.25) : une ligne exécutée dont aucun cas ne prouve la
//! forme fait rougir ce recensement, et rend `unserved_form` en partie, jamais le silence.
//!
//! Le combat retenu sur la
//! marque d'une défaite (`Attack::fought()`, branche des marques) est lu depuis la fiche 3.26 — [`power::fought`]
//! appelle le port unique [`crate::state::Attack::fought`]. Les permissions d'attaque (`AttackPermits`) sont
//! lues depuis la fiche 3.27 par [`crate::turn::restrictions`], qui sert les lignes persistantes par ce
//! même lecteur.

mod cost;
mod forms;
mod gestures;
mod power;
mod question;
mod reader;
mod steals;

pub use cost::{cost_unread, gigs_by, matches, of as program_cost};
pub use forms::unread;
pub use gestures::{call_cost, next_program, play_cost, played, unblockable, wins_fight};
pub(crate) use power::modifiers_during;
pub use power::{Modifier, fought, modifiers};
pub use question::Question;
pub use reader::{
    Active, active, given, has_keyword, inherits_unexecuted, lasting_node, soloed, standing_holds, use_cost,
};
pub(crate) use reader::{PersistentLine, characteristics, prepared, self_form, use_more};
pub(crate) use steals::by as steals_fewer_by;
pub use steals::of as steals_fewer;
