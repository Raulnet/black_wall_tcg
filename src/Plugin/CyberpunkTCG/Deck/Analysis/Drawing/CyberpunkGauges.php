<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing;

/**
 * The corpus gauge of a value — cyberpunk E6/3.2, the `rank()` of the design: a track from the corpus `min` to its
 * `max`, a mark at its `median`, a diamond at the deck's value, and « n/of » (lists at or below). Every number comes
 * from the position the view served; only the place of the two marks on the track, in percent, is a layout computed
 * here (ADR 0633).
 *
 * - **No served position, no gauge** (ADR 0642): a value the baseline does not situate, a value the deck does not
 *   have (`null`) or a denominator of zero answer `null`.
 * - **A flat corpus is « ＝ all N »** (ADR 0640): when the served `min` equals the served `max`, N being the served
 *   denominator. It is checked first — an equality says nothing of a side, so a value served `outsideRange` against a
 *   flat corpus (a float written 6.500000000000001 by one list) is still « all N ».
 * - **« outside »** is the served `outsideRange`, the diamond set beyond the end on the side of the value.
 */
final readonly class CyberpunkGauges
{
    public function __construct(private CyberpunkFigures $figures = new CyberpunkFigures())
    {
    }

    /**
     * @param list<string|int> $keys
     *
     * @return array<string, mixed>|null
     */
    public function of(
        CyberpunkServedAnalysis $served,
        string $kpi,
        array $keys,
        string $kind = CyberpunkFigures::NUMBER,
    ): ?array {
        return $this->fromPosition($served->position($kpi, $keys), $kind);
    }

    /**
     * @param array<string, mixed>|null $position
     *
     * @return array<string, mixed>|null
     */
    public function fromPosition(?array $position, string $kind = CyberpunkFigures::NUMBER): ?array
    {
        if (null === $position || !is_numeric($position['value'] ?? null) || !is_numeric($position['min'] ?? null)
            || !is_numeric($position['max'] ?? null) || (int) ($position['of'] ?? 0) === 0) {
            return null;
        }
        $of = (int) $position['of'];
        $min = (float) $position['min'];
        $max = (float) $position['max'];
        if ($min === $max) {
            return [
                'flat' => true,
                'outside' => false,
                'text' => 'all ' . $of,
                'title' => 'every list: ' . $this->figures->write($min, $kind),
            ];
        }

        return $this->track($position, $kind, $of, $min, $max);
    }

    /**
     * @param array<string, mixed> $position
     *
     * @return array<string, mixed>
     */
    private function track(array $position, string $kind, int $of, float $min, float $max): array
    {
        $value = (float) $position['value'];
        $median = (float) $position['median'];
        $outside = true === $position['outsideRange'];
        $at = $outside ? ($value < $min ? -8.0 : 108.0) : self::place($value, $min, $max);
        $title = sprintf(
            '%d of %d lists at or below · min %s · median %s · max %s',
            (int) $position['atOrBelow'],
            $of,
            $this->figures->write($min, $kind),
            $this->figures->write($median, $kind),
            $this->figures->write($max, $kind),
        );

        return [
            'flat' => false,
            'outside' => $outside,
            'text' => $outside ? 'outside' : ((int) $position['atOrBelow']) . '/' . $of,
            'title' => $outside ? 'No list of the corpus has this value: ' . $title : $title,
            'median' => round(self::place($median, $min, $max), 1),
            'at' => round($at, 1),
        ];
    }

    private static function place(float $value, float $min, float $max): float
    {
        return max(0.0, min(100.0, ($value - $min) / ($max - $min) * 100));
    }
}
