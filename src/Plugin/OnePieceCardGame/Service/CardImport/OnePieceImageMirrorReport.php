<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * What {@see OnePieceCardImageMirror::mirror()} did with the images of an import — or, on a dry run, would do
 * (one-piece E1/4.4). One outcome per card number:
 *
 * - `downloaded`: requested and written (on a dry run: WOULD be requested);
 * - `skipped`: already in the mirror, nothing requested;
 * - `failed` / `refused`: the downloader's own two answers, the reason in `$reasons` — the card keeps its remote URL;
 * - `deferred`: not requested because `--limit-images` was reached — the next run takes it.
 *
 * `$thumbnailFailures` names the images that are mirrored but whose thumbnail could not be derived: the image stays
 * valid on its own, the catalogue falls back to it. `$imageUrlsWritten` counts the `imgUrl` that changed.
 */
final class OnePieceImageMirrorReport
{
    public const DOWNLOADED = 'downloaded';
    public const SKIPPED = 'skipped';
    public const FAILED = 'failed';
    public const REFUSED = 'refused';
    public const DEFERRED = 'deferred';
    public const OUTCOMES = [self::DOWNLOADED, self::SKIPPED, self::FAILED, self::REFUSED, self::DEFERRED];

    /** @var array<string, string> number => outcome */
    public array $outcomes = [];

    /** @var array<string, string> number => reason, for `failed` and `refused` */
    public array $reasons = [];

    /** @var array<string, string> number => reason */
    public array $thumbnailFailures = [];

    public int $imageUrlsWritten = 0;

    /** The real requests sent to the source: downloaded or failed. */
    public int $requests = 0;

    public function __construct(public readonly bool $dryRun)
    {
    }

    public function record(string $number, string $outcome, ?string $reason = null): void
    {
        $this->outcomes[$number] = $outcome;
        if ($reason !== null) {
            $this->reasons[$number] = $reason;
        }
    }

    /**
     * @param array<string, string> $setOf number => seriesId, the import report's
     * @return array<array-key, array<string, int>> seriesId => outcome => count, every outcome present
     */
    public function bySet(array $setOf): array
    {
        $counts = [];
        foreach ($this->outcomes as $number => $outcome) {
            $set = $setOf[(string) $number] ?? '?';
            $counts[$set] ??= array_fill_keys(self::OUTCOMES, 0);
            $counts[$set][$outcome]++;
        }
        ksort($counts, \SORT_STRING);

        return $counts;
    }

    /** @return array<string, int> outcome => count, every outcome present */
    public function totals(): array
    {
        $totals = array_fill_keys(self::OUTCOMES, 0);
        foreach ($this->outcomes as $outcome) {
            $totals[$outcome]++;
        }

        return $totals;
    }
}
