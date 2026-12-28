<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\Combos;

use App\Core\Simulation\SimulationCampaignStored;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/**
 * Indexes the combos of a campaign of this game as soon as it is stored (cyberpunk E17/2.6).
 *
 * <a id="echec"></a>
 * **A failure here is logged, never thrown**: the campaign is stored, hours of games with it, and the index is derived.
 * `cyberpunk:combos:index --check` tells the lines that are missing, and without `--check` writes them.
 */
#[AsEventListener]
final readonly class IndexStoredCombos
{
    public function __construct(private ComboIndex $index, private LoggerInterface $logger)
    {
    }

    public function __invoke(SimulationCampaignStored $stored): void
    {
        $campaign = $stored->campaign;
        if (CyberpunkGame::SLUG !== $campaign->getGame()->getSlug()) {
            return;
        }
        try {
            $this->index->write($campaign, $this->index->derived($campaign));
        } catch (\Throwable $failure) {
            $this->logger->error(
                'The combos of campaign {campaign} are not indexed: run cyberpunk:combos:index.',
                ['campaign' => $campaign->getId(), 'exception' => $failure],
            );
        }
    }
}
