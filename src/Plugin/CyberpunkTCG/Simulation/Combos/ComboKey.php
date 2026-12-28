<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\Combos;

/**
 * The cards of a combo, in the order they are played, as ONE string: what the index finds it by
 * (`document/engine/combos.md#clef`).
 *
 * <a id="espace"></a>
 * **One space between two cards**, which no slug holds and which sorts before every byte of one: compared byte by byte,
 * the keys are in the order of the rows of a synthesis, card by card, the shorter first, and the derivatives of a start
 * follow it, from `"$key "` to `"$key!"` excluded.
 */
final class ComboKey
{
    private const string BETWEEN = ' ';

    /** @param list<string> $cards */
    public static function of(array $cards): string
    {
        return implode(self::BETWEEN, $cards);
    }

    /** @return list<string> */
    public static function cards(string $key): array
    {
        return explode(self::BETWEEN, $key);
    }
}
