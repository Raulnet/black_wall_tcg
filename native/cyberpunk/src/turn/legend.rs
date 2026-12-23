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
//! 4. **ce que l'entrée déclenche** (fiche 3.29) : le `{Play}` de la Legend (`Triggering::reach(SkippedGenre::Play,
//!    [$legend])`, la copie d'AVANT le paiement passée au reach), puis — si la Legend se tient quelque part —
//!    l'évènement `play` (`Triggering::heard()`) et `spend` pour chaque Legend qui a payé
//!    (`Triggering::spent($paid)`), sur l'état que le temps précédent a laissé. Un effet rendu en attente ferme la
//!    demande (`Reached::closed()`, 10.11.1) ; une ligne non exécutée rencontrée reste sautée et nommée. Une Legend du
//!    field est aussi une Unit pour ces lectures (4.2.1, ADR 0802).
//!
//! « If it leaves the field, remove it from the game » est 4.4.1 pour toute Legend (`Moves`, `Defeat`) : pas un temps
//! de cette conséquence.

use std::collections::BTreeMap;

use crate::effect::event::seen::Seen;
use crate::effect::persistent::Question;
use crate::fact::Fact;
use crate::pay::{Payment, Spent, pay};
use crate::referee::NotPorted;
use crate::request::ActionKind;
use crate::state::{EffectDuration, EffectSource, GameState, LastingEffect, Readiness, ZoneKind};
use crate::turn::skipped::SkippedGenre;

use super::go_solo_rules::{cost as solo_cost, go_solo_line};
use super::index;
use super::play::{Played, events};
use super::play_rules::{book, characteristics};
use super::triggering::Triggering;

/// `PlayACard::consequence()` d'un fait accepté `play_legend` ou `go_solo` — jugé avant par
/// [`legend_refusal`](super::play_rules::legend_refusal) ou [`refusal`](super::go_solo_rules::refusal) : la Legend
/// est face visible au Legends area du siège, son coût (imprimé, ou celui de {Go Solo}) se paie en entier.
pub(crate) fn consequence(mut state: GameState, fact: &Fact) -> Result<Played, NotPorted> {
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
        solo_cost(
            &Question::of(&state, super::play_rules::book()?),
            seat,
            id,
            printed_cost,
        )?
    } else {
        printed_cost
    };
    let except = if solo { None } else { Some(id.as_str()) };
    let book = book()?;
    let owner = &mut state.seats[index(seat)];
    let paid = pay(&Payment::new(book), owner, cost, except).map_err(|spent| match spent {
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

    if solo {
        // `soloed()` : « It can attack this turn », un effet à durée au nœud `keywords.N` de sa propre ligne. Le
        // jugement a vérifié que la ligne existe ; le PHP lèverait sinon.
        let (line, at) = go_solo_line(&legend.card)?
            .ok_or_else(|| NotPorted::new(format!("{} n'imprime pas {{Go Solo}} (le PHP lève)", legend.card)))?;
        let turn = state.turn;
        state.effects.lasting.push(LastingEffect {
            source: EffectSource {
                id: legend.id.clone(),
                card: legend.card.slug().to_owned(),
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
            turn,
        });
    }

    let triggering = Triggering::new(book);
    // `Triggering::reach($entered, SkippedGenre::Play, [$legend])` : le {Play} de la Legend — la copie d'AVANT le
    // paiement passée au reach, lue sur l'état où elle est entrée au field.
    let mut reached = triggering.reach(state, SkippedGenre::Play, &[legend], None, &BTreeMap::new())?;
    // `$played = $this->triggering->seen($reached->state, $id)` puis `events()` — seulement si la Legend se tient
    // quelque part (`null === $played ? $reached : …` en PHP).
    if let Some(played) = Seen::of(&reached.state, id)? {
        reached = events(&triggering, reached, seat, played, &paid)?;
    }
    let skipped = reached.skipped.clone();

    Ok(Played {
        state: reached.closed(),
        paid,
        skipped,
    })
}
