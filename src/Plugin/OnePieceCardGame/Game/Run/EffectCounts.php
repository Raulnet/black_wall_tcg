<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Run;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;

/**
 * What a game's effects became, counted for its trace (`counts.effects`) — E5-8: a game says what it did not do.
 *
 * By window (`on_play`, `main`…): opened, executed in full, skipped, not activated; the skips by cause (`ast`,
 * `moteur`) and by what is missing; the card numbers of which at least one effect was executed in full. Every map is
 * sorted by key, so that the same game writes the same bytes.
 */
#[Draft]
final class EffectCounts
{
    /**
     * @param list<EffectOutcome> $outcomes
     *
     * @return array<string, mixed>
     */
    public static function of(array $outcomes): array
    {
        $windows = [];
        $causes = [];
        $missing = [];
        $executed = [];
        foreach ($outcomes as $outcome) {
            $window = $windows[$outcome->window] ?? ['opened' => 0, EffectOutcome::EXECUTED => 0,
                EffectOutcome::SKIPPED => 0, EffectOutcome::NOT_ACTIVATED => 0];
            ++$window['opened'];
            ++$window[$outcome->status];
            $windows[$outcome->window] = $window;
            if (EffectOutcome::EXECUTED === $outcome->status) {
                $executed[$outcome->number] = true;
            }
            if (EffectOutcome::SKIPPED === $outcome->status) {
                $cause = (string) $outcome->cause;
                $causes[$cause] = ($causes[$cause] ?? 0) + 1;
                $key = $cause . ' — ' . $outcome->missing;
                $missing[$key] = ($missing[$key] ?? 0) + 1;
            }
        }
        ksort($windows, SORT_STRING);
        ksort($causes, SORT_STRING);
        ksort($missing, SORT_STRING);
        ksort($executed, SORT_STRING);

        return [
            'byWindow' => $windows,
            'skippedByCause' => $causes,
            'skippedByMissing' => $missing,
            'executedCards' => array_keys($executed),
        ];
    }

    /**
     * @param list<EffectOutcome> $outcomes
     *
     * @return list<array<string, int|string>> the skipped effects, in game order — the trace's `skippedEffects`
     */
    public static function skipped(array $outcomes): array
    {
        $skipped = [];
        foreach ($outcomes as $outcome) {
            if (EffectOutcome::SKIPPED === $outcome->status) {
                $skipped[] = $outcome->toArray();
            }
        }

        return $skipped;
    }
}
