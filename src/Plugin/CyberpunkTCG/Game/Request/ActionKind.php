<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request;

/**
 * What an answer does — the closed list of the answers of this plugin, each with its rule and the one request it
 * answers.
 *
 * **An answer names the gesture made, never « pass »**: declining the mulligan is `keep_hand`, the answer 7.9.2 calls
 * declaring « not » to mulligan. `go_first` and `keep_hand` are also the names of the two policies of the default CPU
 * behaviour `baseline` (ADR 0663) — the policy is named after the answer it gives.
 */
enum ActionKind: string
{
    case GoFirst = 'go_first';
    case GoSecond = 'go_second';
    case KeepHand = 'keep_hand';
    case UseMulligan = 'use_mulligan';

    /**
     * The rule that founds this answer: 7.5.2 for both answers of who goes first; 7.9.2 for keeping, the declaration
     * « whether or not they will mulligan »; 7.9.3 for the mulligan used, whose steps it lists.
     */
    public function rule(): string
    {
        return match ($this) {
            self::GoFirst, self::GoSecond => '7.5.2',
            self::KeepHand => '7.9.2',
            self::UseMulligan => '7.9.3',
        };
    }

    /** The only request this answer answers. */
    public function request(): RequestKind
    {
        return match ($this) {
            self::GoFirst, self::GoSecond => RequestKind::FirstOrSecond,
            self::KeepHand, self::UseMulligan => RequestKind::Mulligan,
        };
    }

    /** The words of the design target (§ 1, lines 1.3, 1.12, 1.13), as a button says them. */
    public function label(): string
    {
        return match ($this) {
            self::GoFirst => 'Jouer premier',
            self::GoSecond => 'Jouer second',
            self::KeepHand => 'Garder sa main',
            self::UseMulligan => 'Mulligan',
        };
    }
}
