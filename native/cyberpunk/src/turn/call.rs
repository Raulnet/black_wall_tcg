//! `Turn\CallALegend::consequence()` puis `flipped()` (fiche 3.10) : la conséquence de `call_legend` — 11.14, 8.12.
//!
//! Trois temps, dans l'ordre du PHP :
//!
//! 1. **le coût payé** ([le coût](super::call_rules#le-cout), 1 €$) par [`pay::spend`] sur le siège tel qu'il est :
//!    les Eddies prêtes, puis les Legends prêtes qui paient (face cachée, ou face visible avec une Sell Tag). La Legend
//!    appelée, face cachée et prête, peut donc payer son propre appel ; elle est alors retournée DÉPENSÉE (11.14.1.3,
//!    ADR 0695) ;
//! 2. **la Legend retournée face visible**, dans l'orientation que le paiement lui a laissée, et gardée comme l'appel du
//!    tour (`withTurnActions($owner->soldThisTurn, $legend->id)` : `calledThisTurn`, 8.12.1, 11.14.2) ;
//! 3. **ce que l'appel déclenche** (fiche 3.29) : son `{Call}` (`Triggering::reach(SkippedGenre::Call, [$legend])`, la
//!    Legend telle qu'elle était AVANT le paiement, lue sur l'état retourné), puis pour chaque Legend qui a payé
//!    l'évènement `spend` (`Triggering::spent($paid)`), sur l'état que le temps précédent a laissé. Un effet rendu en
//!    attente ferme la demande (`Reached::closed()`, 10.11.1) ; une ligne non exécutée rencontrée reste sautée et
//!    nommée.
//!
//! Un appel n'est pas un jeu : le `{Play}` de la Legend ne se déclenche pas (FAQ A27), et le PHP n'émet aucun évènement
//! « call » (`Occurrence::VERBS` ne le porte pas) : aucune carte n'entend un appel en tant que tel.

use std::collections::BTreeMap;

use crate::fact::Fact;
use crate::pay::{Payment, Spent, spend};
use crate::referee::NotPorted;
use crate::state::GameState;
use crate::turn::skipped::{SkippedEffect, SkippedGenre};

use super::call_rules::{cost, legend};
use super::index;
use super::play_rules::book;
use super::triggering::Triggering;

/// Ce que l'appel laisse : l'état, les cartes qui ont payé dans l'ordre où elles ont été dépensées (`Played` du PHP,
/// `$paid`), et les effets rencontrés sans être résolus (`$skipped`).
pub(crate) struct Called {
    pub state: GameState,
    pub paid: Vec<String>,
    pub skipped: Vec<SkippedEffect>,
}

/// `CallALegend::consequence()` d'un fait accepté `call_legend` — jugé avant par
/// [`refusal`](super::call_rules::refusal) : la Legend est face cachée au Legends area du siège, et le coût se paie en
/// entier.
pub(crate) fn consequence(state: &GameState, fact: &Fact) -> Result<Called, NotPorted> {
    let seat = fact.seat();
    let id = fact
        .designates()
        .first()
        .ok_or_else(|| NotPorted::new("un appel qui ne désigne aucune Legend".to_owned()))?;
    let owner = &state.seats[index(seat)];
    // `Board::card(…, ZoneKind::Legends, $legendId) ?? throw` : la Legend telle qu'elle est AVANT le paiement.
    let called = legend(&owner.zones.legends, id)
        .ok_or_else(|| NotPorted::new(format!("{id}, absente du Legends area du siège {seat}")))?
        .clone();
    let cost = cost(state, seat)?;
    let book = book()?;
    // `$this->pay->spend($state->seat($seat), $cost)` : aucune carte exclue (`$except` est la Legend JOUÉE au terrain).
    let (mut owner, paid) = spend(&Payment::new(book), owner, cost, None).map_err(|spent| match spent {
        Spent::Short(message) | Spent::Unreadable(message) => NotPorted::new(format!("le paiement ({message})")),
    })?;

    // `flipped()` : chaque carte du Legends area qui porte l'identité de la Legend, retournée face visible ; son
    // orientation reste celle que le paiement lui a laissée.
    for card in owner.zones.legends.iter_mut().filter(|card| card.id == called.id) {
        card.face_up = true;
    }
    owner.called_this_turn = Some(called.id.clone());
    let mut after = state.clone();
    after.seats[index(seat)] = owner;

    let triggering = Triggering::new(book);
    // `Triggering::reach($state->withSeat($owner), SkippedGenre::Call, [$legend])` : le {Call} de la Legend, la
    // copie d'AVANT le paiement passée au reach, lue sur l'état retourné.
    let reached = triggering.reach(&after, SkippedGenre::Call, &[called], None, &BTreeMap::new())?;
    // `$reached->then($triggering->spent($reached->state, $paid))` : chaque Legend payée entendue dépensée, sur
    // l'état que le reach a laissé (E8/2.18).
    let paid_state = reached.state.clone();
    let reached = reached.then(Some(triggering.spent(&paid_state, &paid)?));
    let skipped = reached.skipped.clone();

    Ok(Called {
        state: reached.closed(),
        paid,
        skipped,
    })
}
