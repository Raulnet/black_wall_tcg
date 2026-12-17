//! `Request\Turn\SellRules` (fiche 3.6) : `sell_for_turn` — 8.11 : « reveal a card from your hand with a Sell Tag in
//! the top-left corner, then sell it », une fois par tour (8.11.1), depuis la main (11.12.2), une carte qui porte une
//! Sell Tag (3.12.1). Vendre ne coûte rien.
//!
//! <a id="sans-l-offre-entiere"></a>
//! **Pourquoi `sell_for_turn` se juge sans l'offre entière de la Main Phase.** En PHP, les candidats de `SellRules`
//! sont toutes les cartes de la main, et l'offre garde ceux que `refusal()` ne refuse pas ; une action absente de
//! l'offre est jugée par la PREMIÈRE règle dont `kinds()` contient son genre, `SellRules` seule pour ce genre. Donc :
//! `refusal()` rend `null` ⇔ l'action est dans l'offre (son identifiant relu est le sien, `LegalAction::parse` relisant
//! l'identifiant à l'identique) ⇔ elle est acceptée ; sinon le verdict est ce refus. Aucune autre règle de la Main
//! Phase n'y prend part : c'est le seul genre de la demande que ce port juge entier sans construire l'`Offer`.

use std::sync::LazyLock;

use super::index;
use crate::cards::CardBook;
use crate::pay::SellTags;
use crate::referee::NotPorted;
use crate::request::{ActionKind, ActionVerdict, LegalAction};
use crate::state::GameState;

/// Les cartes suivies (`data/cards.json`, le même export que lit le PHP), lues une fois par processus au premier
/// usage ; `None` si l'export ne se lit pas (`cards_contract.rs` le tient lisible).
static CARDS: LazyLock<Option<CardBook>> = LazyLock::new(|| CardBook::tracked().ok());

/// Le verdict de `sell_for_turn` à la demande `main_phase` du siège `seat` (déjà vérifié : c'est le siège demandé).
pub(crate) fn judge(state: &GameState, seat: i64, action: LegalAction) -> Result<ActionVerdict, NotPorted> {
    let cards = CARDS
        .as_ref()
        .ok_or_else(|| NotPorted::new("une vente quand l'export suivi des cartes ne se lit pas".to_owned()))?;
    Ok(match refusal(state, seat, &action, cards)? {
        Some(refused) => refused,
        None => ActionVerdict::accept(action),
    })
}

/// `SellRules::refusal()`, ses quatre refus dans l'ordre du PHP : l'arité, une vente déjà faite ce tour, une carte qui
/// n'est pas dans la main, une carte sans Sell Tag. `Err` quand le lecteur des cartes ne sait pas décrire la carte (le
/// PHP lève) : « non porté » plutôt qu'un verdict inventé.
pub(crate) fn refusal(
    state: &GameState,
    seat: i64,
    action: &LegalAction,
    cards: &dyn SellTags,
) -> Result<Option<ActionVerdict>, NotPorted> {
    let designates = action.designates();
    if designates.len() != 1 {
        // `Board::arity($action, 1)`.
        return Ok(Some(ActionVerdict::refuse(
            ActionKind::SellForTurn.rule(),
            format!("`sell_for_turn` designates 1 piece(s), not {}.", designates.len()),
        )));
    }
    let owner = &state.seats[index(seat)];
    if let Some(sold) = &owner.sold_this_turn {
        return Ok(Some(ActionVerdict::refuse(
            "8.11.1",
            format!("Sell for Turn is taken once per turn: seat {seat} sold {sold} this turn."),
        )));
    }
    let wanted = &designates[0];
    // `Board::card($owner, ZoneKind::Hand, …)` : la première carte de la main qui porte cette identité.
    let Some(card) = owner.zones.hand.iter().find(|card| &card.id == wanted) else {
        return Ok(Some(ActionVerdict::refuse(
            "11.12.2",
            format!("{wanted} is not in the hand of seat {seat}: a card is sold for turn from the hand."),
        )));
    };
    let sell_tag = cards
        .sell_tag(&card.card)
        .map_err(|why| NotPorted::new(format!("la Sell Tag d'une carte que le lecteur refuse ({why})")))?;
    if !sell_tag {
        return Ok(Some(ActionVerdict::refuse(
            "3.12.1",
            format!("{} has no Sell Tag.", card.id),
        )));
    }

    Ok(None)
}
