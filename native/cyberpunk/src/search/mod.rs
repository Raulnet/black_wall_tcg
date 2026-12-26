//! La recherche d'un siège (cyberpunk E15) : **ce qu'elle lit** ([`input`], 1.1), **les mondes qu'elle en tire** ([`world`],
//! 2.1), et **comment elle décide** ([`mcts`], 2.2), par un arbre ([`tree`]) dont chaque action a une clef valable dans tous
//! les mondes ([`key`]). Aucun comportement ne l'appelle encore (3.1). Le document est
//! `src/Plugin/CyberpunkTCG/document/engine/README.md#ce-que-la-recherche-lit`.
//!
//! <a id="la-frontiere"></a>
//! **Une [`SearchInput`] est tout ce que la recherche reçoit d'une partie** (ADR 0896). Elle se bâtit d'une vue de siège
//! ([`crate::view::Reading`]) et des deux listes. Rien de ce module ne prend un état complet en argument : le
//! [`crate::state::GameState`] d'un [`World`] est imaginé, jamais celui de la partie.

pub mod input;
mod key;
pub mod mcts;
mod tree;
pub mod world;

pub use input::{HiddenPlace, KnownCard, SearchInput, Unseen, UnseenCard, UnseenPool};
pub use mcts::{Decision, EXPLORATION, SearchSettings, Tried, decide};
pub use tree::Count;
pub use world::{World, Worlds};
