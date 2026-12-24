//! Ce qu'UN rang d'une partie a fait, dans la forme que l'écran joue — la route `step` (cyberpunk E12/2.7), portée de
//! `src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkStepReplay.php`, qui fait foi. Le contrat est
//! `src/Plugin/CyberpunkTCG/document/engine/http.md#step`.
//!
//! <a id="rejouer"></a>
//! **Le pas est rejoué, jamais lu** : l'état ne garde ni les deux d20, ni les rangs des tirages, ni ce qu'une réponse a
//! payé. Le rang d'avant rejoué les redonne, et le pas n'est servi que s'il laisse EXACTEMENT l'état du rang lu ; sinon
//! il n'y a pas de pas (`None`), jamais une supposition.
//!
//! | Module | Ce qu'il rend | PHP |
//! |---|---|---|
//! | [`view`] | le pas entier, sans masque | `CyberpunkStepView` |
//! | [`moved`] | ce qui a changé d'un état à l'autre | `CyberpunkStepView`, ses lectures privées |
//! | [`powers`] | les powers d'une carte jouée, d'une attaque | `CyberpunkStepPowers` |
//! | [`mask`] | le pas tel qu'un siège le lit | `CyberpunkSeatMask::step()` |
//!
//! **Ce que la route ne rend pas** : `chosenNames` et `about.name`, des noms que `CyberpunkDesignationNames` écrit en PHP.

pub mod mask;
mod moved;
mod powers;
pub mod view;

use crate::cards::CardBook;
use crate::ordered::Ordered;
use crate::referee::{NotPorted, Referee, Unserved, concession};
use crate::state::GameState;

/// Ce qui a écrit le rang.
#[derive(Debug, Clone, PartialEq)]
pub enum By {
    /// Aucune ligne acceptée : un pas que les règles imposent.
    Imposed,
    /// La réponse d'un siège, l'action nommée par ses identités ; `decided_by` est `None` pour un humain.
    Answer {
        seat: i64,
        action: String,
        decided_by: Option<String>,
    },
    Concession {
        seat: i64,
    },
}

/// `CyberpunkStepReplay::of()`, sans l'origine ni un retour arrière, que l'appelant connaît sans ouvrir d'état.
///
/// `referee` est `None` pour une partie sans graine dont aucune déclaration ne donne les tirages : rien ne se rejoue,
/// une concession exceptée, qui ne tire pas. `viewer` est `None` pour un appelant du serveur, à qui rien n'est caché.
pub fn of(
    before: &GameState,
    after: &GameState,
    by: &By,
    referee: Option<&Referee>,
    viewer: Option<i64>,
) -> Result<Option<Ordered>, Unserved> {
    let replayed = match (by, referee) {
        (By::Concession { seat }, _) => conceded(before, after, *seat),
        (_, None) => None,
        (By::Imposed, Some(referee)) => imposed(before, after, referee)?,
        (
            By::Answer {
                seat,
                action,
                decided_by,
            },
            Some(referee),
        ) => answered(before, after, referee, (*seat, action), decided_by.as_deref())?,
    };
    let (Some(step), Some(viewer)) = (&replayed, viewer) else {
        return Ok(replayed);
    };
    let book = CardBook::shared()
        .ok_or_else(|| NotPorted::new("le pas d'un siège quand l'export suivi des cartes ne se lit pas".to_owned()))?;

    Ok(Some(mask::of(step.clone(), before, after, viewer, book)?))
}

fn imposed(before: &GameState, after: &GameState, referee: &Referee) -> Result<Option<Ordered>, Unserved> {
    let taken = referee.advance(before)?.filter(|taken| taken.state == *after);

    Ok(taken.map(|taken| view::imposed(&taken, before)))
}

/// Une réponse que la règle refuse n'a pas écrit ce rang : pas de pas.
fn answered(
    before: &GameState,
    after: &GameState,
    referee: &Referee,
    (seat, action): (i64, &str),
    decided_by: Option<&str>,
) -> Result<Option<Ordered>, Unserved> {
    let again = referee.answer(before, seat, action)?;
    let Some(fact) = again.fact.as_ref().filter(|_| again.state == *after) else {
        return Ok(None);
    };
    let mut step = view::answer(fact, decided_by, before, &again);
    if let Some(powers) = powers::of(fact, before, after)? {
        step.set("powers", powers);
    }

    Ok(Some(step))
}

fn conceded(before: &GameState, after: &GameState, seat: i64) -> Option<Ordered> {
    let again = concession::of(before, seat).ok()?;

    (again == *after).then(|| view::conceded(seat, after))
}
