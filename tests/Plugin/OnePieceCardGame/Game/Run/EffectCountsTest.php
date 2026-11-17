<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Run;

use App\Plugin\OnePieceCardGame\Game\Run\EffectCounts;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.5 — the skips counted raw AND by distinct effect (card number, effect, what is missing): Kaido's Leader
 * `OP17-058` skipped at every attack is one distinct skip, however many times it opened.
 */
final class EffectCountsTest extends TestCase
{
    public function test_skips_are_counted_raw_and_by_distinct_effect(): void
    {
        $kaido = new QueuedEffect(0, 's0-c00', 'OP17-058', 't0', 'when_attacking');
        $again = new QueuedEffect(1, 's1-c00', 'OP17-058', 't0', 'on_opponents_attack');
        $other = new QueuedEffect(0, 's0-c12', 'OP09-089', 't0', 'on_play');
        $cost = 'coût : `DON!! −X`';
        $outcomes = [
            EffectOutcome::skipped($kaido, EffectOutcome::CAUSE_ENGINE, $cost),
            EffectOutcome::skipped($kaido, EffectOutcome::CAUSE_ENGINE, $cost),
            EffectOutcome::skipped($again, EffectOutcome::CAUSE_ENGINE, $cost),
            EffectOutcome::skipped($other, EffectOutcome::CAUSE_ENGINE, 'verbe `play`'),
            EffectOutcome::executed($other),
        ];

        $counts = EffectCounts::of($outcomes);

        self::assertSame(['moteur — coût : `DON!! −X`' => 3, 'moteur — verbe `play`' => 1], $counts['skippedByMissing']);
        self::assertSame(2, $counts['skippedDistinct']);
        self::assertSame(
            ['moteur — coût : `DON!! −X`' => 1, 'moteur — verbe `play`' => 1],
            $counts['skippedByMissingDistinct'],
        );
    }
}
