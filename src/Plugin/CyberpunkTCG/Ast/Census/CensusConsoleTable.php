<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast\Census;

use Symfony\Component\Console\Style\SymfonyStyle;

/** The census report → console tables: the corpus, one row per family, then each family's most frequent forms. */
final class CensusConsoleTable
{
    /** @param array<string, mixed> $report */
    public static function render(SymfonyStyle $io, array $report, int $limit): void
    {
        $c = $report['corpus'];
        $io->title('Recensement des formes du texte anglais — Cyberpunk TCG');
        $io->definitionList(
            ['cartes · avec texte · sans texte' => \sprintf(
                '%d · %d · %d',
                $c['cards'],
                $c['cards_with_text'],
                \count($c['cards_without_text']),
            )],
            ['lignes · clauses' => \sprintf('%d · %d', $c['lines'], $c['clauses'])],
            ['mots · couverts' => \sprintf('%d · %d', $c['words'], $c['words_covered'])],
            ['lignes hors de toute forme' => (string) $c['lines_with_residue']],
            ['lignes sans aucune forme' => (string) $c['lines_without_form']],
        );
        $rows = [];
        foreach ($report['families'] as $f) {
            $rows[] = [
                $f['name'], $f['occurrences'], $f['forms'], $f['cards'],
                $f['top'], $f['top_share'], $f['top_cards_share'],
            ];
        }
        $io->table(['famille', 'occ.', 'formes', 'cartes', 'N', 'part occ.', 'part cartes'], $rows);
        foreach ($report['families'] as $f) {
            $forms = $limit > 0 ? \array_slice($f['rows'], 0, $limit) : $f['rows'];
            $io->section($f['name'].' — '.$f['title']);
            $io->table(['forme', 'occ.', 'cartes'], array_map(
                static fn (array $row): array => [$row['form'], $row['count'], \count($row['cards'])],
                $forms,
            ));
        }
    }
}
