<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Console;

use App\Plugin\OnePieceCardGame\Game\Draft;

/** The text and markdown of `onepiece:draft:measure` (`Run/DraftBench`), section by section; the json is the report. */
#[Draft]
final readonly class BenchRender
{
    private const array STATS = ['min', 'mean', 'median', 'max'];
    private const array HEADERS = ['min', 'moy.', 'méd.', 'max'];

    /** @param array<string, mixed> $report */
    public static function render(ReportTables $tables, array $report, float $seconds): void
    {
        $tables->title('Les parties');
        $tables->lines([
            sprintf('%d parties — fins : %s', $report['games'], self::pairsOf($report['ends'])),
            sprintf(
                'rejeu identique à l\'octet : %d sur %d ; invariants lus après %d faits : %d violation(s)',
                $report['replay']['identical'],
                $report['games'],
                $report['replay']['factsChecked'],
                count($report['replay']['violations']),
            ),
            sprintf(
                '%.2f s, %.1f parties par seconde (les parties seules, sans le rejeu) — rien de ceci ne mesure un deck',
                $seconds,
                $seconds > 0 ? $report['games'] / $seconds : 0,
            ),
        ]);
        $tables->lines(array_slice($report['replay']['violations'], 0, 10));
        $tables->table(['', ...self::HEADERS], [
            ['tours', ...self::row($report['turns'])],
            ['faits', ...self::row($report['facts'])],
            ['réponses', ...self::row($report['answers'])],
        ]);
        $tables->title('Par paire');
        $rows = [];
        foreach ($report['pairs'] as $pair => $of) {
            $rows[] = [$pair, $of['games'], self::pairsOf($of['ends']), implode(' / ', self::row($of['turns'])),
                implode(' / ', self::row($of['facts']))];
        }
        $tables->table(['paire', 'parties', 'fins', 'tours min / moy / méd / max', 'faits min / moy / méd / max'], $rows);
        self::sizes($tables, $report);
        self::offers($tables, $report['offers']);
        $tables->title('Les fenêtres');
        $rows = [];
        foreach ($report['windows'] as $window => $issues) {
            $rows[] = [$window, ...array_values($issues)];
        }
        $tables->table(['fenêtre', 'ouverts', 'exécutés', 'sautés', 'non activés'], $rows);
        self::events($tables, $report['events']);
    }

    /**
     * The effects of the Events played — from the hand (`main`) or by an effect (`played_by_effect`) — card by card: an
     * Event whose effect is skipped is played for nothing, and this table counts it (fiche 3.6.6).
     *
     * @param array<string, array<string, int>> $events
     */
    private static function events(ReportTables $tables, array $events): void
    {
        $tables->title('Les Événements joués, effet par effet');
        $rows = [];
        foreach ($events as $key => $issues) {
            [$number, $effect, $window] = explode(' ', $key);
            $rows[] = [$number, $effect, $window, ...array_values($issues)];
        }
        $tables->table(['carte', 'effet', 'fenêtre', 'ouverts', 'exécutés', 'sautés', 'non activés'], $rows);
    }

    /** @param array<string, mixed> $report */
    private static function sizes(ReportTables $tables, array $report): void
    {
        $tables->title('Les tailles, en octets de JSON compact');
        $labels = ['origin' => 'origine (avant la mise en place)', 'finalState' => 'état final',
            'largestState' => 'le plus grand état après un fait', 'log' => 'suite des faits', 'fact' => 'un fait'];
        $rows = [];
        foreach ($labels as $key => $label) {
            $rows[] = [$label, ...self::row($report['bytes'][$key])];
        }
        $tables->table(['', ...self::HEADERS], $rows);
        $tables->title('Ce que le tampon de paiement garde hors de la suite des faits (ADR 0224)');
        $buffer = $report['buffer'];
        $tables->table(['mesure', 'compte'], [
            ['faits', $buffer['facts']],
            ['faits qui paient en DON!!', $buffer['paidFacts']],
            ['DON!! épuisées par ces paiements', $buffer['paidRested']],
            ['DON!! renvoyées par ces paiements', $buffer['paidReturned']],
            ['réponses sans fait', $buffer['bufferAnswers']],
            ['faits `give_don`', $buffer['giveDonFacts']],
            ['DON!! données par ces faits', $buffer['donsGiven']],
        ]);
    }

    /**
     * The idle column counts the actions offered whose head « si » is false (ADR 0309), which the default policy
     * declines (`Policy/NotForNothing`); the verified column, the offers that described a verified answer of that kind
     * (`Request/Arrangement`, ADR 0310), each one entry of its offer.
     *
     * @param array{
     *     requests: array<string, array<string, int>>,
     *     actions: array<string, int>,
     *     idle: array<string, int>,
     *     verified: array<string, int>
     * } $offers
     */
    private static function offers(ReportTables $tables, array $offers): void
    {
        $tables->title('La taille des offres');
        $rows = [];
        foreach ($offers['requests'] as $kind => $sizes) {
            $rows[] = [$kind, $sizes['asked'], $sizes['offer'], $sizes['cpu']];
        }
        $tables->table(['demande', 'posées', 'plus grande offre', 'plus grande offre à un CPU'], $rows);
        $tables->title('Par genre d\'action');
        $rows = [];
        foreach ($offers['actions'] as $kind => $count) {
            $rows[] = [$kind, $count, $offers['idle'][$kind] ?? 0, $offers['verified'][$kind] ?? 0];
        }
        $tables->table(
            ['action', 'le plus dans une offre', 'offertes pour rien (« si » de tête faux)', 'réponses vérifiées'],
            $rows,
        );
    }

    /**
     * @param array<string, int|float> $stats
     *
     * @return list<string>
     */
    private static function row(array $stats): array
    {
        return array_map(static fn (string $key): string => (string) $stats[$key], self::STATS);
    }

    /** @param array<string, int> $counts */
    private static function pairsOf(array $counts): string
    {
        return implode(', ', array_map(
            static fn (string $key, int $count): string => $key . ' ' . $count,
            array_keys($counts),
            $counts,
        ));
    }
}
