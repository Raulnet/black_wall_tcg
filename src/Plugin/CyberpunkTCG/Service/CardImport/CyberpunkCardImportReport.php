<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\CardImport;

/**
 * What an import did, printing by printing (ids are the printings' — `CardCyberpunk::$printingId`).
 */
final class CyberpunkCardImportReport
{
    /** @var list<string> */
    public array $created = [];

    /** @var array<string, list<string>> printing => the characteristics that changed */
    public array $updated = [];

    /** @var list<string> */
    public array $unchanged = [];

    /** @var array{created: list<string>, updated: list<string>, unchanged: list<string>} */
    public array $sets = ['created' => [], 'updated' => [], 'unchanged' => []];

    /** @var list<string> `category|originId` of the classifications this run created in this game's vocabulary */
    public array $classificationsCreated = [];

    /** @var list<string> rows of this game the corpus no longer carries — reported, never deleted */
    public array $absent = [];

    /** @var array<string, int> language => printings whose image is on disk */
    public array $imagesLocal = [];

    /** @var array<string, list<string>> language => printings whose image is not on disk */
    public array $imagesMissing = [];

    public function __construct(public readonly bool $dryRun)
    {
    }

    public function printings(): int
    {
        return \count($this->created) + \count($this->updated) + \count($this->unchanged);
    }
}
