//! La mise en place (7.4 → 7.9, puis 8.2.1), portée depuis `src/Plugin/CyberpunkTCG/Game/Setup/` — règle par règle,
//! une fiche E11/3.x à la fois.
//!
//! | Rust | PHP | Fiche |
//! |---|---|---|
//! | [`SetupStep`] | `Setup\SetupStep` : les cinq pas imposés, leur nom, leurs règles | 3.1 (les cinq déclarés) |
//! | [`next`] | `SetupSteps::next()` : QUEL pas l'état appelle, puis ce pas pris | 3.1 : `roll_for_chooser` pris, les quatre autres nommés « non porté » |
//! | [`consequence`] | `SetupAnswers::consequence()` : ce qu'une réponse acceptée fait à l'état | 3.1 : `go_first`, `go_second` |
//! | [`declared_draws`] | `Declared\Declaration::fromArray()` et `DeclaredSetupDraws` : les jets de d20 d'une partie déclarée, rang par rang | 3.1 : `rolls` |
//!
//! <a id="le-patron"></a>
//! **Le patron d'une règle portée** : le CHOIX du pas (ou de la conséquence) est porté entier, et chaque branche dont
//! le corps n'est pas encore écrit rend [`NotPorted`] en nommant ce qui manque. Un état qui y mène reçoit `501` de la
//! route ; un état dont la branche est écrite reçoit `200`, écrit à l'octet comme le PHP. Rien n'est deviné : une
//! branche est écrite, ou elle le dit.

mod answers;
mod declaration;
mod steps;

pub use answers::consequence;
pub use declaration::declared_draws;
pub use steps::{SetupStep, next};

pub use crate::referee::NotPorted;
