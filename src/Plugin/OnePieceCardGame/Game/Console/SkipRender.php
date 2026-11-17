<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Console;

use App\Plugin\OnePieceCardGame\Game\Draft;
use Symfony\Component\Console\Output\OutputInterface;

/** The text and markdown forms of `onepiece:game:skipped` (fiche 4.2): the questions of rule first. */
#[Draft]
final class SkipRender
{
    private const array MISSING = ['manque', 'sauts', 'distincts', 'non offerts', 'cartes', 'parties', 'fenêtres',
        'numéros'];

    /** @param array<string, mixed> $report */
    public static function render(OutputInterface $output, string $format, array $report): void
    {
        $tables = new ReportTables($output, $format);
        $tables->title('Ce que les parties n\'ont pas exécuté');
        $ends = array_map(
            static fn (int|string $kind, int $count): string => sprintf('%s %d', $kind, $count),
            array_keys($report['ends']),
            array_values($report['ends']),
        );
        $head = sprintf('%d partie(s) — fins : %s', $report['games'], implode(', ', $ends));
        $tables->lines([$head, ...$report['pairs']]);
        $tables->title('Les questions de règle ouvertes, pour Raulnet');
        $tables->table(self::MISSING, array_map(self::row(...), $report['questions']));
        foreach ($report['byCause'] as $cause => $entries) {
            $tables->title(sprintf(
                'Cause `%s` — %d sauts, %d effets distincts, %d activations non offertes',
                $cause,
                $entries['raw'],
                $entries['distinct'],
                $entries['unoffered'],
            ));
            $tables->table(self::MISSING, array_map(self::row(...), $entries['missing']));
        }
        $tables->title('Les singletons — un manque porté par une seule carte');
        $tables->table(self::MISSING, array_map(self::row(...), $report['singletons']));
        self::cards($tables, $report);
        $tables->title('Hors combat (puissance « - ») et hors jeu (coût « - »), en apparitions');
        $tables->table(['carte', 'puissance « - »', 'coût « - »'], self::unknown($report));
        $tables->title('Ce que ce rapport ne voit pas');
        $tables->lines($report['blind']);
    }

    /**
     * @param array<string, mixed> $entry
     *
     * @return list<string|int>
     */
    private static function row(array $entry): array
    {
        $windows = array_map(
            static fn (int|string $window, int $count): string => sprintf('%s %d', $window, $count),
            array_keys($entry['windows']),
            array_values($entry['windows']),
        );
        $label = sprintf('`%s` — %s', $entry['cause'], $entry['missing']);
        if ([] !== $entry['causedBy']) {
            $label .= sprintf(' (en jeu : %s)', implode(', ', $entry['causedBy']));
        }
        if (isset($entry['appearances'])) {
            $label .= sprintf(' (%d apparitions)', $entry['appearances']);
        }

        return [$label, $entry['raw'], $entry['distinct'], $entry['unoffered'], count($entry['cards']),
            $entry['games'], implode(', ', $windows), implode(', ', $entry['cards'])];
    }

    /** @param array<string, mixed> $report */
    private static function cards(ReportTables $tables, array $report): void
    {
        $tables->title('Par carte — les cartes dont un effet rencontré n\'a pas été exécuté ou offert');
        $rows = [];
        foreach ($report['cards'] as $number => $card) {
            $rest = [
                ...array_map(static fn (array $s): string => sprintf(
                    'sauté %s %s ×%d : `%s` — %s',
                    $s['effect'],
                    $s['window'],
                    $s['raw'],
                    $s['cause'],
                    $s['missing'],
                ), $card['skipped']),
                ...array_map(static fn (array $s): string => sprintf(
                    'non activé %s %s ×%d : %s',
                    $s['effect'],
                    $s['window'],
                    $s['raw'],
                    $s['missing'],
                ), $card['notActivated']),
                ...array_map(static fn (int|string $effect, array $s): string => sprintf(
                    'non offert %s : `%s` — %s',
                    $effect,
                    $s['cause'],
                    $s['missing'],
                ), array_keys($card['unoffered']), array_values($card['unoffered'])),
            ];
            $rows[] = [$number, $card['executed'], implode(' ; ', $rest)];
        }
        $tables->table(['carte', 'exécutés', 'restes'], $rows);
        $tables->lines([sprintf(
            'Cartes dont tout effet rencontré s\'est exécuté : %s.',
            implode(', ', $report['cardsExecutedInFull']) ?: 'aucune',
        )]);
    }

    /**
     * @param array<string, mixed> $report
     *
     * @return list<list<string|int>>
     */
    private static function unknown(array $report): array
    {
        $numbers = array_unique([...array_keys($report['unknownPowers']), ...array_keys($report['unknownCosts'])]);
        sort($numbers, SORT_STRING);

        return array_map(static fn (int|string $number): array => [$number, $report['unknownPowers'][$number] ?? 0,
            $report['unknownCosts'][$number] ?? 0], $numbers);
    }
}
