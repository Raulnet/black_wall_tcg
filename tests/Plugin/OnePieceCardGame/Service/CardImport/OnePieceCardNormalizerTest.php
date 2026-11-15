<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\CardImport;

use App\Plugin\OnePieceCardGame\Entity\OnePieceAttribute;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;
use App\Plugin\OnePieceCardGame\Service\CardImport\AbsentBase;
use App\Plugin\OnePieceCardGame\Service\CardImport\DivergentParallel;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardListPage;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardNormalizer;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardsRaw;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceNormalization;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordExtractor;
use App\Tests\Plugin\OnePieceCardGame\CorpusInvariants;
use App\Tests\Plugin\OnePieceCardGame\JsonSchemaSubset;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **The raw list → the normalized corpus, from the tracked page to the tracked corpus** (one-piece E1/2.1).
 *
 * `Fixtures/cardlist-op16-sample.html` (2.1.1) is read by {@see OnePieceCardListPage}, serialized by
 * {@see OnePieceCardsRaw}, normalized, and must be `Fixtures/cards.normalized.sample.json` (1.2) field for field —
 * and validate `Cards.schema.json` 1.1 and the corpus invariants. Every other case edits that raw document.
 *
 * @phpstan-type Raw array{source: string, retrievedOn: string, sets: list<array<string, string>>,
 *                         printings: list<array<string, mixed>>}
 */
final class OnePieceCardNormalizerTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../../../..';
    private const PLUGIN = self::ROOT . '/src/Plugin/OnePieceCardGame';
    private const DICTIONARY = self::PLUGIN . '/Resources/Dictionary/keywords.json';
    private const SCHEMA = self::PLUGIN . '/Resources/Schema/Cards.schema.json';
    private const PAGE = __DIR__ . '/../../Fixtures/cardlist-op16-sample.html';
    private const NORMALIZED = __DIR__ . '/../../Fixtures/cards.normalized.sample.json';
    private const RETRIEVED_ON = '2026-11-15';
    /** The classes of the normalizer (2.1), read by the source test. */
    private const NORMALIZER = [
        'OnePieceCardNormalizer', 'PrintedVocabulary', 'PrintedSetIndex', 'PrintedCharacteristics',
        'UnclassifiedValue', 'CardRefusal', 'AbsentBase', 'DivergentParallel', 'OnePieceNormalizationReport',
        'OnePieceNormalization',
    ];

    public function test_the_sample_page_gives_the_six_cards_of_the_normalized_fixture(): void
    {
        $result = self::normalize(self::raw());
        $document = self::decode($result->toJson());

        self::assertSame(self::json(self::NORMALIZED), $document);
        self::assertSame([], JsonSchemaSubset::validate($document, self::json(self::SCHEMA)));
        self::assertSame([], CorpusInvariants::violations($document));
        self::assertSame(6, $result->report->cards);
        self::assertSame(10, $result->report->printings);
        self::assertSame([], $result->report->refusals);
        self::assertSame([], $result->report->absentBases);
        self::assertSame([], $result->report->divergentParallels);
        // A cited card name (2.1.2) is not a keyword: it stays out of the corpus and is reported.
        self::assertSame(['[Monkey D. Luffy]' => ['OP16-001']], $result->report->undeclaredBrackets);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function unknownValues(): iterable
    {
        // The list's form of a DON!! card has never been seen: it is not guessed, it is refused by name.
        yield 'a category' => ['category', 'DON!!'];
        yield 'a colour' => ['color', 'Rouge/Rose'];
        yield 'an attribute' => ['attribute', 'Feu'];
        yield 'a number that is none' => ['power', '5 000'];
        yield 'a cost label' => ['costLabel', 'Prix'];
        yield 'an extension no Set carries' => ['extension', '-UN SET INCONNU- [OP-99]'];
    }

    #[DataProvider('unknownValues')]
    public function test_a_value_out_of_vocabulary_refuses_that_card_by_name(string $field, string $value): void
    {
        $raw = self::edit(self::raw(), 'OP16-051', [$field => $value]);
        $result = self::normalize($raw);

        self::assertCount(1, $result->report->refusals);
        $refusal = $result->report->refusals[0];
        self::assertSame(['OP16-051', $field, $value], [$refusal->number, $refusal->field, $refusal->value]);
        self::assertSame([$field => 1], $result->report->refusalsByField());
        // The rest of the corpus is produced.
        self::assertSame(5, $result->report->cards);
        self::assertNotContains('OP16-051', array_column($result->document['cards'], 'number'));
    }

    public function test_a_printing_id_of_another_number_refuses_the_card(): void
    {
        $result = self::normalize(self::edit(self::raw(), 'OP16-001_p1', ['id' => 'OP16-002_p1']));

        self::assertSame(['OP16-001', 'id', 'OP16-002_p1'], [
            $result->report->refusals[0]->number,
            $result->report->refusals[0]->field,
            $result->report->refusals[0]->value,
        ]);
    }

    public function test_a_number_without_its_base_printing_is_reported_never_invented(): void
    {
        $raw = self::raw();
        $raw['printings'] = array_values(array_filter(
            $raw['printings'],
            static fn (array $printing): bool => $printing['id'] !== 'OP16-001',
        ));
        $result = self::normalize($raw);

        self::assertEquals([new AbsentBase('OP16-001', ['OP16-001_p1'])], $result->report->absentBases);
        self::assertSame(5, $result->report->cards);
        self::assertSame(8, $result->report->printings);
        self::assertSame([], $result->report->refusals);
        self::assertNotContains('OP16-001', array_column($result->document['cards'], 'number'));
    }

    public function test_a_parallel_printing_other_characteristics_is_reported_and_the_card_keeps_its_base(): void
    {
        $raw = self::edit(self::raw(), 'OP16-001_p1', ['name' => 'Ace', 'power' => '6000', 'rarity' => 'SP CARD']);
        $result = self::normalize($raw);
        $card = self::card($result, 'OP16-001');

        // The rarity differs legitimately: it lives on the printing, and is not a divergence.
        $divergent = [new DivergentParallel('OP16-001_p1', ['name', 'power'])];
        self::assertEquals($divergent, $result->report->divergentParallels);
        self::assertSame(['Portgas D. Ace', 5000], [$card['name'], $card['power']]);
        self::assertSame('SP CARD', $card['printings'][1]['rarity']);
    }

    public function test_two_sets_are_merged_and_a_printing_listed_outside_its_card_set_keeps_its_own(): void
    {
        $raw = self::raw();
        $base = array_column($raw['printings'], null, 'id')['OP16-019'];
        // Constructed: a parallel listed on the page of the OTHER Set (OP-10), read first — the grouping is over the
        // whole document, never page by page.
        array_unshift($raw['printings'], ['id' => 'OP16-019_p1', 'extension' => '-SANG ROYAL- [OP-10]'] + $base);
        $result = self::normalize($raw);
        $card = self::card($result, 'OP16-019');

        self::assertSame('622116', $card['set']);
        self::assertSame([['OP16-019', '622116'], ['OP16-019_p1', '622110']], array_map(
            static fn (array $printing): array => [$printing['id'], $printing['set']],
            $card['printings'],
        ));
        self::assertSame([
            ['seriesId' => '622110', 'code' => 'OP-10', 'name' => 'BOOSTER -SANG ROYAL-'],
            ['seriesId' => '622116', 'code' => 'OP-16', 'name' => "-L'HEURE DE LA BATAILLE DÉCISIVE-"],
        ], $result->document['sets']);
        self::assertSame([], CorpusInvariants::violations(self::decode($result->toJson())));
    }

    public function test_the_same_raw_document_in_any_order_gives_the_same_bytes(): void
    {
        $raw = self::raw();
        $json = self::normalize($raw)->toJson();
        $shuffled = $raw;
        $shuffled['printings'] = array_merge(
            array_reverse(array_slice($raw['printings'], 5)),
            array_slice($raw['printings'], 0, 5),
        );
        $shuffled['sets'] = array_reverse($raw['sets']);
        $twice = $raw;
        $twice['printings'] = [...$raw['printings'], ...array_reverse($raw['printings'])];

        self::assertSame($json, self::normalize($raw)->toJson());
        self::assertSame($json, self::normalize($shuffled)->toJson());
        // The same printing read on two pages is one printing.
        self::assertSame($json, self::normalize($twice)->toJson());
    }

    public function test_a_printed_dash_is_null_for_power_counter_cost_and_text(): void
    {
        $raw = self::edit(self::raw(), 'OP16-051', ['power' => '-', 'counter' => '-', 'cost' => '-', 'text' => '-']);
        $result = self::normalize($raw);
        $card = self::card($result, 'OP16-051');

        self::assertSame([null, null, null, null, []], [
            $card['power'],
            $card['counter'],
            $card['cost'],
            $card['text'],
            $card['keywords'],
        ]);
        // Schema 1.1: a Character may print no cost (ADR 0186).
        self::assertSame([], JsonSchemaSubset::validate(self::decode($result->toJson()), self::json(self::SCHEMA)));
    }

    public function test_the_cost_of_a_leader_is_read_as_its_life(): void
    {
        $raw = self::raw();
        $printed = array_column($raw['printings'], null, 'id')['OP16-001'];
        $card = self::card(self::normalize($raw), 'OP16-001');

        self::assertSame(['Vie', '5'], [$printed['costLabel'], $printed['cost']]);
        self::assertSame([5, null], [$card['life'], $card['cost']]);
    }

    public function test_two_colours_and_two_attributes_are_two_values_each(): void
    {
        $result = self::normalize(self::raw());

        self::assertSame(['vert', 'bleu'], self::card($result, 'OP16-022')['colors']);
        self::assertSame(['tranche', 'sagesse'], self::card($result, 'OP16-051')['attributes']);
        self::assertSame([], self::card($result, 'OP16-019')['attributes']);
    }

    /**
     * The normalizer writes no enum value and no keyword: the enum values come from the enums (by a fold or by a
     * case), the keywords from the extractor. Its string literals are read, comments set aside.
     */
    public function test_no_enum_value_nor_keyword_form_is_written_in_the_normalizer(): void
    {
        $values = array_map(static fn (\BackedEnum $case): string => $case->value, [
            ...OnePieceCardCategory::cases(), ...OnePieceColor::cases(), ...OnePieceAttribute::cases(),
        ]);
        $forms = [];
        foreach (self::json(self::DICTIONARY)['keywords'] as $entry) {
            $forms[] = $entry['printed'];
            array_push($forms, ...array_column($entry['variants'] ?? [], 'form'));
        }

        foreach (self::NORMALIZER as $class) {
            $file = self::PLUGIN . "/Service/CardImport/{$class}.php";
            self::assertFileExists($file);
            foreach (token_get_all((string) file_get_contents($file)) as $token) {
                $strings = [\T_CONSTANT_ENCAPSED_STRING, \T_ENCAPSED_AND_WHITESPACE];
                if (!is_array($token) || !in_array($token[0], $strings, true)) {
                    continue;
                }
                $literal = trim($token[1], '\'"');
                self::assertNotContains($literal, $values, "{$class} : {$token[1]}");
                self::assertStringNotContainsString('keywords.json', $literal, $class);
                foreach ($forms as $form) {
                    self::assertDoesNotMatchRegularExpression(
                        '/(?<![\p{L}])' . preg_quote($form, '/') . '(?![\p{L}])/u',
                        $literal,
                        "{$class} : {$token[1]}",
                    );
                }
            }
        }
    }

    /**
     * @param Raw $raw
     */
    private static function normalize(array $raw): OnePieceNormalization
    {
        return (new OnePieceCardNormalizer(new OnePieceKeywordExtractor(self::DICTIONARY)))->normalize($raw);
    }

    /**
     * @return Raw
     */
    private static function raw(): array
    {
        $html = (string) file_get_contents(self::PAGE);
        $page = new OnePieceCardListPage();

        return OnePieceCardsRaw::toArray(
            OnePieceCardListPage::PAGE_URL,
            self::RETRIEVED_ON,
            $page->sets($html),
            $page->printings($html)->forSeries('622116'),
        );
    }

    /**
     * @param Raw                        $raw
     * @param array<string, string|null> $changes
     *
     * @return Raw
     */
    private static function edit(array $raw, string $id, array $changes): array
    {
        foreach ($raw['printings'] as $index => $printing) {
            if ($printing['id'] === $id) {
                $raw['printings'][$index] = $changes + $printing;
            }
        }

        return $raw;
    }

    /**
     * @return array<string, mixed>
     */
    private static function card(OnePieceNormalization $result, string $number): array
    {
        $cards = array_column($result->document['cards'], null, 'number');
        self::assertArrayHasKey($number, $cards);

        return $cards[$number];
    }

    /**
     * @return array<string, mixed>
     */
    private static function json(string $path): array
    {
        return self::decode((string) file_get_contents($path));
    }

    /**
     * @return array<string, mixed>
     */
    private static function decode(string $json): array
    {
        $decoded = json_decode($json, true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        return $decoded;
    }
}
