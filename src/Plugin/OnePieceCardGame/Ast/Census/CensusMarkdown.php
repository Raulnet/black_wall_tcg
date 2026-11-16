<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Census;

/**
 * **A census report as Markdown** (one-piece E4/0.2) — the tables `document/ast/census.md` publishes: the synthesis,
 * each family with its coverage curve, its most frequent forms and what it did not file, the divergent numbers, and the
 * sample. Pure: the array of {@see CensusReport::toArray()} in, the same bytes out.
 */
final class CensusMarkdown
{
    /**
     * @param array<string, mixed> $report
     */
    public static function render(array $report): string
    {
        $out = ["## Synthèse\n", self::synthesis($report['synthesis'])];
        foreach ($report['families'] as $name => $family) {
            $out[] = self::family((string) $name, $family);
        }
        if ($report['divergences'] !== []) {
            $out[] = self::divergences($report['divergences']);
        }
        if ($report['sample'] !== []) {
            $out[] = self::sample($report['sample']);
        }

        return implode("\n", $out);
    }

    /**
     * @param array<string, mixed> $s
     */
    private static function synthesis(array $s): string
    {
        $rows = [
            ['numéros de carte (liste anglaise)', $s['numbers']],
            ['impressions lues', $s['printings']],
            ['blocs rapportés par la lecture de page', \count($s['reportedBlocks'])
                . ' (' . implode(', ', $s['reportedBlocks']) . ')'],
            ['numéros avec un texte', $s['withText']],
            ['numéros avec un `[Trigger]`', $s['withTrigger']],
            ['numéros sans aucun texte', $s['withoutAnyText']],
            ['textes distincts', $s['distinctTexts']],
            ['numéros aux impressions divergentes', $s['divergentNumbers']],
            ['lignes lues (texte et `[Trigger]`)', $s['lines']],
            ['lignes à en-tête / sans en-tête', $s['headedLines'] . ' / ' . $s['unheadedLines']],
            ['lignes recollées après une parenthèse', $s['gluedLines']],
            ['longueur d\'un texte (moyenne, médiane, max)', implode(' · ', $s['textLength'])],
            ['longueur d\'un `[Trigger]` (moyenne, médiane, max)', implode(' · ', $s['triggerLength'])],
            ['octets de mots rangés par une famille', $s['coveredBytes'] . ' / ' . $s['wordBytes']
                . ' (' . $s['coveredShare'] . ' %)'],
            ['numéros à texte sans aucun résidu', $s['cardsWithoutResidue']],
        ];
        $table = self::table(['', ''], $rows);
        $effects = self::table(
            ['lignes à en-tête dans le texte', 'numéros'],
            array_map(static fn (array $d): array => [$d['lines'], $d['numbers']], $s['headedLinesPerText']),
        );

        return $table . "\n**Effets par carte** (lignes à en-tête du texte, `[Trigger]` à part) :\n\n" . $effects;
    }

    /**
     * @param array<string, mixed> $family
     */
    private static function family(string $name, array $family): string
    {
        $out = \sprintf(
            "## %s — `%s`\n\nRangées : **%d** occurrences, %d cartes, **%d formes**. Non rangées : **%d** occurrences, "
            . "%d cartes, %d formes.\n\n",
            $family['label'],
            $name,
            $family['filed']['occurrences'],
            $family['filed']['cards'],
            $family['filed']['forms'],
            $family['unfiled']['occurrences'],
            $family['unfiled']['cards'],
            $family['unfiled']['forms'],
        );
        if ($family['coverage'] !== []) {
            $column = static fn (string $key, string $unit): array => array_map(
                static fn (array $c): string => $c[$key] . $unit,
                $family['coverage'],
            );
            $out .= self::table(
                ['N premières formes', ...$column('top', '')],
                [
                    ['part des occurrences', ...$column('occurrences', ' %')],
                    ['part des cartes', ...$column('cards', ' %')],
                ],
            ) . "\n";
        }
        $out .= self::rows($family['rows']);
        if ($family['unfiledRows'] !== []) {
            $out .= "\n**Non rangé** :\n\n" . self::rows($family['unfiledRows']);
        }

        return $out;
    }

    /**
     * @param list<array{form: string, occurrences: int, cards: int, detail: string, examples: list<string>}> $rows
     */
    private static function rows(array $rows): string
    {
        return self::table(['forme', 'occ.', 'cartes', 'lue comme', 'exemples'], array_map(
            static fn (array $r): array => ['`' . $r['form'] . '`', $r['occurrences'], $r['cards'], $r['detail'],
                implode(', ', $r['examples'])],
            $rows,
        ));
    }

    /**
     * @param list<array<string, mixed>> $divergences
     */
    private static function divergences(array $divergences): string
    {
        $rows = [];
        foreach ($divergences as $d) {
            foreach ($d['variants'] as $variant) {
                $rows[] = [$d['number'], $d['retained'], implode(', ', $variant['ids']),
                    mb_substr(str_replace("\n", ' ⏎ ', $variant['text']), 0, 90)];
            }
        }

        return "## Numéros aux impressions divergentes\n\n"
            . self::table(['numéro', 'retenue', 'impressions', 'texte (90 premiers caractères)'], $rows);
    }

    /**
     * @param list<array<string, mixed>> $sample
     */
    private static function sample(array $sample): string
    {
        $out = "## Échantillon à graine fixe (`" . OnePieceFormCensus::SAMPLE_SEED . "`)\n\n";
        foreach ($sample as $card) {
            $text = trim(($card['text'] ?? '') . "\n" . ($card['trigger'] ?? ''));
            $residue = $card['residue'] === [] ? '*rien*' : '`' . implode('` · `', $card['residue']) . '`';
            $out .= \sprintf(
                "- **%s** — %s\n  - non rangé : %s\n",
                $card['number'],
                str_replace("\n", ' ⏎ ', $text),
                $residue,
            );
        }

        return $out;
    }

    /**
     * @param array<int, string>              $head
     * @param array<int, array<int, mixed>>   $rows
     */
    private static function table(array $head, array $rows): string
    {
        $cell = static fn (mixed $v): string => str_replace(
            ['|', "\n"],
            ['\\|', ' '],
            \is_scalar($v) ? (string) $v : '',
        );
        $lines = ['| ' . implode(' | ', $head) . ' |', '|' . str_repeat('---|', \count($head))];
        foreach ($rows as $row) {
            $lines[] = '| ' . implode(' | ', array_map($cell, $row)) . ' |';
        }

        return implode("\n", $lines) . "\n";
    }
}
