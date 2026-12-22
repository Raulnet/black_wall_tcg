//! `PlayACard::enter()` pour un Program (4.14, 4.14.2) — fiche 3.9 : ce qui arrive à un Program une fois retiré de la
//! main, payé et révélé par [`super::play::consequence`], et le texte d'un Program joué (fiche 3.21,
//! proposition de la review 3.22) : [`held_path`].
//!
//! **Le chemin du PHP** (`PlayACard.php`, `enter()`), dans l'ordre :
//!
//! 1. `Gestures::played()` écrit la marque des lignes « your first … each turn » et retire les effets
//!    « your next Program » du siège — exécuté en AMONT, dans [`super::play::consequence`], avant la
//!    dispersion par type, sur l'état d'arrivée comme le PHP (fiche 3.25, livrée) : `enter()` reçoit
//!    l'état déjà marqué. [Le coût](super::play_rules#le-cout) ne refuse plus ces parties : il lit les
//!    mêmes lignes (fiche 3.25, livrée).
//! 2. `EffectEngine::program()` (`Triggered::played()`) : chaque ligne `program_effect` que le moteur EXÉCUTE devient
//!    un effet en attente du siège, sa source la carte hors de toute zone (`seat`, `zone` nuls, face visible) ; la
//!    carte n'est alors **nulle part** (ni main, ni trash : elle est tenue par ses effets, `Held`), et la demande
//!    `main_phase` est FERMÉE (`withRequest(null)`) jusqu'à ce que la file soit vidée. Servi depuis la fiche 3.21
//!    par [`held_path`] — le PHP fait encore entendre `play` et `spent` sur cet état puis ferme la demande.
//! 3. Sinon (aucune ligne mise en attente) : le PHP enverrait la carte au SOMMET du trash (index 0, 5.9.4),
//!    puis ce que l'entrée déclenche (fiche 3.29). **Ce chemin refuse ici** (`NotPorted`, garde défensive,
//!    review 3.21 point 6) : il n'est atteint par aucune carte du corpus — un Program sans aucune ligne
//!    d'effet exécutée n'existe pas (34 sur 34, toutes exécutées par le registre suivi des verdicts) — et
//!    aucune occurrence du harnais ni aucun cas de vecteur ne le prouve ; le chemin par effet
//!    ([`crate::effect::verbs`]) refuse le sien dans les mêmes termes.

use crate::cards::CardBook;
use crate::effect::event::seen::Seen;
use crate::referee::NotPorted;
use crate::state::{CardInstance, GameState, SeatState};

use super::index;
use super::play::{Played, events};
use super::play_rules::book;
use super::triggering::Triggering;

/// `enter()` d'un Program : `owner` est le siège déjà payé, la carte retirée de sa main ; `revealed` la carte face
/// visible ; `paid` les cartes dépensées, dans l'ordre.
pub(super) fn enter(
    state: &GameState,
    owner: SeatState,
    seat: i64,
    revealed: CardInstance,
    paid: Vec<String>,
) -> Result<Played, NotPorted> {
    let book = book()?;
    let mut paid_state = state.clone();
    paid_state.seats[index(seat)] = owner;
    // `$text = $this->effects?->program($state->withSeat($owner), $revealed, $seat)` puis
    // `null !== $text && $text->count > 0` : des effets en attente, la carte tenue par eux (4.14.2) —
    // servi depuis la fiche 3.21 (proposition de la review 3.22).
    if let Some(played) = held_path(&paid_state, seat, &revealed, &paid, book)? {
        return Ok(played);
    }

    // Aucune ligne ne pend : les 34 Programs du corpus exécutent TOUTES leurs lignes `program_effect`
    // (l'export suivi des verdicts, [`coverage`] — voir le test plus bas), si bien que `$text->count > 0`
    // toujours. Branche atteinte par aucune occurrence du harnais ni aucun cas de vecteur — un état écrit à la
    // main ne peut pas la produire, `coverage::executed()` ne lit que l'export suivi —, non servie : le PHP
    // enverrait la carte au trash (`PlayACard::enter()`), le refus le dit. Alignée sur le chemin par effet
    // ([`crate::effect::verbs`]), qui refuse la sienne (review 3.21, point 6).
    Err(NotPorted::new(format!(
        "un Program joué de la main dont aucune ligne ne pend (`{}`) : la suite de `PlayACard::enter()` n'est atteinte par aucun Program du corpus (garde défensive, aucune fiche)",
        revealed.card
    )))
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

/// Le chemin « tenu par ses effets » d'`PlayACard::enter()` (4.14.2, fiche 3.21 — proposition de la
/// review 3.22), commun à un Program joué de la main et à un Program joué par un effet : son texte pend
/// (`Triggered::played()`), la carte n'est dans AUCUNE zone, les évènements `play` puis `spent` sont
/// entendus sur l'état qui pend, et la demande est FERMÉE (`withRequest(null)`) jusqu'à ce que la file
/// soit vidée. Rend `None` quand aucune ligne ne pend — l'appelant refuse alors (garde défensive alignée,
/// review 3.21 point 6), le PHP poursuivant le chemin sans texte.
///
/// `state` est l'état avec le siège déjà payé et la carte retirée de sa zone (`$state->withSeat($owner)`
/// du PHP) ; `revealed` la carte face visible ; `paid` les cartes dépensées, dans l'ordre.
pub(crate) fn held_path(
    state: &GameState,
    seat: i64,
    revealed: &CardInstance,
    paid: &[String],
    book: &CardBook,
) -> Result<Option<Played>, NotPorted> {
    let pended = crate::effect::event::triggered::Triggered::new(book).played(state, revealed, seat)?;
    if pended.count == 0 {
        return Ok(None);
    }
    // `$skipped = $text->left ? $this->skipped($revealed, $printed) : []` : une ligne `program_effect` que le
    // moteur n'EXÉCUTE pas. Les 34 Programs du corpus exécutent toutes les leurs (l'export suivi des verdicts —
    // voir le test plus bas), si bien que `$text->left` est toujours faux : branche atteinte par aucune
    // occurrence du harnais ni aucun cas de vecteur — un état écrit à la main ne peut pas la produire,
    // `coverage::executed()` ne lit que l'export suivi —, non servie (review 3.21, point 6). Le PHP
    // sauterait la ligne (`PlayACard::skipped()`) ; le refus le dit, garde défensive.
    if pended.left {
        return Err(NotPorted::new(format!(
            "un Program dont une ligne `program_effect` n'est pas exécutée (`{}`) : `PlayACard::enter()` la sauterait, aucun Program du corpus n'en a (garde défensive, aucune fiche)",
            revealed.card
        )));
    }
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
    let skipped = reached.skipped;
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
    use super::pended;
    use crate::cards::ast::LineGenre;
    use crate::cards::coverage;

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
            // Chaque ligne `program_effect` du Program est EXÉCUTÉE par le moteur : `$text->count > 0`
            // toujours et `$text->left` jamais — les deux branches refusées de `enter()` et
            // `held_path()` (review 3.21, point 6) sont inatteignables, ce test le documente.
            let card = book.card_of(slug).unwrap();
            let lignes: Vec<_> = card
                .ast
                .lines
                .iter()
                .filter(|line| line.genre == LineGenre::ProgramEffect)
                .collect();
            assert!(!lignes.is_empty(), "{slug}");
            for line in &lignes {
                assert!(
                    coverage::executed(slug, line.index).unwrap(),
                    "{slug} ligne {}",
                    line.index
                );
            }
            assert_eq!(pended(book, slug).unwrap(), lignes.len() as i64, "{slug}");
        }
    }
}
