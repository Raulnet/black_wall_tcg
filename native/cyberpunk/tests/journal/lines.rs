//! Une ligne du journal comparée à celle du vecteur (fiche E12/2.8), pour `journal_vector.rs` : ce que
//! la route reçoit d'une ligne stockée, ce qu'elle doit en rendre, ce qui ne doit pas y être, et la phrase.
//!
//! <a id="la-phrase"></a>
//! **La phrase est recomposée de ce que la route rend**, de la ligne stockée et des noms des sièges, SANS ouvrir un état :
//! la preuve que `pieces` et `hand` suffisent à l'appelant. Aucune route ne la rend : les mots restent à
//! `CyberpunkJournalText` et `CyberpunkDesignationNames`, en PHP, que ce fichier recopie pour ses comparaisons seulement.

use engine_cyberpunk::cards::CardBook;
use engine_cyberpunk::effect::{ability, paths};
use engine_cyberpunk::request::{ActionKind, LegalAction, designation};
use engine_cyberpunk::view::HiddenCards;
use serde_json::{Map, Value, json};

use crate::octets::{member, strip};

/// Ce que la route lit d'une ligne stockée ; `controller`, `decidedBy` et le refus restent à l'appelant.
const SENT: [&str; 8] = [
    "sequence",
    "seat",
    "kind",
    "rule",
    "actionId",
    "alternatives",
    "detail",
    "outcome",
];

/// Ce que la route rend d'une ligne du PHP, dans l'ordre du contrat ; `pieces` et `hand` suivent.
const SERVED: [&str; 7] = [
    "sequence",
    "actionId",
    "alternatives",
    "detail",
    "publicBy",
    "masked",
    "turn",
];

pub fn sent(row: &Value) -> Value {
    Value::Object(Map::from_iter(SENT.map(|key| (key.to_owned(), row[key].clone()))))
}

/// La ligne de la route et celle du PHP portent les mêmes données, aux octets que le PHP a écrits. L'appelant compte
/// lui-même comme masquée une ligne dont le refus rendu lisible cache une carte : la comparaison le fait pour lui.
pub fn same(line: &str, php: &str) -> bool {
    let hides = member(php, "refusedReason").is_some_and(|reason| reason.contains("a hidden card"));
    let data = SERVED.map(|key| {
        let written = if key == "masked" && hides {
            assert_eq!(member(php, key), Some("true"));
            member(line, key)
        } else {
            member(php, key)
        };
        format!("\"{key}\":{}", written.unwrap_or("?"))
    });

    strip(line, "", &["pieces", "hand"]) == format!("{{{}}}", data.join(","))
}

/// La première identité que la ligne nomme alors que le siège ne voit la carte ni avant (`began`) ni après (`left`) — ou,
/// dans l'offre, qu'il ne la voyait pas avant. Une pièce cachée ne dit pas non plus sa carte.
pub fn leak(line: &str, began: &HiddenCards, left: &HiddenCards) -> Option<String> {
    let named = |raw: &str, hides: &dyn Fn(&str) -> bool| {
        let mut words = raw.split(['"', ':', ',']);
        words.find(|word| hides(word)).map(str::to_owned)
    };
    let offer = member(line, "alternatives").unwrap_or_default();
    let read: Value = serde_json::from_str(line).unwrap_or_default();
    let mut pieces = read["pieces"].as_array().into_iter().flatten();
    let told = pieces.find(|piece| piece["hidden"] == true && !piece["card"].is_null());

    named(offer, &|word| began.hides(word))
        .or_else(|| named(line, &|word| began.hides(word) && left.hides(word)))
        .or_else(|| told.map(Value::to_string))
}

/// La phrase du PHP, et celle recomposée, quand elles diffèrent.
pub fn misworded(row: &Value, line: &str, php: &str, seats: &[String; 2]) -> Option<String> {
    let php: Value = serde_json::from_str(php).unwrap_or_default();
    let line: Value = serde_json::from_str(line).unwrap_or_default();
    let text = sentence(row, &line, seats, php["refusedReason"].as_str());

    (php["text"] != json!(text)).then(|| format!("PHP {}\n  recomposée {text}\n  {line}", php["text"]))
}

/// La phrase de `CyberpunkJournalText` pour une ligne acceptée ou refusée ; `reason` est le refus rendu lisible, un texte du PHP.
fn sentence(row: &Value, line: &Value, seats: &[String; 2], reason: Option<&str>) -> String {
    if row["outcome"] != "accepted" {
        return format!("Refusé : {}", reason.unwrap_or_default());
    }
    if row["kind"] == "concede" {
        return "Concède la partie".to_owned();
    }
    let id = row["actionId"].as_str().unwrap_or_default();
    let Some(action) = LegalAction::parse(id) else {
        return id.to_owned();
    };
    let none = Vec::new();
    let pieces = line["pieces"].as_array().unwrap_or(&none);
    let effect = &row["detail"]["effect"];
    let words: Vec<String> = pieces.iter().map(|piece| words(piece, effect, seats)).collect();
    // La source de l'effet suit les désignations du fait.
    let source = words.get(action.designates().len()).map_or("un effet", String::as_str);
    let first = words.first().map_or("", String::as_str);
    let second = words.get(1).map_or("", String::as_str);

    match action.kind() {
        ActionKind::GoFirst => "Joue premier".to_owned(),
        ActionKind::GoSecond => "Joue second".to_owned(),
        ActionKind::KeepHand => "Garde sa main".to_owned(),
        ActionKind::UseMulligan => format!("Mulligan : {} cartes rendues", line["hand"]),
        ActionKind::RollGig => format!("Roll in : lance le {first}"),
        ActionKind::SellForTurn => format!("Vend {first} (Sell for Turn) · +1 €$"),
        ActionKind::CallLegend => format!("Call a Legend : {first}"),
        ActionKind::ReactCallLegend => format!("Call a Legend en réaction : {first}"),
        ActionKind::PlayUnit | ActionKind::PlayProgram => format!("Joue {first}"),
        ActionKind::PlayLegend => format!("Joue {first} au field"),
        ActionKind::PlayGear => format!("Équipe {first} sur {second}"),
        ActionKind::Attack => format!("{first} attaque {second}"),
        ActionKind::PassTurn => "Passe le tour".to_owned(),
        ActionKind::Activate => format!("Active {first} ({second})"),
        ActionKind::ReactActivate => format!("Active {first} en réaction ({second})"),
        ActionKind::GoSolo => format!("Go Solo : {first}"),
        ActionKind::EndReactStep => "Clôt le React Step".to_owned(),
        ActionKind::Block => format!("Bloque avec {first}"),
        ActionKind::ReactPlayProgram => format!("Joue {first} en réaction"),
        ActionKind::StealGig => format!("Vole le {first}"),
        ActionKind::ApplyEffect => format!("Applique l'effet de {source}"),
        ActionKind::DeclineEffect => format!("N'applique pas l'effet de {source}"),
        ActionKind::ChooseTargets => {
            let chosen = &words[..action.designates().len()];
            format!("{source} : choisit {}", chosen.join(", "))
        }
        ActionKind::ChooseNoTarget => format!("{source} : ne choisit aucune cible"),
        ActionKind::ChooseOption | ActionKind::ChooseNumber => format!("{source} : choisit {first}"),
        ActionKind::ResolveEffect => format!("Résout l'effet en attente de {first}"),
        ActionKind::ApplyReplacement => format!("Applique le remplacement de {first}"),
    }
}

/// `CyberpunkJournalSight::words()`, lu d'une pièce ; `effect` est la demande que la ligne stockée porte.
fn words(piece: &Value, effect: &Value, seats: &[String; 2]) -> String {
    let id = piece["id"].as_str().unwrap_or_default();
    let of_seat = || {
        let seat = piece["seat"].as_u64().unwrap_or_default() as usize;
        format!("de {}", seats[seat])
    };
    let hidden = || {
        let zone = match piece["zone"].as_str().unwrap_or_default() {
            "hand" => "de la main",
            "deck" => "du deck",
            "field" => "du field",
            "legends" => "des Legends",
            "eddies" => "des Eddies",
            "trash" => "du trash",
            "removed" => "des cartes retirées",
            other => other,
        };
        format!("arte cachée {zone} {}", of_seat())
    };
    let is = |letter| designation::index_of(letter, id);
    let concealed = piece["hidden"] == true;
    if let Some(shape) = piece["die"]["shape"].as_str() {
        return match piece["die"]["value"].as_i64() {
            Some(value) => format!("{shape} ({value}) {}", of_seat()),
            None => shape.to_owned(),
        };
    }
    if designation::gig_area_of(id).is_some() {
        return format!("le Gig area {}", of_seat());
    }
    if let Some(number) = is("n") {
        return match number {
            1.. => format!("+{number}"),
            0 => "0".to_owned(),
            _ => format!("\u{2212}{}", number.unsigned_abs()),
        };
    }
    if let Some(option) = is("o") {
        let printed = if concealed { None } else { option_text(effect, option) };
        return printed.unwrap_or_else(|| format!("Option {}", option + 1));
    }
    if let Some(line) = is("l") {
        let printed = || line_text(piece["card"].as_str()?, line);
        return if concealed {
            "Capacité d'une carte cachée".to_owned()
        } else {
            printed().unwrap_or_else(|| id.to_owned())
        };
    }
    if is("e").or_else(|| is("r")).is_some() && concealed {
        return format!("C{}", hidden());
    }
    if concealed {
        return format!("une c{}", hidden());
    }
    if let Some(card) = piece["card"].as_str() {
        return name(card).unwrap_or_else(|| card.to_owned());
    }

    match id {
        "unit" => "Unit",
        "program" => "Program",
        "gear" => "Gear",
        "legend" => "Legend",
        other => other,
    }
    .to_owned()
}

fn name(slug: &str) -> Option<String> {
    CardBook::shared()?.card_of(slug).map(|card| card.printed.name.clone())
}

fn line_text(slug: &str, index: i64) -> Option<String> {
    let lines = ability::lines(CardBook::shared()?, slug).ok()?;

    lines
        .iter()
        .find(|line| line.index == index)
        .map(|line| line.text.clone())
}

/// `CyberpunkOptionTexts` : l'option du nœud que la demande a nommé (`detail.effect`, ses clefs `card`, `line`, `at`).
fn option_text(effect: &Value, index: i64) -> Option<String> {
    let (card, line, at) = (
        effect["card"].as_str()?,
        effect["line"].as_i64()?,
        effect["at"].as_str()?,
    );
    let lines = ability::lines(CardBook::shared()?, card).ok()?;
    let ability = lines.iter().find(|one| one.index == line)?.ability.as_ref()?;
    let options = paths::node_options(paths::at(ability, at)?);

    options
        .get(usize::try_from(index).ok()?)
        .map(|option| option.text.clone())
}
