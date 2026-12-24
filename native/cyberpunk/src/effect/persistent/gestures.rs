//! `Effect\Persistent\Gestures` — ce qu'une ligne persistante change dans un geste du tour (cyberpunk
//! E8/2.23.4, 10.22), relu à chaque lecture par le geste qu'il change, jamais stocké, par
//! [`Question::actives`] :
//!
//! - **un combat gagné** (`win_fight`, 11.4.1.4 : « This Unit wins all fights against CORPO Units ») : il gagne
//!   quels que soient les powers, l'Unit adverse perd (11.4.1.1.1) — lu par `Turn\Fight` (FAQ A133) ; un gagnant
//!   de power 0 ne vainc personne (11.4.2.3.2, FAQ A136) ;
//! - **un blocage interdit** (`block` `cannot`, passif : « If you have less ☆ than a Rival, this Unit can't be
//!   blocked ») : aucune Unit ne peut utiliser {Blocker} sur son attaque, sa condition lue quand le blocage est
//!   offert (FAQ A183) ;
//! - **un appel gratuit** (`call`, « During your turn, you may Call a Legend for free ») : les €$ de l'appel
//!   d'une Legend au tour de son contrôleur valent 0, une fois par tour toujours (11.14.2, FAQ A209) ;
//! - **la première carte d'un genre jouée moins cher chaque tour** (`play`, « Play your first CYBERWARE Gear
//!   each turn for -3 €$, to a minimum of 1 €$ ») : sur les €$ à payer, jamais sur le coût (FAQ A282), non
//!   refusé (A281), dans les deux tours (A280) ; « first » est la première jouée ce tour, Viktor en jeu ou non
//!   (FAQ A121) : [`played`] écrit la marque de la ligne (`effects.oncePerTurn`) pour chaque copie que son
//!   joueur a, quelle que soit sa zone ;
//! - **le prochain Program joué moins cher** (« Your next Program this turn plays for -1 €$ for each friendly
//!   min Gig, to a minimum of 1 €$ », Alt Cunningham) : un effet à durée que son gestionnaire écrit pour son
//!   contrôleur (`effects.lasting`, aucune carte, la réduction comptée à la résolution dans `amount` — FAQ A41),
//!   tous ensemble tenus à leur minimum (A40), dépensés par le prochain Program que son contrôleur joue, de
//!   n'importe quelle zone (A39).

use crate::cards::ast::{
    CardType, Duration, Frequency, Instruction, Line, Modality, Node, Owner, Quantifier, Target, TargetType, Verb,
};
use crate::cards::keys::Keyed;
use crate::cards::{CardBook, coverage};
use crate::effect::ability;
use crate::referee::NotPorted;
use crate::state::{GameState, LastingEffect, TurnMark};

use super::Question;
use super::reader::{all_cards, characteristics, index, self_form};

/// `Gestures::winsFight()` (11.4.1.4) : `$unit` gagne-t-il son combat contre `$opposing` par un effet qui le
/// dit.
pub fn wins_fight(question: &Question, unit: &str, opposing: &str) -> Result<bool, NotPorted> {
    let (state, book) = (question.state(), question.book());
    for active in question.actives()? {
        if active.effect.verb == Verb::WinFight
            && unit == active.self_id()
            && tagged(state, book, opposing, active.effect.target.as_ref())?
        {
            return Ok(true);
        }
    }

    Ok(false)
}

/// `Gestures::unblockable()` : « this Unit can't be blocked », s'appliquant maintenant à l'`unit` qui attaque.
pub fn unblockable(question: &Question, unit: &str) -> Result<bool, NotPorted> {
    for active in question.actives()? {
        if active.effect.verb == Verb::Block
            && active.effect.modality == Some(Modality::Cannot)
            && unit == active.self_id()
        {
            return Ok(true);
        }
    }

    Ok(false)
}

/// `Gestures::callCost()` : les €$ que `$seat` paie pour appeler une Legend, coût imprimé `cost` (11.14.1) — 0
/// au tour de son contrôleur sous « for free ».
pub fn call_cost(question: &Question, seat: i64, cost: i64) -> Result<i64, NotPorted> {
    if question.state().active_seat != Some(seat) {
        return Ok(cost);
    }
    for active in question.actives()? {
        if active.effect.verb == Verb::Call && seat == active.controller {
            return Ok(0);
        }
    }

    Ok(cost)
}

/// `Gestures::playCost()` : les €$ que `$seat` paie pour jouer `$card`, `cost` déjà changé par les lignes de la
/// carte elle-même (11.1.2.1, [`super::cost`]) — chaque ligne « your first … each turn » qui s'applique et n'est
/// pas encore marquée, puis, pour un Program, les effets « your next Program » du siège.
pub fn play_cost(question: &Question, seat: i64, card: &str, cost: i64) -> Result<i64, NotPorted> {
    let (state, book) = (question.state(), question.book());
    let mut cost = cost;
    for active in question.actives()? {
        let effect = active.effect;
        if effect.verb == Verb::Play
            && seat == active.controller
            && kind(book, card, effect.target.as_ref())?
            && !marked(state, active.source_card, active.line, seat)
        {
            cost = reduced(
                cost,
                effect.cost_change.as_ref().and_then(|change| change.value).unwrap_or(0),
                effect.minimum,
            );
        }
    }
    if characteristics(book, card)?.card_type != CardType::Program {
        return Ok(cost);
    }
    let mut change = 0;
    let mut minimum = None;
    for (lasting, node) in next(state, book, seat)? {
        change += lasting.amount.unwrap_or(0);
        if let Some(value) = node.minimum {
            minimum = Some(value);
        }
    }

    Ok(if change == 0 {
        cost
    } else {
        reduced(cost, change, minimum)
    })
}

/// `Gestures::played()` (11.7) : `$card` jouée par `$seat` — la marque de chaque ligne « your first … each
/// turn » de ses copies écrite, et les effets « your next Program » dépensés par un Program.
///
/// Tout est lu avant d'écrire : `$state` est l'état d'arrivée, `$card` encore dans la zone d'où elle est jouée.
pub fn played(mut state: GameState, book: &CardBook, seat: i64, card: &str) -> Result<GameState, NotPorted> {
    let mut marks: Vec<TurnMark> = Vec::new();
    let mut copies: Vec<&str> = Vec::new();
    for one in all_cards(&state.seats[index(seat)]) {
        if !copies.contains(&one.card.slug()) {
            copies.push(&one.card);
        }
    }
    for copy in copies {
        for (line, node) in firsts(book, copy)? {
            if kind(book, card, node.target.as_ref())? && !marked(&state, copy, line.index, seat) {
                marks.push(TurnMark {
                    card: copy.to_owned(),
                    line: line.index,
                    seat,
                    about: None,
                    turn: state.turn,
                });
            }
        }
    }
    let mut spent: Vec<LastingEffect> = Vec::new();
    if characteristics(book, card)?.card_type == CardType::Program {
        spent.extend(
            next(&state, book, seat)?
                .into_iter()
                .map(|(lasting, _)| lasting.clone()),
        );
    }
    state.effects.once_per_turn.extend(marks);
    if !spent.is_empty() {
        state.effects.lasting.retain(|lasting| !spent.contains(lasting));
    }

    Ok(state)
}

/// `Gestures::reads()` : les gestes du tour qu'une ligne persistante change — un combat gagné, un blocage interdit, un
/// appel gratuit, le premier coût de chaque tour.
pub(super) fn reads(effect: &Instruction) -> bool {
    let units = |target: &Target| {
        target.types.as_deref() == Some([TargetType::Unit].as_slice())
            && target.only(&["tags", "types", "allegianceByRule"])
    };
    let legend = |target: &Target| target.types.as_deref() == Some([TargetType::Legend].as_slice());
    match effect.verb {
        Verb::WinFight => {
            effect.only(&["actor", "target", "condition"])
                && self_form(effect.actor.as_ref())
                && effect.target.as_ref().is_some_and(units)
        }
        Verb::Block => {
            effect.only(&["target", "modality", "passive", "condition"])
                && effect.modality == Some(Modality::Cannot)
                && effect.passive == Some(true)
                && self_form(effect.target.as_ref())
        }
        Verb::Call => {
            effect.only(&["target", "free", "duration", "modality"])
                && effect.free == Some(true)
                && effect.duration == Some(Duration::DuringYourTurn)
                && effect.target.as_ref().is_some_and(legend)
        }
        Verb::Play => first_form(effect),
        _ => false,
    }
}

/// `Gestures::nextProgram()` : l'instruction qu'un gestionnaire écrit pour « your next Program » — `play`,
/// acteur `next` `you` `[program]`, un `costChange.value` entier ; `is_int($fields['minimum'] ?? 1)` est toujours
/// vrai (un `minimum` absent vaut 1, entier), il n'est pas rechecké.
pub fn next_program(node: &Instruction) -> bool {
    node.verb == Verb::Play
        && node.actor.as_ref().is_some_and(|actor| {
            actor.quantifier == Some(Quantifier::Next)
                && actor.owner == Some(Owner::You)
                && actor.types.as_deref() == Some([TargetType::Program].as_slice())
        })
        && node.cost_change.as_ref().and_then(|change| change.value).is_some()
}

/// `Gestures::next()` : les effets « your next Program » de `$seat` — un effet à durée de son contrôleur qui ne
/// nomme aucune carte et porte un montant, son nœud une instruction [`next_program`].
fn next<'a>(
    state: &'a GameState,
    book: &'a CardBook,
    seat: i64,
) -> Result<Vec<(&'a LastingEffect, &'a Instruction)>, NotPorted> {
    let mut found = Vec::new();
    for lasting in &state.effects.lasting {
        if lasting.controller != seat || !lasting.cards.is_empty() || lasting.amount.is_none() {
            continue;
        }
        for line in ability::lines(book, &lasting.source.card)? {
            if line.index != lasting.line {
                continue;
            }
            let Some(ability) = line.ability.as_ref() else {
                continue;
            };
            // `Paths::node()` du PHP : une place mal formée lève (le message de la `LogicException`, mot
            // pour mot), une place après la dernière instruction de sa liste ne nomme rien (`null !== $node`
            // faux, le PHP ne retient pas l'effet).
            let node = crate::effect::paths::node_or_raise(ability, &lasting.at)?;
            let Some(node) = node else {
                continue;
            };
            let Node::Instruction(instruction) = node else {
                continue;
            };
            if next_program(instruction) {
                found.push((lasting, instruction.as_ref()));
            }
        }
    }

    Ok(found)
}

/// `Gestures::firsts()` : les lignes « your first … each turn » exécutées d'une carte, avec leur instruction.
fn firsts<'a>(book: &'a CardBook, card: &str) -> Result<Vec<(&'a Line, &'a Instruction)>, NotPorted> {
    let mut found = Vec::new();
    for line in ability::lines(book, card)? {
        if line.genre != crate::cards::ast::LineGenre::Persistent || !coverage::executed(card, line.index)? {
            continue;
        }
        let Some(ability) = line.ability.as_ref() else {
            continue;
        };
        for node in &ability.effects {
            let Node::Instruction(instruction) = node else {
                continue;
            };
            if instruction.verb == Verb::Play && first_form(instruction) {
                found.push((line, instruction.as_ref()));
            }
        }
    }

    Ok(found)
}

/// `Gestures::first()` : la forme « your first … each turn » — `frequency` `each_turn`, un `costChange.value`
/// entier, une cible `first` `you` d'exactement un type, et aucune clef au-delà de celles lues (`is_int` sur un
/// `minimum` absent valant 0, entier, n'est pas rechecké).
fn first_form(effect: &Instruction) -> bool {
    if effect.frequency != Some(Frequency::EachTurn)
        || effect.cost_change.as_ref().and_then(|change| change.value).is_none()
    {
        return false;
    }
    // Les clefs de l'instruction au-delà de `kind`, `verb`, `target`, `costChange`, `minimum`, `frequency`,
    // `text` — un champ `Some` est une clef présente (les artefacts n'écrivent pas les champs nuls).
    if effect.modality.is_some()
        || effect.actor.is_some()
        || effect.object.is_some()
        || effect.amount.is_some()
        || effect.power.is_some()
        || effect.keyword.is_some()
        || effect.source.is_some()
        || effect.from.is_some()
        || effect.to.is_some()
        || effect.zone_owner.is_some()
        || effect.passive.is_some()
        || effect.in_fight.is_some()
        || effect.duration.is_some()
        || effect.for_each.is_some()
        || effect.counted_at.is_some()
        || effect.free.is_some()
        || effect.order.is_some()
        || effect.during.is_some()
        || effect.condition.is_some()
        || effect.link.is_some()
        || effect.instead_of.is_some()
        || effect.bound.is_some()
        || effect.options.is_some()
    {
        return false;
    }
    let Some(target) = effect.target.as_ref() else {
        return false;
    };
    if target.quantifier != Some(Quantifier::First)
        || target.owner != Some(Owner::You)
        || target.types.as_ref().map_or(0, Vec::len) != 1
    {
        return false;
    }
    // Les clefs de la cible au-delà de `quantifier`, `owner`, `tags`, `types`, `text`.
    target.reference.is_none()
        && target.other.is_none()
        && target.count.is_none()
        && target.players.is_none()
        && target.allegiance.is_none()
        && target.states.is_none()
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

/// `Gestures::kind()` : la carte jouée est-elle du genre que « your first CYBERWARE Gear » nomme — son type et
/// ses Tags.
fn kind(book: &CardBook, card: &str, target: Option<&Target>) -> Result<bool, NotPorted> {
    let printed = characteristics(book, card)?;
    let Some(target) = target else {
        return Ok(false);
    };
    let wanted = match printed.card_type {
        CardType::Unit => TargetType::Unit,
        CardType::Legend => TargetType::Legend,
        CardType::Gear => TargetType::Gear,
        CardType::Program => TargetType::Program,
    };
    Ok(target.types.as_deref() == Some([wanted].as_slice()) && tags_match(Some(target), &printed.tags))
}

/// `Gestures::tagged()` : la pièce porte-t-elle chaque Tag que la cible nomme — lus sans casse, comme
/// `PieceFilter` le fait.
fn tagged(state: &GameState, book: &CardBook, piece: &str, target: Option<&Target>) -> Result<bool, NotPorted> {
    for seat in &state.seats {
        for card in all_cards(seat) {
            if card.id == piece {
                return Ok(tags_match(target, &characteristics(book, &card.card)?.tags));
            }
        }
    }

    Ok(false)
}

/// `Gestures::tags()` : les Tags imprimés portent-ils chaque Tag nommé — comparés sans casse (le CardAst les
/// écrit comme le texte les imprime, `CORPO`, le corpus comme sa liste les écrit, `Corpo`).
fn tags_match(target: Option<&Target>, printed: &[String]) -> bool {
    let named: Vec<String> = target
        .and_then(|target| target.tags.as_deref())
        .unwrap_or_default()
        .iter()
        .map(|tag| tag.to_lowercase())
        .collect();
    let printed: Vec<String> = printed.iter().map(|tag| tag.to_lowercase()).collect();

    named.iter().all(|tag| printed.contains(tag))
}

/// `Gestures::reduced()` (11.1.2.1) : les €$ à payer changés de `$change`, jamais sous `$minimum` (ni sous ce
/// qu'ils étaient, s'il était moins) ni 0.
fn reduced(cost: i64, change: i64, minimum: Option<i64>) -> i64 {
    let changed = cost + change;
    match minimum {
        Some(minimum) => cost.min(minimum).max(changed),
        None => changed.max(0),
    }
}

/// `Gestures::marked()` : la ligne de la copie est-elle déjà marquée ce tour — `about` nul, le tour de l'état.
fn marked(state: &GameState, card: &str, line: i64, seat: i64) -> bool {
    state.effects.once_per_turn.iter().any(|mark| {
        mark.card == card && mark.line == line && mark.seat == seat && mark.about.is_none() && mark.turn == state.turn
    })
}
