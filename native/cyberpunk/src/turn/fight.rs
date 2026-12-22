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
//! **Restent « non portés », chacun nommé par sa garde** :
//!
//! | Garde | Ce que le PHP lirait | Fiche |
//! |---|---|---|
//! | des marques `effects.replaced` | `Fight::waiting()` puis `resumed()` / `remainder()` : un remplacement décidé | 3.26 |
//! | un lecteur persistant en jeu (combat gagné, power) | `Gestures::winsFight()`, `PersistentPower::modifiers()` | 3.25 |
//! | une interdiction de défaite (ligne persistante, effet à durée de source relevée) | `Restrictions::forbids('defeat', …)` dans `AttackReading::defeatedInFight()` | 3.27 |
//! | un remplacement rencontrant une défaite (deadman-transmitter, jackie-welles-mama-s-favorite) | `Replacements::pass()` / `met()` | 3.26 |
//!
//! Ce que le corpus ne produit pas (powers égales à zéro, une Legend vaincue, des Gears qui suivent, un modificateur
//! `while_fighting`) est produit par le vecteur déclaré (`tests/turn/fight-vector.php`).

use std::collections::BTreeMap;

use crate::cards::ast::{CardType, Verb};
use crate::effect::event::occurrence::Occurrence;
use crate::effect::event::seen::Seen;
use crate::effect::lasting;
use crate::referee::{FightDefeated, ImposedStep, NotPorted, Powers, Revealed, StepTaken, Unserved};
use crate::state::{CardInstance, GameState, PendingRequest, RequestKind, Zones};
use crate::turn::skipped::{SkippedEffect, SkippedGenre};

use super::heard::{DEFEAT_CANNOT, DEFEAT_REPLACEMENTS, FIGHT_PERSISTENT_READERS};
use super::play_rules::{book, characteristics};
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
            "le pas `fight` contre le Gig area : c'est le pas `steal` (fiche 3.15)",
        ));
    };
    let attacker = attack.attacker.clone();
    let seat = active(state);
    let defending = 1 - seat;

    // `Fight::waiting()` puis `resumed()` / `remainder()` : une marque nomme une défaite en attente d'un
    // remplacement — le pas reprise, que ce port ne sert pas.
    if !state.effects.replaced.is_empty() {
        return Err(not_ported(
            "un remplacement en attente d'une défaite (`Fight::resumed()` et `remainder()`, fiche 3.26)",
        ));
    }
    // `Gestures::winsFight()` et `PersistentPower::modifiers()` : une ligne persistante en jeu que ce port ne lit pas.
    persistent_readers(state, &attacker, &target)?;
    // `Restrictions::forbids('defeat', …)` dans `AttackReading::defeatedInFight()`.
    defeat_restrictions(state)?;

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
        // `lost()` : sans lecteur persistant (garde ci-dessus), la power décide — égale, les deux perdent
        // (11.4.1.2, 11.4.1.3).
        let lost = side_power <= opposing_power;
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
            // 11.4.2.3.2 : un perdant n'est vaincu que si l'Unit adverse a une power strictement positive ; sans
            // interdiction lue (garde ci-dessus), `defeatedInFight()` ne refuse rien.
            losers.push((*side_seat, id.clone(), *opposing_power > 0));
        }
    }

    // `Replacements::pass()` rencontre les remplacements de chaque défaite, avant qu'aucune n'ait lieu (garde 3.26).
    let actions: Vec<(i64, String)> = losers
        .iter()
        .filter(|(_, _, defeats)| *defeats)
        .map(|(seat, id, _)| (*seat, id.clone()))
        .collect();
    replacements_met(state, &actions)?;

    // `Fight::defeated()` : chaque action, dans l'ordre, sa pièce vaincue puis ce qu'elle fait entendre — lus sur
    // l'état d'avant CETTE défaite (`$before`), les actions précédentes étant déjà jouées.
    let mut after = compared;
    let mut defeated: Vec<FightDefeated> = Vec::new();
    let mut by_defeat = 0i64;
    for (action_seat, id) in &actions {
        // `AttackReading::piece($state->seat($seat)->cards(ZoneKind::Field), $id)` : la pièce et les Gears qui lui
        // sont équipés, dans l'ordre de la zone, tels qu'ils ÉTAIENT ; `$power = $this->reading->power($state, $id)`.
        let piece: Vec<CardInstance> = after.seats[index(*action_seat)]
            .zones
            .field
            .iter()
            .filter(|card| card.id == *id || card.equipped_to.as_deref() == Some(id.as_str()))
            .cloned()
            .collect();
        let piece_power = power::of(&after, id)?;
        let before = after.clone();
        let one = defeat::of(&after, *action_seat, id)?;
        after = one.state;
        // `reach($state, SkippedGenre::Defeated, $piece, $seat, [$id => $power])` : sur l'état APRÈS le déplacement,
        // la copie d'avant passée au reach, contrôleur le siège dont le terrain la tenait (11.23.2, 11.23.3).
        let mut powers = BTreeMap::new();
        powers.insert(id.clone(), piece_power);
        let reached = triggering.reach(&after, SkippedGenre::Defeated, &piece, Some(*action_seat), &powers)?;
        // `$reached->then($this->triggering->defeated($before, $reached->state, $id, 1 - $seat))` : l'évènement
        // `defeat` entendu, lu sur ce que la pièce ÉTAIT avant d'avoir bougé (10.10.1).
        let defeated_on = reached.state.clone();
        let reached = reached.then(triggering.defeated(&before, &defeated_on, id, 1 - action_seat)?);
        after = reached.state.clone();
        by_defeat += reached.count;
        skipped.extend(reached.skipped);
        defeated.push(FightDefeated {
            card: id.clone(),
            zone: one.zone,
            gears: one.gears,
        });
    }

    // E8/2.23.3, ADR 0702 : le combat fought, la borne est dépensée.
    after = lasting::fought(after, &[&attacker, &target]);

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
            powers: Powers {
                attacker: attacker_power,
                defender: defender_power,
            },
            losers: losers.into_iter().map(|(_, id, _)| id).collect(),
            defeated,
        },
        draws: Vec::new(),
        skipped,
    })
}

/// Les lecteurs persistants en jeu que le pas ne lit pas (fiche 3.25), lus aussi précisément que le PHP les
/// rencontrerait : `Gestures::winsFight()` n'exige `$unit === $active->self()` que quand la copie est ELLE-MÊME
/// combattante (au terrain, face visible ou non — son déclencheur « this » la fait entendre dans les deux cas) ;
/// `PersistentPower::modifiers()` ne modifie qu'une copie `this` combattante face visible, et seulement quand sa
/// condition est tenue ([`PowerSelf`](super::heard::PowerSelf)) — l'adversaire Legend imprimée, le tour du
/// contrôleur — ou n'importe quel combattant couvert par une classe (`power_class`, dès qu'une copie face visible
/// est en jeu, combattante ou non — `Persistents::active()` exige face visible ; review 3.14 : le test de la
/// classe précède le filtre des combattants, une copie ELLE-MÊME combattante ne doit pas le traverser).
fn persistent_readers(state: &GameState, attacker: &str, target: &str) -> Result<(), NotPorted> {
    let fighters = [attacker, target];
    let readers = &*FIGHT_PERSISTENT_READERS;
    for seat in &state.seats {
        for (zone, area) in [("field", &seat.zones.field), ("legends", &seat.zones.legends)] {
            for card in area {
                let fighter = fighters.contains(&card.id.as_str());
                if fighter && zone == "field" && readers.wins_fight.contains(&card.card) {
                    return Err(NotPorted::new(format!(
                        "la ligne persistante de `{}` (`Gestures::winsFight()` et son déclencheur `win_fight`, fiche 3.25)",
                        card.card
                    )));
                }
                if card.face_up && readers.power_class.contains(&card.card) {
                    return Err(NotPorted::new(format!(
                        "la ligne persistante de power de `{}`, une classe qui couvrirait un combattant (`PersistentPower::modifiers()`, fiche 3.25)",
                        card.card
                    )));
                }
                if !fighter || !card.face_up {
                    continue;
                }
                let self_readers = &readers.power_self;
                if self_readers.while_fighting_legend.contains(&card.card) {
                    // `PersistentPower::legend()` : le type IMPRIMÉ de l'adversaire, pas `isUnitIn`.
                    let opponent = if card.id == attacker { target } else { attacker };
                    let legend = find_slug(state, opponent)
                        .and_then(|slug| characteristics(slug).ok())
                        .is_some_and(|read| read.card_type == CardType::Legend);
                    if legend {
                        return Err(NotPorted::new(format!(
                            "la ligne persistante de power de `{}` contre une Legend (`PersistentPower::modifiers()`, fiche 3.25)",
                            card.card
                        )));
                    }
                }
                if self_readers.during_your_turn.contains(&card.card) && seat.seat == active(state) {
                    return Err(NotPorted::new(format!(
                        "la ligne persistante de power de `{}` pendant son tour (`PersistentPower::modifiers()`, fiche 3.25)",
                        card.card
                    )));
                }
                if self_readers.other.contains(&card.card) {
                    return Err(NotPorted::new(format!(
                        "la ligne persistante de power de `{}` (`PersistentPower::modifiers()`, fiche 3.25)",
                        card.card
                    )));
                }
            }
        }
    }

    Ok(())
}

/// Le slug de la carte d'identité `id`, cherchée dans toutes les zones (`Seen::of()` la cherche partout).
fn find_slug<'a>(state: &'a GameState, id: &str) -> Option<&'a str> {
    state
        .seats
        .iter()
        .flat_map(|seat| card_areas(&seat.zones).into_iter().map(|(_, area)| area))
        .flat_map(|area| area.iter())
        .find(|card| card.id == id)
        .map(|card| card.card.as_str())
}

/// `Restrictions::forbids('defeat', …)` (fiche 3.27) : une ligne persistante relevée en jeu, ou un effet à durée
/// d'une source relevée — les formes du corpus (une option, un nœud borné `effects.N.effects.M`) ne sont pas de la
/// forme `effects.N` que [`super::restrictions`] sait lire.
fn defeat_restrictions(state: &GameState) -> Result<(), NotPorted> {
    for seat in &state.seats {
        for area in [&seat.zones.field, &seat.zones.legends] {
            for card in area.iter().filter(|card| card.face_up) {
                if DEFEAT_CANNOT.persistent.contains(&card.card) {
                    return Err(NotPorted::new(format!(
                        "la ligne persistante de `{}` qui interdit une défaite (`Restrictions::forbids('defeat', …)`, fiche 3.27)",
                        card.card
                    )));
                }
            }
        }
    }
    for lasting in &state.effects.lasting {
        if DEFEAT_CANNOT.sources.contains(&lasting.source.card) {
            return Err(NotPorted::new(format!(
                "l'interdiction de défaite portée par l'effet à durée de `{}` à `{}` (`Restrictions::forbids('defeat', …)`, fiche 3.27)",
                lasting.source.card, lasting.at
            )));
        }
    }

    Ok(())
}

/// `Replacements::met()` (fiche 3.26) : un remplacement relevée qui rencontrerait la défaite d'un perdant —
/// deadman-transmitter équipé à la pièce vaincue (sa cible est `this`, le porteur), jackie-welles-mama-s-favorite
/// face visible du siège du perdant (sa cible est « a friendly Unit », une Legend n'étant une Unit que au terrain —
/// or les combattants y sont).
fn replacements_met(state: &GameState, actions: &[(i64, String)]) -> Result<(), NotPorted> {
    for (seat, id) in actions {
        for one in &state.seats {
            for area in [&one.zones.field, &one.zones.legends] {
                for card in area {
                    if card.equipped_to.as_deref() == Some(id.as_str())
                        && DEFEAT_REPLACEMENTS.this_holder.contains(&card.card)
                    {
                        return Err(NotPorted::new(format!(
                            "le remplacement de `{}` qui rencontrerait la défaite de `{id}` (`Replacements::met()`, fiche 3.26)",
                            card.card
                        )));
                    }
                    if one.seat == *seat && card.face_up && DEFEAT_REPLACEMENTS.friendly_unit.contains(&card.card) {
                        return Err(NotPorted::new(format!(
                            "le remplacement de `{}` qui rencontrerait la défaite de `{id}` (`Replacements::met()`, fiche 3.26)",
                            card.card
                        )));
                    }
                }
            }
        }
    }

    Ok(())
}

/// Les zones de cartes d'un siège, dans l'ordre de `ZoneKind::cases()` (dés exclus), avec leur nom.
fn card_areas(zones: &Zones) -> [(&'static str, &Vec<CardInstance>); 7] {
    [
        ("hand", &zones.hand),
        ("deck", &zones.deck),
        ("field", &zones.field),
        ("legends", &zones.legends),
        ("eddies", &zones.eddies),
        ("trash", &zones.trash),
        ("removed", &zones.removed),
    ]
}
