<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\Values\Study;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Repository\SimulationCampaignRepository;
use App\Core\Simulation\SimulationCampaignStatus;
use Doctrine\ORM\EntityManagerInterface;

/**
 * The stored campaigns of the study of the values (cyberpunk E16/5.2): one per tracked configuration of
 * `document/study/values/campaigns/`, on the one campaign seed the study plays.
 */
final readonly class StudyCampaigns
{
    public const int SEED = 11;

    public const string DIRECTORY = __DIR__.'/../../../document/study/values/campaigns';

    public function __construct(
        private SimulationCampaignRepository $campaigns,
        private EntityManagerInterface $manager,
    ) {
    }

    /**
     * @return array<string, array<string, mixed>> the tracked configurations, by list
     */
    public static function configurations(): array
    {
        $files = glob(self::DIRECTORY.'/*.json');
        \assert(false !== $files);
        $configurations = [];
        foreach ($files as $file) {
            $json = (string) file_get_contents($file);
            $configurations[basename($file, '.json')] = json_decode($json, true, 512, \JSON_THROW_ON_ERROR);
        }
        ksort($configurations);

        return $configurations;
    }

    /**
     * The oldest finished campaign of each configuration. Syntheses weigh megabytes: they are read one at a time and
     * let go.
     *
     * @return non-empty-array<string, StudyCampaign> by list
     *
     * @throws \InvalidArgumentException when one is not in the database
     */
    public function stored(Game $game): array
    {
        $ids = $this->ids($game);
        $found = [];
        $missing = [];
        foreach (array_keys(self::configurations()) as $deck) {
            $campaign = isset($ids[$deck]) ? $this->campaigns->find($ids[$deck]) : null;
            $synthesis = $campaign?->getSynthesis();
            if (null === $campaign || null === $synthesis) {
                $missing[] = $deck;
                continue;
            }
            $found[$deck] = StudyCampaign::of($deck, self::SEED, $synthesis);
            $this->manager->detach($campaign);
        }
        if ([] !== $missing || [] === $found) {
            throw new \InvalidArgumentException(sprintf(
                'Campagnes absentes de la base, graine %d : %s. `make cyberpunk-values-study-play` les joue.',
                self::SEED,
                implode(', ', $missing),
            ));
        }

        return $found;
    }

    /** @return array<string, int> */
    private function ids(Game $game): array
    {
        $configurations = self::configurations();
        $ids = [];
        foreach ($this->campaigns->summaries($game) as $summary) {
            $deck = $summary['configuration']['deck'] ?? '';
            // Newest first: the last one written here is the oldest. `==`, a base may store the keys in another order.
            if (
                SimulationCampaignStatus::Finished === $summary['status']
                && self::SEED === (int) $summary['seed']
                && ($configurations[$deck] ?? null) == $summary['configuration']
            ) {
                $ids[$deck] = $summary['id'];
            }
        }

        return $ids;
    }
}
