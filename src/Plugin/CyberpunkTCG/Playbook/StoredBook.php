<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Entity\SimulationCampaign;

/**
 * The whole book from the campaigns stored under a scenario (cyberpunk E17/4.1,
 * `document/playbook/README.md#deriver`): the library and the index of its plays, then the playbook of every list
 * one of its campaigns studied. The plays set aside are read once, for both.
 *
 * It writes nothing and gives everything at once: a list that cannot be derived leaves no book half written.
 */
final readonly class StoredBook
{
    public function __construct(
        private StoredLibraryCampaigns $campaigns,
        private DiscardedPlaysFile $discarded,
        private PlayLibrary $library,
        private StoredDeckPlaybooks $playbooks,
    ) {
    }

    /**
     * @param string|null $only the library, its index, and the playbook of this list alone
     *
     * @throws \InvalidArgumentException {@see DiscardedPlaysFile::read()}, {@see PlayLibrary::of()},
     *                                   {@see StoredDeckPlaybooks::of()}, or a list no campaign studied
     */
    public function of(Game $game, string $scenario, ?string $only = null): DerivedBook
    {
        $discarded = $this->discarded->read();
        $played = [];
        $library = $this->library->of(self::noted($this->campaigns->ofScenario($game, $scenario), $played), $discarded);
        $studied = array_values(array_unique(array_column($library['campaigns'], 'deck')));
        sort($studied, \SORT_STRING);
        if (null !== $only && !\in_array($only, $studied, true)) {
            throw new \InvalidArgumentException(\sprintf(
                'Aucune campagne finie du scénario `%s` n\'étudie la liste « %s ». Elles étudient : %s.',
                $scenario,
                $only,
                implode(', ', $studied),
            ));
        }
        $texts = [
            BookFiles::LIBRARY => PlayLibrary::text($library),
            BookFiles::INDEX => PlayIndex::text(PlayIndex::of($library)),
        ];
        foreach (null === $only ? $studied : [$only] as $list) {
            $playbook = $this->playbooks->of($game, $scenario, $list, $library, $discarded);
            $texts[BookFiles::playbook($list)] = DeckPlaybook::text($playbook);
        }

        return new DerivedBook($texts, $played);
    }

    /**
     * The same campaigns one at a time, each noted once the library took it: one it refuses stops everything.
     *
     * @param iterable<SimulationCampaign> $campaigns
     * @param list<PlayedCampaign>         $played
     *
     * @return iterable<SimulationCampaign>
     */
    private static function noted(iterable $campaigns, array &$played): iterable
    {
        foreach ($campaigns as $campaign) {
            yield $campaign;
            $played[] = PlayedCampaign::of($campaign);
        }
    }
}
