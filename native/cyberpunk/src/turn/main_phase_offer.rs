//! `Request\Turn\TurnOffer::offer()` pour la demande `main_phase` (fiche 4.1) : l'offre ENTIÈRE de la Main Phase —
//! les candidats de chacune de ses sept règles, dans l'ordre du PHP, gardés quand le `refusal()` de la règle rend
//! `null`, puis triés par identifiant par [`Offer::new`].
//!
//! **Une seule version de chaque refus.** Les refus appelés sont ceux des fiches 3.6 à 3.28
//! ([`super::sell_rules`], [`super::call_rules`], [`super::play_rules`], [`super::go_solo_rules`],
//! [`super::activate_rules`], [`super::attack_rules`], [`super::pass_rules`]) : cette fiche n'en écrit aucune
//! seconde version, elle énumère les candidats que le PHP énumère (`candidates()`) et laisse chaque refus décider.
//! Une branche `Err(Guard)` d'un refus arrête l'offre ENTIÈRE, comme une levée du PHP interrompt
//! `TurnOffer::offer()` : l'offre étant comparée à l'octet, elle ne se sert pas incomplète.
//!
//! Les candidats, règle par règle (`TurnOffer.php:100-107`) :
//!
//! | Règle | `candidates()` du PHP | Ici |
//! |---|---|---|
//! | `SellRules` | chaque carte de la main | [`super::sell_rules::refusal`] |
//! | `CallRules` (`call_legend`) | les corps du Legends area (`Board::bodies()`, face cachée ou non : le refus filtre) | [`super::call_rules::refusal`] |
//! | `PlayRules` | chaque carte de la main selon son type lu (le PHP lève sur un slug inconnu) — Gear croisé avec chaque porteur de [`super::gear::holders`] —, puis `play_legend` par corps du Legends area | [`super::play_rules::refusal`], [`super::play_rules::legend_refusal`] |
//! | `GoSoloRules` | les corps du Legends area | [`super::go_solo_rules::refusal`] |
//! | `ActivateRules` | le terrain PUIS le Legends area, chaque carte face visible **Gear équipé compris**, chaque ligne de genre `activated` | [`super::activate_rules::refusal`] |
//! | `AttackRules` | chaque corps du terrain × (chaque corps du terrain adverse, puis son Gig area) | [`super::attack_rules::candidates`], [`super::attack_rules::refusal`] |
//! | `PassRules` | `pass_turn` nu | [`super::pass_rules::refusal`] |
//!
//! Le tri final est celui des octets des identifiants (`ksort(SORT_STRING)`), déjà fait par [`Offer::new`] : l'ordre
//! des règles ne change pas la sortie. Une offre vide lève en PHP (`Offer.php:73`) — impossible en pratique :
//! `pass_turn` n'est refusé (2.1) que quand une attaque est acceptée, qui est alors dans l'offre.

use crate::cards::ast::{CardType, LineGenre};
use crate::effect::ability;
use crate::effect::persistent::Question;
use crate::referee::Guard;
use crate::request::{ActionKind, LegalAction, Offer, PendingRequest, designation};
use crate::state::{CardInstance, GameState};

use super::index;
use super::play_rules::characteristics;

/// `TurnOffer::offer()` pour `main_phase` : l'offre entière, servie ou arrêtée entière par une garde.
pub(crate) fn offer(state: &GameState, request: &PendingRequest) -> Result<Offer, Guard> {
    let seat = request.seat;
    let owner = &state.seats[index(seat)];
    let book = super::play_rules::book()?;
    // Une offre est une question : les effets persistants s'y lisent une fois (E13/2.6).
    let question = Question::of(state, book);
    let mut legal: Vec<LegalAction> = Vec::new();

    // `SellRules::candidates()` : chaque carte de la main.
    for card in &owner.zones.hand {
        let action =
            LegalAction::new(ActionKind::SellForTurn, vec![card.id.clone()]).expect("une carte de la main désignée");
        if super::sell_rules::refusal(state, seat, &action, book)?.is_none() {
            legal.push(action);
        }
    }
    // `CallRules::candidates()` : les corps du Legends area (`Board::bodies()`).
    for card in bodies(&owner.zones.legends) {
        let action = LegalAction::new(ActionKind::CallLegend, vec![card.id.clone()]).expect("une Legend désignée");
        if super::call_rules::refusal(&question, seat, &action)?.is_none() {
            legal.push(action);
        }
    }
    // `PlayRules::candidates()` : le type de CHAQUE carte de la main est lu (le PHP lève sur un slug inconnu),
    // un Gear est croisé avec chaque porteur de `holders()`, puis `play_legend` par corps du Legends area.
    let holders: Vec<String> = super::gear::holders(owner).map(|card| card.id.clone()).collect();
    for card in &owner.zones.hand {
        let printed = characteristics(&card.card)?;
        match printed.card_type {
            CardType::Unit => {
                let action = LegalAction::new(ActionKind::PlayUnit, vec![card.id.clone()]).expect("une Unit désignée");
                if super::play_rules::refusal(&question, seat, &action)?.is_none() {
                    legal.push(action);
                }
            }
            CardType::Program => {
                let action =
                    LegalAction::new(ActionKind::PlayProgram, vec![card.id.clone()]).expect("un Program désigné");
                if super::play_rules::refusal(&question, seat, &action)?.is_none() {
                    legal.push(action);
                }
            }
            CardType::Gear => {
                for holder in &holders {
                    let action = LegalAction::new(ActionKind::PlayGear, vec![card.id.clone(), holder.clone()])
                        .expect("un Gear et son porteur désignés");
                    if super::play_rules::refusal(&question, seat, &action)?.is_none() {
                        legal.push(action);
                    }
                }
            }
            CardType::Legend => {}
        }
    }
    for card in bodies(&owner.zones.legends) {
        let action = LegalAction::new(ActionKind::PlayLegend, vec![card.id.clone()]).expect("une Legend désignée");
        if super::play_rules::legend_refusal(state, seat, &action)?.is_none() {
            legal.push(action);
        }
    }
    // `GoSoloRules::candidates()` : les corps du Legends area.
    for card in bodies(&owner.zones.legends) {
        let action = LegalAction::new(ActionKind::GoSolo, vec![card.id.clone()]).expect("une Legend désignée");
        if super::go_solo_rules::refusal(&question, seat, &action)?.is_none() {
            legal.push(action);
        }
    }
    // `ActivateRules::candidates()` : le terrain puis le Legends area, chaque carte face visible — un Gear équipé
    // y compris, il est dans la zone de son porteur —, chaque ligne de genre `activated` (toutes : le refus filtre
    // par le registre d'exécution et l'héritage d'un Gear).
    for zone in [&owner.zones.field, &owner.zones.legends] {
        for card in zone {
            if !card.face_up {
                continue;
            }
            for line in ability::lines(book, &card.card)? {
                if line.genre != LineGenre::Activated {
                    continue;
                }
                let action = LegalAction::new(
                    ActionKind::Activate,
                    vec![card.id.clone(), designation::line(line.index)],
                )
                .expect("une carte et sa ligne désignées");
                if super::activate_rules::refusal(state, seat, &action)?.is_none() {
                    legal.push(action);
                }
            }
        }
    }
    // `AttackRules::candidates()` : chaque corps du terrain croisé avec chaque cible.
    for action in super::attack_rules::candidates(state, seat) {
        if super::attack_rules::refusal(&question, seat, &action)?.is_none() {
            legal.push(action);
        }
    }
    // `PassRules::candidates()` : `pass_turn` nu.
    let action = LegalAction::bare(ActionKind::PassTurn);
    if super::pass_rules::refusal(&question, seat, &action)?.is_none() {
        legal.push(action);
    }

    Offer::new(request.clone(), legal, None)
        .map_err(|invalid| Guard::invalid("inconsistent_offer", format!("l'offre de `main_phase` ({invalid})")))
}

/// `Board::bodies()` : les cartes de la zone qui ne sont pas un Gear équipé.
fn bodies(zone: &[CardInstance]) -> impl Iterator<Item = &CardInstance> {
    zone.iter().filter(|card| card.equipped_to.is_none())
}
