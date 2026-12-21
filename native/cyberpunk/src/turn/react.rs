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
//! évènements entendent est EXÉCUTÉ (fiche 3.29) : la dépense (`spend`, 10.16.3) d'abord, puis l'usage (`use`,
//! mot-clef `blocker`, 11.28.2, l'Unit ACTRICE), chacun sur l'état que le temps précédent a laissé. Un effet rendu en
//! attente ferme la demande `react` (`Reached::closed()`, 9.11) ; rien en attente, elle RESTE ouverte (9.7 : bloquer
//! deux fois est permis, FAQ A3, A153).

use crate::cards::ast::{Keyword, Verb};
use crate::effect::event::occurrence::Occurrence;
use crate::effect::event::seen::Seen;
use crate::fact::Fact;
use crate::referee::NotPorted;
use crate::state::{Attack, AttackStep, GameState, Readiness};
use crate::turn::skipped::Reached;

use super::index;
use super::play::Played;
use super::play_rules::book;
use super::triggering::Triggering;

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
pub(crate) fn block(state: &GameState, fact: &Fact) -> Result<Played, NotPorted> {
    let seat = fact.seat();
    let unit = fact
        .designates()
        .first()
        .ok_or_else(|| NotPorted::new("un blocage qui ne désigne aucune Unit".to_owned()))?;
    let book = book()?;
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

    let triggering = Triggering::new(book);
    // `(new Reached($blocked, 0, []))->then($this->triggering->spent($blocked, [$unit]))` (10.16.3) : la dépense
    // entendue D'ABORD.
    let blocked = Reached {
        state: after.clone(),
        count: 0,
        skipped: Vec::new(),
    };
    let mut reached = blocked.then(Some(triggering.spent(&after, std::slice::from_ref(unit))?));
    // `$seen = $this->triggering->seen($reached->state, $unit)` puis `heard()` de l'évènement `use` au mot-clef
    // `blocker` (11.28.2) — l'Unit ACTRICE (« When this Unit uses {Blocker} »).
    if let Some(seen) = Seen::of(&reached.state, unit)? {
        let event = Occurrence {
            verb: Verb::Use,
            seat,
            actor: Some(seen),
            target: None,
            dice: Vec::new(),
            keyword: Some(Keyword::Blocker),
        };
        let heard_on = reached.state.clone();
        reached = reached.then(Some(triggering.heard(&heard_on, &event, None)?));
    }
    let skipped = reached.skipped.clone();

    // `new Played($reached->closed(), [], $reached->skipped)` : la demande `react` fermée si un effet est en attente.
    Ok(Played {
        state: reached.closed(),
        paid: Vec::new(),
        skipped,
    })
}
