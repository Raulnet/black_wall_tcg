<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * What {@see OnePieceCardNormalizer} did NOT put in the corpus, and what it counted (one-piece E1/2.1).
 *
 * - `$cards` / `$printings`: the cards normalized and the printings attached to them;
 * - `$refusals`: one per card stopped by a value it cannot classify, in number order;
 * - `$absentBases`: one per number the raw list prints only through parallels (⚖️ E1-10, counted, not decided);
 * - `$divergentPrintings`: the parallels and reprints of a normalized card that print a characteristic different from
 *   its base, attached all the same (⚖️ E1-17) — {@see self::divergenceRows()} is the list a human rereads;
 * - `$undeclaredBrackets`: every bracketed span of a normalized card's text or trigger that no dictionary entry
 *   declares, as printed, with the numbers of the cards that print it — they are NOT keywords and stay out of the
 *   corpus; the discovery command (4.3) reads them.
 */
final readonly class OnePieceNormalizationReport
{
    /**
     * @param list<CardRefusal>           $refusals
     * @param list<AbsentBase>            $absentBases
     * @param list<DivergentPrinting>     $divergentPrintings
     * @param array<string, list<string>> $undeclaredBrackets span as printed => card numbers, both sorted
     */
    public function __construct(
        public int $cards,
        public int $printings,
        public array $refusals,
        public array $absentBases,
        public array $divergentPrintings,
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

    /**
     * The divergent printings counted by nature (`p`, `r`), natures sorted.
     *
     * @return array<string, int>
     */
    public function divergencesByNature(): array
    {
        $counts = array_count_values(array_map(
            static fn (DivergentPrinting $printing): string => $printing->nature,
            $this->divergentPrintings,
        ));
        ksort($counts, \SORT_STRING);

        return $counts;
    }

    /**
     * One row per field that differs on a divergent printing, in report order: what `onepiece:cards:fetch` writes
     * under `var/`, the list a human rereads to say which text holds (2.1.4).
     *
     * @return list<array{number: string, printing: string, nature: string, field: string, base: string|null,
     *                    printed: string|null}>
     */
    public function divergenceRows(): array
    {
        $rows = [];
        foreach ($this->divergentPrintings as $divergent) {
            foreach ($divergent->differences as $field => $values) {
                $rows[] = [
                    'number' => $divergent->number,
                    'printing' => $divergent->printingId,
                    'nature' => $divergent->nature,
                    'field' => $field,
                    'base' => $values['base'],
                    'printed' => $values['printing'],
                ];
            }
        }

        return $rows;
    }
}
