//! `Turn\AttackAnswers::endReactStep()` et `Turn\Block::consequence()` — les conséquences des réponses de la React
//! Step (fiche 3.13) ; `react_call_legend` suit [`super::call`] (fiche 3.10, la même conséquence en Main Phase, 9.8)
//! et `react_play_program` [`super::play`] (joué comme en Main Phase, 11.30.3).
//!
//! **`end_react_step`** (9.12, 9.14) : la React Step finit et l'attaque continue — au pas `fight` contre une Unit,
//! au pas `steal` contre le Gig area (`target` `null`) —, la demande fermée : personne n'est demandé. Les pas qui
//! suivent sont les fiches 3.14 et 3.15.
//!
//! **`block`** (9.9, 11.28, kit B7) : l'Unit est dépensée à sa place du terrain (11.28.1), elle devient la cible de
//! l'attaque, remplaçant entièrement la précédente (9.9.1, 11.28.3), et « utilise {Blocker} ». Ce que les deux
//! évènements — la dépense (`spend`, 10.16.3) et l'usage (`use`, mot-clef `blocker`, 11.28.2) — feraient entendre est
//! RECONNU sans être exécuté et rend « non porté » (fiche 3.29, [`super::heard`]) ; quand personne ne peut rien
//! faire, l'état est celui du PHP et la demande `react` RESTE ouverte (9.7 : bloquer deux fois est permis, FAQ A3,
//! A153 — `Reached::closed()` ne ferme que si un effet est en attente).

use crate::fact::Fact;
use crate::referee::NotPorted;
use crate::state::{Attack, AttackStep, GameState, Readiness};

use super::heard::{may_hear_a_block_use, may_hear_a_unit_spent};
use super::index;

/// `AttackAnswers::endReactStep()` d'un fait `end_react_step` accepté — jugé avant par
/// [`super::react_rules::judge`] : l'attaque passe au pas `fight` (une Unit défend) ou `steal` (le Gig area), la
/// demande est fermée. `Err` quand aucune attaque n'est en cours — `AttackReading::of()` lève en PHP.
pub(crate) fn end_react_step(state: &GameState) -> Result<GameState, NotPorted> {
    let Some(attack) = &state.attack else {
        return Err(NotPorted::new(
            "une fin de React Step sans attaque en cours (`AttackReading::of()` lève en PHP)".to_owned(),
        ));
    };
    let mut after = state.clone();
    after.attack = Some(Attack {
        step: if attack.target.is_none() {
            AttackStep::Steal
        } else {
            AttackStep::Fight
        },
        ..attack.clone()
    });
    after.request = None;

    Ok(after)
}

/// `Block::consequence()` d'un fait `block` accepté — jugé avant par
/// [`super::react_rules::block_refusal`] : l'Unit est une Unit prête du terrain du siège, qui a {Blocker}.
pub(crate) fn block(state: &GameState, fact: &Fact) -> Result<GameState, NotPorted> {
    let seat = fact.seat();
    let unit = fact
        .designates()
        .first()
        .ok_or_else(|| NotPorted::new("un blocage qui ne désigne aucune Unit".to_owned()))?;
    let mut after = state.clone();
    // 11.28.1 : « spend this Unit », à sa place du terrain.
    for card in after.seats[index(seat)]
        .zones
        .field
        .iter_mut()
        .filter(|card| card.id == *unit)
    {
        card.state = Some(Readiness::Spent);
    }
    // 9.9.1, 11.28.3 : elle devient la cible de l'attaque, remplaçant entièrement la précédente.
    let Some(attack) = &after.attack else {
        return Err(NotPorted::new(
            "un blocage sans attaque en cours (`AttackReading::of()` lève en PHP)".to_owned(),
        ));
    };
    after.attack = Some(Attack {
        target: Some(unit.clone()),
        ..attack.clone()
    });

    // `Triggering::spent($blocked, [$unit])` (10.16.3), puis `seen()` et `heard()` de l'évènement `use` au mot-clef
    // `blocker` (11.28.2) : reconnus sans être exécutés (fiche 3.29).
    if let Some(listener) = may_hear_a_unit_spent(&after, seat, unit) {
        return Err(NotPorted::new(format!(
            "l'Unit bloquante dépensée que `{listener}` pourrait entendre (`Triggering::spent()`, fiche 3.29)"
        )));
    }
    if let Some(listener) = may_hear_a_block_use(&after, seat, unit) {
        return Err(NotPorted::new(format!(
            "l'usage de {{Blocker}} que `{listener}` pourrait entendre (`Triggering::heard()`, fiche 3.29)"
        )));
    }

    Ok(after)
}
