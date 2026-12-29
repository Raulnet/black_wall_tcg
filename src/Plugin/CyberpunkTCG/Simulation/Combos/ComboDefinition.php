<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\Combos;

/**
 * What a line of `combos` counts (cyberpunk E17/2.8, `document/engine/combos.md#definitions`). The same cards counted under
 * the two definitions are two measures: they are never added, and only a chain enters a playbook.
 */
enum ComboDefinition: string
{
    /** Cards that really acted on one another in the game: format `3.0`. */
    case Chain = 'chain';

    /** Cards the interaction index linked on paper: formats `1.3` and `2.0`, stored ones, that nothing writes any more. */
    case Combo = 'combo';

    /** @param array<string, mixed> $seat the part of one seat of `combos` */
    public static function of(array $seat): self
    {
        return isset($seat[self::Chain->key()]) ? self::Chain : self::Combo;
    }

    /** What a synthesis that counts them counts, read without its rows: they are not served with it. */
    public static function ofFormat(string $format): self
    {
        return version_compare($format, '3.0', '>=') ? self::Chain : self::Combo;
    }

    /** The key its rows are written under, in the part of a seat. */
    public function key(): string
    {
        return match ($this) {
            self::Chain => 'chains',
            self::Combo => 'graph',
        };
    }
}
