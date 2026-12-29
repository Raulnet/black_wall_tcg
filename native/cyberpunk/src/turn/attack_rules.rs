//! `Request\Turn\AttackRules` — déclarer une attaque (9.3), jugée sans l'offre entière (fiche 3.12).
//!
//! **Ce qui peut attaquer, et quoi** (`AttackRules.php`) : l'attaquant est une Unit du terrain du siège qui n'est pas
//! un Gear équipé (`Board::bodies()` : une Legend jouée au field en est une, 4.5), prête (9.3.1), sans Lag (9.3.1.1)
//! sauf permission ; la cible est une Unit du terrain du rival, dépensée (9.3.2.1), ou le Gig area du rival quand il
//! tient un Gig (9.3.2.2). Une attaque ne coûte rien : l'attaquant est dépensé par l'attaque (9.3.3).
//!
//! **Le verdict ne dépend pas de l'offre entière** : les candidats de `attack` sont chaque attaquant du terrain croisé
//! avec chaque Unit du rival et son Gig area (`candidates()`), gardés quand `refusal()` rend `null` ; et
//! `refusal()` refuse justement un attaquant ou une cible qui n'en est pas un. « Dans l'offre » équivaut donc à « pas
//! de refus », comme pour `play_unit` ([le patron de la 3.5](super::pass_rules)).
//!
//! **L'attaquant est jugé d'abord ([`attacker_refusal`]), la cible ensuite ([`target_refusal`])** : [`able`] s'arrête à la
//! première moitié, et dit quelles Units pourraient attaquer s'il y avait une cible.
//!
//! Les refus, dans l'ordre de `AttackRules::refusal()` :
//!
//! | Refus | Règle | Message (celui du PHP) |
//! |---|---|---|
//! | l'arité (`Board::arity`, deux désignations) | `9.3` | « `attack` designates 2 piece(s), not N. » |
//! | l'attaquant n'est pas une Unit prête du terrain du siège (absente, un Gear équipé, dépensée) | `9.3.1` | « X is not a ready Unit of the field of seat N. » |
//! | une interdiction qui couvre l'attaquant ([`forbidding`]) | `2.6` | « X can't attack: « texte » (carte) takes precedence. » — ligne persistante ou effet à durée, lus ensemble par [`super::restrictions`] (fiche 3.27) ; une interdiction « the turn they're played » (`turn_played`) ne mord que sur une Unit qui a Lag (`played || lag`, 5.6.4, 11.3.2) |
//! | une restriction (« can only attack rival Units ») vers le Gig area ([`restricted`]) | `9.3.2.3` | « X can only attack rival Units. » — ne vaut que pour la carte « this » de la ligne (`self`), que seule une ligne persistante porte |
//! | l'attaquant a Lag, et rien ne le lève ([`grants`]) | `9.3.1.1` | « X is lagging: a lagging Unit can't attack. » |
//! | le Gig area du rival est vide | `9.3.2.2` | « The Gig area of seat N is empty. » |
//! | la cible n'est ni une Unit du terrain du rival ni son Gig area | `9.3.2` | « X is neither a Unit of the field of seat N nor its Gig area. » |
//! | la cible est prête | `9.3.2.1` | « X is ready: only a spent rival Unit is a valid attack target. » — sauf [`READY_BLOCKERS`] avec {Blocker} sur la cible (FAQ A277) ou [`READY_UNITS`] (ADR 0543) |
//!
//! <a id="les-permissions"></a>
//! **Ce que les effets changent** (`Effect\Persistent\AttackPermits`, 9.3.2.3) : une interdiction, une restriction ou
//! une permission d'attaquer — une ligne persistante d'une carte en jeu, ou un effet à durée — répond par
//! [`super::restrictions`] (`Restrictions::inForce()`, **persistantes d'abord**, puis `effects.lasting`), et un
//! mot-clef lève Lag ({Adrenaline}, 11.27.2 ; {Go Solo}, 11.29.1 — lus depuis la fiche 3.25 par
//! [`crate::effect::persistent::has_keyword`] et [`crate::effect::persistent::soloed`]). Une interdiction gagne sur
//! toute permission (2.6, FAQ A62, A170, A181). Les permissions que [`grants`] sert, chacune une fois :
//!
//! | Forme | Permission |
//! |---|---|
//! | une ligne persistante « this Unit can attack rival Units the turn it's played » (Sandayu Oda) | [`LAGGING_UNITS`] |
//! | une ligne persistante « … can attack their Gig area the turn it's played » (Nadia) | [`LAGGING_GIG_AREA`] |
//! | une ligne persistante « … can attack ready Units with {Blocker} » (Valentino Guerrera) | [`READY_BLOCKERS`] |
//! | un effet à durée qui couvre l'attaquant (« It can attack rival Units this turn », Yorinobu) | [`LAGGING_UNITS`], ou [`READY_UNITS`] si borné au prochain attack (ADR 0543) |
//! | {Adrenaline} imprimée, héritée, donnée ou eue, ou {Go Solo} donné | [`LAGGING`] |
//!
//! Les formes de lignes persistantes sont épinglées par le recensement suivi de
//! [`crate::effect::persistent::reader`] (`check_served`, review 3.25) et par celui de
//! [`super::restrictions`] : une forme qu'aucune carte du corpus n'imprime rend `unserved_form` avant
//! d'atteindre ces lectures, jamais le silence.

use crate::cards::ast::{
    Allegiance, Duration, Instruction, Keyword, Modality, Ref, State, Target, TargetType, Verb, Zone,
};
use crate::effect::persistent::Question;
use crate::referee::Guard;
use crate::request::{ActionKind, ActionVerdict, LegalAction, designation};
use crate::state::{CardInstance, GameState, Readiness};

use super::index;
use super::restrictions::{self, InForce};

/// `AttackPermits::LAGGING_UNITS` — « … can attack rival Units the turn it's played » : Lag levé contre une
/// Unit rivale (elle reste une cible dépensée, FAQ A240, A304).
pub(crate) const LAGGING_UNITS: &str = "lagging_units";
/// `AttackPermits::LAGGING_GIG_AREA` — « … can attack their Gig area the turn it's played ».
pub(crate) const LAGGING_GIG_AREA: &str = "lagging_gig_area";
/// `AttackPermits::READY_BLOCKERS` — « … can attack ready Units with {Blocker} » (FAQ A277).
const READY_BLOCKERS: &str = "ready_blockers";
/// `AttackPermits::READY_UNITS` — « the next time this Unit attacks this turn, it may attack ready Units »
/// (ADR 0543, E8/2.23.2).
const READY_UNITS: &str = "ready_units";
/// `AttackPermits::LAGGING` — {Adrenaline} (11.27.2) et {Go Solo} (11.29.1) : Lag levé contre toute cible.
pub(crate) const LAGGING: &str = "lagging";

/// `AttackRules::candidates()` : chaque attaquant du terrain du siège (`Board::bodies()`) croisé avec chaque Unit du
/// terrain du rival puis son Gig area, dans cet ordre — lus par l'obligation d'attaquer de `PassRules`.
pub(super) fn candidates(state: &GameState, seat: i64) -> Vec<LegalAction> {
    let rival = 1 - seat;
    let bodies = |seat: i64| -> Vec<String> {
        state.seats[index(seat)]
            .zones
            .field
            .iter()
            .filter(|card| card.equipped_to.is_none())
            .map(|card| card.id.clone())
            .collect()
    };
    let mut targets = bodies(rival);
    targets.push(designation::gig_area(rival));
    let mut actions = Vec::new();
    for attacker in bodies(seat) {
        for target in &targets {
            // Une identité de l'état est une identité valide : `LegalAction::new` n'a rien à refuser.
            if let Ok(action) = LegalAction::new(ActionKind::Attack, vec![attacker.clone(), target.clone()]) {
                actions.push(action);
            }
        }
    }

    actions
}

/// Le jugement de `attack:…` à la demande `main_phase` : accepté quand `refusal()` ne refuse rien.
pub(super) fn judge(question: &Question, seat: i64, action: LegalAction) -> Result<ActionVerdict, Guard> {
    Ok(match refusal(question, seat, &action)? {
        Some(refused) => refused,
        None => ActionVerdict::accept(action),
    })
}

/// `AttackRules::refusal()` : `Ok(None)` quand l'attaque est dans l'offre, `Ok(Some(refus))` sinon, `Err` quand une
/// lecture que le PHP fait rend sa garde. Ses quatre lectures des effets persistants, et celles de chaque couple
/// jugé par la même [`Question`], n'en font qu'une (E13/2.6).
pub(super) fn refusal(question: &Question, seat: i64, action: &LegalAction) -> Result<Option<ActionVerdict>, Guard> {
    let designates = action.designates();
    if designates.len() != 2 {
        return Ok(Some(ActionVerdict::refuse(
            ActionKind::Attack.rule(),
            format!("`attack` designates 2 piece(s), not {}.", designates.len()),
        )));
    }
    let (attacker, target) = (&designates[0], &designates[1]);
    let gig_area = designation::gig_area_of(target) == Some(1 - seat);

    match attacker_refusal(question, seat, attacker, gig_area)? {
        Ok(grants) => target_refusal(question, 1 - seat, target, &grants),
        Err(refused) => Ok(Some(refused)),
    }
}

/// Les Units du siège que rien n'empêche d'attaquer, qu'il y ait ou non quelque chose à attaquer (cyberpunk E16/2.3, ADR
/// 0910, point 15) : celles dont [`attacker_refusal`] accepte l'attaque contre un genre de cible au moins, une Unit adverse
/// ou le Gig area. **L'offre n'en dépend pas** : elle juge en plus la cible ([`refusal`]).
pub(crate) fn able<'a>(question: &Question<'a>, seat: i64) -> Result<Vec<&'a CardInstance>, Guard> {
    let mut able = Vec::new();
    for unit in &question.state().seats[index(seat)].zones.field {
        if attacker_refusal(question, seat, &unit.id, false)?.is_ok()
            || attacker_refusal(question, seat, &unit.id, true)?.is_ok()
        {
            able.push(unit);
        }
    }

    Ok(able)
}

/// Les Units prêtes de `seat` que seule une interdiction de l'autre siège empêche d'attaquer, chacune avec la première qui la
/// retient (cyberpunk E17/2.9, `counters.md#tempo`). **Pour le relevé seul**, comme [`able`].
pub(crate) fn held<'a>(question: &Question<'a>, seat: i64) -> Result<Vec<(&'a CardInstance, InForce<'a>)>, Guard> {
    let mut held = Vec::new();
    for unit in &question.state().seats[index(seat)].zones.field {
        if unit.equipped_to.is_some() || unit.state != Some(Readiness::Ready) {
            continue;
        }
        if let Some(forbidden) = forbidding(question, seat, unit)?
            && unhindered(question, seat, unit)?
        {
            held.push((unit, forbidden));
        }
    }

    Ok(held)
}

/// Si cette Unit pourrait attaquer, prête et sans les interdictions de l'autre siège : aucune du sien ne la couvre, et Lag ne la
/// retient pas contre un genre de cible au moins.
pub(crate) fn unhindered(question: &Question, seat: i64, unit: &CardInstance) -> Result<bool, Guard> {
    if unit.equipped_to.is_some() {
        return Ok(false);
    }
    for in_force in restrictions::in_force(question, Verb::Attack, Modality::Cannot)? {
        if in_force.controller == seat && forbids(question, &in_force, seat, unit)? {
            return Ok(false);
        }
    }
    let grants = grants(question, seat, unit)?;

    Ok(!lagging(unit, &grants, false) || (!lagging(unit, &grants, true) && !restricted(question, unit)?))
}

/// Si Lag retient l'attaquant contre ce genre de cible (9.3.1.1). E8/2.22 : il est levé par la permission qui vise cette cible, ou
/// par {Adrenaline} / {Go Solo} contre toute cible.
fn lagging(unit: &CardInstance, grants: &[String], gig_area: bool) -> bool {
    let aimed = if gig_area { LAGGING_GIG_AREA } else { LAGGING_UNITS };

    unit.lag && !grants.iter().any(|grant| grant == aimed || grant == LAGGING)
}

/// Ce que l'attaquant se voit refuser contre ce genre de cible, le Gig area ou une Unit, avant de regarder la cible ;
/// sinon ses permissions, que la cible lit.
fn attacker_refusal(
    question: &Question,
    seat: i64,
    attacker: &str,
    gig_area: bool,
) -> Result<Result<Vec<String>, ActionVerdict>, Guard> {
    let state = question.state();
    let field = &state.seats[index(seat)].zones.field;
    let unit = field.iter().find(|card| card.id == attacker);
    let Some(unit) = unit.filter(|unit| unit.equipped_to.is_none() && unit.state == Some(Readiness::Ready)) else {
        return Ok(Err(ActionVerdict::refuse(
            "9.3.1",
            format!("{attacker} is not a ready Unit of the field of seat {seat}."),
        )));
    };
    // `AttackPermits::forbidding()` (2.6) : la première interdiction qui couvre l'attaquant l'emporte, ligne
    // persistante ou effet à durée (`Restrictions::inForce()`, persistantes d'abord).
    if let Some(forbidden) = forbidding(question, seat, unit)? {
        return Ok(Err(ActionVerdict::refuse(
            "2.6",
            format!(
                "{} can't attack: « {} » ({}) takes precedence.",
                attacker, forbidden.node.text, forbidden.card
            ),
        )));
    }
    // `AttackPermits::restricted()` (9.3.2.3) : « can only attack rival Units » ne barre que le Gig area, et ne
    // vaut que pour la carte « this » de la ligne.
    if gig_area && restricted(question, unit)? {
        return Ok(Err(ActionVerdict::refuse(
            "9.3.2.3",
            format!("{attacker} can only attack rival Units."),
        )));
    }
    let grants = grants(question, seat, unit)?;
    if lagging(unit, &grants, gig_area) {
        return Ok(Err(ActionVerdict::refuse(
            "9.3.1.1",
            format!("{attacker} is lagging: a lagging Unit can't attack."),
        )));
    }

    Ok(Ok(grants))
}

/// `AttackRules::target()` : le Gig area du rival s'il tient un Gig, ou une Unit dépensée de son terrain — une
/// cible prête acceptée par une permission (`READY_BLOCKERS` avec {Blocker} sur elle, `READY_UNITS`).
fn target_refusal(
    question: &Question,
    rival: i64,
    target: &str,
    grants: &[String],
) -> Result<Option<ActionVerdict>, Guard> {
    let zones = &question.state().seats[index(rival)].zones;
    if designation::gig_area_of(target) == Some(rival) {
        return Ok(zones
            .gig
            .is_empty()
            .then(|| ActionVerdict::refuse("9.3.2.2", format!("The Gig area of seat {rival} is empty."))));
    }
    let unit = zones.field.iter().find(|card| card.id == target);
    let Some(unit) = unit.filter(|unit| unit.equipped_to.is_none()) else {
        return Ok(Some(ActionVerdict::refuse(
            "9.3.2",
            format!("{target} is neither a Unit of the field of seat {rival} nor its Gig area."),
        )));
    };
    // E8/2.20, 2.5 : « … can attack ready Units with {Blocker} » — la cible prête est acceptée si elle a
    // {Blocker}, imprimé ou hérité (FAQ A277).
    if grants.iter().any(|grant| grant == READY_BLOCKERS) && has_blocker(question, target)? {
        return Ok(None);
    }
    // E8/2.23.2, ADR 0543 : « it may attack ready Units », sa prochaine attaque de ce tour.
    if grants.iter().any(|grant| grant == READY_UNITS) {
        return Ok(None);
    }

    Ok((unit.state != Some(Readiness::Spent)).then(|| {
        ActionVerdict::refuse(
            "9.3.2.1",
            format!("{target} is ready: only a spent rival Unit is a valid attack target."),
        )
    }))
}

/// `AttackPermits::forbidding()` : la première interdiction `attack` / `cannot` en vigueur qui couvre
/// l'attaquant — « can't » gagne (2.6). `$played = $inForce->lasting() || 'turn_played' !== duration` : une
/// interdiction « the turn they're played » ne mord que sur une Unit qui a Lag (5.6.4, 11.3.2 : chaque Unit
/// perd Lag à la fin du tour où elle est entrée) — maxtac-suppression-team ne refuse pas un attaquant sans Lag.
pub(crate) fn forbidding<'a>(
    question: &Question<'a>,
    seat: i64,
    attacker: &CardInstance,
) -> Result<Option<InForce<'a>>, Guard> {
    for in_force in restrictions::in_force(question, Verb::Attack, Modality::Cannot)? {
        if forbids(question, &in_force, seat, attacker)? {
            return Ok(Some(in_force));
        }
    }

    Ok(None)
}

/// Si cette interdiction d'attaquer mord sur cette Unit ([`forbidding`]).
fn forbids(question: &Question, in_force: &InForce, seat: i64, attacker: &CardInstance) -> Result<bool, Guard> {
    let played = in_force.lasting() || in_force.node.duration != Some(Duration::TurnPlayed);

    Ok(restrictions::covers(question.state(), in_force, &attacker.id, seat)? && (played || attacker.lag))
}

/// `AttackPermits::restricted()` : une restriction `attack` / `only` en vigueur vaut pour l'attaquant quand
/// `attacker->id === $inForce->self` — le « this » d'une ligne persistante, qu'un effet à durée n'a pas.
fn restricted(question: &Question, attacker: &CardInstance) -> Result<bool, Guard> {
    for in_force in restrictions::in_force(question, Verb::Attack, Modality::Only)? {
        if in_force.self_ == Some(attacker.id.as_str()) {
            return Ok(true);
        }
    }

    Ok(false)
}

/// `AttackPermits::grants()` : les permissions de l'attaquant MAINTENANT, chacune une fois
/// (`array_values(array_unique())`) — un effet à durée qui le couvre (`READY_UNITS` borné au prochain attack,
/// ADR 0543, ou `LAGGING_UNITS`), sa propre ligne persistante ([`granted`]), et {Adrenaline} / {Go Solo}
/// (`LAGGING`, lus depuis la fiche 3.25).
pub(crate) fn grants(question: &Question, seat: i64, attacker: &CardInstance) -> Result<Vec<String>, Guard> {
    let state = question.state();
    let mut grants: Vec<String> = Vec::new();
    for in_force in restrictions::in_force(question, Verb::Attack, Modality::Can)? {
        if in_force.lasting() && restrictions::covers(state, &in_force, &attacker.id, seat)? {
            // E8/2.23.2 : « may attack ready Units » la prochaine fois (ADR 0543) ; « can attack (spent)
            // rival Units », Lag levé, la cible restant dépensée (FAQ A304).
            let grant = if crate::effect::choice_verbs::next_attack(in_force.node) {
                READY_UNITS
            } else {
                LAGGING_UNITS
            };
            push_once(&mut grants, grant);
        } else if !in_force.lasting() && in_force.self_ == Some(attacker.id.as_str()) {
            // `(string) granted($fields)` : une forme non lue vaudrait `""` — aucune ligne exécutée ne
            // l'imprime (`PersistentForms::attack` l'exige, le recensement suivi refuse les autres d'abord).
            push_once(&mut grants, granted(in_force.node).unwrap_or(""));
        }
    }
    // E8/2.22 : {Adrenaline} (11.27.2) et {Go Solo} (11.29.1) lèvent Lag contre toute cible.
    if crate::effect::persistent::has_keyword(question, &attacker.id, Keyword::Adrenaline)?
        || crate::effect::persistent::soloed(state, question.book(), &attacker.id)?
    {
        push_once(&mut grants, LAGGING);
    }

    Ok(grants)
}

/// `array_values(array_unique($grants))` : chaque permission une fois, dans l'ordre du PHP.
fn push_once(grants: &mut Vec<String>, grant: &str) {
    if !grants.iter().any(|one| one == grant) {
        grants.push(grant.to_owned());
    }
}

/// `AttackPermits::granted()` : la permission qu'une instruction `attack` / `can` accorde, `None` pour une
/// forme non lue — le PHP la cast alors en `""` (`(string) null`), qu'aucune ligne exécutée n'imprime.
pub(crate) fn granted(instruction: &Instruction) -> Option<&'static str> {
    let target = instruction.target.as_ref();
    if instruction.duration == Some(Duration::TurnPlayed) {
        if target.is_some_and(rival_units) {
            return Some(LAGGING_UNITS);
        }
        if target.is_some_and(|target| target.reference == Some(Ref::Their) && target.zone == Some(Zone::GigArea)) {
            return Some(LAGGING_GIG_AREA);
        }
        return None;
    }
    let filters = target.and_then(|target| target.filters.as_deref()).unwrap_or(&[]);
    let blocker = filters.len() == 1
        && filters[0].keyword == Some(Keyword::Blocker)
        && target.is_some_and(|target| {
            target.states.as_deref() == Some([State::Ready].as_slice())
                && target.types.as_deref() == Some([TargetType::Unit].as_slice())
        });

    (instruction.duration.is_none() && blocker).then_some(READY_BLOCKERS)
}

/// `PersistentForms::rivalUnits()` : « rival Units » — l'allégeance `rival`, les types `[unit]`, et aucune
/// autre clef que `allegiance`, `types` et `text`.
pub(crate) fn rival_units(target: &Target) -> bool {
    target.allegiance == Some(Allegiance::Rival)
        && target.types.as_deref() == Some([TargetType::Unit].as_slice())
        && target.reference.is_none()
        && target.quantifier.is_none()
        && target.other.is_none()
        && target.count.is_none()
        && target.players.is_none()
        && target.owner.is_none()
        && target.states.is_none()
        && target.tags.is_none()
        && target.colors.is_none()
        && target.dice.is_none()
        && target.keyword.is_none()
        && target.verb.is_none()
        && target.name.is_none()
        && target.filters.is_none()
        && target.zone.is_none()
        && target.position.is_none()
        && target.chosen_at.is_none()
        && target.designates.is_none()
        && target.antecedent.is_none()
        && target.allegiance_by_rule.is_none()
}

/// `AttackPermits::hasBlocker()` : la cible a-t-elle {Blocker} MAINTENANT — imprimé, hérité d'un Gear, donné
/// par un effet à durée ou eu par une ligne persistante (`Persistents::hasKeyword()`, fiche 3.25).
fn has_blocker(question: &Question, id: &str) -> Result<bool, Guard> {
    crate::effect::persistent::has_keyword(question, id, Keyword::Blocker)
}
