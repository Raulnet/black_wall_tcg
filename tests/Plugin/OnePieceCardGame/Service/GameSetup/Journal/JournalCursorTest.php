<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Journal;

use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalCursor;
use PHPUnit\Framework\TestCase;

/** One-piece E5/4.34 — the cursor of a page of the journal, as `/state` reads it from its query. */
final class JournalCursorTest extends TestCase
{
    public function test_a_query_names_a_rank_and_the_lines_already_served(): void
    {
        self::assertEquals(new JournalCursor(42, 3), JournalCursor::fromQuery(['journalBefore' => '42',
            'journalSkip' => '3']));
        self::assertEquals(new JournalCursor(42, 0), JournalCursor::fromQuery(['journalBefore' => '42']));
        self::assertEquals(new JournalCursor(0, 0), JournalCursor::fromQuery(['journalBefore' => '0']));
        self::assertSame(['sequence' => 7, 'skip' => 2], (new JournalCursor(7, 2))->toArray());
    }

    public function test_an_invalid_query_names_no_cursor(): void
    {
        foreach ([[], ['journalBefore' => '-1'], ['journalBefore' => 'abc'], ['journalBefore' => '4.5'],
            ['journalBefore' => ['1']], ['journalBefore' => '4', 'journalSkip' => '-2'],
            ['journalBefore' => '4', 'journalSkip' => ''], ['journalBefore' => '9999999999']] as $query) {
            self::assertNull(JournalCursor::fromQuery($query), (string) json_encode($query));
        }
    }
}
