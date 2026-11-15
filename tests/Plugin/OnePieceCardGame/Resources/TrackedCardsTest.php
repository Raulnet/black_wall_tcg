<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Resources;

use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceFetchedCorpus;
use App\Tests\Plugin\OnePieceCardGame\CorpusInvariants;
use App\Tests\Plugin\OnePieceCardGame\JsonSchemaSubset;
use PHPUnit\Framework\TestCase;

/**
 * **The TRACKED corpus, `Cards/cards.json` and `Cards/cards.normalized.json`** (one-piece E1/4.1): each validates its
 * schema (`CardsRaw.schema.json` 1.0, `Cards.schema.json` 1.1), the normalized one holds the corpus invariants, and
 * its counts per Set are the MEASURES of the list as fetched on {@see self::RETRIEVED_ON} — a re-fetch that moves
 * them moves this table, in the same diff (`4.1-onepiece-cards-fetch.md#mesures-e1-4-1`).
 *
 * **Skipped while the corpus is not tracked**: the fetch of 2026-11-15 read every page, but the extraction (2.1.1)
 * reported 7 blocks — an errata note `<div class="getInfo remarks">` beside the extension — so the command wrote
 * nothing, as it must. The table below is what that fetch normalizes to once those seven blocks are read (measured
 * with the notes removed in memory, never in a tracked file).
 */
final class TrackedCardsTest extends TestCase
{
    private const PLUGIN = __DIR__ . '/../../../../src/Plugin/OnePieceCardGame';
    private const RAW = self::PLUGIN . '/Cards/cards.json';
    private const NORMALIZED = self::PLUGIN . '/Cards/cards.normalized.json';
    private const SCHEMAS = self::PLUGIN . '/Resources/Schema';
    private const RETRIEVED_ON = '2026-11-15';

    /** Series id => [cards whose base printing is in that Set, printings attached in that Set]. */
    private const COUNTS = [
        '622015' => [3, 3], '622016' => [2, 2], '622018' => [1, 1], '622019' => [3, 3], '622020' => [3, 3],
        '622022' => [17, 31], '622023' => [4, 5], '622024' => [4, 4], '622025' => [5, 6], '622026' => [6, 7],
        '622027' => [4, 5], '622028' => [5, 5], '622030' => [17, 34], '622109' => [66, 77], '622110' => [100, 117],
        '622111' => [105, 130], '622112' => [96, 122], '622114' => [140, 177], '622115' => [145, 184],
        '622116' => [118, 151], '622202' => [55, 69], '622203' => [59, 86], '622301' => [4, 11],
    ];

    protected function setUp(): void
    {
        if (!is_file(self::RAW) || !is_file(self::NORMALIZED)) {
            self::markTestSkipped('Corpus One Piece non suivi : la récupération du 2026-11-15 a rapporté 7 blocs.');
        }
    }

    public function test_both_tracked_files_validate_their_schema(): void
    {
        $raw = self::decode(self::RAW);
        $normalized = self::decode(self::NORMALIZED);

        $rawSchema = self::decode(self::SCHEMAS . '/CardsRaw.schema.json');
        self::assertSame([], JsonSchemaSubset::validate($raw, $rawSchema));
        self::assertSame([], JsonSchemaSubset::validate($normalized, self::decode(self::SCHEMAS . '/Cards.schema.json')));
        self::assertSame([], CorpusInvariants::violations($normalized));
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
