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
//! | l'attaquant a Lag, et un effet à durée qui le nomme donne un mot-clef d'une forme que ce port ne lit pas, ou une ligne persistante « … has {Adrenaline} » le couvre | « non porté » |
//! | l'attaquant a Lag : {Adrenaline} imprimée par lui ou héritée d'un Gear équipé, donnée par un effet à durée (`keywords.N` ou `effects.N`), ou {Go Solo} donnée | Lag levé |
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
    /// Par slug, les lignes de la carte (CardAst brut), pour lire le mot-clef qu'un effet à durée donne.
    lines: BTreeMap<String, Vec<Value>>,
    /// Les cartes qui impriment {Adrenaline} dans une de leurs lignes, et celles dont une ligne héritée
    /// (`bearer.by: equipped_card`) l'imprime.
    adrenaline: BTreeSet<String>,
    adrenaline_inherited: BTreeSet<String>,
    /// Par slug, les cartes dont une ligne `persistent` imprime `have` {Adrenaline} : `true` quand l'acteur est « this ».
    had: BTreeMap<String, bool>,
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
            Some(node) if node["verb"] == "attack" && node["modality"] == "cannot" && started => {
                return Ok(Some(ActionVerdict::refuse(
                    "2.6",
                    format!(
                        "{} can't attack: « {} » ({}) takes precedence.",
                        unit.id,
                        node["text"].as_str().unwrap_or_default(),
                        lasting.source.card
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

/// `Restrictions::node()` pour une place `effects.N` : l'instruction de la ligne de la source ; « non porté » pour une
/// autre forme de place (`Paths::node()`, fiche 3.25).
fn lasting_node(lasting: &LastingEffect) -> Result<Option<&'static Value>, NotPorted> {
    let lines = card_lines(&lasting.source.card)?;
    let Some(index) = lasting
        .at
        .strip_prefix("effects.")
        .and_then(|rest| rest.parse::<usize>().ok())
    else {
        return Err(NotPorted::new(format!(
            "la place `{}` d'un effet à durée de `{}` (`Paths::node()`, fiche 3.25)",
            lasting.at, lasting.source.card
        )));
    };
    let line = lines
        .iter()
        .find(|line| line["index"] == lasting.line && !line["ability"].is_null());

    Ok(line.and_then(|line| line["ability"]["effects"].get(index)))
}

/// `grants()` réduit à ce qui lève Lag quand aucune permission `can` ne couvre l'attaquant : {Adrenaline}
/// (`Persistents::hasKeyword()` : imprimée, héritée, donnée, eue) ou {Go Solo} donnée (`soloed()`).
fn lag_lifted(state: &GameState, unit: &CardInstance) -> Result<bool, NotPorted> {
    let permits = &*PERMITS;
    // `had()` : une ligne persistante « … has {Adrenaline} » en jeu qui couvre l'attaquant.
    for seat in &state.seats {
        for card in seat.zones.field.iter().chain(&seat.zones.legends) {
            let Some(only_self) = permits.had.get(&card.card) else {
                continue;
            };
            if !only_self || card.id == unit.id || card.equipped_to.as_deref() == Some(unit.id.as_str()) {
                return Err(NotPorted::new(format!(
                    "{} a Lag et `{}` pourrait lui donner {{Adrenaline}} (`Persistents::had()`, fiche 3.25)",
                    unit.id, card.card
                )));
            }
        }
    }
    let given = given(state, &unit.id)?;

    Ok(prints_adrenaline(state, &unit.id)
        || given
            .iter()
            .any(|keyword| keyword == "adrenaline" || keyword == "go_solo"))
}

/// `printsKeyword($state, $id, 'adrenaline')` : la carte elle-même l'imprime dans une de ses lignes, ou un Gear qui
/// lui est équipé dans une ligne héritée (4.11.3) — où qu'ils soient, comme le PHP parcourt `allCards()`.
fn prints_adrenaline(state: &GameState, id: &str) -> bool {
    let permits = &*PERMITS;
    state.seats.iter().any(|seat| {
        let zones = &seat.zones;
        [
            &zones.hand,
            &zones.deck,
            &zones.field,
            &zones.legends,
            &zones.eddies,
            &zones.trash,
            &zones.removed,
        ]
        .iter()
        .flat_map(|area| area.iter())
        .any(|card| {
            (card.id == id && permits.adrenaline.contains(&card.card))
                || (card.equipped_to.as_deref() == Some(id) && permits.adrenaline_inherited.contains(&card.card))
        })
    })
}

/// `Persistents::given()` : les mots-clefs que les effets à durée qui nomment `id` lui donnent — le mot-clef de la
/// ligne pour une place `keywords.N`, le champ `keyword` de l'instruction pour une place `effects.N` (sauf `use`, un
/// mot-clef utilisé moins cher). « Non porté » pour une autre forme de place (`Paths::node()`, fiche 3.25). Partagé
/// avec {Blocker} (fiche 3.13, [`super::react_rules`]).
pub(super) fn given(state: &GameState, id: &str) -> Result<Vec<String>, NotPorted> {
    let mut given = Vec::new();
    for lasting in &state.effects.lasting {
        if lasting.amount.is_some() || !lasting.cards.iter().any(|card| card == id) {
            continue;
        }
        let lines = card_lines(&lasting.source.card)?;
        for line in lines.iter().filter(|line| line["index"] == lasting.line) {
            given.extend(keyword_given(line, lasting)?);
        }
    }

    Ok(given)
}

/// Le mot-clef qu'une ligne donne par l'effet à durée `lasting`, s'il en donne un.
fn keyword_given(line: &Value, lasting: &LastingEffect) -> Result<Option<String>, NotPorted> {
    if let Some(index) = lasting.at.strip_prefix("keywords.") {
        // `(int) substr($at, 9)` puis `$line->keywords[…] ?? ''`.
        let keyword = index
            .parse::<usize>()
            .ok()
            .and_then(|index| line["keywords"].get(index))
            .and_then(Value::as_str)
            .unwrap_or_default();
        return Ok(Some(keyword.to_owned()));
    }
    if line["ability"].is_null() {
        return Ok(None);
    }
    let unread = || {
        NotPorted::new(format!(
            "la place `{}` d'un effet à durée de `{}` (`Paths::node()`, fiche 3.25)",
            lasting.at, lasting.source.card
        ))
    };
    let index: usize = lasting
        .at
        .strip_prefix("effects.")
        .and_then(|rest| rest.parse().ok())
        .ok_or_else(unread)?;
    let node = line["ability"]["effects"].get(index).ok_or_else(unread)?;
    if node["verb"] == "use" {
        return Ok(None);
    }

    Ok(Some(node["keyword"].as_str().unwrap_or_default().to_owned()))
}

/// Les lignes (CardAst brut) d'une carte du corpus ; « non porté » pour une carte absente.
fn card_lines(slug: &str) -> Result<&'static Vec<Value>, NotPorted> {
    PERMITS
        .lines
        .get(slug)
        .ok_or_else(|| NotPorted::new(format!("la carte `{slug}`, absente du corpus suivi")))
}

/// Relève l'export (voir [`Permits`]).
fn permits(json: &str) -> Permits {
    let mut found = Permits {
        persistent: BTreeMap::new(),
        sources: BTreeSet::new(),
        lines: BTreeMap::new(),
        adrenaline: BTreeSet::new(),
        adrenaline_inherited: BTreeSet::new(),
        had: BTreeMap::new(),
    };
    let document: Value = serde_json::from_str(json).unwrap_or(Value::Null);
    for card in document["cards"].as_array().into_iter().flatten() {
        let (Some(slug), Some(lines)) = (card["printed"]["slug"].as_str(), card["ast"]["lines"].as_array()) else {
            continue;
        };
        found.lines.insert(slug.to_owned(), lines.clone());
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
            let had = instructions(line, &|node| node["verb"] == "have" && node["keyword"] == "adrenaline");
            if persistent && !had.is_empty() {
                let only_self = had.iter().all(|node| node["actor"]["ref"] == "this");
                let entry = found.had.entry(slug.to_owned()).or_insert(true);
                *entry = *entry && only_self;
            }
            let keywords = line["keywords"].as_array();
            if keywords.is_some_and(|keywords| keywords.iter().any(|keyword| keyword == "adrenaline")) {
                found.adrenaline.insert(slug.to_owned());
                if line["bearer"]["by"] == "equipped_card" {
                    found.adrenaline_inherited.insert(slug.to_owned());
                }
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
        let had: Vec<(&str, bool)> = PERMITS.had.iter().map(|(slug, one)| (slug.as_str(), *one)).collect();
        assert_eq!(had, [("adrenaline-converter", true)]);
        let adrenaline: Vec<&str> = PERMITS.adrenaline.iter().map(String::as_str).collect();
        assert_eq!(adrenaline, ["modded-kusanagi", "riding-nomad"]);
        assert!(PERMITS.adrenaline_inherited.is_empty());
    }
}
