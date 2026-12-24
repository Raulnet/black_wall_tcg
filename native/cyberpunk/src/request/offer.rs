//! `Offer` — ce que le moteur dit à un état au repos : LA demande, le siège qui y répond, et la liste COMPLÈTE de ses
//! actions légales ; puis `judge()`, la seule définition de « légal » : être dans l'offre.
//!
//! <a id="l-ordre"></a>
//! **L'ordre est celui des octets des identifiants** (`ksort($byId, SORT_STRING)`, un `strcmp`) ; une demande d'effet
//! garde l'ordre que ses règles servent (`$served`). Le tri d'un `Vec<LegalAction>` par `id` compare des `String`
//! octet par octet : c'est le même ordre.
//!
//! <a id="le-refus"></a>
//! **Un refus dit pourquoi.** Dans l'ordre de `Offer::judge()` : le siège qui n'est pas demandé, par la règle de la
//! demande ; l'identifiant de l'offre, accepté ; puis, pour une action de CETTE demande qui n'est pas offerte, la
//! lecture des règles de l'offre si elle en a une ([`RefusalReading`]) ; sinon, et pour tout ce qui ne nomme aucune
//! action de cette demande, la règle de la demande.

use serde::Serialize;
use serde_json::{Map, Value};

use super::legal_action::LegalActionPayload;
use super::{ActionVerdict, EffectAsk, InvalidRequest, LegalAction, PendingRequest, RequestKind, invalid};
use crate::php_array::{exact_keys, int, object, string};
use crate::state::to_php_json;

/// La `\Closure(LegalAction): ?ActionVerdict` qu'une offre du tour ou d'un effet reçoit de ses règles
/// (`Turn\TurnOffer`, `Effect\EffectOffer`) : pour une action de la demande ouverte qui n'est pas offerte, la première
/// condition qui échoue et sa règle, ou `None` quand aucune règle ne la nomme. Un trait est l'équivalent d'une
/// interface PHP ; **aucune implémentation n'est livrée ici** : chacune lit l'état, les cartes et leur CardAst, ce que
/// portent les fiches 3.x.
pub trait RefusalReading {
    fn refusal(&self, action: &LegalAction) -> Option<ActionVerdict>;
}

#[derive(Debug, Clone, PartialEq)]
pub struct Offer {
    request: PendingRequest,
    actions: Vec<LegalAction>,
    served: bool,
    ask: Option<EffectAsk>,
}

/// La demande telle que l'offre la sert : `seat`, `kind`, `label`, `rule`, et `effect` pour une demande d'effet.
#[derive(Serialize)]
struct RequestPayload<'a> {
    seat: i64,
    kind: &'static str,
    label: &'static str,
    rule: &'static str,
    /// Absente (et non `null`) hors d'une demande d'effet : `skip_serializing_if` saute la clef, comme le PHP n'écrit
    /// `$request['effect']` que pour une offre `$served`. Le `Option` intérieur est la valeur, `null` pour
    /// `order_effects`.
    #[serde(skip_serializing_if = "Option::is_none")]
    effect: Option<Option<&'a EffectAsk>>,
}

#[derive(Serialize)]
struct OfferPayload<'a> {
    request: RequestPayload<'a>,
    #[serde(rename = "legalActions")]
    legal_actions: Vec<LegalActionPayload<'a>>,
}

impl Offer {
    /// `new Offer($request, $actions, null, $ask)` : refuse une action d'une autre demande, une action offerte deux
    /// fois, une offre vide — dans cet ordre et avec les messages du `LogicException` du PHP —, puis trie par
    /// identifiant hors d'une demande d'effet.
    pub fn new(
        request: PendingRequest,
        actions: Vec<LegalAction>,
        ask: Option<EffectAsk>,
    ) -> Result<Offer, InvalidRequest> {
        let mut kept: Vec<LegalAction> = Vec::with_capacity(actions.len());
        for action in actions {
            if action.kind().request() != request.kind {
                return Err(invalid(format!(
                    "The action \"{}\" answers a `{}` request, not `{}`.",
                    action.id(),
                    action.kind().request().as_str(),
                    request.kind.as_str()
                )));
            }
            if kept.iter().any(|offered| offered.id() == action.id()) {
                return Err(invalid(format!("The action \"{}\" is offered twice.", action.id())));
            }
            kept.push(action);
        }
        if kept.is_empty() {
            return Err(invalid(format!(
                "The `{}` request offers no action.",
                request.kind.as_str()
            )));
        }
        let served = request.kind.is_effect();
        if !served {
            kept.sort_by(|a, b| a.id().cmp(b.id()));
        }
        Ok(Offer {
            request,
            actions: kept,
            served,
            ask,
        })
    }

    pub fn request(&self) -> &PendingRequest {
        &self.request
    }

    pub fn actions(&self) -> &[LegalAction] {
        &self.actions
    }

    /// Si les actions gardent l'ordre servi (une demande d'effet) plutôt que l'ordre des octets.
    pub fn served(&self) -> bool {
        self.served
    }

    pub fn ask(&self) -> Option<&EffectAsk> {
        self.ask.as_ref()
    }

    /// `judge()` d'une offre SANS lecture des règles — celle des deux demandes de la mise en place en PHP ; pour une
    /// autre demande, le verdict que le PHP rendrait si sa lecture ne nommait aucune condition.
    pub fn judge(&self, seat: i64, action_id: &str) -> ActionVerdict {
        self.judged(seat, action_id, None)
    }

    /// `judge()` d'une offre qui porte la lecture des règles de sa demande.
    pub fn judge_reading(&self, seat: i64, action_id: &str, reading: &dyn RefusalReading) -> ActionVerdict {
        self.judged(seat, action_id, Some(reading))
    }

    /// Le premier refus de `judge()` : le siège n'est pas celui de la demande ; `None` quand il l'est.
    pub fn not_asked(&self, seat: i64) -> Option<ActionVerdict> {
        let kind = self.request.kind;
        (seat != self.request.seat).then(|| {
            ActionVerdict::refuse(
                kind.rule(),
                format!(
                    "Seat {seat} is not asked: the `{}` request waits for seat {}.",
                    kind.as_str(),
                    self.request.seat
                ),
            )
        })
    }

    fn judged(&self, seat: i64, action_id: &str, reading: Option<&dyn RefusalReading>) -> ActionVerdict {
        if let Some(refusal) = self.not_asked(seat) {
            return refusal;
        }
        let kind = self.request.kind;
        if let Some(offered) = self.actions.iter().find(|action| action.id() == action_id) {
            return ActionVerdict::accept(offered.clone());
        }
        if let (Some(action), Some(reading)) = (LegalAction::parse(action_id), reading)
            && action.kind().request() == kind
            && let Some(verdict) = reading.refusal(&action)
        {
            return verdict;
        }
        ActionVerdict::refuse(
            kind.rule(),
            format!(
                "\"{action_id}\" is not a legal action of the `{}` request.",
                kind.as_str()
            ),
        )
    }

    /// `single()` : la seule action légale quand la demande n'en admet pas d'autre, `None` sinon.
    pub fn single(&self) -> Option<&LegalAction> {
        match self.actions.as_slice() {
            [only] => Some(only),
            _ => None,
        }
    }

    fn payload(&self) -> OfferPayload<'_> {
        let kind = self.request.kind;
        OfferPayload {
            request: RequestPayload {
                seat: self.request.seat,
                kind: kind.as_str(),
                label: kind.label(),
                rule: kind.rule(),
                effect: self.served.then_some(self.ask.as_ref()),
            },
            legal_actions: self.actions.iter().map(LegalAction::payload).collect(),
        }
    }

    /// `json_encode($offer->toArray())`, à l'octet.
    pub fn write(&self) -> String {
        to_php_json(&self.payload())
    }

    /// Relit une offre écrite. Le PHP n'en relit jamais (il la recalcule de l'état) : cette lecture refuse ce que
    /// `toArray()` n'écrirait pas — la demande sans ses mots ou sa règle, une clef `effect` hors d'une demande d'effet
    /// ou absente d'une demande d'effet —, puis construit l'offre par [`Offer::new`], qui refuse ce que le PHP refuse.
    pub fn read(payload: &str) -> Result<Offer, InvalidRequest> {
        let decoded: Value =
            serde_json::from_str(payload).map_err(|error| invalid(format!("Not a JSON offer payload: {error}")))?;
        Offer::read_value(&decoded)
    }

    pub fn read_value(value: &Value) -> Result<Offer, InvalidRequest> {
        let data = object(value, "offer")?;
        exact_keys(data, &["request", "legalActions"], "offer")?;
        let (request, ask) = read_request(object(&data["request"], "offer request")?)?;
        let Value::Array(list) = &data["legalActions"] else {
            return Err(invalid("Offer key \"legalActions\" must be a list.".to_owned()));
        };
        let actions = list
            .iter()
            .map(LegalAction::read_value)
            .collect::<Result<Vec<LegalAction>, InvalidRequest>>()?;
        Offer::new(request, actions, ask)
    }
}

fn read_request(data: &Map<String, Value>) -> Result<(PendingRequest, Option<EffectAsk>), InvalidRequest> {
    let kind_value = string(data, "kind")?;
    let kind = RequestKind::parse(kind_value)
        .ok_or_else(|| invalid(format!("The offer asks an unknown request \"{kind_value}\".")))?;
    let mut keys = vec!["seat", "kind", "label", "rule"];
    if kind.is_effect() {
        keys.push("effect");
    }
    exact_keys(data, &keys, "offer request")?;
    let seat = int(data, "seat")?;
    if seat != 0 && seat != 1 {
        return Err(invalid(format!("A request is asked to seat 0 or 1, not {seat}.")));
    }
    if (string(data, "label")?, string(data, "rule")?) != (kind.label(), kind.rule()) {
        return Err(invalid(format!(
            "The offer writes the `{kind_value}` request with words or a rule that are not its own."
        )));
    }
    let ask = match data.get("effect") {
        None | Some(Value::Null) => None,
        Some(ask) => Some(EffectAsk::read_value(ask)?),
    };
    Ok((PendingRequest { seat, kind }, ask))
}
