//! `Effect\Lasting::kept()` (E8/2.15, ancre `une-piece-partie`) : **une carte qui quitte le terrain et le Legends area
//! n'est plus modifiée**. Elle est retirée de chaque effet à durée qui la nommait, et un effet qui ne nomme plus aucune
//! carte prend fin. Une carte tenue par ses seuls effets (un Program en résolution, 4.14.2, `HeldCards`) n'est pas
//! partie. L'arbitre PHP l'applique après chaque pas et chaque réponse (`Referee::kept()`), et le Rust de même.
//!
//! `attacked()` est porté par la fiche 3.12 ; `fought()` par la fiche 3.14 ; `ended()` par la fiche 3.29, dans les
//! pas `start_of_turn_effects` et `end_of_turn_effects` qui l'appellent : les quatre méthodes de `Lasting` sont
//! portées, il n'en reste aucune.

use crate::cards::ast::Duration;
use crate::invariants::{held_cards, zone_of};
use crate::referee::EndedEffect;
use crate::state::{EffectDuration, GameState};

/// L'état dont chaque effet à durée ne nomme plus que des cartes en jeu ou tenues ; l'état tel quel quand aucune
/// n'est partie — le PHP rend alors le MÊME objet, et l'écriture est donc la même.
pub fn kept(mut state: GameState) -> GameState {
    if state.effects.lasting.is_empty() {
        return state;
    }
    let held: Vec<String> = held_cards(&state).into_iter().map(|card| card.id).collect();
    let in_play = |id: &str| {
        state
            .seats
            .iter()
            .any(|seat| matches!(zone_of(seat, id), Some("field") | Some("legends")))
    };
    let kept_cards: Vec<Vec<String>> = state
        .effects
        .lasting
        .iter()
        .map(|effect| {
            let still = |id: &&String| in_play(id) || held.contains(id);
            effect.cards.iter().filter(still).cloned().collect()
        })
        .collect();

    // Un effet dont toutes les cartes sont parties prend fin ; un effet qui n'en nommait aucune (`cards: []`) reste.
    let lasting = std::mem::take(&mut state.effects.lasting);
    state.effects.lasting = lasting
        .into_iter()
        .zip(kept_cards)
        .filter_map(|(mut effect, cards)| {
            if cards == effect.cards {
                return Some(effect);
            }
            effect.cards = cards;
            (!effect.cards.is_empty()).then_some(effect)
        })
        .collect();

    state
}

/// `Lasting::attacked()` (E8/2.23.2, fiche 3.12) : « the next time this Unit attacks this turn » est arrivé — chaque
/// effet `next_time_this_turn` qui nomme l'attaquant prend fin, sauf ceux qu'un déclencheur créé a bornés (leur place
/// est de la forme `effects.N.effects.M`), qui finissent à son combat (`Lasting::fought()`, fiche 3.14).
pub fn attacked(mut state: GameState, attacker: &str) -> GameState {
    state.effects.lasting.retain(|lasting| {
        lasting.duration != EffectDuration::NextTimeThisTurn
            || bounded(&lasting.at)
            || !lasting.cards.iter().any(|card| card == attacker)
    });

    state
}

/// `preg_match('/^effects\.\d+\.effects\.\d+$/', $at)` : deux places `effects.N` l'une dans l'autre, rien d'autre.
fn bounded(at: &str) -> bool {
    let parts: Vec<&str> = at.split('.').collect();
    let number = |part: &str| !part.is_empty() && part.bytes().all(|byte| byte.is_ascii_digit());
    matches!(parts.as_slice(), ["effects", n, "effects", m] if number(n) && number(m))
}

/// `Lasting::fought()` (E8/2.23.3, ADR 0702, fiche 3.14) : « the next time a rival Unit fights this turn » est
/// arrivé — chaque effet `next_time_this_turn` qu'un déclencheur créé a BORNÉ (sa place est de la forme
/// `effects.N.effects.M`) et qui nomme l'un des combattants prend fin une fois le combat fought, après y avoir
/// appliqué pendant lui. Les autres durées, les effets non bornés (endus à l'attaque, [`attacked`]) et ceux qui ne
/// nomment aucun combattant sont conservés ; rien retiré, l'état est tel quel.
pub fn fought(mut state: GameState, fighters: &[&str]) -> GameState {
    state.effects.lasting.retain(|lasting| {
        lasting.duration != EffectDuration::NextTimeThisTurn
            || !bounded(&lasting.at)
            || !lasting.cards.iter().any(|card| fighters.contains(&card.as_str()))
    });

    state
}

/// `Lasting::ended()` (E8/2.15, fiche 3.29) : les effets à durée qui finissent au moment que `$duration` nomme —
/// à `until_your_next_turn`, ceux que `$seat` contrôle et qui ont commencé avant ce tour ; à `this_turn`, chaque
/// effet `this_turn`, `turn_played` et `next_time_this_turn`, et les `next_turn` commencés avant ce tour. Rend
/// l'état et chaque effet fini, dans l'ordre des `effects.lasting`.
pub fn ended(mut state: GameState, duration: EffectDuration, seat: i64) -> (GameState, Vec<EndedEffect>) {
    let turn = state.turn;
    let mut ended = Vec::new();
    state.effects.lasting.retain(|lasting| {
        let over = ends(lasting, duration, seat, turn);
        if over {
            ended.push(EndedEffect {
                source: lasting.source.id.clone(),
                card: lasting.source.card.clone(),
                cards: lasting.cards.clone(),
                duration: lasting.duration.as_str(),
            });
        }

        !over
    });

    (state, ended)
}

/// `Lasting::ENDED` : les durées qu'un gestionnaire peut donner, parce que [`ends`] les fait finir.
/// `during_your_turn` n'en est pas : seule une ligne persistante la lit.
pub const ENDED: [Duration; 4] = [
    Duration::ThisTurn,
    Duration::UntilYourNextTurn,
    Duration::TurnPlayed,
    Duration::NextTurn,
];

/// `Lasting::ends()` — l'effet finit-il au moment `$moment`.
fn ends(lasting: &crate::state::LastingEffect, moment: EffectDuration, seat: i64, turn: i64) -> bool {
    if moment == EffectDuration::UntilYourNextTurn {
        return lasting.duration == moment && lasting.controller == seat && lasting.turn < turn;
    }

    match lasting.duration {
        EffectDuration::ThisTurn | EffectDuration::TurnPlayed | EffectDuration::NextTimeThisTurn => {
            moment == EffectDuration::ThisTurn
        }
        EffectDuration::NextTurn => moment == EffectDuration::ThisTurn && lasting.turn < turn,
        _ => false,
    }
}

#[cfg(test)]
mod tests {
    use super::bounded;

    #[test]
    fn une_place_bornee_est_deux_effets_l_un_dans_l_autre() {
        assert!(bounded("effects.0.effects.1"));
        assert!(bounded("effects.12.effects.0"));
        assert!(!bounded("effects.0"));
        assert!(!bounded("effects.0.options.0.effects.0"));
        assert!(!bounded("effects.0.effects."));
        assert!(!bounded("keywords.0"));
    }
}
