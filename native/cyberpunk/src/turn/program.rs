//! `PlayACard::enter()` pour un Program (4.14, 4.14.2) — fiche 3.9 : ce qui arrive à un Program une fois retiré de la
//! main, payé et révélé par [`super::play::consequence`].
//!
//! **Le chemin du PHP** (`PlayACard.php`, `enter()`), dans l'ordre :
//!
//! 1. `Gestures::played()` écrit la marque des lignes « your first … each turn » d'un Program et retire les effets
//!    « your next Program » du siège. **Ici, rien à écrire** : [le coût](super::play_rules#le-cout) a déjà rendu
//!    « non porté » toute partie où l'une de ces lignes ou l'un de ces effets existe — le jugement passe avant.
//! 2. `EffectEngine::program()` (`Triggered::played()`) : chaque ligne `program_effect` que le moteur exécute devient un
//!    effet en attente du siège, sa source la carte hors de toute zone (`seat`, `zone` nuls, face visible) ; la carte
//!    n'est alors **nulle part** (ni main, ni trash : elle est tenue par ses effets, `Held`), et la demande `main_phase`
//!    est FERMÉE (`withRequest(null)`) jusqu'à ce que la file soit vidée. C'est [`text`], le point d'entrée où les
//!    fiches d'effets se brancheront ; aujourd'hui il rend « non porté » (fiche 3.18) dès que la carte imprime une
//!    ligne `program_effect`, ce que fait **chaque Program du corpus** (34 sur 34, toutes exécutées par le registre
//!    `resources/engine-coverage/cyberpunk_tcg.json`).
//! 3. Sinon (aucune ligne mise en attente) : la carte au SOMMET du trash (index 0, 5.9.4), puis l'évènement `play`
//!    entendu (`Triggering::heard()`), puis chaque Legend payeuse dépensée (`Triggering::spent()`), et le texte sauté
//!    compté (`SkippedGenre::Program`, quand la carte a un texte d'effet). Un Program n'a pas de `{Play}` (4.14) :
//!    `reach()` reçoit une liste vide.
//!
//! Le point 3 est écrit, reconnu prudemment (un évènement qu'une carte POURRAIT entendre, un texte sauté : « non
//! porté »), mais aucune carte du corpus ne l'atteint : un Program sans aucune ligne d'effet n'existe pas.

use crate::cards::Characteristics;
use crate::cards::ast::{CardType, LineGenre};
use crate::referee::NotPorted;
use crate::state::{CardInstance, GameState, SeatState};

use super::heard::{may_hear_a_payment, may_hear_a_play};
use super::index;
use super::play::Played;
use super::play_rules::book;

/// `enter()` d'un Program : `owner` est le siège déjà payé, la carte retirée de sa main ; `revealed` la carte face
/// visible ; `paid` les cartes dépensées, dans l'ordre.
pub(super) fn enter(
    state: &GameState,
    owner: SeatState,
    seat: i64,
    revealed: CardInstance,
    printed: &Characteristics,
    paid: Vec<String>,
) -> Result<Played, NotPorted> {
    let mut paid_state = state.clone();
    paid_state.seats[index(seat)] = owner.clone();
    if text(&paid_state, &revealed, seat)?.is_some() {
        // Les effets en attente posés, le PHP fait encore entendre `play` et `spent` sur cet état, puis ferme la
        // demande : la suite de la fiche 3.18.
        return Err(NotPorted::new(format!(
            "la suite du texte en attente de `{}` (fiche 3.18)",
            revealed.card
        )));
    }
    if printed.effect_text {
        return Err(NotPorted::new(format!(
            "le texte sauté de `{}` (`SkippedGenre::Program`, fiche 3.18)",
            revealed.card
        )));
    }

    let after = to_trash(&paid_state, seat, revealed);
    if let Some(listener) = may_hear_a_play(&after, seat, CardType::Program, printed.color.as_deref()) {
        return Err(NotPorted::new(format!(
            "l'évènement `play` que `{listener}` pourrait entendre (`Triggering::heard()`, fiche 3.29)"
        )));
    }
    if let Some(listener) = may_hear_a_payment(&after, seat, &paid) {
        return Err(NotPorted::new(format!(
            "une Legend dépensée que `{listener}` pourrait entendre (`Triggering::spent()`, fiche 3.29)"
        )));
    }

    Ok(Played { state: after, paid })
}

/// <a id="le-texte"></a>
/// **Le point d'entrée du texte d'un Program** — `EffectEngine::program()`, `Triggered::played()` (4.14.2) : l'état où
/// chaque ligne `program_effect` exécutée est devenue un effet en attente du siège `seat` (`Some`), ou `None` quand
/// aucune ne l'est (la carte part alors au trash). La fiche 3.18 l'écrira ; d'ici là, une carte qui imprime une telle
/// ligne rend « non porté », et une carte qui n'en imprime aucune rend `None` comme le PHP.
pub(super) fn text(_state: &GameState, revealed: &CardInstance, _seat: i64) -> Result<Option<GameState>, NotPorted> {
    let card = book()?
        .card_of(&revealed.card)
        .ok_or_else(|| NotPorted::new(format!("la carte `{}`, absente du corpus suivi", revealed.card)))?;
    let lines = card
        .ast
        .lines
        .iter()
        .filter(|line| line.genre == LineGenre::ProgramEffect)
        .count();
    if lines > 0 {
        return Err(NotPorted::new(format!(
            "le texte de `{}` : {lines} ligne(s) `program_effect` en attente, la demande fermée \
             (`EffectEngine::program()`, fiche 3.18)",
            revealed.card
        )));
    }

    Ok(None)
}

/// `$owner->withCards(ZoneKind::Trash, [$revealed, ...$owner->cards(ZoneKind::Trash)])` : la carte au sommet du trash
/// (index 0), son orientation et son Lag inchangés.
fn to_trash(state: &GameState, seat: i64, revealed: CardInstance) -> GameState {
    let mut after = state.clone();
    after.seats[index(seat)].zones.trash.insert(0, revealed);
    after
}

#[cfg(test)]
mod tests {
    use super::{text, to_trash};
    use crate::state::{self, CURRENT, CardInstance};

    fn state() -> crate::state::GameState {
        let path = format!("{}/tests/states/setup-first-turn.json", env!("CARGO_MANIFEST_DIR"));
        state::read(CURRENT, &std::fs::read_to_string(path).unwrap()).unwrap()
    }

    #[test]
    fn un_program_va_au_sommet_du_trash() {
        let mut state = state();
        let card = state.seats[0].zones.hand.remove(4);
        let mut below = card.clone();
        below.id = "s0-m99".to_owned();
        state.seats[0].zones.trash = vec![below];
        let mut revealed: CardInstance = card;
        revealed.face_up = true;
        let after = to_trash(&state, 0, revealed);
        let ids: Vec<&str> = after.seats[0].zones.trash.iter().map(|one| one.id.as_str()).collect();
        assert_eq!(ids, ["s0-m34", "s0-m99"]);
        assert!(after.seats[0].zones.trash[0].face_up);
    }

    #[test]
    fn chaque_program_du_corpus_a_un_texte_que_la_fiche_3_18_resoudra() {
        let state = state();
        let book = super::book().unwrap();
        let programs: Vec<&str> = book
            .cards()
            .iter()
            .filter(|card| card.printed.card_type == crate::cards::ast::CardType::Program)
            .map(|card| card.printed.slug.as_str())
            .collect();
        assert_eq!(programs.len(), 34);
        for slug in programs {
            let card = CardInstance {
                card: slug.to_owned(),
                ..state.seats[0].zones.hand[4].clone()
            };
            let what = text(&state, &card, 0).unwrap_err().what;
            assert!(what.contains("fiche 3.18"), "{slug} : {what}");
        }
    }
}
