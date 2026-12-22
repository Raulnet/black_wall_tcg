//! `Request\Turn\BlockRules`, `Request\Turn\QuickRules` (sa branche `react_play_program`), `Request\Turn\GestureRules`
//! (`end_react_step`) et le jugement d'une réponse à la demande `react` (9.7), portés sans l'offre entière (fiche
//! 3.13), sur [le patron de la 3.5](super::pass_rules) ; `react_call_legend` est jugé par
//! [`super::call_rules`] (fiche 3.10, les deux genres d'appel ont les mêmes conditions, 11.14.2.1 et 11.14.2.2).
//!
//! **Juger sans calculer l'offre entière.** En PHP, `Offer::judge()` cherche l'identifiant dans l'offre COMPLÈTE de la
//! React Step (`TurnOffer` : `CallRules` en `react_call_legend`, `BlockRules`, `QuickRules`, `GestureRules` en
//! `end_react_step`), puis demande à la lecture des règles pourquoi une action absente est refusée. Ce port rend le
//! même verdict dans chaque cas où il ne dépend pas des autres actions :
//!
//! | La réponse | Verdict | Pourquoi l'offre entière n'y change rien |
//! |---|---|---|
//! | d'un autre siège que celui demandé | refus de la règle de la demande (9.7) | `judge()` le vérifie avant de lire l'offre |
//! | un identifiant illisible, ou d'une action d'une autre demande | refus de la règle de la demande (9.7) | aucune action de l'offre ne porte cet identifiant |
//! | `react_call_legend:…` | accepté, ou le refus de `CallRules` | [`call_rules`](super::call_rules) : « dans l'offre » équivaut à « pas de refus » |
//! | `end_react_step` nu | accepté | `GestureRules` ne refuse que l'arité |
//! | `end_react_step:…` (une désignation) | refus de 9.12, l'arité | l'offre n'a que `end_react_step` nu |
//! | `block:…` | accepté, ou le refus de `BlockRules` | [ci-dessous](self#bloquer) : « dans l'offre » équivaut à « pas de refus » |
//! | `react_play_program:…` | accepté, ou le refus de `QuickRules` | [ci-dessous](self#quick) : le zonage, le jugement de `PlayRules` et la ligne {Quick} décident seuls |
//! | `react_activate:…` | accepté, ou le refus de `QuickRules` (fiche 3.28) | [ci-dessous](self#quick) : le zonage, le jugement d'`activate` et la ligne {Quick} décident seuls |
//!
//! <a id="bloquer"></a>
//! **`block`** (9.9, 11.28) : une Unit prête du terrain du siège qui a {Blocker} NOW — imprimée, héritée d'un Gear
//! équipé (4.11.3), donnée par un effet à durée (`keywords.N` ou le champ `keyword` d'un nœud `effects.N`,
//! [`given`](super::attack_rules::given), comme {Adrenaline} à la 3.12), ou eue par une ligne persistante —, qui n'est
//! pas déjà la cible de l'attaque (11.28.3.1) et dont l'attaquant n'est pas « can't be blocked » NOW
//! (`Gestures::unblockable()`). Lag ne l'interdit pas (FAQ A2, A107). Ce port lit l'imprimé, l'hérité et le donné ;
//! une ligne persistante « … has {Blocker} » ou « … can't be blocked » en jeu que la condition tenue rendrait active
//! rend « non porté » (fiches 3.25, 3.27) : les cartes qui les impriment sont relevées une fois dans l'export suivi.
//!
//! <a id="quick"></a>
//! **`react_play_program`** (9.10.1, 11.30.1.1) : un Program de la main jugé comme `play_program`
//! ([`super::play_rules`], coût compris), dont une ligne `program_effect` est {Quick} et exécute le registre
//! (`EngineCoverage`). Les lignes {Quick} du corpus sont relevées une fois dans l'export suivi, le test du module
//! les tenant égales à l'export ; qu'elles soient `executed` est prouvé par le vecteur de la fiche, qui compare à
//! l'octet les offres que le PHP rend sur des états qui les portent, et par le harnais de parité. `react_activate`,
//! l'autre branche de `QuickRules`, est jugée par [`super::activate_rules`] depuis la fiche 3.28 : le zonage
//! ([`activatedFrom`](QuickRules)), le jugement d'`activate` et la ligne {Quick} décident seuls, et
//! [l'offre](self::offer) sert les candidats {Quick} que ce jugement accepte.

use std::collections::{BTreeMap, BTreeSet};
use std::sync::LazyLock;

use serde_json::Value;

use crate::cards::TRACKED;
use crate::cards::ast::CardType;
use crate::referee::NotPorted;
use crate::request::{ActionKind, ActionVerdict, LegalAction, Offer, PendingRequest, RequestKind};
use crate::state::{CardInstance, GameState, Readiness};

use super::index;
use super::play_rules::characteristics;

/// Ce que l'export des cartes dit de {Blocker}, de « can't be blocked » et des lignes {Quick}, relevé une fois.
struct Reactions {
    /// Les cartes qui impriment {Blocker} dans une de leurs lignes (`printsKeyword()` : la carte elle-même, où
    /// qu'elle soit), et celles dont une ligne héritée (`bearer.by: equipped_card`) l'imprime.
    blocker: BTreeSet<String>,
    blocker_inherited: BTreeSet<String>,
    /// Les cartes dont une ligne persistante imprime `have` avec le champ `keyword` : `Persistents::had()`, lu
    /// « non porté » quand une telle carte en jeu pourrait donner {Blocker} (aucune au corpus).
    had: BTreeMap<String, String>,
    /// Les cartes dont une ligne persistante imprime `block` / `cannot` : `Gestures::unblockable()`, lu « non porté »
    /// quand une telle carte en jeu pourrait couvrir l'attaquant. `only_self` : chaque instruction a la cible
    /// « this » ; `inherited` : une ligne héritée (`bearer.by: equipped_card`), qui couvre son porteur.
    unblockable: BTreeMap<String, Reach>,
    /// Les cartes dont une ligne `program_effect` est {Quick} (`QuickRules::quick()`), et celles dont une ligne
    /// `activated` l'est — les candidats `react_activate` de l'offre, jugés par
    /// [`super::activate_rules::quick_refusal`] (fiche 3.28). Pour chaque carte, les index des lignes relevées : le
    /// test du module les tient égaux au corpus, et le vecteur de la fiche compare les offres que le PHP rend sur
    /// des états qui les portent — une ligne {Quick} que le registre ne dirait plus `executed` s'y verrait aussitôt
    /// (le PHP ne l'offrirait plus).
    quick_programs: BTreeMap<String, Vec<i64>>,
    quick_activated: BTreeMap<String, Vec<i64>>,
}

/// Ce qu'une ligne « can't be blocked » couvre (`Gestures::unblockable()` compare à `self()`).
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
struct Reach {
    only_self: bool,
    inherited: bool,
}

static REACTIONS: LazyLock<Reactions> = LazyLock::new(|| reactions(TRACKED));

/// Le jugement d'une réponse à la demande `react` ouverte (`request`), pour l'action `action_id` du siège `seat` —
/// `Err` quand le verdict demande une règle que ce port n'a pas encore (le jugement d'`activate` d'une ligne
/// {Quick} — fiches 3.20, 3.25 — ; une ligne persistante lue fiche 3.25 ou 3.27).
pub(crate) fn judge(
    state: &GameState,
    request: &PendingRequest,
    seat: i64,
    action_id: &str,
) -> Result<ActionVerdict, NotPorted> {
    let kind = request.kind;
    if seat != request.seat {
        return Ok(ActionVerdict::refuse(
            kind.rule(),
            format!(
                "Seat {seat} is not asked: the `{}` request waits for seat {}.",
                kind.as_str(),
                request.seat
            ),
        ));
    }
    let action = match LegalAction::parse(action_id) {
        Some(action) if action.kind().request() == RequestKind::React => action,
        // Ni lisible, ni de cette demande : `judge()` tombe sur le refus de la règle de la demande.
        _ => {
            return Ok(ActionVerdict::refuse(
                kind.rule(),
                format!(
                    "\"{action_id}\" is not a legal action of the `{}` request.",
                    kind.as_str()
                ),
            ));
        }
    };
    match action.kind() {
        // Fiche 3.10 : `CallRules::refusal()` décide seul de `react_call_legend`, comme de `call_legend`.
        ActionKind::ReactCallLegend => Ok(match super::call_rules::refusal(state, seat, &action)? {
            Some(refused) => refused,
            None => ActionVerdict::accept(action),
        }),
        // `GestureRules::refusal()` : `Board::arity($action, 0)`.
        ActionKind::EndReactStep => {
            if action.designates().is_empty() {
                Ok(ActionVerdict::accept(action))
            } else {
                Ok(ActionVerdict::refuse(
                    action.kind().rule(),
                    format!(
                        "`{}` designates 0 piece(s), not {}.",
                        action.kind().as_str(),
                        action.designates().len()
                    ),
                ))
            }
        }
        ActionKind::Block => Ok(match block_refusal(state, seat, &action)? {
            Some(refused) => refused,
            None => ActionVerdict::accept(action),
        }),
        ActionKind::ReactPlayProgram => Ok(match quick_refusal(state, seat, &action)? {
            Some(refused) => refused,
            None => ActionVerdict::accept(action),
        }),
        // Fiche 3.28 : `QuickRules::refusal()` pour `react_activate` — le zonage, le jugement d'`activate`
        // ([`super::activate_rules`]) et la ligne {Quick} décident seuls. Rendu `null`, encore faut-il la forme
        // canonique de l'offre ([`super::activate_rules::canonical_line`]) : `Offer::judge()` n'accepte que par
        // égalité d'identifiant, et `l00` lu comme 0 tombe sur le refus générique de la demande.
        ActionKind::ReactActivate => Ok(match super::activate_rules::quick_refusal(state, seat, &action)? {
            Some(refused) => refused,
            None if super::activate_rules::canonical_line(state, seat, &action, super::play_rules::book()?)? => {
                ActionVerdict::accept(action)
            }
            None => ActionVerdict::refuse(
                kind.rule(),
                format!(
                    "\"{action_id}\" is not a legal action of the `{}` request.",
                    kind.as_str()
                ),
            ),
        }),
        // Les cinq genres de la demande sont ci-dessus (`ActionKind::request()`).
        _ => unreachable!("une action de la demande `react`"),
    }
}

/// `TurnOffer::offer()` pour `react` : les candidats que chaque règle laisse passer — les Legends du Legends area
/// (`react_call_legend`), les corps du terrain (`block`), les Programs {Quick} de la main (`react_play_program`),
/// les lignes {Quick} activées jugées ([`super::activate_rules::quick_refusal`], fiche 3.28), `end_react_step`
/// toujours —, triés par identifiant par [`Offer::new`]. `Err` quand une règle ne peut pas dire si un candidat est
/// dans l'offre : le jugement d'une ligne {Quick} activée qui demande une règle non portée (fiches 3.20, 3.25),
/// un coût qu'un effet changerait (fiche 3.25), une ligne persistante non lue (fiches 3.25, 3.27) — l'offre étant
/// comparée à l'octet, elle ne se sert pas incomplète.
pub(crate) fn offer(state: &GameState, request: &PendingRequest) -> Result<Offer, NotPorted> {
    let seat = request.seat;
    let owner = &state.seats[index(seat)];
    let mut legal: Vec<LegalAction> = Vec::new();
    // `CallRules::candidates()` : les corps du Legends area (`Board::bodies()`).
    for card in bodies(&owner.zones.legends) {
        // Une identité de l'état est une identité valide : `LegalAction::new` n'a rien à refuser.
        let action =
            LegalAction::new(ActionKind::ReactCallLegend, vec![card.id.clone()]).expect("une Legend désignée");
        if super::call_rules::refusal(state, seat, &action)?.is_none() {
            legal.push(action);
        }
    }
    // `BlockRules::candidates()` : les corps du terrain.
    for card in bodies(&owner.zones.field) {
        let action = LegalAction::new(ActionKind::Block, vec![card.id.clone()]).expect("une Unit désignée");
        if block_refusal(state, seat, &action)?.is_none() {
            legal.push(action);
        }
    }
    // `QuickRules::candidates()` : les candidats d'`ActivateRules` renommés en `react_activate`. Seule une ligne
    // {Quick} peut être offerte — le contrôle {Quick} de `QuickRules::refusal()` refuse toutes les autres — : le
    // relevé `quick_activated` dit quelles lignes le sont, et chaque candidat est jugé par
    // [`super::activate_rules::quick_refusal`], offert quand le jugement l'accepte. Un jugement qui demande une
    // règle non portée rend l'offre entière « non portée », elle étant comparée à l'octet.
    for card in owner.zones.field.iter().chain(&owner.zones.legends) {
        if !card.face_up {
            continue;
        }
        let Some(indices) = REACTIONS.quick_activated.get(&card.card) else {
            continue;
        };
        for index in indices {
            let action = LegalAction::new(
                ActionKind::ReactActivate,
                vec![card.id.clone(), crate::request::designation::line(*index)],
            )
            .expect("une ligne désignée");
            if super::activate_rules::quick_refusal(state, seat, &action)?.is_none() {
                legal.push(action);
            }
        }
    }
    for card in &owner.zones.hand {
        // `PlayRules::candidates()` lit le type de CHAQUE carte de la main (le PHP lève sur une carte inconnue).
        let printed = characteristics(&card.card)?;
        if printed.card_type != CardType::Program {
            continue;
        }
        let action =
            LegalAction::new(ActionKind::ReactPlayProgram, vec![card.id.clone()]).expect("un Program désigné");
        if quick_refusal(state, seat, &action)?.is_none() {
            legal.push(action);
        }
    }
    // `GestureRules::candidates()` : `end_react_step` nu, que l'arité ne refuse jamais.
    legal.push(LegalAction::bare(ActionKind::EndReactStep));

    Offer::new(request.clone(), legal, None)
        .map_err(|invalid| NotPorted::new(format!("l'offre de `react` ({invalid})")))
}

/// `BlockRules::refusal()`, ses refus dans l'ordre du PHP : l'arité, une Unit prête du terrain du siège (jamais un
/// Gear équipé, 9.9), {Blocker} NOW (11.28.1), un attaquant « can't be blocked » (10.22, FAQ A183), la cible déjà
/// nommée (11.28.3.1, FAQ A4, A277). `Err` quand {Blocker} ou l'interdiction pourraient venir d'une ligne
/// persistante que ce port ne lit pas (fiches 3.25, 3.27).
pub(super) fn block_refusal(
    state: &GameState,
    seat: i64,
    action: &LegalAction,
) -> Result<Option<ActionVerdict>, NotPorted> {
    let designates = action.designates();
    if designates.len() != 1 {
        // `Board::arity($action, 1)`.
        return Ok(Some(ActionVerdict::refuse(
            action.kind().rule(),
            format!(
                "`{}` designates 1 piece(s), not {}.",
                action.kind().as_str(),
                designates.len()
            ),
        )));
    }
    let id = &designates[0];
    let field = &state.seats[index(seat)].zones.field;
    let unit = field.iter().find(|card| card.id == *id);
    let Some(unit) = unit.filter(|unit| unit.equipped_to.is_none() && unit.state == Some(Readiness::Ready)) else {
        return Ok(Some(ActionVerdict::refuse(
            "9.9",
            format!("{id} is not a ready friendly Unit of the field."),
        )));
    };
    if !has_blocker(state, &unit.id)? {
        return Ok(Some(ActionVerdict::refuse(
            "11.28.1",
            format!("{id} has no {{Blocker}}."),
        )));
    }
    let attacker = state
        .attack
        .as_ref()
        .map(|attack| attack.attacker.as_str())
        .unwrap_or("");
    if unblockable(state, attacker)? {
        return Ok(Some(ActionVerdict::refuse(
            "10.22",
            format!("{attacker}, the attacking Unit, can't be blocked."),
        )));
    }
    if state.attack.as_ref().and_then(|attack| attack.target.as_deref()) == Some(id.as_str()) {
        return Ok(Some(ActionVerdict::refuse(
            "11.28.3.1",
            format!("{id} is already the target of the attack."),
        )));
    }

    Ok(None)
}

/// `Persistents::hasKeyword($state, $id, 'blocker')` : imprimée par la carte elle-même ou héritée d'un Gear qui lui
/// est équipé ([`prints_keyword`]), donnée par un effet à durée ([`given`](super::attack_rules::given)), ou eue par
/// une ligne persistante — lue « non porté » quand une carte relevée en jeu pourrait la donner (fiche 3.25).
/// L'ordre est celui du PHP, qui court-circuite (`printsKeyword() || given() || had()`, review 3.13) : une Unit qui
/// imprime {Blocker} répond `true` sans que `given()` ni `had()` soient lus.
fn has_blocker(state: &GameState, id: &str) -> Result<bool, NotPorted> {
    if prints_keyword(state, id) {
        return Ok(true);
    }
    let given = super::attack_rules::given(state, id)?;
    if given.iter().any(|keyword| keyword == "blocker") {
        return Ok(true);
    }
    // `had()` : une ligne persistante « … has {Blocker} » en jeu qui couvre la carte. Le relevé ne retient que les
    // lignes dont le champ `keyword` vaut `blocker` ; aucune carte du corpus n'en imprime (le test du module).
    let reactions = &*REACTIONS;
    for seat in &state.seats {
        for card in seat.zones.field.iter().chain(&seat.zones.legends) {
            if reactions
                .had
                .get(&card.card)
                .is_some_and(|keyword| keyword == "blocker")
            {
                return Err(NotPorted::new(format!(
                    "{id} pourrait avoir {{Blocker}} par `had()` de `{}` (`Persistents::had()`, fiche 3.25)",
                    card.card
                )));
            }
        }
    }

    Ok(false)
}

/// `Persistents::printsKeyword()` pour {Blocker} : la carte elle-même l'imprime dans une de ses lignes, ou un Gear
/// qui lui est équipé dans une ligne héritée (4.11.3) — où qu'ils soient, comme le PHP parcourt `allCards()`.
fn prints_keyword(state: &GameState, id: &str) -> bool {
    let reactions = &*REACTIONS;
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
            (card.id == id && reactions.blocker.contains(&card.card))
                || (card.equipped_to.as_deref() == Some(id) && reactions.blocker_inherited.contains(&card.card))
        })
    })
}

/// `Gestures::unblockable($state, $attacker)` : une ligne persistante ACTIVE `block` / `cannot` dont `self()` est
/// l'attaquant. Ce port ne lit ni les lignes ni leurs conditions : il rend « non porté » dès qu'une carte relevée en
/// jeu POURRAIT couvrir l'attaquant — la carte elle-même pour une cible « this », son porteur pour une ligne héritée,
/// n'importe qui pour une cible de classe (fiche 3.25, la condition ; 3.27, la ligne).
fn unblockable(state: &GameState, attacker: &str) -> Result<bool, NotPorted> {
    if attacker.is_empty() {
        return Ok(false); // `(string) $state->attack?->attacker` sans attaque : aucune carte ne porte ce nom.
    }
    for seat in &state.seats {
        for card in seat.zones.field.iter().chain(&seat.zones.legends) {
            let Some(reach) = REACTIONS.unblockable.get(&card.card) else {
                continue;
            };
            let covers = !reach.only_self
                || card.id == attacker
                || (reach.inherited && card.equipped_to.as_deref() == Some(attacker));
            if covers {
                return Err(NotPorted::new(format!(
                    "l'attaque de {attacker} quand `{}` imprime une ligne persistante `block` / `cannot` \
                     (`Gestures::unblockable()`, fiche 3.25 pour sa condition, 3.27 pour la ligne)",
                    card.card
                )));
            }
        }
    }

    Ok(false)
}

/// `QuickRules::refusal()` pour `react_play_program` : la carte est dans la main du siège (9.10.1), le jugement de
/// `PlayRules` pour `play_program` (le coût compris, [`super::play_rules`]), puis une ligne `program_effect` {Quick}
/// que le registre exécute (11.30.1). Les désignations de l'action interne sont LES MÊMES : un `react_play_program`
/// de deux pièces est refusé par l'arité de `play_program`, avec son message.
pub(super) fn quick_refusal(
    state: &GameState,
    seat: i64,
    action: &LegalAction,
) -> Result<Option<ActionVerdict>, NotPorted> {
    let card = action.designates().first().map(String::as_str).unwrap_or("");
    let zone = crate::invariants::zone_of(&state.seats[index(seat)], card);
    if zone != Some("hand") {
        return Ok(Some(ActionVerdict::refuse(
            "9.10.1",
            format!("{card} is not a card of the hand."),
        )));
    }
    // `new LegalAction(ActionKind::PlayProgram, $action->designates)` jugée par `PlayRules::refusal()`.
    let inner = LegalAction::new(ActionKind::PlayProgram, action.designates().to_vec())
        .expect("les désignations d'une action relue");
    if let Some(refused) = super::play_rules::refusal(state, seat, &inner)? {
        return Ok(Some(refused));
    }

    Ok((!quick_program(state, seat, card)?)
        .then(|| ActionVerdict::refuse("11.30.1", format!("{card} has no {{Quick}} line the engine executes."))))
}

/// `QuickRules::quick()` pour un Program : une de ses lignes `program_effect` est {Quick} et exécutée. Le relevé lit
/// l'export suivi (le test du module le tient égal à l'export) ; qu'une ligne {Quick} soit `executed` est prouvé par
/// le vecteur de la fiche et le harnais de parité, qui comparent les offres du PHP — le Rust ne recalcule pas le
/// verdict du registre.
fn quick_program(state: &GameState, seat: i64, id: &str) -> Result<bool, NotPorted> {
    let owner = &state.seats[index(seat)];
    let Some(card) = super::play_rules::all_cards(owner).find(|card| card.id == id) else {
        return Ok(false); // `QuickRules::card()` : nulle part, aucune ligne.
    };
    // Une carte absente de l'export suivi lève en PHP ; le jugement de `PlayRules` l'a déjà lue ici.
    characteristics(&card.card)?;

    Ok(REACTIONS.quick_programs.contains_key(&card.card))
}

/// `Board::bodies()` : les cartes de la zone qui ne sont pas un Gear équipé.
fn bodies(zone: &[CardInstance]) -> impl Iterator<Item = &CardInstance> {
    zone.iter().filter(|card| card.equipped_to.is_none())
}

/// Relève l'export suivi (voir [`Reactions`]).
fn reactions(json: &str) -> Reactions {
    let mut found = Reactions {
        blocker: BTreeSet::new(),
        blocker_inherited: BTreeSet::new(),
        had: BTreeMap::new(),
        unblockable: BTreeMap::new(),
        quick_programs: BTreeMap::new(),
        quick_activated: BTreeMap::new(),
    };
    let document: Value = serde_json::from_str(json).unwrap_or(Value::Null);
    for card in document["cards"].as_array().into_iter().flatten() {
        let Some(slug) = card["printed"]["slug"].as_str() else {
            continue;
        };
        for line in card["ast"]["lines"].as_array().into_iter().flatten() {
            let keywords = line["keywords"].as_array();
            if keywords.is_some_and(|keywords| keywords.iter().any(|keyword| keyword == "blocker")) {
                found.blocker.insert(slug.to_owned());
                if line["bearer"]["by"] == "equipped_card" {
                    found.blocker_inherited.insert(slug.to_owned());
                }
            }
            let ability = &line["ability"];
            if ability.is_null() {
                continue;
            }
            if ability["quick"] == true {
                let index = line["index"].as_i64().unwrap_or_default();
                match line["genre"].as_str() {
                    Some("program_effect") => {
                        found.quick_programs.entry(slug.to_owned()).or_default().push(index);
                    }
                    Some("activated") => {
                        found.quick_activated.entry(slug.to_owned()).or_default().push(index);
                    }
                    _ => {}
                }
            }
            if line["genre"] != "persistent" {
                continue;
            }
            for effect in ability["effects"].as_array().into_iter().flatten() {
                if effect["verb"] == "have"
                    && let Some(keyword) = effect["keyword"].as_str()
                {
                    found.had.insert(slug.to_owned(), keyword.to_owned());
                }
                if effect["verb"] == "block" && effect["modality"] == "cannot" {
                    let only_self = effect["target"]["ref"] == "this";
                    let entry = found.unblockable.entry(slug.to_owned()).or_insert(Reach {
                        only_self: true,
                        inherited: false,
                    });
                    entry.only_self &= only_self;
                    entry.inherited |= line["bearer"]["by"] == "equipped_card";
                }
            }
        }
    }

    found
}

#[cfg(test)]
mod tests {
    use serde_json::Value;

    use super::{REACTIONS, has_blocker};
    use crate::state::{
        self, CURRENT, CardInstance, EffectDuration, EffectSource, GameState, LastingEffect, Readiness, ZoneKind,
    };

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

    /// Un effet à durée qui nomme `id` par une place que `given()` ne lit pas (`Paths::node()`, fiche 3.25) :
    /// `at: "cost"` n'est ni `keywords.N` ni `effects.N`. Le PHP ne produirait pas cet état — il sert à prouver
    /// l'ordre de court-circuit de `has_blocker`.
    fn place_illisible(id: &str) -> LastingEffect {
        LastingEffect {
            source: EffectSource {
                id: "s0-source".to_owned(),
                card: "augmented-negotiators".to_owned(),
                owner: 0,
                seat: Some(0),
                zone: Some(ZoneKind::Field),
                face_up: true,
                power: None,
            },
            controller: 0,
            line: 1,
            at: "cost".to_owned(),
            cards: vec![id.to_owned()],
            amount: None,
            duration: EffectDuration::ThisTurn,
            while_: None,
            turn: 1,
        }
    }

    #[test]
    fn has_blocker_court_circuite_comme_le_php_dès_l_imprime() {
        // Review 3.13 : `Persistents::hasKeyword()` court-circuite (`printsKeyword() || given() || had()`). Une
        // Unit qui imprime {Blocker} répond true SANS lire `given()` — rendu « non porté » ici par la place
        // illisible : l'ancien ordre servait 501, l'ordre du PHP sert true.
        let mut state = état_vide();
        state.seats[0]
            .zones
            .field
            .push(au_field("s0-blocker", "augmented-negotiators"));
        state.effects.lasting.push(place_illisible("s0-blocker"));
        assert!(has_blocker(&state, "s0-blocker").unwrap());
        // Témoin : sans l'imprimé, la même place illisible reste « non porté » — `given()` est bien lu.
        let mut state = état_vide();
        state.seats[0].zones.field.push(au_field("s0-unit", "v-streetkid"));
        state.effects.lasting.push(place_illisible("s0-unit"));
        assert!(has_blocker(&state, "s0-unit").is_err());
    }

    #[test]
    fn les_reactions_du_corpus_sont_relevees() {
        let mut blocker: Vec<&str> = REACTIONS.blocker.iter().map(String::as_str).collect();
        blocker.sort_unstable();
        assert_eq!(
            blocker,
            [
                "augmented-negotiators",
                "corpo-security",
                "goro-takemura-hands-unclean",
                "la-llorona-ghost-of-the-past",
                "lizzy-wizzy-delicate-weapon",
                "mandibular-upgrade",
                "meredith-stout-stone-cold-corpo",
                "mox-inciters",
                "riot-shield",
                "rita-wheeler-no-stupid-questions",
                "secondhand-bombus",
            ]
        );
        let mut inherited: Vec<&str> = REACTIONS.blocker_inherited.iter().map(String::as_str).collect();
        inherited.sort_unstable();
        assert_eq!(inherited, ["mandibular-upgrade", "riot-shield"]);
        // Aucune carte du corpus ne donne {Blocker} par une ligne persistante « … has … ».
        assert!(REACTIONS.had.values().all(|keyword| keyword != "blocker"));
        let unblockable: Vec<(&str, bool, bool)> = REACTIONS
            .unblockable
            .iter()
            .map(|(slug, reach)| (slug.as_str(), reach.only_self, reach.inherited))
            .collect();
        assert_eq!(unblockable, [("mt0d12-flathead", true, false)]);
        let mut programs: Vec<(&str, &Vec<i64>)> = REACTIONS
            .quick_programs
            .iter()
            .map(|(slug, index)| (slug.as_str(), index))
            .collect();
        programs.sort_unstable();
        assert_eq!(
            programs,
            [
                ("cyberpsychosis", &vec![0]),
                ("detonate", &vec![0]),
                ("floor-it", &vec![0]),
                ("reboot-optics", &vec![0]),
                ("safety-override", &vec![0]),
                ("synapse-burnout", &vec![0]),
                ("take-control", &vec![0]),
            ]
        );
        let mut activated: Vec<(&str, &Vec<i64>)> = REACTIONS
            .quick_activated
            .iter()
            .map(|(slug, index)| (slug.as_str(), index))
            .collect();
        activated.sort_unstable();
        assert_eq!(
            activated,
            [
                ("dum-dum-maelstrom-triggerman", &vec![1]),
                ("goro-takemura-vengeful-bodyguard", &vec![0]),
                ("overwatch-panam-s-gift", &vec![1]),
                ("river-ward-detective-on-the-hunt", &vec![0]),
                ("rogue-amendiares-queen-of-the-afterlife", &vec![1]),
            ]
        );
    }

    /// Le relevé des lignes {Quick} est exactement celui de l'export suivi : mêmes cartes, mêmes index. Ce que le
    /// registre du moteur en dit (`executed`, `resources/engine-coverage/cyberpunk_tcg.json`) n'est pas relu ici —
    /// le conteneur de tests ne monte que `native/` — : c'est le vecteur de la fiche, qui compare à l'octet les
    /// offres que le PHP rend sur des états portant ces lignes, et le harnais de parité (1 396 demandes `react`)
    /// qui le prouvent, une ligne que le registre ne dirait plus `executed` n'y étant plus offerte par le PHP.
    #[test]
    fn chaque_ligne_quick_relevee_est_celle_de_l_export() {
        let document: Value = serde_json::from_str(super::TRACKED).unwrap();
        let releved: Vec<(String, i64)> = REACTIONS
            .quick_programs
            .iter()
            .chain(REACTIONS.quick_activated.iter())
            .flat_map(|(slug, index)| index.iter().map(move |one| (slug.clone(), *one)))
            .collect();
        let mut printed = Vec::new();
        for card in document["cards"].as_array().into_iter().flatten() {
            let Some(slug) = card["printed"]["slug"].as_str() else {
                continue;
            };
            for line in card["ast"]["lines"].as_array().into_iter().flatten() {
                if line["ability"]["quick"] == true {
                    printed.push((slug.to_owned(), line["index"].as_i64().unwrap_or_default()));
                }
            }
        }
        let mut releved = releved;
        releved.sort();
        printed.sort();
        assert_eq!(releved, printed);
    }
}
