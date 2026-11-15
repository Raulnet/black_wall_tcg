<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * What {@see OnePieceCardImporter::import()} did — or, on a dry run, would do (one-piece E1/3.1). Every list is
 * sorted; the command (4.4) prints it, per Set through {@see self::bySet()}, without the importer knowing a console.
 *
 * - `$created`, `$updated` (number => the fields that differed), `$unchanged`: the cards in scope, each in exactly one;
 * - `$refusals`: one per card of the scope the importer could not write, with the field and the reason;
 * - `$absent`: the numbers in the database for this game that the corpus does not hold at all — REPORTED, never
 *   deleted; computed against the whole document, whatever the filters;
 * - `$setOf`: number => `seriesId`, and `$images`: number => remote URL of the base printing, for every card of the
 *   three first lists — what the command needs to mirror the images and report per Set;
 * - `$setsCreated`, `$setsUpdated`, `$setsUnchanged`: the `seriesId` of the Sets the scope cites.
 */
final readonly class OnePieceCardImportReport
{
    /**
     * @param list<string>                $created
     * @param array<string, list<string>> $updated
     * @param list<string>                $unchanged
     * @param list<CardRefusal>           $refusals
     * @param list<string>                $absent
     * @param array<string, string>       $setOf
     * @param array<string, string>       $images
     * @param list<string>                $setsCreated
     * @param list<string>                $setsUpdated
     * @param list<string>                $setsUnchanged
     */
    public function __construct(
        public bool $dryRun,
        public array $created,
        public array $updated,
        public array $unchanged,
        public array $refusals,
        public array $absent,
        public array $setOf,
        public array $images,
        public array $setsCreated,
        public array $setsUpdated,
        public array $setsUnchanged,
    ) {
    }

    /** The cards created or updated: what a dry run would write, what a run wrote. */
    public function written(): int
    {
        return \count($this->created) + \count($this->updated);
    }

    /**
     * The counts per Set, Sets sorted. A `seriesId` is digits (`622116`), so PHP keys it as an integer.
     *
     * @return array<array-key, array{created: int, updated: int, unchanged: int}> seriesId => counts
     */
    public function bySet(): array
    {
        $counts = [];
        $outcomes = [
            'created' => $this->created,
            'updated' => array_map('strval', array_keys($this->updated)),
            'unchanged' => $this->unchanged,
        ];
        foreach ($outcomes as $outcome => $numbers) {
            foreach ($numbers as $number) {
                $set = $this->setOf[$number];
                $counts[$set] ??= ['created' => 0, 'updated' => 0, 'unchanged' => 0];
                $counts[$set][$outcome]++;
            }
        }
        ksort($counts, \SORT_STRING);

        return $counts;
    }
}
