//! `Turn\PlayACard::fromHand()` puis `enter()` — la conséquence d'une carte jouée de la main (8.13, 11.7), portée pour
//! une Unit (fiche 3.7) : la carte sort de la main, son coût est payé ([`pay::spend`]), elle est révélée (face visible
//! dès lors) et suit son type (11.7.1). Une Unit entre dernière du terrain, prête, avec Lag (4.6, 4.7, 5.6.4). La
//! demande `main_phase` reste ouverte.
//!
//! **Le geste est commun** : un Gear (fiche 3.8) et un Program (fiche 3.9) passent par les mêmes trois temps — la
//! carte retirée de la main, le coût payé, la carte révélée — et ne diffèrent que par l'entrée. Un Gear (fiche 3.8)
//! est équipé à son porteur, le second identifiant de l'action ([`super::gear::equip`]) ; un Program rend « non porté »
//! (fiche 3.9). Équiper un Gear dont une ligne héritée n'est pas exécutée la sauterait (`SkippedGenre::Equip`) : rendu
//! « non porté » ([`super::gear`]).
//!
//! <a id="ce-qui-n-est-pas-porte"></a>
//! **Ce que l'entrée déclencherait n'est pas de cette fiche** : le PHP, après avoir posé la carte, écrit les marques
//! « your first … each turn » (`Gestures::played()`), rend en attente le `{Play}` de la carte (`Triggering::reach()`),
//! fait entendre l'évènement `play` (`Triggering::heard()`), puis `spend` pour chaque Legend qui a payé
//! (`Triggering::spent()`). Chacun de ces temps peut changer l'état ou remplir `skipped`. Ce port les RECONNAÎT sans
//! les exécuter et rend alors « non porté », la fiche nommée ; quand aucun ne peut rien faire, l'état est celui du PHP,
//! `skipped` vide (une Unit n'a ni texte de Program ni texte de Gear, `PlayACard::skipped()`).
//!
//! | Temps PHP | Reconnu ici quand | Fiche |
//! |---|---|---|
//! | `Gestures::played()` | une carte de la partie imprime « your first … each turn » du type joué | 3.25 |
//! | `Triggering::reach(Play)` | la carte imprime `{Play}` (`Characteristics::$play`) | 3.29 |
//! | `heard(play)` | une carte de l'état d'après POURRAIT entendre « you play a Unit » ou « … a Gear » ([`heard`](super::heard)) | 3.29 |
//! | `spent($paid)` | une Legend a payé et une carte de l'état d'après POURRAIT entendre qu'elle est dépensée (une ligne qui veut une cible équipée, seulement si cette Legend porte un Gear) | 3.29 |
//!
//! Les déclencheurs créés par un effet (`effects.delayed`, `Awaited`) n'attendent, dans le corpus, que `fight`,
//! `win_fight`, `lose_fight` (« the next time ») et les verbes d'une condition « depuis la résolution » (`steal`,
//! `fight`) : ni `play` ni `spend`, ce port n'a rien à en lire.
//!
//! Pour un Gear, `spent($paid)` est lu sur l'état d'APRÈS l'équipement, comme en PHP : le Gear qui vient d'être équipé
//! à une Legend qui a payé entend qu'elle est dépensée (« When this Unit or Legend is spent »).

use crate::cards::ast::CardType;
use crate::fact::Fact;
use crate::pay::{Payment, Spent, spend};
use crate::referee::NotPorted;
use crate::state::{GameState, Readiness};

use super::gear::{equip, skips_on_equip};
use super::heard::{may_hear_a_payment, may_hear_a_play};
use super::index;
use super::play_rules::{book, characteristics, cost, in_hand, type_name};

/// `Turn\Played` : l'état que la conséquence laisse et les cartes qui ont payé, dans l'ordre où elles ont été
/// dépensées. `skipped` est toujours vide ici : un état qui en remplirait un est « non porté ».
pub(crate) struct Played {
    pub state: GameState,
    pub paid: Vec<String>,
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
    if printed.card_type != CardType::Unit && printed.card_type != CardType::Gear {
        return Err(NotPorted::new(format!(
            "l'entrée d'un {} joué de la main (fiche 3.9)",
            type_name(printed.card_type)
        )));
    }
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

    // `enter()` : révélée, puis selon son type — une Unit dernière du terrain, prête, avec Lag ; un Gear dernier de la
    // zone de son porteur (`PlayACard::equip()`, fiche 3.8).
    let mut revealed = card;
    revealed.face_up = true;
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

    let mut after = state.clone();
    after.seats[index(seat)] = owner;
    if printed.play {
        return Err(NotPorted::new(format!(
            "le {{Play}} de `{}` (`Triggering::reach()`, fiche 3.29)",
            revealed.card
        )));
    }
    if let Some(listener) = may_hear_a_play(&after, seat, printed.card_type, printed.color.as_deref()) {
        return Err(NotPorted::new(format!(
            "l'évènement `play` que `{listener}` pourrait entendre (`Triggering::heard()`, fiche 3.29)"
        )));
    }
    // `spent($paid)` : seule une pièce du terrain ou du Legends area entend qu'elle est dépensée — ici une Legend.
    // Lu sur l'état d'après, comme en PHP : un Gear vient peut-être d'être équipé à une Legend qui a payé.
    if let Some(listener) = may_hear_a_payment(&after, seat, &paid) {
        return Err(NotPorted::new(format!(
            "une Legend dépensée que `{listener}` pourrait entendre (`Triggering::spent()`, fiche 3.29)"
        )));
    }

    Ok(Played { state: after, paid })
}
