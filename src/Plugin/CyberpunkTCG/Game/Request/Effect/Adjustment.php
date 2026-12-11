<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;

/**
 * <a id="l-ajustement"></a>
 * An adjustment of a Gig — cyberpunk E8/2.16, 6.4: `increase` (6.4.1, a higher value), `decrease` (6.4.2, a lower one),
 * `adjust` (either). One reading for the offer of `choose_number` and for the verb that does it.
 *
 * **The numbers offered** (`numbers()`): « by up to N » (2.8, FAQ A25, A117, A154: 0, 1, … N), a printed « by N »
 * the number N alone; signed for `adjust` (`n-1` decrements by 1), and **bounded by the faces of the die chosen**
 * (6.3.3: a value is from 1 to its sides; kit B11, « le d8 s'arrête à 8 »): a number that would leave the faces is not
 * offered. 0 is offered when « up to » allows it and does nothing (6.4.3, A82). A die already at its bound may be
 * chosen (6.4.3 EXAMPLE, A290): then only 0 is left, and the offer is no choice (10.7).
 *
 * **The number chosen is never negative** (10.31.3): `n-1` is the number 1 and the direction « decrease », kept in the
 * binding at `{next}.amount` as `amount: 1, option: 1` (`DECREASE`) — `option` absent or 0 is « increase ».
 */
final class Adjustment
{
    public const array VERBS = ['adjust', 'increase', 'decrease'];

    /** The option of an amount binding that says « decrease » (6.4.2) for a signed adjustment. */
    public const int DECREASE = 1;

    /** Whether the instruction asks a number: « up to N », or the direction of an `adjust` (6.4). */
    public static function asks(Effect $node): bool
    {
        $amount = $node->fields['amount'] ?? null;

        return \is_array($amount) && \is_int($amount['value'] ?? null)
            && (true === ($amount['upTo'] ?? null) || 'adjust' === $node->verb);
    }

    /**
     * The signed changes offered, in the order served — the largest first, `+n` before `-n`, 0 last when allowed.
     *
     * @return list<int>
     */
    public static function numbers(Effect $node, ?GigDie $die): array
    {
        $amount = (array) ($node->fields['amount'] ?? []);
        $top = (int) ($amount['value'] ?? 0);
        $upTo = true === ($amount['upTo'] ?? null);
        $numbers = [];
        for ($n = $top; $n >= ($upTo ? 1 : $top); --$n) {
            foreach (self::signs((string) $node->verb) as $sign) {
                if (null === $die || $die->shape->allows($die->value + $sign * $n)) {
                    $numbers[] = $sign * $n;
                }
            }
        }

        return $upTo ? [...$numbers, 0] : $numbers;
    }

    /** The change a number chosen (`$amount`, `$option`) or printed makes for this verb — 0 for none. */
    public static function delta(string $verb, int $amount, ?int $option): int
    {
        return match ($verb) {
            'decrease' => -$amount,
            'adjust' => self::DECREASE === $option ? -$amount : $amount,
            default => $amount,
        };
    }

    /** @return list<int> */
    private static function signs(string $verb): array
    {
        return match ($verb) {
            'adjust' => [1, -1],
            'decrease' => [-1],
            default => [1],
        };
    }
}
