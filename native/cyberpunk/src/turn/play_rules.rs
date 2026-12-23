//! `Request\Turn\PlayRules` — jouer une carte de la main (8.13, 11.7), porté pour `play_unit` (fiche 3.7),
//! `play_gear` (fiche 3.8) et `play_program` (fiche 3.9), et une Legend du Legends area au field (fiche 3.11,
//! [`legend_refusal`]).
//!
//! **Le verdict ne dépend pas de l'offre entière.** En PHP, l'offre de `play_unit` est faite d'un candidat par Unit de
//! la main (`candidates()`), gardé quand `refusal()` rend `null` ; et une réponse absente de l'offre est jugée par ce
//! même `refusal()` (la `\Closure` de `TurnOffer`). Aucune autre règle de la Main Phase n'ajoute ni ne retire un
//! `play_unit` : « dans l'offre » équivaut à « `refusal()` rend `null` ». Il en va de même de `play_gear` (fiche 3.8) :
//! ses candidats sont chaque Gear de la main croisé avec chaque porteur (`holders()`), et `refusal()` refuse
//! justement un porteur qui n'en est pas un. Ce port rend donc le verdict du PHP sans
//! calculer l'offre ([le patron de la 3.5](super::pass_rules)).
//!
//! Les refus, dans l'ordre de `PlayRules::refusal()` pour une carte de la main :
//!
//! | Refus | Règle | Message (celui du PHP) |
//! |---|---|---|
//! | l'arité (`Board::arity`, une désignation ; deux pour un Gear) | celle du genre (`4.6`) | « `play_unit` designates 1 piece(s), not N. » |
//! | la carte n'est pas dans la main du siège | `11.7.2` | « X is not in the hand of seat N: a card is played from the hand. » |
//! | la carte n'est pas du type du genre | celle du genre | « X is a Gear, not a Unit. » |
//! | le porteur d'un Gear n'est pas au terrain ni au Legends area du siège | `4.10.2` | « X is in the hand area: a Gear is equipped only to a card of the field or the Legends area. » ([`super::gear`]) |
//! | le porteur d'un Gear n'est pas une Unit ni une Legend face visible du siège | `4.10.1` | « X is not a friendly Unit nor a friendly face-up Legend of seat N. » |
//! | un coût `null` | `3.11.2.1` | « X has a null cost, which cannot be paid. » |
//! | le coût ne se paie pas en entier | `11.1.2` | [`Payment::shortfall`] |
//!
//! <a id="le-cout"></a>
//! **Le coût** est celui que `ProgramCost::of()` rend (`PlayRules.php` l. 117, `PlayACard.php` l. 92) : le coût
//! imprimé, changé par les lignes de la carte elle-même (`costChanges`, « Play this Unit for -1 €$ for each … »,
//! conditions lues debout) puis par une ligne persistante d'une autre carte (`Gestures::playCost()`, « Play your
//! first … each turn for -N €$ », et « your next Program » pour un Program) — portés depuis la fiche 3.25 par
//! [`crate::effect::persistent::program_cost`].

use crate::cards::ast::CardType;
use crate::cards::{CardBook, CardKey, CardName, Characteristics};
use crate::effect::persistent::Question;
use crate::pay::Payment;
use crate::referee::NotPorted;
use crate::request::{ActionKind, ActionVerdict, LegalAction};
use crate::state::{CardInstance, GameState};

use super::index;

/// Le genre d'action et le type de carte qu'il joue de la main — `match ($action->kind)` de `refusal()`.
pub(super) fn hand_type(kind: ActionKind) -> Option<CardType> {
    match kind {
        ActionKind::PlayUnit => Some(CardType::Unit),
        ActionKind::PlayGear => Some(CardType::Gear),
        ActionKind::PlayProgram => Some(CardType::Program),
        _ => None,
    }
}

/// `CardType::$value` du PHP : le type tel que le corpus l'écrit.
pub(crate) fn type_name(card_type: CardType) -> &'static str {
    match card_type {
        CardType::Unit => "Unit",
        CardType::Legend => "Legend",
        CardType::Gear => "Gear",
        CardType::Program => "Program",
    }
}

/// Le livre des cartes suivies ([`super::cards`]), « non porté » quand l'export ne se lit pas.
pub(crate) fn book() -> Result<&'static CardBook, NotPorted> {
    super::cards().ok_or_else(|| NotPorted::new("le jeu quand l'export suivi des cartes ne se lit pas".to_owned()))
}

/// `$this->cards->characteristics($slug)` : ce que le moteur lit d'une carte, ou « non porté » quand le corpus suivi ne
/// la décrit pas (le PHP lève).
pub(crate) fn characteristics<K: CardKey + ?Sized>(slug: &K) -> Result<&'static Characteristics, NotPorted> {
    let book = book()?;
    let card = book
        .card_of(slug)
        .ok_or_else(|| NotPorted::new(format!("la carte `{}`, absente du corpus suivi", slug.slug())))?;
    card.characteristics()
        .map_err(|error| NotPorted::new(format!("la carte `{}` ({error})", slug.slug())))
}

/// `PlayRules::refusal()` pour une carte de la main du siège `seat` : `Ok(None)` quand l'action est dans l'offre,
/// `Ok(Some(refus))` sinon, `Err` quand le verdict demande une règle que ce port n'a pas.
pub(crate) fn refusal(
    question: &Question,
    seat: i64,
    action: &LegalAction,
) -> Result<Option<ActionVerdict>, NotPorted> {
    let state = question.state();
    let Some(wanted) = hand_type(action.kind()) else {
        // Défensif : l'offre et le jugement ne dispatchent que les quatre actions jouées depuis la main,
        // `hand_type` les couvre toutes (review 4.1 : aucun refus ne nomme sa fiche).
        return Err(NotPorted::new(format!(
            "le jugement de `{}` : aucune règle de jeu depuis la main ne le juge",
            action.kind().as_str()
        )));
    };
    let arity = if wanted == CardType::Gear { 2 } else { 1 };
    if action.designates().len() != arity {
        return Ok(Some(ActionVerdict::refuse(
            action.kind().rule(),
            format!(
                "`{}` designates {arity} piece(s), not {}.",
                action.kind().as_str(),
                action.designates().len()
            ),
        )));
    }
    let id = &action.designates()[0];
    let owner = &state.seats[index(seat)];
    let Some(card) = in_hand(&owner.zones.hand, id) else {
        return Ok(Some(ActionVerdict::refuse(
            "11.7.2",
            format!("{id} is not in the hand of seat {seat}: a card is played from the hand."),
        )));
    };
    let printed = characteristics(&card.card)?;
    if printed.card_type != wanted {
        return Ok(Some(ActionVerdict::refuse(
            action.kind().rule(),
            format!(
                "{id} is a {}, not a {}.",
                type_name(printed.card_type),
                type_name(wanted)
            ),
        )));
    }
    if wanted == CardType::Gear
        && let Some(refused) = super::gear::holder_refusal(owner, &action.designates()[1])
    {
        return Ok(Some(refused)); // fiche 3.8 : `PlayRules::holder()`, avant le coût
    }
    let Some(printed_cost) = printed.cost else {
        return Ok(Some(ActionVerdict::refuse(
            "3.11.2.1",
            format!("{id} has a null cost, which cannot be paid."),
        )));
    };
    let cost = cost(question, seat, &card.card, printed_cost)?;

    Payment::new(question.book())
        .shortfall(owner, cost, id, None)
        .map_err(|error| NotPorted::new(format!("le paiement ({error})")))
}

/// `ProgramCost::of()` : les €$ à payer pour jouer `slug` de la main du siège `seat`, son coût imprimé `printed`
/// (11.1.2) — porté depuis la fiche 3.25 par [`crate::effect::persistent::program_cost`] : les changements de coût
/// de la carte elle-même (lignes exécutées, conditions lues debout, « for each » compté), puis les lignes
/// persistantes des autres cartes (`Gestures::playCost()`).
pub(crate) fn cost(question: &Question, seat: i64, slug: &CardName, printed: i64) -> Result<i64, NotPorted> {
    crate::effect::persistent::program_cost(question, seat, slug, printed)
}

/// `PlayRules::refusal()` pour `play_legend` (fiche 3.11) — 4.5 : une Legend FACE VISIBLE du Legends area jouée au
/// field comme une Unit, jamais une à coût `null` (4.5.3), jamais une face cachée (5.7.4.1, ADR 0694 : son joueur ne
/// peut pas la regarder, l'offre le dirait). Ses refus, dans l'ordre du PHP : l'arité, une carte qui n'est pas une
/// Legend du Legends area du siège (ou qui y est un Gear équipé), une Legend face cachée, un coût `null`, un coût
/// qui ne se paie pas en entier — **la Legend elle-même exclue des payeurs** (`$except`, fiche E8/1.5). Le coût est
/// l'imprimé seul : `PlayRules::legend()` ne passe ni par `ProgramCost` ni par `Gestures`, contrairement à une carte
/// de la main. `Err` quand le lecteur des cartes ne sait pas décrire la Legend (le PHP lève).
///
/// Jugé sans l'offre entière comme une carte de la main : les candidats de `play_legend` sont les corps du Legends
/// area (`PlayRules::candidates()`), gardés quand `refusal()` rend `null`, et `PlayRules` est la seule règle de ce
/// genre — « dans l'offre » équivaut à « pas de refus ».
pub(crate) fn legend_refusal(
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
    let owner = &state.seats[index(seat)];
    let wanted = &designates[0];
    let Some(legend) =
        super::call_rules::legend(&owner.zones.legends, wanted).filter(|card| card.equipped_to.is_none())
    else {
        return Ok(Some(ActionVerdict::refuse(
            "4.5",
            format!("{wanted} is not a Legend of the Legends area of seat {seat}."),
        )));
    };
    if !legend.face_up {
        return Ok(Some(ActionVerdict::refuse(
            "5.7.4.1",
            format!(
                "{wanted} is face down: a Legend is played to the field face up only, its player not knowing it (ADR 0694)."
            ),
        )));
    }
    let printed = characteristics(&legend.card)?;
    let Some(printed_cost) = printed.cost else {
        return Ok(Some(ActionVerdict::refuse(
            "4.5.3",
            format!("{wanted} has a null cost: it cannot be played to the field."),
        )));
    };

    Payment::new(book()?)
        .shortfall(owner, printed_cost, wanted, Some(wanted.as_str()))
        .map_err(|why| NotPorted::new(format!("la Sell Tag d'une Legend que le lecteur refuse ({why})")))
}

/// `Board::card($owner, ZoneKind::Hand, $id)`.
pub(super) fn in_hand<'a>(hand: &'a [CardInstance], id: &str) -> Option<&'a CardInstance> {
    hand.iter().find(|card| card.id == id)
}

/// `SeatState::allCards()` : chaque carte du siège, dés exclus.
pub(super) fn all_cards(seat: &crate::state::SeatState) -> impl Iterator<Item = &CardInstance> {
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
    .into_iter()
    .flatten()
}
