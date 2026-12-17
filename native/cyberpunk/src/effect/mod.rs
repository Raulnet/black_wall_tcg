//! Les effets, portés depuis `src/Plugin/CyberpunkTCG/Game/Effect/` — à la fiche 3.3, la seule chose que la boucle de
//! l'arbitre fait des effets après CHAQUE pas : [`lasting::kept`] (`Effect\Lasting::kept()`). Le socle des effets
//! (leur file, leur résolution) est la fiche 3.18, leurs durées la 3.25.

pub mod lasting;
