<?php

declare(strict_types=1);

namespace App\Tests\Core\Card\Query;

use App\Core\Card\Query\CardPage;
use PHPUnit\Framework\TestCase;

/**
 * The paginator draws itself from these five numbers, and the two that are computed —
 * `pageCount()` and the rank caption — are exactly where an off-by-one hides: a page count
 * short by one makes the last cards of the corpus unreachable, and nothing else in the
 * stack would notice.
 */
final class CardPageTest extends TestCase
{
    public function test_a_partial_last_page_still_counts_as_a_page(): void
    {
        self::assertSame(33, (new CardPage([], 1181, 1, 36))->pageCount());
        self::assertSame(2, (new CardPage([], 72, 1, 36))->pageCount());
    }

    /** An empty result set is one empty page, not zero pages — the view iterates it anyway. */
    public function test_an_empty_result_has_a_single_page(): void
    {
        $page = new CardPage([], 0, 1, 36);

        self::assertSame(1, $page->pageCount());
        self::assertFalse($page->hasNext());
        self::assertFalse($page->hasPrevious());
        self::assertSame(0, $page->firstRank());
        self::assertSame(0, $page->lastRank());
    }

    public function test_the_caption_ranks_follow_the_current_page(): void
    {
        $page = new CardPage([], 1181, 3, 36);

        self::assertSame(73, $page->firstRank());
        self::assertSame(108, $page->lastRank());
    }

    /** The last page is short: its range must stop at the total, not at `page * perPage`. */
    public function test_the_last_page_stops_at_the_total(): void
    {
        $page = new CardPage([], 1181, 33, 36);

        self::assertSame(1153, $page->firstRank());
        self::assertSame(1181, $page->lastRank());
        self::assertFalse($page->hasNext());
        self::assertTrue($page->hasPrevious());
    }

    public function test_the_window_is_centred_and_clamped_to_the_existing_pages(): void
    {
        self::assertSame([1, 2, 3], (new CardPage([], 1181, 1, 36))->window());
        self::assertSame([8, 9, 10, 11, 12], (new CardPage([], 1181, 10, 36))->window());
        self::assertSame([31, 32, 33], (new CardPage([], 1181, 33, 36))->window());
    }

    /** Whatever the radius, the window always contains the page the visitor is on. */
    public function test_the_window_always_contains_the_current_page(): void
    {
        self::assertContains(10, (new CardPage([], 1181, 10, 36))->window(0));
    }
}
