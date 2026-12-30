<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\Combos;

use App\Core\Simulation\Entity\SimulationCampaign;
use App\Plugin\CyberpunkTCG\Repository\CyberpunkComboPerformanceRepository;

/**
 * The index of the combos, one campaign at a time (cyberpunk E17/2.6): what it should hold and whether it does. The
 * storing of a campaign and the command that rebuilds the index both write through here, so they write the same lines.
 *
 * @phpstan-import-type Row from CyberpunkComboPerformanceRepository
 */
final readonly class ComboIndex
{
    public function __construct(
        private ComboRows $rows,
        private CyberpunkComboPerformanceRepository $performances,
    ) {
    }

    /**
     * @return list<Row> what the synthesis of this campaign gives
     *
     * @throws \InvalidArgumentException {@see ComboRows::of()}
     */
    public function derived(SimulationCampaign $campaign): array
    {
        return $this->rows->of($campaign);
    }

    /** @return list<Row> the lines it holds, up to date or not */
    public function stored(SimulationCampaign $campaign): array
    {
        return $this->performances->rowsOf((int) $campaign->getId());
    }

    /** @param list<Row> $rows */
    public function holds(SimulationCampaign $campaign, array $rows): bool
    {
        return $this->stored($campaign) == $rows;
    }

    /** @param list<Row> $rows */
    public function write(SimulationCampaign $campaign, array $rows): void
    {
        $this->performances->replace((int) $campaign->getGame()->getId(), (int) $campaign->getId(), $rows);
    }
}
