<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\Values;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Repository\SimulationCampaignRepository;
use App\Core\Simulation\SimulationCampaignStatus;

/**
 * **The class of ONE campaign, chosen here and nowhere else** (cyberpunk E16/4.1): every other finished campaign of
 * the game, whatever its deck, its opponents, its behaviours, its seed or its size — « la moyenne de toutes les
 * campagnes » (ADR 0909, point 1). Its document is `document/values/README.md#classe-servie`.
 *
 * @phpstan-import-type Summary from SimulationCampaignRepository
 */
final readonly class CampaignClass
{
    public function __construct(private SimulationCampaignRepository $campaigns)
    {
    }

    /** @return list<Summary> those that did not count their values too: the reading sets them aside and says how many */
    public function others(Game $game, int $read): array
    {
        return array_values(array_filter(
            $this->campaigns->summaries($game),
            static fn (array $campaign): bool => SimulationCampaignStatus::Finished === $campaign['status']
                && $campaign['id'] !== $read,
        ));
    }
}
