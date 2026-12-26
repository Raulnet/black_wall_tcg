//! La recherche d'un siège (cyberpunk E15). Aujourd'hui, **ce qu'elle lit** et rien de plus : ni tirage (2.1), ni
//! recherche (2.2). Le document est `src/Plugin/CyberpunkTCG/document/engine/README.md#ce-que-la-recherche-lit`.
//!
//! <a id="la-frontiere"></a>
//! **Une [`SearchInput`] est tout ce que la recherche reçoit d'une partie** (ADR 0896). Elle se bâtit d'une vue de siège
//! ([`crate::view::Reading`]) et des deux listes ; aucun [`crate::state::GameState`] n'en sort. Rien de ce module ne
//! prend un état complet en argument : ce qui cherche en imagine un, il ne reçoit jamais celui de la partie.

pub mod input;

pub use input::{HiddenPlace, SearchInput, Unseen, UnseenCard, UnseenPool};
