//! `Turn\PlayACard::fromHand()` puis `enter()` — la conséquence d'une carte jouée de la main (8.13, 11.7), portée pour
//! une Unit (fiche 3.7) : la carte sort de la main, son coût est payé ([`pay::spend`]), elle est révélée (face visible
//! dès lors) et suit son type (11.7.1). Une Unit entre dernière du terrain, prête, avec Lag (4.6, 4.7, 5.6.4). La
//! demande `main_phase` reste ouverte, sauf qu'un effet rendu en attente la ferme (`Reached::closed()`, 10.11.1).
//!
//! **Le geste est commun** : un Gear (fiche 3.8) et un Program (fiche 3.9) passent par les mêmes trois temps — la
//! carte retirée de la main, le coût payé, la carte révélée — et ne diffèrent que par l'entrée. Un Gear (fiche 3.8)
//! est équipé à son porteur, le second identifiant de l'action ([`super::gear::equip`]) ; un Program suit
//! [`super::program::enter`] (fiche 3.9). Équiper un Gear dont une ligne héritée n'est pas exécutée la sauterait
//! (`SkippedGenre::Equip`) : rendu « non porté » ([`super::gear`]).
//!
//! **Ce que l'entrée déclenche est porté par la fiche 3.29** : le `{Play}` de la carte (`Triggering::reach()`),
//! l'évènement `play` entendu (`Triggering::heard()`), puis `spend` pour chaque Legend qui a payé
//! (`Triggering::spent()`), dans cet ordre et sur l'état que le temps précédent a laissé. `Gestures::played()`
//! (3.25) est gardé par le coût : une carte sous « your first … each turn » est déjà « non portée » au paiement.
//!
//! | Temps PHP | Porté ici | Fiche |
//! |---|---|---|
//! | `Gestures::played()` | gardé par le coût (une carte qu'il marquerait est déjà refusée) | 3.25 |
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
use crate::fact::Fact;
use crate::pay::{Payment, Spent, spend};
use crate::referee::NotPorted;
use crate::state::{GameState, Readiness};
use crate::turn::skipped::{Reached, SkippedEffect, SkippedGenre};

use super::gear::{equip, skips_on_equip};
use super::index;
use super::play_rules::{book, characteristics, cost, in_hand};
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
pub(crate) fn consequence(state: &GameState, fact: &Fact) -> Result<Played, NotPorted> {
    let seat = fact.seat();
    let id = fact
        .designates()
        .first()
        .ok_or_else(|| NotPorted::new("un fait de jeu qui ne désigne aucune carte".to_owned()))?;
    let owner = &state.seats[index(seat)];
    let card = in_hand(&owner.zones.hand, id)
        .ok_or_else(|| NotPorted::new(format!("{id}, absente de la main du siège {seat}")))?
        .clone();
    let printed = characteristics(&card.card)?;
    if printed.card_type == CardType::Gear && skips_on_equip(&card.card) {
        return Err(NotPorted::new(format!(
            "la ligne héritée non exécutée de `{}`, sautée à l'équipement (`SkippedGenre::Equip`, fiche 3.25)",
            card.card
        )));
    }
    // `(int) $printed->cost`, puis `costs()->of()` : le coût imprimé, « non porté » s'il pouvait changer.
    let cost = cost(state, &card.card, printed.card_type, printed.cost.unwrap_or_default())?;

    // `$owner->withCards(ZoneKind::Hand, $hand)` puis `$this->pay->spend($owner, $cost)`.
    let mut owner = owner.clone();
    owner.zones.hand.retain(|one| one.id != *id);
    let book = book()?;
    let (mut owner, paid) = spend(&Payment::new(book), &owner, cost, None).map_err(|spent| match spent {
        Spent::Short(message) | Spent::Unreadable(message) => NotPorted::new(format!("le paiement ({message})")),
    })?;

    // `enter()` : révélée, puis selon son type — un Program suit son propre chemin (fiche 3.9) ; une Unit dernière du
    // terrain, prête, avec Lag ; un Gear dernier de la zone de son porteur (`PlayACard::equip()`, fiche 3.8).
    let mut revealed = card;
    revealed.face_up = true;
    if printed.card_type == CardType::Program {
        return super::program::enter(state, owner, seat, revealed, &printed, paid);
    }
    if printed.card_type == CardType::Gear {
        let holder = fact
            .designates()
            .get(1)
            .ok_or_else(|| NotPorted::new("un Gear joué sans porteur".to_owned()))?;
        if !equip(&mut owner, revealed.clone(), holder) {
            return Err(NotPorted::new(format!(
                "{holder}, ni au terrain ni au Legends area (le PHP lève)"
            )));
        }
    } else {
        revealed.state = Some(Readiness::Ready);
        revealed.lag = true;
        owner.zones.field.push(revealed.clone());
    }

    let mut entered = state.clone();
    entered.seats[index(seat)] = owner;
    let triggering = Triggering::new(book);
    // `reach($state->withSeat($owner), SkippedGenre::Play, $entered)` : le {Play} de la carte entrée.
    let reached = triggering.reach(
        &entered,
        SkippedGenre::Play,
        &[revealed.clone()],
        None,
        &std::collections::BTreeMap::new(),
    )?;
    // `$played = $this->triggering->seen($reached->state, $id)` puis `events()` : l'évènement `play` entendu, puis
    // chaque Legend payée entendue dépensée — sur l'état que le temps précédent a laissé.
    let played = Seen::of(&reached.state, id)?.unwrap_or_else(|| Seen {
        id: id.clone(),
        card: revealed.card.clone(),
        seat,
        equipped: false,
        face_up: revealed.face_up,
        zone: Some(crate::state::ZoneKind::Field),
    });
    let reached = events(&triggering, reached, seat, played, &paid)?;
    let mut skipped = reached.skipped.clone();
    skipped.extend(skipped_of(&revealed, &printed, book)?);

    Ok(Played {
        state: reached.closed(),
        paid,
        skipped,
    })
}

/// `PlayACard::skipped()` — ce que l'entrée aurait RÉSOLU outre son {Play} : le texte d'un Program (4.14), le
/// texte hérité d'un Gear (11.9.4) — une carte avec une ligne de capacité (`Characteristics::$effectText`). Une
/// ligne héritée que le moteur n'exécute pas est sautée, nommée `equip` (`Persistents::inheritsUnexecuted()`, lu ici
/// dans l'export suivi des verdicts, comme le PHP le lit).
pub(crate) fn skipped_of(
    card: &crate::state::CardInstance,
    printed: &crate::cards::Characteristics,
    book: &crate::cards::CardBook,
) -> Result<Vec<SkippedEffect>, NotPorted> {
    let mut genres = Vec::new();
    if printed.effect_text && printed.card_type == CardType::Program {
        genres.push(SkippedGenre::Program);
    }
    if printed.effect_text && printed.card_type == CardType::Gear && inherits_unexecuted(book, &card.card)? {
        genres.push(SkippedGenre::Equip);
    }

    Ok(genres
        .into_iter()
        .map(|genre| SkippedEffect::new(card.id.clone(), card.card.clone(), genre))
        .collect())
}

/// `Persistents::inheritsUnexecuted()` : une ligne `persistent` portée par `equipped_card` dont le verdict n'est pas
/// `executed`.
fn inherits_unexecuted(book: &crate::cards::CardBook, slug: &str) -> Result<bool, NotPorted> {
    let card = book
        .card_of(slug)
        .ok_or_else(|| NotPorted::new(format!("la carte `{slug}`, absente du corpus suivi")))?;
    for line in &card.ast.lines {
        let inherited = line
            .bearer
            .as_ref()
            .is_some_and(|bearer| bearer.by == crate::cards::ast::BearerBy::EquippedCard);
        if line.genre == crate::cards::ast::LineGenre::Persistent
            && inherited
            && !crate::cards::coverage::executed(slug, line.index)?
        {
            return Ok(true);
        }
    }

    Ok(false)
}

/// `PlayACard::events()` (E8/2.18) : la carte jouée entendue (« When you play a BRAINDANCE Program »), puis chaque
/// Legend dépensée pour payer (« When this Unit or Legend is spent », FAQ A192, A310).
pub(crate) fn events(
    triggering: &Triggering,
    reached: Reached,
    seat: i64,
    played: Seen,
    paid: &[String],
) -> Result<Reached, NotPorted> {
    let event = Occurrence {
        verb: Verb::Play,
        seat,
        actor: None,
        target: Some(played),
        dice: Vec::new(),
        keyword: None,
    };
    let state = reached.state.clone();
    let reached = reached.then(Some(triggering.heard(&state, &event, None)?));
    let state = reached.state.clone();

    Ok(reached.then(Some(triggering.spent(&state, paid)?)))
}
