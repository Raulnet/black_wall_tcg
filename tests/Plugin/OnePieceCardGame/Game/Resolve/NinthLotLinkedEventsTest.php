<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\Resolve\WindowEvents;
use PHPUnit\Framework\TestCase;

/**
 * Fiche E5/3.6.29, point 6 — events linked by `or` of another form than two `play`: « When this Leader attacks or is
 * attacked » read as `LeaderAttackEvents` (OP03-001); two events of different kinds named by the operand this engine
 * does not read, or by their two kinds (`WindowEvents::mixedGap()`).
 */
final class NinthLotLinkedEventsTest extends TestCase
{
    /** OP03-001 — « When this Leader attacks or is attacked »: the window is read; what stops it is its instruction. */
    public function test_this_leader_attacks_or_is_attacked_is_read(): void
    {
        $effect = (new ArtefactFiles())->effects('OP03-001')[0];
        self::assertNull(WindowEvents::gap($effect->node->nodes('windows')[0]));

        $remainders = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles())->card('OP03-001')->remainders;
        self::assertSame('`trash` depuis `hand_zone`', $remainders[0]->missing);
    }

    /** « When this Leader attacks » alone stays the event of this card attacking: OP12-081 is still read in full. */
    public function test_this_leader_attacks_alone_is_unchanged(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        self::assertSame([], $coverage->card('OP12-081')->remainders);
    }

    /** Two kinds: the operand not read names the gap (OP06-048: « your opponent activates … an Event »). */
    public function test_a_mix_is_named_by_its_operand(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        $missing = $coverage->card('OP06-048')->remainders[0]->missing;
        self::assertStringStartsWith('événements liés par `or`, un opérande : ', $missing);
        self::assertStringContainsString('Événement adverse', $missing);
    }
}
