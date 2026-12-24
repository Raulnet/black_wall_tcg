//! La mise en place (7.4 → 7.9, puis 8.2.1), portée depuis `src/Plugin/CyberpunkTCG/Game/Setup/` — règle par règle,
//! une fiche E11/3.x à la fois.
//!
//! | Rust | PHP | Fiche |
//! |---|---|---|
//! | [`SetupStep`] | `Setup\SetupStep` : les cinq pas imposés, leur nom, leurs règles | 3.1 (les cinq déclarés) |
//! | [`next`] | `SetupSteps::next()` : QUEL pas l'état appelle, puis ce pas pris | 3.1 : `roll_for_chooser` ; 3.2 : les quatre autres |
//! | [`consequence`] | `SetupAnswers::consequence()` : ce qu'une réponse acceptée fait à l'état | 3.1 : `go_first`, `go_second` ; 3.2 : `keep_hand`, `use_mulligan` |
//! | [`declared_draws`] | `Declared\Declaration::fromArray()`, `DeclaredTops` et `DeclaredSetupDraws` : la déclaration d'une partie sans graine, rang par rang | 3.1 : `rolls` ; 3.2 : `decks`, `legends`, `mulligans` |
//! | [`declared_answer`] | `Declared\DeclaredAnswers::at()` : la réponse déclarée d'un siège à un rang | E12/2.2 |
//! | [`origin`] | `Setup\GameOrigin::of()` : l'état d'avant la mise en place, de deux decks et d'une graine, ou d'aucune | 4.2, E12/2.1 |
//! | [`PileOrder`] | `Declared\PileOrder` : un ordre déclaré qui reconnaît sa pile par ses cartes | 3.2 |
//!
//! **La mise en place est portée entière à la fiche 3.2** : de l'origine à `begin_first_turn` (8.2.1), dernier pas de
//! `Game/Setup/`, qui fixe le tour 1 sans rien faire de sa Start Phase. La suite (`Turn\StartPhaseSteps`) est la
//! fiche 3.3 : l'arbitre la nomme « non portée » dès que le tour a commencé.
//!
//! <a id="le-patron"></a>
//! **Le patron d'une règle portée** : le CHOIX du pas (ou de la conséquence) est porté entier, et chaque branche dont
//! le corps n'est pas encore écrit rend [`NotPorted`] en nommant ce qui manque. Un état qui y mène reçoit `501` de la
//! route ; un état dont la branche est écrite reçoit `200`, écrit à l'octet comme le PHP. Rien n'est deviné : une
//! branche est écrite, ou elle le dit.

mod answers;
mod declaration;
mod origin;
mod steps;

pub use answers::consequence;
pub use declaration::{PileOrder, check_declaration, declared_answer, declared_draws, declared_gig_rolls};
pub use origin::origin;
pub use steps::{SetupStep, next};

pub use crate::referee::NotPorted;
