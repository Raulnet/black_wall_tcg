//! La recherche d'un siège (cyberpunk E15) : **ce qu'elle lit** ([`input`], 1.1) et **les mondes qu'elle en tire**
//! ([`world`], 2.1). Rien ne cherche encore (2.2). Le document est
//! `src/Plugin/CyberpunkTCG/document/engine/README.md#ce-que-la-recherche-lit`.
//!
//! <a id="la-frontiere"></a>
//! **Une [`SearchInput`] est tout ce que la recherche reçoit d'une partie** (ADR 0896). Elle se bâtit d'une vue de siège
//! ([`crate::view::Reading`]) et des deux listes. Rien de ce module ne prend un état complet en argument : le
//! [`crate::state::GameState`] d'un [`World`] est imaginé, jamais celui de la partie.

pub mod input;
pub mod world;

pub use input::{HiddenPlace, KnownCard, SearchInput, Unseen, UnseenCard, UnseenPool};
pub use world::{World, Worlds};
