<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\Values;

/**
 * A number per game, known by its count, its sum and its sum of squares: its mean, the spread between games and the
 * margin of error on the mean. The formulas and what they suppose: `document/values/README.md#marge`.
 *
 * <a id="repeats"></a>
 * **Games are not all independent**: a campaign replays each seed against every list and under every variant, so up to
 * `repeats` games of a point come from one deal. They count for one: `games ÷ repeats` seeds, not `games`.
 */
final class ValueSample
{
    /** The normal quantile of a 95 % margin. */
    public const float NORMAL_95 = 1.96;

    private const int DECIMALS = 4;

    private int $games = 0;

    private float $sum = 0.0;

    private float $squares = 0.0;

    private bool $scattered = true;

    /**
     * @param array{sum: int, squares: int} $reading
     * @param float $factor what one unit of the reading is worth: `100 ÷ reference` for a percentage
     * @param bool $scattered `false` when that factor was not the same in every game: the spread is then unknown
     */
    public function add(int $games, array $reading, float $factor = 1.0, bool $scattered = true): void
    {
        $this->games += $games;
        $this->sum += $factor * $reading['sum'];
        $this->squares += $factor * $factor * $reading['squares'];
        $this->scattered = $this->scattered && $scattered;
    }

    /** @return array{mean: float, spread: float|null, margin: float|null} */
    public function statistics(int $repeats): array
    {
        $mean = $this->sum / $this->games;
        if (!$this->scattered || $this->games < 2) {
            return ['mean' => $mean, 'spread' => null, 'margin' => null];
        }
        $spread = sqrt(max(0.0, $this->squares / $this->games - $mean * $mean));
        $seeds = $this->games / $repeats;

        return [
            'mean' => $mean,
            'spread' => $spread,
            'margin' => $seeds > 1 ? self::NORMAL_95 * $spread / sqrt($seeds - 1) : null,
        ];
    }

    /**
     * The mean at equal weight of percentages read in the SAME games. Their spread and their margin are averaged too:
     * a synthesis does not say how they move together, and neither can be greater than that average.
     *
     * @param non-empty-list<array{mean: float, spread: float|null, margin: float|null}> $statistics
     *
     * @return array{mean: float, spread: float|null, margin: float|null}
     */
    public static function averaged(array $statistics): array
    {
        $average = static function (string $key) use ($statistics): ?float {
            $parts = array_column($statistics, $key);

            return \in_array(null, $parts, true) ? null : array_sum($parts) / \count($parts);
        };

        return ['mean' => (float) $average('mean'), 'spread' => $average('spread'), 'margin' => $average('margin')];
    }

    /**
     * @param array{mean: float, spread: float|null, margin: float|null}|null $statistics
     *
     * @return array{mean: float, spread: float|null, margin: float|null}|null
     */
    public static function rounded(?array $statistics): ?array
    {
        if (null === $statistics) {
            return null;
        }
        $round = static fn (?float $of): ?float => null === $of ? null : round($of, self::DECIMALS);

        return [
            'mean' => round($statistics['mean'], self::DECIMALS),
            'spread' => $round($statistics['spread']),
            'margin' => $round($statistics['margin']),
        ];
    }
}
