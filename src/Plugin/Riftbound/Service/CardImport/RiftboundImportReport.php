<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\CardImport;

/**
 * Counters returned by `RiftboundCardImporter::import()`, so the command can report what
 * happened without the importer knowing anything about the console.
 */
final readonly class RiftboundImportReport
{
    public function __construct(
        public int $cardsCreated = 0,
        public int $cardsUpdated = 0,
        public int $cardsSkipped = 0,
        public int $domainsCreated = 0,
        public int $classificationsCreated = 0,
        public int $imagesDownloaded = 0,
        public int $imagesReused = 0,
        public int $imagesFailed = 0,
    ) {
    }
}
