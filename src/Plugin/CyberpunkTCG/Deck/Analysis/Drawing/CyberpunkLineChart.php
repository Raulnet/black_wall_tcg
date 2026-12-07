<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing;

/**
 * The geometry of a T1→T10 curve chart — cyberpunk E6/3.2, the `lines()` of the design, computed here so that the
 * template only writes coordinates (ADR 0633). Each series is a list of served values in their turn order; its
 * stroke is told by its number (1 solid, 2 dashed, 3 dotted), its end label is the served last value.
 *
 * The scale is the chart's, never the data's: a probability is drawn on 0–100 %, a count on 0 to the first multiple
 * of its step at or above the highest served value.
 */
final readonly class CyberpunkLineChart
{
    public function __construct(private CyberpunkFigures $figures = new CyberpunkFigures())
    {
    }

    /**
     * Probabilities, on 0–100 %.
     *
     * @param list<list<float>> $series
     *
     * @return array<string, mixed>
     */
    public function percent(array $series, string $label, bool $small = false, bool $area = false): array
    {
        $scaled = array_map(static fn (array $values): array => array_map(
            static fn (float $value): float => $value * 100,
            $values,
        ), $series);

        return $this->draw($scaled, 100.0, $small ? [0, 50, 100] : [0, 25, 50, 75, 100], [
            'label' => $label, 'small' => $small, 'area' => $area, 'unit' => '%',
            'end' => fn (float $value): string => $this->figures->percent($value / 100),
        ]);
    }

    /**
     * Counts or amounts, on 0 to the first multiple of `$step × 4` at or above the highest value.
     *
     * @param list<list<float>> $series
     *
     * @return array<string, mixed>
     */
    public function amount(array $series, string $label, float $step, string $prefix = ''): array
    {
        $highest = max([0.0, ...array_merge(...$series)]);
        $top = max($step * 4, ceil($highest / ($step * 4)) * $step * 4);
        $ticks = array_map(static fn (int $i): float => $top / 4 * $i, range(0, 4));

        return $this->draw($series, $top, $ticks, [
            'label' => $label, 'small' => false, 'area' => false, 'unit' => '',
            'end' => fn (float $value): string => $prefix . $this->figures->number($value),
        ]);
    }

    /**
     * @param list<list<float>>        $series
     * @param list<int|float>          $ticks
     * @param array<string, mixed>     $options
     *
     * @return array<string, mixed>
     */
    private function draw(array $series, float $top, array $ticks, array $options): array
    {
        $small = true === $options['small'];
        [$width, $height] = $small ? [300, 132] : [500, 180];
        $frame = $small ? [30, $width - 46, 10, $height - 22] : [36, $width - 52, 12, $height - 26];
        $x = static fn (int $i): float => round($frame[0] + $i * ($frame[1] - $frame[0]) / 9, 1);
        $y = static fn (float $v): float => round($frame[3] - ($v / $top) * ($frame[3] - $frame[2]), 1);

        return [
            'width' => $width,
            'height' => $height,
            'label' => $options['label'],
            'grid' => array_map(fn (int|float $t): array => [
                'base' => 0.0 === (float) $t, 'x1' => $frame[0], 'x2' => $frame[1], 'y' => $y((float) $t),
                'text' => $this->figures->number((float) $t) . $options['unit'], 'tx' => $frame[0] - 5,
            ], $ticks),
            'turns' => $this->turns($small, $x, $height),
            'series' => $this->series($series, $x, $y, $frame, $options),
        ];
    }

    /**
     * @return list<array{x: float, y: int, text: string}>
     */
    private function turns(bool $small, \Closure $x, int $height): array
    {
        $turns = [];
        foreach (range(0, 9) as $i) {
            if (!$small || \in_array($i, [0, 2, 4, 6, 9], true)) {
                $turns[] = ['x' => $x($i), 'y' => $height - 6, 'text' => 'T' . ($i + 1)];
            }
        }

        return $turns;
    }

    /**
     * @param list<list<float>>    $series
     * @param array<int, int>      $frame
     * @param array<string, mixed> $options
     *
     * @return list<array<string, mixed>>
     */
    private function series(array $series, \Closure $x, \Closure $y, array $frame, array $options): array
    {
        $drawn = [];
        $ends = [];
        foreach ($series as $values) {
            if ([] === $values) {
                continue;
            }
            $points = implode(' ', array_map(
                static fn (int $i, float $v): string => $x($i) . ',' . $y($v),
                array_keys($values),
                $values,
            ));
            $last = \count($values) - 1;
            $drawn[] = [
                'k' => \count($drawn) + 1,
                'points' => $points,
                'area' => (true === $options['area'] && [] === $drawn)
                    ? $x(0) . ',' . $y(0.0) . ' ' . $points . ' ' . $x($last) . ',' . $y(0.0) : null,
                'dot' => ['cx' => $x($last), 'cy' => $y($values[$last])],
            ];
            $ends[] = [$y($values[$last]), \count($drawn) - 1, ($options['end'])($values[$last])];
        }

        return $this->labels($drawn, $ends, $frame);
    }

    /**
     * The end labels never overlap: each is pushed 13 px below the one above it, the whole column lifted back when it
     * passes the bottom of the frame.
     *
     * @param list<array<string, mixed>>             $drawn
     * @param list<array{0: float, 1: int, 2: string}> $ends
     * @param array<int, int>                         $frame
     *
     * @return list<array<string, mixed>>
     */
    private function labels(array $drawn, array $ends, array $frame): array
    {
        usort($ends, static fn (array $a, array $b): int => $a[0] <=> $b[0]);
        for ($j = 1; $j < \count($ends); ++$j) {
            $ends[$j][0] = max($ends[$j][0], $ends[$j - 1][0] + 13);
        }
        $over = [] === $ends ? 0.0 : max(0.0, $ends[\count($ends) - 1][0] - ($frame[3] + 2));
        foreach ($ends as [$top, $index, $text]) {
            $drawn[$index]['end'] = ['x' => $frame[1] + 7, 'y' => round($top - $over + 4, 1), 'text' => $text];
        }

        return $drawn;
    }
}
