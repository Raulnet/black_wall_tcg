<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\CardImport;

use App\Plugin\OnePieceCardGame\Entity\OnePieceAttribute;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;
use App\Plugin\OnePieceCardGame\Schema\JsonSchemaSubset;
use App\Plugin\OnePieceCardGame\Service\CardImport\AbsentBase;
use App\Plugin\OnePieceCardGame\Service\CardImport\DivergentPrinting;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardListPage;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardNormalizer;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardsRaw;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceNormalization;
use App\Plugin\OnePieceCardGame\Service\CardImport\PrintedSetIndex;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordExtractor;
use App\Tests\Plugin\OnePieceCardGame\CorpusInvariants;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **The raw list → the normalized corpus, from the tracked page to the tracked corpus** (one-piece E1/2.1).
 *
 * `Fixtures/cardlist-op16-sample.html` (2.1.1) is read by {@see OnePieceCardListPage}, serialized by
 * {@see OnePieceCardsRaw}, normalized, and must be `Fixtures/cards.normalized.sample.json` (1.2) field for field —
 * and validate `Cards.schema.json` 1.2 and the corpus invariants. Every other case edits that raw document.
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
        'UnclassifiedValue', 'CardRefusal', 'AbsentBase', 'DivergentPrinting', 'OnePieceNormalizationReport',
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
        self::assertSame([], $result->report->divergentPrintings);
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
        yield 'a series no Set lists' => ['seriesId', '999999'];
        yield 'a language that is not one of the list (1.2.1)' => ['language', 'ja'];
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

    /**
     * 1.4 (ADR 0200): a card says the language of the list its BASE printing was read from, and a Set the language of
     * the list that names it — whatever language another printing was served in. Since 2.1.5 a printing is read in
     * the words of its list, so the base printing made `en` prints the English forms of its French ones.
     */
    public function test_a_card_takes_the_language_of_its_base_printing_and_a_set_its_source(): void
    {
        $raw = self::edit(self::raw(), 'OP16-051', ['language' => 'en', 'category' => 'CHARACTER',
            'costLabel' => 'Cost', 'attribute' => 'Slash/Wisdom', 'color' => 'Blue']);
        $raw = self::edit($raw, 'OP16-001_p1', ['language' => 'en']);
        $raw['sets'][0]['source'] = 'en';
        $result = self::normalize($raw);

        self::assertSame('en', self::card($result, 'OP16-051')['language']);
        self::assertSame('fr', self::card($result, 'OP16-001')['language'], 'its base printing is French');
        $sources = array_column($result->document['sets'], 'source', 'seriesId');
        self::assertSame(['622116' => 'fr'], $sources, 'only the Sets cited are written, with their own source');
    }

    public function test_a_set_whose_source_is_not_a_language_of_the_list_refuses_the_document(): void
    {
        $raw = self::raw();
        $raw['sets'][0]['source'] = 'ja';

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('une source ni fr, ni en, ni asia-en');

        self::normalize($raw);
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
        $divergent = [new DivergentPrinting('OP16-001', 'OP16-001_p1', DivergentPrinting::PARALLEL, [
            'name' => ['base' => 'Portgas D. Ace', 'printing' => 'Ace'],
            'power' => ['base' => '5000', 'printing' => '6000'],
        ])];
        self::assertEquals($divergent, $result->report->divergentPrintings);
        self::assertSame(['name', 'power'], $result->report->divergentPrintings[0]->fields);
        self::assertSame(['p' => 1], $result->report->divergencesByNature());
        self::assertSame(['Portgas D. Ace', 5000], [$card['name'], $card['power']]);
        self::assertSame('SP CARD', $card['printings'][1]['rarity']);
    }

    public function test_two_sets_are_merged_and_a_printing_listed_outside_its_card_set_keeps_its_own(): void
    {
        $raw = self::raw();
        $base = array_column($raw['printings'], null, 'id')['OP16-019'];
        // Constructed: a parallel listed on the page of the OTHER Set (OP-10), read first — the grouping is over the
        // whole document, never page by page.
        array_unshift($raw['printings'], ['seriesId' => '622110', 'id' => 'OP16-019_p1'] + $base);
        $result = self::normalize($raw);
        $card = self::card($result, 'OP16-019');

        self::assertSame('622116', $card['set']);
        self::assertSame([['OP16-019', '622116'], ['OP16-019_p1', '622110']], array_map(
            static fn (array $printing): array => [$printing['id'], $printing['set']],
            $card['printings'],
        ));
        self::assertSame([
            ['seriesId' => '622110', 'code' => 'OP-10', 'name' => 'BOOSTER -SANG ROYAL- [OP-10]', 'source' => 'fr'],
            [
                'seriesId' => '622116',
                'code' => 'OP-16',
                'name' => "BOOSTER -L'HEURE DE LA BATAILLE DÉCISIVE- [OP-16]",
                'source' => 'fr',
            ],
        ], $result->document['sets'], 'Each Set under its selector label, entire (1.3).');
        self::assertSame([], CorpusInvariants::violations(self::decode($result->toJson())));
    }

    public function test_the_set_is_the_series_that_served_the_printing_and_its_extension_is_only_kept(): void
    {
        $result = self::normalize(self::edit(self::raw(), 'OP16-051', ['extension' => '-UN SET INCONNU- [OP-99]']));
        $card = self::card($result, 'OP16-051');

        self::assertSame([], $result->report->refusals);
        self::assertSame('622116', $card['set']);
        self::assertSame(['622116', '-UN SET INCONNU- [OP-99]'], [
            $card['printings'][0]['set'],
            $card['printings'][0]['extension'],
        ]);
    }

    public function test_a_full_width_digit_is_read_as_its_ascii_digit(): void
    {
        $raw = self::edit(self::raw(), 'OP16-051', ['cost' => "\u{FF16}", 'power' => "\u{FF17}000"]);
        $card = self::card(self::normalize($raw), 'OP16-051');

        self::assertSame([6, 7000], [$card['cost'], $card['power']]);
        self::assertSame("\u{FF16}", array_column($raw['printings'], null, 'id')['OP16-051']['cost']);
    }

    public function test_a_trigger_heading_followed_by_a_no_break_space_and_a_colon_is_kept_and_validates(): void
    {
        $trigger = "[Déclenchement]\u{A0}: Ajoutez jusqu'à 1 carte DON!! de votre deck DON!!.";
        $result = self::normalize(self::edit(self::raw(), 'OP16-019', ['trigger' => $trigger]));

        self::assertSame($trigger, self::card($result, 'OP16-019')['triggerText']);
        self::assertSame([], JsonSchemaSubset::validate(self::decode($result->toJson()), self::json(self::SCHEMA)));
    }

    public function test_a_reprint_identical_to_its_base_is_attached_as_another_printing(): void
    {
        $raw = self::raw();
        $base = array_column($raw['printings'], null, 'id')['OP16-051'];
        $raw['printings'][] = ['seriesId' => '622302', 'id' => 'OP16-051_r1',
            'image' => 'https://fr.onepiece-cardgame.com/images/cardlist/card/OP16-051_r1.webp?1'] + $base;
        $result = self::normalize($raw);
        $document = self::decode($result->toJson());

        self::assertSame([['OP16-051', true, '622116'], ['OP16-051_r1', false, '622302']], array_map(
            static fn (array $printing): array => [$printing['id'], $printing['base'], $printing['set']],
            self::card($result, 'OP16-051')['printings'],
        ));
        self::assertSame([], $result->report->refusals);
        // Identical to its base: attached, and NOT reported.
        self::assertSame([], $result->report->divergentPrintings);
        self::assertSame([], $result->report->divergenceRows());
        self::assertSame([], JsonSchemaSubset::validate($document, self::json(self::SCHEMA)));
        self::assertSame([], CorpusInvariants::violations($document));
    }

    public function test_a_reprint_that_differs_from_its_base_is_attached_and_reported_with_both_values(): void
    {
        $raw = self::raw();
        $base = array_column($raw['printings'], null, 'id')['OP16-051'];
        $raw['printings'][] = ['seriesId' => '622302', 'id' => 'OP16-051_r1', 'text' => 'Un autre texte.',
            'image' => 'https://fr.onepiece-cardgame.com/images/cardlist/card/OP16-051_r1.webp?1'] + $base;
        $result = self::normalize($raw);
        $card = self::card($result, 'OP16-051');
        $document = self::decode($result->toJson());

        // ⚖️ E1-17: no refusal, the card is its BASE printing, the reprint is attached and reported.
        self::assertSame([], $result->report->refusals);
        self::assertSame($base['text'], $card['text']);
        self::assertSame(['OP16-051', 'OP16-051_r1'], array_column($card['printings'], 'id'));
        self::assertEquals([new DivergentPrinting('OP16-051', 'OP16-051_r1', DivergentPrinting::REPRINT, [
            'text' => ['base' => $base['text'], 'printing' => 'Un autre texte.'],
        ])], $result->report->divergentPrintings);
        self::assertSame(['r' => 1], $result->report->divergencesByNature());
        self::assertSame([[
            'number' => 'OP16-051', 'printing' => 'OP16-051_r1', 'nature' => 'r', 'field' => 'text',
            'base' => $base['text'], 'printed' => 'Un autre texte.',
        ]], $result->report->divergenceRows());
        self::assertSame([], JsonSchemaSubset::validate($document, self::json(self::SCHEMA)));
        self::assertSame([], CorpusInvariants::violations($document));
    }

    public function test_a_reprint_without_its_base_is_an_absent_base_never_promoted(): void
    {
        $raw = self::raw();
        $base = array_column($raw['printings'], null, 'id')['OP16-051'];
        $raw['printings'][] = ['id' => 'OP16-200_r1', 'number' => 'OP16-200'] + $base;
        $result = self::normalize($raw);

        self::assertSame([['OP16-200', ['OP16-200_r1']]], array_map(
            static fn (AbsentBase $absent): array => [$absent->number, $absent->printingIds],
            $result->report->absentBases,
        ));
        self::assertNotContains('OP16-200', array_column($result->document['cards'], 'number'));
    }

    public function test_the_same_printing_served_by_two_series_is_one_printing_in_one_series(): void
    {
        $raw = self::raw();
        $base = array_column($raw['printings'], null, 'id')['OP16-051'];
        // Served first by PRB-02 and PRB-01: the series whose code names OP16 is kept.
        array_unshift($raw['printings'], ['seriesId' => '622302'] + $base, ['seriesId' => '622301'] + $base);
        $card = self::card(self::normalize($raw), 'OP16-051');
        self::assertSame([['OP16-051', '622116']], array_map(
            static fn (array $printing): array => [$printing['id'], $printing['set']],
            $card['printings'],
        ));

        // Served by PRB-02 and PRB-01 only: no code names OP16, the smallest series id is kept.
        $raw = self::edit(self::raw(), 'OP16-051', ['seriesId' => '622302']);
        $raw['printings'][] = ['seriesId' => '622301'] + array_column($raw['printings'], null, 'id')['OP16-051'];
        self::assertSame('622301', self::card(self::normalize($raw), 'OP16-051')['set']);
    }

    public function test_either_half_of_a_double_code_names_the_prefix_of_a_number(): void
    {
        $sets = PrintedSetIndex::fromRaw(self::raw()['sets']);

        self::assertSame('622115', $sets->seriesOf('EB04-061', ['622117', '622115']));
        self::assertSame('622115', $sets->seriesOf('OP15-001', ['622302', '622115']));
        self::assertSame('622116', $sets->seriesOf('EB04-061', ['622302', '622116']));
        self::assertSame('622035', $sets->seriesOf('P-105', ['622901', '622035']), 'a promo: no code, the smallest');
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
            $page->printings($html)->forSeries('622116', 'fr'),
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
