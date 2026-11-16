<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * What {@see OnePieceCardImporter::import()} did — or, on a dry run, would do (one-piece E1/3.1, 3.1.1). Every list
 * is sorted, and keyed by PRINTING id (`OP15-001_p1`) — one row per printing, ADR 0191 —, the refusals excepted; the command (4.4) prints it, per Set through {@see self::bySet()}, without the importer knowing a console.
 *
 * - `$created`, `$updated` (printing => the fields that differed), `$unchanged`: the printings in scope, each in one;
 * - `$refusals`: one per CARD of the scope the importer could not write (by number), with the field and the reason;
 * - `$absent`: the printing ids in the database for this game that the corpus does not hold at all — REPORTED, never
 *   deleted; computed against the whole document, whatever the filters;
 * - `$setOf`: printing => `seriesId`, and `$images`: printing => remote URL of its image, for every printing of the
 *   three first lists — what the command needs to mirror the images and report per Set;
 * - `$setsCreated`, `$setsUpdated`, `$setsUnchanged`: the `seriesId` of the Sets the scope cites;
 * - `$withEnglishFace`, `$withoutEnglishFace` (E4/1.1, ADR 0208): the card numbers of the scope, by NUMBER and not by
 *   printing, with and without an English face.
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
     * @param list<string>                $withEnglishFace    the card NUMBERS of the scope with an English face
     * @param list<string>                $withoutEnglishFace the card numbers of the scope without one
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
        public array $withEnglishFace = [],
        public array $withoutEnglishFace = [],
    ) {
    }

    /** The rows created or updated: what a dry run would write, what a run wrote. */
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
        foreach ($outcomes as $outcome => $printings) {
            foreach ($printings as $printing) {
                $set = $this->setOf[$printing];
                $counts[$set] ??= ['created' => 0, 'updated' => 0, 'unchanged' => 0];
                $counts[$set][$outcome]++;
            }
        }
        ksort($counts, \SORT_STRING);

        return $counts;
    }
}
