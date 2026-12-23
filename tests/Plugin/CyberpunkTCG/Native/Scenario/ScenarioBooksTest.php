<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Native\Scenario;

use App\Plugin\CyberpunkTCG\Native\Scenario\ScenarioBooks;
use PHPUnit\Framework\TestCase;

/** Which cases share a book of cards, and what a book is named (cyberpunk E12/2.9). */
final class ScenarioBooksTest extends TestCase
{
    public function test_cases_that_do_not_contradict_each_other_share_a_book(): void
    {
        $books = new ScenarioBooks();

        self::assertSame(0, $books->join('ast', ['unit-1' => self::card('unit-1'), 'a' => self::card('a', 'draw')]));
        self::assertSame(0, $books->join('ast', ['unit-1' => self::card('unit-1'), 'b' => self::card('b')]));
        self::assertSame(1, $books->join('ast', ['a' => self::card('a', 'defeat')]), 'another definition of a');
        self::assertSame(['a', 'b', 'unit-1'], self::slugs($books, 0));
    }

    public function test_a_card_a_test_could_not_read_is_never_given_to_it(): void
    {
        $books = new ScenarioBooks();
        $books->join('ast', ['a' => self::card('a'), 'lost' => null]);

        self::assertSame(1, $books->join('ast', ['lost' => self::card('lost')]), 'the book holds a case without it');
        self::assertSame(1, $books->join('ast', ['lost' => self::card('lost'), 'b' => self::card('b')]));
        self::assertSame(0, $books->join('ast', ['b' => self::card('b')]));
        self::assertSame(2, $books->join('ast', ['b' => null, 'a' => self::card('a'), 'lost' => null]));
    }

    public function test_the_cases_without_a_reader_of_the_cardast_have_their_own_book(): void
    {
        $books = new ScenarioBooks();
        $mute = ['ast' => null] + self::card('a');
        $books->join('ast', ['a' => self::card('a')]);

        self::assertSame(1, $books->join('printed', ['b' => $mute]));
        self::assertSame(2, $books->join('ast', ['a' => $mute, 'b' => self::card('b')]), 'unreadable is a definition');
        $this->expectException(\LogicException::class);
        $books->join('ast', ['b' => $mute]);
    }

    public function test_a_book_is_named_after_the_card_defined_the_most_ways_and_its_verbs(): void
    {
        $books = new ScenarioBooks();
        $books->join('ast', ['a' => self::card('a', 'gain_power'), 'z' => self::card('z', 'draw', 'defeat')]);
        $books->join('ast', ['z' => self::card('z', 'draw')]);
        $books->join('ast', ['z' => self::card('z', 'draw', 'draw')]);
        $books->join('printed', ['z' => self::card('z')]);

        self::assertSame(
            ['z-draw-defeat', 'z-draw', 'z-draw-2', 'without-cardast'],
            array_column($books->written(), 'name'),
        );
    }

    /** @return array<string, mixed> a card of a book, its lines the verbs given */
    private static function card(string $slug, string ...$verbs): array
    {
        return [
            'printed' => ['slug' => $slug],
            'ast' => ['lines' => array_map(static fn (string $verb): array => ['verb' => $verb], $verbs)],
        ];
    }

    /** @return list<string> */
    private static function slugs(ScenarioBooks $books, int $rank): array
    {
        return array_column(array_column($books->written()[$rank]['cards'], 'printed'), 'slug');
    }
}
