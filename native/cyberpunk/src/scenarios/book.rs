//! Le livre de cartes d'un cas, et comment le moteur le reçoit — **dans ses tests seulement**.
//!
//! En production, les cartes, leurs verdicts et deux relevés de lignes ({Go Solo}, {Quick}) se lisent dans des
//! données du processus, compilées dans l'exécutable. Ces quatre lectures demandent d'abord, sous `#[cfg(test)]`, si
//! **ce fil** joue un cas : la question n'existe pas dans l'exécutable du service, qui ne perd rien. Un livre
//! remplace alors les quatre à la fois ; il est bâti une fois et gardé jusqu'à la fin des tests.
//!
//! | `cards` du cas | Ce que le moteur lit |
//! |---|---|
//! | `null` | l'export suivi, comme en production |
//! | un nom | le livre, et lui seul |
//! | un nom, `ast: null` partout | le livre, chaque effet annoncé devenu une ligne non exécutée ([`unread_lines`]) |
//! | `false` | un livre sans ligne pour un pas imposé et une réponse ([`blank`]), aucun pour une offre ([`none`]) |

use std::cell::Cell;
use std::collections::BTreeSet;
use std::sync::OnceLock;

use serde_json::{Value, json};

use crate::cards::ast::CardType;
use crate::cards::coverage::Read;
use crate::cards::{AttackTrigger, CardBook, Characteristics, SCHEMA_VERSIONS, ScenarioCard};
use crate::referee::NotPorted;
use crate::turn::{self, GoSoloLines, Reactions};

/// Un livre : les cartes, les verdicts de leurs lignes et les deux relevés que le moteur en tire.
pub struct Book {
    /// Vide : aucun lecteur de cartes.
    cards: OnceLock<CardBook>,
    verdicts: Read,
    go_solo: Result<GoSoloLines, String>,
    reactions: Reactions,
}

thread_local! {
    /// Le livre du cas que ce fil joue ; `None` : l'export suivi.
    static PLAYED: Cell<Option<&'static Book>> = const { Cell::new(None) };
}

/// `Some(None)` : le cas n'a aucun lecteur de cartes.
pub fn cards() -> Option<Option<&'static CardBook>> {
    PLAYED.get().map(|book| book.cards.get())
}

pub fn verdicts() -> Option<&'static Read> {
    PLAYED.get().map(|book| &book.verdicts)
}

pub fn go_solo_lines() -> Option<&'static Result<GoSoloLines, String>> {
    PLAYED.get().map(|book| &book.go_solo)
}

pub fn reactions() -> Option<&'static Reactions> {
    PLAYED.get().map(|book| &book.reactions)
}

/// Joue `play` avec ce livre sur ce fil, puis rend le fil à l'export suivi, panique comprise.
///
/// L'export suivi est chargé AVANT : tout nom de carte se numérote sur lui, et le charger pendant qu'un livre joue le
/// préparerait, pour tout le processus, avec les verdicts de ce livre.
pub fn playing<T>(book: Option<&'static Book>, play: impl FnOnce() -> T) -> T {
    assert!(CardBook::shared().is_some(), "l'export suivi des cartes se lit");
    struct Closed;
    impl Drop for Closed {
        fn drop(&mut self) {
            PLAYED.set(None);
        }
    }
    let _closed = Closed;
    PLAYED.set(book);

    play()
}

/// Un livre suivi (`books/{nom}.json`).
pub fn read(json: &str) -> Result<&'static Book, String> {
    let document: Value = serde_json::from_str(json).map_err(|error| error.to_string())?;
    let written = document["cards"].as_array().ok_or("un livre a des cartes")?;
    let no_reader = written.iter().all(|card| card["ast"].is_null());
    let entries = written.iter().map(|card| entry(card, no_reader));

    built(entries.collect::<Result<_, _>>()?, true)
}

/// Une carte du livre ; `no_reader` : l'arbitre du test n'avait aucun lecteur des CardAst.
fn entry(card: &Value, no_reader: bool) -> Result<Entry, String> {
    let characteristics = characteristics(&card["characteristics"])?;
    let refused = card["ast"].is_null() && !no_reader;
    let mut ast = match &card["ast"] {
        Value::Null => artifact(&card["printed"]),
        ast => ast.clone(),
    };
    let mut verdicts = card["verdicts"].clone();
    if let (Some(read), Value::Array(lines), Value::Array(verdicts)) =
        (&characteristics, &mut ast["lines"], &mut verdicts)
    {
        for line in unread_lines(read, no_reader, lines.len()) {
            verdicts.push(
                json!({"index": line["index"], "genre": line["genre"], "state": "skipped",
                "cause": "unparsed"}),
            );
            lines.push(line);
        }
    }

    Ok(Entry {
        printed: card["printed"].clone(),
        ast,
        verdicts,
        characteristics,
        refused,
    })
}

/// `cards: false`, un pas imposé ou une réponse : les cartes de l'état, sans une ligne. Le PHP sans lecteur de cartes
/// saute la recherche des déclencheurs et des interdictions, de la Start Phase à la Roll In ; un livre où rien n'est
/// imprimé la fait et ne trouve rien.
pub fn blank(state: &Value) -> Result<&'static Book, String> {
    let mut slugs = BTreeSet::new();
    named(state, &mut slugs);
    let entries = slugs.into_iter().map(|slug| {
        let printed = json!({"slug": slug, "name": slug, "subname": null, "card_type": "Unit", "color": null,
            "ram": null,
            "cost": 0, "power": 0, "is_eddiable": false, "classifications": []});
        Entry {
            ast: artifact(&printed),
            printed,
            verdicts: json!([]),
            characteristics: None,
            refused: false,
        }
    });

    built(entries.collect(), true)
}

/// `cards: false`, une offre : aucun lecteur de cartes.
pub fn none() -> Result<&'static Book, String> {
    built(Vec::new(), false)
}

struct Entry {
    printed: Value,
    ast: Value,
    verdicts: Value,
    characteristics: Option<Characteristics>,
    /// Le lecteur du test refusait le CardAst de cette carte-là : le lire est refusé ici aussi.
    refused: bool,
}

/// Bâtit et garde un livre. Les verdicts d'abord : une carte se prépare en lisant les siens.
fn built(entries: Vec<Entry>, reader: bool) -> Result<&'static Book, String> {
    let export: Vec<Value> = entries
        .iter()
        .map(|one| json!({"printed": one.printed, "ast": one.ast}))
        .collect();
    let export = json!({ "cards": export }).to_string();
    let verdicts = entries
        .iter()
        .map(|one| json!({"card": one.printed["slug"], "lines": one.verdicts}));
    let book: &'static Book = Box::leak(Box::new(Book {
        cards: OnceLock::new(),
        verdicts: Read::of_scenario(verdicts.collect())?,
        go_solo: turn::go_solo_lines(&export),
        reactions: turn::reactions(&export),
    }));
    if reader {
        let cards = entries.into_iter().map(|one| ScenarioCard {
            refusal: one
                .refused
                .then(|| NotPorted::new(format!("le CardAst de {}, illisible pour ce cas", one.printed["slug"]))),
            entry: json!({"printed": one.printed, "ast": one.ast}),
            characteristics: one.characteristics,
        });
        let cards =
            playing(Some(book), || CardBook::of_scenario(cards.collect())).map_err(|error| error.to_string())?;
        let _ = book.cards.set(cards);
    }

    Ok(book)
}

/// Le CardAst d'une carte que son livre dit sans CardAst.
fn artifact(printed: &Value) -> Value {
    json!({
        "schemaVersion": SCHEMA_VERSIONS[0],
        "computedFrom": {"corpus": "scénario", "rulebook": "scénario", "keywords": "1.3", "vocabulary": "1.1"},
        "card": {"slug": printed["slug"], "number": "000", "name": printed["name"], "type": printed["card_type"],
            "sets": ["scenario"]},
        "text": null,
        "status": "empty",
        "lines": [],
    })
}

/// Ce qu'une carte annonce et que l'arbitre du test ne savait pas lire, écrit en lignes que le moteur n'exécute pas,
/// à la suite des `after` siennes. Le PHP les saute et les nomme d'après les seules caractéristiques ; le Rust n'a
/// pas ces modes, mais il saute et nomme de la même façon une ligne dont le verdict est `skipped` (ADR 0692).
///
/// - **Aucun lecteur des CardAst** (`no_reader`) : chaque déclencheur atteint (`Triggering`), le texte d'un Program.
/// - **Des caractéristiques écrites à la main**, avec ou sans CardAst : le texte du bas d'un Gear. Leur lecteur n'est
///   pas celui du corpus (`AbilityCharacteristics`), donc `Persistents::of()` est nul et `PlayACard::skipped()` nomme
///   `equip` sans regarder les lignes. En partie, les deux moteurs lisent les lignes.
fn unread_lines(read: &Characteristics, no_reader: bool, after: usize) -> Vec<Value> {
    let gear = read.card_type == CardType::Gear;
    let mut found = Vec::new();
    if no_reader {
        let gestures = [(read.play, "play"), (read.call, "call")];
        let gestures = gestures.into_iter().filter(|(printed, _)| *printed);
        for trigger in gestures
            .map(|(_, name)| keyword(name))
            .chain(read.triggers.iter().map(trigger))
        {
            found.push(("triggered", "10.16", vec![trigger], gear));
        }
        if read.effect_text && read.card_type == CardType::Program {
            found.push(("program_effect", "4.14", Vec::new(), false));
        }
    }
    if read.effect_text && gear {
        found.push(("persistent", "10.22", Vec::new(), true));
    }
    let lines = found.into_iter().enumerate();

    lines
        .map(|(rank, (genre, rule, triggers, equipped))| {
            let mut line = json!({"index": after + rank, "text": genre, "genre": genre, "rule": rule, "status": "read",
                "ability": {"triggers": triggers, "quick": false, "cost": null, "condition": null,
                    "effects": [{"kind": "instruction", "verb": "draw", "amount": {"value": 1}, "text": "draw 1"}]}});
            if equipped {
                line["bearer"] = json!({"by": "equipped_card", "rule": "4.11.3", "because": "this_unit"});
            }
            line
        })
        .collect()
}

fn keyword(name: &str) -> Value {
    json!({"kind": "keyword", "keyword": name})
}

/// Un déclencheur d'attaque annoncé, tel qu'un CardAst l'écrirait.
fn trigger(announced: &AttackTrigger) -> Value {
    let event = |verb: &str| {
        json!({"kind": "text", "timing": "when", "text": verb, "event": {"kind": "event", "verbs": [verb],
            "actor": {"ref": "this", "types": ["unit"], "text": "this Unit"}, "text": verb}})
    };
    let steal = |target: Value| {
        let mut steal = event("steal");
        steal["event"]["target"] = target;
        steal
    };
    match announced {
        AttackTrigger::Attack => keyword("attack"),
        AttackTrigger::Defeated => keyword("defeated"),
        AttackTrigger::FightWon => event("win_fight"),
        AttackTrigger::FightLost => event("lose_fight"),
        AttackTrigger::Steals => {
            steal(json!({"quantifier": "at_least", "count": 1, "types": ["gig"], "text": "1 or more Gigs"}))
        }
        AttackTrigger::StealsAGig => steal(json!({"quantifier": "a", "types": ["gig"], "text": "a Gig"})),
    }
}

/// `characteristics` d'une carte du livre, `None` quand tout se dérive de ses champs imprimés et de son CardAst.
fn characteristics(written: &Value) -> Result<Option<Characteristics>, String> {
    if written.is_null() {
        return Ok(None);
    }
    let text = |value: &Value| value.as_str().map(str::to_owned);
    let texts = |key: &str| {
        written[key]
            .as_array()
            .into_iter()
            .flatten()
            .filter_map(text)
            .collect::<Vec<_>>()
    };
    let flag = |key: &str| written[key].as_bool().ok_or(format!("« {key} » est un booléen"));

    Ok(Some(Characteristics {
        card_type: serde_json::from_value(written["type"].clone()).map_err(|error| error.to_string())?,
        cost: written["cost"].as_i64(),
        sell_tag: flag("sellTag")?,
        power: written["power"].as_i64(),
        effect_text: flag("effectText")?,
        call: flag("call")?,
        play: flag("play")?,
        triggers: texts("triggers")
            .iter()
            .map(|name| announced(name))
            .collect::<Result<_, _>>()?,
        tags: texts("tags"),
        // Un nom que le test ne donnait pas n'est celui d'aucune carte cherchée par son nom : la chaîne vide non plus.
        name: text(&written["name"]).unwrap_or_default(),
        color: text(&written["color"]),
    }))
}

fn announced(name: &str) -> Result<AttackTrigger, String> {
    Ok(match name {
        "attack" => AttackTrigger::Attack,
        "defeated" => AttackTrigger::Defeated,
        "fight_won" => AttackTrigger::FightWon,
        "fight_lost" => AttackTrigger::FightLost,
        "steals" => AttackTrigger::Steals,
        "steals_a_gig" => AttackTrigger::StealsAGig,
        other => return Err(format!("déclencheur inconnu : {other}")),
    })
}

/// Chaque slug qu'un état nomme sous une clef `card`.
fn named(value: &Value, slugs: &mut BTreeSet<String>) {
    match value {
        Value::Object(entries) => {
            for (key, value) in entries {
                match value.as_str() {
                    Some(slug) if key == "card" => {
                        slugs.insert(slug.to_owned());
                    }
                    _ => named(value, slugs),
                }
            }
        }
        Value::Array(values) => values.iter().for_each(|value| named(value, slugs)),
        _ => {}
    }
}
