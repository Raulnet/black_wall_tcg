<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\Values\Study;

/**
 * The curves of the nine lists side by side, taken from their readings: what the tables of the study compare.
 *
 * @phpstan-import-type Curve from ShapeRule
 * @phpstan-import-type Statistics from Markdown
 */
final readonly class StudyCurves
{
    public const array LEVELS = ['all' => 'les deux', 'first' => 'premier', 'second' => 'second'];

    public const string POWER = 'value_power';

    /** @param non-empty-array<string, array<string, mixed>> $readings by list, all of one same class */
    public function __construct(public array $readings)
    {
    }

    /** @return list<string> */
    public function decks(): array
    {
        return array_keys($this->readings);
    }

    /** @return array<string, mixed> the curves of the studied deck and the games of the level */
    public function level(string $deck, string $level): array
    {
        $levels = $this->readings[$deck]['levels'];

        return 'all' === $level ? $levels['all'] : array_column($levels['byPosition'], null, 'position')[$level];
    }

    /** @return array<int, Statistics|null> by turn */
    public function aggregated(string $deck, string $level): array
    {
        return array_column($this->level($deck, $level)['deck']['aggregated'], 'percent', 'turn');
    }

    /** @return array<int, Statistics|null> by turn; `$of` is `percent` or `raw` */
    public function named(string $deck, string $level, string $value, string $of = 'percent'): array
    {
        $values = array_column($this->level($deck, $level)['deck']['values'], null, 'value');

        return array_column($values[$value]['points'], $of, 'turn');
    }

    /** @return array<int, float> by turn, the part of the games of the level that reach it */
    public function reached(string $deck, string $level): array
    {
        $curves = $this->level($deck, $level);

        return array_map(
            static fn (int $games): float => $games / $curves['games'],
            array_column($curves['deck']['aggregated'], 'games', 'turn'),
        );
    }

    /**
     * The turns that at least this part of the games reach, in every campaign and at both positions.
     *
     * @return list<int>
     */
    public function turnsReachedBy(float $part): array
    {
        $turns = null;
        foreach ($this->decks() as $deck) {
            foreach (['first', 'second'] as $position) {
                $reached = array_filter($this->reached($deck, $position), static fn (float $of): bool => $of >= $part);
                $turns = array_intersect($turns ?? array_keys($reached), array_keys($reached));
            }
        }

        return array_values($turns ?? []);
    }

    /** @return list<string> the values the aggregated curve is made of */
    public function aggregatedValues(): array
    {
        $values = $this->level($this->decks()[0], 'all')['deck']['values'];

        return array_column(array_filter($values, static fn (array $value): bool => $value['aggregated']), 'value');
    }

    /**
     * The aggregated curves of the class at a level, every value in, or all but `value_power`.
     *
     * @return array<string, Curve>
     */
    public function classCurves(string $level, bool $withPower = true): array
    {
        $curves = [];
        foreach ($this->decks() as $deck) {
            $parts = [];
            foreach ($this->aggregatedValues() as $value) {
                if ($withPower || self::POWER !== $value) {
                    $parts[] = $this->named($deck, $level, $value);
                }
            }
            $curves[$deck] = [];
            foreach (array_keys($parts[0]) as $turn) {
                $points = array_column($parts, $turn);
                $curves[$deck][$turn] = [
                    'mean' => array_sum(array_column($points, 'mean')) / \count($points),
                    'margin' => array_sum(array_column($points, 'margin')) / \count($points),
                ];
            }
        }

        return $curves;
    }

    /** @return array<int, array{turn: int, amount: float, campaigns: int}> what is worth 100 % of `value_power` */
    public function powerReference(string $position): array
    {
        $references = array_column($this->readings[$this->decks()[0]]['references'], null, 'value');

        return array_column($references[self::POWER][$position], null, 'turn');
    }
}
