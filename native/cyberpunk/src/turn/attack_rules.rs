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
//! Les refus, dans l'ordre de `AttackRules::refusal()` :
//!
//! | Refus | Règle | Message (celui du PHP) |
//! |---|---|---|
//! | l'arité (`Board::arity`, deux désignations) | `9.3` | « `attack` designates 2 piece(s), not N. » |
//! | l'attaquant n'est pas une Unit prête du terrain du siège (absente, un Gear équipé, dépensée) | `9.3.1` | « X is not a ready Unit of the field of seat N. » |
//! | une interdiction (« A rival Unit can't attack until your next turn ») | `2.6` | « X can't attack: « texte » (carte) takes precedence. » pour un effet à durée qui nomme l'attaquant ; « non porté » pour une ligne persistante (fiche 3.27) |
//! | une restriction (« can only attack rival Units ») vers le Gig area | `9.3.2.3` | « non porté » ici (fiche 3.27) |
//! | l'attaquant a Lag, et rien ne le lève | `9.3.1.1` | « X is lagging: a lagging Unit can't attack. » |
//! | le Gig area du rival est vide | `9.3.2.2` | « The Gig area of seat N is empty. » |
//! | la cible n'est ni une Unit du terrain du rival ni son Gig area | `9.3.2` | « X is neither a Unit of the field of seat N nor its Gig area. » |
//! | la cible est prête | `9.3.2.1` | « X is ready: only a spent rival Unit is a valid attack target. » |
//!
//! <a id="les-permissions"></a>
//! **Ce que les effets changent** (`Effect\Persistent\AttackPermits`, 9.3.2.3) : une interdiction, une restriction ou
//! une permission d'attaquer — une ligne persistante d'une carte en jeu, ou un effet à durée — et un mot-clef qui lève
//! Lag ({Adrenaline}, 11.27.2 ; {Go Solo}, 11.29.1). Ce port ne LIT pas ces lignes : il reconnaît, sur le patron de
//! [`super::restrictions`], quand l'une POURRAIT changer le verdict, et rend alors « non porté » (fiche 3.27). Les
//! cartes qui impriment une instruction `attack` de modalité `cannot`, `only` ou `can` sont relevées une fois dans
//! l'export suivi des cartes :
//!
//! | Cas | Réponse |
//! |---|---|
//! | une carte du terrain ou du Legends area imprime une telle ligne persistante dont l'acteur est « this » (`Restrictions::covers()` : elle ne couvre qu'elle-même, ou le porteur d'un Gear), et c'est l'attaquant ou un Gear qui lui est équipé | « non porté » |
//! | la même, dont l'acteur est une classe (« Rival Units can't attack the turn they're played ») | « non porté » |
//! | l'une ou l'autre, chaque instruction de durée `turn_played`, et l'attaquant n'a pas Lag | rien ne change (`forbidding()` exige Lag, `granted()` ne fait que le lever) |
//! | un effet à durée de source relevée qui nomme l'attaquant, son instruction `attack` / `cannot` à la place `effects.N`, en vigueur | le refus de 2.6, le premier dans l'ordre de `effects.lasting` |
//! | un autre effet à durée de source relevée qui nomme l'attaquant (une permission), ou qui ne nomme aucune carte (une classe) | « non porté » |
//! | l'attaquant a Lag : {Adrenaline} imprimée par lui ou héritée d'un Gear équipé, donnée par un effet à durée (`keywords.N` ou `effects.N`), eue par une ligne persistante, ou {Go Solo} donnée | Lag levé (lus depuis la 3.25, `Persistents::hasKeyword()` et `soloed()`) |
//! | rien de cela | le verdict du PHP, sans permission |
//!
//! Un effet à durée qui nomme d'AUTRES cartes ne couvre pas l'attaquant (`covers()`) ; une restriction ne vaut que pour
//! sa propre carte (`restricted()` compare à `self`, qu'un effet à durée n'a pas) ; une permission « ready Units with
//! {Blocker} » n'est qu'une ligne persistante « this Unit » (Valentino Guerrera) : chacun est couvert par le tableau.

use std::collections::{BTreeMap, BTreeSet};
use std::sync::LazyLock;

use serde_json::Value;

use crate::cards::TRACKED;
use crate::referee::NotPorted;
use crate::request::{ActionKind, ActionVerdict, LegalAction, designation};
use crate::state::{CardInstance, EffectDuration, GameState, LastingEffect, Readiness};

use super::index;

/// Ce que l'export des cartes dit des permissions d'attaquer, relevé une fois (voir [le module](self#les-permissions)).
struct Permits {
    /// Par slug, les cartes dont une ligne `persistent` imprime `attack` / `cannot|only|can`, et ce qu'elles couvrent.
    persistent: BTreeMap<String, Reach>,
    /// Les cartes qui impriment `attack` / `cannot|only|can` n'importe où : la source possible d'un effet à durée.
    sources: BTreeSet<String>,
}

/// Ce qu'une carte couvre par ses lignes persistantes `attack` (`Restrictions::covers()`, `AttackPermits`).
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
struct Reach {
    /// Chaque ligne a l'acteur « this » : elle ne couvre que sa carte, ou le porteur d'un Gear.
    only_self: bool,
    /// Chaque instruction a la durée `turn_played` : une interdiction « … the turn they're played » ne vaut que pour
    /// une Unit qui a Lag (`forbidding()` : `$played || $attacker->lag`), et une permission « … the turn it's played »
    /// ne fait que lever Lag (`granted()` : `LAGGING_UNITS`, `LAGGING_GIG_AREA`) — sans Lag, rien ne change.
    lag_only: bool,
}

/// `LazyLock` : calculé au premier usage, une fois par processus.
static PERMITS: LazyLock<Permits> = LazyLock::new(|| permits(TRACKED));

/// Les modalités qu'`AttackPermits` lit : `forbidding()`, `restricted()`, `grants()`. `must` est l'obligation de
/// `PassRules` ([`super::restrictions::obliged`]).
const MODALITIES: [&str; 3] = ["cannot", "only", "can"];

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
pub(super) fn judge(state: &GameState, seat: i64, action: LegalAction) -> Result<ActionVerdict, NotPorted> {
    Ok(match refusal(state, seat, &action)? {
        Some(refused) => refused,
        None => ActionVerdict::accept(action),
    })
}

/// `AttackRules::refusal()` : `Ok(None)` quand l'attaque est dans l'offre, `Ok(Some(refus))` sinon, `Err` quand le
/// verdict demande une permission que ce port ne lit pas (fiche 3.27).
pub(super) fn refusal(state: &GameState, seat: i64, action: &LegalAction) -> Result<Option<ActionVerdict>, NotPorted> {
    let designates = action.designates();
    if designates.len() != 2 {
        return Ok(Some(ActionVerdict::refuse(
            ActionKind::Attack.rule(),
            format!("`attack` designates 2 piece(s), not {}.", designates.len()),
        )));
    }
    let (attacker, target) = (&designates[0], &designates[1]);
    let field = &state.seats[index(seat)].zones.field;
    let unit = field.iter().find(|card| card.id == *attacker);
    let Some(unit) = unit.filter(|unit| unit.equipped_to.is_none() && unit.state == Some(Readiness::Ready)) else {
        return Ok(Some(ActionVerdict::refuse(
            "9.3.1",
            format!("{attacker} is not a ready Unit of the field of seat {seat}."),
        )));
    };
    if let Some(forbidden) = permits_of(state, unit)? {
        return Ok(Some(forbidden));
    }
    if unit.lag && !lag_lifted(state, unit)? {
        return Ok(Some(ActionVerdict::refuse(
            "9.3.1.1",
            format!("{attacker} is lagging: a lagging Unit can't attack."),
        )));
    }

    Ok(target_refusal(state, 1 - seat, target))
}

/// `AttackRules::target()` sans permission : le Gig area du rival s'il tient un Gig, ou une Unit dépensée de son terrain.
fn target_refusal(state: &GameState, rival: i64, target: &str) -> Option<ActionVerdict> {
    let zones = &state.seats[index(rival)].zones;
    if designation::gig_area_of(target) == Some(rival) {
        return zones
            .gig
            .is_empty()
            .then(|| ActionVerdict::refuse("9.3.2.2", format!("The Gig area of seat {rival} is empty.")));
    }
    let unit = zones.field.iter().find(|card| card.id == target);
    let Some(unit) = unit.filter(|unit| unit.equipped_to.is_none()) else {
        return Some(ActionVerdict::refuse(
            "9.3.2",
            format!("{target} is neither a Unit of the field of seat {rival} nor its Gig area."),
        ));
    };

    (unit.state != Some(Readiness::Spent)).then(|| {
        ActionVerdict::refuse(
            "9.3.2.1",
            format!("{target} is ready: only a spent rival Unit is a valid attack target."),
        )
    })
}

/// `AttackPermits::forbidding()`, puis ce qui pourrait restreindre ou permettre l'attaque de `unit` (voir [le
/// module](self#les-permissions)) : `Ok(Some(refus))` pour une interdiction lue (un effet à durée qui nomme
/// l'attaquant, règle 2.6), `Ok(None)` quand rien ne change le verdict, `Err` quand ce port ne le lit pas (fiche 3.27).
fn permits_of(state: &GameState, unit: &CardInstance) -> Result<Option<ActionVerdict>, NotPorted> {
    let permits = &*PERMITS;
    let unread = |why: String| {
        NotPorted::new(format!(
            "l'attaque de {} quand {why} (`AttackPermits`, fiche 3.27)",
            unit.id
        ))
    };
    for seat in &state.seats {
        for card in seat.zones.field.iter().chain(&seat.zones.legends) {
            let Some(reach) = permits.persistent.get(&card.card) else {
                continue;
            };
            let covers = card.id == unit.id || card.equipped_to.as_deref() == Some(unit.id.as_str());
            if (!reach.only_self || covers) && (unit.lag || !reach.lag_only) {
                return Err(unread(format!(
                    "`{}` imprime une ligne persistante `attack`",
                    card.card
                )));
            }
        }
    }
    // Les effets à durée, dans l'ordre de `effects.lasting` : la première interdiction qui nomme l'attaquant l'emporte
    // (2.6) ; un effet qui ne nomme aucune carte (une classe) ou qui le nomme pour autre chose n'est pas lu.
    let relevant = state
        .effects
        .lasting
        .iter()
        .filter(|lasting| lasting.amount.is_none() && !lasting.at.starts_with("keywords."))
        .filter(|lasting| permits.sources.contains(&lasting.source.card))
        .filter(|lasting| lasting.cards.is_empty() || lasting.cards.contains(&unit.id));
    let mut unread_effect = None;
    for lasting in relevant {
        let node = if lasting.cards.is_empty() {
            None
        } else {
            lasting_node(lasting)?
        };
        let started = lasting.duration != EffectDuration::NextTurn || state.turn > lasting.turn;
        match node {
            Some(crate::cards::ast::Node::Instruction(instruction))
                if instruction.verb == crate::cards::ast::Verb::Attack
                    && instruction.modality == Some(crate::cards::ast::Modality::Cannot)
                    && started =>
            {
                return Ok(Some(ActionVerdict::refuse(
                    "2.6",
                    format!(
                        "{} can't attack: « {} » ({}) takes precedence.",
                        unit.id, instruction.text, lasting.source.card
                    ),
                )));
            }
            _ => {
                unread_effect.get_or_insert_with(|| lasting.source.card.clone());
            }
        }
    }
    match unread_effect {
        Some(card) => Err(unread(format!("un effet à durée de `{card}` le couvre"))),
        None => Ok(None),
    }
}

/// `Restrictions::node()` : l'instruction qu'un effet à durée écrit. Le PHP résout TOUTE place
/// (`Paths::node()`, une option ou un nœud imbriqué compris), mais cette lecture est le portfolio de la
/// fiche 3.27 (`Restrictions`) : seule la place `effects.N` est servie ici, toute autre rend « non porté »
/// en nommant la 3.27 (garde remontée par la review 3.25, qui ne doit pas marcher sur la 3.27).
fn lasting_node(lasting: &LastingEffect) -> Result<Option<&'static crate::cards::ast::Node>, NotPorted> {
    let Some(rest) = lasting.at.strip_prefix("effects.") else {
        return Err(NotPorted::new(format!(
            "la place `{}` d'un effet à durée de `{}` (lecture de `Restrictions`, fiche 3.27)",
            lasting.at, lasting.source.card
        )));
    };
    if rest.is_empty() || !rest.bytes().all(|b| b.is_ascii_digit()) {
        return Err(NotPorted::new(format!(
            "la place `{}` d'un effet à durée de `{}` (lecture de `Restrictions`, fiche 3.27)",
            lasting.at, lasting.source.card
        )));
    }
    let book = super::play_rules::book()?;
    crate::effect::persistent::lasting_node(book, lasting)
}

/// `grants()` réduit à ce qui lève Lag quand aucune permission `can` ne couvre l'attaquant : {Adrenaline}
/// (`Persistents::hasKeyword()` : imprimée, héritée, donnée, eue) ou {Go Solo} donnée (`soloed()`) — lus depuis
/// la fiche 3.25 par [`crate::effect::persistent::has_keyword`] et [`crate::effect::persistent::soloed`].
fn lag_lifted(state: &GameState, unit: &CardInstance) -> Result<bool, NotPorted> {
    let book = super::play_rules::book()?;
    Ok(
        crate::effect::persistent::has_keyword(state, book, &unit.id, crate::cards::ast::Keyword::Adrenaline)?
            || crate::effect::persistent::soloed(state, book, &unit.id)?,
    )
}

/// Relève l'export (voir [`Permits`]).
fn permits(json: &str) -> Permits {
    let mut found = Permits {
        persistent: BTreeMap::new(),
        sources: BTreeSet::new(),
    };
    let document: Value = serde_json::from_str(json).unwrap_or(Value::Null);
    for card in document["cards"].as_array().into_iter().flatten() {
        let (Some(slug), Some(lines)) = (card["printed"]["slug"].as_str(), card["ast"]["lines"].as_array()) else {
            continue;
        };
        for line in lines {
            let attacks = instructions(line, &|node| {
                node["verb"] == "attack" && MODALITIES.iter().any(|m| node["modality"] == *m)
            });
            if !attacks.is_empty() {
                found.sources.insert(slug.to_owned());
            }
            let persistent = line["genre"] == "persistent";
            if persistent && !attacks.is_empty() {
                let only_self = attacks.iter().all(|node| node["actor"]["ref"] == "this");
                let lag_only = attacks.iter().all(|node| node["duration"] == "turn_played");
                let entry = found.persistent.entry(slug.to_owned()).or_insert(Reach {
                    only_self: true,
                    lag_only: true,
                });
                entry.only_self &= only_self;
                entry.lag_only &= lag_only;
            }
        }
    }

    found
}

/// Les objets d'une valeur, à toute profondeur, que `wanted` retient.
fn instructions<'a>(value: &'a Value, wanted: &dyn Fn(&Value) -> bool) -> Vec<&'a Value> {
    let mut found = Vec::new();
    match value {
        Value::Object(map) => {
            if wanted(value) {
                found.push(value);
            }
            for inner in map.values() {
                found.extend(instructions(inner, wanted));
            }
        }
        Value::Array(list) => {
            for inner in list {
                found.extend(instructions(inner, wanted));
            }
        }
        _ => {}
    }

    found
}

#[cfg(test)]
mod tests {
    use super::PERMITS;

    #[test]
    fn les_permissions_d_attaquer_du_corpus_sont_relevees() {
        let persistent: Vec<(&str, bool, bool)> = PERMITS
            .persistent
            .iter()
            .map(|(slug, reach)| (slug.as_str(), reach.only_self, reach.lag_only))
            .collect();
        assert_eq!(
            persistent,
            [
                ("corpo-security", true, false),
                ("jacked-in-voodoo-boy", true, false),
                ("maxtac-suppression-team", false, true),
                ("misty-olszewski-mender-of-broken-spirits", true, false),
                ("nadia-fighting-through-grief", true, true),
                ("ruthless-lowlife", true, false),
                ("sandayu-oda-hanako-s-guardian", true, true),
                ("valentino-guerrera", true, false),
            ]
        );
    }
}
