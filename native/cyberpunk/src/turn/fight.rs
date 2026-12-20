//! `Turn\Fight::step()` — le pas `fight` (9.16, 11.4, fiche 3.14) : l'attaquant et l'Unit qui défend comparent leur
//! power COURANTE ([`super::power`], 11.4.2.2) ; la plus haute gagne, l'autre perd (11.4.1.1, 11.4.1.1.1), des powers
//! égales font perdre les deux (11.4.1.2, 11.4.1.3). Un perdant est vaincu par l'Unit adverse ([`super::defeat`],
//! 11.4.2.3) — sauf si celle-ci a power 0, qui ne vainc personne (11.4.2.3.2) : deux Units de power 0 perdent toutes
//! les deux et restent. Puis l'attaque prend fin dans ce même pas (9.17, 9.21 → 9.24) : l'Unit qui défend a quitté le
//! terrain, plus d'attaque (9.13), et la demande `main_phase` se rouvre.
//!
//! **Le chemin servi** reproduit le PHP à l'octet quand rien de ce que le pas fait entendre ou rencontrer n'est porté
//! — chaque garde ci-dessous rend [`NotPorted`] en nommant la fiche, sur le patron des fiches précédentes :
//!
//! | Garde | Ce que le PHP lirait | Fiche |
//! |---|---|---|
//! | des marques `effects.replaced` | `Fight::waiting()` puis `resumed()` / `remainder()` : un remplacement décidé | 3.26 |
//! | un déclencheur créé (`effects.delayed`) d'une source relevée | `Awaited::heard()` : pend ou marque | 3.29 |
//! | un lecteur persistant en jeu (combat gagné, power) | `Gestures::winsFight()`, `PersistentPower::modifiers()` | 3.25 |
//! | une interdiction de défaite (ligne persistante, effet à durée de source relevée) | `Restrictions::forbids('defeat', …)` dans `AttackReading::defeatedInFight()` | 3.27 |
//! | un perdant relevé qui entend sa défaite au combat, un Gear relevé équipé à un vainqueur | `Triggering::heard()` des occurrences `lose_fight` / `win_fight` | 3.29 |
//! | un remplacement rencontrant une défaite (deadman-transmitter, jackie-welles-mama-s-favorite) | `Replacements::pass()` / `met()` | 3.26 |
//! | un {DEFEATED} imprimé par la pièce vaincue ou un de ses Gears | `Triggering::reach()` | 3.29 |
//! | une copie relevée qui entend l'événement `defeat` (river-ward, yorinobu) | `Triggering::defeated()` → `heard()` | 3.29 |
//!
//! Sur le chemin servi, rien n'est entendu ni rencontré : `skipped` est vide, aucun effet ne se pend, et le pas
//! s'écrit à l'octet — `revealed` (`powers`, `losers`, `defeated`), l'état après les défaites, `Lasting::fought()`
//! ([`crate::effect::lasting`]), l'attaque finie et la demande `main_phase` rouverte. Ce que le corpus ne produit
//! pas (powers égales à zéro, une Legend vaincue, des Gears qui suivent, un modificateur `while_fighting`) est
//! produit par le vecteur déclaré (`tests/turn/fight-vector.php`).

use crate::cards::AttackTrigger;
use crate::cards::ast::CardType;
use crate::effect::lasting;
use crate::referee::{FightDefeated, ImposedStep, NotPorted, Powers, Revealed, StepTaken, Unserved};
use crate::state::{CardInstance, GameState, PendingRequest, RequestKind, Zones};

use super::heard::{DEFEAT_CANNOT, DEFEAT_REPLACEMENTS, FIGHT_HEARERS, FIGHT_PERSISTENT_READERS};
use super::play_rules::characteristics;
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
    // `Awaited::heard()` : un déclencheur créé d'une source qui porte un événement de combat pourrait entendre le
    // pas (pendre une ligne ou écrire une marque).
    for delayed in &state.effects.delayed {
        if FIGHT_HEARERS.event_sources.contains(&delayed.source.card) {
            return Err(not_ported(&format!(
                "le déclencheur créé de `{}` à `{}`, qui pourrait entendre un événement de combat (`Awaited::heard()`, fiche 3.29)",
                delayed.source.card, delayed.at
            )));
        }
    }
    // `Gestures::winsFight()` et `PersistentPower::modifiers()` : une ligne persistante en jeu que ce port ne lit pas.
    persistent_readers(state, &attacker, &target)?;
    // `Restrictions::forbids('defeat', …)` dans `AttackReading::defeatedInFight()`.
    defeat_restrictions(state)?;

    // 11.4.2.2 : la power courante de chaque côté, relue de l'état.
    let attacker_power = power::of(state, &attacker)?;
    let defender_power = power::of(state, &target)?;

    // 11.4.1.1 → 11.4.1.3 : sans lecteur persistant, la power décide — égale, les deux perdent.
    let attacker_lost = attacker_power <= defender_power;
    let defender_lost = defender_power <= attacker_power;
    let mut losers: Vec<(i64, String)> = Vec::new();
    if attacker_lost {
        losers.push((seat, attacker.clone()));
    }
    if defender_lost {
        losers.push((defending, target.clone()));
    }
    // 11.4.2.3.2 : un perdant n'est vaincu que si l'Unit adverse a une power strictement positive ; sans
    // interdiction lue (gardes ci-dessus), `defeatedInFight()` ne refuse rien.
    let mut actions: Vec<(i64, String)> = Vec::new();
    if attacker_lost && defender_power > 0 {
        actions.push((seat, attacker.clone()));
    }
    if defender_lost && attacker_power > 0 {
        actions.push((defending, target.clone()));
    }

    // `Fight::compared()` entend `fight` puis `win_fight`/`lose_fight` de chaque combattant, avant toute défaite.
    fight_heard(state, &losers, &attacker, &target)?;
    // `Replacements::pass()` rencontre les remplacements de chaque défaite, avant qu'aucune n'ait lieu.
    replacements_met(state, &actions)?;

    // `Fight::defeated()` : chaque action, dans l'ordre, sa pièce vaincue puis ce qu'elle fait entendre — lus sur
    // l'état d'avant CETTE défaite (`$before`), les actions précédentes étant déjà jouées.
    let mut after = state.clone();
    let mut defeated: Vec<FightDefeated> = Vec::new();
    for (action_seat, id) in &actions {
        defeat_heard(&after, *action_seat, id)?;
        let one = defeat::of(&after, *action_seat, id)?;
        after = one.state;
        defeated.push(FightDefeated {
            card: id.clone(),
            zone: one.zone,
            gears: one.gears,
        });
    }

    // E8/2.23.3, ADR 0702 : le combat fought, la borne est dépensée.
    after = lasting::fought(after, &[&attacker, &target]);

    // 9.21 → 9.24 : l'attaque prend fin, la demande `main_phase` du joueur du tour se rouvre — aucun effet en
    // attente sur le chemin servi, elle ne reste donc pas fermée (9.23, 9.24, 10.11.1).
    after.attack = None;
    after.request = Some(PendingRequest {
        seat,
        kind: RequestKind::MainPhase,
    });

    Ok(StepTaken {
        step: ImposedStep::Turn(TurnStep::Fight),
        seat: Some(seat),
        state: after,
        revealed: Revealed::Fight {
            powers: Powers {
                attacker: attacker_power,
                defender: defender_power,
            },
            losers: losers.into_iter().map(|(_, id)| id).collect(),
            defeated,
        },
        draws: Vec::new(),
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

/// Ce que `Fight::compared()` ferait ENTENDRE (fiche 3.29) : le `lose_fight` d'un perdant relevé en jeu
/// (maelstrom-zealots), le `win_fight` d'un vainqueur dont un Gear relevé hérité entend la victoire de son porteur
/// (satori-sword-of-saburo). L'occurrence `fight` elle-même n'a aucun déclencheur écrit dans le corpus (seuls des
/// déclencheurs créés la lisent — garde des `effects.delayed`).
fn fight_heard(state: &GameState, losers: &[(i64, String)], attacker: &str, target: &str) -> Result<(), NotPorted> {
    let winners: Vec<&str> = [attacker, target]
        .into_iter()
        .filter(|id| !losers.iter().any(|(_, loser)| loser == id))
        .collect();
    for seat in &state.seats {
        for (zone, area) in [("field", &seat.zones.field), ("legends", &seat.zones.legends)] {
            for card in area {
                // `Hearing::listener()` : en jeu, le terrain (face visible ou non) et le Legends area face visible.
                if zone != "field" && !card.face_up {
                    continue;
                }
                if losers.iter().any(|(_, id)| id == &card.id) && FIGHT_HEARERS.lose_fight_this.contains(&card.card) {
                    return Err(NotPorted::new(format!(
                        "la défaite au combat de `{}` que `{}` entendrait (`Triggering::heard()`, fiche 3.29)",
                        card.id, card.card
                    )));
                }
                if card
                    .equipped_to
                    .as_deref()
                    .is_some_and(|holder| winners.contains(&holder))
                    && FIGHT_HEARERS.win_fight_holder.contains(&card.card)
                {
                    return Err(NotPorted::new(format!(
                        "la victoire au combat de `{}` que `{}` entendrait (`Triggering::heard()`, fiche 3.29)",
                        card.equipped_to.as_deref().unwrap_or("?"),
                        card.card
                    )));
                }
            }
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

/// Ce que chaque défaite ferait ENTENDRE (fiche 3.29), lu sur l'état d'avant elle (`$before`, 10.10.1) : le
/// {DEFEATED} imprimé par la pièce ou un de ses Gears (`Triggering::reach()`), puis l'occurrence `defeat` — une
/// copie relevée en jeu du siège de la pièce qui entend une Unit équipée vaincue (river-ward-detective-on-the-hunt),
/// une copie relevée DE PARTOUT dont la marque s'écrirait si la pièce vaincue porte le tag demandé
/// (yorinobu-arasaka-steel-dragon, `first_time_each_turn` lu de partout, FAQ A127).
fn defeat_heard(state: &GameState, seat: i64, id: &str) -> Result<(), NotPorted> {
    let field = &state.seats[index(seat)].zones.field;
    // `AttackReading::piece()` : la pièce et les Gears qui lui sont équipés, dans l'ordre de la zone.
    for card in field
        .iter()
        .filter(|card| card.id == id || card.equipped_to.as_deref() == Some(id))
    {
        if characteristics(&card.card)?.triggers.contains(&AttackTrigger::Defeated) {
            return Err(NotPorted::new(format!(
                "le {{DEFEATED}} de `{id}` imprimé par `{}` (`Triggering::reach()`, fiche 3.29)",
                card.card
            )));
        }
    }
    let Some(piece) = field.iter().find(|card| card.id == id) else {
        return Err(NotPorted::new(format!(
            "la défaite de `{id}`, absente du terrain du siège {seat} (le PHP lève)"
        )));
    };
    let read = characteristics(&piece.card)?;
    // `EventMatch::typed()` : une Legend du terrain est aussi une Unit (4.2.1, ADR 0802) — les combattants y sont.
    let unit = matches!(read.card_type, CardType::Unit | CardType::Legend);
    let equipped = field.iter().any(|card| card.equipped_to.as_deref() == Some(id));
    for one in &state.seats {
        for (zone, area) in [("field", &one.zones.field), ("legends", &one.zones.legends)] {
            for card in area {
                // `Hearing::listener()` : en jeu, le terrain (face visible ou non) et le Legends area face visible.
                let in_play = zone == "field" || card.face_up;
                if in_play
                    && one.seat == seat
                    && unit
                    && equipped
                    && FIGHT_HEARERS.defeat_friendly_equipped.contains(&card.card)
                {
                    return Err(NotPorted::new(format!(
                        "la défaite de `{id}` que `{}` entendrait (`Triggering::heard()`, fiche 3.29)",
                        card.card
                    )));
                }
            }
        }
        // `first_time_each_turn` se lit de PARTOUT : toute copie, toute zone, face visible ou non. La marque ne
        // s'écrit que si elle n'est pas déjà connue (`TurnMark::key()` : carte, ligne du relevé, siège lu, pièce
        // « this » — nulle ici, `-`).
        for (_, area) in card_areas(&one.zones) {
            for card in area {
                for (tag, slugs) in &FIGHT_HEARERS.defeat_tagged {
                    let Some(&line) = slugs.get(&card.card) else {
                        continue;
                    };
                    if !unit {
                        continue;
                    }
                    if !read.tags.iter().any(|one| one.eq_ignore_ascii_case(tag)) {
                        continue;
                    }
                    let controller = controller_of(state, &card.id).unwrap_or(one.seat);
                    let key = format!("{}#{}@{}:-", card.card, line, controller);
                    let known = state.effects.once_per_turn.iter().any(|mark| mark_key(mark) == key);
                    if !known {
                        return Err(NotPorted::new(format!(
                            "la défaite de `{id}` que `{}` entendrait de partout (`Triggering::heard()`, fiche 3.29)",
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

/// `GameState::controllerOf()` : le siège qui contrôle la pièce — la zone qui la tient est contrôlée (1.7.2 :
/// terrain, Legends area, Eddies area, Gig area), sinon `None`.
fn controller_of(state: &GameState, id: &str) -> Option<i64> {
    for seat in &state.seats {
        for (zone, area) in card_areas(&seat.zones) {
            let controlled = matches!(zone, "field" | "legends" | "eddies");
            if controlled && area.iter().any(|card| card.id == id) {
                return Some(seat.seat);
            }
        }
    }

    None
}

/// `TurnMark::key()` — `card#line@seat:about`, la pièce « this » valant `-` quand l'événement n'en nomme aucune.
fn mark_key(mark: &crate::state::TurnMark) -> String {
    format!(
        "{}#{}@{}:{}",
        mark.card,
        mark.line,
        mark.seat,
        mark.about.as_deref().unwrap_or("-")
    )
}
