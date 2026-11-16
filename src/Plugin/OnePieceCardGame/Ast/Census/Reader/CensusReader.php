<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Census\Reader;

use App\Plugin\OnePieceCardGame\Ast\Census\CensusCoverage;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusLine;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusTallies;

/**
 * **One family (or a few that share a pattern) of the census** (one-piece E4/0.2): it reads a line, files what it
 * recognises, rejects what it meets without recognising, and marks the bytes it read. Never a compilation — a reader
 * counts printed forms, it builds nothing.
 */
interface CensusReader
{
    public function read(CensusLine $line, CensusTallies $tallies, CensusCoverage $coverage): void;
}
