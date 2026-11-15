<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Resources;

use App\Plugin\OnePieceCardGame\Service\DeckImport\OnePieceDeckListParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The two tracked demonstration lists of `Resources/Decks/` (one-piece E2/4.1, ⚖️ E2-5): each one reads without a
 * single reported line, says what it is, and is composed to be legal under the construction rules of the Règles
 * complètes (5.1.2) as read from the tracked corpus — one Leader, fifty cards of its colours among Characters,
 * Events and Stages, at most four of a number, every number with a base printing — and holds none of the cards whose text
 * modifies those rules (`deck-construction-overrides.json`).
 *
 * It reads files, never the database: it says the lists are composed as declared, not that the plugin's legality
 * (E2/3.1) agrees. It reads the `demonstration-*.txt` files only: the real list tracked beside them (E2/2.1.1) is a
 * deck as published, whose Leader is a construction override, and `RealDeckListsTest` holds what it must hold.
 */
final class DemonstrationDecksTest extends TestCase
{
    private const PLUGIN = __DIR__ . '/../../../../src/Plugin/OnePieceCardGame';
    private const DECKS = self::PLUGIN . '/Resources/Decks';
    private const MAIN_CATEGORIES = ['personnage', 'evenement', 'lieu'];

    /** @var array<string, array{category: string, colors: list<string>, base: bool}>|null */
    private static ?array $corpus = null;

    public function test_there_are_two_lists_one_single_coloured_leader_and_one_two_coloured(): void
    {
        $colours = [];
        foreach (self::lists() as [$file]) {
            $colours[] = \count(self::corpus()[$this->leader($file)]['colors']);
        }
        sort($colours);

        self::assertSame([1, 2], $colours);
    }

    #[DataProvider('lists')]
    public function test_a_list_reads_as_written_and_says_it_is_a_demonstration(string $file): void
    {
        $text = (string) file_get_contents($file);
        $list = (new OnePieceDeckListParser())->parse($text);

        self::assertTrue($list->report->isEmpty(), json_encode($list->report->toArray(), \JSON_THROW_ON_ERROR));
        self::assertStringContainsString('Démonstration', $list->name);
        self::assertStringStartsWith('// Liste de démonstration, pas un deck de tournoi', $text);
    }

    #[DataProvider('lists')]
    public function test_a_list_is_one_leader_and_fifty_cards_of_its_colours(string $file): void
    {
        $quantities = (new OnePieceDeckListParser())->parse((string) file_get_contents($file))->quantities();
        $leader = $this->leader($file);
        $leaderColours = self::corpus()[$leader]['colors'];
        $overrides = self::overrides();
        $main = 0;
        foreach ($quantities as $number => $quantity) {
            self::assertArrayHasKey($number, self::corpus(), $number . ' is not a card of the tracked corpus.');
            $card = self::corpus()[$number];
            self::assertTrue($card['base'], $number . ' has no base printing.');
            self::assertNotContains($number, $overrides, $number . ' modifies the construction rules.');
            self::assertLessThanOrEqual(4, $quantity, $number . ': more than four copies (5.1.2.3).');
            if ($number === $leader) {
                self::assertSame(1, $quantity);
                continue;
            }
            self::assertContains($card['category'], self::MAIN_CATEGORIES, $number . ' (5.1.2.1).');
            self::assertSame([], array_diff($card['colors'], $leaderColours), $number . ' is off-colour (5.1.2.2).');
            $main += $quantity;
        }

        self::assertSame(50, $main, '5.1.2: a deck of fifty cards.');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function lists(): array
    {
        $lists = [];
        foreach (glob(self::DECKS . '/demonstration-*.txt') ?: [] as $file) {
            $lists[basename($file)] = [$file];
        }

        return $lists;
    }

    private function leader(string $file): string
    {
        $quantities = (new OnePieceDeckListParser())->parse((string) file_get_contents($file))->quantities();
        $leaders = array_values(array_filter(
            array_keys($quantities),
            static fn (string $number): bool => 'leader' === (self::corpus()[$number]['category'] ?? null),
        ));
        self::assertCount(1, $leaders, basename($file) . ': exactly one Leader (5.1.2).');

        return $leaders[0];
    }

    /**
     * @return array<string, array{category: string, colors: list<string>, base: bool}>
     */
    private static function corpus(): array
    {
        if (null === self::$corpus) {
            /**
             * @var array{cards: list<array{
             *     number: string, category: string, colors: list<string>, printings: list<array{id: string, base: bool}>
             * }>} $data
             */
            $data = json_decode(
                (string) file_get_contents(self::PLUGIN . '/Cards/cards.normalized.json'),
                true,
                flags: \JSON_THROW_ON_ERROR,
            );
            self::$corpus = [];
            foreach ($data['cards'] as $card) {
                $base = array_filter(
                    $card['printings'],
                    static fn (array $printing): bool => $printing['base'] && $printing['id'] === $card['number'],
                );
                self::$corpus[$card['number']] = [
                    'category' => $card['category'],
                    'colors' => $card['colors'],
                    'base' => [] !== $base,
                ];
            }
        }

        return self::$corpus;
    }

    /**
     * @return list<string> the card numbers of the tracked construction overrides
     */
    private static function overrides(): array
    {
        /** @var array{overrides: list<array{number: string}>} $data */
        $data = json_decode(
            (string) file_get_contents(self::PLUGIN . '/Resources/Dictionary/deck-construction-overrides.json'),
            true,
            flags: \JSON_THROW_ON_ERROR,
        );

        return array_column($data['overrides'], 'number');
    }
}
