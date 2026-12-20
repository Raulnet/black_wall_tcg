<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * What {@see OnePieceCardImageMirror::mirror()} is asked to do (one-piece E1/4.4); `onepiece:cards:import` builds it
 * from `--refresh`, `--delay`, `--limit-images` and `--dry-run`.
 *
 * - `$force`: request again an image the mirror already holds and overwrite it (`--refresh`, ADR 0881);
 * - `$delay`: seconds slept between two REAL requests, never less than {@see self::MIN_DELAY} — an image already on
 *   disk costs no request, so no pause;
 * - `$limit`: at most this many real requests in this run (`null`: no limit), to fill the mirror by pieces;
 * - `$dryRun`: no request, no file, no write: the report says what would be downloaded.
 */
final readonly class OnePieceImageMirrorOptions
{
    public const DEFAULT_DELAY = 1.0;

    public const MIN_DELAY = 0.5;

    public const DEFAULT_BATCH_SIZE = 100;

    public function __construct(
        public bool $force = false,
        public float $delay = self::DEFAULT_DELAY,
        public ?int $limit = null,
        public bool $dryRun = false,
        public int $batchSize = self::DEFAULT_BATCH_SIZE,
    ) {
        if ($delay < self::MIN_DELAY) {
            throw new \InvalidArgumentException(
                \sprintf('--delay : au moins %s s entre deux téléchargements, %s donné.', self::MIN_DELAY, $delay),
            );
        }
        if ($limit !== null && $limit < 0) {
            throw new \InvalidArgumentException(\sprintf('--limit-images : un nombre positif, %d donné.', $limit));
        }
        if ($batchSize < 1) {
            throw new \InvalidArgumentException(\sprintf('A batch holds at least one card, %d given.', $batchSize));
        }
    }
}
