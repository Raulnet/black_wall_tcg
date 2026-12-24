//! `Request\Effect\EffectOffer` — l'offre d'une demande d'effet (cyberpunk E8/1.8) : lue de l'état
//! (`effects.resolving`, `effects.pending`), du CardAst de la source de l'effet (`Asked`) et de la demande
//! ouverte, jamais stockée. `null` est 10.7 : un choix sans option légale ne se demande pas.
//!
//! Les six demandes d'effet sont servies : `order_effects` (lue de l'état seul), `optional_effect` (lue de
//! l'état et du CardAst, l'instruction « may » pouvant avoir lieu — `possible()` lit désormais les candidats,
//! fiche 3.20), `choose_targets` (les pièces du premier rôle à choisir, `TargetRules`), `choose_option`
//! (les options d'un choix ou les types de carte), `choose_number` (les nombres d'un montant, bornés par les
//! faces du dé choisi) — les cibles, options et nombres sont la fiche 3.20 ([`super::targets`],
//! [`super::target_rules`], [`super::gig_values`]) — et `order_replacements` depuis la fiche 3.26
//! ([`super::replacement`]).

use crate::cards::CardBook;
use crate::cards::ast::{ChoiceMode, Verb};
use crate::referee::Guard;
use crate::request::{
    ActionKind, ActionVerdict, EffectAsk, LegalAction, Offer, PendingRequest, RefusalReading, RequestKind,
};
use crate::state::GameState;

use super::asked::{self, Asked};
use super::gig_values::adjustment;
use super::target_rules::TargetRules;
use super::targets::{AWAITED, AskedNode, HOLDER, MEASURED, Reading};

/// Une offre servie, avec la lecture de refus de ses règles et la place de sa question.
pub struct ServedOffer {
    pub offer: Offer,
    pub rules: EffectRules,
    /// `EffectAsk::$at` — la place où la réponse se liera.
    pub ask_at: String,
}

/// Les règles d'une demande d'effet servie — une liste fermée (`ListedRules`) ou les sélections de cibles
/// (`TargetRules`), chacune lisant le refus de sa demande.
pub enum EffectRules {
    Listed(ListedRules),
    Targets(TargetRules),
}

impl RefusalReading for EffectRules {
    fn refusal(&self, action: &LegalAction) -> Option<ActionVerdict> {
        match self {
            EffectRules::Listed(listed) => listed.refusal(action),
            EffectRules::Targets(targets) => targets.refusal(action),
        }
    }
}

/// `ListedRules` — les règles d'une demande d'effet dont les réponses sont une liste fermée, dans l'ordre
/// servi : une réponse hors de la liste est refusée avec la règle de CE choix et la liste qu'il pouvait
/// nommer.
pub struct ListedRules {
    ids: Vec<String>,
    rule: &'static str,
}

impl ListedRules {
    fn new(actions: &[LegalAction], rule: &'static str) -> ListedRules {
        ListedRules {
            ids: actions.iter().map(|action| action.id().to_owned()).collect(),
            rule,
        }
    }
}

impl RefusalReading for ListedRules {
    fn refusal(&self, action: &LegalAction) -> Option<ActionVerdict> {
        if self.ids.iter().any(|id| id == action.id()) {
            return None;
        }
        Some(ActionVerdict::refuse(
            self.rule,
            format!(
                "\"{}\" is not an answer of this choice: {}.",
                action.id(),
                self.ids.join(", ")
            ),
        ))
    }
}

/// `LegalActions::effect()` — l'offre d'une demande d'effet ouverte. `Ok(None)` est 10.7 : le PHP lève alors
/// (« The %s request is open with no legal option: 10.7 asks nothing. »), ce qu'une partie jouée ne rencontre
/// pas ; ici, une garde.
pub fn offer(state: &GameState, request: &PendingRequest, book: &CardBook) -> Result<Option<ServedOffer>, Guard> {
    match request.kind {
        RequestKind::OrderEffects => order(state, request),
        RequestKind::OptionalEffect => optional(state, request.seat, book),
        RequestKind::ChooseTargets => choose(state, request, book),
        RequestKind::ChooseOption => option(state, request, book),
        RequestKind::ChooseNumber => number(state, request, book),
        RequestKind::OrderReplacements => order_replacements(state, request),
        _ => Err(Guard::invalid(
            "not_an_effect_request",
            format!("`{}` is not an effect request.", request.kind.as_str()),
        )),
    }
}

/// Le refus du PHP quand la demande est posée à un siège que le texte ne laisse pas choisir (10.1.6,
/// 10.2.2) — une `LogicException`, ici une garde.
fn asked_to_wrong_seat(request: &PendingRequest, seats: &[i64]) -> Guard {
    Guard::invalid(
        "wrong_seat_asked",
        format!(
            "The `{}` request is asked to seat {}: the text lets seat(s) {} choose (10.1.6, 10.2.2).",
            request.kind.as_str(),
            request.seat,
            seats.iter().map(i64::to_string).collect::<Vec<_>>().join(", ")
        ),
    )
}

/// `EffectOffer::replacements()` (10.28.1, 10.28.2) : quel remplacement d'une action rencontrée s'applique
/// en premier — demandé seulement quand elle en rencontre plusieurs de même sorte, dans l'ordre rencontré.
/// Lue de l'état seul (`ReplacementOrder::ordered()`) ; aucune, l'offre est nulle (10.7).
fn order_replacements(state: &GameState, request: &PendingRequest) -> Result<Option<ServedOffer>, Guard> {
    let indices = super::replacement::order::ordered(state);
    if indices.is_empty() {
        return Ok(None);
    }
    let actions: Vec<LegalAction> = indices
        .iter()
        .map(|&index| {
            LegalAction::new(
                ActionKind::ApplyReplacement,
                vec![crate::request::designation::replacement(index as i64)],
            )
        })
        .collect::<Result<_, _>>()
        .map_err(|error| Guard::invalid("inconsistent_offer", error.to_string()))?;
    let listed = ListedRules::new(&actions, "10.28.1");
    let offer = Offer::new(request.clone(), actions, None)
        .map_err(|error| Guard::invalid("inconsistent_offer", error.to_string()))?;
    Ok(Some(ServedOffer {
        offer,
        rules: EffectRules::Listed(listed),
        ask_at: String::new(),
    }))
}

/// `EffectOffer::order()` (10.12) : quel effet en attente le siège résout ensuite — demandé seulement quand
/// il en a plusieurs, dans leur ordre d'arrivée. Lue de l'état seul.
fn order(state: &GameState, request: &PendingRequest) -> Result<Option<ServedOffer>, Guard> {
    if state.effects.resolving.is_some() {
        return Err(Guard::invalid(
            "two_effects_resolve",
            "10.2.3: no pending effect is resolved while another resolves.",
        ));
    }
    let own: Vec<&crate::state::EffectInstance> = state
        .effects
        .pending
        .iter()
        .filter(|effect| effect.controller == request.seat)
        .collect();
    if own.len() < 2 {
        // Le PHP lève : la demande est ouverte sans option légale (10.7).
        return Err(Guard::invalid(
            "empty_offer",
            format!(
                "The `{}` request is open with no legal option: 10.7 asks nothing.",
                request.kind.as_str()
            ),
        ));
    }
    let actions: Vec<LegalAction> = own
        .iter()
        .map(|effect| {
            LegalAction::new(
                ActionKind::ResolveEffect,
                vec![crate::request::designation::effect(effect.id)],
            )
        })
        .collect::<Result<_, _>>()
        .map_err(|error| Guard::invalid("inconsistent_offer", error.to_string()))?;
    let listed = ListedRules::new(&actions, "10.12");
    let offer = Offer::new(request.clone(), actions, None)
        .map_err(|error| Guard::invalid("inconsistent_offer", error.to_string()))?;
    Ok(Some(ServedOffer {
        offer,
        rules: EffectRules::Listed(listed),
        ask_at: String::new(),
    }))
}

/// `EffectOffer::optional()` (2.1.1, 2.7, 10.26) : appliquer ou non — demandé seulement quand l'instruction
/// peut avoir lieu (10.6.1, 10.27). L'offre est `apply_effect` puis `decline_effect`, dans cet ordre.
pub fn optional(state: &GameState, seat: i64, book: &CardBook) -> Result<Option<ServedOffer>, Guard> {
    let asked = Asked::of(state, book)?.for_seat(seat);
    optional_of(state, &asked, seat, book)
}

/// `EffectOffer::optional()` sur l'`Asked` déjà lu — aussi appelée par l'exécuteur, qui a l'instruction sous
/// les yeux.
pub fn optional_of(
    state: &GameState,
    asked: &Asked,
    seat: i64,
    book: &CardBook,
) -> Result<Option<ServedOffer>, Guard> {
    let place = asked.place("modality");
    if asked::node_modality(asked.node) != Some(crate::cards::ast::Modality::May) || asked.bound(&place).is_some() {
        return Err(Guard::invalid(
            "no_may_asked",
            format!("« {} » asks no « may » to answer.", asked::node_text(asked.node)),
        ));
    }
    let seats = asked::actors(state, asked.effect, asked.node);
    // Le PHP calcule d'abord le choix (`optional()` : `possible()` qui rend nulle l'offre), et ne teste le
    // siège qu'ensuite dans `offer()` — un siège hors des acteurs reçoit l'offre nulle, pas une erreur
    // (review 3.20, nit ; inatteignable depuis l'exécuteur, qui ne demande que les sièges que le texte laisse
    // choisir).
    if !possible(state, asked, asked.seat.unwrap_or(seats[0]), book)? {
        return Ok(None);
    }
    if !seats.contains(&seat) {
        return Err(Guard::invalid(
            "wrong_seat_asked",
            format!(
                "The `optional_effect` request is asked to seat {seat}: the text lets seat(s) {} choose (10.1.6, 10.2.2).",
                seats.iter().map(i64::to_string).collect::<Vec<_>>().join(", ")
            ),
        ));
    }
    let rule = match asked.line.genre {
        crate::cards::ast::LineGenre::Replacement => "10.26",
        _ if asked::node_verb(asked.node) == Some(Verb::Pay) => "2.7",
        _ => "2.1.1",
    };
    let actions = vec![
        LegalAction::bare(ActionKind::ApplyEffect),
        LegalAction::bare(ActionKind::DeclineEffect),
    ];
    let listed = ListedRules::new(&actions, rule);
    let ask: EffectAsk = asked.ask(place.clone(), rule, None, None);
    let request = PendingRequest {
        seat,
        kind: RequestKind::OptionalEffect,
    };
    let offer = Offer::new(request, actions, Some(ask))
        .map_err(|error| Guard::invalid("inconsistent_offer", error.to_string()))?;
    Ok(Some(ServedOffer {
        offer,
        rules: EffectRules::Listed(listed),
        ask_at: place,
    }))
}

/// `EffectOffer::choose()` (10.31.2) : les pièces du premier rôle de l'instruction qui reste à choisir, dans
/// l'ordre écrit (10.32) — `actor`, `target`, `object`, puis les rôles implicites `holder`, `measured` et
/// `trigger.event.actor`. Une offre vide (10.7) ne se demande pas.
fn choose(state: &GameState, request: &PendingRequest, book: &CardBook) -> Result<Option<ServedOffer>, Guard> {
    let asked = Asked::of(state, book)?.for_seat(request.seat);
    let reading = Reading::of(state, book, &asked)?;
    for role in ["actor", "target", "object", HOLDER, MEASURED, AWAITED] {
        let Some(span) = reading.span(role)? else {
            continue;
        };
        let place = reading.place(role);
        if reading.bound(&place).is_some() {
            continue;
        }
        let candidates = reading.candidates(role)?;
        let bounded = span.bounded(&candidates);
        if bounded.max == 0 {
            // 10.7 : aucune pièce à choisir, la question ne se pose pas.
            return Ok(None);
        }
        let rules = TargetRules::new(&candidates, bounded);
        let actions = rules.actions()?;
        if actions.is_empty() {
            return Ok(None);
        }
        let seats = if role == "actor" {
            vec![asked.effect.controller]
        } else {
            asked::actors(state, asked.effect, asked.node)
        };
        if !seats.contains(&request.seat) {
            return Err(asked_to_wrong_seat(request, &seats));
        }
        let ask = asked.ask(place.clone(), "10.31.2", Some(bounded.min), Some(bounded.max));
        let offer = Offer::new(request.clone(), actions, Some(ask))
            .map_err(|error| Guard::invalid("inconsistent_offer", error.to_string()))?;
        return Ok(Some(ServedOffer {
            offer,
            rules: EffectRules::Targets(rules),
            ask_at: place,
        }));
    }
    // Le PHP lève : la demande est ouverte alors que plus aucun rôle ne demande de pièces.
    Err(Guard::invalid(
        "no_target_left",
        format!("« {} » has no target left to choose.", asked::node_text(asked.node)),
    ))
}

/// `EffectOffer::option()` (10.31) : une option d'un choix (FAQ A79 : chacune est offerte, valide ou non),
/// ou un type de carte (« choose a card type » — les quatre types dans l'ordre du PHP, FAQ A176).
fn option(state: &GameState, request: &PendingRequest, book: &CardBook) -> Result<Option<ServedOffer>, Guard> {
    let asked = Asked::of(state, book)?;
    let reading = Reading::of(state, book, &asked)?;
    let turn = state.active_seat.unwrap_or(asked.effect.controller);
    match &reading.node {
        AskedNode::Choice(choice) => {
            if choice.mode == ChoiceMode::Both {
                // « choose both » n'est pas un choix (10.7).
                return Ok(None);
            }
            let actions: Vec<LegalAction> = (0..choice.options.len())
                .map(|index| {
                    LegalAction::new(
                        ActionKind::ChooseOption,
                        vec![crate::request::designation::option(index as i64)],
                    )
                })
                .collect::<Result<_, _>>()
                .map_err(|error| Guard::invalid("inconsistent_offer", error.to_string()))?;
            let seats = asked::chooser_seats(choice.chooser.as_ref(), asked.effect.controller, turn);
            if !seats.contains(&request.seat) {
                return Err(asked_to_wrong_seat(request, &seats));
            }
            let listed = ListedRules::new(&actions, "10.31");
            let ask = asked.ask(asked.next.to_owned(), "10.31", None, None);
            let offer = Offer::new(request.clone(), actions, Some(ask))
                .map_err(|error| Guard::invalid("inconsistent_offer", error.to_string()))?;
            Ok(Some(ServedOffer {
                offer,
                rules: EffectRules::Listed(listed),
                ask_at: asked.next.to_owned(),
            }))
        }
        AskedNode::Instruction(instruction) => {
            let target = reading.role_node("target")?;
            let card_type = instruction.verb == Verb::Choose
                && target.as_ref().is_some_and(|target| {
                    target.types.as_deref() == Some([crate::cards::ast::TargetType::CardType].as_slice())
                });
            if !card_type {
                // Le PHP lève : la demande est ouverte sur une instruction qui n'offre aucune option.
                return Err(Guard::invalid(
                    "no_option_offered",
                    format!("« {} » offers no option to choose.", asked::node_text(asked.node)),
                ));
            }
            // `CardType::cases()` du PHP : Legend, Unit, Gear, Program — l'ordre de la liaison.
            let actions: Vec<LegalAction> = [
                (crate::cards::ast::CardType::Legend, "legend"),
                (crate::cards::ast::CardType::Unit, "unit"),
                (crate::cards::ast::CardType::Gear, "gear"),
                (crate::cards::ast::CardType::Program, "program"),
            ]
            .iter()
            .map(|(_, name)| LegalAction::new(ActionKind::ChooseOption, vec![name.to_string()]))
            .collect::<Result<_, _>>()
            .map_err(|error| Guard::invalid("inconsistent_offer", error.to_string()))?;
            let seats = asked::actors(state, asked.effect, asked.node);
            if !seats.contains(&request.seat) {
                return Err(asked_to_wrong_seat(request, &seats));
            }
            let listed = ListedRules::new(&actions, "10.31");
            let place = reading.place("target");
            let ask = asked.ask(place.clone(), "10.31", None, None);
            let offer = Offer::new(request.clone(), actions, Some(ask))
                .map_err(|error| Guard::invalid("inconsistent_offer", error.to_string()))?;
            Ok(Some(ServedOffer {
                offer,
                rules: EffectRules::Listed(listed),
                ask_at: place,
            }))
        }
        _ => Err(Guard::invalid(
            "no_option_offered",
            format!("« {} » offers no option to choose.", asked::node_text(asked.node)),
        )),
    }
}

/// `EffectOffer::number()` (10.31.3, 2.8) : « by up to N », « draw up to N » — un nombre non négatif, signé
/// pour un ajustement (6.4), et pour un Gig borné par les faces du dé choisi (E8/2.16). `None` quand il ne
/// reste que 0 (10.7 : pas de choix — un dé à sa borne).
fn number(state: &GameState, request: &PendingRequest, book: &CardBook) -> Result<Option<ServedOffer>, Guard> {
    let asked = Asked::of(state, book)?;
    let reading = Reading::of(state, book, &asked)?;
    let AskedNode::Instruction(instruction) = &reading.node else {
        return Err(Guard::invalid(
            "no_number_asked",
            format!("« {} » asks no number.", asked::node_text(asked.node)),
        ));
    };
    if !adjustment::asks(instruction) {
        // Le PHP lève : la demande est ouverte sur une instruction qui ne demande aucun nombre.
        return Err(Guard::invalid(
            "no_number_asked",
            format!("« {} » asks no number.", asked::node_text(asked.node)),
        ));
    }
    let mut die: Option<&crate::state::GigDie> = None;
    if matches!(instruction.verb, Verb::Adjust | Verb::Increase | Verb::Decrease) {
        let chosen = super::gig_values::chosen(&reading, "target")?;
        die = chosen
            .and_then(|identity| super::gig_values::located(state, &identity))
            .map(|(_, die)| die);
        if die.is_none() {
            // Pas de dé à ajuster : 10.7.
            return Ok(None);
        }
    }
    let signed = instruction.verb == Verb::Adjust;
    let numbers: Vec<i64> = adjustment::numbers(instruction, die)
        .into_iter()
        .map(|n| if signed { n } else { n.abs() })
        .collect();
    if numbers.is_empty() || numbers == [0] {
        return Ok(None);
    }
    let actions: Vec<LegalAction> = numbers
        .iter()
        .map(|n| LegalAction::new(ActionKind::ChooseNumber, vec![crate::request::designation::number(*n)]))
        .collect::<Result<_, _>>()
        .map_err(|error| Guard::invalid("inconsistent_offer", error.to_string()))?;
    let seats = asked::actors(state, asked.effect, asked.node);
    if !seats.contains(&request.seat) {
        return Err(asked_to_wrong_seat(request, &seats));
    }
    let listed = ListedRules::new(&actions, "10.31.3");
    let place = reading.place("amount");
    let min = numbers.iter().min().copied().unwrap_or(0);
    let max = numbers.iter().max().copied().unwrap_or(0);
    let ask = asked.ask(place.clone(), "10.31.3", Some(min), Some(max));
    let offer = Offer::new(request.clone(), actions, Some(ask))
        .map_err(|error| Guard::invalid("inconsistent_offer", error.to_string()))?;
    Ok(Some(ServedOffer {
        offer,
        rules: EffectRules::Listed(listed),
        ask_at: place,
    }))
}

/// `EffectOffer::possible()` : l'instruction peut-elle avoir lieu — un coût payé en entier (11.1.2), une
/// pièce pour chaque rôle à choisir. FAQ A165 (E8/2.14) : une instruction optionnelle d'un compte fixe
/// (`count: N`, sans quantificateur) se fait en entier ou pas du tout ; tout autre span demande une pièce au
/// moins. Lu aussi par le contrôle de validité d'une activation (`turn::activate_rules::invalid()`, fiche 3.28).
pub(crate) fn possible(state: &GameState, asked: &Asked, seat: i64, book: &CardBook) -> Result<bool, Guard> {
    let reading = Reading::of(state, book, asked)?;
    if let AskedNode::Instruction(instruction) = &reading.node
        && instruction.verb == Verb::Pay
        && let Some(amount) = instruction.amount.as_ref().and_then(|amount| amount.value)
    {
        let payment = crate::pay::Payment::new(book);
        let seat_state = &state.seats[seat as usize];
        return payment
            .shortfall(seat_state, amount, "the cost", None)
            .map(|shortfall| shortfall.is_none())
            .map_err(Guard::undescribed_payer);
    }
    for role in ["actor", "target", "object"] {
        let span = reading.span(role)?;
        let there = match span {
            None => 0,
            Some(_) => reading.candidates(role)?.designations.len() as i64,
        };
        if let Some(span) = span {
            // `EffectOffer::all()` : un compte fixe sans quantificateur se fait en entier, tout autre span
            // demande une pièce au moins.
            let all = match reading.role_node(role)? {
                Some(target) if target.quantifier.is_none() && target.count.is_some() => target.count.unwrap_or(1),
                _ => 1,
            };
            if there == 0 || span.max == Some(0) || there < all {
                return Ok(false);
            }
        }
    }
    Ok(true)
}
