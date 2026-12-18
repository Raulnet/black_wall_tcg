//! `Turn\PlayACard::legend()` puis `soloed()` (fiche 3.11) : la conséquence de `play_legend` (4.5) et de `go_solo`
//! (11.29.1) — une Legend face visible du Legends area jouée au field, où elle est aussi une Unit (4.2.1, ADR 0802).
//!
//! Cinq temps, dans l'ordre du PHP :
//!
//! 1. **le coût payé** par [`pay::spend`] sur le siège tel qu'il est : `play_legend` paie le coût imprimé **sans
//!    elle-même** (`$except`, la Legend jouée ne paie pas pour elle-même, fiche E8/1.5) ; `go_solo` paie [le coût de
//!    `GoSoloRules`](super::go_solo_rules#le-cout) **la Legend elle-même comprise** (FAQ A10 : elle peut être dépensée
//!    pour payer son propre {Go Solo}) ;
//! 2. **la Legend et ses Gears équipés quittent le Legends area** (`$moves` : son identité ou `equippedTo` la sien),
//!    posés DERNIERS du field dans leur ordre (4.12) ; la Legend avec Lag, dans l'orientation que le paiement lui a
//!    laissée pour `play_legend` (4.5.1, FAQ A24 — pas « prête »), **prête** pour `go_solo` (FAQ A9) ; un Gear suit
//!    sans orientation propre ;
//! 3. **« It can attack this turn »** (`go_solo` seul, `soloed()`) : une entrée de `effects.lasting` qui nomme la
//!    Legend, son nœud le mot-clef `go_solo` de sa propre ligne (`keywords.N`, contrat 1.10), durée `this_turn` —
//!    lue par `Persistents::soloed()` et par l'attaque portée (fiche 3.12), finie avec le tour ;
//! 4. **ce que l'entrée déclencherait** : le `{Play}` de la Legend (`Triggering::reach(SkippedGenre::Play, [$legend])`),
//!    puis l'évènement `play` (`Triggering::heard()`) et `spend` pour chaque Legend qui a payé
//!    (`Triggering::spent($paid)`). Ce port les RECONNAÎT sans les exécuter et rend alors « non porté » (fiche 3.29) ;
//!    quand aucun ne peut rien faire, l'état est celui du PHP, la demande `main_phase` reste ouverte
//!    (`Reached::closed()` ne la ferme que si un effet devient en attente) et `skipped` est vide. Une Legend du field
//!    est aussi une Unit pour ces lectures (4.2.1, ADR 0802) : c'est [`heard::may_hear_a_legend_played`] qui le
//!    relève, et [`heard::may_hear_a_payment`] lit les payeurs au field comme au Legends area.
//!
//! « If it leaves the field, remove it from the game » est 4.4.1 pour toute Legend (`Moves`, `Defeat`) : pas un temps
//! de cette conséquence.

use crate::fact::Fact;
use crate::pay::{Payment, Spent, spend};
use crate::referee::NotPorted;
use crate::request::ActionKind;
use crate::state::{EffectDuration, EffectSource, GameState, LastingEffect, Readiness, ZoneKind};

use super::go_solo_rules::{cost as solo_cost, go_solo_line};
use super::heard::{may_hear_a_legend_played, may_hear_a_payment};
use super::index;
use super::play::Played;
use super::play_rules::{book, characteristics};

/// `PlayACard::consequence()` d'un fait accepté `play_legend` ou `go_solo` — jugé avant par
/// [`legend_refusal`](super::play_rules::legend_refusal) ou [`refusal`](super::go_solo_rules::refusal) : la Legend
/// est face visible au Legends area du siège, son coût (imprimé, ou celui de {Go Solo}) se paie en entier.
pub(crate) fn consequence(state: &GameState, fact: &Fact) -> Result<Played, NotPorted> {
    let seat = fact.seat();
    let solo = fact.option() == ActionKind::GoSolo;
    let id = fact
        .designates()
        .first()
        .ok_or_else(|| NotPorted::new("un fait de jeu qui ne désigne aucune Legend".to_owned()))?;
    let owner = &state.seats[index(seat)];
    // `Board::card(…, ZoneKind::Legends, $id) ?? throw` : la Legend telle qu'elle est AVANT le paiement.
    let legend = super::call_rules::legend(&owner.zones.legends, id)
        .ok_or_else(|| NotPorted::new(format!("{id}, absente du Legends area du siège {seat}")))?
        .clone();
    let printed = characteristics(&legend.card)?;
    // `(int) $printed->cost` : le jugement a refusé un coût `null` (4.5.3), il ne vaut donc jamais 0 ici.
    let printed_cost = printed.cost.unwrap_or_default();
    // `play_legend` paie le coût imprimé sans elle-même ; `go_solo` paie [le coût de `GoSoloRules`](super::go_solo_rules#le-cout),
    // elle-même comprise.
    let cost = if solo {
        solo_cost(state, seat, id, printed_cost)?
    } else {
        printed_cost
    };
    let except = if solo { None } else { Some(id.as_str()) };
    let book = book()?;
    let (mut owner, paid) = spend(&Payment::new(book), owner, cost, except).map_err(|spent| match spent {
        Spent::Short(message) | Spent::Unreadable(message) => NotPorted::new(format!("le paiement ({message})")),
    })?;

    // `$moves` : la Legend et chaque Gear qui lui est équipé ; `$entering` : la Legend avec Lag (prête pour un
    // {Go Solo}), un Gear tel quel ; posés derniers du field, dans l'ordre du Legends area.
    let moves = |card: &crate::state::CardInstance| card.id == *id || card.equipped_to.as_deref() == Some(id.as_str());
    let entering: Vec<crate::state::CardInstance> = owner
        .zones
        .legends
        .iter()
        .filter(|card| moves(card))
        .map(|card| {
            let mut entering = card.clone();
            if entering.id == *id {
                entering.lag = true;
                if solo {
                    entering.state = Some(Readiness::Ready);
                }
            }
            entering
        })
        .collect();
    owner.zones.legends.retain(|card| !moves(card));
    owner.zones.field.extend(entering);

    let mut after = state.clone();
    after.seats[index(seat)] = owner;
    if solo {
        // `soloed()` : « It can attack this turn », un effet à durée au nœud `keywords.N` de sa propre ligne. Le
        // jugement a vérifié que la ligne existe ; le PHP lèverait sinon.
        let (line, at) = go_solo_line(&legend.card)?
            .ok_or_else(|| NotPorted::new(format!("{} n'imprime pas {{Go Solo}} (le PHP lève)", legend.card)))?;
        after.effects.lasting.push(LastingEffect {
            source: EffectSource {
                id: legend.id.clone(),
                card: legend.card.clone(),
                owner: legend.owner,
                seat: Some(seat),
                zone: Some(ZoneKind::Field),
                face_up: true,
                power: None,
            },
            controller: seat,
            line,
            at: format!("keywords.{at}"),
            cards: vec![legend.id.clone()],
            amount: None,
            duration: EffectDuration::ThisTurn,
            while_: None,
            turn: state.turn,
        });
    }

    // `Triggering::reach($entered, SkippedGenre::Play, [$legend])` : le {Play} de la Legend, lu par son slug.
    if printed.play {
        return Err(NotPorted::new(format!(
            "le {{Play}} de `{}` (`Triggering::reach()`, fiche 3.29)",
            legend.card
        )));
    }
    // `Triggering::heard()` de l'évènement `play` : une Legend du field est aussi une Unit (4.2.1, ADR 0802).
    if let Some(listener) = may_hear_a_legend_played(&after, seat, printed.color.as_deref()) {
        return Err(NotPorted::new(format!(
            "l'évènement `play` que `{listener}` pourrait entendre (`Triggering::heard()`, fiche 3.29)"
        )));
    }
    // `Triggering::spent($paid)` : seule une pièce du field ou du Legends area entend qu'elle est dépensée — parmi
    // les payeurs, une Legend, y compris celle qui a payé son propre {Go Solo} et vient d'entrer au field.
    if let Some(listener) = may_hear_a_payment(&after, seat, &paid) {
        return Err(NotPorted::new(format!(
            "une Legend dépensée que `{listener}` pourrait entendre (`Triggering::spent()`, fiche 3.29)"
        )));
    }

    Ok(Played { state: after, paid })
}
