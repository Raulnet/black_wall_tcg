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
//! 4. **ce que la déclaration déclenche** (fiche 3.29) : le `{ATTACK}` de l'attaquant et des Gears qui lui sont
//!    équipés devient en attente (`Triggering::reach()`, 11.25.2), l'évènement `attack` est entendu (`heard()`,
//!    l'attaquant ACTEUR), puis la dépense de l'attaquant (`spent()`, 9.4) — chacun sur l'état que le temps
//!    précédent a laissé. Le PHP rend `Played($reached->state, [], $reached->skipped)` SANS `closed()` : la demande
//!    est déjà fermée au temps 3.
//!
//! <a id="les-pas"></a>
//! **Les pas que l'arbitre sert ensuite** (`TurnSteps::next()` en Main Phase, une attaque en cours et personne de
//! demandé) : les effets en attente d'abord (fiche 3.18), puis `AttackSteps::next()` selon le pas de l'attaque —
//! `declare` → `open_react_step`, servi ici : l'attaque passe au pas `react` et le joueur qui défend est demandé
//! (`react`, 9.7). L'offre de cette demande et ses réponses sont la fiche 3.13 ; `fight` est servi depuis la
//! fiche 3.14 ([`super::fight`]) et `open_steal_step` / `steal` depuis la fiche 3.15 ([`super::steal`]) ;
//! `resume_react_step` (une demande `react` rouverte après un effet) et `resume_main_phase` depuis la 3.18 ; les remplacements d'un combat (`effects.replaced`) sont servis depuis la
//! fiche 3.26.

use std::collections::BTreeMap;

use crate::cards::ast::Verb;
use crate::effect::event::occurrence::Occurrence;
use crate::effect::event::seen::Seen;
use crate::effect::lasting;
use crate::fact::Fact;
use crate::invariants::zone_of;
use crate::referee::{Advanced, Guard, ImposedStep, Revealed, StepTaken, Unserved};
use crate::request::designation;
use crate::state::{Attack, AttackStep, CardInstance, GameState, PendingRequest, Readiness, RequestKind};
use crate::turn::skipped::SkippedGenre;

use super::play::Played;
use super::play_rules::book;
use super::triggering::Triggering;
use super::{TurnStep, active, index};

/// `AttackAnswers::declare()` d'un fait `attack` accepté — jugé avant par [`super::attack_rules::refusal`] :
/// l'attaquant est une Unit prête du terrain du siège, la cible valide.
pub(crate) fn declare(state: GameState, fact: &Fact) -> Result<Played, Guard> {
    let seat = fact.seat();
    let [attacker, target] = fact.designates() else {
        return Err(Guard::invalid(
            "fact_without_designation",
            "une attaque qui ne désigne pas deux pièces",
        ));
    };
    let book = book()?;
    let mut after = lasting::attacked(state, attacker);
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

    let triggering = Triggering::new(book);
    // `reach($declared, SkippedGenre::Attack, AttackReading::piece($owner->cards(ZoneKind::Field), $attacker))` :
    // l'attaquant et les Gears qui lui sont équipés, dans l'ordre du field.
    let piece: Vec<CardInstance> = after.seats[index(seat)]
        .zones
        .field
        .iter()
        .filter(|card| card.id == *attacker || card.equipped_to.as_deref() == Some(attacker.as_str()))
        .cloned()
        .collect();
    let mut reached = triggering.reach(after, SkippedGenre::Attack, &piece, None, &BTreeMap::new())?;
    // `$seen = $this->triggering->seen($reached->state, $attacker)` puis `heard()` de l'évènement `attack` —
    // l'attaquant ACTEUR (« a friendly ARASAKA Unit attacks », E8/2.18).
    if let Some(seen) = Seen::of(&reached.state, attacker)? {
        let event = Occurrence {
            verb: Verb::Attack,
            seat,
            actor: Some(seen),
            target: None,
            dice: Vec::new(),
            keyword: None,
        };
        reached = reached.then(|state| triggering.heard(state, &event, None))?;
    }
    // `$reached->then($this->triggering->spent($reached->state, [$attacker]))` (9.4 : dépensé pour déclarer).
    let reached = reached.then(|state| triggering.spent(state, std::slice::from_ref(attacker)))?;

    // `new Played($reached->state, [], $reached->skipped)` — SANS `closed()` : la demande est déjà fermée.
    Ok(Played {
        state: reached.state,
        paid: Vec::new(),
        skipped: reached.skipped,
    })
}

/// `TurnSteps::next()` en Main Phase, personne de demandé et aucun effet en attente (voir [les pas](self#les-pas)).
/// [`Advanced::Rest`] quand il n'y a ni attaque ni remplacement en attente : le repos de `TurnSteps.php:65` — atteint quand
/// `activeSeat` est nul, `EffectEngine::next()` servant `resume_main_phase` avant sinon (fiche 4.1).
pub(super) fn next(state: GameState) -> Result<Advanced, Unserved> {
    let Some(attack) = &state.attack else {
        // 9.13, E11/2.2.2 : l'attaque a fini pendant qu'un perdant de son combat attend encore son
        // remplacement — le reste de ce combat (`Fight::remainder()`, fiche 3.26).
        if !state.effects.replaced.is_empty() {
            return super::fight::remainder(state).map(Advanced::Taken);
        }
        // `TurnSteps.php:65` : `null === $state->attack && [] === $state->effects->replaced ? null` — le repos.
        return Ok(Advanced::Rest(state));
    };
    match attack.step {
        AttackStep::Declare => Ok(Advanced::Taken(open_react_step(state))),
        // `AttackSteps.php:62` : le PHP LÈVE — la React Step ne se termine que par une réponse, un `advance` sur
        // un état qui la tient sans la boucle de l'arbitre tombe sur cette `LogicException` (review 4.1).
        AttackStep::React => {
            Err(Guard::raised("LogicException", "The React Step ends by an answer (9.12).".to_owned()).into())
        }
        AttackStep::Fight => super::fight_step(state).map(Advanced::Taken),
        AttackStep::Steal => super::steal_step(state).map(Advanced::Taken),
    }
}

/// `AttackSteps::openReactStep()` (9.6, 9.7) : l'attaque passe au pas `react` et le joueur qui défend est demandé.
/// Si l'attaquant ou l'Unit qui défend a quitté le terrain, l'attaque prend fin à la place (9.6, `revealed.ended`) et
/// la demande `main_phase` du joueur du tour est rouverte (9.24) — ce que l'arbitre ne rencontre jamais, l'état d'avant
/// étant passé par `kept()`, mais que le PHP écrit pour un état donné sans la boucle.
fn open_react_step(mut state: GameState) -> StepTaken {
    let active = active(&state);
    let defending = 1 - active;
    let on_field = |seat: i64, id: &str| zone_of(&state.seats[index(seat)], id) == Some("field");
    let reacting = state.attack.as_ref().is_some_and(|attack| {
        on_field(active, &attack.attacker)
            && attack
                .target
                .as_deref()
                .is_none_or(|target| on_field(defending, target))
    });
    // L'attaque reste, au pas `react`, ou part : `AttackReading::ended()`.
    state.attack = state.attack.take().filter(|_| reacting);
    let (seat, revealed) = if !reacting {
        state.request = Some(PendingRequest {
            seat: active,
            kind: RequestKind::MainPhase,
        });
        (active, Revealed::Ended("9.6"))
    } else {
        if let Some(attack) = &mut state.attack {
            attack.step = AttackStep::React;
        }
        state.request = Some(PendingRequest {
            seat: defending,
            kind: RequestKind::React,
        });
        (defending, Revealed::Nothing)
    };

    StepTaken {
        step: ImposedStep::Turn(TurnStep::OpenReactStep),
        seat: Some(seat),
        state,
        revealed,
        draws: Vec::new(),
        skipped: Vec::new(),
    }
}
