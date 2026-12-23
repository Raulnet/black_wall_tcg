//! `Request\Turn\CallRules` (fiche 3.10) : `call_legend` — 11.14 : « you pay 1 €$ to flip a face-down Legend
//! face-up », une fois par tour pour le siège (11.14.2, 8.12.1, `calledThisTurn`), une Legend face cachée de SON Legends
//! area (11.14.1.1), et 1 €$ payé en entier (11.1.2). La Legend appelée peut payer son propre appel : une Legend face
//! cachée paie 1 €$ (5.7.2), et rien dans 11.14 ne l'exclut (`CallRules.php`, docblock).
//!
//! <a id="sans-l-offre-entiere"></a>
//! **Pourquoi `call_legend` se juge sans l'offre entière de la Main Phase.** En PHP (`TurnOffer::offer()`), les
//! candidats de `CallRules` sont les Legends du Legends area qui ne sont pas un Gear équipé (`Board::bodies()`), et
//! l'offre garde ceux que `refusal()` ne refuse pas ; une action absente de l'offre est jugée par la PREMIÈRE règle
//! dont `kinds()` contient son genre, `CallRules` seule pour `call_legend`. Or `refusal()` refuse toute carte qui n'est
//! pas au Legends area ou qui y est un Gear équipé : `refusal()` rend `null` ⇔ l'action est un candidat non refusé ⇔
//! elle est dans l'offre ⇔ elle est acceptée ; sinon le verdict est ce refus. Aucune autre règle n'y prend part.
//!
//! <a id="le-cout"></a>
//! **Le coût** (`CallRules.php` l. 77, `CallALegend.php` l. 50) : `CallRules::COST`, 1 €$, que
//! `Gestures::callCost()` met à 0 quand le siège qui appelle est le siège actif et qu'une ligne persistante ACTIVE qu'il
//! contrôle dit « During your turn, you may Call a Legend for free » (E8/2.23.4, FAQ A209). Une telle ligne n'est
//! active que d'une carte face visible de son terrain ou de son Legends area (`Persistents::active()`), et seule une
//! carte du corpus l'imprime (Panam Palmer: Strength Through Family) — lue depuis la fiche 3.25 par
//! [`crate::effect::persistent::call_cost`].

use super::index;
use crate::effect::persistent::Question;
use crate::pay::Payment;
use crate::referee::NotPorted;
use crate::request::{ActionVerdict, LegalAction};
use crate::state::CardInstance;

/// `CallRules::COST` — 11.14.1 : « you pay 1 €$ to flip a face-down Legend face-up ».
const COST: i64 = 1;

/// Le verdict de `call_legend` à la demande `main_phase` du siège `seat` (déjà vérifié : c'est le siège demandé).
pub(crate) fn judge(question: &Question, seat: i64, action: LegalAction) -> Result<ActionVerdict, NotPorted> {
    Ok(match refusal(question, seat, &action)? {
        Some(refused) => refused,
        None => ActionVerdict::accept(action),
    })
}

/// `CallRules::refusal()`, ses quatre refus dans l'ordre du PHP : l'arité, un appel déjà fait ce tour, une carte qui
/// n'est pas une Legend face cachée du Legends area du siège, un coût qui ne se paie pas en entier. `Err` quand le coût
/// pourrait être changé par un effet, ou que le lecteur des cartes ne sait pas décrire une carte qui paierait (le PHP
/// lève) : « non porté » plutôt qu'un verdict inventé.
pub(crate) fn refusal(
    question: &Question,
    seat: i64,
    action: &LegalAction,
) -> Result<Option<ActionVerdict>, NotPorted> {
    let state = question.state();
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
    let owner = &state.seats[index(seat)];
    if let Some(called) = &owner.called_this_turn {
        return Ok(Some(ActionVerdict::refuse(
            "11.14.2",
            format!("A Legend is called once per turn: seat {seat} called {called} this turn."),
        )));
    }
    let wanted = &designates[0];
    let face_down = legend(&owner.zones.legends, wanted).filter(|card| card.equipped_to.is_none() && !card.face_up);
    if face_down.is_none() {
        return Ok(Some(ActionVerdict::refuse(
            "11.14.1.1",
            format!("{wanted} is not a face-down Legend of the Legends area of seat {seat}."),
        )));
    }
    let cost = cost(question, seat)?;
    Payment::new(question.book())
        .shortfall(owner, cost, "Call a Legend", None)
        .map_err(|why| NotPorted::new(format!("la Sell Tag d'une Legend que le lecteur refuse ({why})")))
}

/// `Board::card($owner, ZoneKind::Legends, $id)` : la première carte du Legends area qui porte cette identité.
pub(super) fn legend<'a>(legends: &'a [CardInstance], id: &str) -> Option<&'a CardInstance> {
    legends.iter().find(|card| card.id == id)
}

/// `$this->gestures?->callCost($state, $seat, self::COST) ?? self::COST` — [le coût](self#le-cout) : 1 €$, ou 0 au
/// tour du siège sous une ligne « Call a Legend for free » qui s'applique — portée depuis la fiche 3.25 par
/// [`crate::effect::persistent::call_cost`].
pub(super) fn cost(question: &Question, seat: i64) -> Result<i64, NotPorted> {
    crate::effect::persistent::call_cost(question, seat, COST)
}
