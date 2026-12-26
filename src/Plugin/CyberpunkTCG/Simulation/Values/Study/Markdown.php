<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\Values\Study;

/**
 * How the tables of the study write a number and a table: French decimals, one digit, `—` for what is not known.
 *
 * @phpstan-type Statistics array{mean: float, spread: float|null, margin: float|null}
 */
final class Markdown
{
    public static function number(float|int|null $value, int $digits = 1): string
    {
        if (null === $value) {
            return '—';
        }
        $text = number_format(abs($value), $digits, ',', ' ');

        return ($value < 0 && 0.0 !== round($value, $digits) ? '−' : '').$text;
    }

    public static function signed(float $value): string
    {
        return ($value > 0 && 0.0 !== round($value, 1) ? '+' : '').self::number($value);
    }

    /**
     * « mean ± margin (spread) ».
     *
     * @param Statistics|null $of
     */
    public static function point(?array $of): string
    {
        return null === $of
            ? '—'
            : sprintf('%s (%s)', self::mean($of), self::number($of['spread']));
    }

    /**
     * « mean ± margin ».
     *
     * @param Statistics|null $of
     */
    public static function mean(?array $of): string
    {
        return null === $of ? '—' : sprintf('%s ± %s', self::number($of['mean']), self::number($of['margin']));
    }

    /**
     * @param list<string> $head
     * @param list<list<string>> $rows
     * @param int $left how many columns, from the left, are text
     */
    public static function table(array $head, array $rows, int $left = 1): string
    {
        $rule = array_map(static fn (int $column): string => $column < $left ? '---' : '---:', array_keys($head));

        return implode("\n", array_map(
            static fn (array $row): string => '| '.implode(' | ', $row).' |',
            [$head, $rule, ...$rows],
        ));
    }
}
