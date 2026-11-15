<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * What {@see OnePieceCardImporter::import()} is asked to do (one-piece E1/3.1); the command (4.4) builds it from
 * `--set`, `--card` and `--dry-run`.
 *
 * - `$set`: keep only the cards of ONE Set, named by its `seriesId` (`622116`) or its `code` (`OP-16`);
 * - `$card`: keep only ONE card, by its number (`OP16-001`); both filters may be given, they combine;
 * - `$dryRun`: nothing is persisted nor flushed, the report says what would be;
 * - `$batchSize`: cards written between two `flush()`.
 */
final readonly class OnePieceCardImportOptions
{
    public const DEFAULT_BATCH_SIZE = 200;

    public function __construct(
        public ?string $set = null,
        public ?string $card = null,
        public bool $dryRun = false,
        public int $batchSize = self::DEFAULT_BATCH_SIZE,
    ) {
        if ($batchSize < 1) {
            throw new \InvalidArgumentException(\sprintf('A batch holds at least one card, %d given.', $batchSize));
        }
    }
}
