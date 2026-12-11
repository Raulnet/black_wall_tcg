<?php

declare(strict_types=1);

namespace App\Core\Campaign\Service;

use App\Core\Campaign\CampaignReport;
use App\Core\Campaign\PairResult;
use App\Core\Contract\CampaignReportFormatterInterface;

/**
 * Implémentation Core du formateur — markdown lisible + JSON pour le tableau de bord.
 */
final class CoreCampaignReportFormatter implements CampaignReportFormatterInterface
{
    public function formatMarkdown(CampaignReport $report): string
    {
        $lines = [];
        $firstPair = $report->pairs[0] ?? null;
        $lines[] = sprintf(
            '# Campagne — %s — %d paires × %d parties',
            date('Y-m-d'),
            count($report->pairs),
            $firstPair !== null ? ($firstPair->wins + $firstPair->losses) : 0
        );
        $lines[] = '';
        $lines[] = '| Paire | W-L | Winrate | s/partie |';
        $lines[] = '|---|---|---|---|';
        foreach ($report->pairs as $p) {
            $lines[] = sprintf(
                '| %s,%s | %d-%d | %.1f%% | %.2f |',
                $p->deck1,
                $p->deck2,
                $p->wins,
                $p->losses,
                $p->winrate * 100,
                $p->secondsPerGame
            );
        }
        $lines[] = '';
        $lines[] = sprintf('**Moyenne pondérée** : %.1f%% (σ %.1f%%)', $report->winrate * 100, $report->stdDev * 100);
        $lines[] = sprintf('**Temps par partie** : %.2f s (%.2f parties/s)', $report->secondsPerGame, $report->gamesPerSecond);
        $lines[] = sprintf('**Pic mémoire** : %d Mo', $report->peakMemoryMb);
        $lines[] = sprintf('**Durée** : %.1f s', $report->elapsedSeconds);

        return implode("\n", $lines) . "\n";
    }

    public function formatJson(CampaignReport $report): string
    {
        return json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: '';
    }
}
