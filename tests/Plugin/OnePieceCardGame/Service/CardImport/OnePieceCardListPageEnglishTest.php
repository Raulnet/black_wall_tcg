<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\CardImport;

use App\Plugin\OnePieceCardGame\Entity\OnePieceAttribute;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardLanguage;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;
use App\Plugin\OnePieceCardGame\Schema\JsonSchemaSubset;
use App\Plugin\OnePieceCardGame\Service\CardImport\CardListPrinting;
use App\Plugin\OnePieceCardGame\Service\CardImport\CardListReading;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardListPage;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardNormalizer;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardsRaw;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceNormalization;
use App\Plugin\OnePieceCardGame\Service\CardImport\PrintedVocabulary;
use App\Plugin\OnePieceCardGame\Service\CardImport\UnclassifiedValue;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordExtractor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **A page of the official ENGLISH list, read and normalized in English words to the same values** (one-piece
 * E1/2.1.5, ADR 0199, ADR 0202).
 *
 * `Fixtures/cardlist-en-sample.html` is the complete `<select name="series">` of the English list and six
 * `<dl class="modalCol">` blocks copied byte for byte from the cached pages (`var/onepiece/onepiece-cardlist-cache-en/`,
 * taken once, out of the repository): a Leader (`OP01-001`) and its parallel, a two-colour Leader (`OP01-002`), a
 * Character with a Counter and a note of two links (`OP01-016`), an Event with a trigger (`OP01-026`) — all of
 * series 569101 (OP-01) — and a Stage (`ST04-017`, series 569004). No network here.
 */
final class OnePieceCardListPageEnglishTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../../../..';
    private const PLUGIN = self::ROOT . '/src/Plugin/OnePieceCardGame';
    private const DICTIONARY = self::PLUGIN . '/Resources/Dictionary/keywords.json';
    private const RAW_SCHEMA = self::PLUGIN . '/Resources/Schema/CardsRaw.schema.json';
    private const SCHEMA = self::PLUGIN . '/Resources/Schema/Cards.schema.json';
    private const PAGE = __DIR__ . '/../../Fixtures/cardlist-en-sample.html';
    private const IMAGES = 'https://en.onepiece-cardgame.com/images/cardlist/card/';
    private const ERRATA = 'https://en.onepiece-cardgame.com/rules/errata_card/#errata_';

    public function test_the_language_is_the_callers_and_names_the_page_of_its_list(): void
    {
        $english = new OnePieceCardListPage(OnePieceCardListPage::ENGLISH);

        self::assertSame('en', $english->language());
        self::assertSame('https://en.onepiece-cardgame.com/cardlist/', $english->pageUrl());
        self::assertSame('fr', (new OnePieceCardListPage())->language());
        self::assertSame(OnePieceCardListPage::PAGE_URL, (new OnePieceCardListPage())->pageUrl());

        $this->expectException(\InvalidArgumentException::class);
        new OnePieceCardListPage('ja');
    }

    public function test_the_selector_gives_62_sets_whose_source_is_the_english_list(): void
    {
        $sets = self::page()->sets(self::html());
        $labels = [];
        foreach ($sets as $set) {
            $labels[(int) $set->seriesId] = $set->label;
        }

        self::assertCount(62, $sets);
        self::assertSame(['en'], array_values(array_unique(array_map(static fn ($set) => $set->source, $sets))));
        self::assertNotContains('Recording', $labels);
        self::assertNotContains('ALL', $labels);
        self::assertSame("BOOSTER PACK\n-ROMANCE DAWN- [OP-01]", $labels[569101]);
        // A curly apostrophe is printed and kept; the second `<br class="spInline">` of OP15-EB04 is a line break too.
        self::assertSame("BOOSTER PACK\n-THE WORLD\u{2019}S STRONGEST WARRIORS- [OP-17]", $labels[569117]);
        self::assertSame("BOOSTER PACK\n-ADVENTURE ON KAMI\u{2019}S ISLAND-\n[OP15-EB04]", $labels[569115]);
        self::assertSame("STARTER DECK\n-YELLOW Eustass\"Captain\"Kid- [ST-36]", $labels[569036]);
        self::assertSame('Promotion card', $labels[569901]);
        self::assertSame('Other Product Card', $labels[569801]);
    }

    public function test_the_six_blocks_are_read_and_none_is_reported(): void
    {
        $reading = self::page()->printings(self::html());

        self::assertSame([], $reading->reports);
        self::assertSame(
            ['OP01-001', 'OP01-001_p1', 'OP01-002', 'OP01-016', 'OP01-026', 'ST04-017'],
            array_map(static fn (CardListPrinting $printing): string => $printing->id, $reading->printings),
        );
    }

    /**
     * @param array<string, string|null> $expected
     */
    #[DataProvider('blocks')]
    public function test_a_block_is_read_field_by_field_as_printed(string $id, array $expected): void
    {
        $printing = self::printing($id)->toArray('569101', 'en');

        self::assertSame(['seriesId' => '569101', 'language' => 'en', 'id' => $id], array_slice($printing, 0, 3));
        self::assertSame($expected, array_intersect_key($printing, $expected));
        self::assertSame(self::IMAGES . "{$id}.png?261016", $printing['image']);
    }

    /**
     * @return iterable<string, array{string, array<string, string|null>}>
     */
    public static function blocks(): iterable
    {
        yield 'a Leader: its `.cost` is labelled Life' => ['OP01-001', [
            'number' => 'OP01-001', 'rarity' => 'L', 'category' => 'LEADER', 'name' => 'Roronoa Zoro',
            'costLabel' => 'Life', 'cost' => '5', 'attribute' => 'Slash', 'power' => '5000', 'counter' => '-',
            'color' => 'Red', 'block' => '1', 'types' => 'Supernovas/Straw Hat Crew',
            'text' => '[DON!! x1] [Your Turn] All of your Characters gain +1000 power.', 'trigger' => null,
            'extension' => '-ROMANCE DAWN- [OP01]', 'note' => null,
        ]];
        yield 'its parallel printing shares its number' => ['OP01-001_p1', [
            'number' => 'OP01-001', 'rarity' => 'L', 'category' => 'LEADER', 'costLabel' => 'Life',
        ]];
        yield 'a two-colour card' => ['OP01-002', ['category' => 'LEADER', 'cost' => '4', 'color' => 'Red/Green']];
        yield 'a Character with a Counter' => ['OP01-016', [
            'category' => 'CHARACTER', 'name' => 'Nami', 'costLabel' => 'Cost', 'cost' => '1',
            'attribute' => 'Special', 'power' => '2000', 'counter' => '1000', 'types' => 'Straw Hat Crew',
        ]];
        yield 'an Event with a trigger: its heading is printed' => ['OP01-026', [
            'category' => 'EVENT', 'costLabel' => 'Cost', 'cost' => '2', 'attribute' => '-', 'power' => '-',
            'counter' => '-', 'trigger' => "[Trigger] Give up to 1 of your opponent's Leader or Character cards "
                . "\u{2212}10000 power during this turn.",
        ]];
        yield 'a Stage' => ['ST04-017', [
            'number' => 'ST04-017', 'category' => 'STAGE', 'name' => 'Onigashima Island', 'cost' => '3',
            'attribute' => '-', 'power' => '-', 'color' => 'Purple', 'extension' => '-Animal Kingdom Pirates-[ST-04]',
        ]];
    }

    public function test_a_note_of_two_links_keeps_both_and_a_note_of_one_has_no_other(): void
    {
        self::assertSame(
            ['text' => "Errata Card\nErrata Card", 'url' => self::ERRATA . '05', 'otherUrls' => [self::ERRATA . '06']],
            self::printing('OP01-016')->note?->toArray(),
        );
        self::assertSame(
            ['text' => 'Errata Card', 'url' => self::ERRATA . '05'],
            self::printing('OP01-026')->note?->toArray(),
        );
    }

    public function test_the_english_raw_validates_the_raw_schema(): void
    {
        $raw = self::raw();

        self::assertSame([], JsonSchemaSubset::validate($raw, self::json(self::RAW_SCHEMA)));
        self::assertSame(['en'], array_values(array_unique(array_column($raw['printings'], 'language'))));
    }

    public function test_an_english_block_normalizes_to_the_values_a_french_one_gives(): void
    {
        $result = self::normalize(self::raw());
        $cards = array_column($result->document['cards'], null, 'number');

        self::assertSame([], $result->report->refusals);
        self::assertSame([], JsonSchemaSubset::validate($result->document, self::json(self::SCHEMA)));
        self::assertSame(['OP01-001', 'OP01-002', 'OP01-016', 'OP01-026', 'ST04-017'], array_keys($cards));
        self::assertSame(['en'], array_values(array_unique(array_column($cards, 'language'))));
        self::assertSame(
            ['leader', ['rouge'], ['tranche'], 5, null],
            [$cards['OP01-001']['category'], $cards['OP01-001']['colors'], $cards['OP01-001']['attributes'],
                $cards['OP01-001']['life'], $cards['OP01-001']['cost']],
        );
        self::assertSame(['OP01-001', 'OP01-001_p1'], array_column($cards['OP01-001']['printings'], 'id'));
        self::assertSame(['rouge', 'vert'], $cards['OP01-002']['colors']);
        self::assertSame(['personnage', 1, 1000], [
            $cards['OP01-016']['category'], $cards['OP01-016']['cost'], $cards['OP01-016']['counter'],
        ]);
        self::assertSame('evenement', $cards['OP01-026']['category']);
        self::assertStringStartsWith('[Trigger] ', (string) $cards['OP01-026']['triggerText']);
        self::assertSame(['counter', 'ko', 'trigger'], array_column($cards['OP01-026']['keywords'], 'id'));
        self::assertSame(['lieu', ['violet'], '569004'], [
            $cards['ST04-017']['category'], $cards['ST04-017']['colors'], $cards['ST04-017']['set'],
        ]);
        self::assertSame([['id' => 'don_x', 'value' => 1], ['id' => 'your_turn']], $cards['OP01-001']['keywords']);
    }

    /**
     * @return iterable<string, array{string, string, \BackedEnum}>
     */
    public static function sameValues(): iterable
    {
        $categories = [
            ['LEADER', 'LEADER', OnePieceCardCategory::Leader],
            ['CHARACTER', 'PERSONNAGE', OnePieceCardCategory::Character],
            ['EVENT', 'ÉVÉNEMENTS', OnePieceCardCategory::Event],
            ['STAGE', 'LIEU', OnePieceCardCategory::Stage],
        ];
        foreach ($categories as [$en, $fr, $case]) {
            yield "category {$en}" => ['category', $en, $case];
            yield "catégorie {$fr}" => ['category-fr', $fr, $case];
        }
        $colors = ['Red' => OnePieceColor::Red, 'Green' => OnePieceColor::Green, 'Blue' => OnePieceColor::Blue,
            'Purple' => OnePieceColor::Purple, 'Black' => OnePieceColor::Black, 'Yellow' => OnePieceColor::Yellow];
        foreach ($colors as $en => $case) {
            yield "colour {$en}" => ['color', $en, $case];
        }
        $attributes = ['Slash' => OnePieceAttribute::Slash, 'Strike' => OnePieceAttribute::Strike,
            'Ranged' => OnePieceAttribute::Ranged, 'Special' => OnePieceAttribute::Special,
            'Wisdom' => OnePieceAttribute::Wisdom, '?' => OnePieceAttribute::QuestionMark];
        foreach ($attributes as $en => $case) {
            yield "attribute {$en}" => ['attribute', $en, $case];
        }
    }

    #[DataProvider('sameValues')]
    public function test_each_english_form_gives_the_case_of_its_french_form(
        string $field,
        string $printed,
        \BackedEnum $case,
    ): void {
        $en = OnePieceCardLanguage::English;
        $value = match ($field) {
            'category' => PrintedVocabulary::category($printed, $en),
            'category-fr' => PrintedVocabulary::category($printed, OnePieceCardLanguage::French),
            'color' => PrintedVocabulary::colors($printed, $en)[0],
            default => PrintedVocabulary::attributes($printed, $en)[0],
        };

        self::assertSame($case, $value);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function crossedForms(): iterable
    {
        yield 'a French category' => ['category', 'PERSONNAGE'];
        yield 'a French colour' => ['color', 'Rouge'];
        yield 'a French attribute' => ['attribute', 'Tranche'];
        yield 'a French cost label' => ['costLabel', 'Coût'];
        yield 'a DON!! card, never printed by either list' => ['category', 'DON!!'];
        yield 'a colour in lowercase' => ['color', 'red'];
    }

    /**
     * A form is read in the language of the list that served it, never in the other: a refusal named by its field.
     */
    #[DataProvider('crossedForms')]
    public function test_a_form_unknown_to_the_english_list_refuses_the_card(string $field, string $printed): void
    {
        $raw = self::raw();
        foreach ($raw['printings'] as $index => $printing) {
            if ($printing['number'] === 'OP01-016') {
                $raw['printings'][$index][$field] = $printed;
            }
        }
        $result = self::normalize($raw);

        self::assertCount(1, $result->report->refusals);
        self::assertSame(
            ['OP01-016', $field, $printed],
            [$result->report->refusals[0]->number, $result->report->refusals[0]->field,
                $result->report->refusals[0]->value],
        );
        self::assertStringContainsString('(en)', $result->report->refusals[0]->reason);
    }

    public function test_an_english_form_on_a_french_printing_is_refused_too(): void
    {
        $this->expectException(UnclassifiedValue::class);
        PrintedVocabulary::category('CHARACTER', OnePieceCardLanguage::French);
    }

    private static function page(): OnePieceCardListPage
    {
        return new OnePieceCardListPage(OnePieceCardListPage::ENGLISH);
    }

    private static function html(): string
    {
        return (string) file_get_contents(self::PAGE);
    }

    private static function printing(string $id): CardListPrinting
    {
        foreach (self::page()->printings(self::html())->printings as $printing) {
            if ($printing->id === $id) {
                return $printing;
            }
        }
        self::fail("No block {$id} in the fixture.");
    }

    /**
     * The fixture as the fetch would serialize it: OP-01's blocks served by 569101, the Stage by 569004.
     *
     * @return array{version: string, source: string, retrievedOn: string, sets: list<array<string, string>>,
     *               printings: list<array<string, mixed>>}
     */
    private static function raw(): array
    {
        $page = self::page();
        $html = self::html();
        $printings = $page->printings($html)->printings;
        $of = static fn (string $prefix): array => array_values(array_filter(
            $printings,
            static fn (CardListPrinting $printing): bool => str_starts_with($printing->id, $prefix),
        ));

        return OnePieceCardsRaw::toArray(
            $page->pageUrl(),
            '2026-11-15',
            $page->sets($html),
            (new CardListReading($of('OP01'), []))->forSeries('569101', 'en'),
            (new CardListReading($of('ST04'), []))->forSeries('569004', 'en'),
        );
    }

    /**
     * @param array<string, mixed> $raw
     */
    private static function normalize(array $raw): OnePieceNormalization
    {
        /** @var array{source: string, retrievedOn: string, sets: list<array<string, string>>,
         *             printings: list<array<string, mixed>>} $raw */
        return (new OnePieceCardNormalizer(new OnePieceKeywordExtractor(self::DICTIONARY)))->normalize($raw);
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
