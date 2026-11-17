<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Console;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Run\DraftTrace;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * What `onepiece:game:draft` prints: one row per game — how it ended, its counts, the size of its final state and of
 * its trace, its duration — and the throughput. The durations are printed, never written into a trace.
 *
 * None of these numbers says anything of a deck's strength: `random_legal` draws without preference.
 */
#[Draft]
final class DraftReport
{
    /** @return array<string, int|string> */
    public static function row(DraftTrace $trace, float $ms): array
    {
        $counts = $trace->counts();
        $byKind = $counts['factsByKind'];
        $answers = $counts['answersByKind'];
        $turns = $counts['turns'];
        $facts = $counts['facts'];

        return [
            'graine' => $trace->seed,
            'fin' => $trace->result->end->kind->value,
            'tours' => is_int($turns) ? $turns : 0,
            'faits' => is_int($facts) ? $facts : 0,
            'cartes jouées' => is_array($byKind) ? (int) ($byKind['play_card'] ?? 0) : 0,
            'dons (DON!!)' => sprintf(
                '%d (%d)',
                is_array($byKind) ? (int) ($byKind['give_don'] ?? 0) : 0,
                is_int($counts['donsGiven']) ? $counts['donsGiven'] : 0,
            ),
            'réponses sans fait' => is_int($counts['bufferAnswers']) ? $counts['bufferAnswers'] : 0,
            'coûts inconnus' => is_array($counts['unknownCosts']) ? count($counts['unknownCosts']) : 0,
            'puissances inconnues' => is_array($counts['unknownPowers']) ? count($counts['unknownPowers']) : 0,
            'renoncements' => is_array($answers) ? (int) ($answers['decline_play'] ?? 0) : 0,
            '[Jouée] exécutés / sautés' => self::onPlay($counts['effects']),
            'sauts (distincts)' => self::skips($counts['effects']),
            'état final (o)' => strlen(json_encode($trace->result->game->state->toArray(), JSON_THROW_ON_ERROR)),
            'trace (o)' => strlen($trace->json()),
            'ms' => sprintf('%.1f', $ms),
        ];
    }

    /** The `[Jouée]` effects of a game: executed in full, then skipped (`Run/EffectCounts`). */
    private static function onPlay(mixed $effects): string
    {
        $windows = is_array($effects) ? ($effects['byWindow'] ?? null) : null;
        $window = is_array($windows) ? ($windows['on_play'] ?? []) : [];

        return is_array($window)
            ? sprintf('%d / %d', (int) ($window['executed'] ?? 0), (int) ($window['skipped'] ?? 0))
            : '0 / 0';
    }

    /** Every skip of a game, then the distinct effects skipped — card, effect, what is missing (`Run/EffectCounts`). */
    private static function skips(mixed $effects): string
    {
        $causes = is_array($effects) ? ($effects['skippedByCause'] ?? []) : [];
        $distinct = is_array($effects) ? ($effects['skippedDistinct'] ?? 0) : 0;

        return sprintf('%d (%d)', is_array($causes) ? array_sum($causes) : 0, is_int($distinct) ? $distinct : 0);
    }

    /** @param list<array<string, int|string>> $rows */
    public static function render(SymfonyStyle $io, DraftRequest $request, array $rows, float $seconds): void
    {
        $io->section(sprintf(
            '%s (%s) contre %s (%s), %d partie(s), limite %d tours / %d réponses',
            $request->decks[0],
            $request->names[0]->value,
            $request->decks[1],
            $request->names[1]->value,
            count($rows),
            $request->limits->turns,
            $request->limits->answers,
        ));
        $io->table(array_keys($rows[0] ?? []), array_map(array_values(...), $rows));
        $io->writeln(sprintf(
            '%d partie(s) en %.2f s — %.1f parties par seconde. Rien de ceci ne mesure la force d\'un deck.',
            count($rows),
            $seconds,
            $seconds > 0 ? count($rows) / $seconds : 0,
        ));
    }
}
