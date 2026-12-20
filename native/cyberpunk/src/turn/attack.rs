//! `Turn\AttackAnswers::declare()` et `Turn\AttackSteps` jusqu'à la React Step (fiche 3.12) : la déclaration d'une
//! attaque (9.3, 9.4), puis le pas imposé `open_react_step` (9.6, 9.7) que l'arbitre sert ensuite.
//!
//! <a id="la-declaration"></a>
//! **Ce que la déclaration change à l'état** (`AttackAnswers::declare()`, dans cet ordre) :
//!
//! 1. l'attaquant est dépensé, à sa place du terrain (9.3.3) ;
//! 2. les effets « the next time this Unit attacks this turn » qui le nomment prennent fin (`Lasting::attacked()`,
//!    [`lasting::attacked`]) ;
//! 3. l'attaque est nommée — l'attaquant, la cible (`null` pour le Gig area), le pas `declare` (9.4), aucun Gig
//!    choisi — et la demande `main_phase` est fermée : `phaseStep` ne bouge pas ;
//! 4. le `{ATTACK}` de l'attaquant et des Gears qui lui sont équipés devient en attente (`Triggering::reach()`,
//!    11.25.2), l'évènement `attack` est entendu (`heard()`), puis la dépense de l'attaquant (`spent()`, 9.4).
//!
//! **Le temps 4 n'est pas de cette fiche** : ce port le RECONNAÎT sans rien exécuter et rend « non porté » (fiche
//! 3.29) dès qu'une carte pourrait y répondre ([`super::heard`]) ; sinon l'état est celui du PHP et `skipped` vide.
//! Les déclencheurs créés (`effects.delayed`) n'entendent ni `attack` ni `spend` : `Awaited` n'attend que `fight`,
//! `win_fight`, `lose_fight`, et la seule condition « depuis la résolution » du corpus (Cyberpsychosis) lit `steal` et
//! `fight`.
//!
//! <a id="les-pas"></a>
//! **Les pas que l'arbitre sert ensuite** (`TurnSteps::next()` en Main Phase, une attaque en cours et personne de
//! demandé) : les effets en attente d'abord (fiche 3.18), puis `AttackSteps::next()` selon le pas de l'attaque —
//! `declare` → `open_react_step`, servi ici : l'attaque passe au pas `react` et le joueur qui défend est demandé
//! (`react`, 9.7). L'offre de cette demande et ses réponses sont la fiche 3.13 ; `fight` est servi depuis la
//! fiche 3.14 ([`super::fight`]) et `open_steal_step` / `steal` depuis la fiche 3.15 ([`super::steal`]) ;
//! `resume_react_step` (une demande `react` rouverte après un effet, 3.13 et 3.18), les remplacements d'un combat
//! (`effects.replaced`, 3.26) et `resume_main_phase` (3.18) restent « non portés ».

use crate::effect::lasting;
use crate::fact::Fact;
use crate::invariants::zone_of;
use crate::referee::{ImposedStep, NotPorted, Revealed, StepTaken, Unserved};
use crate::request::designation;
use crate::state::{Attack, AttackStep, GameState, PendingRequest, Readiness, RequestKind};

use super::heard::{may_hear_an_attack, may_hear_an_attacker_spent};
use super::play_rules::characteristics;
use super::{TurnStep, active, index, not_ported};
use crate::cards::AttackTrigger;

/// `AttackAnswers::declare()` d'un fait `attack` accepté — jugé avant par [`super::attack_rules::refusal`] :
/// l'attaquant est une Unit prête du terrain du siège, la cible valide.
pub(crate) fn declare(state: &GameState, fact: &Fact) -> Result<GameState, NotPorted> {
    let seat = fact.seat();
    let [attacker, target] = fact.designates() else {
        return Err(NotPorted::new("une attaque qui ne désigne pas deux pièces".to_owned()));
    };
    let mut after = lasting::attacked(state.clone(), attacker);
    let field = &mut after.seats[index(seat)].zones.field;
    for card in field.iter_mut().filter(|card| card.id == *attacker) {
        card.state = Some(Readiness::Spent);
    }
    let aimed = designation::gig_area_of(target).is_none().then(|| target.clone());
    after.attack = Some(Attack {
        attacker: attacker.clone(),
        target: aimed,
        step: AttackStep::Declare,
        chosen: Vec::new(),
    });
    after.request = None;

    // `reach(SkippedGenre::Attack, AttackReading::piece($field, $attacker))` : l'attaquant et ses Gears.
    let piece = after.seats[index(seat)]
        .zones
        .field
        .iter()
        .filter(|card| card.id == *attacker || card.equipped_to.as_deref() == Some(attacker.as_str()));
    for card in piece {
        if characteristics(&card.card)?.triggers.contains(&AttackTrigger::Attack) {
            return Err(NotPorted::new(format!(
                "le {{ATTACK}} de `{}` (`Triggering::reach()`, fiche 3.29)",
                card.card
            )));
        }
    }
    if let Some(listener) = may_hear_an_attack(&after, seat) {
        return Err(NotPorted::new(format!(
            "l'évènement `attack` que `{listener}` pourrait entendre (`Triggering::heard()`, fiche 3.29)"
        )));
    }
    if let Some(listener) = may_hear_an_attacker_spent(&after, seat, attacker) {
        return Err(NotPorted::new(format!(
            "l'attaquant dépensé que `{listener}` pourrait entendre (`Triggering::spent()`, fiche 3.29)"
        )));
    }

    Ok(after)
}

/// `TurnSteps::next()` en Main Phase, personne de demandé et aucun effet en attente (voir [les pas](self#les-pas)).
pub(super) fn next(state: &GameState) -> Result<StepTaken, Unserved> {
    let Some(attack) = &state.attack else {
        return Err(not_ported(if state.effects.replaced.is_empty() {
            "le pas `resume_main_phase` (fiche 3.18)"
        } else {
            "le reste d'un combat dont l'attaque a pris fin (`Fight::remainder()`, fiche 3.26 : un remplacement en attente)"
        }));
    };
    match attack.step {
        AttackStep::Declare => Ok(open_react_step(state, attack)),
        AttackStep::React => Err(not_ported("le pas `resume_react_step` (fiches 3.13, 3.18)")),
        AttackStep::Fight => super::fight_step(state),
        AttackStep::Steal => super::steal_step(state),
    }
}

/// `AttackSteps::openReactStep()` (9.6, 9.7) : l'attaque passe au pas `react` et le joueur qui défend est demandé.
/// Si l'attaquant ou l'Unit qui défend a quitté le terrain, l'attaque prend fin à la place (9.6, `revealed.ended`) et
/// la demande `main_phase` du joueur du tour est rouverte (9.24) — ce que l'arbitre ne rencontre jamais, l'état d'avant
/// étant passé par `kept()`, mais que le PHP écrit pour un état donné sans la boucle.
fn open_react_step(state: &GameState, attack: &Attack) -> StepTaken {
    let active = active(state);
    let defending = 1 - active;
    let on_field = |seat: i64, id: &str| zone_of(&state.seats[index(seat)], id) == Some("field");
    let gone = !on_field(active, &attack.attacker)
        || attack
            .target
            .as_deref()
            .is_some_and(|target| !on_field(defending, target));
    let mut after = state.clone();
    let (seat, revealed) = if gone {
        // `AttackReading::ended()`.
        after.attack = None;
        after.request = Some(PendingRequest {
            seat: active,
            kind: RequestKind::MainPhase,
        });
        (active, Revealed::Ended("9.6"))
    } else {
        let mut reacting = attack.clone();
        reacting.step = AttackStep::React;
        after.attack = Some(reacting);
        after.request = Some(PendingRequest {
            seat: defending,
            kind: RequestKind::React,
        });
        (defending, Revealed::Nothing)
    };

    StepTaken {
        step: ImposedStep::Turn(TurnStep::OpenReactStep),
        seat: Some(seat),
        state: after,
        revealed,
        draws: Vec::new(),
    }
}
