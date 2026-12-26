<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\Values;

use App\Plugin\CyberpunkTCG\Simulation\SynthesisValues;

/**
 * The curves of ONE seat over the lines a level gathers: the aggregated one, the named ones, and the raw readings no
 * value situates. A percentage is taken game by game, each against the reference of its own position, then averaged: a
 * level that mixes both positions mixes two references and stays a mean of games.
 */
final readonly class SeatCurves
{
    /** @param list<DeclaredValue> $values */
    public function __construct(private array $values, private ValueReferences $references)
    {
    }

    /**
     * @param list<SeatRead> $reads of one seat
     *
     * @return array<string, mixed>
     */
    public function of(array $reads): array
    {
        $own = self::byTurn($reads, 'ownTurnEnd');
        $curves = [];
        $aggregated = [];
        foreach ($this->values as $value) {
            $points = [];
            foreach ($own as $turn => $lines) {
                $percent = $this->percent($value, $lines);
                $points[] = [
                    ...self::raw($value->reading, $turn, $lines),
                    'percent' => ValueSample::rounded($percent),
                ];
                if ($value->aggregated) {
                    $aggregated[$turn][] = $percent;
                }
            }
            $curves[] = [
                'value' => $value->id,
                'unit' => $value->unit,
                'aggregated' => $value->aggregated,
                'points' => $points,
            ];
        }
        $named = array_map(static fn (DeclaredValue $value): string => $value->reading, $this->values);

        return [
            'aggregated' => self::average($own, $aggregated),
            'values' => $curves,
            'ownTurnEnd' => self::readings($own, array_values(array_diff(SynthesisValues::READINGS, $named))),
            'rivalTurnEnd' => self::readings(self::byTurn($reads, 'rivalTurnEnd'), SynthesisValues::READINGS),
        ];
    }

    /**
     * @param list<SeatRead> $lines of one turn
     *
     * @return array{mean: float, spread: float|null, margin: float|null}|null `null` when a line has no reference
     */
    private function percent(DeclaredValue $value, array $lines): ?array
    {
        $sample = new ValueSample();
        foreach ($lines as $read) {
            $factor = $this->references->factor($value, $read);
            if (null === $factor) {
                return null;
            }
            $steady = ValueReferences::steady($value, $read);
            $sample->add($read->games, $read->readings[$value->reading], $factor, $steady);
        }

        return $sample->statistics(self::repeats($lines));
    }

    /**
     * @param array<int, list<SeatRead>> $own
     * @param array<int, non-empty-list<array{mean: float, spread: float|null, margin: float|null}|null>> $percents
     *
     * @return list<array<string, mixed>>
     */
    private static function average(array $own, array $percents): array
    {
        $points = [];
        foreach ($percents as $turn => $parts) {
            $known = array_values(array_filter($parts, static fn (?array $part): bool => null !== $part));
            $whole = [] !== $known && \count($known) === \count($parts);
            $points[] = [
                ...self::sampled($turn, $own[$turn]),
                'percent' => $whole ? ValueSample::rounded(ValueSample::averaged($known)) : null,
            ];
        }

        return $points;
    }

    /**
     * @param array<int, list<SeatRead>> $byTurn
     * @param list<string> $readings
     *
     * @return list<array<string, mixed>>
     */
    private static function readings(array $byTurn, array $readings): array
    {
        return array_map(static fn (string $reading): array => [
            'reading' => $reading,
            'points' => array_map(
                static fn (int $turn, array $lines): array => self::raw($reading, $turn, $lines),
                array_keys($byTurn),
                array_values($byTurn),
            ),
        ], $readings);
    }

    /**
     * @param list<SeatRead> $lines of one turn
     *
     * @return array<string, mixed>
     */
    private static function raw(string $reading, int $turn, array $lines): array
    {
        $sample = new ValueSample();
        foreach ($lines as $read) {
            $sample->add($read->games, $read->readings[$reading]);
        }

        return [
            ...self::sampled($turn, $lines),
            'raw' => ValueSample::rounded($sample->statistics(self::repeats($lines))),
        ];
    }

    /**
     * @param list<SeatRead> $lines of one turn
     *
     * @return array{turn: int, games: int, repeats: int}
     */
    private static function sampled(int $turn, array $lines): array
    {
        $games = array_sum(array_map(static fn (SeatRead $read): int => $read->games, $lines));

        return ['turn' => $turn, 'games' => $games, 'repeats' => self::repeats($lines)];
    }

    /**
     * The games one seed can give a point ({@see ValueSample}): one per list and per variant that reached the turn. A
     * variant that leaves the first player free has a line per position, and still one game per seed.
     *
     * @param list<SeatRead> $lines
     */
    private static function repeats(array $lines): int
    {
        $lists = [];
        foreach ($lines as $read) {
            $lists[$read->replay()] = $read->lists;
        }

        return (int) array_sum($lists);
    }

    /**
     * @param list<SeatRead> $reads
     *
     * @return array<int, list<SeatRead>> from the first turn to the last
     */
    private static function byTurn(array $reads, string $moment): array
    {
        $byTurn = [];
        foreach ($reads as $read) {
            if ($read->moment === $moment) {
                $byTurn[$read->turn][] = $read;
            }
        }
        ksort($byTurn);

        return $byTurn;
    }
}
