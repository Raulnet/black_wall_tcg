//! Les invariants de l'état (cyberpunk E11/2.2) : ce que tout état d'une partie doit tenir, quelle que soit la règle
//! qui l'a produit — le portage de `Game/State/GameStateInvariants.php` et des trois classes qu'il appelle,
//! `RequestInvariants`, `TurnInvariants` et `EffectInvariants`.
//!
//! Deux fonctions publiques, comme les deux méthodes publiques du PHP :
//!
//! - [`violations`] — `GameStateInvariants::violations($state)` : lit UN état ;
//! - [`conservation`] — `GameStateInvariants::conservation($origin, $state)` : compare deux états d'une même partie.
//!
//! Chacune rend la liste des invariants rompus, UNE ligne par invariant rompu, **dans l'ordre où le PHP les écrit et
//! avec son message mot pour mot** ; une liste vide dit que l'état tient. Comme le PHP, elles signalent et ne réparent
//! rien. Elles ne lisent que l'état : ni carte, ni CardAst, ni déclaration.
//!
//! **Où le moteur les appelle** : comme en PHP, jamais à la relecture d'un état ni par une route. Le PHP ne les vérifie
//! que sur l'origine d'une partie (`CyberpunkSessionSetup::assertValid()`, avant d'écrire le snapshot 0) et dans ses
//! tests ; le Rust n'a pas encore de mise en place (fiche 3.1), il les expose donc aux tests et à l'exécutable
//! `invariant-corpus`, et la fiche 3.1 les appellera au même endroit que le PHP.
//!
//! Chaque ligne de message est un [`Violation`] : le texte du PHP et l'[`Invariant`] qui l'a écrite. L'invariant
//! nomme la place du PHP qui écrit ce message (un `$violations[] = …` ou un `return ['…']`) : c'est ce qui se compte
//! (65, autant que de places dans les quatre fichiers PHP) et ce que les tests vérifient un par un.

mod effect;
mod game;
mod request;
mod turn;

use serde::Serialize;

use crate::state::{CardInstance, GameState, SeatState};

/// Déclare l'`enum` des invariants, sa liste complète `ALL` et l'identifiant de chacun, en une fois.
///
/// En PHP, un invariant n'a pas de nom : c'est une ligne de code qui écrit un message. Ici chaque ligne reçoit une
/// variante, son identifiant (celui du vecteur de test `invariants-vector.json`) et la place du PHP qu'elle porte.
macro_rules! invariants {
    ($($variant:ident => $id:literal, $php:literal;)+) => {
        /// Un invariant de l'état : une place du PHP qui écrit un message de violation.
        #[derive(Debug, Clone, Copy, PartialEq, Eq, Hash)]
        pub enum Invariant {
            $($variant,)+
        }

        impl Invariant {
            /// Tous les invariants, dans l'ordre des fichiers PHP.
            pub const ALL: &'static [Invariant] = &[$(Invariant::$variant,)+];

            /// L'identifiant de l'invariant, celui que le vecteur de test nomme.
            pub fn id(self) -> &'static str {
                match self {
                    $(Invariant::$variant => $id,)+
                }
            }

            /// Le fichier et la ligne du PHP qui écrivent ce message.
            pub fn php(self) -> &'static str {
                match self {
                    $(Invariant::$variant => $php,)+
                }
            }
        }
    };
}

invariants! {
    // GameStateInvariants.php
    IdentityTwice => "identity_twice", "GameStateInvariants.php:40";
    CardLeft => "card_left", "GameStateInvariants.php:68";
    CardChanged => "card_changed", "GameStateInvariants.php:70";
    CardFromNowhere => "card_from_nowhere", "GameStateInvariants.php:74";
    CardReadiness => "card_readiness", "GameStateInvariants.php:100";
    CardFaceUpHidden => "card_face_up_hidden", "GameStateInvariants.php:104";
    PileFaceDown => "pile_face_down", "GameStateInvariants.php:112";
    PileOwner => "pile_owner", "GameStateInvariants.php:115";
    FixedDieOwner => "fixed_die_owner", "GameStateInvariants.php:133";
    FixedDieValue => "fixed_die_value", "GameStateInvariants.php:136";
    SixDice => "six_dice", "GameStateInvariants.php:168";
    BeforeFirstTurn => "before_first_turn", "GameStateInvariants.php:182";
    TurnFields => "turn_fields", "GameStateInvariants.php:186";
    FirstTurnFirstPlayer => "first_turn_first_player", "GameStateInvariants.php:192";
    // TurnInvariants.php
    LagOutside => "lag_outside", "TurnInvariants.php:58";
    EquippedOutside => "equipped_outside", "TurnInvariants.php:74";
    EquippedHolderMissing => "equipped_holder_missing", "TurnInvariants.php:77";
    EquippedToEquipped => "equipped_to_equipped", "TurnInvariants.php:79";
    EquippedFaceDownLegend => "equipped_face_down_legend", "TurnInvariants.php:81";
    EquippedLags => "equipped_lags", "TurnInvariants.php:84";
    ActionsBeforeFirstTurn => "actions_before_first_turn", "TurnInvariants.php:97";
    SoldNotOwn => "sold_not_own", "TurnInvariants.php:100";
    EddiesFaceUp => "eddies_face_up", "TurnInvariants.php:105";
    CalledNotOwn => "called_not_own", "TurnInvariants.php:110";
    AttackOutsideMain => "attack_outside_main", "TurnInvariants.php:124";
    AttackerNotInField => "attacker_not_in_field", "TurnInvariants.php:130";
    TargetNotInField => "target_not_in_field", "TurnInvariants.php:133";
    FightOrSteal => "fight_or_steal", "TurnInvariants.php:137";
    ChosenOutsideSteal => "chosen_outside_steal", "TurnInvariants.php:150";
    ChosenTwice => "chosen_twice", "TurnInvariants.php:158";
    EmptyFixerTurns => "empty_fixer_turns", "TurnInvariants.php:172";
    OvertimeTooSoon => "overtime_too_soon", "TurnInvariants.php:179";
    EndedAsks => "ended_asks", "TurnInvariants.php:194";
    OvertimeWin => "overtime_win", "TurnInvariants.php:197";
    TieNotEmptyDeck => "tie_not_empty_deck", "TurnInvariants.php:200";
    StepOutsidePhase => "step_outside_phase", "TurnInvariants.php:214";
    // RequestInvariants.php
    TurnRequestBeforeTurn => "turn_request_before_turn", "RequestInvariants.php:44";
    SetupRequestInTurn => "setup_request_in_turn", "RequestInvariants.php:61";
    FirstOrSecondDecided => "first_or_second_decided", "RequestInvariants.php:68";
    MulliganUndecided => "mulligan_undecided", "RequestInvariants.php:71";
    RollInEmptyFixer => "roll_in_empty_fixer", "RequestInvariants.php:82";
    RollInBeforeDraw => "roll_in_before_draw", "RequestInvariants.php:85";
    MainPhaseInAttack => "main_phase_in_attack", "RequestInvariants.php:96";
    ReactOutsideStep => "react_outside_step", "RequestInvariants.php:107";
    ReactToAttacker => "react_to_attacker", "RequestInvariants.php:110";
    StealOutsideStep => "steal_outside_step", "RequestInvariants.php:121";
    StealToDefender => "steal_to_defender", "RequestInvariants.php:125";
    StealNothingLeft => "steal_nothing_left", "RequestInvariants.php:128";
    ChoiceWithoutResolution => "choice_without_resolution", "RequestInvariants.php:143";
    OrderWhileResolving => "order_while_resolving", "RequestInvariants.php:150";
    OrderFewerThanTwo => "order_fewer_than_two", "RequestInvariants.php:152";
    ReplacementsNotSeveral => "replacements_not_several", "RequestInvariants.php:174";
    RequestOutsidePhase => "request_outside_phase", "RequestInvariants.php:183";
    RequestToNonTurnPlayer => "request_to_non_turn_player", "RequestInvariants.php:191";
    // EffectInvariants.php
    EffectBeforeFirstTurn => "effect_before_first_turn", "EffectInvariants.php:45";
    PendingOutOfOrder => "pending_out_of_order", "EffectInvariants.php:64";
    ResolvingStillPending => "resolving_still_pending", "EffectInvariants.php:70";
    RankedBeyondSequence => "ranked_beyond_sequence", "EffectInvariants.php:73";
    ResolverIdle => "resolver_idle", "EffectInvariants.php:76";
    SourceNotInGame => "source_not_in_game", "EffectInvariants.php:133";
    NamedNotInGame => "named_not_in_game", "EffectInvariants.php:154";
    TurnActionWhileBusy => "turn_action_while_busy", "EffectInvariants.php:179";
    LastingOutlived => "lasting_outlived", "EffectInvariants.php:189";
    DelayedOutlived => "delayed_outlived", "EffectInvariants.php:200";
    MarkTwiceOrStale => "mark_twice_or_stale", "EffectInvariants.php:219";
}

/// Une ligne de violation : le message du PHP, mot pour mot, et l'invariant qui l'a écrite.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct Violation {
    pub invariant: Invariant,
    pub message: String,
}

/// Une violation, plus court à écrire.
pub(crate) fn broken(invariant: Invariant, message: String) -> Violation {
    Violation { invariant, message }
}

/// `GameStateInvariants::violations($state)` : une ligne par invariant rompu, vide quand l'état tient.
pub fn violations(state: &GameState) -> Vec<Violation> {
    let mut found = game::violations(state);
    found.extend(request::violations(state));
    found.extend(turn::violations(state));
    found.extend(effect::violations(state));
    found
}

/// `GameStateInvariants::conservation($origin, $state)` : les cartes de l'origine sont celles de l'état, chacune la
/// même carte au même propriétaire (1.7.3).
pub fn conservation(origin: &GameState, state: &GameState) -> Vec<Violation> {
    game::conservation(origin, state)
}

/// Les messages seuls, la forme que rend le PHP (`list<string>`).
pub fn messages(found: &[Violation]) -> Vec<String> {
    found.iter().map(|one| one.message.clone()).collect()
}

/// Une zone de cartes d'un siège, avec son nom PHP (`ZoneKind::$value`).
pub(crate) type CardZone<'a> = (&'static str, &'a [CardInstance]);

/// `ZoneKind::cardZones()` d'un siège : les sept zones de cartes dans l'ordre des `case` de l'enum PHP (les deux zones
/// de dés, `fixer` et `gig`, retirées).
pub(crate) fn card_zones(seat: &SeatState) -> [CardZone<'_>; 7] {
    let zones = &seat.zones;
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

/// `SeatState::allCards()` : toutes les cartes d'un siège, zone après zone dans l'ordre de [`card_zones`].
pub(crate) fn all_cards(seat: &SeatState) -> impl Iterator<Item = &CardInstance> {
    card_zones(seat).into_iter().flat_map(|(_, cards)| cards.iter())
}

/// `SeatState::zoneOf($cardId)` : la première zone de cartes qui tient cette identité.
pub(crate) fn zone_of(seat: &SeatState, card_id: &str) -> Option<&'static str> {
    card_zones(seat)
        .into_iter()
        .find(|(_, cards)| cards.iter().any(|card| card.id == card_id))
        .map(|(zone, _)| zone)
}

/// `$state->seat($index)` : le siège `0` ou `1` (le contrat d'état vérifie déjà qu'il n'y en a pas d'autre).
pub(crate) fn seat(state: &GameState, index: i64) -> &SeatState {
    &state.seats[index as usize]
}

/// La valeur PHP d'un `enum` du vocabulaire (`$kind->value`) : la chaîne que `serde` écrit, qui est celle du PHP.
pub(crate) fn value<T: Serialize>(word: &T) -> String {
    match serde_json::to_value(word) {
        Ok(serde_json::Value::String(text)) => text,
        _ => unreachable!("un mot du vocabulaire s'écrit en chaîne"),
    }
}

/// `HeldCards::of($state)` : la carte d'un Program en cours de jeu (4.14.2), tenue par ses seuls effets — la source
/// d'un effet sans zone et absente de toutes les zones, face visible. Dans l'ordre des effets, une identité une fois.
pub(crate) fn held_cards(state: &GameState) -> Vec<CardInstance> {
    let in_areas = |id: &str| state.seats.iter().any(|seat| all_cards(seat).any(|card| card.id == id));
    let mut held: Vec<CardInstance> = Vec::new();
    for effect in instances(state) {
        let source = &effect.source;
        if source.zone.is_none() && !in_areas(&source.id) {
            let card = CardInstance {
                id: source.id.clone(),
                card: source.card.as_str().into(),
                owner: source.owner,
                face_up: true,
                state: None,
                lag: false,
                equipped_to: None,
            };
            // `$held[$id] = …` : une identité déjà vue garde sa place et prend la dernière valeur.
            match held.iter_mut().find(|one| one.id == card.id) {
                Some(slot) => *slot = card,
                None => held.push(card),
            }
        }
    }
    held
}

/// `Effects::instances()` : les effets en attente dans leur ordre d'arrivée, puis celui qui se résout, puis celui
/// qu'un remplacement a suspendu.
pub(crate) fn instances(state: &GameState) -> Vec<&crate::state::EffectInstance> {
    let effects = &state.effects;
    let mut all: Vec<&crate::state::EffectInstance> = effects.pending.iter().collect();
    all.extend(effects.resolving.iter().map(|resolution| &resolution.effect));
    all.extend(effects.suspended.iter().map(|resolution| &resolution.effect));
    all
}

/// `Effects::busy()` : un effet attend ou se résout.
pub(crate) fn busy(state: &GameState) -> bool {
    !state.effects.pending.is_empty() || state.effects.resolving.is_some()
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn soixante_cinq_invariants_aux_identifiants_distincts() {
        let mut ids: Vec<&str> = Invariant::ALL.iter().map(|one| one.id()).collect();
        assert_eq!(ids.len(), 65);
        ids.sort_unstable();
        ids.dedup();
        assert_eq!(ids.len(), 65, "deux invariants partagent un identifiant");
    }
}
