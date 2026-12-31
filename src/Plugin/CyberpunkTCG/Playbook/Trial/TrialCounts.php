<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook\Trial;

use App\Plugin\CyberpunkTCG\Playbook\DeckDraws;
use App\Plugin\CyberpunkTCG\Playbook\Mulligan;

/**
 * The two numbers of the confrontation, each with its sample (cyberpunk E18/3.3,
 * `document/playbook/README.md#confronter`): how many hands the computation and the measure agree on, and how far the
 * predicted value of a hand is from the measured one. No threshold says which is good.
 *
 * @phpstan-type Agreement array{
 *     hands: int, games: int, unmeasured: int, unsettled: int, settled: int, agreed: int,
 *     keptWrongly: int, changedWrongly: int, keepWins: int,
 * }
 * @phpstan-type Gap array{pieces: int|null, hands: int, games: int, bias: int|float, error: int|float, none: int|float}
 */
final class TrialCounts
{
    /**
     * `settled` is what the share is taken on: both sides say something. `keepWins` is how many of these an answer that
     * always keeps would have right, the reference without which a share says nothing.
     *
     * @param list<HandTrial> $trials
     * @param string          $of     {@see MulliganTrials::GIVEN} or {@see MulliganTrials::WITHOUT}
     *
     * @return Agreement
     */
    public static function agreement(array $trials, string $of): array
    {
        $count = ['hands' => 0, 'games' => 0, 'unmeasured' => 0, 'unsettled' => 0, 'settled' => 0, 'agreed' => 0,
            'keptWrongly' => 0, 'changedWrongly' => 0, 'keepWins' => 0];
        foreach ($trials as $trial) {
            ++$count['hands'];
            $count['games'] += $trial->kept['games'] + $trial->changed['games'];
            $computed = MulliganTrials::GIVEN === $of ? $trial->given : $trial->without;
            $verdict = $trial->verdict($computed);
            if (Mulligan::UNMEASURED === $verdict || HandTrial::UNSETTLED === $verdict) {
                ++$count[$verdict];

                continue;
            }
            ++$count['settled'];
            $count['keepWins'] += Mulligan::KEEP === $trial->measured() ? 1 : 0;
            ++$count[match (true) {
                HandTrial::AGREED === $verdict => 'agreed',
                Mulligan::KEEP === $computed['decision'] => 'keptWrongly',
                default => 'changedWrongly',
            }];
        }

        return $count;
    }

    /**
     * Every hand counts the same, whatever its games. `bias` is the mean of predicted less measured, `error` that of
     * its size, `none` the error of saying that every hand is worth a redraw: what the weights must beat.
     *
     * @param list<HandValue> $values
     *
     * @return list<Gap> by number of pieces held, then all of them, `pieces` at `null`; none without a hand
     */
    public static function gaps(array $values): array
    {
        $by = [];
        foreach ($values as $value) {
            $by[$value->pieces][] = $value;
        }
        if ([] === $values) {
            return [];
        }
        ksort($by);
        $rows = [];
        foreach ($by as $pieces => $of) {
            $rows[] = self::gap($pieces, $of);
        }

        return [...$rows, self::gap(null, $values)];
    }

    /**
     * @param non-empty-list<HandValue> $values
     *
     * @return Gap
     */
    private static function gap(?int $pieces, array $values): array
    {
        $mean = static fn (\Closure $of): int|float => DeckDraws::written(
            array_sum(array_map($of, $values)) / \count($values),
            DeckDraws::VALUE,
        );

        return [
            'pieces' => $pieces,
            'hands' => \count($values),
            'games' => array_sum(array_map(static fn (HandValue $of): int => $of->games, $values)),
            'bias' => $mean(static fn (HandValue $of): int|float => $of->predicted - $of->measured),
            'error' => $mean(static fn (HandValue $of): int|float => abs($of->predicted - $of->measured)),
            'none' => $mean(static fn (HandValue $of): int|float => abs($of->measured)),
        ];
    }
}
