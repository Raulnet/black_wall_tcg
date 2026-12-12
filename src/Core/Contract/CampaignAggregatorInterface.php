<?php

declare(strict_types=1);

namespace App\Core\Contract;

use App\Core\Campaign\CampaignReport;
use App\Core\Campaign\PairResult;

/**
 * **Agréger les résultats par paire en un rapport de campagne** — contrat Core, générique.
 */
interface CampaignAggregatorInterface
{
    /**
     * @param list<PairResult> $results
     * @return CampaignReport
     */
    public function aggregate(array $results, float $elapsedSeconds, int $peakMemoryMb, string $engine = 'php'): CampaignReport;
}
