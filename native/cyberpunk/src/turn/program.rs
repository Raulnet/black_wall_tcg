//! `PlayACard::enter()` pour un Program (4.14, 4.14.2) — fiche 3.9 : ce qui arrive à un Program une fois retiré de la
//! main, payé et révélé par [`super::play::consequence`], et le texte d'un Program joué (fiche 3.21,
//! proposition de la review 3.22) : [`held_path`].
//!
//! **Le chemin du PHP** (`PlayACard.php`, `enter()`), dans l'ordre :
//!
//! 1. `Gestures::played()` écrit la marque des lignes « your first … each turn » d'un Program et retire les effets
//!    « your next Program » du siège. **Ici, rien à écrire** : [le coût](super::play_rules#le-cout) a déjà rendu
//!    « non porté » toute partie où l'une de ces lignes ou l'un de ces effets existe — le jugement passe avant.
//! 2. `EffectEngine::program()` (`Triggered::played()`) : chaque ligne `program_effect` que le moteur EXÉCUTE devient
//!    un effet en attente du siège, sa source la carte hors de toute zone (`seat`, `zone` nuls, face visible) ; la
//!    carte n'est alors **nulle part** (ni main, ni trash : elle est tenue par ses effets, `Held`), et la demande
//!    `main_phase` est FERMÉE (`withRequest(null)`) jusqu'à ce que la file soit vidée. Servi depuis la fiche 3.21
//!    par [`held_path`] — le PHP fait encore entendre `play` et `spent` sur cet état puis ferme la demande.
//! 3. Sinon (aucune ligne mise en attente) : la carte au SOMMET du trash (index 0, 5.9.4), puis ce que l'entrée
//!    déclenche (fiche 3.29) — `reach()` reçoit une liste VIDE (un Program n'a pas de `{Play}`, 4.14), l'évènement
//!    `play` entendu (`Triggering::heard()`), chaque Legend payeuse dépensée (`Triggering::spent()`), et le texte
//!    sauté compté (`SkippedGenre::Program`, quand la carte a un texte d'effet). Ce chemin n'est atteint par aucune
//!    carte du corpus : un Program sans aucune ligne d'effet exécutée n'existe pas (34 sur 34, toutes exécutées par
//!    le registre `resources/engine-coverage/cyberpunk_tcg.json`).

use std::collections::BTreeMap;

use crate::cards::{CardBook, Characteristics};
use crate::effect::event::seen::Seen;
use crate::referee::NotPorted;
use crate::state::{CardInstance, GameState, SeatState, ZoneKind};
use crate::turn::skipped::SkippedGenre;

use super::index;
use super::play::{Played, events, skipped_of};
use super::play_rules::book;
use super::triggering::Triggering;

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
    let book = book()?;
    let mut paid_state = state.clone();
    paid_state.seats[index(seat)] = owner;
    // `$text = $this->effects?->program($state->withSeat($owner), $revealed, $seat)` puis
    // `null !== $text && $text->count > 0` : des effets en attente, la carte tenue par eux (4.14.2) —
    // servi depuis la fiche 3.21 (proposition de la review 3.22).
    if let Some(played) = held_path(&paid_state, seat, &revealed, printed, &paid, book)? {
        return Ok(played);
    }

    // Aucune ligne en attente : la carte au sommet du trash, puis ce que l'entrée déclenche (fiche 3.29).
    let after = to_trash(&paid_state, seat, revealed.clone());
    let triggering = Triggering::new(book);
    // `$entered = ActionKind::PlayProgram === $kind ? [] : [$revealed]` : une liste vide — un Program n'a pas de
    // {Play} (4.14).
    let reached = triggering.reach(&after, SkippedGenre::Play, &[], None, &BTreeMap::new())?;
    // `$played = $this->triggering->seen($reached->state, $id) ?? new Seen($id, $card->card, $seat, zone: Field)`.
    let played = Seen::of(&reached.state, &revealed.id)?.unwrap_or_else(|| Seen {
        id: revealed.id.clone(),
        card: revealed.card.clone(),
        seat,
        equipped: false,
        face_up: revealed.face_up,
        zone: Some(ZoneKind::Field),
    });
    let reached = events(&triggering, reached, seat, played, &paid)?;
    let mut skipped = reached.skipped.clone();
    skipped.extend(skipped_of(&revealed, printed, book)?);

    Ok(Played {
        state: reached.closed(),
        paid,
        skipped,
    })
}

/// Combien de lignes `program_effect` le moteur EXÉCUTE — le `$text->count` de `EffectEngine::program()`, lu dans
/// l'export suivi des verdicts ([`coverage`]), exactement ce que `Triggered::executes()` lit. Ne sert plus qu'aux
/// tests depuis que le chemin tenu est servi par [`held_path`].
#[cfg(test)]
pub(crate) fn pended(book: &CardBook, slug: &str) -> Result<i64, NotPorted> {
    use crate::cards::ast::LineGenre;
    use crate::cards::coverage;
    let card = book
        .card_of(slug)
        .ok_or_else(|| NotPorted::new(format!("la carte `{slug}`, absente du corpus suivi")))?;
    let mut count = 0;
    for line in &card.ast.lines {
        if line.genre == LineGenre::ProgramEffect && coverage::executed(slug, line.index)? {
            count += 1;
        }
    }

    Ok(count)
}

/// `$owner->withCards(ZoneKind::Trash, [$revealed, ...$owner->cards(ZoneKind::Trash)])` : la carte au sommet du trash
/// (index 0), son orientation et son Lag inchangés.
fn to_trash(state: &GameState, seat: i64, revealed: CardInstance) -> GameState {
    let mut after = state.clone();
    after.seats[index(seat)].zones.trash.insert(0, revealed);
    after
}

/// Le chemin « tenu par ses effets » d'`PlayACard::enter()` (4.14.2, fiche 3.21 — proposition de la
/// review 3.22), commun à un Program joué de la main et à un Program joué par un effet : son texte pend
/// (`Triggered::played()`), la carte n'est dans AUCUNE zone, les évènements `play` puis `spent` sont
/// entendus sur l'état qui pend, et la demande est FERMÉE (`withRequest(null)`) jusqu'à ce que la file
/// soit vidée. Rend `None` quand aucune ligne ne pend — l'appelant poursuit alors le chemin sans texte.
///
/// `state` est l'état avec le siège déjà payé et la carte retirée de sa zone (`$state->withSeat($owner)`
/// du PHP) ; `revealed` la carte face visible ; `paid` les cartes dépensées, dans l'ordre.
pub(crate) fn held_path(
    state: &GameState,
    seat: i64,
    revealed: &CardInstance,
    printed: &Characteristics,
    paid: &[String],
    book: &CardBook,
) -> Result<Option<Played>, NotPorted> {
    let pended = crate::effect::event::triggered::Triggered::new(book).played(state, revealed, seat)?;
    if pended.count == 0 {
        return Ok(None);
    }
    // `$skipped = $text->left ? $this->skipped($revealed, $printed) : []`.
    let mut skipped = if pended.left {
        skipped_of(revealed, printed, book)?
    } else {
        Vec::new()
    };
    // `$events = $this->events($text->state, $seat, new Seen($id, $card->card, $seat), $paid)` : le
    // `Seen` est construit DIRECTEMENT — la carte n'est dans aucune zone (`zone` nul), comme le PHP.
    let played = Seen {
        id: revealed.id.clone(),
        card: revealed.card.clone(),
        seat,
        equipped: false,
        face_up: true,
        zone: None,
    };
    let triggering = Triggering::new(book);
    let reached = super::skipped::Reached {
        state: pended.state,
        count: 0,
        skipped: Vec::new(),
    };
    let reached = events(&triggering, reached, seat, played, paid)?;
    skipped.extend(reached.skipped.iter().cloned());
    let mut closed = reached.state;
    // `->withRequest(null)` : la demande est FERMÉE tant que des effets sont en attente (10.11.1) —
    // inconditionnellement ici, les effets du Program pendant eux-mêmes.
    closed.request = None;

    Ok(Some(Played {
        state: closed,
        paid: paid.to_vec(),
        skipped,
    }))
}

#[cfg(test)]
mod tests {
    use super::{pended, to_trash};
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
        let book = super::book().unwrap();
        let programs: Vec<&str> = book
            .cards()
            .iter()
            .filter(|card| card.printed.card_type == crate::cards::ast::CardType::Program)
            .map(|card| card.printed.slug.as_str())
            .collect();
        assert_eq!(programs.len(), 34);
        for slug in programs {
            assert!(pended(book, slug).unwrap() > 0, "{slug}");
        }
    }
}
