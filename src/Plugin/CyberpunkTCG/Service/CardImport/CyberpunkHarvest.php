<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\CardImport;

/**
 * What a harvest brought back: the pages, verbatim, and what became of the images it was in time to ask for.
 */
final class CyberpunkHarvest
{
    /** @var list<array<string, mixed>> */
    public array $pages = [];

    public bool $fromCache = false;

    /** @var list<string> image files written by this harvest */
    public array $imagesDownloaded = [];

    /** Images already on disk, not asked for again. */
    public int $imagesPresent = 0;

    /** @var array<string, string> image file => why it did not come */
    public array $imagesFailed = [];
}
