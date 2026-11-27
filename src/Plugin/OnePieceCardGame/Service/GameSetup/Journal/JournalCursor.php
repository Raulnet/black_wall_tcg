<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Journal;

/**
 * Where the next page of the journal starts (one-piece E5/4.34, ADR 0426): the most recent lines of the journal read
 * at rank `sequence` are skipped, `skip` of them, and the page is the lines that precede them.
 *
 * <a id="curseur"></a>
 * **The rank alone does not say it**: a reading of six lines, or a page of twenty, cuts a rank in the middle (69 of
 * the 275 readings of seed 7,
 * [the fiche](../../../../../../docs/tasks/one-piece/E5-moteur/4.34-le-journal-par-pages.md#releve)), so the cursor
 * served is the OLDEST rank served and how many of ITS lines are already served — never a line twice, never one lost. The same pair reads any rank of the walk: the journal at a rank is the one of every rank it reaches.
 */
final readonly class JournalCursor
{
    /** The query of `GET /api/sessions/{id}/state` that asks for a page, and the shape served for the next one. */
    public const string BEFORE = 'journalBefore';
    public const string SKIP = 'journalSkip';

    public function __construct(
        public int $sequence,
        public int $skip,
    ) {
    }

    /**
     * The cursor a query names — `null` when it names none or an invalid one (not an integer, negative).
     *
     * @param array<string, mixed> $query
     */
    public static function fromQuery(array $query): ?self
    {
        $before = self::integer($query[self::BEFORE] ?? null);
        $skip = array_key_exists(self::SKIP, $query) ? self::integer($query[self::SKIP]) : 0;

        return null === $before || null === $skip ? null : new self($before, $skip);
    }

    /** @return array{sequence: int, skip: int} */
    public function toArray(): array
    {
        return ['sequence' => $this->sequence, 'skip' => $this->skip];
    }

    private static function integer(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value >= 0 ? $value : null;
        }

        return is_string($value) && 1 === preg_match('/^\d{1,9}$/', $value) ? (int) $value : null;
    }
}
