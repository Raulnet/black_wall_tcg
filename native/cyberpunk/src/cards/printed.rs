//! Ce que le moteur lit d'une carte imprimée (fiche 1.4) — le port de `Game/Card/` : `PrintedCard` (le nom affiché, la
//! RAM), `CorpusCharacteristics` (le type, le coût, le Sell Tag, la Power, les tags, et ce qu'il refuse) et
//! `AbilityCharacteristics` (ce que le TEXTE imprime, lu du CardAst : un texte d'effet, {CALL}, {PLAY}, les
//! déclencheurs d'une attaque). Porté du moteur PHP retiré : chaque règle ci-dessous recopie la sienne, refus compris.

use serde::Deserialize;
use serde_json::{Value, json};

use super::Card;
use super::ast::{CardAst, CardType, EventNode, Quantifier, Ref, Trigger, TriggerKeyword, Verb};

/// La couleur imprimée d'une carte (3.20.1), comme le corpus l'écrit — `Deck\CyberpunkColor` du PHP.
#[derive(Debug, Clone, Copy, PartialEq, Eq, Deserialize)]
pub enum CardColor {
    Red,
    Green,
    Blue,
    Yellow,
}

impl CardColor {
    fn as_str(self) -> &'static str {
        match self {
            CardColor::Red => "Red",
            CardColor::Green => "Green",
            CardColor::Blue => "Blue",
            CardColor::Yellow => "Yellow",
        }
    }
}

/// Les champs d'une carte du corpus suivi (`Cards/cards.json`) que le moteur lit, tels que le corpus les écrit — ceux
/// de la carte, jamais d'une impression (ADR 0563).
#[derive(Debug, Clone, Deserialize)]
#[serde(deny_unknown_fields)]
pub struct PrintedFields {
    pub slug: String,
    pub name: String,
    pub subname: Option<String>,
    pub card_type: CardType,
    pub color: Option<CardColor>,
    pub ram: Option<i64>,
    pub cost: Option<i64>,
    pub power: Option<i64>,
    pub is_eddiable: Option<bool>,
    pub classifications: Vec<String>,
}

impl PrintedFields {
    /// `PrintedCard::$subtitle` : une chaîne vide n'est pas un sous-titre.
    pub fn subtitle(&self) -> Option<&str> {
        self.subname.as_deref().filter(|subtitle| !subtitle.is_empty())
    }

    /// `Name: Subtitle`, ou `Name` — la ligne d'une liste de deck (`PrintedCard::displayName()`).
    pub fn display_name(&self) -> String {
        match self.subtitle() {
            Some(subtitle) => format!("{}: {subtitle}", self.name),
            None => self.name.clone(),
        }
    }

    /// 3.20.1 : une couleur et un nombre, `None` quand la carte n'imprime pas l'un des deux.
    pub fn ram(&self) -> Option<(CardColor, i64)> {
        Some((self.color?, self.ram?))
    }
}

/// Un déclencheur imprimé qu'une attaque atteint — `Game\Card\Trigger` du PHP, dans l'ordre de ses cas.
#[derive(Debug, Clone, Copy, PartialEq, Eq, PartialOrd, Ord)]
pub enum AttackTrigger {
    Attack,
    Defeated,
    FightWon,
    FightLost,
    Steals,
    StealsAGig,
}

impl AttackTrigger {
    fn as_str(self) -> &'static str {
        match self {
            AttackTrigger::Attack => "attack",
            AttackTrigger::Defeated => "defeated",
            AttackTrigger::FightWon => "fight_won",
            AttackTrigger::FightLost => "fight_lost",
            AttackTrigger::Steals => "steals",
            AttackTrigger::StealsAGig => "steals_a_gig",
        }
    }

    /// `Trigger::of()` : un mot-clef `attack` ou `defeated`, ou un déclencheur en clair dont la carte fait elle-même
    /// l'événement (`actor.ref: this`) — gagner ou perdre un combat, voler (« a Gig » une fois par Gig).
    fn of(trigger: &Trigger) -> Option<AttackTrigger> {
        let text = match trigger {
            Trigger::Keyword(keyword) => {
                return match keyword.keyword {
                    TriggerKeyword::Attack => Some(AttackTrigger::Attack),
                    TriggerKeyword::Defeated => Some(AttackTrigger::Defeated),
                    _ => None,
                };
            }
            Trigger::Text(text) => text,
            Trigger::Unparsed(_) => return None,
        };
        let Some(EventNode::Event(event)) = &text.event else {
            return None;
        };
        if event.actor.as_ref().and_then(|actor| actor.reference) != Some(Ref::This) {
            return None;
        }
        let a_gig = event.target.as_ref().and_then(|target| target.quantifier) == Some(Quantifier::A);
        match event.verbs.as_slice() {
            [Verb::WinFight] => Some(AttackTrigger::FightWon),
            [Verb::LoseFight] => Some(AttackTrigger::FightLost),
            [Verb::Steal] if a_gig => Some(AttackTrigger::StealsAGig),
            [Verb::Steal] => Some(AttackTrigger::Steals),
            _ => None,
        }
    }
}

/// Ce qu'un tour lit d'une carte — `Game\Card\Characteristics` du PHP.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct Characteristics {
    pub card_type: CardType,
    pub cost: Option<i64>,
    pub sell_tag: bool,
    pub power: Option<i64>,
    pub effect_text: bool,
    pub call: bool,
    pub play: bool,
    pub triggers: Vec<AttackTrigger>,
    pub tags: Vec<String>,
    pub name: String,
    pub color: Option<String>,
}

/// `CorpusCharacteristics::describe()` : la raison d'un refus, ou `None` quand la carte se décrit.
fn refusal(printed: &PrintedFields) -> Option<String> {
    let card_type = printed.card_type;
    if printed.cost.is_none() && card_type != CardType::Legend {
        return Some("only a Legend has a null cost (3.11.2)".to_owned());
    }
    if printed.power.is_none() && matches!(card_type, CardType::Unit | CardType::Gear) {
        return Some(format!("a {card_type:?} prints a power (3.17.2, 3.17.3.2)"));
    }
    if printed.cost.is_some_and(|cost| cost < 0) || printed.power.is_some_and(|power| power < 0) {
        return Some("a printed cost or power is not negative".to_owned());
    }
    None
}

/// `AbilityCharacteristics::characteristics()` : les champs du corpus et ce que le CardAst dit du texte ; le message
/// exact que le PHP lève pour une carte qu'il ne sait pas décrire. Calculé une fois par carte, au chargement du livre :
/// une règle lit [`Card::characteristics`].
pub(super) fn characteristics(printed: &PrintedFields, ast: &CardAst) -> Result<Characteristics, String> {
    if let Some(reason) = refusal(printed) {
        return Err(format!(
            "The corpus cannot describe the card {}: {reason}.",
            printed.slug
        ));
    }
    let triggers: Vec<&Trigger> = ast
        .lines
        .iter()
        .filter_map(|line| line.ability.as_ref())
        .flat_map(|ability| &ability.triggers)
        .collect();
    let on = |wanted: TriggerKeyword| {
        triggers
            .iter()
            .any(|trigger| matches!(trigger, Trigger::Keyword(keyword) if keyword.keyword == wanted))
    };
    let mut attack: Vec<AttackTrigger> = triggers
        .iter()
        .filter_map(|trigger| AttackTrigger::of(trigger))
        .collect();
    attack.sort();
    attack.dedup();

    Ok(Characteristics {
        card_type: printed.card_type,
        cost: printed.cost,
        sell_tag: printed.is_eddiable == Some(true),
        power: printed.power,
        effect_text: ast.lines.iter().any(|line| line.genre.is_ability()),
        call: on(TriggerKeyword::Call),
        play: on(TriggerKeyword::Play),
        triggers: attack,
        tags: printed.classifications.clone(),
        name: printed.name.clone(),
        color: printed.color.map(|color| color.as_str().to_lowercase()),
    })
}

/// Ce que le moteur lit d'une carte, sous la forme du vecteur PHP (`cards-vector.json`) : la comparaison se fait sur
/// des valeurs JSON, clef par clef.
pub fn vector_entry(card: &Card) -> Value {
    let printed = &card.printed;
    let mut entry = json!({
        "slug": printed.slug,
        "displayName": printed.display_name(),
        "isLegend": printed.card_type == CardType::Legend,
        "ram": printed.ram().map(|(color, amount)| json!({"color": color.as_str(), "amount": amount})),
    });
    match card.characteristics() {
        Ok(read) => {
            entry["characteristics"] = json!({
                "type": format!("{:?}", read.card_type),
                "cost": read.cost,
                "sellTag": read.sell_tag,
                "power": read.power,
                "effectText": read.effect_text,
                "call": read.call,
                "play": read.play,
                "triggers": read.triggers.iter().map(|trigger| trigger.as_str()).collect::<Vec<_>>(),
                "tags": read.tags,
                "name": read.name,
                "color": read.color,
            });
        }
        Err(message) => entry["refused"] = Value::from(message),
    }
    entry
}
