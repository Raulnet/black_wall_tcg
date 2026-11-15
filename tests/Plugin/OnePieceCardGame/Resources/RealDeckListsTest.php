<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Resources;

use App\Plugin\OnePieceCardGame\Service\DeckImport\DeckListForm;
use App\Plugin\OnePieceCardGame\Service\DeckImport\OnePieceDeckListParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The four real deck lists Raulnet exported from onepiecetopdecks (one-piece E2/2.1.1, ADR 0198), copied verbatim in
 * `Fixtures/decks/`, and the one of them tracked in `Resources/Decks/`.
 *
 * Each reads in the JSON-array form without a single reported element, as one Leader and fifty copies. Which of their
 * numbers the tracked corpus lacks is PINNED, as measured on 2026-11-15: three lists stay out of `Resources/Decks/`
 * for it while ⚖️ E1-10 is open, and a corpus that comes to serve those Sets turns this test red on purpose. Legality
 * is not read here (E2/3.1).
 */
final class RealDeckListsTest extends TestCase
{
    private const PLUGIN = __DIR__ . '/../../../../src/Plugin/OnePieceCardGame';
    private const FIXTURES = __DIR__ . '/../Fixtures/decks';
    private const TRACKED = 'koala_hand_cream_11_10_2026.txt';

    /** @var array<string, string>|null card number => category */
    private static ?array $corpus = null;

    /**
     * @return array<string, array{string, list<string>}> file => the numbers the tracked corpus lacks
     */
    public static function lists(): array
    {
        return [
            'black_teach' => ['black_teach_sabotee_yp_11_08_2026.txt', ['OP07-096']],
            'koala' => [self::TRACKED, []],
            'purple_kaido' => [
                'purple_kaido_shimomon_11_12_2026.txt',
                ['OP01-094', 'OP07-076', 'OP08-074', 'ST04-017'],
            ],
            'robin' => ['robin_dalen_11_12_2026.txt', ['OP06-115']],
        ];
    }

    /**
     * @param list<string> $absent
     */
    #[DataProvider('lists')]
    public function test_a_real_list_reads_without_a_reported_element(string $file, array $absent): void
    {
        $text = (string) file_get_contents(self::FIXTURES . '/' . $file);
        $list = (new OnePieceDeckListParser())->parse($text);

        self::assertSame(DeckListForm::JsonArray, $list->form);
        self::assertTrue($list->report->isEmpty(), json_encode($list->report->toArray(), \JSON_THROW_ON_ERROR));
        self::assertSame(basename($file, '.txt'), $list->name);
        self::assertSame(51, array_sum($list->quantities()), 'One Leader and fifty copies.');
        $missing = array_values(array_diff(array_keys($list->quantities()), array_keys(self::corpus())));
        sort($missing);
        self::assertSame($absent, $missing, 'The numbers the tracked corpus lacks (⚖️ E1-10).');
    }

    /**
     * @param list<string> $absent
     */
    #[DataProvider('lists')]
    public function test_a_real_list_has_one_leader_once(string $file, array $absent): void
    {
        $quantities = (new OnePieceDeckListParser())->parse((string) file_get_contents(self::FIXTURES . '/' . $file))
            ->quantities();
        $leaders = array_filter(
            $quantities,
            static fn (string $number): bool => 'leader' === (self::corpus()[$number] ?? null),
            \ARRAY_FILTER_USE_KEY,
        );

        self::assertSame([array_key_first($quantities) => 1], $leaders, 'The Leader is the only one, written first.');
        self::assertNotContains(array_key_first($quantities), $absent);
    }

    public function test_the_tracked_real_list_is_its_fixture_byte_for_byte_and_the_only_one_tracked(): void
    {
        self::assertFileEquals(
            self::FIXTURES . '/' . self::TRACKED,
            self::PLUGIN . '/Resources/Decks/' . self::TRACKED,
        );

        $tracked = array_map('basename', glob(self::PLUGIN . '/Resources/Decks/*.txt') ?: []);
        self::assertSame(
            [self::TRACKED],
            array_values(array_filter($tracked, static fn (string $f): bool => !str_starts_with($f, 'demonstration-'))),
            'A list naming a card the corpus lacks makes onepiece:decks:import, hence make db, fail.',
        );
    }

    /**
     * @return array<string, string>
     */
    private static function corpus(): array
    {
        if (null === self::$corpus) {
            /** @var array{cards: list<array{number: string, category: string}>} $data */
            $data = json_decode(
                (string) file_get_contents(self::PLUGIN . '/Cards/cards.normalized.json'),
                true,
                flags: \JSON_THROW_ON_ERROR,
            );
            self::$corpus = array_column($data['cards'], 'category', 'number');
        }

        return self::$corpus;
    }
}
