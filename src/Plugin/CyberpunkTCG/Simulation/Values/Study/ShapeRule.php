<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\Values\Study;

/**
 * The PROPOSED rule that says when the shape of a curve is out of the noise (cyberpunk E16/5.2),
 * `document/study/values/README.md#regle`. Nothing adopts it: Raulnet decides, and no deck is labelled by it.
 *
 * The turns read are cut in two halves. A half is worth the mean of its points, its margin the mean of theirs: the
 * points come from the same games, so no smaller number is justified (`document/values/README.md#marge`).
 *
 * @phpstan-type Curve array<int, array{mean: float, margin: float}>
 * @phpstan-type Shape array{start: float, end: float, change: float, changeMargin: float, level: float,
 *     levelMargin: float, name: string}
 */
final class ShapeRule
{
    public const string AGGRO = 'Aggro';

    public const string LATE = 'Late';

    public const string CONTROL = 'Contrôle';

    public const string MIDRANGE = 'Midrange';

    /** The form `docs/VALUES.md` does not name: flat, and under the class. */
    public const string BELOW = 'sans nom : sous la classe';

    /**
     * A curve read against 100, or against the mean of the class at each turn.
     *
     * @param array<string, Curve> $curves one per list, the class
     * @param non-empty-list<int> $turns two at least, every curve having them
     *
     * @return Shape
     */
    public static function read(array $curves, string $deck, array $turns, bool $againstTheClass): array
    {
        $gaps = [];
        foreach ($turns as $turn) {
            $points = array_map(static fn (array $curve): array => $curve[$turn], $curves);
            $gaps[] = $againstTheClass ? self::gap($points, $deck) : [
                'mean' => $points[$deck]['mean'] - 100,
                'margin' => $points[$deck]['margin'],
            ];
        }
        $half = intdiv(\count($gaps), 2);
        $start = self::mean(\array_slice($gaps, 0, $half));
        $end = self::mean(\array_slice($gaps, $half));
        $level = self::mean($gaps);
        $change = $end['mean'] - $start['mean'];
        $changeMargin = $end['margin'] + $start['margin'];

        return [
            'start' => $start['mean'],
            'end' => $end['mean'],
            'change' => $change,
            'changeMargin' => $changeMargin,
            'level' => $level['mean'],
            'levelMargin' => $level['margin'],
            'name' => match (true) {
                $change < -$changeMargin => self::AGGRO,
                $change > $changeMargin => self::LATE,
                $level['mean'] > $level['margin'] => self::CONTROL,
                $level['mean'] < -$level['margin'] => self::BELOW,
                default => self::MIDRANGE,
            },
        ];
    }

    /**
     * The seeds the same change would need to leave its margin, were it real: the margin shrinks as the square root of
     * the seeds. `null` when it is out already.
     *
     * @param Shape $shape
     */
    public static function seedsNeeded(array $shape, int $seeds): ?int
    {
        $change = abs($shape['change']);

        return match (true) {
            $change > $shape['changeMargin'] => null,
            0.0 === round($change, 1) => \PHP_INT_MAX,
            default => (int) ceil($seeds * ($shape['changeMargin'] / $change) ** 2),
        };
    }

    /**
     * One list minus the mean of the class, which holds it: of its own margin only the part (n − 1) ÷ n moves the gap,
     * and each classmate moves it by 1 ÷ n. Added, never combined: the campaigns share their seeds.
     *
     * @param array<string, array{mean: float, margin: float}> $points
     *
     * @return array{mean: float, margin: float}
     */
    private static function gap(array $points, string $deck): array
    {
        $size = \count($points);
        $margins = array_column($points, 'margin');
        $own = $points[$deck]['margin'];

        return [
            'mean' => $points[$deck]['mean'] - array_sum(array_column($points, 'mean')) / $size,
            'margin' => ($own * ($size - 1) + array_sum($margins) - $own) / $size,
        ];
    }

    /**
     * @param list<array{mean: float, margin: float}> $points
     *
     * @return array{mean: float, margin: float}
     */
    private static function mean(array $points): array
    {
        return [
            'mean' => array_sum(array_column($points, 'mean')) / \count($points),
            'margin' => array_sum(array_column($points, 'margin')) / \count($points),
        ];
    }
}
