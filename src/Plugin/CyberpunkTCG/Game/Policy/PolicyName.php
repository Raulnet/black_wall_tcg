<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Policy;

use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;

/**
 * The closed vocabulary of the seat policies of this plugin — the name a CPU answer carries into
 * `session_decisions.decided_by` (fiche 4.2).
 *
 * <a id="aveux"></a>
 * **Each one is a NAMED ADMISSION** (ADR 0663, ADR 0693, ADR 0065): no score, no threshold, no chosen number. Two
 * forms:
 *
 * - **the admission that always gives the same answer**, named after it ({@see gives()}, `GivesAnswer`):
 *   `go_first` (7.5.2), `keep_hand` (7.9.2), `end_react_step` (9.12 — `baseline` never reacts), `apply_effect`;
 * - **the first legal action in an order written in the policy** (ADR 0693), named after that order since it gives
 *   more than one answer: `roll_smallest_gig` (8.6.5.1, `FirstDie`), `steal_first_gig` (11.5.1.4.2, `FirstDie`) and
 *   `sell_call_play_activate_attack_pass` (8.10, `SellCallPlayActivateAttackPass`), `highest_number` (10.31.3,
 *   `HighestNumber`) and, in the order the engine serves an effect request (ADR 0698, `FirstServed`),
 *   `first_targets` (10.31.2), `first_option` (10.31), `first_arrived_effect` (10.12) and, by E8/2.23.4, its twin
 *   for the replacements `first_met_replacement` (10.28.1, 10.28.2).
 *
 * `apply_effect` (2.1.1) is an admission of the first form: `baseline` applies every optional effect (ADR 0698).
 *
 * What a policy is worth is MEASURED, never decided here: a policy that reads a hand enters with its measure, under
 * its own name.
 */
enum PolicyName: string
{
    case GoFirst = 'go_first';
    case KeepHand = 'keep_hand';
    case RollSmallestGig = 'roll_smallest_gig';
    case SellCallPlayActivateAttackPass = 'sell_call_play_activate_attack_pass';
    case EndReactStep = 'end_react_step';
    case StealFirstGig = 'steal_first_gig';
    case ApplyEffect = 'apply_effect';
    case FirstTargets = 'first_targets';
    case FirstOption = 'first_option';
    case HighestNumber = 'highest_number';
    case FirstArrivedEffect = 'first_arrived_effect';
    case FirstMetReplacement = 'first_met_replacement';

    /** The one answer this policy gives whatever the offer, `null` for a policy that follows an order. */
    public function gives(): ?ActionKind
    {
        return match ($this) {
            self::GoFirst => ActionKind::GoFirst,
            self::KeepHand => ActionKind::KeepHand,
            self::EndReactStep => ActionKind::EndReactStep,
            self::ApplyEffect => ActionKind::ApplyEffect,
            self::RollSmallestGig, self::SellCallPlayActivateAttackPass, self::StealFirstGig, self::FirstTargets,
            self::FirstOption, self::HighestNumber, self::FirstArrivedEffect, self::FirstMetReplacement => null,
        };
    }

    /** The one request this policy answers. */
    public function answers(): RequestKind
    {
        return match ($this) {
            self::GoFirst => RequestKind::FirstOrSecond,
            self::KeepHand => RequestKind::Mulligan,
            self::RollSmallestGig => RequestKind::RollIn,
            self::SellCallPlayActivateAttackPass => RequestKind::MainPhase,
            self::EndReactStep => RequestKind::React,
            self::StealFirstGig => RequestKind::Steal,
            self::ApplyEffect => RequestKind::OptionalEffect,
            self::FirstTargets => RequestKind::ChooseTargets,
            self::FirstOption => RequestKind::ChooseOption,
            self::HighestNumber => RequestKind::ChooseNumber,
            self::FirstArrivedEffect => RequestKind::OrderEffects,
            self::FirstMetReplacement => RequestKind::OrderReplacements,
        };
    }
}
