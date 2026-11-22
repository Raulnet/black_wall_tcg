<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Resources;

use App\Plugin\OnePieceCardGame\Schema\JsonSchemaSubset;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceFetchedCorpus;
use App\Tests\Plugin\OnePieceCardGame\CorpusInvariants;
use PHPUnit\Framework\TestCase;

/**
 * **The TRACKED corpus, `Cards/cards.json` and `Cards/cards.normalized.json`** (one-piece E1/4.1, written by the
 * 2.1.3): each validates its schema (`CardsRaw.schema.json` 1.4, `Cards.schema.json` 1.6), the normalized one holds
 * the corpus invariants, and its counts per Set are the MEASURES of the list as fetched on {@see self::RETRIEVED_ON}
 * and replayed from its cache — a re-fetch that moves them moves this table, in the same diff
 * (`2.1.3-le-normaliseur-tient-le-corpus-entier.md#mesures-e1-2-1-3`; since the 2.1.4 a divergent reprint is attached,
 * `2.1.4-une-reimpression-divergente-est-rattachee-et-rapportee.md#mesures-e1-2-1-4`). A missing file is a failure,
 * never a skip.
 */
final class TrackedCardsTest extends TestCase
{
    private const PLUGIN = __DIR__ . '/../../../../src/Plugin/OnePieceCardGame';
    private const RAW = self::PLUGIN . '/Cards/cards.json';
    private const NORMALIZED = self::PLUGIN . '/Cards/cards.normalized.json';
    private const SCHEMAS = self::PLUGIN . '/Resources/Schema';
    private const RETRIEVED_ON = '2026-11-15';

    /**
     * Series id => [cards whose base printing is in that Set, printings attached in that Set] — the Set of a printing
     * being the series that served it (⚖️ E1-15).
     */
    private const COUNTS = [
        '556801' => [15, 16], '556901' => [17, 18], '569001' => [17, 17], '569002' => [17, 17], '569003' => [17, 17],
        '569004' => [17, 17], '569005' => [17, 17], '569006' => [17, 17], '569007' => [17, 17], '569008' => [15, 15],
        '569009' => [15, 15], '569010' => [17, 18], '569011' => [5, 14], '569012' => [17, 17], '569013' => [19, 26],
        '569014' => [16, 16], '569101' => [121, 143], '569102' => [121, 144], '569103' => [123, 145],
        '569104' => [119, 138], '569105' => [118, 131], '569106' => [119, 134], '569107' => [119, 136],
        '569108' => [119, 138], '569201' => [61, 73], '622015' => [5, 14], '622016' => [5, 15], '622017' => [5, 15],
        '622018' => [5, 15], '622019' => [5, 15], '622020' => [5, 15], '622021' => [17, 32], '622022' => [17, 31],
        '622023' => [5, 15], '622024' => [5, 15], '622025' => [6, 15], '622026' => [7, 15], '622027' => [5, 15],
        '622028' => [5, 15], '622029' => [17, 31], '622030' => [17, 34], '622031' => [5, 15], '622032' => [5, 15],
        '622033' => [5, 15], '622034' => [5, 15], '622035' => [5, 15], '622036' => [5, 15], '622109' => [119, 159],
        '622110' => [119, 151], '622111' => [119, 156], '622112' => [119, 155], '622113' => [120, 175],
        '622114' => [151, 199], '622115' => [149, 196], '622116' => [119, 155], '622117' => [119, 169],
        '622118' => [119, 119], '622202' => [61, 105], '622203' => [62, 90], '622205' => [61, 96],
        '622301' => [4, 319], '622302' => [23, 320], '622801' => [5, 79], '622901' => [96, 275],
    ];
    /** The raw entries (one per block served, both lists) and the normalized cards and printings, on that day. */
    private const TOTALS = ['entries' => 8217, 'cards' => 3001, 'printings' => 4771];

    public function test_both_tracked_files_validate_their_schema(): void
    {
        $raw = self::decode(self::RAW);
        $normalized = self::decode(self::NORMALIZED);

        $rawSchema = self::decode(self::SCHEMAS . '/CardsRaw.schema.json');
        self::assertSame([], JsonSchemaSubset::validate($raw, $rawSchema));
        self::assertSame([], JsonSchemaSubset::validate($normalized, self::decode(self::SCHEMAS . '/Cards.schema.json')));
        self::assertSame([], CorpusInvariants::violations($normalized));
    }

    /**
     * Raw 1.5 and normalized 1.7 (E1/2.1.6, ADR 0203; E4/1.1, ADR 0208; E1/4.1.2, ADR 0314): the tracked corpus is
     * the French list completed by the English one — the 62 English pages carried, 23 English Sets entered (the Sets
     * the French selector does not serve), the French winning every number both know —, then by the Asian English
     * one for the numbers neither serves: two Asian Sets (`source: asia-en`), their printings read in English.
     */
    public function test_the_tracked_corpus_says_the_language_of_each_set_and_card(): void
    {
        $raw = self::decode(self::RAW);
        $normalized = self::decode(self::NORMALIZED);

        self::assertSame(['fr' => 39, 'en' => 62, 'asia-en' => 2], array_count_values(array_column($raw['sets'], 'source')));
        self::assertSame(
            ['fr' => 3105, 'en' => 5112],
            array_count_values(array_column($raw['printings'], 'language')),
        );
        self::assertSame(['en' => 23, 'fr' => 39, 'asia-en' => 2], array_count_values(array_column($normalized['sets'], 'source')));
        self::assertSame(
            ['fr' => 1974, 'en' => 1027],
            array_count_values(array_column($normalized['cards'], 'language')),
        );
        self::assertSame([
            ['language' => 'en', 'source' => 'https://en.onepiece-cardgame.com/cardlist/', 'retrievedOn' => null],
            ['language' => 'en', 'source' => 'https://asia-en.onepiece-cardgame.com/cardlist/', 'retrievedOn' => '2026-11-22'],
        ], $raw['supplements']);
        self::assertSame($raw['supplements'], $normalized['source']['supplements']);
    }

    /**
     * E4/1.1 (ADR 0208): every card of the tracked corpus has an English face — the English list serves every number
     * the corpus holds —, and the face of a card the corpus knows only in English is its own name, types and texts.
     */
    public function test_every_tracked_card_has_its_english_face(): void
    {
        $cards = self::decode(self::NORMALIZED)['cards'];
        $fields = array_flip(['name', 'types', 'text', 'triggerText']);

        self::assertSame([], array_values(array_filter($cards, static fn (array $c): bool => $c['english'] === null)));
        foreach ($cards as $card) {
            if ($card['language'] === 'en') {
                self::assertSame(array_intersect_key($card, $fields), $card['english'], $card['number']);
            }
        }
        self::assertSame('Portgas.D.Ace', self::card($cards, 'OP16-001')['english']['name'] ?? null);
    }

    public function test_the_counts_per_set_are_the_measures_of_the_fetch(): void
    {
        $raw = self::decode(self::RAW);
        $normalized = self::decode(self::NORMALIZED);

        self::assertSame(self::RETRIEVED_ON, $raw['retrievedOn']);
        self::assertSame(self::RETRIEVED_ON, $normalized['source']['retrievedOn']);
        self::assertSame(
            array_map(static fn (array $c): array => ['cards' => $c[0], 'printings' => $c[1]], self::COUNTS),
            OnePieceFetchedCorpus::countsBySet($normalized),
        );
        self::assertSame(self::TOTALS, [
            'entries' => count($raw['printings']),
            'cards' => count($normalized['cards']),
            'printings' => array_sum(array_map(
                static fn (array $card): int => count($card['printings']),
                $normalized['cards'],
            )),
        ]);
    }

    /**
     * @param list<array<string, mixed>> $cards
     *
     * @return array<string, mixed>
     */
    private static function card(array $cards, string $number): array
    {
        foreach ($cards as $card) {
            if ($card['number'] === $number) {
                return $card;
            }
        }
        self::fail("{$number} absent du corpus suivi");
    }

    /**
     * @return array<string, mixed>
     */
    private static function decode(string $file): array
    {
        $document = json_decode((string) file_get_contents($file), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($document);

        return $document;
    }
}
