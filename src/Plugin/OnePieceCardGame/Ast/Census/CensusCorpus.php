<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Census;

/**
 * **What the census reads: one card per number of the English list** (one-piece E4/0.2), with what the list says
 * besides — every card name and every type it prints (the census separates a card name between brackets from a
 * keyword, and a known type from an unknown one, against them: ⚖️ E4-6), the printings read, the blocks the page
 * reader reported, and the numbers whose printings diverge.
 */
final readonly class CensusCorpus
{
    /**
     * @param list<CensusCard>       $cards       by number, in the order of first appearance
     * @param list<string>           $names       every name the list prints, sorted
     * @param list<string>           $types       every type the list prints, sorted
     * @param list<string>           $reported    the ids of the blocks the page reader reported
     * @param list<CensusDivergence> $divergences
     */
    public function __construct(
        public array $cards,
        public array $names,
        public array $types,
        public int $printings,
        public array $reported,
        public array $divergences,
    ) {
    }
}
