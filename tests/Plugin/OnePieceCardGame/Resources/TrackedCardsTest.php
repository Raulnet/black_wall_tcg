<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Resources;

use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceFetchedCorpus;
use App\Tests\Plugin\OnePieceCardGame\CorpusInvariants;
use App\Tests\Plugin\OnePieceCardGame\JsonSchemaSubset;
use PHPUnit\Framework\TestCase;

/**
 * **The TRACKED corpus, `Cards/cards.json` and `Cards/cards.normalized.json`** (one-piece E1/4.1, written by the
 * 2.1.3): each validates its schema (`CardsRaw.schema.json` 1.1, `Cards.schema.json` 1.2), the normalized one holds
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
        '622015' => [5, 5], '622016' => [5, 5], '622017' => [5, 5], '622018' => [5, 6], '622019' => [5, 5],
        '622020' => [5, 5], '622021' => [17, 32], '622022' => [17, 31], '622023' => [5, 15], '622024' => [5, 5],
        '622025' => [6, 15], '622026' => [7, 13], '622027' => [5, 15], '622028' => [5, 6], '622029' => [17, 31],
        '622030' => [17, 34], '622031' => [5, 13], '622032' => [5, 15], '622033' => [5, 15], '622034' => [5, 14],
        '622035' => [5, 15], '622036' => [5, 13], '622109' => [119, 151], '622110' => [119, 147],
        '622111' => [119, 150], '622112' => [119, 153], '622113' => [120, 173], '622114' => [151, 195],
        '622115' => [149, 196], '622116' => [119, 155], '622117' => [119, 169], '622118' => [119, 119],
        '622202' => [61, 79], '622203' => [62, 90], '622205' => [61, 95], '622301' => [4, 11], '622302' => [18, 129],
        '622801' => [0, 3], '622901' => [27, 91],
    ];
    /** The raw entries (one per block served) and the normalized cards and printings, on that day. */
    private const TOTALS = ['entries' => 3105, 'cards' => 1647, 'printings' => 2419];

    public function test_both_tracked_files_validate_their_schema(): void
    {
        $raw = self::decode(self::RAW);
        $normalized = self::decode(self::NORMALIZED);

        $rawSchema = self::decode(self::SCHEMAS . '/CardsRaw.schema.json');
        self::assertSame([], JsonSchemaSubset::validate($raw, $rawSchema));
        self::assertSame([], JsonSchemaSubset::validate($normalized, self::decode(self::SCHEMAS . '/Cards.schema.json')));
        self::assertSame([], CorpusInvariants::violations($normalized));
    }

    /** Raw 1.2 and normalized 1.4 (ADR 0200): the tracked corpus is read from the French list alone, so all `fr`. */
    public function test_every_tracked_card_and_set_is_french(): void
    {
        $raw = self::decode(self::RAW);
        $normalized = self::decode(self::NORMALIZED);

        self::assertSame(['fr' => 39], array_count_values(array_column($raw['sets'], 'source')));
        self::assertSame(['fr' => 3105], array_count_values(array_column($raw['printings'], 'language')));
        self::assertSame(['fr' => 39], array_count_values(array_column($normalized['sets'], 'source')));
        self::assertSame(['fr' => 1647], array_count_values(array_column($normalized['cards'], 'language')));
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
     * @return array<string, mixed>
     */
    private static function decode(string $file): array
    {
        $document = json_decode((string) file_get_contents($file), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($document);

        return $document;
    }
}
