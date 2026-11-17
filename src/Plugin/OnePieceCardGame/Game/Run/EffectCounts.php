<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Run;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Play\PlayEffects;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;

/**
 * What a game's effects became, counted for its trace (`counts.effects`) — E5-8: a game says what it did not do.
 *
 * By window (`on_play`, `main`…): opened, executed in full, skipped, not activated; the skips by cause (`ast`,
 * `moteur`) and by what is missing; the card numbers of which at least one effect was executed in full.
 *
 * <a id="distincts"></a>
 * **The skips are also counted by DISTINCT effect** — a card number, its effect and what is missing: one effect of
 * one card skipped at every attack would otherwise drown the ranking of what is missing. `skippedDistinct` is their
 * number, `skippedByMissingDistinct` the same per missing; the raw counts stay beside them. Every map is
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
        $distinct = [];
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
                $distinct[$key][$outcome->number . ' ' . $outcome->effect] = true;
            }
        }
        ksort($windows, SORT_STRING);
        ksort($causes, SORT_STRING);
        ksort($missing, SORT_STRING);
        ksort($executed, SORT_STRING);
        ksort($distinct, SORT_STRING);
        $byMissing = array_map(count(...), $distinct);

        return [
            'byWindow' => $windows,
            'skippedByCause' => $causes,
            'skippedByMissing' => $missing,
            'skippedDistinct' => array_sum($byMissing),
            'skippedByMissingDistinct' => $byMissing,
            'executedCards' => array_keys($executed),
        ];
    }

    /**
     * What became of the effects of the EVENTS played — from the hand for their `[Principale]` (window `main`), or by
     * an effect (window `played_by_effect`, ADR 0254) —, keyed `{number} {effect} {window}`, sorted: an Event whose
     * effect the engine skips is still offered and played for nothing, and this is where a measure shows it.
     *
     * @param list<EffectOutcome> $outcomes
     *
     * @return array<string, array<string, int>>
     */
    public static function events(array $outcomes): array
    {
        $events = [];
        foreach ($outcomes as $outcome) {
            if (!in_array($outcome->window, [PlayEffects::MAIN, PlayEffects::BY_EFFECT], true)) {
                continue;
            }
            $key = sprintf('%s %s %s', $outcome->number, $outcome->effect, $outcome->window);
            $event = $events[$key] ?? ['opened' => 0, EffectOutcome::EXECUTED => 0, EffectOutcome::SKIPPED => 0,
                EffectOutcome::NOT_ACTIVATED => 0];
            ++$event['opened'];
            ++$event[$outcome->status];
            $events[$key] = $event;
        }
        ksort($events, SORT_STRING);

        return $events;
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
