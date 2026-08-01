<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\DeckImport;

/**
 * Counters returned by `RiftboundDeckImporter::import()`, so the command can report what
 * happened without the importer knowing anything about the console.
 */
final class RiftboundDeckImportReport
{
    public int $decksCreated = 0;

    public int $decksUpdated = 0;

    public int $linesCreated = 0;

    public int $linesUpdated = 0;

    public int $linesRemoved = 0;

    /**
     * Deck-list names that match no imported card — a corpus gap, reported card by card
     * so the missing printings can be traced back to the set that was never imported.
     *
     * @var list<array{deck: string, section: string, name: string, quantity: int}>
     */
    public array $unresolved = [];

    /** @var list<array{deck: string, message: string}> deck lists that could not be read */
    public array $failures = [];
}
