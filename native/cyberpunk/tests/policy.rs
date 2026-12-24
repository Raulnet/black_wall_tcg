//! Les politiques d'un siège CPU (cyberpunk E11/3.17) : le comportement `baseline` porté à l'identique du PHP
//! (`src/Plugin/CyberpunkTCG/Game/Policy/`, ADR 0816). Les cas reprennent les tests PHP
//! (`tests/Plugin/CyberpunkTCG/Game/Policy/`) : les offres y sont construites à la main par [`Offer::new`], comme le
//! PHP les construit par `new Offer(...)` — le moteur PHP fait foi, le Rust le reproduit tel qu'il est.

use engine_cyberpunk::policy::{
    CpuBehaviour, FirstDie, FirstServed, GivesAnswer, HighestNumber, ONLY_LEGAL_ACTION, PolicyName, SeatPolicy,
    SeatProfile, SellCallPlayActivateAttackPass,
};
use engine_cyberpunk::request::{ActionKind, LegalAction, Offer, PendingRequest, RequestKind};

/// Une offre construite à la main — `new Offer(new PendingRequest($seat, $kind), ...)` du PHP.
fn make_offer(seat: i64, kind: RequestKind, ids: &[&str]) -> Offer {
    let actions: Vec<LegalAction> = ids
        .iter()
        .map(|id| LegalAction::parse(id).unwrap_or_else(|| panic!("{id}")))
        .collect();
    Offer::new(PendingRequest { seat, kind }, actions, None).unwrap()
}

fn baseline() -> SeatProfile {
    CpuBehaviour::Baseline.profile().unwrap()
}

// ─── BaselineTest.php ────────────────────────────────────────────────────────────────────────────────────────────────

#[test]
fn baseline_goes_first_to_the_offer_the_engine_makes() {
    let offer = make_offer(1, RequestKind::FirstOrSecond, &["go_first", "go_second"]);
    let answer = baseline().answer(&offer).unwrap();
    assert_eq!(answer.action_id, "go_first");
    assert_eq!(answer.decided_by, "go_first");
    assert!(answer.is_decision());
}

#[test]
fn baseline_keeps_its_hand_to_the_offer_the_engine_makes() {
    for seat in [0, 1] {
        let offer = make_offer(seat, RequestKind::Mulligan, &["keep_hand", "use_mulligan"]);
        let answer = baseline().answer(&offer).unwrap();
        assert_eq!(answer.action_id, "keep_hand");
        assert_eq!(answer.decided_by, "keep_hand");
    }
}

#[test]
fn the_answer_does_not_depend_on_the_order_the_offer_was_built_in() {
    let profile = baseline();
    for kinds in [["go_first", "go_second"], ["go_second", "go_first"]] {
        let offer = make_offer(0, RequestKind::FirstOrSecond, &kinds);
        assert_eq!(profile.answer(&offer).unwrap().action_id, "go_first");
    }
    for kinds in [["keep_hand", "use_mulligan"], ["use_mulligan", "keep_hand"]] {
        let offer = make_offer(0, RequestKind::Mulligan, &kinds);
        assert_eq!(profile.answer(&offer).unwrap().action_id, "keep_hand");
    }
}

#[test]
fn a_policy_never_falls_back_on_the_action_in_first_place() {
    let policy = GivesAnswer::new(PolicyName::GoFirst).unwrap();
    let offer = make_offer(0, RequestKind::FirstOrSecond, &["go_second"]);
    let error = policy.choose(&offer).unwrap_err();
    assert_eq!(
        error.message,
        "The policy `go_first` finds no `go_first` action in the `first_or_second` offer."
    );
}

#[test]
fn a_policy_refuses_the_offer_of_another_request() {
    let policy = GivesAnswer::new(PolicyName::KeepHand).unwrap();
    let offer = make_offer(0, RequestKind::FirstOrSecond, &["go_first", "go_second"]);
    let error = policy.choose(&offer).unwrap_err();
    assert_eq!(
        error.message,
        "The policy `keep_hand` answers a `mulligan` request, not `first_or_second`."
    );
}

#[test]
fn an_offer_of_one_action_is_not_a_decision() {
    let offer = make_offer(1, RequestKind::FirstOrSecond, &["go_second"]);
    let answer = baseline().answer(&offer).unwrap();
    assert_eq!(answer.action_id, "go_second");
    assert_eq!(answer.decided_by, ONLY_LEGAL_ACTION);
    assert!(!answer.is_decision());
}

#[test]
fn a_request_without_a_policy_raises_with_its_name() {
    let profile = SeatProfile::new(
        CpuBehaviour::Baseline,
        vec![Box::new(GivesAnswer::new(PolicyName::GoFirst).unwrap())],
    )
    .unwrap();
    let offer = make_offer(0, RequestKind::Mulligan, &["keep_hand"]);
    let error = profile.answer(&offer).unwrap_err();
    assert_eq!(
        error.message,
        "The behaviour `baseline` has no policy for the `mulligan` request (7.9.2)."
    );
}

#[test]
fn a_profile_refuses_two_policies_for_one_request() {
    let result = SeatProfile::new(
        CpuBehaviour::Baseline,
        vec![
            Box::new(GivesAnswer::new(PolicyName::KeepHand).unwrap()),
            Box::new(GivesAnswer::new(PolicyName::KeepHand).unwrap()),
        ],
    );
    let error = result.unwrap_err();
    assert_eq!(
        error.message,
        "The behaviour `baseline` has two policies for the `mulligan` request."
    );
}

#[test]
fn baseline_has_a_policy_for_every_request_kind() {
    let profile = baseline();
    assert_eq!(
        profile.policy_for(RequestKind::FirstOrSecond).unwrap().name(),
        PolicyName::GoFirst
    );
    assert_eq!(
        profile.policy_for(RequestKind::Mulligan).unwrap().name(),
        PolicyName::KeepHand
    );
    for kind in RequestKind::ALL {
        assert_eq!(profile.policy_for(kind).unwrap().name().answers(), kind);
    }
}

#[test]
fn the_closed_list_of_behaviours_and_its_default() {
    assert_eq!(CpuBehaviour::Baseline.label(), "Baseline");
    assert!(CpuBehaviour::Baseline.description().contains("garde sa main"));
    assert_eq!(CpuBehaviour::default(), CpuBehaviour::Baseline);
}

#[test]
fn an_unknown_behaviour_is_refused() {
    let error = CpuBehaviour::from_name("keep").unwrap_err();
    assert_eq!(
        error.message,
        "Unknown CPU behaviour \"keep\": expected baseline, random."
    );
}

#[test]
fn each_policy_is_named_after_the_answer_it_gives() {
    let mut admissions = 0;
    for policy in PolicyName::ALL {
        if let Some(gives) = policy.gives() {
            assert_eq!(policy.as_str(), gives.as_str());
            assert_eq!(policy.answers(), gives.request());
            admissions += 1;
        }
    }
    assert_eq!(admissions, 4);
}

// ─── TurnPoliciesTest.php ────────────────────────────────────────────────────────────────────────────────────────────

#[test]
fn it_rolls_in_the_smallest_gig_not_the_first_identifier() {
    // L'offre, triée par identifiant, commence par `roll_gig:s0-d10` ; le d20 n'est pas offert (8.6.5.1.1).
    let offer = make_offer(
        0,
        RequestKind::RollIn,
        &["roll_gig:s0-d10", "roll_gig:s0-d4", "roll_gig:s0-d12"],
    );
    assert_eq!(offer.actions()[0].id(), "roll_gig:s0-d10");

    let answer = baseline().answer(&offer).unwrap();
    assert_eq!(answer.action_id, "roll_gig:s0-d4");
    assert_eq!(answer.decided_by, "roll_smallest_gig");
}

#[test]
fn it_rolls_the_d20_when_it_is_the_only_gig_left_without_deciding() {
    let offer = make_offer(0, RequestKind::RollIn, &["roll_gig:s0-d20"]);
    let answer = baseline().answer(&offer).unwrap();
    assert_eq!(answer.action_id, "roll_gig:s0-d20");
    assert!(!answer.is_decision());
}

#[test]
fn it_sells_first_in_the_main_phase_the_engine_offers() {
    let offer = make_offer(
        0,
        RequestKind::MainPhase,
        &[
            "sell_for_turn:s0-m3",
            "attack:s0-m1,s1-gig",
            "call_legend:s0-l1",
            "play_unit:s0-m1",
            "pass_turn",
        ],
    );
    let answer = baseline().answer(&offer).unwrap();
    assert_eq!(answer.action_id, "sell_for_turn:s0-m3");
    assert_eq!(answer.decided_by, "sell_call_play_activate_attack_pass");
}

#[test]
fn it_calls_a_legend_once_it_has_sold() {
    let offer = make_offer(
        0,
        RequestKind::MainPhase,
        &[
            "call_legend:s0-l1",
            "play_unit:s0-m1",
            "attack:s0-m1,s1-gig",
            "pass_turn",
        ],
    );
    let answer = baseline().answer(&offer).unwrap();
    assert_eq!(answer.action_id, "call_legend:s0-l1");
    assert_eq!(answer.decided_by, "sell_call_play_activate_attack_pass");
}

#[test]
fn it_does_not_react() {
    let offer = make_offer(
        0,
        RequestKind::React,
        &["end_react_step", "block:s0-m1", "react_call_legend:s0-l1"],
    );
    let answer = baseline().answer(&offer).unwrap();
    assert_eq!(answer.action_id, "end_react_step");
    assert_eq!(answer.decided_by, "end_react_step");
}

#[test]
fn a_steal_of_one_die_left_is_not_a_decision() {
    let offer = make_offer(0, RequestKind::Steal, &["steal_gig:s0-d6"]);
    let answer = baseline().answer(&offer).unwrap();
    assert_eq!(answer.action_id, "steal_gig:s0-d6");
    assert_eq!(answer.decided_by, ONLY_LEGAL_ACTION);
}

#[test]
fn the_main_phase_order_whatever_the_order_the_offer_was_built_in() {
    let cases: &[(&str, &[&str], &str)] = &[
        (
            "sell before play",
            &[
                "play_unit:s0-m1",
                "sell_for_turn:s0-m9",
                "sell_for_turn:s0-m4",
                "pass_turn",
            ],
            "sell_for_turn:s0-m4",
        ),
        (
            "play the first card",
            &[
                "play_unit:s0-m2",
                "play_gear:s0-m3,s0-m2",
                "play_legend:s0-l3",
                "attack:s0-m2,s1-gig",
                "pass_turn",
            ],
            "play_legend:s0-l3",
        ),
        (
            "a Gear on its first holder",
            &["play_gear:s0-m3,s0-m5", "play_gear:s0-m3,s0-l2", "pass_turn"],
            "play_gear:s0-m3,s0-l2",
        ),
        (
            "the Gig area first",
            &[
                "attack:s0-m2,s1-m1",
                "attack:s0-m5,s1-gig",
                "attack:s0-m2,s1-gig",
                "pass_turn",
            ],
            "attack:s0-m2,s1-gig",
        ),
        (
            "a spent Unit else",
            &["attack:s0-m5,s1-m1", "attack:s0-m2,s1-m4", "pass_turn"],
            "attack:s0-m2,s1-m4",
        ),
        (
            "call before play",
            &["play_unit:s0-m1", "call_legend:s0-l2", "call_legend:s0-l1", "pass_turn"],
            "call_legend:s0-l1",
        ),
        (
            "sell before call",
            &["call_legend:s0-l1", "sell_for_turn:s0-m9", "pass_turn"],
            "sell_for_turn:s0-m9",
        ),
        (
            "activate after play",
            &["activate:s0-m2,l0", "play_program:s0-m7", "pass_turn"],
            "play_program:s0-m7",
        ),
        (
            "activate before attack",
            &["attack:s0-m2,s1-gig", "activate:s0-m4,l1", "pass_turn"],
            "activate:s0-m4,l1",
        ),
        (
            "the first line by index",
            &[
                "activate:s0-m4,l10",
                "activate:s0-m4,l2",
                "activate:s0-m5,l0",
                "pass_turn",
            ],
            "activate:s0-m4,l2",
        ),
    ];
    let profile = baseline();
    for (case, ids, expected) in cases {
        // Ordre direct
        let offer = make_offer(0, RequestKind::MainPhase, ids);
        let answer = profile.answer(&offer).unwrap();
        assert_eq!(answer.action_id, *expected, "{case}");
        assert!(answer.is_decision(), "{case}");

        // Ordre inverse — `array_reverse($ids)` du PHP
        let mut reversed: Vec<&str> = ids.to_vec();
        reversed.reverse();
        let offer = make_offer(0, RequestKind::MainPhase, &reversed);
        let answer = profile.answer(&offer).unwrap();
        assert_eq!(answer.action_id, *expected, "{case} (reversed)");
        assert!(answer.is_decision(), "{case} (reversed)");
    }
}

#[test]
fn the_first_die_whatever_the_order_the_offer_was_built_in() {
    let profile = baseline();
    let steal = [
        "steal_gig:s1-d10",
        "steal_gig:s1-d4",
        "steal_gig:s0-d4",
        "steal_gig:s0-d20",
    ];
    let roll = ["roll_gig:s0-d12", "roll_gig:s0-d6", "roll_gig:s0-d8"];

    // Steal : ordre direct puis inverse — `array_reverse($ids)` du PHP.
    for built in [steal.to_vec(), {
        let mut r = steal.to_vec();
        r.reverse();
        r
    }] {
        let offer = make_offer(0, RequestKind::Steal, &built);
        let answer = profile.answer(&offer).unwrap();
        assert_eq!(answer.action_id, "steal_gig:s0-d4");
        assert_eq!(answer.decided_by, "steal_first_gig");
    }

    // Roll : ordre direct puis inverse.
    for built in [roll.to_vec(), {
        let mut r = roll.to_vec();
        r.reverse();
        r
    }] {
        let offer = make_offer(1, RequestKind::RollIn, &built);
        assert_eq!(profile.answer(&offer).unwrap().action_id, "roll_gig:s0-d6");
    }
}

#[test]
fn an_ordered_policy_refuses_the_offer_of_another_request() {
    let policy = SellCallPlayActivateAttackPass;
    let offer = make_offer(0, RequestKind::React, &["end_react_step", "block:s0-m1"]);
    let error = policy.choose(&offer).unwrap_err();
    assert_eq!(
        error.message,
        "The policy `sell_call_play_activate_attack_pass` answers a `main_phase` request, not `react`."
    );
}

#[test]
fn every_answer_of_the_main_phase_has_a_step_of_the_order() {
    let policy = SellCallPlayActivateAttackPass;
    // `go_solo` n'a pas de pas dans l'ordre ; la politique le laisse et répond ce qui suit — `pass_turn` ici.
    let offer = make_offer(0, RequestKind::MainPhase, &["go_solo:s0-l1", "pass_turn"]);
    let answer = policy.choose(&offer).unwrap();
    assert_eq!(answer.action_id, "pass_turn", "go_solo has no step of the order");

    let ordered: Vec<ActionKind> = RequestKind::MainPhase
        .answers()
        .into_iter()
        .filter(|kind| *kind != ActionKind::GoSolo)
        .collect();
    for kind in ordered {
        let id = match kind {
            ActionKind::PassTurn => "pass_turn".to_owned(),
            ActionKind::PlayGear | ActionKind::Attack => format!("{}:s0-m1,s1-gig", kind.as_str()),
            ActionKind::Activate => "activate:s0-m1,l0".to_owned(),
            _ => format!("{}:s0-m1", kind.as_str()),
        };
        let ids: Vec<&str> = if id == "pass_turn" {
            vec!["pass_turn"]
        } else {
            vec![id.as_str(), "pass_turn"]
        };
        let offer = make_offer(0, RequestKind::MainPhase, &ids);
        let answer = policy.choose(&offer).unwrap();
        assert_eq!(answer.action_id, id, "{}", kind.as_str());
    }
}

#[test]
fn a_policy_that_follows_an_order_is_not_an_admission_of_one_answer() {
    let ordered = [
        PolicyName::RollSmallestGig,
        PolicyName::SellCallPlayActivateAttackPass,
        PolicyName::StealFirstGig,
        PolicyName::FirstTargets,
        PolicyName::FirstOption,
        PolicyName::HighestNumber,
        PolicyName::FirstArrivedEffect,
    ];
    for name in ordered {
        let result = GivesAnswer::new(name);
        assert!(result.is_err(), "`{}` gives one answer.", name.as_str());
        let error = result.unwrap_err();
        assert!(
            error.message.contains("follows an order"),
            "{}\n{}",
            name.as_str(),
            error.message
        );
    }

    let error = FirstDie::new(PolicyName::EndReactStep).unwrap_err();
    assert_eq!(error.message, "The policy `end_react_step` does not choose a die.");
}

// ─── EffectPoliciesTest.php ──────────────────────────────────────────────────────────────────────────────────────────

#[test]
fn it_applies_every_optional_effect() {
    let profile = baseline();
    for ids in [["apply_effect", "decline_effect"], ["decline_effect", "apply_effect"]] {
        let offer = make_offer(0, RequestKind::OptionalEffect, &ids);
        let answer = profile.answer(&offer).unwrap();
        assert_eq!(answer.action_id, "apply_effect");
        assert_eq!(answer.decided_by, "apply_effect");
    }
}

#[test]
fn the_first_served_is_the_place_in_the_offer_not_the_identifier() {
    let profile = baseline();
    let cases: &[(RequestKind, &[&str])] = &[
        (
            RequestKind::ChooseTargets,
            &["choose_targets:s1-m9", "choose_targets:s1-m1", "choose_no_target"],
        ),
        (RequestKind::ChooseOption, &["choose_option:o1", "choose_option:o0"]),
        (RequestKind::OrderEffects, &["resolve_effect:e7", "resolve_effect:e2"]),
        (
            RequestKind::OrderReplacements,
            &["apply_replacement:r1", "apply_replacement:r0"],
        ),
    ];
    for (kind, ids) in cases {
        let offer = make_offer(0, *kind, ids);
        assert_eq!(profile.answer(&offer).unwrap().action_id, ids[0], "{}", kind.as_str());
    }
}

#[test]
fn the_highest_number_whatever_the_order_served() {
    let ids = [
        "choose_number:n0",
        "choose_number:n-3",
        "choose_number:n2",
        "choose_number:n3",
        "choose_number:n1",
    ];
    let offer = make_offer(0, RequestKind::ChooseNumber, &ids);
    let answer = baseline().answer(&offer).unwrap();
    assert_eq!(answer.action_id, "choose_number:n3");
}

#[test]
fn it_applies_the_first_replacement_met() {
    let offer = make_offer(
        0,
        RequestKind::OrderReplacements,
        &["apply_replacement:r0", "apply_replacement:r1"],
    );
    let answer = baseline().answer(&offer).unwrap();
    assert_eq!(answer.action_id, "apply_replacement:r0");
    assert_eq!(answer.decided_by, "first_met_replacement");
}

#[test]
fn a_policy_of_the_effects_refuses_the_offer_of_another_request() {
    let policy = HighestNumber;
    let offer = make_offer(0, RequestKind::ChooseOption, &["choose_option:o0", "choose_option:o1"]);
    let error = policy.choose(&offer).unwrap_err();
    assert_eq!(
        error.message,
        "The policy `highest_number` answers a `choose_number` request, not `choose_option`."
    );
}

#[test]
fn the_first_served_is_only_the_policy_of_a_served_request() {
    let error = FirstServed::new(PolicyName::HighestNumber).unwrap_err();
    assert_eq!(
        error.message,
        "The policy `highest_number` does not take the first served."
    );
}

#[test]
fn first_served_refuses_a_name_that_does_not_follow_the_served_order() {
    let error = FirstServed::new(PolicyName::GoFirst).unwrap_err();
    assert_eq!(error.message, "The policy `go_first` does not take the first served.");
}

// ─── PolicyName ──────────────────────────────────────────────────────────────────────────────────────────────────────

#[test]
fn policy_name_parse_and_as_str_round_trip() {
    for name in PolicyName::ALL {
        assert_eq!(PolicyName::parse(name.as_str()), Some(*name));
    }
    assert_eq!(PolicyName::parse("unknown"), None);
}

#[test]
fn policy_name_gives_and_answers_are_consistent() {
    for name in PolicyName::ALL {
        if let Some(gives) = name.gives() {
            assert_eq!(name.answers(), gives.request());
        }
    }
}
