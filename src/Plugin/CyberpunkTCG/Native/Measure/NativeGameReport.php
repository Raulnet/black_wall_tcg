<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Measure;

/**
 * The whole games' section of the tracked report, `document/engine/measure.md`, written from what the native engine
 * played (cyberpunk E12/4.5) — word for word the one [`GameReport`](../../Game/Measure/GameReport.php) writes from the
 * PHP engine, its links included. It comes after the setup's ({@see NativeSetupReport}).
 *
 * <a id="le-rapport"></a>
 * Like the setup's, it holds only what the engine decides, never a duration: the issues by cause and by seat, the
 * lengths, the actions, the steps of the attack, the effects skipped by genre and by card (ADR 0692: the backlog of
 * the palier C), and the games one per line with their fingerprint.
 */
final readonly class NativeGameReport
{
    /** @param list<NativeGameRun> $runs */
    public function __construct(private array $runs)
    {
    }

    /** @return list<NativeGameRun> the games that did not replay to the byte */
    public function failures(): array
    {
        return array_values(array_filter($this->runs, static fn (NativeGameRun $run): bool => null !== $run->failure));
    }

    public function markdown(): string
    {
        $replayed = count($this->runs) - count($this->failures());
        $fingerprints = array_map(static fn (NativeGameRun $run): string => $run->fingerprint, $this->runs);
        $lines = [
            '<a id="partie-entiere"></a>',
            '# La partie entière mesurée — palier B',
            '',
            'Les mêmes paires et les mêmes graines que la mise en place ([`SetupCampaign`]'
                . '(../../Game/Measure/SetupCampaign.php#les-parties)), puis `baseline` contre `baseline` '
                . 'jusqu\'à une fin, '
                . 'les effets que le moteur exécute résolus, les autres sautés (ADR 0692). '
                . 'Ce que chaque colonne compte : [`GameRun`]'
                . '(../../Game/Measure/GameRun.php#les-mesures) ; le rejeu à l\'octet et la borne de '
                . NativeGameMeasure::MAX_TURNS . ' tours : [`GameMeasure`]'
                . '(../../Game/Measure/GameMeasure.php#le-rejeu).',
            '',
            sprintf(
                '**Parties : %d, toutes finies. Rejeu à l\'octet : %d sur %d.** Empreinte : `%s`.',
                count($this->runs),
                $replayed,
                count($this->runs),
                hash('sha256', implode("\n", $fingerprints)),
            ),
            '',
            ...NativeGameReportTables::issues($this->runs),
            '',
            ...NativeGameReportTables::lengths($this->runs),
            '',
            ...NativeGameReportTables::actions($this->runs),
            '',
            ...$this->skippedByGenre(),
            '',
            ...$this->skippedByCard(),
            '',
            ...$this->executedByCard(),
            '',
            ...$this->pairs(),
        ];

        return implode("\n", $lines) . "\n";
    }

    /** @return list<string> */
    private function skippedByGenre(): array
    {
        $lines = [
            '<a id="effets-sautes"></a>',
            '## Les effets sautés, par genre',
            '',
            '| Genre | Règle | Effets sautés | Parties | Cartes |',
            '|---|---|---:|---:|---:|',
        ];
        foreach (MeasureVocabulary::SKIPPED as $genre => $rule) {
            $total = 0;
            $games = 0;
            $cards = [];
            foreach ($this->runs as $run) {
                $inGame = 0;
                foreach ($run->skipped as $card => $genres) {
                    $count = $genres[$genre] ?? 0;
                    $inGame += $count;
                    $cards[$card] = ($cards[$card] ?? 0) + $count;
                }
                $total += $inGame;
                $games += $inGame > 0 ? 1 : 0;
            }
            $lines[] = sprintf(
                '| `%s` | %s | %d | %d | %d |',
                $genre,
                $rule,
                $total,
                $games,
                count(array_filter($cards)),
            );
        }

        return $lines;
    }

    /** @return list<string> */
    private function skippedByCard(): array
    {
        $cards = [];
        foreach ($this->runs as $run) {
            foreach ($run->skipped as $card => $genres) {
                foreach ($genres as $genre => $count) {
                    $cards[$card][$genre] = ($cards[$card][$genre] ?? 0) + $count;
                }
            }
        }
        uksort($cards, static fn (string $a, string $b): int => [array_sum($cards[$b]), $a]
            <=> [array_sum($cards[$a]), $b]);
        $lines = [
            '<a id="effets-sautes-par-carte"></a>',
            '## Les effets sautés, par carte',
            '',
            'Toutes les cartes dont un effet a été sauté, de la plus sautée à la moins sautée : le '
                . 'backlog du palier C.',
            '',
            '| Carte | Effets sautés | Par genre |',
            '|---|---:|---|',
        ];
        foreach ($cards as $card => $genres) {
            ksort($genres);
            $detail = implode(', ', array_map(
                static fn (string $genre, int $count): string => sprintf('`%s` %d', $genre, $count),
                array_keys($genres),
                $genres,
            ));
            $lines[] = sprintf('| `%s` | %d | %s |', $card, array_sum($genres), $detail);
        }

        return $lines;
    }

    /** @return list<string> */
    private function executedByCard(): array
    {
        $cards = [];
        foreach ($this->runs as $run) {
            foreach ($run->executed as $card => $count) {
                $cards[$card] = ($cards[$card] ?? 0) + $count;
            }
        }
        ksort($cards);
        $lines = [
            '<a id="effets-executes"></a>',
            '## Les effets exécutés, par carte',
            '',
            sprintf(
                'Les effets résolus jusqu\'au bout (E8/2.12, le pas `finish_effect`) : **%d**, contre **%d** sautés.',
                array_sum($cards),
                array_sum(array_map(static fn (NativeGameRun $run): int => $run->skippedCount(), $this->runs)),
            ),
            '',
            '| Carte | Effets exécutés |',
            '|---|---:|',
        ];
        foreach ($cards as $card => $count) {
            $lines[] = sprintf('| `%s` | %d |', $card, $count);
        }

        return $lines;
    }

    /** @return list<string> */
    private function pairs(): array
    {
        $lines = [
            '<a id="parties"></a>',
            '## Partie par partie',
            '',
            '| Siège 0 | Siège 1 | Graine | Premier | Vainqueur | Cause | Tour | Faits | Pas | Gigs volés | Fights '
                . '| Effets sautés | État final (o) | Empreinte | Rejeu |',
            '|---|---|---:|---:|---:|---|---:|---:|---:|---:|---:|---:|---:|---|---|',
        ];
        foreach ($this->runs as $run) {
            $lines[] = sprintf(
                '| `%s` | `%s` | %d | %s | %s | `%s` | %d | %d | %d | %d | %d | %d | %s | `%s` | %s |',
                $run->first,
                $run->second,
                $run->seed,
                $run->firstPlayer ?? '—',
                $run->winner ?? 'égalité',
                $run->cause,
                $run->turn,
                $run->facts,
                array_sum($run->steps),
                $run->stolen,
                $run->steps['fight'] ?? 0,
                $run->skippedCount(),
                number_format($run->endBytes, 0, ',', ' '),
                substr($run->fingerprint, 0, 12),
                $run->failure ?? 'oui',
            );
        }

        return $lines;
    }
}
