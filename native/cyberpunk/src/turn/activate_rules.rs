//! `Request\Turn\ActivateRules` et la branche `react_activate` de `Request\Turn\QuickRules` (fiche 3.28) :
//! `activate` (8.14, 10.18 à 10.21) et `react_activate` (9.10, 11.30), jugés sans l'offre entière sur [le patron de
//! la 3.5](super::pass_rules). `refusal()` rendu `null` ne suffit pas à accepter : `Offer::judge()` n'accepte que par
//! égalité d'identifiant avec une action de l'offre, et l'offre ne contient que la forme canonique `l{index}`
//! (`Designation::line()`) — `Designation::indexOf()` lit `l00` comme 0 et `refusal()` rend alors `null`, mais le PHP
//! tombe sur le refus générique de la demande. D'où [`canonical_line`], vérifié par [`judge`] et par la branche
//! `react_activate` de [`super::react_rules::judge`].
//!
//! Les refus d'`activate`, dans l'ordre du PHP (`ActivateRules::refusal()`) :
//!
//! | Refus | Règle | Message (celui du PHP) |
//! |---|---|---|
//! | l'arité (deux désignations) ou une carte qui n'est pas un Unit ou une Legend ami face visible du field ou du Legends area, ou un Gear équipé à l'un d'eux | `8.14` | « `activate:…` does not name a friendly face-up Unit or Legend, or a Gear equipped to one, and a line. » |
//! | pas de ligne activée à la désignation (ou une ligne héritée d'un Gear non héritée) | `10.18` | « X has no activated effect at lN. » |
//! | une ligne que le moteur n'exécute pas (le verdict lu dans l'export suivi, [`crate::cards::coverage`]) | `8.14` | « The engine does not execute line N of slug yet (cause): it is not offered. » |
//! | `{Spend}` sur une carte dépensée | `10.19.2` | « X is spent: {Spend} cannot be paid. » |
//! | `{Spend}` sur une Unit en Lag | `8.14.1` | « X is lagging: it cannot activate a {Spend} effect. » |
//! | `N €$` non payable en entier, la carte dépensée pour `{Spend}` mise à part | `11.1.2` | [`crate::pay::Payment::shortfall`] |
//! | un effet invalide (10.20.1, 10.7) : aucune instruction seule n'a de pièce à choisir | `10.20.1` | « Line N of slug has no piece to choose: the effect is invalid (10.7) and cannot be activated. » |
//!
//! **Ce que ce port ne lit pas** rend « non porté » en nommant sa fiche : dans le contrôle de validité, ce que la
//! lecture des candidats ne porte pas encore (verbes 3.21 à 3.24, persistants 3.25, remplacements 3.26,
//! restrictions 3.27 — [`crate::effect::offer::possible`], fiche 3.20) ; un changement de coût d'une forme que
//! `ActivationCost` ne lit pas (le PHP lève, fiche 3.25) ; la Power de la source, lue à l'ouverture par
//! [`crate::effect::engine::activate`] avec les gardes de [`crate::effect::event::seen::current_power`] (3.25, 3.26).
//!
//! `react_activate` juge d'abord le zonage de `QuickRules::activatedFrom()` (le field, ou le Legends area pour une
//! Legend elle-même ou un Gear équipé à une Legend face visible y — ADR 0801, ADR 0810), puis le jugement
//! d'`activate` ci-dessus, puis la ligne {Quick} que le registre exécute (11.30.1).

use crate::cards::ast::{
    Allegiance, CardType, Comparison, LineGenre, Link, Node, OnlyInstruction, Property, Quantity, Ref, Target,
    TargetType, Verb, Zone,
};
use crate::cards::{CardBook, coverage};
use crate::effect::event::seen::zone_of_seat;
use crate::effect::{ability, asked, paths};
use crate::pay::Payment;
use crate::referee::NotPorted;
use crate::request::{ActionKind, ActionVerdict, LegalAction, PendingRequest, designation};
use crate::state::{CardInstance, GameState, GigDie, Readiness, SeatState, ZoneKind};

use super::index;
use super::play_rules::{all_cards, characteristics};

/// Le verdict d'`activate` à la demande `request` du siège `seat` (déjà vérifié : c'est le siège demandé).
/// [`refusal`] décide seul du refus ; accepté, encore faut-il la forme canonique de l'offre — [`canonical_line`],
/// sinon le refus générique de la demande, comme `Offer::judge()` quand l'identifiant n'y figure pas.
pub(crate) fn judge(
    state: &GameState,
    request: &PendingRequest,
    seat: i64,
    action_id: &str,
    action: &LegalAction,
) -> Result<ActionVerdict, NotPorted> {
    let book = super::play_rules::book()?;
    Ok(match refusal(state, seat, action)? {
        Some(refused) => refused,
        None if canonical_line(state, seat, action, book)? => ActionVerdict::accept(action.clone()),
        None => ActionVerdict::refuse(
            request.kind.rule(),
            format!(
                "\"{action_id}\" is not a legal action of the `{}` request.",
                request.kind.as_str()
            ),
        ),
    })
}

/// La forme canonique de la désignation de ligne de l'action : `Designation::indexOf()` lit `l00` comme 0 et
/// [`refusal`] rend `null`, mais `Offer::judge()` n'accepte que l'identifiant exact d'une action de l'offre, et
/// `TurnOffer` ne construit que `activate:{carte},l{index}` (`Designation::line()`). Une désignation lue par un
/// nombre mais non canonique tombe donc sur le refus générique de la demande, mot pour mot.
pub(crate) fn canonical_line(
    state: &GameState,
    seat: i64,
    action: &LegalAction,
    book: &CardBook,
) -> Result<bool, NotPorted> {
    let owner = &state.seats[index(seat)];
    let designates = action.designates();
    let (Some(id), Some(des)) = (designates.first(), designates.get(1)) else {
        return Ok(false);
    };
    let Some(card) = friendly(owner, id) else {
        return Ok(false);
    };
    let Some(line) = line(book, card, des)? else {
        return Ok(false);
    };
    Ok(des == &designation::line(line.index))
}

/// `ActivateRules::refusal()`, ses refus dans l'ordre du PHP. `Ok(None)` quand l'action est dans l'offre.
pub(crate) fn refusal(state: &GameState, seat: i64, action: &LegalAction) -> Result<Option<ActionVerdict>, NotPorted> {
    let book = super::play_rules::book()?;
    let owner = &state.seats[index(seat)];
    let designates = action.designates();
    // `2 === count($action->designates) ? $this->friendly(...) : null`.
    let card = if designates.len() == 2 {
        friendly(owner, &designates[0])
    } else {
        None
    };
    let Some(card) = card else {
        return Ok(Some(ActionVerdict::refuse(
            "8.14",
            format!(
                "`{}` does not name a friendly face-up Unit or Legend, or a Gear equipped to one, and a line.",
                action.id()
            ),
        )));
    };
    let Some(line) = line(book, card, &designates[1])? else {
        return Ok(Some(ActionVerdict::refuse(
            "10.18",
            format!("{} has no activated effect at {}.", card.id, designates[1]),
        )));
    };
    let Some(printed) = line.ability.as_ref() else {
        return Ok(Some(ActionVerdict::refuse(
            "10.18",
            format!("{} has no activated effect at {}.", card.id, designates[1]),
        )));
    };
    // `EngineCoverage::verdict()` : une ligne que le moteur n'exécute pas n'est pas offerte.
    let verdict = coverage::verdict(&card.card, line.index)?;
    if !verdict.executed {
        return Ok(Some(ActionVerdict::refuse(
            "8.14",
            format!(
                "The engine does not execute line {} of {} yet ({}): it is not offered.",
                line.index,
                card.card,
                verdict.cause.as_deref().unwrap_or(verdict.state)
            ),
        )));
    }

    cost(owner, card, printed, book)?.map_or_else(
        || invalid(state, seat, card, line, printed, book),
        |refused| Ok(Some(refused)),
    )
}

/// `QuickRules::refusal()` pour `react_activate` : le zonage d'`activatedFrom()` (11.30.1.2), le jugement
/// d'`activate` ([`refusal`]), puis la ligne {Quick} que le registre exécute (11.30.1).
pub(crate) fn quick_refusal(
    state: &GameState,
    seat: i64,
    action: &LegalAction,
) -> Result<Option<ActionVerdict>, NotPorted> {
    let book = super::play_rules::book()?;
    let card = action.designates().first().map(String::as_str).unwrap_or("");
    let zone = zone_of_seat(&state.seats[index(seat)], card);
    if !activated_from(state, seat, card, zone)? {
        return Ok(Some(ActionVerdict::refuse(
            "11.30.1.2",
            format!("{card} is not a card face up on the field, or a Legend of the Legends area or its Gear."),
        )));
    }
    // `new LegalAction(ActionKind::Activate, $action->designates)` jugée par `ActivateRules::refusal()`.
    let inner = LegalAction::new(ActionKind::Activate, action.designates().to_vec())
        .map_err(|invalid| NotPorted::new(invalid.to_string()))?;
    if let Some(refused) = refusal(state, seat, &inner)? {
        return Ok(Some(refused));
    }

    let line = action.designates().get(1).map(String::as_str).unwrap_or("");
    Ok((!quick(state, seat, book, card, line)?)
        .then(|| ActionVerdict::refuse("11.30.1", format!("{card} has no {{Quick}} line the engine executes."))))
}

/// `QuickRules::activatedFrom()` (11.30.1.2, ADR 0801, ADR 0810) : le field, ou le Legends area pour une Legend
/// elle-même ou un Gear équipé à une Legend face visible y. La carte se cherche dans TOUTES les zones du siège
/// (`QuickRules::card()`), comme le PHP.
fn activated_from(state: &GameState, seat: i64, id: &str, zone: Option<ZoneKind>) -> Result<bool, NotPorted> {
    if zone == Some(ZoneKind::Field) {
        return Ok(true);
    }
    let owner = &state.seats[index(seat)];
    let mut card = if zone == Some(ZoneKind::Legends) {
        all_cards(owner).find(|one| one.id == id)
    } else {
        None
    };
    if let Some(equipped_to) = card.and_then(|one| one.equipped_to.clone()) {
        let holder = all_cards(owner).find(|one| one.id == equipped_to);
        card = match holder {
            Some(holder) if holder.face_up && zone_of_seat(owner, &holder.id) == Some(ZoneKind::Legends) => {
                Some(holder)
            }
            _ => None,
        };
    }

    match card {
        Some(card) if card.equipped_to.is_none() => Ok(characteristics(&card.card)?.card_type == CardType::Legend),
        _ => Ok(false),
    }
}

/// `QuickRules::quick()` pour une ligne activée : la ligne désignée est {Quick} et le registre l'exécute. La
/// désignation illisible lit les lignes `program_effect` — le PHP le fait, l'arité l'a déjà refusée avant.
fn quick(state: &GameState, seat: i64, book: &CardBook, id: &str, line: &str) -> Result<bool, NotPorted> {
    let owner = &state.seats[index(seat)];
    let Some(card) = all_cards(owner).find(|one| one.id == id) else {
        return Ok(false); // `QuickRules::card()` : nulle part, aucune ligne.
    };
    let index = designation::index_of("l", line);
    let genre = if index.is_none() {
        LineGenre::ProgramEffect
    } else {
        LineGenre::Activated
    };
    for one in ability::lines(book, &card.card)? {
        // Le `&&` du PHP court-circuite : le verdict n'est lu que pour une ligne {Quick} du genre et de l'index.
        if one.genre == genre
            && (index.is_none() || index == Some(one.index))
            && one.ability.as_ref().is_some_and(|ability| ability.quick)
            && coverage::verdict(&card.card, one.index)?.executed
        {
            return Ok(true);
        }
    }

    Ok(false)
}

/// `ActivateRules::friendly()` (8.14) : une carte face visible du field ou du Legends area du siège — un Gear
/// équipé seulement si son porteur y est dans la même zone.
fn friendly<'a>(owner: &'a SeatState, id: &str) -> Option<&'a CardInstance> {
    for zone in [ZoneKind::Field, ZoneKind::Legends] {
        if let Some(card) = zone_cards(owner, zone).iter().find(|card| card.id == id)
            && card.face_up
        {
            return match &card.equipped_to {
                None => Some(card),
                Some(holder) => zone_cards(owner, zone)
                    .iter()
                    .find(|one| one.id == *holder)
                    .map(|_| card),
            };
        }
    }

    None
}

/// `ActivateRules::line()` : la ligne à l'index désigné, du genre activé — d'un Gear, seulement une ligne héritée
/// (`bearer.by: equipped_card`, 4.11.3).
fn line<'a>(
    book: &'a CardBook,
    card: &CardInstance,
    designation: &str,
) -> Result<Option<&'a crate::cards::ast::Line>, NotPorted> {
    let index = designation::index_of("l", designation);
    let gear = characteristics(&card.card)?.card_type == CardType::Gear;
    for line in ability::lines(book, &card.card)? {
        let inherited = !gear
            || line
                .bearer
                .as_ref()
                .is_some_and(|bearer| bearer.by == crate::cards::ast::BearerBy::EquippedCard);
        if Some(line.index) == index && line.genre == LineGenre::Activated && inherited {
            return Ok(Some(line));
        }
    }

    Ok(None)
}

/// `ActivateRules::cost()` (10.19.2, 10.19.3) : `{Spend}` sur une carte prête sans Lag, puis `N €$` payable en
/// entier, la carte dépensée pour `{Spend}` mise à part (11.1.2, 10.19.2, l'exemple de 11.20.1.1).
fn cost(
    owner: &SeatState,
    card: &CardInstance,
    ability: &crate::cards::ast::Ability,
    book: &CardBook,
) -> Result<Option<ActionVerdict>, NotPorted> {
    let spend = ability.cost.as_ref().is_some_and(|cost| cost.spend);
    let spender = spender(owner, card);
    if spend && spender.state != Some(Readiness::Ready) {
        return Ok(Some(ActionVerdict::refuse(
            "10.19.2",
            format!("{} is spent: {{Spend}} cannot be paid.", spender.id),
        )));
    }
    if spend && spender.lag {
        return Ok(Some(ActionVerdict::refuse(
            "8.14.1",
            format!("{} is lagging: it cannot activate a {{Spend}} effect.", spender.id),
        )));
    }
    let eddies = eddies(ability, owner)?;
    if eddies > 0 {
        let except = spend.then_some(spender.id.as_str());
        let shortfall = Payment::new(book)
            .shortfall(owner, eddies, "This effect", except)
            .map_err(NotPorted::new)?;
        if let Some(refused) = shortfall {
            return Ok(Some(refused));
        }
    }

    Ok(None)
}

/// `ActivateRules::spender()` (11.19.1) : la carte dépensée — le porteur d'un Gear, dépensé avec lui (ADR 0559) ;
/// le Gear lui-même quand son porteur n'est nulle part.
fn spender<'a>(owner: &'a SeatState, card: &'a CardInstance) -> &'a CardInstance {
    let Some(equipped_to) = &card.equipped_to else {
        return card;
    };
    let Some(zone) = zone_of_seat(owner, equipped_to) else {
        return card;
    };

    zone_cards(owner, zone)
        .iter()
        .find(|one| one.id == *equipped_to)
        .unwrap_or(card)
}

/// `ActivateRules::invalid()` (E8/2.19, 10.20.1, 10.5 à 10.7) : un effet qui ne peut pas s'appliquer n'est pas
/// activé — lu comme « chaque instruction qui choisit une pièce n'en a aucune à choisir ». Chaque instruction qui
/// se tient seule est demandée (`EffectOffer::applies()`, l'effet se résolvant là sur une copie de l'état) : une qui
/// peut s'appliquer rend l'effet valide (10.6.2 : le reste est ignoré). Les candidats se lisent par la fiche 3.20
/// ([`crate::effect::offer::possible`]) ; ce qu'elle ne lit pas encore (verbes 3.21 à 3.24, persistants 3.25,
/// remplacements 3.26, restrictions 3.27) rend « non porté » en nommant sa fiche.
fn invalid(
    state: &GameState,
    seat: i64,
    card: &CardInstance,
    line: &crate::cards::ast::Line,
    ability: &crate::cards::ast::Ability,
    book: &CardBook,
) -> Result<Option<ActionVerdict>, NotPorted> {
    // La source et l'effet que le PHP construit pour la copie : `new EffectSource($card->id, $card->card,
    // $card->owner, $seat, $zone, true)` — le propriétaire de la CARTE, le siège qui répond, face visible tenue
    // pour vraie, sans power — puis `new EffectInstance($state->effects->sequence + 1, $seat, $source, $line->index)`.
    let effect = crate::state::EffectInstance {
        id: state.effects.sequence + 1,
        controller: seat,
        source: crate::state::EffectSource {
            id: card.id.clone(),
            card: card.card.clone(),
            owner: card.owner,
            seat: Some(seat),
            zone: zone_of_seat(&state.seats[index(seat)], &card.id),
            face_up: true,
            power: None,
        },
        line: line.index,
        trigger: None,
        node: None,
        bound: Vec::new(),
    };
    let mut asked_any = false;
    for (index, _) in ability.effects.iter().enumerate() {
        let place = format!("effects.{index}");
        let Some(node) = paths::at(ability, &place) else {
            return Err(NotPorted::new(format!(
                "The place \"{place}\" names no node of the ability."
            )));
        };
        if !stands_alone(node) {
            continue;
        }
        asked_any = true;
        // `$resolving = $state->withEffects($state->effects->queued($state->effects->pending, $at))` : la copie où
        // l'effet se résout à `effects.{index}` ; `applies()` y lit `Asked::of()` puis `EffectOffer::possible()`.
        let mut resolving = state.clone();
        resolving.effects.resolving = Some(crate::state::Resolution {
            effect: effect.clone(),
            next: place.clone(),
            done: Vec::new(),
        });
        let asked = asked::Asked::of(&resolving, book)?;
        if crate::effect::offer::possible(&resolving, &asked, seat, book)? {
            return Ok(None);
        }
    }

    Ok(asked_any.then(|| {
        ActionVerdict::refuse(
            "10.20.1",
            format!(
                "Line {} of {} has no piece to choose: the effect is invalid (10.7) and cannot be activated.",
                line.index, card.card
            ),
        )
    }))
}

/// `ActivateRules::standsAlone()` : une instruction qui se tient seule — pas liée à la précédente (`if_you_do`,
/// `otherwise`, `instead`), pas un `discard` (E8/2.23.1, FAQ A202), pas un « Play … from your hand » (E8/2.23.12,
/// FAQ A219), sans filtre sur « the discarded card » ni rôle nommé par un antécédent (« that Unit »).
fn stands_alone(node: &Node) -> bool {
    let Node::Instruction(instruction) = node else {
        return false;
    };
    let tied = matches!(instruction.link, Some(Link::IfYouDo | Link::Otherwise | Link::Instead))
        || instruction.verb == Verb::Discard
        || (instruction.verb == Verb::Play && instruction.from.as_deref() == Some([Zone::Hand].as_slice()));
    if tied {
        return false;
    }
    if let Some(target) = &instruction.target
        && let Some(filters) = &target.filters
        && filters
            .iter()
            .any(|filter| form_is_discarded(filter.reference.as_ref()))
    {
        return false;
    }
    for role in [&instruction.actor, &instruction.target, &instruction.object] {
        if role.as_ref().is_some_and(|role| role.antecedent.is_some()) {
            return false;
        }
    }

    true
}

/// `Reference::form()` vaut `discarded` : la propriété `cost` d'« the discarded card » (`of.verb: discard`,
/// `of.quantifier: the`). Les autres formes (`gigs`, `units`) ne peuvent pas coïncider — la propriété y est `value`
/// ou `power`.
fn form_is_discarded(reference: Option<&Quantity>) -> bool {
    let Some(reference) = reference else {
        return false;
    };
    if reference.property != Property::Cost {
        return false;
    }
    let Some(of) = reference.of.as_deref() else {
        return false;
    };
    if of.reference.is_some() {
        return false;
    }

    of.verb == Some(Verb::Discard) && of.quantifier == Some(crate::cards::ast::Quantifier::The)
}

/// `ActivationCost::eddies()` (E8/2.23.2) : les €$ que la ligne demande — le imprimé `N €$`, changé par ses
/// `costChanges` (« This effect costs -1 €$ for each friendly Gig with 8+ value »), jamais sous 0 (FAQ A137).
/// Une forme que `ActivationCost::unread()` ne lit pas lève en PHP : « non porté » ici, en nommant la fiche 3.25.
pub(crate) fn eddies(ability: &crate::cards::ast::Ability, owner: &SeatState) -> Result<i64, NotPorted> {
    let mut total = ability.cost.as_ref().and_then(|cost| cost.eddies).unwrap_or(0);
    for change in ability.cost_changes.as_deref().unwrap_or(&[]) {
        let OnlyInstruction::Instruction(change) = change;
        if let Some(unread) = unread_cost_change(change) {
            return Err(NotPorted::new(format!(
                "« {} »: not read, the line is not executed ({unread}, fiche 3.25)",
                change.text
            )));
        }
        let filters = change.for_each.as_ref().map(gigs_by);
        let times = match filters {
            None => 1,
            Some(None) => {
                return Err(NotPorted::new(format!(
                    "« {} »: not read, the line is not executed (un change de coût d'une forme que `ProgramCost::gigsBy()` ne lit pas, fiche 3.25)",
                    change.text
                )));
            }
            Some(Some(filters)) => owner.zones.gig.iter().filter(|die| gig_matches(die, &filters)).count() as i64,
        };
        total += change.cost_change.as_ref().and_then(|change| change.value).unwrap_or(0) * times;
    }

    Ok(total.max(0))
}

/// `ActivationCost::unread()` : la forme lue d'un changement de coût — `verb: cost`, l'acteur « This effect »
/// (`ref: this`, `types: [effect]`), un `costChange.value` entier, un `forEach` que `ProgramCost::gigsBy()` lit,
/// et aucune autre clef. Rend la raison quand la forme n'est pas lue.
fn unread_cost_change(change: &crate::cards::ast::Instruction) -> Option<&'static str> {
    if change.verb != Verb::Cost {
        return Some("verbe");
    }
    // Les clefs lues (`ActivationCost::KEYS`) : kind, verb, actor, costChange, forEach, text — toutes les autres
    // sont absentes du nœu brut, donc `None` ici.
    if change.modality.is_some()
        || change.target.is_some()
        || change.object.is_some()
        || change.amount.is_some()
        || change.power.is_some()
        || change.keyword.is_some()
        || change.source.is_some()
        || change.from.is_some()
        || change.to.is_some()
        || change.zone_owner.is_some()
        || change.passive.is_some()
        || change.in_fight.is_some()
        || change.duration.is_some()
        || change.counted_at.is_some()
        || change.minimum.is_some()
        || change.free.is_some()
        || change.order.is_some()
        || change.frequency.is_some()
        || change.during.is_some()
        || change.condition.is_some()
        || change.link.is_some()
        || change.instead_of.is_some()
        || change.bound.is_some()
        || change.options.is_some()
    {
        return Some("clef");
    }
    let actor_read = change.actor.as_ref().is_some_and(|actor| {
        actor.reference == Some(Ref::This) && actor.types.as_deref() == Some([TargetType::Effect].as_slice())
    });
    if !actor_read {
        return Some("acteur");
    }
    if change.cost_change.as_ref().and_then(|change| change.value).is_none() {
        return Some("costChange");
    }
    if change
        .for_each
        .as_ref()
        .is_some_and(|for_each| gigs_by(for_each).is_none())
    {
        return Some("forEach");
    }

    None
}

/// `ProgramCost::gigsBy()` : les filtres d'un `forEach` sur les Gigs amis — `types: [gig]`, `allegiance: friendly`,
/// pas d'`states`, chaque filtre sur la `value` entière. `None` quand la forme n'est pas lue.
fn gigs_by(for_each: &Target) -> Option<Vec<(String, i64)>> {
    if for_each.types.as_deref() != Some([TargetType::Gig].as_slice())
        || for_each.allegiance != Some(Allegiance::Friendly)
        || for_each.states.is_some()
    {
        return None;
    }
    let mut filters = Vec::new();
    for filter in for_each.filters.as_deref().unwrap_or(&[]) {
        if filter.property != Some(Property::Value) {
            return None;
        }
        let value = filter.value?;
        filters.push((comparison_str(filter.comparison), value));
    }

    Some(filters)
}

/// Le `comparison` du filtre, tel que le PHP le lit (`(string) ($filter['comparison'] ?? '')`).
fn comparison_str(comparison: Option<Comparison>) -> String {
    match comparison {
        None => String::new(),
        Some(Comparison::Le) => "le".to_owned(),
        Some(Comparison::Ge) => "ge".to_owned(),
        Some(Comparison::Lt) => "lt".to_owned(),
        Some(Comparison::Gt) => "gt".to_owned(),
        Some(Comparison::Eq) => "eq".to_owned(),
        Some(Comparison::Even) => "even".to_owned(),
        Some(Comparison::Odd) => "odd".to_owned(),
        Some(Comparison::Different) => "different".to_owned(),
        Some(Comparison::NotShared) => "not_shared".to_owned(),
    }
}

/// `ProgramCost::matches()` : chaque filtre tient sur la valeur du dé — une comparaison inconnue ne tient pas.
fn gig_matches(die: &GigDie, filters: &[(String, i64)]) -> bool {
    filters.iter().all(|(comparison, value)| match comparison.as_str() {
        "ge" => die.value >= *value,
        "le" => die.value <= *value,
        "gt" => die.value > *value,
        "lt" => die.value < *value,
        "eq" => die.value == *value,
        _ => false,
    })
}

/// Les cartes d'une zone du siège — `SeatState::cards($zone)`.
fn zone_cards(seat: &SeatState, zone: ZoneKind) -> &Vec<CardInstance> {
    match zone {
        ZoneKind::Hand => &seat.zones.hand,
        ZoneKind::Deck => &seat.zones.deck,
        ZoneKind::Field => &seat.zones.field,
        ZoneKind::Legends => &seat.zones.legends,
        ZoneKind::Eddies => &seat.zones.eddies,
        ZoneKind::Trash => &seat.zones.trash,
        ZoneKind::Removed => &seat.zones.removed,
        ZoneKind::Fixer | ZoneKind::Gig => unreachable!("une zone de dés ne tient pas de carte"),
    }
}
