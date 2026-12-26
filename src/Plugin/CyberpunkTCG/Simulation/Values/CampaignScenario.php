<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\Values;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Repository\SimulationCampaignRepository;
use App\Core\Simulation\SimulationCampaignStatus;

/**
 * **The scenario of ONE campaign, and what it measures, decided here and nowhere else** (cyberpunk E16/5.3, ADR 0910,
 * points 28 and 29): the campaigns stored under the same name, or the campaign alone when it has none. Its document is
 * `document/values/README.md#scenario`.
 *
 * <a id="deux-formes"></a>
 * **Two shapes, told by the decks its campaigns study**, whatever their status: several, the pool is these decks; one,
 * the pool is this deck and its opponents.
 *
 * @phpstan-import-type Summary from SimulationCampaignRepository
 *
 * @phpstan-type Scenario array{name: string|null, studied: non-empty-list<string>, others: list<Summary>,
 *     withoutSynthesis: int}
 */
final readonly class CampaignScenario
{
    public function __construct(private SimulationCampaignRepository $campaigns)
    {
    }

    /**
     * @param Summary $read
     *
     * @return Scenario the decks its campaigns study, its OTHER finished campaigns, and how many of the others have no
     *                  synthesis: not finished, or failed
     */
    public function of(Game $game, array $read): array
    {
        $mates = null === $read['scenario'] ? [] : array_values(array_filter(
            $this->campaigns->summaries($game),
            static fn (array $campaign): bool => $campaign['scenario'] === $read['scenario']
                && $campaign['id'] !== $read['id'],
        ));
        $finished = array_values(array_filter(
            $mates,
            static fn (array $campaign): bool => SimulationCampaignStatus::Finished === $campaign['status'],
        ));
        $studied = array_map(
            static fn (array $campaign): string => $campaign['configuration']['deck'],
            [$read, ...$mates],
        );

        return [
            'name' => $read['scenario'],
            'studied' => array_values(array_unique($studied)),
            'others' => $finished,
            'withoutSynthesis' => \count($mates) - \count($finished),
        ];
    }
}
