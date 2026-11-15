<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Deck;

use App\Plugin\OnePieceCardGame\Deck\Legality\DeckConstructionOverrides;
use App\Plugin\OnePieceCardGame\Deck\Legality\OnePieceCopyLimit;
use PHPUnit\Framework\TestCase;

/**
 * `OnePieceCopyLimit` (one-piece E2/2.2, ADR 0196 hypothesis 1): four copies per number (5.1.2.3), none for a card the
 * tracked list writes `allows` on 5.1.2.3 — and only for those: `forbids` and `resizes` lift nothing.
 */
final class OnePieceCopyLimitTest extends TestCase
{
    public function test_an_ordinary_number_is_limited_to_four(): void
    {
        self::assertSame(4, $this->limit()->of('OP01-001'));
        self::assertSame(OnePieceCopyLimit::MAX_COPIES, $this->limit()->of('OP01-010'));
    }

    public function test_the_two_cards_listed_allows_on_5_1_2_3_have_no_limit(): void
    {
        self::assertNull($this->limit()->of('OP16-042'));
        self::assertNull($this->limit()->of('OP18-093'));
    }

    /** OP12-001, OP13-079, P-117 forbid; OP15-058 resizes the DON!! deck: none of them lifts 5.1.2.3. */
    public function test_a_listed_card_of_another_kind_keeps_the_limit_of_four(): void
    {
        foreach (['OP12-001', 'OP13-079', 'OP15-058', 'P-117'] as $number) {
            self::assertSame(4, $this->limit()->of($number), $number);
        }
    }

    /** The tracked list holds exactly two lifts; the day a third is listed, this count says so. */
    public function test_the_tracked_list_lifts_the_limit_of_exactly_two_numbers(): void
    {
        $numbers = array_map('strval', array_keys((new DeckConstructionOverrides())->byNumber()));
        $lifted = array_keys(array_filter($this->limit()->ofNumbers($numbers), static fn (?int $l): bool => $l === null));

        self::assertSame(['OP16-042', 'OP18-093'], $lifted);
    }

    public function test_a_list_of_numbers_is_answered_by_number_in_order_once_each(): void
    {
        self::assertSame(
            ['OP18-093' => null, 'OP01-001' => 4, 'OP16-042' => null],
            $this->limit()->ofNumbers(['OP18-093', 'OP01-001', 'OP16-042', 'OP01-001']),
        );
        self::assertSame([], $this->limit()->ofNumbers([]));
    }

    private function limit(): OnePieceCopyLimit
    {
        return new OnePieceCopyLimit(new DeckConstructionOverrides());
    }
}
