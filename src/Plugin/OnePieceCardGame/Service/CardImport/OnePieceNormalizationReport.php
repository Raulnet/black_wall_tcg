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
 *   corpus; the discovery command (4.3) reads them;
 * - the two lists (2.1.6, ADR 0203): `$gainedBases`, the French cards whose base printing the English list brought;
 *   `$crossLanguage`, the neutral characteristics a French card and its English reference read differently (the
 *   French kept); `$servedUnderLabels`, the printings served under several product labels and kept once; `$leftOut`,
 *   the English printings the French list makes redundant, counted by why ({@see OnePieceEnglishSupplement::fold()});
 * - `$english` (E4/1.1): the cards with no English face, the English printings whose face diverges, the faces that
 *   do not read ({@see OnePieceEnglishFaceReport});
 * - `$readInEnglish` (E1/4.1.3, ADR 0315): one refusal per card whose only French printings do not read and which
 *   entered by its English base — the French value as printed, never corrected; the card IS in the corpus;
 * - `$asiaBrackets` (E1/4.1.3): the Asian English printings whose `【…】` around a keyword were read `[…]`, printing
 *   id => spans read ({@see AsiaEnglishBrackets}).
 */
final readonly class OnePieceNormalizationReport
{
    /**
     * @param list<CardRefusal>                                            $refusals
     * @param list<AbsentBase>                                             $absentBases
     * @param list<DivergentPrinting>                                      $divergentPrintings
     * @param array<string, list<string>>                                  $undeclaredBrackets span as printed => card
     *                                                                                         numbers, both sorted
     * @param list<string>                                                 $gainedBases        card numbers, sorted
     * @param array<string, array<string, array{fr: mixed, en: mixed}>>    $crossLanguage      number => field => both
     * @param array<string, list<array{seriesId: string, extension: string}>> $servedUnderLabels printing id => copies
     * @param array<string, int>                                           $leftOut            why => English printings
     * @param list<CardRefusal>                                            $readInEnglish      by number
     * @param array<string, int>                                           $asiaBrackets       printing id => spans
     */
    public function __construct(
        public int $cards,
        public int $printings,
        public array $refusals,
        public array $absentBases,
        public array $divergentPrintings,
        public array $undeclaredBrackets,
        public array $gainedBases = [],
        public array $crossLanguage = [],
        public array $servedUnderLabels = [],
        public array $leftOut = [],
        public OnePieceEnglishFaceReport $english = new OnePieceEnglishFaceReport(),
        public array $readInEnglish = [],
        public array $asiaBrackets = [],
    ) {
    }

    /**
     * One row per neutral characteristic a French card and its English reference read differently.
     *
     * @return list<array{number: string, field: string, fr: mixed, en: mixed}>
     */
    public function crossLanguageRows(): array
    {
        $rows = [];
        foreach ($this->crossLanguage as $number => $fields) {
            foreach ($fields as $field => $values) {
                $rows[] = [
                    'number' => (string) $number,
                    'field' => $field,
                    'fr' => $values['fr'],
                    'en' => $values['en'],
                ];
            }
        }

        return $rows;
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
