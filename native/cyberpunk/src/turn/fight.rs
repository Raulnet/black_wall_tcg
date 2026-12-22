//! `Turn\Fight::step()` — le pas `fight` (9.16, 11.4, fiche 3.14) : l'attaquant et l'Unit qui défend comparent leur
//! power COURANTE ([`super::power`], 11.4.2.2) ; la plus haute gagne, l'autre perd (11.4.1.1, 11.4.1.1.1), des powers
//! égales font perdre les deux (11.4.1.2, 11.4.1.3). Un perdant est vaincu par l'Unit adverse ([`super::defeat`],
//! 11.4.2.3) — sauf si celle-ci a power 0, qui ne vainc personne (11.4.2.3.2) : deux Units de power 0 perdent toutes
//! les deux et restent. Puis l'attaque prend fin dans ce même pas (9.17, 9.21 → 9.24) : l'Unit qui défend a quitté le
//! terrain, plus d'attaque (9.13), et la demande `main_phase` se rouvre.
//!
//! **Ce que le pas entend est exécuté** (fiche 3.29), dans l'ordre du PHP : `Fight::compared()` entend `fight` puis
//! `win_fight`/`lose_fight` de chaque combattant — l'acteur le combattant, sa cible l'Unit adverse —, chaque côté sur
//! l'état que le précédent a laissé, AVANT toute défaite (FAQ A164) ; `Fight::defeated()` atteint chaque pièce vaincue
//! de son {DEFEATED} (`Triggering::reach()`, la pièce et ses Gears tels qu'ils ÉTAIENT, contrôleur le siège dont le
//! terrain les tenait, power celle du terrain — 11.23.2, 11.23.3, 10.10.1) puis entend l'évènement `defeat`
//! (`Triggering::defeated()`, lu sur ce qu'elle était AVANT d'avoir bougé). Un effet rendu en attente garde la demande
//! fermée (`$pending + $byDefeat > 0`, 9.23, 9.24, 10.11.1) ; une ligne non exécutée rencontrée reste sautée et nommée.
//!
//! **Restent « non portés », chacun nommé par sa garde** : aucune garde de lecture ici — l'interdiction de
//! défaite, portée par une ligne persistante comme par un effet à durée, est lue par
//! [`super::restrictions`] ([`defeated_in_fight`], fiche 3.27) ; une forme de ligne persistante hors du
//! recensement suivi rend « non porté » avant d'atteindre la lecture (`check_served`, review 3.25).
//!
//! Les remplacements sont servis depuis la fiche 3.26 : des marques `effects.replaced` (`Fight::waiting()` puis
//! `resumed()` / `remainder()` : un remplacement décidé) et un remplacement rencontrant une défaite
//! (deadman-transmitter, jackie-welles-mama-s-favorite — `Replacements::pass()` / `met()`). Les lecteurs
//! persistants en jeu (combat gagné, power) sont lus depuis la fiche 3.25.
//!
//! L'interdiction de défaite est lue depuis la fiche 3.27 ([`defeated_in_fight`],
//! [`super::restrictions`]), portée par un effet à durée comme par une ligne persistante : le perdant
//! qu'elle couvre reste au terrain.
//!
//! Ce que le corpus ne produit pas (powers égales à zéro, une Legend vaincue, des Gears qui suivent, un modificateur
//! `while_fighting`) est produit par le vecteur déclaré (`tests/turn/fight-vector.php`).

use std::collections::BTreeMap;

use crate::cards::ast::Verb;
use crate::effect::event::occurrence::Occurrence;
use crate::effect::event::seen::Seen;
use crate::effect::lasting;
use crate::effect::replacement;
use crate::referee::{
    FightDefeated, ImposedStep, NotPorted, Powers, ReplacementOpened, Revealed, StepTaken, Unserved,
};
use crate::state::{CardInstance, FoughtFight, GameState, PendingRequest, ReplacedVerb, RequestKind};
use crate::turn::skipped::{SkippedEffect, SkippedGenre};

use super::play_rules::book;
use super::triggering::Triggering;
use super::{TurnStep, active, index, not_ported};
use super::{defeat, power};

/// `Fight::step()` — le pas `fight` d'une attaque en cours contre une Unit.
pub(crate) fn step(state: &GameState) -> Result<StepTaken, Unserved> {
    let Some(attack) = &state.attack else {
        return Err(not_ported("le pas `fight` sans attaque en cours (le PHP lève)"));
    };
    let Some(target) = attack.target.clone() else {
        return Err(not_ported(
            "le pas `fight` contre le Gig area : c'est le pas `steal` (garde défensive, aucune fiche)",
        ));
    };
    let attacker = attack.attacker.clone();
    let seat = active(state);
    let defending = 1 - seat;

    // `Fight::waiting()` puis `resumed()` : un perdant dont la défaite attend un remplacement — le pas
    // repris, le combat déjà fought, ses perdants toujours perdus (FAQ A73).
    let waiting = waiting(state, &[attacker.clone(), target.clone()]);
    if !waiting.is_empty() {
        return resumed(state, &waiting);
    }
    // `Restrictions::forbids('defeat', …)` dans `AttackReading::defeatedInFight()` : lu au moment de chaque
    // défaite, par [`defeated_in_fight`] (fiche 3.27) — avant les remplacements rencontrés (3.26), ordre du PHP.

    let book = book()?;
    let triggering = Triggering::new(book);

    // 11.4.2.2 : la power courante de chaque côté, lue UNE fois sur l'état d'arrivée — le `$sides` du PHP.
    let attacker_power = power::of(state, &attacker)?;
    let defender_power = power::of(state, &target)?;
    let sides = [
        (seat, attacker.clone(), attacker_power),
        (defending, target.clone(), defender_power),
    ];

    // `Fight::compared()` : chaque côté dans l'ordre [0, 1], sur l'état que le côté précédent a laissé.
    let mut compared = state.clone();
    let mut losers: Vec<(i64, String, bool)> = Vec::new();
    let mut pending = 0i64;
    let mut skipped: Vec<SkippedEffect> = Vec::new();
    for side in 0..2 {
        let (side_seat, id, side_power) = &sides[side];
        let (_, opposing_id, opposing_power) = &sides[1 - side];
        // `lost()` (11.4.1.2, 11.4.1.3, 11.4.1.4) : un effet qui dit qui gagne décide — « This Unit wins all
        // fights against CORPO Units » (`Gestures::winsFight()`, fiche 3.25) —, deux effets qui feraient gagner
        // chaque côté s'annulent et la power décide ; égale, les deux perdent. Lu sur l'état que le côté
        // précédent a laissé, comme le PHP.
        let wins = crate::effect::persistent::wins_fight(&compared, book, id, opposing_id)?;
        let loses = crate::effect::persistent::wins_fight(&compared, book, opposing_id, id)?;
        let lost = if wins != loses {
            loses
        } else {
            side_power <= opposing_power
        };
        // `fought()` : `seen()` de l'acteur et de sa cible sur l'état courant, puis `fight` entendu, puis
        // `win_fight`/`lose_fight` sur l'état que `fight` a laissé (E8/2.18, 11.4.2.2.1, FAQ A164, A244).
        let Some(actor) = Seen::of(&compared, id)? else {
            return Err(NotPorted::new(format!(
                "le combattant `{id}`, nulle part dans l'état (`Seen::of()` le nulle — le PHP bascule alors sur
                la lecture sautée du palier B, non portée)"
            ))
            .into());
        };
        let opposing = Seen::of(&compared, opposing_id)?;
        let fight = Occurrence {
            verb: Verb::Fight,
            seat: *side_seat,
            actor: Some(actor.clone()),
            target: opposing.clone(),
            dice: Vec::new(),
            keyword: None,
        };
        let heard = triggering.heard(&compared, &fight, None)?;
        let won = Occurrence {
            verb: if lost { Verb::LoseFight } else { Verb::WinFight },
            seat: *side_seat,
            actor: Some(actor),
            target: opposing,
            dice: Vec::new(),
            keyword: None,
        };
        let heard_on = heard.state.clone();
        let heard = heard.then(Some(triggering.heard(&heard_on, &won, None)?));
        compared = heard.state.clone();
        pending += heard.count;
        skipped.extend(heard.skipped);
        if lost {
            // 11.4.2.3.2 : un perdant n'est vaincu que si l'Unit adverse a une power strictement positive ;
            // `AttackReading::defeatedInFight()` demande ensuite à `Restrictions` si une interdiction de défaite
            // en vigueur le couvre (« can't be defeated », passive) ou couvre l'adversaire (« doesn't defeat »,
            // ADR 0702) — lue par le lecteur des restrictions (fiche 3.27), ligne persistante comprise.
            let defeats = *opposing_power > 0 && defeated_in_fight(&compared, id, *side_seat, opposing_id)?;
            losers.push((*side_seat, id.clone(), defeats));
        }
    }

    // `Fight::defeatAll()` : les défaites des perdants, leurs remplacements décidés d'abord (E8/2.21, 10.25) —
    // ceux qui n'en rencontrent aucun tout de suite, le premier rencontré ouvert.
    let actions: Vec<replacement::Action> = losers
        .iter()
        .filter(|(_, _, defeats)| *defeats)
        .map(|(seat, id, _)| replacement::Action::defeat(*seat, id))
        .collect();
    let pass = replacement::pass(&compared, &actions, book)?;
    let (mut after, defeated, on_defeat, by_defeat) = defeated(&pass.state, &pass.happen, &triggering)?;
    let mut opened: Option<ReplacementOpened> = None;
    if let (Some(mark), Some(for_action)) = (pass.open.clone(), pass.for_action.clone()) {
        let (opened_state, revealed) = replacement::open(&after, &mark, &for_action, book)?;
        after = opened_state;
        opened = Some(revealed);
    }
    skipped.extend(on_defeat);

    // E8/2.23.3, ADR 0702 : le combat fought, la borne est dépensée.
    after = lasting::fought(after, &[&attacker, &target]);

    let powers = Powers {
        attacker: attacker_power,
        defender: defender_power,
    };
    let losers: Vec<String> = losers.into_iter().map(|(_, id, _)| id).collect();
    if let Some(opened) = opened {
        // E8/2.21, 10.25 : la défaite d'un perdant attend son remplacement, l'attaque continue — le pas
        // reste `fight`, le remplacement montré dans `revealed`, les marques du combat retenue posées (1.15).
        let after = stamped(
            after,
            FoughtFight {
                attacker: attacker.clone(),
                target: target.clone(),
            },
        );
        return Ok(StepTaken {
            step: ImposedStep::Turn(TurnStep::Fight),
            seat: Some(seat),
            state: after,
            revealed: Revealed::Fight {
                powers,
                losers,
                defeated,
                replacement: Some(opened),
            },
            draws: Vec::new(),
            skipped,
        });
    }

    // 9.21 → 9.24 : `AttackReading::ended()` — l'attaque finie, la demande `main_phase` du joueur du tour rouverte —
    // puis `$pending + $byDefeat > 0 ? $ended->withRequest(null) : $ended` : fermée de nouveau si un effet est en
    // attente (9.23, 9.24, 10.11.1).
    after.attack = None;
    after.request = Some(PendingRequest {
        seat,
        kind: RequestKind::MainPhase,
    });
    if pending + by_defeat > 0 {
        after.request = None;
    }

    Ok(StepTaken {
        step: ImposedStep::Turn(TurnStep::Fight),
        seat: Some(seat),
        state: after,
        revealed: Revealed::Fight {
            powers,
            losers,
            defeated,
            replacement: None,
        },
        draws: Vec::new(),
        skipped,
    })
}

/// `Fight::defeated()` — chaque action, dans l'ordre, sa pièce vaincue puis ce qu'elle fait entendre — lus sur
/// l'état d'avant CETTE défaite (`$before`), les actions précédentes étant déjà jouées. Rend l'état, les pièces
/// vaincues, les effets sautés et combien d'effets sont en attente.
fn defeated(
    state: &GameState,
    actions: &[replacement::Action],
    triggering: &Triggering,
) -> Result<(GameState, Vec<FightDefeated>, Vec<SkippedEffect>, i64), Unserved> {
    let mut after = state.clone();
    let mut defeated: Vec<FightDefeated> = Vec::new();
    let mut skipped: Vec<SkippedEffect> = Vec::new();
    let mut by_defeat = 0i64;
    for action in actions {
        let action_seat = action.seat;
        let id = action.card.as_deref().unwrap_or_default();
        // `AttackReading::piece($state->seat($seat)->cards(ZoneKind::Field), $id)` : la pièce et les Gears qui lui
        // sont équipés, dans l'ordre de la zone, tels qu'ils ÉTAIENT ; `$power = $this->reading->power($state, $id)`.
        let piece: Vec<CardInstance> = after.seats[index(action_seat)]
            .zones
            .field
            .iter()
            .filter(|card| card.id == id || card.equipped_to.as_deref() == Some(id))
            .cloned()
            .collect();
        let piece_power = power::of(&after, id)?;
        let before = after.clone();
        let one = defeat::of(&after, action_seat, id)?;
        after = one.state;
        // `reach($state, SkippedGenre::Defeated, $piece, $seat, [$id => $power])` : sur l'état APRÈS le déplacement,
        // la copie d'avant passée au reach, contrôleur le siège dont le terrain la tenait (11.23.2, 11.23.3).
        let mut powers = BTreeMap::new();
        powers.insert(id.to_owned(), piece_power);
        let reached = triggering.reach(&after, SkippedGenre::Defeated, &piece, Some(action_seat), &powers)?;
        // `$reached->then($this->triggering->defeated($before, $reached->state, $id, 1 - $seat))` : l'évènement
        // `defeat` entendu, lu sur ce que la pièce ÉTAIT avant d'avoir bougé (10.10.1).
        let defeated_on = reached.state.clone();
        let reached = reached.then(triggering.defeated(&before, &defeated_on, id, 1 - action_seat)?);
        after = reached.state.clone();
        by_defeat += reached.count;
        skipped.extend(reached.skipped);
        defeated.push(FightDefeated {
            card: id.to_owned(),
            zone: one.zone,
            gears: one.gears,
        });
    }
    Ok((after, defeated, skipped, by_defeat))
}

/// `Fight::waiting()` — les perdants dont la défaite attend un remplacement (E8/2.21) : une marque nomme leur
/// défaite, et ils gisent encore au terrain.
fn waiting(state: &GameState, fighters: &[String]) -> Vec<replacement::Action> {
    let mut waiting = Vec::new();
    for id in fighters {
        let Some(seat) = replacement::controller_of(state, id) else {
            continue;
        };
        if crate::invariants::zone_of(&state.seats[index(seat)], id) != Some("field") {
            continue;
        }
        let action = replacement::Action::defeat(seat, id);
        if state.effects.replaced.iter().any(|mark| action.names(mark)) {
            waiting.push(action);
        }
    }
    waiting
}

/// `Fight::resumed()` (E8/2.21) : le combat a été fought et un perdant attend son remplacement — gagnants,
/// perdants et leurs déclencheurs restent ceux du combat (FAQ A73). Le remplacement suivant s'ouvre, ou, tous
/// décidés, les perdants non remplacés sont vaincus et l'attaque finit.
fn resumed(state: &GameState, waiting: &[replacement::Action]) -> Result<StepTaken, Unserved> {
    let book = book()?;
    let triggering = Triggering::new(book);
    let seat = active(state);
    let pass = replacement::pass(state, waiting, book)?;
    if let (Some(mark), Some(for_action)) = (pass.open.clone(), pass.for_action.clone()) {
        let (opened, revealed) = replacement::open(&pass.state, &mark, &for_action, book)?;
        // `self::fight($state)` : le combat en cours, ou celui que les marques ont retenu.
        let opened = match fight_of(state) {
            Some(fight) => stamped(opened, fight),
            None => opened,
        };
        let step = revealed.step();
        let controller = revealed.controller();
        return Ok(StepTaken {
            step: ImposedStep::Effect(step),
            seat: Some(controller),
            state: opened,
            revealed: replacement::revealed_opened(revealed),
            draws: Vec::new(),
            skipped: Vec::new(),
        });
    }
    let (after, defeated, skipped, pending) = defeated(&pass.state, &pass.happen, &triggering)?;
    let cleared = replacement::cleared(&after, waiting);
    let mut ended = ended(cleared, seat);
    if pending > 0 {
        ended.request = None;
    }
    Ok(StepTaken {
        step: ImposedStep::Turn(TurnStep::Fight),
        seat: Some(seat),
        state: ended,
        revealed: Revealed::FightResumed {
            defeated,
            replaced: replacement::revealed_replaced(&pass.replaced),
        },
        draws: Vec::new(),
        skipped,
    })
}

/// `Fight::remainder()` (E11/2.2.2, 9.13, 9.22.2) : l'attaque a fini — son attaquant ou son Unit défendant a
/// quitté le terrain — pendant qu'un perdant de son combat attend encore son remplacement. Ce perdant est
/// toujours vaincu par l'Unit adverse, partie ou non (11.4.2.3.1, FAQ A164), et reprend comme le combat
/// l'aurait fait ; un perdant parti entre-temps n'est pas vaincu et sa marque est effacée.
pub(crate) fn remainder(state: &GameState) -> Result<StepTaken, Unserved> {
    let mut fighters: Vec<String> = Vec::new();
    for mark in &state.effects.replaced {
        if mark.verb != ReplacedVerb::Defeat {
            // Le PHP lève : « A steal waits for its replacement, its attack ended: no rule read (9.22). »
            return Err(NotPorted::new(
                "A steal waits for its replacement, its attack ended: no rule read (9.22).".to_owned(),
            )
            .into());
        }
        for card in &mark.cards {
            if !fighters.contains(card) {
                fighters.push(card.clone());
            }
        }
    }
    let waiting = waiting(state, &fighters);
    if !waiting.is_empty() {
        return resumed(state, &waiting);
    }
    let mut cleared = state.clone();
    cleared.effects.replaced = Vec::new();
    let seat = active(state);
    Ok(StepTaken {
        step: ImposedStep::Turn(TurnStep::Fight),
        seat: Some(seat),
        state: ended(cleared, seat),
        revealed: Revealed::FightResumed {
            defeated: Vec::new(),
            replaced: Vec::new(),
        },
        draws: Vec::new(),
        skipped: Vec::new(),
    })
}

/// `Fight::stamped()` (contrat 1.15, ADR 0880) : chaque marque d'une défaite encore sans son combat porte le
/// combat qu'elle a perdu — l'attaque peut finir pendant qu'elle attend (9.13), et le perdant garde les bonus
/// de ce combat jusqu'à sa défaite (`Attack::fought()`).
fn stamped(state: GameState, fight: FoughtFight) -> GameState {
    let mut state = state;
    state.effects.replaced = state
        .effects
        .replaced
        .iter()
        .map(|mark| {
            if mark.fight.is_none() && mark.verb == ReplacedVerb::Defeat {
                mark.with_fight(fight.clone())
            } else {
                mark.clone()
            }
        })
        .collect();
    state
}

/// `Fight::fight()` — le combat que les perdants en attente ont perdu : l'attaque en cours, ou celui que les
/// marques ont retenu.
fn fight_of(state: &GameState) -> Option<FoughtFight> {
    if let Some(attack) = &state.attack {
        return Some(FoughtFight {
            attacker: attack.attacker.clone(),
            target: attack.target.clone().unwrap_or_default(),
        });
    }
    state.effects.replaced.iter().find_map(|mark| mark.fight.clone())
}

/// `AttackReading::ended()` : l'attaque finie, la demande `main_phase` du joueur du tour rouverte (9.21 → 9.24).
fn ended(state: GameState, seat: i64) -> GameState {
    let mut state = state;
    state.attack = None;
    state.request = Some(PendingRequest {
        seat,
        kind: RequestKind::MainPhase,
    });
    state
}

/// `AttackReading::defeatedInFight()` (E8/2.23.2, 11.4.2.3.3, 11.4.2.3.4) : le perdant `id` de `seat` est-il
/// vaincu par l'Unit adverse `by` — pas quand un effet dit qu'il « can't be defeated in a fight » (passive,
/// `forbids('defeat', $id, $seat, true)`) ni quand l'adverse « doesn't defeat » (`forbids('defeat', $by,
/// 1 - $seat, false)`, ADR 0702). Lu par [`super::restrictions`] (fiche 3.27), ligne persistante et effet à
/// durée ensemble.
fn defeated_in_fight(state: &GameState, id: &str, seat: i64, by: &str) -> Result<bool, NotPorted> {
    Ok(
        super::restrictions::forbids(state, Verb::Defeat, id, seat, Some(true))?.is_none()
            && super::restrictions::forbids(state, Verb::Defeat, by, 1 - seat, Some(false))?.is_none(),
    )
}
