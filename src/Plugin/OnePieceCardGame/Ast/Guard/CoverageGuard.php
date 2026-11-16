<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Guard;

use App\Plugin\OnePieceCardGame\Ast\Generation\CardSetIndex;
use App\Plugin\OnePieceCardGame\Ast\Report\ArtifactShelf;
use App\Plugin\OnePieceCardGame\Ast\Report\CoverageFile;
use App\Plugin\OnePieceCardGame\Ast\Report\ReportScope;

/**
 * **The guard of the tracked coverage** (one-piece E4/4.3, extracted by E4/4.3.2): the file `onepiece:ast:coverage`
 * writes, compared octet for octet to what a shelf of artifacts gives, every moved leaf named. The shelf is the disk
 * (`onepiece:ast:coverage --check`) or a recompiled corpus (`onepiece:ast:verify`); the comparison is the same.
 */
final class CoverageGuard
{
    public function __construct(
        private readonly CardSetIndex $sets,
        private readonly CoverageFile $coverage,
    ) {
    }

    public function verify(ArtifactShelf $shelf, string $file, string $name, GuardSource $source): GuardVerdict
    {
        if (!is_file($file)) {
            return new GuardVerdict(false, "{$name} : {$file} n'existe pas.");
        }
        $produced = $this->coverage->encode($this->coverage->build($shelf, ReportScope::of($this->sets, [])));
        $differences = $this->coverage->differences((string) file_get_contents($file), $produced);
        if ($differences === []) {
            return new GuardVerdict(true, "{$name} : {$file} correspond {$source->against()}.");
        }

        return new GuardVerdict(false, \sprintf(
            '%s : %s ne correspond plus %s — %d écart(s) ; relire puis régénérer (%s).',
            $name,
            $file,
            $source->against(),
            \count($differences),
            $source->regenerate('onepiece-ast-coverage'),
        ), $differences);
    }
}
