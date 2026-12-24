//! `Request\Turn\PassRules` et le jugement d'une réponse à la demande `main_phase` (8.10), porté pour `pass_turn`
//! (fiche 3.5) et `sell_for_turn` (fiche 3.6, [`super::sell_rules`]).
//!
//! <a id="sans-l-offre-entiere"></a>
//! **Juger sans calculer l'offre entière.** En PHP, `Offer::judge()` cherche l'identifiant dans l'offre COMPLÈTE de la
//! Main Phase (vendre, appeler, jouer, activer, attaquer, passer : `Turn\TurnOffer`), puis demande à la lecture des
//! règles pourquoi une action absente est refusée. Ce port ne calcule pas cette offre (fiches 3.6 et suivantes) ; il
//! rend pourtant le même verdict que le PHP dans chaque cas où ce verdict ne dépend PAS des autres actions :
//!
//! | La réponse | Verdict | Pourquoi l'offre entière n'y change rien |
//! |---|---|---|
//! | d'un autre siège que celui demandé | refus de la règle de la demande | `judge()` le vérifie avant de lire l'offre |
//! | un identifiant illisible, ou d'une action d'une autre demande | refus de la règle de la demande | aucune action de l'offre ne porte cet identifiant |
//! | `pass_turn:…` (une désignation) | refus de 8.9, l'arité | l'offre n'a que `pass_turn` nu ; `PassRules` est la règle de ce genre |
//! | `pass_turn`, aucune Unit obligée d'attaquer | accepté | `PassRules::refusal()` rend `null` : `pass_turn` est dans l'offre |
//! | `pass_turn`, une Unit obligée d'attaquer | le refus de 2.1 si une de ses attaques est acceptée, sinon accepté (fiche 3.12) | `PassRules` ne lit que les candidats d'`attack` et `AttackRules::refusal()`, [portés](super::attack_rules) |
//! | `sell_for_turn:…` | accepté, ou le refus de `SellRules` | [`SellRules` seule en décide](super::sell_rules#sans-l-offre-entiere) (fiche 3.6) |
//! | `play_unit:…`, `play_program:…` | le verdict de `PlayRules::refusal()` (fiches 3.7, 3.9) | [`play_rules`](super::play_rules) : « dans l'offre » équivaut à « pas de refus » |
//! | `call_legend:…` | accepté, ou le refus de `CallRules` | [`CallRules` seule en décide](super::call_rules#sans-l-offre-entiere) (fiche 3.10) |
//! | `play_legend:…` | accepté, ou le refus de `PlayRules::legend()` (fiche 3.11) | [`play_rules`](super::play_rules) : « dans l'offre » équivaut à « pas de refus » |
//! | `go_solo:…` | accepté, ou le refus de `GoSoloRules` | [`GoSoloRules` seule en décide](super::go_solo_rules#sans-l-offre-entiere) (fiche 3.11) |
//! | `play_gear:…` | le verdict de `PlayRules::refusal()`, son porteur compris (fiche 3.8) | le même |
//! | `attack:…` | le verdict de `AttackRules::refusal()` (fiche 3.12) | [`attack_rules`](super::attack_rules) : « dans l'offre » équivaut à « pas de refus » |
//! | `activate:…` | le verdict d'`ActivateRules::refusal()` (fiche 3.28) | [`activate_rules`](super::activate_rules) : « dans l'offre » équivaut à « pas de refus » |
//! | une autre action de la Main Phase | jugée par sa propre règle | sa présence dans l'offre est sa règle |
//!
//! L'obligation d'attaquer (E8/2.23.2, FAQ A92, A93) est lue par [`obliged`](super::restrictions::obliged), le
//! lecteur des restrictions (fiche 3.27), ligne persistante comprise.

use super::restrictions::obliged;
use crate::effect::persistent::Question;
use crate::referee::Guard;
use crate::request::{ActionKind, ActionVerdict, LegalAction, PendingRequest, RequestKind};
use crate::state::GameState;

/// `Offer::judge()` de la demande `main_phase` ouverte (`request`), pour la réponse `action_id` du siège `seat` —
/// `Err` quand le verdict demande une règle que ce port n'a pas encore.
pub(crate) fn judge(
    state: &GameState,
    request: &PendingRequest,
    seat: i64,
    action_id: &str,
) -> Result<ActionVerdict, Guard> {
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
        Some(action) if action.kind().request() == RequestKind::MainPhase => action,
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
    let question = Question::of(state, super::play_rules::book()?);
    if action.kind() == ActionKind::SellForTurn {
        return super::sell_rules::judge(state, seat, action); // fiche 3.6
    }
    if matches!(
        action.kind(),
        ActionKind::PlayUnit | ActionKind::PlayGear | ActionKind::PlayProgram
    ) {
        // Fiches 3.7, 3.8, 3.9 : `PlayRules::refusal()` décide seul de `play_unit`, de `play_gear` et de `play_program`
        // ([`play_rules`](super::play_rules)).
        return Ok(match super::play_rules::refusal(&question, seat, &action)? {
            Some(refused) => refused,
            None => ActionVerdict::accept(action),
        });
    }
    if action.kind() == ActionKind::CallLegend {
        return super::call_rules::judge(&question, seat, action); // fiche 3.10
    }
    if action.kind() == ActionKind::PlayLegend {
        // Fiche 3.11 : `PlayRules::legend()` décide seul de `play_legend` ([`play_rules`](super::play_rules)).
        return Ok(match super::play_rules::legend_refusal(state, seat, &action)? {
            Some(refused) => refused,
            None => ActionVerdict::accept(action),
        });
    }
    if action.kind() == ActionKind::GoSolo {
        return super::go_solo_rules::judge(&question, seat, action); // fiche 3.11
    }
    if action.kind() == ActionKind::Attack {
        return super::attack_rules::judge(&question, seat, action); // fiche 3.12
    }
    if action.kind() == ActionKind::Activate {
        return super::activate_rules::judge(state, request, seat, action_id, &action); // fiche 3.28
    }
    if action.kind() != ActionKind::PassTurn {
        // Défensif : le jugement dispatche toutes les actions de la demande (review 4.1 : aucun refus ne
        // nomme sa fiche).
        return Err(Guard::invalid(
            "unjudged_action",
            format!(
                "la réponse `{}` à la demande `main_phase` : aucune règle ne la juge",
                action.kind().as_str()
            ),
        ));
    }
    // `PassRules::refusal()` décide seul de `pass_turn` ([`refusal`], extrait pour l'offre de la Main Phase, fiche 4.1).
    Ok(match refusal(&question, seat, &action)? {
        Some(refused) => refused,
        None => ActionVerdict::accept(action),
    })
}

/// `PassRules::refusal()` : l'arité (`Board::arity($action, 0)` — `pass_turn` ne désigne rien), puis l'obligation
/// d'attaquer (E8/2.23.2, 2.1, FAQ A92, A93) : tant qu'une Unit obligée a une attaque qu'`AttackRules` accepte, le
/// tour ne passe pas. Extrait du jugement pour que l'offre de la Main Phase appelle la MÊME version du refus
/// (fiche 4.1) ; `Ok(None)` quand `pass_turn` est dans l'offre.
pub(super) fn refusal(question: &Question, seat: i64, action: &LegalAction) -> Result<Option<ActionVerdict>, Guard> {
    if !action.designates().is_empty() {
        return Ok(Some(ActionVerdict::refuse(
            ActionKind::PassTurn.rule(),
            format!("`pass_turn` designates 0 piece(s), not {}.", action.designates().len()),
        )));
    }
    let obliged = obliged(question, seat)?;
    // Fiche 3.12 : la première attaque candidate d'une Unit obligée qu'`AttackRules` accepte refuse le tour ;
    // `refusal()` n'est demandé que pour une Unit obligée, comme le `&&` du PHP.
    for attack in super::attack_rules::candidates(question.state(), seat) {
        let attacker = &attack.designates()[0];
        if obliged.contains(attacker) && super::attack_rules::refusal(question, seat, &attack)?.is_none() {
            return Ok(Some(ActionVerdict::refuse(
                "2.1",
                format!("{attacker} must attack this turn if it can, and it can."),
            )));
        }
    }

    Ok(None)
}
