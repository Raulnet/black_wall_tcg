<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Journal;

/**
 * What one reading of the journal gives (one-piece E5/4.7): its lines, oldest first, and what it cost — the number of
 * snapshots it read besides the rank read, the measure the fiche publishes.
 */
final readonly class JournalReading
{
    /** @param list<JournalEntry> $lines */
    public function __construct(
        public array $lines,
        public int $snapshotsRead,
    ) {
    }
}
