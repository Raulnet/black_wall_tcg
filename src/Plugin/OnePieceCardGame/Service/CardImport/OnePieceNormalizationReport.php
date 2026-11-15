<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * What {@see OnePieceCardNormalizer} did NOT put in the corpus, and what it counted (one-piece E1/2.1).
 *
 * - `$cards` / `$printings`: the cards normalized and the printings attached to them;
 * - `$refusals`: one per card stopped by a value it cannot classify, in number order;
 * - `$absentBases`: one per number the raw list prints only through parallels (⚖️ E1-10, counted, not decided);
 * - `$divergentParallels`: the parallels of a normalized card that print a characteristic different from its base;
 * - `$undeclaredBrackets`: every bracketed span of a normalized card's text or trigger that no dictionary entry
 *   declares, as printed, with the numbers of the cards that print it — they are NOT keywords and stay out of the
 *   corpus; the discovery command (4.3) reads them.
 */
final readonly class OnePieceNormalizationReport
{
    /**
     * @param list<CardRefusal>           $refusals
     * @param list<AbsentBase>            $absentBases
     * @param list<DivergentParallel>     $divergentParallels
     * @param array<string, list<string>> $undeclaredBrackets span as printed => card numbers, both sorted
     */
    public function __construct(
        public int $cards,
        public int $printings,
        public array $refusals,
        public array $absentBases,
        public array $divergentParallels,
        public array $undeclaredBrackets,
    ) {
    }

    /**
     * The refusals counted by the raw field that stopped them, fields sorted.
     *
     * @return array<string, int>
     */
    public function refusalsByField(): array
    {
        $fields = array_map(static fn (CardRefusal $refusal): string => $refusal->field, $this->refusals);
        $counts = array_count_values($fields);
        ksort($counts, \SORT_STRING);

        return $counts;
    }
}
