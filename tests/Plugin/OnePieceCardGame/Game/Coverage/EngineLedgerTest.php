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
        $built = self::ledger()->build(['deck' => ['EB04-053' => 4, 'EB04-058' => 2]]);
        $tracked = $built;
        $tracked['cards']['EB04-053']['state'] = 'jouable_en_entier';

        self::assertSame([], EngineLedger::diff($built, $built));
        self::assertSame(['carte EB04-053 : jouable_en_entier → partielle'], EngineLedger::diff($tracked, $built));
    }

    public function test_the_view_for_the_compiler_points_at_its_ledger_by_weight(): void
    {
        // EB05-033 and OP16-001 rather than OP16-034 and OP12-081, which the compiler reads since E4/5.1.3 (schema
        // 1.7): « at least 6 less than the number on your opponent's field » and two groups of different filters are
        // still the compiler's (a cause `ast`).
        $ledger = self::ledger()->build(['a' => ['OP16-001' => 1, 'EB05-033' => 4], 'b' => ['EB04-058' => 4]]);
        $cards = LedgerViews::forAst($ledger);

        self::assertSame(['EB05-033', 'OP16-001'], array_column($cards, 'number'));
        self::assertSame('make onepiece-ast-ledger ARGS="--card=EB05-033"', $cards[0]['ledger']);
    }

    private static function ledger(): EngineLedger
    {
        return new EngineLedger(StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles()));
    }
}
