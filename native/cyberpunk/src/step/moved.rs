//! Ce qu'un pas ou une réponse a changé, lu des deux états qu'il sépare — les lectures privées de `CyberpunkStepView`.
//! Chaque liste suit l'ordre des sièges, puis des zones, de l'état d'après.

use crate::invariants::{all_cards, held_cards, instances, seat, value, zone_of};
use crate::ordered::Ordered;
use crate::request::designation;
use crate::state::{CardInstance, DieIdentity, EffectInstance, GameState, Readiness};

/// `turned()` : les cartes que le pas a changées ainsi, `changed(ce qu'elle était, ce qu'elle est)`.
pub fn turned(
    before: &GameState,
    after: &GameState,
    changed: impl Fn(&CardInstance, &CardInstance) -> bool,
) -> Vec<String> {
    let mut turned = Vec::new();
    for (was, is) in before.seats.iter().zip(&after.seats) {
        for card in all_cards(is) {
            // Une identité n'est qu'une fois dans un siège ; la dernière, comme la table que le PHP remplit.
            let earlier = all_cards(was).filter(|one| one.id == card.id).last();
            if earlier.is_some_and(|earlier| changed(earlier, card)) {
                turned.push(card.id.clone());
            }
        }
    }

    turned
}

/// `readied()` (8.6.3) : les cartes dépensées qui sont prêtes.
pub fn readied(before: &GameState, after: &GameState) -> Vec<String> {
    turned(before, after, |was, is| {
        was.state == Some(Readiness::Spent) && is.state == Some(Readiness::Ready)
    })
}

/// `spent()` (7.7.4) : les Legends que le pas a dépensées, dans leur seule zone.
pub fn spent(before: &GameState, after: &GameState) -> Vec<String> {
    let mut spent = Vec::new();
    for (was, is) in before.seats.iter().zip(&after.seats) {
        for card in &is.zones.legends {
            let earlier = was.zones.legends.iter().find(|one| one.id == card.id);
            let already = earlier.is_some_and(|earlier| earlier.state == Some(Readiness::Spent));
            if card.state == Some(Readiness::Spent) && !already {
                spent.push(card.id.clone());
            }
        }
    }

    spent
}

/// `drawn()` : par siège dont la main a grandi, les identités qui y sont entrées.
pub fn drawn(before: &GameState, after: &GameState) -> Vec<(i64, Vec<String>)> {
    let mut drawn = Vec::new();
    for index in [0, 1] {
        let had = hand(before, index);
        let new: Vec<String> = hand(after, index).into_iter().filter(|id| !had.contains(id)).collect();
        if !new.is_empty() {
            drawn.push((index, new));
        }
    }

    drawn
}

pub fn hand(state: &GameState, index: i64) -> Vec<String> {
    seat(state, index)
        .zones
        .hand
        .iter()
        .map(|card| card.id.clone())
        .collect()
}

/// `pending()` (11.24.2) : les effets que le pas a mis en attente, dans leur ordre d'arrivée.
pub fn pending(before: &GameState, after: &GameState) -> Vec<Ordered> {
    let had: Vec<i64> = instances(before).iter().map(|effect| effect.id).collect();
    let new = after.effects.pending.iter().filter(|one| !had.contains(&one.id));

    new.map(effect).collect()
}

/// `{effect, card, printed, line}` : un effet nommé, sa source et sa ligne.
pub fn effect(effect: &EffectInstance) -> Ordered {
    Ordered::object([
        ("effect", effect.id.into()),
        ("card", effect.source.id.as_str().into()),
        ("printed", effect.source.card.as_str().into()),
        ("line", effect.line.into()),
    ])
}

/// `rolled()` (8.6.5.2) : le dernier dé du Gig area, celui que le jet y a posé, et le rang de son tirage parmi ceux des dés.
pub fn rolled(before: &GameState, after: &GameState, index: i64) -> Ordered {
    let placed = seat(after, index).zones.gig.last();
    let named = |owner, shape| designation::die(&DieIdentity { owner, shape });

    Ordered::object([
        (
            "die",
            placed
                .map_or_else(String::new, |die| named(die.owner, die.shape))
                .into(),
        ),
        ("value", placed.map(|die| die.value).into()),
        ("rank", before.random_draws.dice.into()),
    ])
}

/// `called()` (11.14.1.3) : la Legend appelée, dans l'orientation qu'elle a gardée.
pub fn called(after: &GameState, index: i64, legend: &str) -> Ordered {
    let card = seat(after, index).zones.legends.iter().find(|card| card.id == legend);
    let state = card.and_then(|card| card.state);

    Ordered::object([
        ("card", legend.into()),
        ("state", state.map(|state| value(&state)).into()),
    ])
}

/// `played()` : la carte jouée, là où la réponse l'a laissée.
pub struct Played<'a> {
    id: &'a str,
    /// `None` : tenue par ses effets seuls, un Program qui se résout (4.14.2).
    pub zone: Option<&'static str>,
    pub card: Option<CardInstance>,
    gears: Vec<String>,
}

impl<'a> Played<'a> {
    pub fn of(after: &GameState, index: i64, id: &'a str) -> Played<'a> {
        let owner = seat(after, index);
        let zone = zone_of(owner, id);
        let card = match zone {
            Some(_) => all_cards(owner).find(|card| card.id == id).cloned(),
            None => held_cards(after).into_iter().find(|card| card.id == id),
        };
        // Un Gear est dans la zone de son porteur (11.9.1.3).
        let equipped = |card: &&CardInstance| card.equipped_to.as_deref() == Some(id);
        let gears = all_cards(owner)
            .filter(equipped)
            .filter(|gear| zone_of(owner, &gear.id) == zone);

        Played {
            id,
            zone,
            gears: gears.map(|gear| gear.id.clone()).collect(),
            card,
        }
    }

    pub fn holder(&self) -> Option<&str> {
        self.card.as_ref()?.equipped_to.as_deref()
    }

    pub fn written(&self) -> Ordered {
        let card = self.card.as_ref();
        let state = card.and_then(|card| card.state);

        Ordered::object([
            ("card", self.id.into()),
            ("printed", card.map(|card| card.card.slug()).into()),
            ("zone", self.zone.into()),
            ("state", state.map(|state| value(&state)).into()),
            ("lag", card.is_some_and(|card| card.lag).into()),
            ("holder", self.holder().into()),
            ("gears", self.gears.clone().into()),
        ])
    }
}
