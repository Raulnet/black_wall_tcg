//! `Turn\PlayACard::fromHand()` puis `enter()` — la conséquence d'une carte jouée de la main (8.13, 11.7), portée pour
//! une Unit (fiche 3.7) : la carte sort de la main, son coût est payé ([`pay::spend`]), elle est révélée (face visible
//! dès lors) et suit son type (11.7.1). Une Unit entre dernière du terrain, prête, avec Lag (4.6, 4.7, 5.6.4). La
//! demande `main_phase` reste ouverte, sauf qu'un effet rendu en attente la ferme (`Reached::closed()`, 10.11.1).
//!
//! **Le geste est commun** : un Gear (fiche 3.8) et un Program (fiche 3.9) passent par les mêmes trois temps — la
//! carte retirée de la main, le coût payé, la carte révélée — et ne diffèrent que par l'entrée. Un Gear (fiche 3.8)
//! est équipé à son porteur, le second identifiant de l'action ([`super::gear::equip`]) ; un Program suit
//! [`super::program::enter`] (fiche 3.9). Équiper un Gear dont une ligne héritée n'est pas exécutée la saute,
//! nommée `SkippedGenre::Equip` ([`skipped_of`], `Persistents::inheritsUnexecuted()` lu dans l'export suivi).
//!
//! **Ce que l'entrée déclenche est porté par la fiche 3.29** : le `{Play}` de la carte (`Triggering::reach()`),
//! l'évènement `play` entendu (`Triggering::heard()`), puis `spend` pour chaque Legend qui a payé
//! (`Triggering::spent()`), dans cet ordre et sur l'état que le temps précédent a laissé.
//!
//! | Temps PHP | Porté ici | Fiche |
//! |---|---|---|
//! | `Gestures::played()` | exécuté : marques « your first … each turn » et effets « your next Program » dépensés, lus sur l'état d'arrivée | 3.25 |
//! | `Triggering::reach(Play)` | exécuté : les lignes `{Play}` en attente ou sautées | 3.29 |
//! | `heard(play)` | exécuté : l'évènement `play` entendu | 3.29 |
//! | `spent($paid)` | exécuté : chaque payeur du terrain ou du Legends area entendu | 3.29 |
//!
//! Les déclencheurs créés par un effet (`effects.delayed`, `Awaited`) n'attendent, dans le corpus, que `fight`,
//! `win_fight`, `lose_fight` (« the next time ») et les verbes d'une condition « depuis la résolution » (`steal`,
//! `fight`) : ni `play` ni `spend`.
//!
//! Pour un Gear, `spent($paid)` est lu sur l'état d'APRÈS l'équipement, comme en PHP : le Gear qui vient d'être équipé
//! à une Legend qui a payé entend qu'elle est dépensée (« When this Unit or Legend is spent »).

use crate::cards::ast::{CardType, Verb};
use crate::effect::event::Occurrence;
use crate::effect::event::seen::Seen;
use crate::effect::persistent::Question;
use crate::fact::Fact;
use crate::pay::{Payment, pay};
use crate::referee::Guard;
use crate::state::{GameState, Readiness};
use crate::turn::skipped::{Reached, SkippedEffect, SkippedGenre};

use super::gear::equip;
use super::index;
use super::play_rules::{book, characteristics, cost, in_hand};
use super::program::{Entered, held_path};
use super::triggering::Triggering;

/// `Turn\Played` : l'état que la conséquence laisse, les cartes qui ont payé dans l'ordre où elles ont été dépensées,
/// et les effets rencontrés sans être résolus (`$skipped`).
pub(crate) struct Played {
    pub state: GameState,
    pub paid: Vec<String>,
    pub skipped: Vec<SkippedEffect>,
}

/// `PlayACard::consequence()` d'un fait accepté `play_unit` ou `play_gear` (fiches 3.7, 3.8) — jugé avant par
/// [`refusal`](super::play_rules::refusal) : la carte est dans la main, du bon type, et le coût se paie en entier.
pub(crate) fn consequence(mut state: GameState, fact: &Fact) -> Result<Played, Guard> {
    let seat = fact.seat();
    let id = fact
        .designates()
        .first()
        .ok_or_else(|| Guard::invalid("fact_without_designation", "un fait de jeu qui ne désigne aucune carte"))?;
    let owner = &state.seats[index(seat)];
    let card = in_hand(&owner.zones.hand, id)
        .ok_or_else(|| Guard::invalid("card_not_in_hand", format!("{id}, absente de la main du siège {seat}")))?
        .clone();
    let printed = characteristics(&card.card)?;
    // `(int) $printed->cost`, puis `costs()->of()` : le coût imprimé changé par ce que les effets lui donnent
    // (fiche 3.25, `ProgramCost::of()`).
    let cost = cost(
        &Question::of(&state, book()?),
        seat,
        &card.card,
        printed.cost.unwrap_or_default(),
    )?;

    // `$owner->withCards(ZoneKind::Hand, $hand)` puis `$this->pay->spend($owner, $cost)` : la main ne paie rien, la
    // carte n'en est donc retirée qu'une fois `Gestures::played()` lu.
    let book = book()?;
    let paid = pay(&Payment::new(book), &mut state.seats[index(seat)], cost, None)?;

    // `enter()` : révélée, puis `Gestures::played()` (fiche 3.25) — les marques « your first … each turn » et,
    // pour un Program, les effets « your next Program » dépensés, lus sur l'état d'arrivée comme le PHP —, puis
    // selon son type : un Program suit son propre chemin (fiche 3.9) ; une Unit dernière du terrain, prête, avec
    // Lag ; un Gear dernier de la zone de son porteur (`PlayACard::equip()`, fiche 3.8).
    let mut revealed = card;
    revealed.face_up = true;
    let mut state = crate::effect::persistent::played(state, book, seat, &revealed.card)?;
    let owner = &mut state.seats[index(seat)];
    owner.zones.hand.retain(|one| one.id != *id);
    if printed.card_type == CardType::Program {
        state = match held_path(state, seat, &revealed, &paid, book)? {
            Entered::Held(played) => return Ok(played),
            Entered::Textless(state) => state,
        };
        let trash = &mut state.seats[index(seat)].zones.trash;
        trash.insert(0, revealed.clone()); // 5.9.4 : au sommet
    } else if printed.card_type == CardType::Gear {
        let holder = fact
            .designates()
            .get(1)
            .ok_or_else(|| Guard::invalid("gear_without_holder", "un Gear joué sans porteur"))?;
        if !equip(owner, revealed.clone(), holder) {
            return Err(Guard::invalid(
                "holder_in_no_area",
                format!("{holder}, ni au terrain ni au Legends area"),
            ));
        }
    } else {
        revealed.state = Some(Readiness::Ready);
        revealed.lag = true;
        owner.zones.field.push(revealed.clone());
    }

    let triggering = Triggering::new(book);
    // `reach($state->withSeat($owner), SkippedGenre::Play, $entered)` : le {Play} de la carte entrée ; le texte d'un
    // Program n'en est pas un (4.14).
    let entered = match printed.card_type {
        CardType::Program => &[],
        _ => std::slice::from_ref(&revealed),
    };
    let reached = triggering.reach(
        state,
        SkippedGenre::Play,
        entered,
        None,
        &std::collections::BTreeMap::new(),
    )?;
    // `$played = $this->triggering->seen($reached->state, $id)` puis `events()` : l'évènement `play` entendu, puis
    // chaque Legend payée entendue dépensée — sur l'état que le temps précédent a laissé.
    let played = Seen::of(&reached.state, id)?.unwrap_or_else(|| Seen {
        id: id.clone(),
        card: revealed.card.slug().to_owned(),
        seat,
        equipped: false,
        face_up: revealed.face_up,
        zone: Some(crate::state::ZoneKind::Field),
        departed_power: None,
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

/// `PlayACard::skipped()` — ce que l'entrée aurait RÉSOLU outre son {Play} : le texte d'un Program (4.14), le
/// texte hérité d'un Gear (11.9.4) — une carte avec une ligne de capacité (`Characteristics::$effectText`). Une
/// ligne héritée que le moteur n'exécute pas est sautée, nommée `equip`
/// ([`crate::effect::persistent::inherits_unexecuted`], fiche 3.25).
pub(crate) fn skipped_of(
    card: &crate::state::CardInstance,
    printed: &crate::cards::Characteristics,
    book: &crate::cards::CardBook,
) -> Result<Vec<SkippedEffect>, Guard> {
    let mut genres = Vec::new();
    if printed.effect_text && printed.card_type == CardType::Program {
        genres.push(SkippedGenre::Program);
    }
    if printed.effect_text
        && printed.card_type == CardType::Gear
        && crate::effect::persistent::inherits_unexecuted(book, &card.card)?
    {
        genres.push(SkippedGenre::Equip);
    }

    Ok(genres
        .into_iter()
        .map(|genre| SkippedEffect::new(card.id.clone(), card.card.slug().to_owned(), genre))
        .collect())
}

/// `PlayACard::events()` (E8/2.18) : la carte jouée entendue (« When you play a BRAINDANCE Program »), puis chaque
/// Legend dépensée pour payer (« When this Unit or Legend is spent », FAQ A192, A310).
pub(crate) fn events(
    triggering: &Triggering,
    reached: Reached,
    seat: i64,
    played: Seen,
    paid: &[String],
) -> Result<Reached, Guard> {
    let event = Occurrence {
        verb: Verb::Play,
        seat,
        actor: None,
        target: Some(played),
        dice: Vec::new(),
        keyword: None,
    };

    reached
        .then(|state| triggering.heard(state, &event, None))?
        .then(|state| triggering.spent(state, paid))
}
