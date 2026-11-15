<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Deck;

use App\Plugin\OnePieceCardGame\Deck\Build\OnePieceBuildCriteria;
use App\Plugin\OnePieceCardGame\Deck\Build\OnePieceBuildSort;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;
use PHPUnit\Framework\TestCase;

/**
 * `OnePieceBuildCriteria` (one-piece E2/3.3), pure: the defaults, the canonical query, what it discards.
 */
final class OnePieceBuildCriteriaTest extends TestCase
{
    private const KEYWORDS = ['blocker', 'rush'];

    public function test_an_empty_query_is_the_default_state_and_writes_nothing(): void
    {
        $criteria = OnePieceBuildCriteria::fromQuery([], self::KEYWORDS);

        self::assertTrue($criteria->leaderColoursOnly);
        self::assertSame(OnePieceBuildSort::Number, $criteria->sort);
        self::assertSame(1, $criteria->page);
        self::assertSame([], $criteria->toQuery());
        self::assertSame([], $criteria->discarded());
    }

    public function test_every_criterion_is_read_in_order_and_written_back_identically(): void
    {
        $query = [
            'q' => 'luffy',
            'leader_colors_only' => 0,
            'color' => ['rouge', 'vert'],
            'category' => ['personnage', 'lieu'],
            'cost' => ['0', '9', '10+'],
            'counter_value' => ['none', 1000],
            'set' => '622116',
            'keyword' => 'rush',
            'sort' => 'cost',
            'page' => 3,
        ];
        $shuffled = [
            ...$query,
            'color' => ['VERT', 'rouge', 'vert'],
            'category' => ['lieu', 'personnage'],
            'cost' => ['10+', '9', '0'],
        ];
        $criteria = OnePieceBuildCriteria::fromQuery($shuffled, self::KEYWORDS);

        self::assertSame([OnePieceColor::Red, OnePieceColor::Green], $criteria->colors);
        self::assertSame([OnePieceCardCategory::Character, OnePieceCardCategory::Stage], $criteria->categories);
        self::assertSame([0, 9, OnePieceBuildCriteria::COST_OPEN], $criteria->costs);
        self::assertTrue($criteria->withoutCounter);
        self::assertSame([1000], $criteria->counters);
        self::assertSame($query, $criteria->toQuery());
        self::assertSame($query, OnePieceBuildCriteria::fromQuery($criteria->toQuery(), self::KEYWORDS)->toQuery());
    }

    public function test_what_it_cannot_read_is_discarded_and_said(): void
    {
        $criteria = OnePieceBuildCriteria::fromQuery([
            'category' => ['leader', 'don', 'evenement'],
            'color' => ['pourpre'],
            'cost' => ['11', '-1'],
            'counter_value' => ['beaucoup'],
            'keyword' => 'trigger',
            'leader_colors_only' => 'oui',
            'sort' => 'rarity',
            'page' => '0',
            'set' => 'OP-16',
        ], self::KEYWORDS);

        self::assertSame([OnePieceCardCategory::Event], $criteria->categories);
        self::assertTrue($criteria->leaderColoursOnly, 'an unreadable value leaves the default');
        self::assertSame(1, $criteria->page);
        $discarded = $criteria->discarded();
        ksort($discarded);
        self::assertSame([
            'category' => ['leader', 'don'],
            'color' => ['pourpre'],
            'cost' => ['11', '-1'],
            'counter_value' => ['beaucoup'],
            'keyword' => ['trigger'],
            'leader_colors_only' => ['oui'],
            'page' => ['0'],
            'set' => ['OP-16'],
            'sort' => ['rarity'],
        ], $discarded);
    }
}
