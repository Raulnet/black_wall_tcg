<?php

declare(strict_types=1);

namespace App\Core\Campaign\Service;

use App\Core\Campaign\CampaignReport;
use App\Core\Campaign\PairResult;

/**
 * **Lire le dernier rapport de campagne** depuis le fichier écrit par la commande CLI.
 *
 * Service partagé : HomeController (tableau de bord) et CampaignController (API JSON) le consomment
 * tous deux — la lecture du fichier n'appartient à aucun des deux.
 */
final class CampaignReportProvider
{
    public function __construct(
        private string $latestJsonPath,
    ) {
    }

    public function latest(): ?CampaignReport
    {
        if (!is_file($this->latestJsonPath)) {
            return null;
        }

        $data = json_decode((string) file_get_contents($this->latestJsonPath), true);
        if (!is_array($data)) {
            return null;
        }

        $pairs = array_map(
            fn (array $p) => new PairResult(
                deck1: $p['deck1'],
                deck2: $p['deck2'],
                wins: $p['wins'],
                losses: $p['losses'],
                winrate: $p['winrate'],
                gamesPerSecond: $p['games_per_second'],
                secondsPerGame: $p['seconds_per_game'] ?? 0.0,
            ),
            $data['pairs'] ?? []
        );

        return new CampaignReport(
            pairs: $pairs,
            winrate: $data['winrate'] ?? 0.0,
            stdDev: $data['std_dev'] ?? 0.0,
            gamesPerSecond: $data['games_per_second'] ?? 0.0,
            secondsPerGame: $data['seconds_per_game'] ?? 0.0,
            peakMemoryMb: $data['peak_memory_mb'] ?? 0,
            elapsedSeconds: $data['elapsed_seconds'] ?? 0.0,
            engine: $data['engine'] ?? 'php',
        );
    }
}
