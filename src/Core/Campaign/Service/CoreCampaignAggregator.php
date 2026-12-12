<?php

declare(strict_types=1);

namespace App\Core\Campaign\Service;

use App\Core\Campaign\CampaignReport;
use App\Core\Campaign\PairResult;
use App\Core\Contract\CampaignAggregatorInterface;

/**
 * Implémentation Core de l'agrégateur — moyenne pondérée, écart-type population, débit global.
 */
final class CoreCampaignAggregator implements CampaignAggregatorInterface
{
    public function aggregate(array $results, float $elapsedSeconds, int $peakMemoryMb, string $engine = 'php'): CampaignReport
    {
        $totalGames = 0;
        $totalWins = 0;
        foreach ($results as $r) {
            $totalGames += $r->wins + $r->losses;
            $totalWins += $r->wins;
        }

        $winrate = $totalGames > 0 ? $totalWins / $totalGames : 0.0;
        $gamesPerSecond = $elapsedSeconds > 0 ? $totalGames / $elapsedSeconds : 0.0;
        $secondsPerGame = $totalGames > 0 ? $elapsedSeconds / $totalGames : 0.0;

        // écart-type population des winrates par paire
        $stdDev = 0.0;
        if (count($results) > 1) {
            $mean = array_sum(array_map(fn (PairResult $r) => $r->winrate, $results)) / count($results);
            $variance = array_sum(array_map(
                fn (PairResult $r) => ($r->winrate - $mean) ** 2,
                $results
            )) / count($results);
            $stdDev = sqrt($variance);
        }

        return new CampaignReport(
            pairs: $results,
            winrate: $winrate,
            stdDev: $stdDev,
            gamesPerSecond: $gamesPerSecond,
            secondsPerGame: $secondsPerGame,
            peakMemoryMb: $peakMemoryMb,
            elapsedSeconds: $elapsedSeconds,
            engine: $engine,
        );
    }
}
