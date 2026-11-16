<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Report;

/**
 * **What every report says of the run it reads** (one-piece E4/4.2): which run left the directory, whether it covered
 * the corpus, and how many of the scope's numbers have an artifact. A partial run or a dry-run leaves artifacts of
 * another run beside its own; the report says it instead of reading them as one.
 */
final class RunSeen
{
    /** @return list<string> */
    public static function of(ArtifactShelf $shelf, ReportScope $scope): array
    {
        $log = $shelf->runLog();
        $seen = [$log === null
            ? 'Aucun journal de run (_run.json) : les artefacts sont lus sans savoir quel run les a écrits.'
            : self::run($log)];
        $numbers = $scope->numbers();
        $present = \count(array_filter($numbers, $shelf->has(...)));
        $seen[] = \sprintf('Artefacts lus : %d pour %d numéros dans la portée.', $present, \count($numbers));
        if ($scope->full) {
            $orphans = array_diff($shelf->numbers(), $numbers);
            if ($orphans !== []) {
                $seen[] = \sprintf(
                    '%d artefact(s) d\'un numéro hors du corpus, non lus : %s.',
                    \count($orphans),
                    implode(', ', $orphans),
                );
            }
        }

        return $seen;
    }

    /** @param array<string, mixed> $log */
    private static function run(array $log): string
    {
        $scope = (array) ($log['scope'] ?? []);
        $line = \sprintf(
            'Dernier run : %s, journal %s, portée %s',
            (string) ($log['ranAt'] ?? '?'),
            (string) ($log['version'] ?? '?'),
            ($scope['full'] ?? false) === true ? 'complète' : 'partielle',
        );
        if (($scope['dryRun'] ?? false) === true) {
            $line .= ' — un dry-run, qui n\'a rien écrit : les artefacts lus sont ceux d\'un run précédent';
        }

        return $line . '.';
    }
}
