<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\CardImport;

use App\Plugin\OnePieceCardGame\Schema\JsonSchemaSubset;
use App\Plugin\OnePieceCardGame\Service\CardImport\CardListSet;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardListPage;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardNormalizer;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardsRaw;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceEnglishSupplement;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceNormalization;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordExtractor;
use App\Tests\Plugin\OnePieceCardGame\CorpusInvariants;
use PHPUnit\Framework\TestCase;

/**
 * **The English supplement, and the French that wins** (one-piece E1/2.1.6, ADR 0199, ADR 0203): which English Sets
 * are read, which English printings enter, and what the normalizer makes of a number both lists know.
 *
 * The printings are blocks of the two sample pages (`cardlist-op16-sample.html`, `cardlist-en-sample.html`), moved
 * to the numbers and series each case needs; the Sets are hand-written selector options.
 *
 * @phpstan-type Raw array{version: string, source: string, retrievedOn: string, sets: list<array<string, string>>,
 *                         printings: list<array<string, mixed>>, supplements: list<array<string, string|null>>}
 */
final class OnePieceEnglishSupplementTest extends TestCase
{
    private const PLUGIN = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame';
    private const DICTIONARY = self::PLUGIN . '/Resources/Dictionary/keywords.json';
    private const SCHEMAS = self::PLUGIN . '/Resources/Schema';
    private const FRENCH_PAGE = __DIR__ . '/../../Fixtures/cardlist-op16-sample.html';
    private const ENGLISH_PAGE = __DIR__ . '/../../Fixtures/cardlist-en-sample.html';

    private const SETS = [
        ['seriesId' => '622116', 'label' => 'BOOSTER -L\'HEURE- [OP-16]', 'source' => 'fr'],
        ['seriesId' => '622801', 'label' => 'Carte d\'autres produits', 'source' => 'fr'],
        ['seriesId' => '622901', 'label' => 'Carte promo', 'source' => 'fr'],
        ['seriesId' => '569116', 'label' => 'BOOSTER PACK -THE TIME OF BATTLE- [OP-16]', 'source' => 'en'],
        ['seriesId' => '569101', 'label' => 'BOOSTER PACK -ROMANCE DAWN- [OP-01]', 'source' => 'en'],
        ['seriesId' => '569801', 'label' => 'Other Product Card', 'source' => 'en'],
        ['seriesId' => '569901', 'label' => 'Promotion card', 'source' => 'en'],
    ];

    public function test_the_english_sets_read_are_those_the_french_selector_does_not_serve_and_the_codeless(): void
    {
        $set = static fn (array $s): CardListSet => new CardListSet($s['seriesId'], $s['label'], $s['source']);
        $french = array_map($set, \array_slice(self::SETS, 0, 3));
        $english = array_map($set, \array_slice(self::SETS, 3));

        self::assertSame(['569101', '569801', '569901'], OnePieceEnglishSupplement::selection($french, $english));
    }

    public function test_the_fold_keeps_what_the_french_list_does_not_serve_and_says_what_it_left(): void
    {
        $folded = OnePieceEnglishSupplement::fold(self::raw());

        self::assertSame(
            ['622116', '622801', '622901', '569101'],
            array_column($folded['sets'], 'seriesId'),
            'the coded English Set the French serves and the two codeless ones never enter as Sets',
        );
        self::assertSame(['frenchSet' => 1, 'frenchPrinting' => 1, 'frenchNumber' => 1], $folded['left']);
        $english = array_values(array_filter(
            $folded['printings'],
            static fn (array $p): bool => $p['language'] === 'en',
        ));
        self::assertSame(
            ['OP01-016|569101', 'OP01-026|569101', 'P-001|622901', 'P-001|622801'],
            array_map(static fn (array $p): string => "{$p['id']}|{$p['seriesId']}", $english),
            'a promo printing the French does not know is moved to its French counterpart',
        );
    }

    /**
     * E1/4.1.2: a number the French list prints only as a parallel takes the English BASE the French rule would leave
     * out — in the French Set of its code, or in the French Set its codeless page answers to —; a reprint never enters.
     */
    public function test_an_english_base_the_french_does_not_print_enters_in_the_french_set_it_stands_for(): void
    {
        $raw = self::raw();
        $french = $raw['printings'][0];
        $english = $raw['printings'][3];
        array_push(
            $raw['printings'],
            self::moved($french, 'OP16-030_p1', '622116'),
            self::moved($english, 'OP16-030', '569116'),
            self::moved($french, 'P-002_p1', '622901'),
            self::moved($english, 'P-002', '569901'),
            self::moved($english, 'P-003_r1', '569901'),
            self::moved($french, 'P-003_p1', '622901'),
        );

        $folded = OnePieceEnglishSupplement::fold($raw);
        $entered = array_map(
            static fn (array $p): string => "{$p['id']}|{$p['seriesId']}",
            array_values(array_filter($folded['printings'], static fn (array $p): bool => $p['language'] === 'en')),
        );

        self::assertContains('OP16-030|622116', $entered, 'a coded English Set the French serves: its French Set');
        self::assertContains('P-002|622901', $entered, 'a codeless English page: its French counterpart');
        self::assertNotContains('P-003_r1|622901', $entered, 'a reprint is never promoted (E1-10)');
        self::assertSame(['frenchSet' => 1, 'frenchPrinting' => 1, 'frenchNumber' => 2], $folded['left']);
        $cards = array_column(self::normalize($raw)->document['cards'], null, 'number');
        self::assertSame(['fr', '622901', 'P-002'], [
            $cards['P-002']['language'],
            $cards['P-002']['set'],
            $cards['P-002']['printings'][0]['id'],
        ]);
        self::assertArrayNotHasKey('P-003', $cards);
    }

    public function test_a_document_of_one_list_is_given_back_as_it_is(): void
    {
        $french = self::raw();
        $french['sets'] = \array_slice(self::SETS, 0, 3);
        $french['printings'] = array_values(array_filter(
            $french['printings'],
            static fn (array $p): bool => $p['language'] === 'fr',
        ));

        self::assertSame(
            ['sets' => $french['sets'], 'printings' => $french['printings'], 'left' => []],
            OnePieceEnglishSupplement::fold($french),
        );
    }

    public function test_a_codeless_english_set_without_a_french_counterpart_is_refused(): void
    {
        $raw = self::raw();
        $raw['sets'][] = ['seriesId' => '569701', 'label' => 'Tournament Pack', 'source' => 'en'];

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('569701');

        OnePieceEnglishSupplement::fold($raw);
    }

    public function test_the_french_wins_and_takes_an_english_base_when_it_has_none(): void
    {
        $result = self::normalize(self::raw());
        $cards = array_column($result->document['cards'], null, 'number');

        $gained = $cards['OP01-016'];
        self::assertSame(['fr', '569101'], [$gained['language'], $gained['set']], 'French, the English base Set');
        self::assertStringStartsWith('On va leur montrer de quoi', $gained['name'], 'the French name');
        self::assertSame(
            [['OP01-016', true, '569101'], ['OP01-016_p1', false, '622901']],
            array_map(static fn (array $p): array => [$p['id'], $p['base'], $p['set']], $gained['printings']),
        );
        self::assertSame(['OP01-016'], $result->report->gainedBases);
        self::assertSame('en', $cards['OP01-026']['language'], 'a number only the English list knows');
        self::assertSame('en', $cards['P-001']['language']);
        self::assertSame(
            ['OP16-019'],
            array_column(array_filter($cards['OP16-019']['printings'], static fn (array $p): bool => $p['base']), 'id'),
        );
        self::assertCount(1, $cards['OP16-019']['printings'], 'its English printings stay out');
        self::assertSame([], JsonSchemaSubset::validate($result->document, self::schema('Cards.schema.json')));
        self::assertSame([], CorpusInvariants::violations($result->document));
    }

    public function test_the_neutral_characteristics_two_lists_read_differently_are_published_the_french_kept(): void
    {
        $result = self::normalize(self::raw());

        $across = $result->report->crossLanguage['OP01-016'] ?? [];
        self::assertSame(['category', 'attributes', 'power', 'cost', 'counter', 'block'], array_keys($across));
        self::assertSame(['fr' => 'evenement', 'en' => 'personnage'], $across['category']);
        self::assertSame('evenement', array_column($result->document['cards'], null, 'number')['OP01-016']['category']);
        self::assertSame(
            ['number' => 'OP01-016', 'field' => 'category', 'fr' => 'evenement', 'en' => 'personnage'],
            $result->report->crossLanguageRows()[0],
        );
    }

    public function test_one_printing_served_under_two_product_labels_is_kept_once(): void
    {
        $result = self::normalize(self::raw());

        $promo = array_column($result->document['cards'], null, 'number')['P-001'];
        self::assertSame([['P-001', '622801', 'Finalist Set']], array_map(
            static fn (array $p): array => [$p['id'], $p['set'], $p['extension']],
            $promo['printings'],
        ));
        self::assertSame(['P-001' => [
            ['seriesId' => '622901', 'extension' => 'Participation Pack'],
            ['seriesId' => '622801', 'extension' => 'Finalist Set'],
        ]], $result->report->servedUnderLabels);
    }

    public function test_an_english_reference_that_does_not_read_never_refuses_the_french_card(): void
    {
        $raw = self::raw();
        foreach ($raw['printings'] as $index => $printing) {
            if ($printing['id'] === 'OP01-016' && $printing['language'] === 'en') {
                $raw['printings'][$index]['color'] = 'Rouge';
            }
        }

        $result = self::normalize($raw);

        self::assertSame([], $result->report->refusals);
        self::assertSame(['color' => ['fr' => 'Rouge', 'en' => 'Rouge']], $result->report->crossLanguage['OP01-016']);
    }

    /**
     * E1/4.1.3 (ADR 0315): a card whose only French printing does not read and whose base the English list serves
     * enters by that base, in English, without its French printing; the French refusal is published all the same.
     */
    public function test_a_card_whose_only_french_printing_does_not_read_enters_by_its_english_base(): void
    {
        $raw = self::raw();
        foreach ($raw['printings'] as $index => $printing) {
            if ($printing['id'] === 'OP01-016_p1' && $printing['language'] === 'fr') {
                $raw['printings'][$index]['power'] = '3 000';
            }
        }

        $result = self::normalize($raw);
        $card = array_column($result->document['cards'], null, 'number')['OP01-016'];

        self::assertSame([], $result->report->refusals);
        self::assertSame(['en', '569101'], [$card['language'], $card['set']]);
        self::assertSame(['OP01-016'], array_column($card['printings'], 'id'), 'its French printing stays out');
        self::assertSame([], $result->report->gainedBases);
        self::assertSame([], $result->report->crossLanguage);
        self::assertCount(1, $result->report->readInEnglish);
        self::assertSame(
            ['OP01-016', 'power', '3 000'],
            [
                $result->report->readInEnglish[0]->number,
                $result->report->readInEnglish[0]->field,
                $result->report->readInEnglish[0]->value,
            ],
        );
        self::assertSame([], JsonSchemaSubset::validate($result->document, self::schema('Cards.schema.json')));
        self::assertSame([], CorpusInvariants::violations($result->document));
    }

    public function test_a_french_base_that_does_not_read_still_refuses_its_card(): void
    {
        $raw = self::raw();
        $raw['printings'][0]['power'] = '3 000';

        $result = self::normalize($raw);

        self::assertSame(['OP16-019'], array_map(static fn ($r): string => $r->number, $result->report->refusals));
        self::assertSame([], $result->report->readInEnglish);
    }

    /**
     * E4/1.1 (ADR 0208): the English face is read from EVERY English printing, those the fold leaves to the French
     * included — OP16-019's comes from the English OP-16, a Set the corpus does not take —; a French card gets the face
     * of its English base, an English card is its own face.
     */
    public function test_every_card_gets_its_english_face_from_the_whole_english_list(): void
    {
        $result = self::normalize(self::raw());
        $cards = array_column($result->document['cards'], null, 'number');
        $english = self::printings(
            new OnePieceCardListPage('en'),
            (string) file_get_contents(self::ENGLISH_PAGE),
            '569101',
            'en',
        );

        self::assertSame($english['OP01-026']['name'], $cards['OP16-019']['english']['name'] ?? null);
        self::assertNotSame($cards['OP16-019']['name'], $cards['OP16-019']['english']['name'] ?? null);
        self::assertSame($english['OP01-016']['name'], $cards['OP01-016']['english']['name'] ?? null);
        foreach (['OP01-026', 'P-001'] as $number) {
            $own = array_intersect_key($cards[$number], array_flip(['name', 'types', 'text', 'triggerText']));
            self::assertSame($own, $cards[$number]['english'], "{$number} is its own English face");
        }
        self::assertSame([], $result->report->english->faceless);
        self::assertSame([], $result->report->english->divergent);
        self::assertSame([], JsonSchemaSubset::validate($result->document, self::schema('Cards.schema.json')));
    }

    /** A number the English list does not serve has no face — `null`, reported —, never a copy of the French. */
    public function test_a_number_the_english_list_does_not_serve_has_a_null_face_reported(): void
    {
        $raw = self::raw();
        $raw['printings'] = array_values(array_filter(
            $raw['printings'],
            static fn (array $p): bool => $p['language'] === 'fr' || $p['number'] !== 'OP16-019',
        ));

        $result = self::normalize($raw);

        self::assertNull(array_column($result->document['cards'], null, 'number')['OP16-019']['english']);
        self::assertSame(['OP16-019'], $result->report->english->faceless);
        self::assertSame([], JsonSchemaSubset::validate($result->document, self::schema('Cards.schema.json')));
    }

    /**
     * Two English printings of a number that print different texts: the face is the reference's, the other is
     * reported with both values; the same id served twice with two faces leaves the number without one, named.
     */
    public function test_divergent_english_printings_are_reported_never_chosen_in_silence(): void
    {
        $raw = self::raw();
        foreach ($raw['printings'] as $index => $printing) {
            if ($printing['id'] === 'OP16-019_p9') {
                $raw['printings'][$index]['text'] = 'Another text.';
            }
        }

        $result = self::normalize($raw);

        $face = array_column($result->document['cards'], null, 'number')['OP16-019']['english'];
        self::assertNotSame('Another text.', $face['text'] ?? null);
        self::assertSame(
            [['OP16-019', 'OP16-019_p9', 'p', ['text']]],
            array_map(
                static fn ($d): array => [$d->number, $d->printingId, $d->nature, $d->fields],
                $result->report->english->divergent,
            ),
        );
        self::assertSame('Another text.', $result->report->english->divergenceRows()[0]['printed']);

        $raw['printings'][] = ['text' => 'A third text.'] + self::moved($raw['printings'][2], 'OP16-019', '569801');
        $twice = self::normalize($raw);
        self::assertNull(array_column($twice->document['cards'], null, 'number')['OP16-019']['english']);
        self::assertSame(['OP16-019'], array_map(static fn ($r) => $r->number, $twice->report->english->refusals));
        self::assertSame([], $twice->report->refusals, 'the card itself stands');
    }

    public function test_the_supplemented_raw_document_validates_its_schema(): void
    {
        self::assertSame([], JsonSchemaSubset::validate(self::raw(), self::schema('CardsRaw.schema.json')));
        self::assertSame(
            [['language' => 'en', 'source' => 'https://en.onepiece-cardgame.com/cardlist/', 'retrievedOn' => null]],
            self::raw()['supplements'],
        );
    }

    /**
     * The two lists in one raw document: OP16-019 (French, also in the English OP-16), OP01-016 (a French parallel
     * only, its base in the English OP-01), OP01-026 (English only), and in the English promo pages OP16-019_p9 (a
     * number the French knows) and P-001 (one it does not), served by both codeless pages under two labels.
     *
     * @return Raw
     */
    private static function raw(): array
    {
        $frenchHtml = (string) file_get_contents(self::FRENCH_PAGE);
        $englishHtml = (string) file_get_contents(self::ENGLISH_PAGE);
        $french = self::printings(new OnePieceCardListPage(), $frenchHtml, '622116', 'fr');
        $english = self::printings(new OnePieceCardListPage('en'), $englishHtml, '569101', 'en');
        $printings = [
            $french['OP16-019'],
            self::moved($french['OP16-019'], 'OP01-016_p1', '622901'),
            self::moved($english['OP01-026'], 'OP16-019', '569116'),
            $english['OP01-016'],
            self::moved($english['OP01-016'], 'OP01-016_p1', '569101'),
            $english['OP01-026'],
            self::moved($english['OP01-026'], 'OP16-019_p9', '569901'),
            ['extension' => 'Participation Pack'] + self::moved($english['OP01-026'], 'P-001', '569901'),
            ['extension' => 'Finalist Set'] + self::moved($english['OP01-026'], 'P-001', '569801'),
        ];
        $raw = OnePieceCardsRaw::toArray(OnePieceCardListPage::PAGE_URL, '2026-11-15', []);
        $raw['sets'] = self::SETS;
        $raw['printings'] = $printings;
        $raw['supplements'] = [
            ['language' => 'en', 'source' => OnePieceCardListPage::PAGE_URLS['en'], 'retrievedOn' => null],
        ];
        /** @var Raw $raw */

        return $raw;
    }

    /**
     * @return array<string, array<string, mixed>> id => raw printing
     */
    private static function printings(OnePieceCardListPage $page, string $html, string $series, string $language): array
    {
        $printings = [];
        foreach ($page->printings($html)->forSeries($series, $language)->printings as $printing) {
            $printings[$printing->id] = $printing->toArray($series, $language);
        }

        return $printings;
    }

    /**
     * @param array<string, mixed> $printing
     *
     * @return array<string, mixed>
     */
    private static function moved(array $printing, string $id, string $series): array
    {
        return ['seriesId' => $series, 'id' => $id, 'number' => (string) strstr($id . '_', '_', true)] + $printing;
    }

    /**
     * @param Raw $raw
     */
    private static function normalize(array $raw): OnePieceNormalization
    {
        return (new OnePieceCardNormalizer(new OnePieceKeywordExtractor(self::DICTIONARY)))->normalize($raw);
    }

    /**
     * @return array<string, mixed>
     */
    private static function schema(string $file): array
    {
        $text = (string) file_get_contents(self::SCHEMAS . '/' . $file);
        $schema = json_decode($text, true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($schema);

        return $schema;
    }
}
