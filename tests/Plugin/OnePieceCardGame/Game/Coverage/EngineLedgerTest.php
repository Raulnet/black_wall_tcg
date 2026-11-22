<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Coverage;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\DeckCopies;
use App\Plugin\OnePieceCardGame\Game\Coverage\EngineLedger;
use App\Plugin\OnePieceCardGame\Game\Coverage\LedgerViews;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 4.2 — the tracked ledger of the engine: the same bytes twice, every deck counted to its fifty-one copies, a
 * card that moves named by the guard, and the view for the compiler pointing at its own ledger.
 */
final class EngineLedgerTest extends TestCase
{
    public function test_two_writings_give_the_same_bytes_and_each_deck_its_copies(): void
    {
        $decks = (new DeckCopies())->all();
        $first = EngineLedger::json(self::ledger()->build($decks));

        self::assertSame($first, EngineLedger::json(self::ledger()->build($decks)));
        $built = json_decode($first, true);
        self::assertIsArray($built);
        foreach ($built['decks'] as $count) {
            self::assertSame(51, $count['copies']);
        }
        self::assertStringNotContainsString('/app', $first);
    }

    public function test_a_card_that_moved_is_named(): void
    {
        $built = self::ledger()->build(['deck' => ['OP11-040' => 4, 'EB04-058' => 2]]);
        $tracked = $built;
        $tracked['cards']['OP11-040']['state'] = 'jouable_en_entier';

        self::assertSame([], EngineLedger::diff($built, $built));
        self::assertSame(['carte OP11-040 : jouable_en_entier → non_executee'], EngineLedger::diff($tracked, $built));
    }

    public function test_the_view_for_the_compiler_points_at_its_ledger_by_weight(): void
    {
        // OP01-062 and OP05-060, still the compiler's (a cause `ast`): « haven't drawn a card using this Leader's
        // effect during this turn » and « … 0 or 3 or more DON!! cards on your field » — OP12-020 and OP15-031 are read
        // since E4/5.1.28, OP10-022 since E4/5.1.25, OP17-118 and OP16-060 since E4/5.1.24, EB05-033 and OP16-001 since
        // E4/5.1.5.
        $ledger = self::ledger()->build(['a' => ['OP05-060' => 1, 'OP01-062' => 4], 'b' => ['EB04-058' => 4]]);
        $cards = LedgerViews::forAst($ledger);

        self::assertSame(['OP01-062', 'OP05-060'], array_column($cards, 'number'));
        self::assertSame('make onepiece-ast-ledger ARGS="--card=OP01-062"', $cards[0]['ledger']);
    }

    private static function ledger(): EngineLedger
    {
        return new EngineLedger(StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles()));
    }
}
