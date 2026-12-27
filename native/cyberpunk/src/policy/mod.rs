//! Les politiques d'un siège CPU (cyberpunk E11/3.17) : le comportement `baseline` porté à l'identique du PHP
//! (`Game/Policy/` du moteur PHP retiré, ADR 0816). Une politique lit une VUE — la demande ouverte et la liste de
//! ses actions légales, [`Offer`] — et rend l'identifiant de l'une d'elles avec son propre nom. Elle ne lit jamais
//! l'état : aucune zone, aucune main, aucune graine (ADR 0065). **Deux exceptions**, qui ne sont pas des politiques de cette
//! table : `random` (E12/2.3) reçoit l'état pour en tirer son hasard, et n'y lit que la graine ; `mcts` (E15/3.1) en bâtit la
//! vue de son siège et les deux listes, et ne lit qu'elles.
//!
//! | Rust | PHP |
//! |---|---|
//! | [`PolicyName`] | `PolicyName` : la liste fermée des politiques, ce à quoi chacune répond |
//! | [`PolicyAnswer`] | `PolicyAnswer` : l'identifiant choisi et le nom de CE QUI a répondu |
//! | [`SeatPolicy`] | `SeatPolicy` : le contrat d'une politique — `name()`, `choose()` |
//! | [`RankKey`] | `OrderedPolicy` (module privé `ordered`) : ce que les politiques qui suivent un ordre partagent — `check()`, `first()`, `none()` |
//! | [`FirstServed`] | `FirstServed` : la première action servie (l'ordre de l'offre EST l'ordre) |
//! | [`FirstDie`] | `FirstDie` : le premier dé dans l'ordre des dés (moins de faces d'abord, puis le siège) |
//! | [`HighestNumber`] | `HighestNumber` : le plus grand nombre offert, lu de sa désignation |
//! | [`SellCallPlayActivateAttackPass`] | `SellCallPlayActivateAttackPass` : l'ordre écrit de la Main Phase |
//! | [`GivesAnswer`] | `GivesAnswer` : l'aveu qui rend toujours la même réponse |
//! | [`SeatProfile`] | `SeatProfile` : un profil COMPLET, une politique par genre de demande |
//! | [`CpuBehaviour`] | `CpuBehaviour` : la liste fermée des comportements (`baseline` par défaut) |
//! | [`Respondent`] | `CpuBehaviour::answer()` : ce qui répond pour un siège, son profil, le tirage de `random` ou la recherche de `mcts` |
//! | [`CpuSeats`] | aucun : les comportements des deux sièges d'une partie et la recherche de ceux qui cherchent (E15/3.1) |
//! | `searched` (module privé) | aucun : la réponse de `mcts` (E15/3.1) |
//! | `random_legal_action` (module privé) | `RandomLegalAction` : une action légale tirée par la graine et l'état |
//! | [`NoPolicyForRequest`] | `NoPolicyForRequest` : un comportement interrogé sur une demande sans politique |
//! | [`UnknownCpuBehaviour`] | `UnknownCpuBehaviour` : un nom hors de la liste fermée |

mod answer;
mod behaviour;
mod first_die;
mod first_served;
mod gives_answer;
mod highest_number;
mod ordered;
mod profile;
mod random_legal_action;
mod searched;
mod seats;
mod sell_call_play_activate_attack_pass;

use std::fmt;

pub use answer::{MCTS, ONLY_LEGAL_ACTION, PolicyAnswer, RANDOM_LEGAL_ACTION, Score};
pub use behaviour::{CpuBehaviour, NoPolicyForRequest, Respondent, UnknownCpuBehaviour};
pub use first_die::FirstDie;
pub use first_served::FirstServed;
pub use gives_answer::GivesAnswer;
pub use highest_number::HighestNumber;
pub use ordered::RankKey;
pub use profile::SeatProfile;
pub(crate) use random_legal_action::random_place;
pub use searched::seed as search_seed;
pub use seats::CpuSeats;
pub use sell_call_play_activate_attack_pass::SellCallPlayActivateAttackPass;

use super::request::{ActionKind, Offer, RequestKind};

/// `PolicyName` — le vocabulaire fermé des politiques d'un siège de ce plugin, le nom qu'une réponse CPU porte dans
/// `session_decisions.decided_by`.
///
/// **Chacune est un AVEU NOMMÉ** (ADR 0663, ADR 0693, ADR 0065) : aucun score, aucun seuil, aucun nombre choisi.
/// Deux formes :
///
/// - **l'aveu qui rend toujours la même réponse**, nommé d'après elle ([`PolicyName::gives`], [`GivesAnswer`]) :
///   `go_first` (7.5.2), `keep_hand` (7.9.2), `end_react_step` (9.12 — `baseline` ne réagit jamais),
///   `apply_effect` ;
/// - **la première action légale dans un ordre écrit dans la politique** (ADR 0693), nommé d'après cet ordre puisqu'il
///   rend plus d'une réponse : `roll_smallest_gig` (8.6.5.1, [`FirstDie`]), `steal_first_gig` (11.5.1.4.2,
///   [`FirstDie`]) et `sell_call_play_activate_attack_pass` (8.10, [`SellCallPlayActivateAttackPass`]),
///   `highest_number` (10.31.3, [`HighestNumber`]) et, dans l'ordre que le moteur sert une demande d'effet
///   (ADR 0698, [`FirstServed`]), `first_targets` (10.31.2), `first_option` (10.31), `first_arrived_effect` (10.12)
///   et, par E8/2.23.4, son jumeau pour les remplacements `first_met_replacement` (10.28.1, 10.28.2).
///
/// `apply_effect` (2.1.1) est un aveu de la première forme : `baseline` applique tout effet optionnel (ADR 0698).
#[derive(Debug, Clone, Copy, PartialEq, Eq, Hash)]
pub enum PolicyName {
    GoFirst,
    KeepHand,
    RollSmallestGig,
    SellCallPlayActivateAttackPass,
    EndReactStep,
    StealFirstGig,
    ApplyEffect,
    FirstTargets,
    FirstOption,
    HighestNumber,
    FirstArrivedEffect,
    FirstMetReplacement,
}

impl PolicyName {
    /// Tous les noms, dans l'ordre des `case` du PHP (`PolicyName::cases()`).
    pub const ALL: &'static [PolicyName] = &[
        PolicyName::GoFirst,
        PolicyName::KeepHand,
        PolicyName::RollSmallestGig,
        PolicyName::SellCallPlayActivateAttackPass,
        PolicyName::EndReactStep,
        PolicyName::StealFirstGig,
        PolicyName::ApplyEffect,
        PolicyName::FirstTargets,
        PolicyName::FirstOption,
        PolicyName::HighestNumber,
        PolicyName::FirstArrivedEffect,
        PolicyName::FirstMetReplacement,
    ];

    /// La chaîne du nom — `$name->value`.
    pub fn as_str(self) -> &'static str {
        match self {
            PolicyName::GoFirst => "go_first",
            PolicyName::KeepHand => "keep_hand",
            PolicyName::RollSmallestGig => "roll_smallest_gig",
            PolicyName::SellCallPlayActivateAttackPass => "sell_call_play_activate_attack_pass",
            PolicyName::EndReactStep => "end_react_step",
            PolicyName::StealFirstGig => "steal_first_gig",
            PolicyName::ApplyEffect => "apply_effect",
            PolicyName::FirstTargets => "first_targets",
            PolicyName::FirstOption => "first_option",
            PolicyName::HighestNumber => "highest_number",
            PolicyName::FirstArrivedEffect => "first_arrived_effect",
            PolicyName::FirstMetReplacement => "first_met_replacement",
        }
    }

    /// Le nom que nomme une chaîne — `PolicyName::tryFrom()` : `None` hors de la liste.
    pub fn parse(value: &str) -> Option<PolicyName> {
        PolicyName::ALL.iter().copied().find(|name| name.as_str() == value)
    }

    /// L'unique réponse que cette politique donne quelle que soit l'offre, `None` pour une politique qui suit un
    /// ordre — `PolicyName::gives()`.
    pub fn gives(self) -> Option<ActionKind> {
        match self {
            PolicyName::GoFirst => Some(ActionKind::GoFirst),
            PolicyName::KeepHand => Some(ActionKind::KeepHand),
            PolicyName::EndReactStep => Some(ActionKind::EndReactStep),
            PolicyName::ApplyEffect => Some(ActionKind::ApplyEffect),
            PolicyName::RollSmallestGig
            | PolicyName::SellCallPlayActivateAttackPass
            | PolicyName::StealFirstGig
            | PolicyName::FirstTargets
            | PolicyName::FirstOption
            | PolicyName::HighestNumber
            | PolicyName::FirstArrivedEffect
            | PolicyName::FirstMetReplacement => None,
        }
    }

    /// L'unique demande à laquelle cette politique répond — `PolicyName::answers()`.
    pub fn answers(self) -> RequestKind {
        match self {
            PolicyName::GoFirst => RequestKind::FirstOrSecond,
            PolicyName::KeepHand => RequestKind::Mulligan,
            PolicyName::RollSmallestGig => RequestKind::RollIn,
            PolicyName::SellCallPlayActivateAttackPass => RequestKind::MainPhase,
            PolicyName::EndReactStep => RequestKind::React,
            PolicyName::StealFirstGig => RequestKind::Steal,
            PolicyName::ApplyEffect => RequestKind::OptionalEffect,
            PolicyName::FirstTargets => RequestKind::ChooseTargets,
            PolicyName::FirstOption => RequestKind::ChooseOption,
            PolicyName::HighestNumber => RequestKind::ChooseNumber,
            PolicyName::FirstArrivedEffect => RequestKind::OrderEffects,
            PolicyName::FirstMetReplacement => RequestKind::OrderReplacements,
        }
    }
}

impl fmt::Display for PolicyName {
    fn fmt(&self, formatter: &mut fmt::Formatter<'_>) -> fmt::Result {
        formatter.write_str(self.as_str())
    }
}

/// `SeatPolicy` — LE contrat d'une politique de siège CPU (ADR 0065) : elle lit une VUE — la demande ouverte et la
/// liste de ses actions légales, [`Offer`] — et rend l'identifiant de l'une d'elles avec son propre nom. Elle ne lit
/// jamais l'état : aucune zone, aucune main, aucune graine. Aucune règle ne la connaît ; la règle juge à nouveau
/// l'identifiant ([`Offer::judge`]).
///
/// Une politique répond à UN genre de demande ([`PolicyName::answers`]) ; on ne lui passe que des offres de ce genre
/// ([`SeatProfile::answer`]), et elle refuse toute autre.
pub trait SeatPolicy: fmt::Debug {
    fn name(&self) -> PolicyName;

    /// @throws lorsque l'offre n'est pas de la demande de cette politique, ou lui manque la réponse qu'elle donne.
    fn choose(&self, offer: &Offer) -> Result<PolicyAnswer, PolicyError>;
}

/// Ce que le PHP refuse du côté des politiques : la `LogicException` d'une offre d'une autre demande, d'une offre qui
/// ne porte pas l'ordre attendu, ou à qui il manque l'action de l'ordre ; le message est celui du PHP.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct PolicyError {
    pub message: String,
}

impl fmt::Display for PolicyError {
    fn fmt(&self, formatter: &mut fmt::Formatter<'_>) -> fmt::Result {
        formatter.write_str(&self.message)
    }
}

impl std::error::Error for PolicyError {}

fn error(message: String) -> PolicyError {
    PolicyError { message }
}
