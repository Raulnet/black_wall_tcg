<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Segmentation;

/**
 * **One option of a list** (one-piece E4/2.2): the `•` (or the dash printed in its place, `ST07-010`) that opens its
 * line, and the clauses of that line. An option is not an effect: it belongs to the clause whose colon announced the
 * list (`Choose one:`, `Apply each of the following effects …:`), as the schema's `Instruction.choices` does.
 */
final readonly class ClauseOption
{
    /**
     * @param list<Clause> $clauses
     */
    public function __construct(
        public SegmentPart $marker,
        public array $clauses,
    ) {
    }
}
