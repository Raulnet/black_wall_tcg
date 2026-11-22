<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\CardImport;

use App\Plugin\OnePieceCardGame\Schema\JsonSchemaSubset;
use App\Plugin\OnePieceCardGame\Service\CardImport\CardListBlockReport;
use App\Plugin\OnePieceCardGame\Service\CardImport\CardListReading;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardListPage;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardsRaw;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **The raw `cards.json`: its shape closed by `CardsRaw.schema.json`, and confronted with the 1.2 fixture**
 * (one-piece E1/2.1.1).
 *
 * The confrontation says, card by card, that the raw value is the one the normalized fixture was drawn from — up to
 * a normalization this test DESCRIBES and does not implement in `src/` (that is the 2.1's): a `-` is `null`, a
 * number is an integer, `.cost` is a cost or a life by its label, a list is cut on `/`. The category, the colours
 * and the attributes are vocabulary (enums) and are left to the 2.1.
 */
final class OnePieceCardsRawTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../../../..';
    private const SCHEMA = self::ROOT . '/src/Plugin/OnePieceCardGame/Resources/Schema/CardsRaw.schema.json';
    private const SOURCES = self::ROOT . '/src/Plugin/OnePieceCardGame/Service/CardImport';
    /**
     * The READING classes (2.1.1), named: the directory also holds the image downloader (2.3), whose French prose
     * (« au lieu de ») is not vocabulary, and the normalizer (2.1), whose whole job is the vocabulary.
     */
    private const READING = [
        'OnePieceCardListPage', 'CardListPrinting', 'CardListSet', 'CardListReading', 'CardListBlockReport',
        'CardListText', 'CardListImageUrl', 'CardListNote', 'OnePieceCardsRaw',
    ];
    private const PAGE = __DIR__ . '/../../Fixtures/cardlist-op16-sample.html';
    private const NORMALIZED = __DIR__ . '/../../Fixtures/cards.normalized.sample.json';

    public function test_the_schema_uses_only_the_keywords_the_subset_validates(): void
    {
        self::assertSame([], JsonSchemaSubset::unsupportedKeywords(self::json(self::SCHEMA)));
    }

    public function test_the_serialized_page_validates_the_schema_in_a_stable_key_order(): void
    {
        $raw = self::raw();

        self::assertSame([], JsonSchemaSubset::validate($raw, self::json(self::SCHEMA)));
        self::assertSame(['version', 'source', 'retrievedOn', 'sets', 'printings'], array_keys($raw));
        self::assertSame('1.5', $raw['version']);
        self::assertSame(['seriesId', 'label', 'source'], array_keys($raw['sets'][0]));
        self::assertSame(
            ['seriesId', 'language', 'id', 'number', 'rarity', 'category', 'name', 'costLabel', 'cost', 'attribute',
                'power', 'counter', 'color', 'block', 'types', 'text', 'trigger', 'extension', 'note', 'image'],
            array_keys($raw['printings'][0]),
        );
        self::assertCount(39, $raw['sets']);
        self::assertCount(10, $raw['printings']);
    }

    public function test_the_json_is_the_same_document_byte_for_byte_on_each_call(): void
    {
        $page = new OnePieceCardListPage();
        $html = (string) file_get_contents(self::PAGE);
        $json = static fn (): string => OnePieceCardsRaw::toJson(
            OnePieceCardListPage::PAGE_URL,
            '2026-11-15',
            $page->sets($html),
            $page->printings($html)->forSeries('622116', 'fr'),
        );

        self::assertSame($json(), $json());
        self::assertStringEndsWith("}\n", $json());
        self::assertStringContainsString("\u{A0}", $json());
        self::assertSame(self::raw(), json_decode($json(), true, 512, \JSON_THROW_ON_ERROR));
    }

    public function test_a_reading_that_reports_a_block_is_refused(): void
    {
        $reading = new CardListReading([], [new CardListBlockReport('XX01-002', 4, ['.power absent'])]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('XX01-002#4 : .power absent');

        OnePieceCardsRaw::toArray(OnePieceCardListPage::PAGE_URL, '2026-11-15', [], $reading);
    }

    public function test_a_reading_that_names_no_language_is_refused(): void
    {
        $page = new OnePieceCardListPage();
        $html = (string) file_get_contents(self::PAGE);
        $reading = $page->printings($html);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('ne nomme pas la langue');

        OnePieceCardsRaw::toArray(
            OnePieceCardListPage::PAGE_URL,
            '2026-11-15',
            $page->sets($html),
            new CardListReading($reading->printings, [], '622116'),
        );
    }

    /** Raw 1.2 (ADR 0200): the French list poses `fr` on each of its Sets and on each printing its pages serve. */
    public function test_the_french_list_poses_fr_on_every_set_and_every_printing(): void
    {
        $raw = self::raw();

        self::assertSame(['fr'], array_values(array_unique(array_column($raw['sets'], 'source'))));
        self::assertSame(['fr'], array_values(array_unique(array_column($raw['printings'], 'language'))));
    }

    public function test_a_reading_that_names_no_series_is_refused(): void
    {
        $page = new OnePieceCardListPage();
        $html = (string) file_get_contents(self::PAGE);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('ne nomme pas la série');

        OnePieceCardsRaw::toArray(
            OnePieceCardListPage::PAGE_URL,
            '2026-11-15',
            $page->sets($html),
            $page->printings($html),
        );
    }

    public function test_the_same_printing_served_by_two_series_is_two_entries_each_with_its_series(): void
    {
        $page = new OnePieceCardListPage();
        $html = (string) file_get_contents(self::PAGE);
        $reading = $page->printings($html);
        $raw = OnePieceCardsRaw::toArray(
            OnePieceCardListPage::PAGE_URL,
            '2026-11-15',
            $page->sets($html),
            $reading->forSeries('622116', 'fr'),
            $reading->forSeries('622301', 'fr'),
        );

        self::assertCount(20, $raw['printings']);
        self::assertSame([], JsonSchemaSubset::validate($raw, self::json(self::SCHEMA)));
        $served = array_filter($raw['printings'], static fn (array $p): bool => $p['id'] === 'OP16-001');
        self::assertSame(['622116', '622301'], array_column($served, 'seriesId'));
    }

    /**
     * @param callable(array<string, mixed>): array<string, mixed> $mutilate
     */
    #[DataProvider('refusals')]
    public function test_the_schema_refuses(callable $mutilate): void
    {
        self::assertNotSame([], JsonSchemaSubset::validate($mutilate(self::raw()), self::json(self::SCHEMA)));
    }

    /**
     * @return iterable<string, array{callable(array<string, mixed>): array<string, mixed>}>
     */
    public static function refusals(): iterable
    {
        yield 'a property no one declares' => [static fn (array $raw): array => [...$raw, 'corpus' => '1.1']];
        yield 'the version 1.0' => [static fn (array $raw): array => [...$raw, 'version' => '1.0']];
        yield 'a printing without its series' => [static function (array $raw): array {
            unset($raw['printings'][0]['seriesId']);

            return $raw;
        }];
        yield 'a printing without its note key' => [static function (array $raw): array {
            unset($raw['printings'][0]['note']);

            return $raw;
        }];
        yield 'a note as a bare string' => [static function (array $raw): array {
            $raw['printings'][0]['note'] = 'Cartes Errata';

            return $raw;
        }];
        yield 'a note with a relative link' => [static function (array $raw): array {
            $raw['printings'][0]['note'] = ['text' => 'Cartes Errata', 'url' => '/topics/notice-st29.php'];

            return $raw;
        }];
        yield 'a printing without its trigger key' => [static function (array $raw): array {
            unset($raw['printings'][0]['trigger']);

            return $raw;
        }];
        yield 'a power read as a number' => [static function (array $raw): array {
            $raw['printings'][0]['power'] = 5000;

            return $raw;
        }];
        yield 'a relative image' => [static function (array $raw): array {
            $raw['printings'][0]['image'] = '../images/cardlist/card/OP16-001.webp';

            return $raw;
        }];
        yield 'a Set without a series id' => [static function (array $raw): array {
            $raw['sets'][0]['seriesId'] = '';

            return $raw;
        }];
        yield 'an unknown printing field' => [static function (array $raw): array {
            $raw['printings'][0]['keywords'] = [];

            return $raw;
        }];
    }

    public function test_each_of_the_six_cards_is_the_raw_the_normalized_fixture_was_drawn_from(): void
    {
        $raw = array_column(self::raw()['printings'], null, 'id');
        $normalized = self::json(self::NORMALIZED);
        $integer = static fn (string $printed): ?int => $printed === '-' ? null : (int) $printed;

        self::assertCount(6, $normalized['cards']);
        foreach ($normalized['cards'] as $card) {
            $printed = $raw[$card['number']];
            $life = $printed['costLabel'] === 'Vie';

            self::assertSame($card['name'], $printed['name']);
            self::assertSame($card['text'], $printed['text']);
            self::assertSame($card['triggerText'], $printed['trigger']);
            self::assertSame($card['block'], $printed['block']);
            self::assertSame($card['power'], $integer($printed['power']));
            self::assertSame($card['counter'], $integer($printed['counter']));
            self::assertSame($card[$life ? 'life' : 'cost'], $integer($printed['cost']));
            self::assertNull($card[$life ? 'cost' : 'life']);
            self::assertSame($card['types'], explode('/', $printed['types']));
            self::assertSame($card['colors'], explode('/', mb_strtolower($printed['color'])));
            foreach ($card['printings'] as $printing) {
                self::assertSame($printing['rarity'], $raw[$printing['id']]['rarity']);
                self::assertSame($printing['image'], $raw[$printing['id']]['image']);
                self::assertSame($card['number'], $raw[$printing['id']]['number']);
            }
        }
    }

    /**
     * The service reads the page's markup, never the game: no class of `Entity/`, no dictionary, and no string
     * literal that is a value of the plugin's vocabulary or a category, a colour, a label the source prints.
     */
    public function test_the_reading_knows_no_vocabulary_of_the_game(): void
    {
        $printed = ['LEADER', 'PERSONNAGE', 'ÉVÉNEMENTS', 'LIEU', 'Coût', 'Vie', 'Puissance', 'Contre',
            'Déclenchement',
            'Rouge', 'Vert', 'Bleu', 'Violet', 'Noir', 'Jaune', 'Frappe', 'Tranche', 'Spécial', 'Sagesse', 'Distance',
            'leader', 'personnage', 'evenement', 'lieu', 'don', 'rouge', 'vert', 'bleu', 'violet', 'noir', 'jaune',
            'frappe', 'tranche', 'distance', 'special', 'sagesse', 'interrogation'];
        $files = array_map(static fn (string $class): string => self::SOURCES . "/{$class}.php", self::READING);

        foreach ($files as $file) {
            self::assertFileExists($file);
            foreach (token_get_all((string) file_get_contents($file)) as $token) {
                if (!is_array($token)) {
                    continue;
                }
                if (in_array($token[0], [\T_NAME_QUALIFIED, \T_NAME_FULLY_QUALIFIED], true)) {
                    self::assertDoesNotMatchRegularExpression('/Entity|Keyword|Dictionary/', $token[1], $file);
                }
                if (in_array($token[0], [\T_CONSTANT_ENCAPSED_STRING, \T_ENCAPSED_AND_WHITESPACE], true)) {
                    self::assertDoesNotMatchRegularExpression(
                        '/(?<![\p{L}])(' . implode('|', $printed) . ')(?![\p{L}])|keywords\.json/u',
                        $token[1],
                        basename($file) . ' : ' . $token[1],
                    );
                }
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function raw(): array
    {
        $page = new OnePieceCardListPage();
        $html = (string) file_get_contents(self::PAGE);

        return OnePieceCardsRaw::toArray(
            'https://fr.onepiece-cardgame.com/cardlist/',
            '2026-11-15',
            $page->sets($html),
            $page->printings($html)->forSeries('622116', 'fr'),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private static function json(string $path): array
    {
        $decoded = json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        return $decoded;
    }
}
