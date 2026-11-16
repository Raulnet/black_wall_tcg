<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Guard;

use App\Plugin\OnePieceCardGame\Ast\Generation\CardSetIndex;
use App\Plugin\OnePieceCardGame\Ast\Ledger\CardLedger;
use App\Plugin\OnePieceCardGame\Ast\Ledger\LedgerFile;
use App\Plugin\OnePieceCardGame\Ast\Report\ArtifactShelf;

/**
 * **The guard of the tracked ledger** (one-piece E4/4.3.1, extracted by E4/4.3.2): the file `onepiece:ast:ledger`
 * writes, compared card by card to what a shelf of artifacts, the attributions and the golden directory give, plus
 * every STALE attribution even when the file matches ({@see CardLedger::stale()}). It never asks that a family of the
 * dictionary be carried by some remainder: a family without attribution is not a difference.
 */
final class LedgerGuard
{
    public function __construct(
        private readonly CardSetIndex $sets,
        private readonly CardLedger $ledger,
        private readonly LedgerFile $ledgerFile,
    ) {
    }

    /**
     * @param array<string, mixed>|null $document the ledger already built from this shelf, built here when `null`
     *
     * @throws \InvalidArgumentException when a source is missing (the golden directory) — nothing is verified then
     */
    public function verify(
        ArtifactShelf $shelf,
        string $file,
        string $name,
        GuardSource $source,
        ?array $document = null,
    ): GuardVerdict {
        $document ??= $this->ledger->build($shelf, $this->sets->bySet());
        if (!is_file($file)) {
            return new GuardVerdict(false, "{$name} : {$file} n'existe pas.");
        }
        $differences = $this->ledgerFile->differences(
            (string) file_get_contents($file),
            $this->ledgerFile->encode($document),
        );
        $stale = $this->ledger->stale($document);
        if ($differences === [] && $stale === []) {
            return new GuardVerdict(true, "{$name} : {$file} correspond {$source->against()} et aux attributions.");
        }

        return new GuardVerdict(false, \sprintf(
            '%s : %s — %d écart(s), %d attribution(s) périmée(s) ; relire, retirer les attributions périmées, puis'
            . ' régénérer (%s).',
            $name,
            $file,
            \count($differences),
            \count($stale),
            $source->regenerate('onepiece-ast-ledger'),
        ), [...$differences, ...$stale]);
    }
}
