<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Core\Simulation\Entity\SimulationCampaign;
use App\Plugin\CyberpunkTCG\Repository\CyberpunkComboPerformanceRepository;

/**
 * A stored campaign and its lines in the index of the combos (`document/engine/combos.md#index`), as {@see DeckPlaybook}
 * reads the two together (cyberpunk E17/3.2).
 *
 * @phpstan-import-type Row from CyberpunkComboPerformanceRepository
 */
final readonly class IndexedCampaign
{
    /** @param list<Row> $rows its lines, both seats */
    public function __construct(public SimulationCampaign $campaign, public array $rows)
    {
    }
}
