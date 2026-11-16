<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Census;

/**
 * **The tallies of a run → the {@see CensusReport}** (one-piece E4/0.2). Pure: the synthesis is counted on the corpus
 * and the lines, each family's coverage on its tallies ({@see FormTally::coverage()}), the sample drawn at a FIXED seed
 * — the cards ordered by `crc32b(seed . number)`, the first `$sample` kept — so the twenty texts are the same on every
 * run and owe nothing to the order of the list.
 */
final class CensusReportBuilder
{
    /**
     * @param list<CensusLine>                $lines
     * @param array{words: int, covered: int} $bytes
     * @param array<string, list<string>>     $residues card => its residue fragments
     */
    public static function build(
        CensusCorpus $corpus,
        array $lines,
        CensusTallies $tallies,
        array $bytes,
        array $residues,
        int $sample,
    ): CensusReport {
        $families = [];
        foreach (CensusFamily::cases() as $family) {
            $families[$family->value] = self::family($family, $tallies);
        }
        $synthesis = self::synthesis($corpus, $lines);
        $withText = \count(array_filter($corpus->cards, static fn (CensusCard $c): bool => $c->sections() !== []));
        $synthesis['wordBytes'] = $bytes['words'];
        $synthesis['coveredBytes'] = $bytes['covered'];
        $synthesis['coveredShare'] = $bytes['words'] === 0 ? 0.0 : round(100 * $bytes['covered'] / $bytes['words'], 1);
        $synthesis['cardsWithoutResidue'] = $withText - \count($residues);

        return new CensusReport($synthesis, $families, $corpus->divergences, self::sample($corpus, $residues, $sample));
    }

    /**
     * @return array<string, mixed>
     */
    private static function family(CensusFamily $family, CensusTallies $tallies): array
    {
        $filed = $tallies->filed($family);
        $unfiled = $tallies->unfiled($family);
        $rows = $filed->rows();

        return [
            'label' => $family->label(),
            'filed' => [
                'occurrences' => $filed->occurrences(),
                'cards' => \count($filed->cards()),
                'forms' => \count($rows),
            ],
            'unfiled' => [
                'occurrences' => $unfiled->occurrences(),
                'cards' => \count($unfiled->cards()),
                'forms' => \count($unfiled->rows()),
            ],
            'coverage' => $family === CensusFamily::Residue
                ? []
                : $filed->coverage(CensusReport::STEPS, $unfiled->cards(), $unfiled->occurrences()),
            'rows' => $rows,
            'unfiledRows' => $unfiled->rows(),
        ];
    }

    /**
     * @param list<CensusLine> $lines
     *
     * @return array<string, mixed>
     */
    private static function synthesis(CensusCorpus $corpus, array $lines): array
    {
        $texts = array_values(array_filter(array_map(static fn (CensusCard $c): ?string => $c->text, $corpus->cards)));
        $triggers = array_values(array_filter(
            array_map(static fn (CensusCard $c): ?string => $c->trigger, $corpus->cards),
        ));
        $effects = [];
        foreach ($lines as $line) {
            if ($line->section === 'text') {
                $effects[$line->card] = ($effects[$line->card] ?? 0) + ($line->headers === [] ? 0 : 1);
            }
        }
        $counts = array_count_values($effects);
        ksort($counts);
        $distribution = array_map(
            static fn (int $lines, int $numbers): array => ['lines' => $lines, 'numbers' => $numbers],
            array_keys($counts),
            array_values($counts),
        );
        $headed = \count(array_filter($lines, static fn (CensusLine $l): bool => $l->headers !== []));

        return [
            'numbers' => \count($corpus->cards),
            'printings' => $corpus->printings,
            'reportedBlocks' => $corpus->reported,
            'withText' => \count($texts),
            'withTrigger' => \count($triggers),
            'withoutAnyText' => \count(array_filter(
                $corpus->cards,
                static fn (CensusCard $c): bool => $c->sections() === [],
            )),
            'distinctTexts' => \count(array_unique($texts)),
            'divergentNumbers' => \count($corpus->divergences),
            'lines' => \count($lines),
            'headedLines' => $headed,
            'unheadedLines' => \count($lines) - $headed,
            'gluedLines' => \count(array_filter($lines, static fn (CensusLine $l): bool => $l->glued)),
            'headedLinesPerText' => $distribution,
            'textLength' => self::lengths($texts),
            'triggerLength' => self::lengths($triggers),
        ];
    }

    /**
     * @param list<string> $texts
     *
     * @return array{mean: float, median: int, max: int}
     */
    private static function lengths(array $texts): array
    {
        $lengths = array_map(static fn (string $t): int => mb_strlen($t), $texts);
        sort($lengths);
        $count = \count($lengths);

        return [
            'mean' => $count === 0 ? 0.0 : round(array_sum($lengths) / $count, 1),
            'median' => $count === 0 ? 0 : $lengths[intdiv($count, 2)],
            'max' => $count === 0 ? 0 : $lengths[$count - 1],
        ];
    }

    /**
     * @param array<string, list<string>> $residues
     *
     * @return list<array<string, mixed>>
     */
    private static function sample(CensusCorpus $corpus, array $residues, int $size): array
    {
        $cards = array_values(array_filter($corpus->cards, static fn (CensusCard $c): bool => $c->sections() !== []));
        $key = static fn (CensusCard $c): string => hash('crc32b', OnePieceFormCensus::SAMPLE_SEED . $c->number)
            . $c->number;
        usort($cards, static fn (CensusCard $a, CensusCard $b): int => strcmp($key($a), $key($b)));

        return array_map(static fn (CensusCard $c): array => [
            'number' => $c->number,
            'text' => $c->text,
            'trigger' => $c->trigger,
            'residue' => $residues[$c->number] ?? [],
        ], \array_slice($cards, 0, $size));
    }
}
