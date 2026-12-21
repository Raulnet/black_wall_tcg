//! `Request\Effect\EffectOffer` — l'offre d'une demande d'effet (cyberpunk E8/1.8) : lue de l'état
//! (`effects.resolving`, `effects.pending`), du CardAst de la source de l'effet (`Asked`) et de la demande ouverte,
//! jamais stockée. `null` est 10.7 : un choix sans option légale ne se demande pas.
//!
//! Le socle porte deux offres : `order_effects` (lue de l'état seul) et `optional_effect` (lue de l'état et du
//! CardAst, quand l'instruction « may » PEUT avoir lieu sans lire les cibles — `possible()` ; une instruction dont
//! un rôle demande des pièces rend « non porté » en nommant la fiche 3.20). Les quatre autres demandes d'effet
//! (`choose_targets`, `choose_option`, `choose_number`, `order_replacements`) sont les fiches 3.20 et 3.26.

use crate::cards::CardBook;
use crate::cards::ast::{LineGenre, Modality, Node, Verb};
use crate::referee::NotPorted;
use crate::request::{
    ActionKind, ActionVerdict, EffectAsk, LegalAction, Offer, PendingRequest, RefusalReading, RequestKind,
};
use crate::state::GameState;

use super::asked::{self, Asked};

/// Une offre servie, avec la lecture de refus de ses règles (`ListedRules`) et la place de sa question.
pub struct ServedOffer {
    pub offer: Offer,
    pub listed: ListedRules,
    /// `EffectAsk::$at` — la place où la réponse se liera.
    pub ask_at: String,
}

/// `ListedRules` — les règles d'une demande d'effet dont les réponses sont une liste fermée, dans l'ordre servi :
/// une réponse hors de la liste est refusée avec la règle de CE choix et la liste qu'il pouvait nommer.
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
/// (« The %s request is open with no legal option: 10.7 asks nothing. »), ce qu'une partie jouée ne rencontre pas ;
/// ici, un « non porté » défensif.
pub fn offer(state: &GameState, request: &PendingRequest, book: &CardBook) -> Result<Option<ServedOffer>, NotPorted> {
    match request.kind {
        RequestKind::OrderEffects => order(state, request),
        RequestKind::OptionalEffect => optional(state, request.seat, book),
        RequestKind::ChooseTargets | RequestKind::ChooseOption | RequestKind::ChooseNumber => {
            Err(NotPorted::new(format!(
                "l'offre de `{}`, ses cibles, options ou nombres (fiche 3.20)",
                request.kind.as_str()
            )))
        }
        RequestKind::OrderReplacements => Err(NotPorted::new(
            "l'offre de `order_replacements` (fiche 3.26)".to_owned(),
        )),
        _ => Err(NotPorted::new(format!(
            "`{}` is not an effect request.",
            request.kind.as_str()
        ))),
    }
}

/// `EffectOffer::order()` (10.12) : quel effet en attente le siège résout ensuite — demandé seulement quand il en a
/// plusieurs, dans leur ordre d'arrivée. Luke de l'état seul.
fn order(state: &GameState, request: &PendingRequest) -> Result<Option<ServedOffer>, NotPorted> {
    if state.effects.resolving.is_some() {
        return Err(NotPorted::new(
            "10.2.3: no pending effect is resolved while another resolves.".to_owned(),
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
        return Err(NotPorted::new(format!(
            "The `{}` request is open with no legal option: 10.7 asks nothing.",
            request.kind.as_str()
        )));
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
        .map_err(|error| NotPorted::new(error.to_string()))?;
    let listed = ListedRules::new(&actions, "10.12");
    let offer = Offer::new(request.clone(), actions, None).map_err(|error| NotPorted::new(error.to_string()))?;
    Ok(Some(ServedOffer {
        offer,
        listed,
        ask_at: String::new(),
    }))
}

/// `EffectOffer::optional()` (2.1.1, 2.7, 10.26) : appliquer ou non — demandé seulement quand l'instruction peut
/// avoir lieu (10.6.1, 10.27). L'offre est `apply_effect` puis `decline_effect`, dans cet ordre.
pub fn optional(state: &GameState, seat: i64, book: &CardBook) -> Result<Option<ServedOffer>, NotPorted> {
    let asked = Asked::of(state, book)?.for_seat(seat);
    optional_of(state, &asked, seat, book)
}

/// `EffectOffer::optional()` sur l'`Asked` déjà lu — aussi appelée par l'exécuteur, qui a l'instruction sous les yeux.
pub fn optional_of(
    state: &GameState,
    asked: &Asked,
    seat: i64,
    book: &CardBook,
) -> Result<Option<ServedOffer>, NotPorted> {
    let place = asked.place("modality");
    if asked::node_modality(asked.node) != Some(Modality::May) || asked.bound(&place).is_some() {
        return Err(NotPorted::new(format!(
            "« {} » asks no « may » to answer.",
            asked::node_text(asked.node)
        )));
    }
    let seats = asked::actors(state, asked.effect, asked.node);
    if !seats.contains(&seat) {
        return Err(NotPorted::new(format!(
            "The `optional_effect` request is asked to seat {seat}: the text lets seat(s) {} choose (10.1.6, 10.2.2).",
            seats.iter().map(i64::to_string).collect::<Vec<_>>().join(", ")
        )));
    }
    if !possible(state, asked, asked.seat.unwrap_or(seats[0]), book)? {
        return Ok(None);
    }
    let rule = match asked.line.genre {
        LineGenre::Replacement => "10.26",
        _ if asked::node_verb(asked.node) == Some(Verb::Pay) => "2.7",
        _ => "2.1.1",
    };
    let actions = vec![
        LegalAction::bare(ActionKind::ApplyEffect),
        LegalAction::bare(ActionKind::DeclineEffect),
    ];
    let listed = ListedRules::new(&actions, rule);
    let ask: EffectAsk = asked.ask(place.clone(), rule);
    let request = PendingRequest {
        seat,
        kind: RequestKind::OptionalEffect,
    };
    let offer = Offer::new(request, actions, Some(ask)).map_err(|error| NotPorted::new(error.to_string()))?;
    Ok(Some(ServedOffer {
        offer,
        listed,
        ask_at: place,
    }))
}

/// `EffectOffer::possible()` : l'instruction peut-elle avoir lieu — un coût payé en entier (11.1.2), une pièce pour
/// chaque rôle à choisir. Un rôle qui demande des pièces se lit dans les cibles, que la fiche 3.20 portera : tant
/// qu'elle n'est pas portée, une telle instruction rend « non porté » en la nommant.
fn possible(state: &GameState, asked: &Asked, seat: i64, book: &CardBook) -> Result<bool, NotPorted> {
    if let Node::Instruction(instruction) = asked.node
        && instruction.verb == Verb::Pay
        && let Some(amount) = instruction.amount.as_ref().and_then(|amount| amount.value)
    {
        let payment = crate::pay::Payment::new(book);
        let seat_state = &state.seats[seat as usize];
        return payment
            .shortfall(seat_state, amount, "the cost", None)
            .map(|shortfall| shortfall.is_none())
            .map_err(NotPorted::new);
    }
    for role in ["actor", "target", "object"] {
        if asked::target_span(asked.role(role)).is_some() {
            return Err(NotPorted::new(format!(
                "les candidats du rôle `{role}` de l'instruction « {} » (fiche 3.20)",
                asked::node_text(asked.node)
            )));
        }
    }
    Ok(true)
}
