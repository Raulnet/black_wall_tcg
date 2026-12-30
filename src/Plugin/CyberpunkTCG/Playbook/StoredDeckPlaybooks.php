<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboIndex;

/**
 * The playbook of a deck list from the campaigns stored under a scenario (cyberpunk E17/3.2,
 * `document/playbook/README.md#playbook-derive`): the numbers of the chains are read from the index of the combos, once it
 * is known to say what the syntheses do.
 */
final readonly class StoredDeckPlaybooks
{
    public function __construct(
        private StoredLibraryCampaigns $campaigns,
        private ComboIndex $index,
        private DeckPlaybook $playbook,
    ) {
    }

    /**
     * @param array<string, mixed> $library   derived from the same scenario, with the same plays set aside
     * @param DiscardedPlays       $discarded {@see DiscardedPlaysFile::read()}
     *
     * @return array<string, mixed>
     *
     * @throws \InvalidArgumentException {@see DeckPlaybook::of()}, an index that is not up to date, or a library
     *                                   derived with other plays set aside
     */
    public function of(Game $game, string $scenario, string $list, array $library, DiscardedPlays $discarded): array
    {
        if (!$discarded->areIn($library)) {
            throw new \InvalidArgumentException(
                'La bibliothèque n\'a pas été dérivée avec ces plays écartés : la redériver d\'abord.',
            );
        }

        return $this->playbook->of($list, $library, $this->indexed($game, $scenario), $discarded->forList($list));
    }

    /** @return iterable<IndexedCampaign> */
    private function indexed(Game $game, string $scenario): iterable
    {
        foreach ($this->campaigns->ofScenario($game, $scenario) as $campaign) {
            $rows = $this->index->stored($campaign);
            if ($rows != $this->index->derived($campaign)) {
                throw new \InvalidArgumentException(\sprintf(
                    'L\'index de la campagne %d n\'est pas ce que sa synthèse donne : `make cyberpunk-combos-index`.',
                    (int) $campaign->getId(),
                ));
            }
            yield new IndexedCampaign($campaign, $rows);
        }
    }
}
