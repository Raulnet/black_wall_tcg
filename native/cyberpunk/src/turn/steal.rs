//! `Turn\Steal` et `Turn\AttackAnswers::steal()` (fiche 3.15) : l'ouverture du Steal Step, le choix des Gigs et leur
//! déplacement ensemble. Le PHP fait foi, y compris lorsque `StealRules` offre un dé que `AttackReading::stealable()`
//! ne compte pas : les restrictions limitent le nombre à choisir, pas les candidats de l'offre.
//!
//! Le chemin servi reproduit l'état, `revealed` et la demande suivante à l'octet. Ce que les fiches ultérieures portent
//! reste nommé : lecteurs persistants de power (3.25), remplacements nouveaux (3.26), formes de restrictions non lues
//! (3.27) — les déclencheurs et marques d'événements sont servis depuis la fiche 3.29. Un remplacement DÉJÀ décidé est
//! en revanche appliqué : `false`
//! laisse le dé partir, `true` l'écrit dans `revealed.prevented` et le laisse à sa place.

use std::collections::{BTreeMap, BTreeSet};
use std::sync::LazyLock;

use serde_json::Value;

use crate::cards::TRACKED;
use crate::cards::ast::{CardType, Verb};
use crate::effect::event::occurrence::{EventDie, Occurrence};
use crate::effect::event::seen::Seen;
use crate::fact::Fact;
use crate::referee::{ImposedStep, NotPorted, PreventedDie, Revealed, StepTaken, StolenDie, Unserved};
use crate::request::designation;
use crate::state::{
    Attack, CardInstance, DieIdentity, DieShape, GameState, GigDie, PendingRequest, ReplacedVerb, RequestKind, Zones,
};
use crate::turn::skipped::SkippedEffect;

use super::heard::FIGHT_PERSISTENT_READERS;
use super::play_rules::{book, characteristics};
use super::triggering::Triggering;
use super::{TurnStep, active, index, not_ported, overtime, power};

/// Les lignes du corpus qui parlent de `steal`, et les familles reconnues sans exécuter les effets.
struct Printed {
    lines: BTreeMap<String, Vec<Value>>,
    persistent_restrictions: BTreeSet<String>,
    replacements: BTreeSet<String>,
}

static PRINTED: LazyLock<Printed> = LazyLock::new(|| printed(TRACKED));

/// Le compte lu par `AttackReading::toSteal()` et la power montrée par `open_steal_step`.
#[derive(Debug, Clone, Copy)]
struct Reading {
    power: i64,
    steals: i64,
    to_choose: i64,
}

/// `Steal::next()` : tant que aucun dé n'est choisi et qu'il en reste à choisir, ouvrir la demande ; ensuite déplacer.
pub(crate) fn step(state: &GameState) -> Result<StepTaken, Unserved> {
    let Some(attack) = state.attack.clone() else {
        return Err(not_ported("le pas `steal` sans attaque en cours (le PHP lève)"));
    };
    if attack.target.is_some() {
        return Err(not_ported(
            "le pas `steal` contre une Unit : c'est le pas `fight` (fiche 3.14)",
        ));
    }
    let reading = reading(state, &attack)?;
    if attack.chosen.is_empty() && reading.to_choose > 0 {
        return Ok(open(state, reading));
    }

    move_chosen(state, &attack)
}

/// `Steal::open()` : la demande `steal` au joueur actif. `steals` est la formule brute ⌊P / 10⌋ + 1 ; seuls
/// `toChoose` tient compte des Gigs volables et de « steals 1 fewer Gig ».
fn open(state: &GameState, reading: Reading) -> StepTaken {
    let seat = active(state);
    let mut after = state.clone();
    after.request = Some(PendingRequest {
        seat,
        kind: RequestKind::Steal,
    });

    StepTaken {
        step: ImposedStep::Turn(TurnStep::OpenStealStep),
        seat: Some(seat),
        state: after,
        revealed: Revealed::OpenSteal {
            power: reading.power,
            steals: reading.steals,
            to_choose: reading.to_choose,
        },
        draws: Vec::new(),
        skipped: Vec::new(),
    }
}

/// `AttackAnswers::steal()` : ajouter le dé à `attack.chosen`, ne déplacer aucun dé, et laisser la demande ouverte
/// tant que `toSteal($chosenState) - count($chosen) - 1` est positif.
pub(crate) fn choose(state: &GameState, fact: &Fact) -> Result<GameState, NotPorted> {
    let Some(attack) = state.attack.clone() else {
        return Err(NotPorted::new(
            "un choix de Gig sans attaque en cours (`AttackReading::of()` lève en PHP)".to_owned(),
        ));
    };
    let Some(identity) = fact.designates().first().and_then(|one| designation::die_of(one)) else {
        return Err(NotPorted::new("un `steal_gig` qui ne désigne aucun dé".to_owned()));
    };
    let previous = attack.chosen.len() as i64;
    let mut chosen = attack.clone();
    chosen.chosen.push(identity);
    let mut after = state.clone();
    after.attack = Some(chosen.clone());
    let left = reading(&after, &chosen)?.to_choose - previous - 1;
    after.request = (left > 0).then_some(PendingRequest {
        seat: fact.seat(),
        kind: RequestKind::Steal,
    });

    Ok(after)
}

/// `AttackReading::toSteal()` et la power relue pour `open_steal_step`.
fn reading(state: &GameState, attack: &Attack) -> Result<Reading, NotPorted> {
    persistent_power_readers(state, &attack.attacker)?;
    let power = power::of(state, &attack.attacker)?;
    let steals = steals(power);
    let stealable = stealable(state, attack)?;
    let fewer = steals_fewer(state, &attack.attacker)?;
    let to_choose = (steals - fewer).max(0).min(stealable as i64);

    Ok(Reading {
        power,
        steals,
        to_choose,
    })
}

/// `AttackReading::steals()` : zéro à power 0, sinon ⌊P / 10⌋ + 1 (la power courante est déjà planchée à zéro).
fn steals(power: i64) -> i64 {
    if power == 0 { 0 } else { power / 10 + 1 }
}

/// `Steal::move()` : appliquer les remplacements déjà décidés, déplacer les dés choisis dans leur ordre à la fin de
/// la Gig area de l'attaquant, puis gagner en overtime ou entendre le vol et finir l'attaque.
fn move_chosen(state: &GameState, attack: &Attack) -> Result<StepTaken, Unserved> {
    let seat = active(state);
    let protected = protected(state, attack)?;
    let mut after = protected.state;
    let defending = index(1 - seat);
    let area = after.seats[defending].zones.gig.clone();
    let mut moved: Vec<GigDie> = Vec::new();
    for identity in &protected.chosen {
        let Some(die) = area.iter().find(|die| names(identity, die)) else {
            return Err(NotPorted::new(format!(
                "The {} of seat {} is not in the defending Gig area (11.5.1.4).",
                shape_str(identity.shape),
                identity.owner
            ))
            .into());
        };
        moved.push(die.clone());
    }
    after.seats[defending].zones.gig = area
        .iter()
        .filter(|die| !protected.chosen.iter().any(|identity| names(identity, die)))
        .cloned()
        .collect();
    after.seats[index(seat)].zones.gig.extend(moved.iter().cloned());

    let stolen = moved
        .iter()
        .map(|die| StolenDie {
            die: designation::die(&DieIdentity {
                owner: die.owner,
                shape: die.shape,
            }),
            owner: die.owner,
            value: die.value,
        })
        .collect();

    // `OvertimeWin::winner($after)` puis `checked($after->withAttack(null))` ([`overtime`], fiche 3.16) : la victoire
    // est instantanée et le vol n'est pas entendu. Sinon `Steal::heard()` ENTEND le vol sur l'état après le
    // déplacement, avant la fin de l'attaque (fiche 3.29).
    let mut skipped: Vec<SkippedEffect> = Vec::new();
    if overtime::winner(&after).is_some() {
        after.attack = None;
        after = overtime::checked(after);
    } else {
        let (heard, heard_skipped) = steal_heard(&after, &attack.attacker, &moved, seat)?;
        after = heard;
        skipped = heard_skipped;
    }

    Ok(StepTaken {
        step: ImposedStep::Turn(TurnStep::Steal),
        seat: Some(seat),
        state: after,
        revealed: Revealed::Steal {
            stolen,
            prevented: protected.prevented,
        },
        draws: Vec::new(),
        skipped,
    })
}

/// Le résultat de `Steal::protected()` sur le chemin où aucun nouveau remplacement ne doit être ouvert.
struct Protected {
    state: GameState,
    chosen: Vec<DieIdentity>,
    prevented: Vec<PreventedDie>,
}

/// Les marques déjà décidées sont appliquées et effacées ; une marque encore ouverte ou un remplacement nouveau rend
/// « non porté » (3.26). Les actions sont traitées dans l'ordre choisi, avant que le moindre dé ne bouge.
fn protected(state: &GameState, attack: &Attack) -> Result<Protected, NotPorted> {
    if attack.chosen.is_empty() {
        return Ok(Protected {
            state: state.clone(),
            chosen: Vec::new(),
            prevented: Vec::new(),
        });
    }
    let mut after = state.clone();
    let mut chosen = Vec::new();
    let mut prevented = Vec::new();
    for identity in &attack.chosen {
        let own: Vec<_> = state
            .effects
            .replaced
            .iter()
            .filter(|mark| mark_about(mark, identity))
            .collect();
        if own.iter().any(|mark| mark.applied.is_none()) {
            return Err(NotPorted::new(format!(
                "le remplacement en attente du vol de `{}` (`Replacements::pass()` et `open()`, fiche 3.26)",
                designation::die(identity)
            )));
        }
        if own.iter().any(|mark| mark.applied == Some(true)) {
            prevented.push(PreventedDie {
                owner: identity.owner,
                shape: shape_str(identity.shape).to_owned(),
            });
            continue;
        }
        // `Replacements::pass()` appelle `met()` quand aucun remplacement n'est appliqué ou en attente, y compris
        // après un refus : une marque `false` ne masque pas une autre ligne qui rencontre le même vol.
        replacement_met(state, identity, &attack.attacker)?;
        chosen.push(identity.clone());
    }
    // `Replacements::cleared($pass->state, $actions)` porte sur les actions INITIALES, y compris celles empêchées.
    after
        .effects
        .replaced
        .retain(|mark| !attack.chosen.iter().any(|identity| mark_about(mark, identity)));

    Ok(Protected {
        state: after,
        chosen,
        prevented,
    })
}

/// Une marque de remplacement nomme-t-elle le vol de CE dé (`Action::names()` : verbe, cartes et dés, pas la source) ?
pub(crate) fn mark_about(mark: &crate::state::ReplacedMark, identity: &DieIdentity) -> bool {
    mark.verb == ReplacedVerb::Steal
        && mark.cards.is_empty()
        && mark.dice.len() == 1
        && mark.dice[0].owner == identity.owner
        && mark.dice[0].shape == identity.shape
}

/// `Replacements::met()` pour un vol : une ligne `replacement` active dont l'événement « would steal » rencontre
/// l'attaquant. Le corpus ne l'imprime aujourd'hui que par Alt Cunningham ; toute autre forme active est nommée.
pub(crate) fn replacement_met(state: &GameState, identity: &DieIdentity, attacker: &str) -> Result<(), NotPorted> {
    for seat in &state.seats {
        for area in [&seat.zones.field, &seat.zones.legends] {
            for card in area {
                if !PRINTED.replacements.contains(&card.card) {
                    continue;
                }
                let Some(lines) = PRINTED.lines.get(&card.card) else {
                    continue;
                };
                for line in lines.iter().filter(|line| line["genre"] == "replacement") {
                    let Some(event) = replacement_event(line) else {
                        continue;
                    };
                    if !mentions(event, &["steal"]) {
                        continue;
                    }
                    let printed = characteristics(&card.card)?;
                    // `Replacements::holder()` : face visible, et pour un Gear son porteur face visible dans la zone.
                    let holder = if !card.face_up {
                        None
                    } else if printed.card_type == CardType::Gear {
                        area.iter()
                            .find(|one| one.id == card.equipped_to.clone().unwrap_or_default() && one.face_up)
                            .map(|one| Some(one.id.clone()))
                    } else {
                        Some(None)
                    };
                    let Some(holder) = holder else {
                        continue;
                    };
                    let inherited = line["bearer"]["by"] == "equipped_card";
                    if holder.is_some() != inherited {
                        continue;
                    }
                    if !replacement_matches(state, event, seat.seat, attacker)? {
                        continue;
                    }
                    let line_index = line["index"].as_i64().unwrap_or_default();
                    let marked = state
                        .effects
                        .replaced
                        .iter()
                        .any(|mark| mark.card == card.id && mark.line == line_index && mark_about(mark, identity));
                    if marked {
                        continue;
                    }
                    return Err(NotPorted::new(format!(
                        "le remplacement de `{}` qui rencontrerait le vol de `{}` (`Replacements::met()`, fiche 3.26)",
                        card.card,
                        designation::die(identity)
                    )));
                }
            }
        }
    }

    Ok(())
}

/// `ReplacementForms::meets()` pour `steal` : l'acteur est une Unit du côté nommé par la ligne.
fn replacement_matches(state: &GameState, event: &Value, controller: i64, attacker: &str) -> Result<bool, NotPorted> {
    let actor = &event["actor"];
    let target = &event["target"];
    let valid_actor = actor["types"]
        .as_array()
        .is_some_and(|types| types.len() == 1 && types[0] == "unit")
        && actor["quantifier"] == "a"
        && matches!(actor["allegiance"].as_str(), Some("friendly" | "rival"));
    let valid_target = target["types"]
        .as_array()
        .is_some_and(|types| types.len() == 1 && types[0] == "gig")
        && target.get("ref").is_none()
        && target.get("allegiance").is_none();
    if !valid_actor || !valid_target {
        return Err(NotPorted::new(format!(
            "la forme du remplacement `steal` de `{}` (`ReplacementForms::eventUnread()`, fiche 3.26)",
            event["text"].as_str().unwrap_or("?")
        )));
    }
    let Some((piece, zone, _)) = locate(state, attacker) else {
        return Ok(false);
    };
    let printed = characteristics(&piece.card)?;
    if !is_unit_in(printed.card_type, zone) {
        return Ok(false);
    }
    let attacker_seat = controller_of(state, attacker);
    let side = match (actor["allegiance"].as_str(), attacker_seat) {
        (_, None) => false,
        (Some("friendly"), Some(seat)) => seat == controller,
        (Some("rival"), Some(seat)) => seat != controller,
        _ => false,
    };

    Ok(side)
}

/// L'événement « would » d'une ligne de remplacement, à sa trigger unique ou à la condition de sa première instruction.
fn replacement_event(line: &Value) -> Option<&Value> {
    let ability = &line["ability"];
    let triggers = ability["triggers"].as_array()?;
    if let Some(trigger) = triggers.first() {
        let event = &trigger["event"];
        return (triggers.len() == 1 && trigger["timing"] == "when" && event["would"] == true).then_some(event);
    }
    let condition = &ability["effects"][0]["condition"];
    (condition["test"] == "event" && condition["event"]["would"] == true).then_some(&condition["event"])
}

/// `CurrentPower::of()` lit aussi les lignes persistantes. Celles qui peuvent modifier l'attaquant au Steal Step sont
/// reconnues sans être exécutées (3.25) ; « while fighting a Legend » ne s'applique pas hors du Fight Step.
fn persistent_power_readers(state: &GameState, attacker: &str) -> Result<(), NotPorted> {
    let readers = &*FIGHT_PERSISTENT_READERS;
    for seat in &state.seats {
        for area in [&seat.zones.field, &seat.zones.legends] {
            for card in area {
                if card.face_up && readers.power_class.contains(&card.card) {
                    return Err(NotPorted::new(format!(
                        "la ligne persistante de power de `{}`, une classe qui pourrait couvrir l'attaquant (`PersistentPower::modifiers()`, fiche 3.25)",
                        card.card
                    )));
                }
                if card.id != attacker || !card.face_up {
                    continue;
                }
                if readers.power_self.during_your_turn.contains(&card.card) && seat.seat == active(state) {
                    return Err(NotPorted::new(format!(
                        "la ligne persistante de power de `{}` pendant son tour (`PersistentPower::modifiers()`, fiche 3.25)",
                        card.card
                    )));
                }
                if readers.power_self.other.contains(&card.card) {
                    return Err(NotPorted::new(format!(
                        "la ligne persistante de power de `{}` (`PersistentPower::modifiers()`, fiche 3.25)",
                        card.card
                    )));
                }
            }
        }
    }

    Ok(())
}

/// `AttackReading::stealable()` : le compte que `Restrictions::barsSteal()` laisserait. Le lecteur des restrictions est
/// la fiche 3.27 : une ligne persistante ou un effet à durée `steal` / `cannot` qui pourrait couvrir l'attaquant rend
/// « non porté », au lieu d'approximer sa classe ou son filtre de valeur.
fn stealable(state: &GameState, attack: &Attack) -> Result<usize, NotPorted> {
    for one in &state.seats {
        for card in one.zones.field.iter().chain(&one.zones.legends) {
            if PRINTED.persistent_restrictions.contains(&card.card) {
                return Err(NotPorted::new(format!(
                    "la ligne persistante de `{}` qui restreint un vol (`Restrictions::barsSteal()`, fiche 3.27)",
                    card.card
                )));
            }
        }
    }
    for lasting in &state.effects.lasting {
        if lasting.amount.is_some()
            || lasting.at.starts_with("keywords.")
            || (!lasting.cards.is_empty() && !lasting.cards.contains(&attack.attacker))
        {
            continue;
        }
        let Some(lines) = PRINTED.lines.get(&lasting.source.card) else {
            continue;
        };
        let Some(line) = lines
            .iter()
            .find(|line| line["index"] == lasting.line && !line["ability"].is_null())
        else {
            continue;
        };
        let Some(node) = instruction_at(line, &lasting.at) else {
            continue;
        };
        let started = lasting.duration != crate::state::EffectDuration::NextTurn || state.turn > lasting.turn;
        if started && node["verb"] == "steal" && node["modality"] == "cannot" {
            return Err(NotPorted::new(format!(
                "la restriction de vol portée par `{}` (`Restrictions::barsSteal()` et `StealFilter`, fiche 3.27)",
                lasting.source.card
            )));
        }
    }

    Ok(state.seats[index(1 - active(state))].zones.gig.len())
}

/// `StealsFewer::of()` appartient aux lecteurs persistants de la fiche 3.25 : tant qu'elle n'est pas portée, un effet
/// `steal` avec `amount.fewer: true` qui nomme l'attaquant est nommé, sur l'ouverture comme sur chaque choix.
pub(crate) fn steals_fewer(state: &GameState, attacker: &str) -> Result<i64, NotPorted> {
    for lasting in &state.effects.lasting {
        if lasting.amount.is_some() || !lasting.cards.iter().any(|id| id == attacker) {
            continue;
        }
        let Some(lines) = PRINTED.lines.get(&lasting.source.card) else {
            continue;
        };
        for line in lines.iter().filter(|line| {
            line["index"] == lasting.line && !line["ability"].is_null() && !lasting.at.starts_with("keywords.")
        }) {
            let Some(node) = instruction_at(line, &lasting.at) else {
                continue;
            };
            if node["verb"] == "steal" && node["amount"]["fewer"] == true {
                return Err(NotPorted::new(format!(
                    "le nombre de Gigs réduit par `{}` (`StealsFewer::of()`, fiche 3.25)",
                    lasting.source.card
                )));
            }
        }
    }

    Ok(0)
}

/// `Paths::node()` pour les listes d'instructions : `effects.N`, une option ou un nœud imbriqué. `None` après la
/// dernière instruction, comme le PHP ; les segments sont lus dans le CardAst brut de la ligne.
fn instruction_at<'a>(line: &'a Value, at: &str) -> Option<&'a Value> {
    let segments: Vec<&str> = at.split('.').collect();
    if segments.len() < 2 || segments[segments.len() - 2] != "effects" {
        return None;
    }
    let index = segments[segments.len() - 1].parse::<usize>().ok()?;
    let mut current = &line["ability"];
    for segment in &segments[..segments.len() - 2] {
        current = if let Ok(index) = segment.parse::<usize>() {
            current.get(index)?
        } else {
            current.get(*segment)?
        };
    }
    current.get("effects")?.get(index)
}

/// `Steal::heard()` (E8/2.18, 11.5.1.7, 9.20.2) : les Gigs déplacés, le vol ENTENDU — l'attaquant acteur, chaque dé
/// avec sa valeur APRÈS et le siège qui le controlled AVANT (`1 - $active`, 11.5.1.6.2) — puis l'attaque finie.
/// Chaque ligne rencontrée devient en attente ou reste sautée et nommée ; la demande rouverte par
/// `AttackReading::ended()` reste fermée si un effet est en attente (`$heard->count > 0`, 9.23, 9.24, 10.11.1).
fn steal_heard(
    state: &GameState,
    attacker: &str,
    moved: &[GigDie],
    active: i64,
) -> Result<(GameState, Vec<SkippedEffect>), NotPorted> {
    // `[] === $moved` : rien à entendre, l'attaque finit (`AttackReading::ended($after)`).
    if moved.is_empty() {
        return Ok((ended(state, active), Vec::new()));
    }
    let book = book()?;
    let triggering = Triggering::new(book);
    // `$dice = array_map(fn ($die) => ['die' => new DieIdentity($die->owner, $die->shape), 'value' => $die->value,
    // 'seat' => 1 - $active], $moved)`.
    let dice: Vec<EventDie> = moved
        .iter()
        .map(|die| EventDie {
            die: DieIdentity {
                owner: die.owner,
                shape: die.shape,
            },
            value: die.value,
            seat: 1 - active,
        })
        .collect();
    // `$seen = $this->triggering?->seen($after, $attacker)` ; `$event = null === $seen ? null : new
    // Occurrence('steal', $active, $seen, null, $dice)` — l'attaquant ACTEUR, aucune cible.
    let Some(seen) = Seen::of(state, attacker)? else {
        // Le chemin « palier B » du PHP (`AttackReading::skipped()`) : corpus-mort, l'attaquant est au terrain.
        return Err(NotPorted::new(format!(
            "l'attaquant `{attacker}`, absent de l'état après le vol (`Seen::of()` le nulle — le PHP bascule
            alors sur la lecture sautée du palier B, non portée)"
        )));
    };
    let event = Occurrence {
        verb: Verb::Steal,
        seat: active,
        actor: Some(seen),
        target: None,
        dice,
        keyword: None,
    };
    let heard = triggering.heard(state, &event, None)?;
    // `$ended = AttackReading::ended($heard->state)` ; `$heard->count > 0 ? $ended->withRequest(null) : $ended`.
    let mut after = ended(&heard.state, active);
    if heard.count > 0 {
        after.request = None;
    }

    Ok((after, heard.skipped))
}

/// `AttackReading::ended()` : l'attaque finie, la demande `main_phase` du joueur du tour rouverte (9.21 → 9.24).
fn ended(state: &GameState, active: i64) -> GameState {
    let mut after = state.clone();
    after.attack = None;
    after.request = Some(PendingRequest {
        seat: active,
        kind: RequestKind::MainPhase,
    });
    after
}

/// La pièce, sa zone et le siège de sa zone dans tout l'état.
fn locate<'a>(state: &'a GameState, id: &str) -> Option<(&'a CardInstance, &'static str, i64)> {
    for seat in &state.seats {
        for (zone, area) in card_areas(&seat.zones) {
            if let Some(card) = area.iter().find(|card| card.id == id) {
                return Some((card, zone, seat.seat));
            }
        }
    }
    None
}

/// `GameState::controllerOf()` : field, Legends area ou Eddies area ; ailleurs, aucun contrôleur.
fn controller_of(state: &GameState, id: &str) -> Option<i64> {
    let (_, zone, seat) = locate(state, id)?;
    matches!(zone, "field" | "legends" | "eddies").then_some(seat)
}

/// Une Legend du field est aussi une Unit (4.2.1).
fn is_unit_in(card_type: CardType, zone: &str) -> bool {
    card_type == CardType::Unit || (card_type == CardType::Legend && zone == "field")
}

/// Les sept zones de cartes, dans l'ordre de `ZoneKind::cases()` une fois les zones de dés exclues.
fn card_areas(zones: &Zones) -> [(&'static str, &Vec<CardInstance>); 7] {
    [
        ("hand", &zones.hand),
        ("deck", &zones.deck),
        ("field", &zones.field),
        ("legends", &zones.legends),
        ("eddies", &zones.eddies),
        ("trash", &zones.trash),
        ("removed", &zones.removed),
    ]
}

/// `DieIdentity::names()` : même propriétaire et même forme.
fn names(identity: &DieIdentity, die: &GigDie) -> bool {
    identity.owner == die.owner && identity.shape == die.shape
}

/// La chaîne de `DieShape`, celle des désignations et du JSON.
pub(crate) fn shape_str(shape: DieShape) -> &'static str {
    match shape {
        DieShape::D4 => "d4",
        DieShape::D6 => "d6",
        DieShape::D8 => "d8",
        DieShape::D10 => "d10",
        DieShape::D12 => "d12",
        DieShape::D20 => "d20",
    }
}

/// Un verbe parmi ceux que porte un événement ou une instruction, quelque part dans la valeur.
fn mentions(value: &Value, verbs: &[&str]) -> bool {
    match value {
        Value::Object(map) => {
            map.get("verb")
                .and_then(Value::as_str)
                .is_some_and(|verb| verbs.contains(&verb))
                || map
                    .get("verbs")
                    .and_then(Value::as_array)
                    .into_iter()
                    .flatten()
                    .filter_map(Value::as_str)
                    .any(|verb| verbs.contains(&verb))
                || map.values().any(|inner| mentions(inner, verbs))
        }
        Value::Array(list) => list.iter().any(|inner| mentions(inner, verbs)),
        _ => false,
    }
}

/// Une instruction `verb` / `modality` quelque part dans la valeur.
fn mentions_instruction(value: &Value, verb: &str, modality: &str) -> bool {
    match value {
        Value::Object(map) => {
            (map.get("verb") == Some(&Value::from(verb)) && map.get("modality") == Some(&Value::from(modality)))
                || map.values().any(|inner| mentions_instruction(inner, verb, modality))
        }
        Value::Array(list) => list.iter().any(|inner| mentions_instruction(inner, verb, modality)),
        _ => false,
    }
}

/// Relève l'export suivi une fois, comme les lecteurs statiques des fiches précédentes.
fn printed(json: &str) -> Printed {
    let mut found = Printed {
        lines: BTreeMap::new(),
        persistent_restrictions: BTreeSet::new(),
        replacements: BTreeSet::new(),
    };
    let document: Value = serde_json::from_str(json).unwrap_or(Value::Null);
    for card in document["cards"].as_array().into_iter().flatten() {
        let (Some(slug), Some(lines)) = (card["printed"]["slug"].as_str(), card["ast"]["lines"].as_array()) else {
            continue;
        };
        let relevant: Vec<Value> = lines
            .iter()
            .filter(|line| mentions(line, &["steal"]))
            .cloned()
            .collect();
        if relevant.is_empty() {
            continue;
        }
        if relevant
            .iter()
            .any(|line| line["genre"] == "persistent" && mentions_instruction(line, "steal", "cannot"))
        {
            found.persistent_restrictions.insert(slug.to_owned());
        }
        if relevant.iter().any(|line| {
            line["genre"] == "replacement" && replacement_event(line).is_some_and(|event| mentions(event, &["steal"]))
        }) {
            found.replacements.insert(slug.to_owned());
        }
        found.lines.insert(slug.to_owned(), lines.clone());
    }

    found
}

#[cfg(test)]
mod tests {
    use super::{PRINTED, instruction_at};
    use serde_json::json;

    #[test]
    fn le_corpus_du_vol_est_releve_sans_ligne_persistante_de_restriction() {
        assert!(PRINTED.persistent_restrictions.is_empty());
        assert_eq!(
            PRINTED.replacements.iter().cloned().collect::<Vec<_>>(),
            ["alt-cunningham-mother-of-daemons".to_owned()]
        );
        for slug in [
            "6th-street-recruits",
            "chrome-fang",
            "delamain-cab",
            "evelyn-parker-beautiful-enigma",
            "gorilla-arms",
            "maelstrom-goons",
            "rogue-amendiares-preem-solo",
            "rogue-amendiares-queen-of-the-afterlife",
            "take-control",
            "v-roamer-of-the-badlands",
            "westbrook-netrunner",
            "wraith-marauders",
        ] {
            assert!(PRINTED.lines.contains_key(slug), "{slug}");
        }
    }

    #[test]
    fn les_places_imbriquees_se_lisent_dans_le_cardast() {
        let line = json!({"ability": {"effects": [{"options": [{"effects": [{"verb": "steal"}]}]}]}});
        assert_eq!(
            instruction_at(&line, "effects.0.options.0.effects.0").unwrap()["verb"],
            "steal"
        );
        assert!(instruction_at(&line, "effects.0.options.0.effects.1").is_none());
        assert!(instruction_at(&line, "keywords.0").is_none());
    }
}
