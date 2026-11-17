<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Setup;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Game\Setup\DeckCheck;
use App\Plugin\OnePieceCardGame\Game\Setup\DeckRefused;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * 5.2.1.1: every list of `Resources/Decks/` follows 5.1.2, and a list that does not is refused with each reason and
 * its rule.
 */
final class DeckCheckTest extends TestCase
{
    /** @return iterable<string, array{string}> */
    public static function lists(): iterable
    {
        foreach (SetupGames::LISTS as $list) {
            yield $list => [$list];
        }
    }

    #[DataProvider('lists')]
    public function test_every_list_of_the_folder_follows_5_1_2(string $list): void
    {
        $deck = (new DeckCheck(SetupGames::corpus()))->read(SetupGames::text($list));

        self::assertSame(OnePieceCardCategory::Leader, SetupGames::corpus()->card($deck->leader)->category);
        self::assertCount(50, $deck->deck);
        self::assertNotContains($deck->leader, $deck->deck);
    }

    /** The list order is kept, one entry per copy: the demonstration list starts with its four Izo. */
    public function test_the_deck_keeps_the_list_order_one_entry_per_copy(): void
    {
        $deck = (new DeckCheck(SetupGames::corpus()))->read(SetupGames::text('demonstration-ace-rouge'));

        self::assertSame('OP16-001', $deck->leader);
        self::assertSame(['OP16-002', 'OP16-002', 'OP16-002', 'OP16-002', 'OP16-010'], array_slice($deck->deck, 0, 5));
    }

    /** @return iterable<string, array{string, string, list<string>}> */
    public static function refusals(): iterable
    {
        yield '49 cards' => ['2xOP16-021 Moby Dick', '1xOP16-021', ['5.1.2']];
        yield 'two Leaders' => ['1xOP16-001 Portgas D. Ace', '1xOP16-001' . "\n" . '1xEB01-001', ['5.1.2']];
        yield 'no colour of the Leader' => ['2xOP16-021 Moby Dick', '2xEB01-022', ['5.1.2.2']];
        yield 'five copies' => ['2xOP16-021 Moby Dick', "1xOP16-002\n1xOP16-021", ['5.1.2.3']];
        yield 'an unknown number' => ['2xOP16-021 Moby Dick', "1xOP16-021\n1xOP99-999", ['5.2.1.1']];
    }

    /** @param list<string> $rules */
    #[DataProvider('refusals')]
    public function test_a_deck_that_does_not_follow_is_refused_with_its_rule(
        string $line,
        string $by,
        array $rules,
    ): void {
        $text = str_replace($line, $by, SetupGames::text('demonstration-ace-rouge'));
        self::assertNotSame(SetupGames::text('demonstration-ace-rouge'), $text);

        try {
            (new DeckCheck(SetupGames::corpus()))->read($text);
            self::fail('The deck should be refused.');
        } catch (DeckRefused $refused) {
            self::assertSame($rules, $refused->rules(), $refused->getMessage());
            self::assertStringContainsString('5.2.1.1', $refused->getMessage());
        }
    }

    public function test_a_list_the_parser_cannot_read_is_refused(): void
    {
        $this->expectException(DeckRefused::class);

        (new DeckCheck(SetupGames::corpus()))->read("1xOP16-001\n");
    }
}
