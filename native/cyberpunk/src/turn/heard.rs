//! Si un jet de Gig serait ENTENDU — `Triggering::heard()` des évènements `roll_in` et `roll` que `Turn\RollIn` émet
//! (E8/2.23.3), reconnu sans rien exécuter (fiche 3.4) : les effets qu'il rendrait en attente, et les lignes qu'il
//! sauterait en les nommant (`skipped`), sont la fiche 3.29.
//!
//! En PHP, `Effect\Event\Hearing::heard()` change l'état de trois façons, et de trois seulement :
//!
//! - une ligne d'une pièce **en jeu** (une Unit ou une Legend au terrain, une Legend face visible au Legends area, un
//!   Gear équipé) dont le déclencheur écrit en mots (`timing` `when`) attend ce verbe devient en attente, ou sautée ;
//! - « The first time … each turn » (`first_time_each_turn`) et une condition qui regarde ce tour en arrière (`test`
//!   `event`) écrivent une marque pour **toute copie** de la partie, en jeu ou non ;
//! - un déclencheur créé (`effects.delayed`, `Awaited`) n'entend qu'un évènement qui a un ACTEUR, et un jet n'en a
//!   pas (`new Occurrence('roll_in', $seat, dice: …)`) : il n'entend jamais un jet, et ce port n'a rien à en lire.
//!
//! Les cartes qui écrivent un tel déclencheur ou une telle condition sont relevées une fois dans l'export suivi des
//! cartes (`data/cards.json`, le même que celui que lit le PHP) : aujourd'hui la seule Kerry Eurodyne (Axe, Attitude,
//! Audience), deux lignes `when` dont l'acteur est « you ». **Ce qui est décidé ici** est prudent : une copie d'une
//! carte relevée à une place où elle pourrait entendre rend le jet « non porté », que son déclencheur soit ou non
//! rencontré (Kerry entend tout `roll_in` du siège qui la contrôle, mais `roll` seulement sur une valeur min ou max) ;
//! il ne dit jamais « rien n'est entendu » quand le PHP entendrait quelque chose. La seule lecture fine est celle de
//! l'acteur « you » (`EventMatch::actor()` : `$event->seat === $listener->seat`) : une telle copie n'entend que les
//! jets du siège dont elle est en jeu — le siège qui la contrôle (`controllerOf()`, au terrain ou au Legends area).

use std::collections::{BTreeMap, BTreeSet};
use std::sync::LazyLock;

use serde_json::Value;

use crate::cards::TRACKED;
use crate::cards::ast::CardType;
use crate::state::GameState;

/// Les verbes des deux évènements d'un jet.
const ROLLS: [&str; 2] = ["roll_in", "roll"];

/// Les cartes relevées : celles qui n'entendent qu'en jeu les jets du siège qui les contrôle (chaque déclencheur de jet
/// a l'acteur « you »), celles qui n'entendent qu'en jeu mais tout jet, et celles qui l'entendent de partout.
struct Listening {
    yours_in_play: BTreeSet<String>,
    in_play: BTreeSet<String>,
    anywhere: BTreeSet<String>,
    /// Fiche 3.7 : un déclencheur qui n'est pas `when` (« The first time you … each turn ») et dont l'acteur est
    /// « you » : il écrit sa marque de partout, mais seulement pour un évènement du siège qui tient la copie.
    yours_anywhere: BTreeSet<String>,
}

impl Listening {
    /// Les mêmes cartes, moins celles dont CHAQUE déclencheur relevé veut une cible équipée.
    fn without_equipped(mut self, json: &str) -> Listening {
        let document: Value = serde_json::from_str(json).unwrap_or(Value::Null);
        let only_equipped = |slug: &String| {
            let card = document["cards"]
                .as_array()
                .into_iter()
                .flatten()
                .find(|card| card["printed"]["slug"] == slug.as_str());
            let events: Vec<&Value> = card
                .into_iter()
                .flat_map(|card| card["ast"]["lines"].as_array().into_iter().flatten())
                .flat_map(|line| line["ability"]["triggers"].as_array().into_iter().flatten())
                .map(|trigger| &trigger["event"])
                .filter(|event| mentions(event, &["spend"]))
                .collect();
            !events.is_empty() && events.iter().all(|event| equipped_target(event))
        };
        self.yours_in_play.retain(|slug| !only_equipped(slug));
        self.in_play.retain(|slug| !only_equipped(slug));
        self.anywhere.retain(|slug| !only_equipped(slug));
        self.yours_anywhere.retain(|slug| !only_equipped(slug));
        self
    }
}

/// Une cible qui doit être équipée : `states` porte `equipped`, ou la cible est la pièce qui porte le Gear.
fn equipped_target(event: &Value) -> bool {
    let target = &event["target"];
    target["designates"] == "equipped_card"
        || target["states"]
            .as_array()
            .is_some_and(|states| states.iter().any(|state| state == "equipped"))
}

/// `LazyLock` : calculé au premier usage, une fois par processus (une propriété mise en cache en PHP).
static LISTENING: LazyLock<Listening> = LazyLock::new(|| listening(TRACKED, &ROLLS, &|_| true));

/// Fiche 3.7 : les cartes qui pourraient entendre « you play a Unit » (`new Occurrence('play', $seat, target: …)`,
/// `PlayACard::events()`), par couleur de l'Unit jouée — un évènement `play` dont la cible ne nomme aucun type ou nomme
/// `unit`, et ne nomme aucune couleur ou nomme celle-là (`EventMatch::coloured()`). La clef `None` est l'Unit sans
/// couleur, qu'une cible colorée n'atteint pas.
static PLAYING_A_UNIT: LazyLock<BTreeMap<Option<String>, Listening>> = LazyLock::new(|| playing("unit"));

/// Fiche 3.8 : la même chose pour un Gear joué (« The first time you play a Blue Unit or Blue Gear each turn ») — un
/// évènement `play` dont la cible ne nomme aucun type ou nomme `gear`.
static PLAYING_A_GEAR: LazyLock<BTreeMap<Option<String>, Listening>> = LazyLock::new(|| playing("gear"));

/// Les cartes qui pourraient entendre qu'une carte de type `typed` est jouée, par couleur de cette carte.
fn playing(typed: &str) -> BTreeMap<Option<String>, Listening> {
    playing_matching(&|event, color| typed_as(event, typed) && coloured(event, color))
}

/// Les cartes qui pourraient entendre qu'une carte est jouée, par couleur de la carte jouée : `keep` dit si la cible
/// de l'évènement peut être cette carte (le type qu'elle est là où elle entre, sa couleur).
fn playing_matching(keep: &dyn Fn(&Value, Option<&str>) -> bool) -> BTreeMap<Option<String>, Listening> {
    let document: Value = serde_json::from_str(TRACKED).unwrap_or(Value::Null);
    let colors: BTreeSet<Option<String>> = document["cards"]
        .as_array()
        .into_iter()
        .flatten()
        .map(|card| card["printed"]["color"].as_str().map(str::to_lowercase))
        .collect();
    colors
        .into_iter()
        .map(|color| {
            let found = listening(TRACKED, &["play"], &|event| keep(event, color.as_deref()));
            (color, found)
        })
        .collect()
}

/// Fiche 3.9 : les cartes qui pourraient entendre « you play a Program » — un évènement `play` dont la cible ne nomme
/// aucun type ou nomme `program`. Prudent : ni la couleur ni la classification de la cible (« a BRAINDANCE Program »)
/// n'écartent une carte.
static PLAYING_A_PROGRAM: LazyLock<Listening> =
    LazyLock::new(|| listening(TRACKED, &["play"], &|event| typed_as(event, "program")));

/// Fiche 3.11 : les cartes qui pourraient entendre qu'une Legend est jouée au field (`PlayACard::legend()` puis
/// `events()`) — un évènement `play` dont la cible peut être une Legend DU FIELD : elle y est aussi une Unit
/// (4.2.1, ADR 0802, `EventMatch::typed()`), donc un déclencheur dont la cible nomme `unit` ou `legend` la
/// rencontre, sa couleur imprimée parmi celles nommées (`EventMatch::coloured()`).
static PLAYING_A_LEGEND: LazyLock<BTreeMap<Option<String>, Listening>> = LazyLock::new(|| {
    playing_matching(&|event, color| (typed_as(event, "unit") || typed_as(event, "legend")) && coloured(event, color))
});

/// Fiche 3.11 : la carte de l'état d'après l'entrée qui pourrait entendre que le siège `player` joue une Legend au
/// field, de couleur `color` (en minuscules) ; `None` quand aucune. Une Legend du field est aussi une Unit
/// (4.2.1, ADR 0802) : le relevé lit les déclencheurs `play` dont la cible nomme `unit` ou `legend`.
pub(super) fn may_hear_a_legend_played(state: &GameState, player: i64, color: Option<&str>) -> Option<String> {
    match PLAYING_A_LEGEND.get(&color.map(str::to_owned)) {
        Some(listening) => may_hear(state, player, listening),
        // Une couleur que le corpus n'imprime pas : on ne dit jamais « personne n'entend » sans l'avoir relevé.
        None => Some("une carte que ce port n'a pas relevée".to_owned()),
    }
}

/// Fiche 3.7 : les cartes qui pourraient entendre qu'une Legend est dépensée pour payer (`Triggering::spent()`,
/// `new Occurrence('spend', $seat, target: …)`) — un évènement `spend` dont la cible ne nomme aucun type, ou `legend`.
/// `SPENDING_AN_EQUIPPED_LEGEND` les relève toutes ; `SPENDING_A_LEGEND` écarte celles dont la cible doit être équipée
/// (`states: ["equipped"]`, « a friendly equipped Unit or Legend », ou `designates: "equipped_card"`, la ligne d'un Gear
/// sur la pièce qui le porte) : une Legend qui ne porte aucun Gear ne les rencontre pas.
static SPENDING_AN_EQUIPPED_LEGEND: LazyLock<Listening> =
    LazyLock::new(|| listening(TRACKED, &["spend"], &|event| typed_as(event, "legend")));
static SPENDING_A_LEGEND: LazyLock<Listening> =
    LazyLock::new(|| listening(TRACKED, &["spend"], &|event| typed_as(event, "legend")).without_equipped(TRACKED));

/// Fiche 3.12 : les cartes qui pourraient entendre qu'une Unit attaque (`new Occurrence('attack', $seat, $seen)`,
/// `AttackAnswers::declare()`) — tout évènement ou condition qui porte le verbe `attack`, sans lire sa cible ni son
/// acteur (« a friendly ARASAKA Unit attacks » est gardé quelle que soit l'Unit) : prudent.
static ATTACKING: LazyLock<Listening> = LazyLock::new(|| listening(TRACKED, &["attack"], &|_| true));

/// Fiche 3.12 : qui pourrait entendre qu'une Unit est dépensée pour attaquer (`Triggering::spent([$attacker])`, 9.4).
/// Trois familles, relevées dans les déclencheurs `spend` dont la cible peut être une Unit (`typed_as(…, "unit")`) :
///
/// - `this` : la cible est la carte elle-même (`ref: this`, « When this Unit is spent ») — elle n'entend que sa
///   propre dépense ;
/// - `holder` : la cible est la pièce qui porte le Gear (`designates: equipped_card`, « When this Unit or Legend is
///   spent ») — le Gear n'entend que la dépense de son porteur ;
/// - `others` : tout le reste, déclencheurs et conditions, lu comme [`may_hear`] le lit, moins les cartes dont chaque
///   cible doit être équipée (`states: ["equipped"]`) ; `others_equipped` les garde, pour un attaquant qui porte un
///   Gear.
struct SpendingAUnit {
    this: BTreeSet<String>,
    holder: BTreeSet<String>,
    others: Listening,
    others_equipped: Listening,
}

static SPENDING_A_UNIT: LazyLock<SpendingAUnit> = LazyLock::new(|| spending_a_unit(TRACKED));

fn spending_a_unit(json: &str) -> SpendingAUnit {
    let document: Value = serde_json::from_str(json).unwrap_or(Value::Null);
    let mut this = BTreeSet::new();
    let mut holder = BTreeSet::new();
    for card in document["cards"].as_array().into_iter().flatten() {
        let Some(slug) = card["printed"]["slug"].as_str() else {
            continue;
        };
        let triggers = card["ast"]["lines"]
            .as_array()
            .into_iter()
            .flatten()
            .flat_map(|line| line["ability"]["triggers"].as_array().into_iter().flatten());
        for trigger in triggers {
            let event = &trigger["event"];
            if !mentions(event, &["spend"]) || !typed_as(event, "unit") {
                continue;
            }
            if event["target"]["designates"] == "equipped_card" {
                holder.insert(slug.to_owned());
            } else if event["target"]["ref"] == "this" {
                this.insert(slug.to_owned());
            }
        }
    }
    // Une cible `this` ou `equipped_card` est lue ci-dessus ; une condition (`test: event`) qui en nommerait une serait
    // écartée aussi, et aucune carte du corpus n'en écrit (le test du module tient le relevé).
    let other = |event: &Value| {
        typed_as(event, "unit") && event["target"]["designates"] != "equipped_card" && event["target"]["ref"] != "this"
    };
    // `without_equipped` (fiche 3.7) écarte une carte dont CHAQUE déclencheur `spend` veut une cible équipée.
    let others = listening(json, &["spend"], &other).without_equipped(json);
    let others_equipped = listening(json, &["spend"], &other);

    SpendingAUnit {
        this,
        holder,
        others,
        others_equipped,
    }
}

/// Fiche 3.12 : la carte de l'état d'après la déclaration (`$reached->state`) qui pourrait entendre que l'Unit
/// `attacker` du siège `player` attaque (`heard('attack')`), `None` quand aucune.
pub(super) fn may_hear_an_attack(after: &GameState, player: i64) -> Option<String> {
    may_hear(after, player, &ATTACKING)
}

/// Fiche 3.12 : la carte de l'état d'après qui pourrait entendre que l'attaquant `attacker` du siège `player` est
/// dépensé pour attaquer (`Triggering::spent([$attacker])`, 9.4) — la lecture partagée [`may_hear_a_unit_spent`].
pub(super) fn may_hear_an_attacker_spent(after: &GameState, player: i64, attacker: &str) -> Option<String> {
    may_hear_a_unit_spent(after, player, attacker)
}

/// La carte de l'état d'après qui pourrait entendre que la pièce `unit` du siège `player`, trouvée au field, vient
/// d'être dépensée (`Triggering::spent([$unit])`), `None` quand aucune : elle-même si elle imprime « When this Unit
/// is spent », un Gear qui lui est équipé s'il imprime « When this Unit or Legend is spent », et toute autre carte
/// relevée, les cibles équipées seulement si `unit` porte un Gear. Une Legend du field est aussi une Unit (4.2.1,
/// ADR 0802, `EventMatch::typed()`) : un payeur au field rencontre cette lecture (fiche 3.11, review), comme un
/// attaquant (fiche 3.12) et l'Unit bloquante dépensée (fiche 3.13, `Block::consequence()`) — l'évènement `spend`
/// étant le même (10.16.3). Prudente sur la cible : ni ses tags ni sa couleur n'écartent une carte relevée.
pub(super) fn may_hear_a_unit_spent(after: &GameState, player: i64, unit: &str) -> Option<String> {
    let spending = &*SPENDING_A_UNIT;
    let seat = after.seats.iter().find(|one| one.seat == player)?;
    let field = &seat.zones.field;
    if let Some(card) = field
        .iter()
        .find(|card| card.id == unit && spending.this.contains(&card.card))
    {
        return Some(card.card.clone());
    }
    let gears: Vec<_> = field
        .iter()
        .filter(|card| card.equipped_to.as_deref() == Some(unit))
        .collect();
    if let Some(gear) = gears.iter().find(|gear| spending.holder.contains(&gear.card)) {
        return Some(gear.card.clone());
    }
    let others = if gears.is_empty() {
        &spending.others
    } else {
        &spending.others_equipped
    };
    may_hear(after, player, others)
}

/// Fiche 3.13 : les cartes qui pourraient entendre qu'une Unit utilise {Blocker} — `new Occurrence('use', $seat,
/// $seen, keyword: 'blocker')` de `Block::consequence()` (11.28.2), entendu par `Triggering::heard()`. Quatre
/// familles, relevées dans les déclencheurs dont l'évènement porte le verbe `use` et le mot-clef `blocker`, et dans
/// les conditions `event` qui en portent un :
///
/// - `this` : l'acteur est « this Unit » (`ref: this`, « When this Unit uses {Blocker} ») — la carte n'entend que
///   SON propre usage, et seulement en jeu (`timing` `when`) ;
/// - `holder` : la même ligne portée par un Gear en ligne HÉRITÉE (`bearer.by: equipped_card`, 4.11.3) — son
///   « this Unit » est le porteur : le Gear n'entend que l'usage de SON porteur (review 3.13), comme la famille
///   `holder` de [`SPENDING_A_UNIT`] pour la dépense ;
/// - `friendly` : l'acteur est « a friendly Unit » (`allegiance: friendly`, « When a friendly Unit uses {Blocker} ») —
///   une carte en jeu n'entend que l'usage d'une Unit de SON siège ;
/// - `anywhere` : tout autre acteur, un déclencheur qui n'est pas `when` (« The first time … each turn », qui écrit
///   sa marque de partout) ou une condition `event` — lu de partout, prudent.
struct BlockUse {
    this: BTreeSet<String>,
    holder: BTreeSet<String>,
    friendly: BTreeSet<String>,
    anywhere: BTreeSet<String>,
}

static BLOCK_USE: LazyLock<BlockUse> = LazyLock::new(|| block_use(TRACKED));

fn block_use(json: &str) -> BlockUse {
    let mut found = BlockUse {
        this: BTreeSet::new(),
        holder: BTreeSet::new(),
        friendly: BTreeSet::new(),
        anywhere: BTreeSet::new(),
    };
    let document: Value = serde_json::from_str(json).unwrap_or(Value::Null);
    for card in document["cards"].as_array().into_iter().flatten() {
        let Some(slug) = card["printed"]["slug"].as_str() else {
            continue;
        };
        for line in card["ast"]["lines"].as_array().into_iter().flatten() {
            let ability = &line["ability"];
            // Une ligne héritée d'un Gear (`bearer.by: equipped_card`, 4.11.3) : son « this Unit » est le porteur.
            let inherited = line["bearer"]["by"] == "equipped_card";
            for trigger in ability["triggers"].as_array().into_iter().flatten() {
                let event = &trigger["event"];
                if !mentions(event, &["use"]) || event["keyword"] != "blocker" {
                    continue;
                }
                let actor = &event["actor"];
                let set = match (
                    trigger["timing"] == "when",
                    actor["ref"] == "this",
                    actor["allegiance"] == "friendly",
                ) {
                    (true, true, _) => {
                        if inherited {
                            &mut found.holder
                        } else {
                            &mut found.this
                        }
                    }
                    (true, _, true) => &mut found.friendly,
                    _ => &mut found.anywhere,
                };
                set.insert(slug.to_owned());
            }
            let conditions = std::iter::once(&ability["condition"]).chain(
                ability["effects"]
                    .as_array()
                    .into_iter()
                    .flatten()
                    .map(|effect| &effect["condition"]),
            );
            for condition in conditions {
                if condition["test"] == "event"
                    && mentions(condition, &["use"])
                    && condition["event"]["keyword"] == "blocker"
                {
                    found.anywhere.insert(slug.to_owned());
                }
            }
        }
    }

    found
}

/// Fiche 3.13 : la carte de l'état d'après le blocage qui pourrait entendre que l'Unit `unit` du siège `player`
/// utilise {Blocker} (`Triggering::heard()` de l'évènement `use`), `None` quand aucune — l'Unit elle-même si elle
/// imprime « When this Unit uses {Blocker} », un Gear qui lui est équipé si une de ses lignes héritées le dit
/// (review 3.13), une carte « a friendly Unit uses {Blocker} » en jeu de SON siège, et le reste lu de partout.
/// `None` aussi quand l'Unit n'est nulle part : `Seen::of()` rend alors `null` et le PHP n'émet pas l'évènement.
pub(super) fn may_hear_a_block_use(after: &GameState, player: i64, unit: &str) -> Option<String> {
    may_hear_a_block_use_with(after, player, unit, &BLOCK_USE)
}

/// La lecture de [`may_hear_a_block_use`] sur un relevé donné — séparée pour la tester sur un relevé synthétique :
/// le corpus n'imprime aujourd'hui aucune ligne héritée « this Unit uses {Blocker} » (review 3.13), le chemin
/// `holder` est donc inatteignable avec le seul relevé réel.
fn may_hear_a_block_use_with(after: &GameState, player: i64, unit: &str, heard: &BlockUse) -> Option<String> {
    let slug = after
        .seats
        .iter()
        .flat_map(everywhere)
        .find(|card| card.id == unit)
        .map(|card| card.card.clone());
    if let Some(slug) = slug
        && heard.this.contains(&slug)
    {
        return Some(slug);
    }
    let seat = after.seats.iter().find(|one| one.seat == player)?;
    // Review 3.13 : un Gear équipé à l'Unit dont une ligne héritée dit « When this Unit uses {Blocker} » n'entend
    // que l'usage de SON porteur — la famille `holder`, comme [`may_hear_a_unit_spent`] pour la dépense.
    if let Some(gear) = seat
        .zones
        .field
        .iter()
        .find(|card| card.equipped_to.as_deref() == Some(unit) && heard.holder.contains(&card.card))
    {
        return Some(gear.card.clone());
    }
    // En jeu : le terrain, et le Legends area face visible (FAQ A178 : une Legend face cachée n'entend rien).
    let mut in_play = seat
        .zones
        .field
        .iter()
        .chain(seat.zones.legends.iter().filter(|card| card.face_up));
    if let Some(card) = in_play.find(|card| heard.friendly.contains(&card.card)) {
        return Some(card.card.clone());
    }
    after
        .seats
        .iter()
        .flat_map(everywhere)
        .find(|card| heard.anywhere.contains(&card.card))
        .map(|card| card.card.clone())
}

/// `SeatState::allCards()` : chaque carte du siège, dés exclus.
fn everywhere(seat: &crate::state::SeatState) -> impl Iterator<Item = &crate::state::CardInstance> {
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
    .into_iter()
    .flat_map(|area| area.iter())
}

/// `true` quand une carte de l'état pourrait entendre le jet du siège `roller` : alors le Rust ne le sert pas.
pub(super) fn may_hear_a_roll(state: &GameState, roller: i64) -> bool {
    may_hear(state, roller, &LISTENING).is_some()
}

/// Fiche 3.7 : la carte de l'état (celui d'après l'entrée, `$reached->state` en PHP) qui pourrait entendre que le
/// siège `player` joue une carte de type `played` et de couleur `color` (en minuscules) ; `None` quand aucune. Une
/// Unit (fiche 3.7), un Gear (fiche 3.8) et un Program (fiche 3.9) sont relevés aujourd'hui.
pub(super) fn may_hear_a_play(
    state: &GameState,
    player: i64,
    played: CardType,
    color: Option<&str>,
) -> Option<String> {
    let by_type = match played {
        CardType::Unit => Some(&*PLAYING_A_UNIT),
        CardType::Gear => Some(&*PLAYING_A_GEAR),
        _ => None,
    };
    let by_color = match played {
        CardType::Program => Some(&*PLAYING_A_PROGRAM), // fiche 3.9, toutes couleurs
        _ => by_type.and_then(|by_type| by_type.get(&color.map(str::to_owned))),
    };
    match by_color {
        Some(listening) => may_hear(state, player, listening),
        // Une couleur que le corpus n'imprime pas, ou une Legend : on ne dit jamais « personne n'entend » sans
        // l'avoir relevé.
        None => Some("une carte que ce port n'a pas relevée".to_owned()),
    }
}

/// Fiches 3.7, 3.8, 3.10 : `Triggering::spent($paid)` après un paiement — la carte de l'état d'après (`after`) qui
/// pourrait entendre qu'une des Legends de `paid` est dépensée ; `None` quand aucune Legend n'a payé ou que personne
/// n'entend. Tout se lit sur `after`, l'état que le PHP passe à `spent()` (`$reached->state`) : les payeurs encore au
/// Legends area (une Eddie n'est pas une pièce), et si l'un d'eux porte un Gear — seule une telle Legend rencontre les
/// lignes qui veulent une cible équipée. Pour une Unit jouée (3.7) et une Legend appelée (3.10), le paiement ni
/// l'entrée ne déplacent ni n'équipent une Legend : avant ou après, c'est la même lecture ; pour un Gear (3.8), celui
/// qui vient d'être équipé à une Legend qui a payé en fait partie. Fiche 3.11 : les payeurs se lisent au Legends
/// area COMME au field — la Legend qui a payé son propre {Go Solo} (FAQ A10) y est entrée, et `Triggering::spent()`
/// la lit sur l'état d'après, où elle est au field. Review 3.11 : au field, cette Legend est AUSSI une Unit (4.2.1,
/// ADR 0802) — `EventMatch::typed()` rencontre alors une cible qui ne nomme que `unit`, qu'un déclencheur `spend`
/// de ce genre entend en PHP ; sa lecture est celle de [`may_hear_a_unit_spent`], après la lecture `legend` (une
/// Legend est une Legend partout). Partagé par les quatre.
pub(super) fn may_hear_a_payment(after: &GameState, player: i64, paid: &[String]) -> Option<String> {
    let seat = after.seats.iter().find(|one| one.seat == player)?;
    // Fiche 3.11 : au Legends area comme au field (la Legend qui a payé son propre {Go Solo} y est entrée).
    let legends: Vec<&String> = paid
        .iter()
        .filter(|payer| {
            seat.zones
                .legends
                .iter()
                .chain(&seat.zones.field)
                .any(|one| one.id == **payer)
        })
        .collect();
    if legends.is_empty() {
        return None;
    }
    let equipped = legends.iter().any(|legend| {
        seat.zones
            .legends
            .iter()
            .chain(&seat.zones.field)
            .any(|one| one.equipped_to.as_deref() == Some(legend.as_str()))
    });
    // Une Legend est une Legend partout : la lecture `legend`, d'abord.
    if let Some(listener) = may_hear_a_spend(after, player, equipped) {
        return Some(listener);
    }
    // Review 3.11 : au field, une Legend est AUSSI une Unit (4.2.1, ADR 0802) — la lecture de
    // [`may_hear_a_unit_spent`] pour chaque payeur qui y est trouvé ; au Legends area, une Legend n'est pas une Unit.
    paid.iter()
        .filter(|payer| seat.zones.field.iter().any(|one| one.id == **payer))
        .find_map(|payer| may_hear_a_unit_spent(after, player, payer))
}

/// Fiche 3.7 : la carte de l'état qui pourrait entendre qu'une Legend du siège `player` est dépensée — `equipped` dit
/// si l'une des Legends dépensées porte un Gear.
fn may_hear_a_spend(state: &GameState, player: i64, equipped: bool) -> Option<String> {
    let listening = if equipped {
        &SPENDING_AN_EQUIPPED_LEGEND
    } else {
        &SPENDING_A_LEGEND
    };
    may_hear(state, player, listening)
}

/// La première carte de l'état, relevée dans `listening`, qui est à une place où elle pourrait entendre l'évènement du
/// siège `actor` ; son slug, ou `None`.
fn may_hear(state: &GameState, actor: i64, listening: &Listening) -> Option<String> {
    let roller = actor;
    state.seats.iter().find_map(|seat| {
        let zones = &seat.zones;
        let everywhere = [
            &zones.hand,
            &zones.deck,
            &zones.field,
            &zones.legends,
            &zones.eddies,
            &zones.trash,
            &zones.removed,
        ];
        let anywhere = everywhere.iter().flat_map(|area| area.iter()).find(|card| {
            listening.anywhere.contains(&card.card)
                || (seat.seat == roller && listening.yours_anywhere.contains(&card.card))
        });
        // En jeu : le terrain, et le Legends area face visible (FAQ A178 : une Legend face cachée n'entend rien).
        let hears = |slug: &String| {
            listening.in_play.contains(slug) || (seat.seat == roller && listening.yours_in_play.contains(slug))
        };
        let in_play = zones
            .field
            .iter()
            .find(|card| hears(&card.card))
            .or_else(|| zones.legends.iter().find(|card| card.face_up && hears(&card.card)));
        anywhere.or(in_play).map(|card| card.card.clone())
    })
}

/// Relève les cartes de l'export : `cards[*].ast.lines[*].ability`, un déclencheur dont l'évènement porte un verbe de
/// jet — `when` en jeu seulement, toute autre forme de partout — et une condition `event` qui en porte un, de partout.
///
/// `verbs` sont les verbes de l'évènement ; `keep` écarte un évènement que la carte de l'évènement ne peut pas
/// rencontrer (« you play a BRAINDANCE Program » n'entend pas une Unit jouée : `EventMatch` lit le type et la couleur
/// de la cible).
fn listening(json: &str, verbs: &[&str], keep: &dyn Fn(&Value) -> bool) -> Listening {
    let mut found = Listening {
        yours_in_play: BTreeSet::new(),
        in_play: BTreeSet::new(),
        anywhere: BTreeSet::new(),
        yours_anywhere: BTreeSet::new(),
    };
    let document: Value = serde_json::from_str(json).unwrap_or(Value::Null);
    for card in document["cards"].as_array().into_iter().flatten() {
        let Some(slug) = card["printed"]["slug"].as_str() else {
            continue;
        };
        for line in card["ast"]["lines"].as_array().into_iter().flatten() {
            let ability = &line["ability"];
            for trigger in ability["triggers"].as_array().into_iter().flatten() {
                if !mentions(&trigger["event"], verbs) || !keep(&trigger["event"]) {
                    continue;
                }
                let set = match (trigger["timing"] == "when", trigger["event"]["actor"]["ref"] == "you") {
                    (true, true) => &mut found.yours_in_play,
                    (true, false) => &mut found.in_play,
                    (false, true) => &mut found.yours_anywhere,
                    (false, false) => &mut found.anywhere,
                };
                set.insert(slug.to_owned());
            }
            let conditions = std::iter::once(&ability["condition"]).chain(
                ability["effects"]
                    .as_array()
                    .into_iter()
                    .flatten()
                    .map(|effect| &effect["condition"]),
            );
            for condition in conditions {
                if condition["test"] == "event" && mentions(condition, verbs) && keep(&condition["event"]) {
                    found.anywhere.insert(slug.to_owned());
                }
            }
        }
    }

    found
}

/// Un tableau `verbs` qui porte l'un des `wanted`, quelque part dans cette valeur.
fn mentions(value: &Value, wanted: &[&str]) -> bool {
    match value {
        Value::Object(map) => {
            let verbs = map.get("verbs").and_then(Value::as_array);
            verbs.is_some_and(|verbs| verbs.iter().any(|verb| wanted.iter().any(|one| verb == one)))
                || map.values().any(|inner| mentions(inner, wanted))
        }
        Value::Array(list) => list.iter().any(|inner| mentions(inner, wanted)),
        _ => false,
    }
}

/// Un nœud `kind: "event"` dont les `verbs` portent l'un des `wanted`, quelque part dans cette valeur — contrairement
/// à [`mentions`], les `verbs` d'un antécédent (une référence) ne comptent pas.
fn mentions_event(value: &Value, wanted: &[&str]) -> bool {
    match value {
        Value::Object(map) => {
            (map.get("kind") == Some(&Value::from("event"))
                && map
                    .get("verbs")
                    .and_then(Value::as_array)
                    .is_some_and(|verbs| verbs.iter().any(|verb| wanted.iter().any(|one| verb == one))))
                || map.values().any(|inner| mentions_event(inner, wanted))
        }
        Value::Array(list) => list.iter().any(|inner| mentions_event(inner, wanted)),
        _ => false,
    }
}
/// Si la cible de l'évènement `event` peut être une carte de type `typed` : vrai sans cible ou sans `types` à la cible
/// (prudent : rien n'écarte alors le déclencheur).
fn typed_as(event: &Value, typed: &str) -> bool {
    event["target"]["types"]
        .as_array()
        .is_none_or(|types| types.iter().any(|one| one == typed))
}

/// `EventMatch::coloured()` : une cible qui ne nomme aucune couleur, ou qui nomme `color` (en minuscules).
fn coloured(event: &Value, color: Option<&str>) -> bool {
    let colors: Vec<String> = event["target"]["colors"]
        .as_array()
        .into_iter()
        .flatten()
        .filter_map(|one| one.as_str().map(str::to_lowercase))
        .collect();
    colors.is_empty() || color.is_some_and(|color| colors.iter().any(|one| one == color))
}

/// Fiche 3.14 : les verbes des événements que le pas `fight` émet — `fight` puis `win_fight`/`lose_fight` de chaque
/// combattant (`Fight::fought()`), `defeat` de chaque pièce vaincue (`Triggering::defeated()`).
const FIGHT_VERBS: [&str; 4] = ["fight", "win_fight", "lose_fight", "defeat"];

/// Fiche 3.14 : les cartes qui pourraient ENTENDRE un événement du pas `fight`, relevées dans l'export suivi —
/// reconnues sans rien exécuter, chaque rencontre rendant « non porté » (fiche 3.29), comme [`BLOCK_USE`] pour
/// l'usage de {Blocker}. Les familles suivent [`EventMatch`](crate::cards) et `Hearing::heard()` :
///
/// - `event_sources` : toute carte dont l'AST porte un événement de ces verbes, N'IMPORTE OÙ (déclencheur, condition,
///   nœud `delayed` imbriqué) — une entrée de `effects.delayed` d'une telle source pourrait entendre le pas
///   (`Awaited::heard()` lit le nœud à `at`, sa condition `since` et ses liaisons) ;
/// - `lose_fight_this` : `when`, verbe `lose_fight`, acteur `this` — la copie n'entend que SA propre défaite au
///   combat, et seulement en jeu (maelstrom-zealots) ;
/// - `win_fight_holder` : `when`, verbe `win_fight`, acteur `this` désigné `equipped_card` (ligne HÉRITÉE d'un
///   Gear, 4.11.3) — le Gear n'entend que la victoire de SON porteur (satori-sword-of-saburo) ;
/// - `defeat_friendly_equipped` : `when`, verbe `defeat`, cible « a friendly equipped Unit » — une copie en jeu
///   n'entend que la défaite d'une Unit équipée de SON siège (river-ward-detective-on-the-hunt) ;
/// - `defeat_tagged` : `first_time_each_turn`, verbe `defeat`, cible à tags — lu de PARTOUT, la marque s'écrit pour
///   toute copie quand la pièce vaincue porte le tag, et la ligne se pend si la copie est en jeu
///   (yorinobu-arasaka-steel-dragon, tag `arasaka`) ; par tag (en minuscules), le slug qui le demande et la ligne
///   de son déclencheur — celle que `TurnMark::key()` écrit dans la marque ;
/// - `unclassified` : tout déclencheur de ces verbes rangé dans AUCUNE famille ci-dessus, au lieu d'être ignoré
///   en silence — tenu égal par les tests, chaque entrée y est expliquée (aujourd'hui : la L0 de
///   johnny-silverhand-never-stop-fighting, couverte par [`FIGHT_PERSISTENT_READERS`]).
///
/// Ce qui n'est PAS relevé, et pourquoi : la condition de cyberpsychosis (« If that Unit steals or fights ») est
/// portée par un nœud `delayed` et lie l'événement à l'antécédent de sa résolution (`Awaited::mark()`) — couverte par
/// `event_sources` quand le déclencheur créé existe dans l'état ; sans lui, aucune marque ne peut s'écrire. Le
/// déclencheur `win_fight` « this » de johnny-silverhand-never-stop-fighting (L0, `first_time_each_turn`) ne
/// rencontre que SA propre copie combattante — or toute copie en jeu est déjà « non portée » par le relevé des
/// lecteurs persistants ([`FIGHT_PERSISTENT_READERS`]).
pub(super) struct FightHearers {
    pub event_sources: BTreeSet<String>,
    pub lose_fight_this: BTreeSet<String>,
    pub win_fight_holder: BTreeSet<String>,
    pub defeat_friendly_equipped: BTreeSet<String>,
    pub defeat_tagged: BTreeMap<String, BTreeMap<String, i64>>,
    pub unclassified: BTreeSet<String>,
}

pub(super) static FIGHT_HEARERS: LazyLock<FightHearers> = LazyLock::new(|| fight_hearers(TRACKED));

fn fight_hearers(json: &str) -> FightHearers {
    let mut found = FightHearers {
        event_sources: BTreeSet::new(),
        lose_fight_this: BTreeSet::new(),
        win_fight_holder: BTreeSet::new(),
        defeat_friendly_equipped: BTreeSet::new(),
        defeat_tagged: BTreeMap::new(),
        unclassified: BTreeSet::new(),
    };
    let document: Value = serde_json::from_str(json).unwrap_or(Value::Null);
    for card in document["cards"].as_array().into_iter().flatten() {
        let Some(slug) = card["printed"]["slug"].as_str() else {
            continue;
        };
        for (line_index, line) in card["ast"]["lines"].as_array().into_iter().flatten().enumerate() {
            // Toute FORME d'événement des verbes de combat, n'importe où dans la ligne : la source d'un
            // déclencheur créé qui pourrait entendre le pas. Seul un nœud `kind: "event"` compte — les `verbs`
            // d'un antécédent décrivent une référence, pas un événement attendu (heywood-ripperdoc).
            if mentions_event(line, &FIGHT_VERBS) {
                found.event_sources.insert(slug.to_owned());
            }
            for trigger in line["ability"]["triggers"].as_array().into_iter().flatten() {
                let event = &trigger["event"];
                if !mentions(event, &FIGHT_VERBS) {
                    continue;
                }
                let mut classified = false;
                let verbs: Vec<&str> = event["verbs"]
                    .as_array()
                    .into_iter()
                    .flatten()
                    .filter_map(Value::as_str)
                    .collect();
                let actor = &event["actor"];
                let target = &event["target"];
                match trigger["timing"].as_str() {
                    Some("when") => {
                        if verbs.contains(&"lose_fight")
                            && actor["ref"] == "this"
                            && actor["designates"] != "equipped_card"
                        {
                            found.lose_fight_this.insert(slug.to_owned());
                            classified = true;
                        }
                        if verbs.contains(&"win_fight")
                            && actor["ref"] == "this"
                            && actor["designates"] == "equipped_card"
                        {
                            found.win_fight_holder.insert(slug.to_owned());
                            classified = true;
                        }
                        if verbs.contains(&"defeat")
                            && target["allegiance"] == "friendly"
                            && target["states"]
                                .as_array()
                                .is_some_and(|states| states.iter().any(|state| state == "equipped"))
                        {
                            found.defeat_friendly_equipped.insert(slug.to_owned());
                            classified = true;
                        }
                    }
                    Some("first_time_each_turn") if verbs.contains(&"defeat") => {
                        for tag in target["tags"]
                            .as_array()
                            .into_iter()
                            .flatten()
                            .filter_map(Value::as_str)
                        {
                            found
                                .defeat_tagged
                                .entry(tag.to_lowercase())
                                .or_default()
                                .insert(slug.to_owned(), line_index as i64);
                            classified = true;
                        }
                    }
                    _ => {}
                }
                // Review 3.14 : une forme inconnue ne doit pas être ignorée en silence — elle atterrit dans
                // `unclassified`, que les tests tiennent égal.
                if !classified {
                    found.unclassified.insert(format!("{slug}#{line_index}"));
                }
            }
        }
    }

    found
}

/// Une instruction `have` à `power` dont l'acteur est `this`, classée par sa condition — lue aussi précisément
/// que le PHP la lirait (`PersistentPower::applies()`) :
///
/// - `while_fighting_legend` : « This Unit has +2 power while fighting a Legend » (meredith-stout-stone-cold-corpo) —
///   ne modifie que si l'adversaire est une Legend IMPRIMÉE (`PersistentPower::legend()` lit le type, pas
///   `isUnitIn`) ;
/// - `during_your_turn` : « During your turn… » (royce-psycho-on-the-edge) — ne modifie que pendant le tour de son
///   contrôleur ;
/// - `other` : toute autre forme, prudente — dès que la copie combattante est face visible.
pub(super) struct PowerSelf {
    pub while_fighting_legend: BTreeSet<String>,
    pub during_your_turn: BTreeSet<String>,
    pub other: BTreeSet<String>,
}

/// Fiche 3.14 : les lecteurs PERSISTANTS qu'un pas `fight` ne lit pas et qui le rendent « non porté » (fiche 3.25) —
/// relevés dans l'export, tenus égaux par les tests :
///
/// - `wins_fight` : une ligne de genre `persistent` portant une instruction `win_fight` — `Gestures::winsFight()`
///   (« This Unit wins all fights against CORPO Units », johnny-silverhand-never-stop-fighting L1), lue dans
///   `Fight::lost()` quand la copie est ELLE-MÊME combattante (`winsFight()` exige `$unit === $active->self()`) ;
///   son déclencheur L0 « this » la fait aussi entendre comme combattante, face visible ou non au terrain ;
/// - `power_self` : voir [`PowerSelf`] — `PersistentPower::modifiers()` ne modifie que CETTE copie (`covers()`
///   exige `$cardId === $active->self()`), lue quand la copie combattante est face visible (`Persistents::active()`
///   l'exige) ;
/// - `power_class` : une instruction `have` à `power` dont l'acteur est une CLASSE (« Friendly ARASAKA Units »,
///   « Other friendly Units ») — elle peut modifier la power de n'importe quel combattant couvert :
///   saburo-arasaka-stubborn-patriarch, saul-bright-stormrider, lues dès qu'une copie face visible est au terrain
///   ou au Legends area.
pub(super) struct FightPersistentReaders {
    pub wins_fight: BTreeSet<String>,
    pub power_self: PowerSelf,
    pub power_class: BTreeSet<String>,
}

pub(super) static FIGHT_PERSISTENT_READERS: LazyLock<FightPersistentReaders> =
    LazyLock::new(|| fight_persistent_readers(TRACKED));

fn fight_persistent_readers(json: &str) -> FightPersistentReaders {
    let mut found = FightPersistentReaders {
        wins_fight: BTreeSet::new(),
        power_self: PowerSelf {
            while_fighting_legend: BTreeSet::new(),
            during_your_turn: BTreeSet::new(),
            other: BTreeSet::new(),
        },
        power_class: BTreeSet::new(),
    };
    let document: Value = serde_json::from_str(json).unwrap_or(Value::Null);
    for card in document["cards"].as_array().into_iter().flatten() {
        let Some(slug) = card["printed"]["slug"].as_str() else {
            continue;
        };
        for line in card["ast"]["lines"].as_array().into_iter().flatten() {
            if line["genre"] != "persistent" {
                continue;
            }
            if mentions_verb(line, "win_fight") {
                found.wins_fight.insert(slug.to_owned());
            }
            // L'acteur de l'instruction `have` à `power` : `this` (la copie elle-même) ou une classe.
            for effect in line["ability"]["effects"].as_array().into_iter().flatten() {
                if effect["verb"] != "have" || effect.get("power").is_none() {
                    continue;
                }
                if effect["actor"]["ref"] != "this" {
                    found.power_class.insert(slug.to_owned());
                    continue;
                }
                let legend_object = effect["object"]["types"]
                    .as_array()
                    .is_some_and(|types| types.iter().any(|one| one == "legend"));
                if effect["while"] == "while_fighting" && legend_object {
                    found.power_self.while_fighting_legend.insert(slug.to_owned());
                } else if effect["duration"] == "during_your_turn" {
                    found.power_self.during_your_turn.insert(slug.to_owned());
                } else {
                    found.power_self.other.insert(slug.to_owned());
                }
            }
        }
    }

    found
}

/// Un objet `{"verb": verb}` quelque part dans cette valeur.
fn mentions_verb(value: &Value, verb: &str) -> bool {
    match value {
        Value::Object(map) => {
            map.get("verb") == Some(&Value::from(verb)) || map.values().any(|inner| mentions_verb(inner, verb))
        }
        Value::Array(list) => list.iter().any(|inner| mentions_verb(inner, verb)),
        _ => false,
    }
}

/// Fiche 3.14 : les cartes qui impriment une instruction `defeat` / `cannot` — les seules sources d'une interdiction
/// de défaite en combat (`Restrictions::forbids('defeat', …)`, lu par `AttackReading::defeatedInFight()`) : une ligne
/// persistante en jeu, ou un effet à durée de telle source, que ce port ne lit pas (fiche 3.27) — le nœud se relit
/// dans le CardAst à `line`/`at`, et les formes du corpus (une option, un nœud borné `effects.N.effects.M`) ne sont
/// pas de la forme `effects.N` que [`super::restrictions`] sait lire. Relevant aussi les lignes persistantes (aucune
/// aujourd'hui), tenues égales à l'export par les tests.
pub(super) struct DefeatCannot {
    pub sources: BTreeSet<String>,
    pub persistent: BTreeSet<String>,
}

pub(super) static DEFEAT_CANNOT: LazyLock<DefeatCannot> = LazyLock::new(|| defeat_cannot(TRACKED));

fn defeat_cannot(json: &str) -> DefeatCannot {
    let mut found = DefeatCannot {
        sources: BTreeSet::new(),
        persistent: BTreeSet::new(),
    };
    let document: Value = serde_json::from_str(json).unwrap_or(Value::Null);
    for card in document["cards"].as_array().into_iter().flatten() {
        let Some(slug) = card["printed"]["slug"].as_str() else {
            continue;
        };
        for line in card["ast"]["lines"].as_array().into_iter().flatten() {
            if !mentions_modality(line, "defeat", "cannot") {
                continue;
            }
            found.sources.insert(slug.to_owned());
            if line["genre"] == "persistent" {
                found.persistent.insert(slug.to_owned());
            }
        }
    }

    found
}

/// Un objet `{"verb": verb, "modality": modality}` quelque part dans cette valeur.
fn mentions_modality(value: &Value, verb: &str, modality: &str) -> bool {
    match value {
        Value::Object(map) => {
            (map.get("verb") == Some(&Value::from(verb)) && map.get("modality") == Some(&Value::from(modality)))
                || map.values().any(|inner| mentions_modality(inner, verb, modality))
        }
        Value::Array(list) => list.iter().any(|inner| mentions_modality(inner, verb, modality)),
        _ => false,
    }
}

/// Fiche 3.14 : les cartes qui impriment un remplacement rencontrant une défaite (`Replacements::met()`) — relevées
/// par leur ligne de genre `replacement` dont l'événement (`ReplacementForms::event()`) porte le verbe `defeat` :
/// deadman-transmitter (obligatoire, héritée du porteur) et jackie-welles-mama-s-favorite (optionnelle). Le port ne
/// lit pas ces lignes : toute rencontre possible rend « non porté » (fiche 3.26).
pub(super) struct DefeatReplacements {
    /// Remplacement dont la cible est `this` (designates `equipped_card` pour une ligne héritée) : rencontre ssi la
    /// pièce vaincue est le porteur — deadman-transmitter.
    pub this_holder: BTreeSet<String>,
    /// Remplacement dont la cible est une classe (« a friendly Unit ») : rencontre ssi la pièce vaincue est une
    /// Unit du siège du contrôleur — jackie-welles-mama-s-favorite.
    pub friendly_unit: BTreeSet<String>,
}

pub(super) static DEFEAT_REPLACEMENTS: LazyLock<DefeatReplacements> = LazyLock::new(|| defeat_replacements(TRACKED));

fn defeat_replacements(json: &str) -> DefeatReplacements {
    let mut found = DefeatReplacements {
        this_holder: BTreeSet::new(),
        friendly_unit: BTreeSet::new(),
    };
    let document: Value = serde_json::from_str(json).unwrap_or(Value::Null);
    for card in document["cards"].as_array().into_iter().flatten() {
        let Some(slug) = card["printed"]["slug"].as_str() else {
            continue;
        };
        for line in card["ast"]["lines"].as_array().into_iter().flatten() {
            if line["genre"] != "replacement" {
                continue;
            }
            // `ReplacementForms::event()` : sans déclencheur, la condition de la PREMIÈRE instruction.
            let event = &line["ability"]["effects"][0]["condition"]["event"];
            let verbs: Vec<&str> = event["verbs"]
                .as_array()
                .into_iter()
                .flatten()
                .filter_map(Value::as_str)
                .collect();
            if !verbs.contains(&"defeat") || event["would"] != true {
                continue;
            }
            let target = &event["target"];
            if target["ref"] == "this" {
                found.this_holder.insert(slug.to_owned());
            } else if target["allegiance"] == "friendly" {
                found.friendly_unit.insert(slug.to_owned());
            }
        }
    }

    found
}

#[cfg(test)]
mod tests {
    use std::collections::BTreeSet;

    use super::{
        BlockUse, LISTENING, block_use, may_hear_a_block_use_with, may_hear_a_payment, may_hear_a_unit_spent,
    };
    use crate::state::{self, CURRENT, CardInstance, GameState, Readiness};

    /// L'état du premier tour, toutes zones vidées : de quoi construire à la main l'état qu'un test veut lire.
    fn état_vide() -> GameState {
        let path = format!("{}/tests/states/setup-first-turn.json", env!("CARGO_MANIFEST_DIR"));
        let mut state = state::read(CURRENT, &std::fs::read_to_string(path).unwrap()).unwrap();
        for seat in &mut state.seats {
            seat.zones.hand.clear();
            seat.zones.deck.clear();
            seat.zones.field.clear();
            seat.zones.legends.clear();
            seat.zones.eddies.clear();
            seat.zones.trash.clear();
            seat.zones.removed.clear();
        }
        state
    }

    /// Une carte au terrain du siège 0, prête et face visible.
    fn au_field(id: &str, slug: &str) -> CardInstance {
        CardInstance {
            id: id.to_owned(),
            card: slug.to_owned(),
            owner: 0,
            face_up: true,
            state: Some(Readiness::Ready),
            lag: false,
            equipped_to: None,
        }
    }

    #[test]
    fn une_ligne_heritee_uses_blocker_est_relevee_en_holder_pas_en_this() {
        // Review 3.13 : le « this Unit » d'une ligne HÉRITÉE d'un Gear (`bearer.by: equipped_card`, 4.11.3) est le
        // porteur — le relevé le range en `holder`, pas en `this`. Le corpus n'en imprime aucune aujourd'hui :
        // le relevé est lu ici sur un document synthétique.
        // JSON validé : une ligne héritée portant le déclencheur, une ligne simple portant le même.
        let json = r#"{"cards": [{"printed": {"slug": "gear-synthetique"}, "ast": {"lines": [{"index": 0, "genre": "triggered", "bearer": {"by": "equipped_card", "rule": "4.11.3"}, "ability": {"triggers": [{"timing": "when", "event": {"verbs": ["use"], "keyword": "blocker", "actor": {"ref": "this", "types": ["unit"]}}}]}}]}}, {"printed": {"slug": "unit-synthetique"}, "ast": {"lines": [{"index": 0, "genre": "triggered", "ability": {"triggers": [{"timing": "when", "event": {"verbs": ["use"], "keyword": "blocker", "actor": {"ref": "this", "types": ["unit"]}}}]}}]}}]}"#;
        let found = block_use(json);
        assert!(found.holder.contains("gear-synthetique") && !found.this.contains("gear-synthetique"));
        assert!(found.this.contains("unit-synthetique") && !found.holder.contains("unit-synthetique"));
    }

    #[test]
    fn utiliser_blocker_s_entend_d_un_gear_equipe_dont_la_ligne_heritee_le_dit() {
        // Review 3.13 : la lecture `holder` — un Gear équipé à l'Unit bloquante dont une ligne héritée dit
        // « When this Unit uses {Blocker} » l'entend ; équipé à une autre Unit, non. Relevé synthétique, le
        // corpus n'imprimant aucune telle ligne (voir le test d'épinglage).
        let mut state = état_vide();
        state.seats[0].zones.field.push(au_field("s0-unit", "unit-synthetique"));
        let mut gear = au_field("s0-gear", "gear-synthetique");
        gear.equipped_to = Some("s0-unit".to_owned());
        state.seats[0].zones.field.push(gear);
        let heard = BlockUse {
            this: BTreeSet::new(),
            holder: BTreeSet::from(["gear-synthetique".to_owned()]),
            friendly: BTreeSet::new(),
            anywhere: BTreeSet::new(),
        };
        assert_eq!(
            may_hear_a_block_use_with(&state, 0, "s0-unit", &heard),
            Some("gear-synthetique".to_owned())
        );
        // Témoin : équipé à une autre Unit, le même Gear n'entend pas.
        state.seats[0].zones.field[1].equipped_to = Some("s0-autre".to_owned());
        assert_eq!(may_hear_a_block_use_with(&state, 0, "s0-unit", &heard), None);
    }

    #[test]
    fn payer_trouve_au_field_est_aussi_lu_comme_une_unit() {
        // Review 3.11 : un payeur trouvé au field rencontre la lecture `unit` (4.2.1, ADR 0802), après la lecture
        // `legend`. Rita Wheeler — seule carte du corpus dans la famille `this` de SPENDING_A_UNIT — sert de payeur
        // artificiel : en partie réelle les payeurs sont des Legends, et le test d'épinglage tient qu'aucun
        // déclencheur `unit` seul ne pourrait entendre une Legend. Si cet état existait, le PHP l'entendrait
        // (« When this Unit is spent », ref: this) : le Rust doit dire la même chose, et l'ancien code servait.
        let mut state = état_vide();
        state.seats[0]
            .zones
            .field
            .push(au_field("s0-rita", "rita-wheeler-no-stupid-questions"));
        assert_eq!(
            may_hear_a_payment(&state, 0, &["s0-rita".to_owned()]),
            Some("rita-wheeler-no-stupid-questions".to_owned())
        );
        // Témoin : au Legends area, une Legend n'est pas une Unit — la lecture `unit` ne s'applique pas.
        let mut state = état_vide();
        state.seats[0]
            .zones
            .legends
            .push(au_field("s0-rita", "rita-wheeler-no-stupid-questions"));
        assert_eq!(may_hear_a_payment(&state, 0, &["s0-rita".to_owned()]), None);
    }

    #[test]
    fn depenser_une_unit_s_entend_d_un_gear_equipe_dont_la_ligne_le_dit() {
        // La famille `holder` de SPENDING_A_UNIT, lue avec le corpus réel : arasaka-emergency-radioport imprime
        // « When this Unit or Legend is spent » en ligne héritée — équipé à l'Unit dépensée, le Gear l'entend ;
        // équipé à une autre, non. C'est la lecture que la review 3.11 réutilise pour un payeur au field.
        let mut state = état_vide();
        state.seats[0].zones.field.push(au_field("s0-unit", "v-streetkid"));
        let mut gear = au_field("s0-gear", "arasaka-emergency-radioport");
        gear.equipped_to = Some("s0-unit".to_owned());
        state.seats[0].zones.field.push(gear);
        assert_eq!(
            may_hear_a_unit_spent(&state, 0, "s0-unit"),
            Some("arasaka-emergency-radioport".to_owned())
        );
        // Témoin : équipé à une autre Unit, le Gear n'entend pas.
        state.seats[0].zones.field[1].equipped_to = Some("s0-autre".to_owned());
        assert_eq!(may_hear_a_unit_spent(&state, 0, "s0-unit"), None);
    }

    #[test]
    fn seule_kerry_eurodyne_entend_un_jet_en_jeu_et_seulement_ceux_de_son_siege() {
        assert_eq!(
            LISTENING.yours_in_play.iter().map(String::as_str).collect::<Vec<_>>(),
            ["kerry-eurodyne-axe-attitude-audience"]
        );
        assert!(LISTENING.in_play.is_empty());
        assert!(LISTENING.anywhere.is_empty());
    }

    #[test]
    fn jouer_une_unit_ne_s_entend_que_de_jackie_welles_et_payer_d_une_legend_que_des_gears_et_d_alt() {
        let names = |set: &std::collections::BTreeSet<String>| set.iter().cloned().collect::<Vec<_>>();
        let blue = &super::PLAYING_A_UNIT[&Some("blue".to_owned())];
        assert!(blue.yours_in_play.is_empty() && blue.in_play.is_empty() && blue.anywhere.is_empty());
        assert_eq!(names(&blue.yours_anywhere), ["jackie-welles-pour-one-out-for-me"]);
        for (color, listening) in super::PLAYING_A_UNIT.iter() {
            let heard = listening.yours_in_play.len()
                + listening.in_play.len()
                + listening.anywhere.len()
                + listening.yours_anywhere.len();
            assert_eq!(heard, usize::from(color.as_deref() == Some("blue")), "{color:?}");
        }
        let blue = &super::PLAYING_A_GEAR[&Some("blue".to_owned())];
        assert_eq!(names(&blue.yours_anywhere), ["jackie-welles-pour-one-out-for-me"]);
        for (color, listening) in super::PLAYING_A_GEAR.iter() {
            let heard = listening.yours_in_play.len()
                + listening.in_play.len()
                + listening.anywhere.len()
                + listening.yours_anywhere.len();
            assert_eq!(
                heard,
                usize::from(color.as_deref() == Some("blue")),
                "un Gear {color:?}"
            );
        }
        assert!(super::SPENDING_A_LEGEND.in_play.is_empty());
        assert_eq!(
            names(&super::SPENDING_AN_EQUIPPED_LEGEND.in_play),
            [
                "alt-cunningham-mother-of-daemons",
                "arasaka-emergency-radioport",
                "netwatch-netdriver",
                "tetratronic-rippler",
                "zetatech-faceplate",
            ]
        );
        assert!(super::SPENDING_AN_EQUIPPED_LEGEND.anywhere.is_empty());
    }

    #[test]
    fn jouer_un_program_s_entend_de_judy_alvarez_en_jeu_et_de_jacked_in_voodoo_boy_partout() {
        // Judy Álvarez: Braindance Maestro (« When you play a BRAINDANCE Program ») en jeu, et la condition de
        // Jacked-In Voodoo Boy qui regarde ce tour en arrière, de partout.
        let names = |set: &std::collections::BTreeSet<String>| set.iter().cloned().collect::<Vec<_>>();
        let program = &*super::PLAYING_A_PROGRAM;
        assert_eq!(names(&program.yours_in_play), ["judy-a-lvarez-braindance-maestro"]);
        assert!(program.in_play.is_empty() && program.yours_anywhere.is_empty());
        assert_eq!(names(&program.anywhere), ["jacked-in-voodoo-boy"]);
    }

    #[test]
    fn utiliser_blocker_s_entend_de_l_unit_elimeme_et_d_un_goro_takemura_du_meme_siege() {
        let names = |set: &std::collections::BTreeSet<String>| set.iter().cloned().collect::<Vec<_>>();
        let heard = &*super::BLOCK_USE;
        assert_eq!(
            names(&heard.this),
            [
                "augmented-negotiators".to_owned(),
                "la-llorona-ghost-of-the-past".to_owned()
            ]
        );
        assert_eq!(names(&heard.friendly), ["goro-takemura-vengeful-bodyguard".to_owned()]);
        assert!(heard.anywhere.is_empty());
        // Review 3.13 : aucune ligne héritée d'un Gear ne dit « When this Unit uses {Blocker} » aujourd'hui — le
        // jour où une carte l'imprime, cette assertion casse et rappelle de porter la famille `holder`.
        assert!(heard.holder.is_empty());
    }

    #[test]
    fn attaquer_s_entend_des_cartes_relevees_et_la_depense_de_l_attaquant_par_famille() {
        let names = |set: &std::collections::BTreeSet<String>| set.iter().cloned().collect::<Vec<_>>();
        let attacking = &*super::ATTACKING;
        assert_eq!(
            (
                names(&attacking.yours_in_play),
                names(&attacking.in_play),
                names(&attacking.anywhere),
                names(&attacking.yours_anywhere)
            ),
            (
                vec![],
                vec![],
                vec!["yorinobu-arasaka-embracing-destruction".to_owned()],
                vec![]
            )
        );
        let spending = &*super::SPENDING_A_UNIT;
        assert_eq!(
            (
                names(&spending.this),
                names(&spending.holder),
                names(&spending.others.in_play),
                names(&spending.others_equipped.in_play)
            ),
            (
                vec!["rita-wheeler-no-stupid-questions".to_owned()],
                vec![
                    "arasaka-emergency-radioport".to_owned(),
                    "netwatch-netdriver".to_owned(),
                    "tetratronic-rippler".to_owned(),
                    "zetatech-faceplate".to_owned()
                ],
                vec![],
                vec!["alt-cunningham-mother-of-daemons".to_owned()]
            )
        );
        let others = &spending.others;
        assert!(others.yours_in_play.is_empty() && others.anywhere.is_empty() && others.yours_anywhere.is_empty());
        // Review 3.11 : un payeur trouvé au field (la Legend qui a payé son propre {Go Solo}) rencontre AUSSI cette
        // lecture, `EventMatch::typed()` le lisant comme une Unit (4.2.1, ADR 0802). Aucun déclencheur `spend` du
        // corpus ne nomme `unit` seul et ne pourrait entendre une Legend : Rita Wheeler (cible `this`, une Unit),
        // les quatre Gears et Alt Cunningham nomment « Unit or Legend », déjà relevés par la lecture `legend`.
        // Ces assertions épinglent le relevé : le jour où une carte imprime « When a friendly Unit is spent », elles
        // cassent et rappellent de porter le cas.
        let equipped = &spending.others_equipped;
        assert!(
            equipped.yours_in_play.is_empty() && equipped.anywhere.is_empty() && equipped.yours_anywhere.is_empty()
        );
    }

    #[test]
    fn combattre_s_entend_des_cartes_relevees_par_famille() {
        let names = |set: &std::collections::BTreeSet<String>| set.iter().cloned().collect::<Vec<_>>();
        let heard = &*super::FIGHT_HEARERS;
        assert_eq!(
            names(&heard.event_sources),
            [
                "appetite-for-destruction".to_owned(),
                "cyberpsychosis".to_owned(),
                "deadman-transmitter".to_owned(),
                "jackie-welles-mama-s-favorite".to_owned(),
                "johnny-silverhand-never-stop-fighting".to_owned(),
                "maelstrom-zealots".to_owned(),
                "reboot-optics".to_owned(),
                "river-ward-detective-on-the-hunt".to_owned(),
                "safety-override".to_owned(),
                "satori-sword-of-saburo".to_owned(),
                "yorinobu-arasaka-steel-dragon".to_owned(),
            ]
        );
        assert_eq!(names(&heard.lose_fight_this), ["maelstrom-zealots".to_owned()]);
        assert_eq!(names(&heard.win_fight_holder), ["satori-sword-of-saburo".to_owned()]);
        assert_eq!(
            names(&heard.defeat_friendly_equipped),
            ["river-ward-detective-on-the-hunt".to_owned()]
        );
        assert_eq!(
            heard.defeat_tagged.keys().cloned().collect::<Vec<_>>(),
            ["arasaka".to_owned()]
        );
        assert_eq!(
            heard.defeat_tagged["arasaka"].keys().cloned().collect::<Vec<_>>(),
            ["yorinobu-arasaka-steel-dragon".to_owned()]
        );
        // La ligne du déclencheur, celle que `TurnMark::key()` écrit dans la marque.
        assert_eq!(heard.defeat_tagged["arasaka"]["yorinobu-arasaka-steel-dragon"], 1);
        // Review 3.14 : toute forme de déclencheur de combat inconnue atterrit dans `unclassified` au lieu d'être
        // ignorée en silence. Aujourd'hui une seule entrée, expliquée : la L0 de johnny-silverhand
        // (`first_time_each_turn`, `win_fight` « this ») ne rencontre que SA copie combattante, déjà « non portée "
        // par le relevé des lecteurs persistants — le jour où une carte imprime une forme nouvelle, cette
        // assertion casse et rappelle de la ranger ou de l'expliquer.
        assert_eq!(
            names(&heard.unclassified),
            ["johnny-silverhand-never-stop-fighting#0".to_owned()]
        );
    }

    #[test]
    fn combattre_se_heurte_aux_lecteurs_persistants_releves() {
        let names = |set: &std::collections::BTreeSet<String>| set.iter().cloned().collect::<Vec<_>>();
        let readers = &*super::FIGHT_PERSISTENT_READERS;
        assert_eq!(
            names(&readers.wins_fight),
            ["johnny-silverhand-never-stop-fighting".to_owned()]
        );
        assert_eq!(
            names(&readers.power_self.while_fighting_legend),
            ["meredith-stout-stone-cold-corpo".to_owned()]
        );
        assert_eq!(
            names(&readers.power_self.during_your_turn),
            ["royce-psycho-on-the-edge".to_owned()]
        );
        assert!(readers.power_self.other.is_empty());
        assert_eq!(
            names(&readers.power_class),
            [
                "saburo-arasaka-stubborn-patriarch".to_owned(),
                "saul-bright-stormrider".to_owned(),
            ]
        );
    }

    #[test]
    fn défaite_en_combat_se_heurte_aux_interdictions_et_remplacements_releves() {
        let names = |set: &std::collections::BTreeSet<String>| set.iter().cloned().collect::<Vec<_>>();
        let cannot = &*super::DEFEAT_CANNOT;
        assert_eq!(
            names(&cannot.sources),
            ["muamar-reyes-el-capita-n".to_owned(), "reboot-optics".to_owned()]
        );
        assert!(cannot.persistent.is_empty());
        let replacements = &*super::DEFEAT_REPLACEMENTS;
        assert_eq!(names(&replacements.this_holder), ["deadman-transmitter".to_owned()]);
        assert_eq!(
            names(&replacements.friendly_unit),
            ["jackie-welles-mama-s-favorite".to_owned()]
        );
    }
}
