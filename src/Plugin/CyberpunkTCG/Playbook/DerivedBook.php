<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

/**
 * The book {@see StoredBook} derived: its texts, and the stored campaigns it was derived from, to say which ones each
 * playbook reads (cyberpunk E18/2.7).
 */
final readonly class DerivedBook
{
    /**
     * @param non-empty-array<string, string> $texts     by file, the library first, then its index
     * @param list<PlayedCampaign>            $campaigns in the order they were stored
     */
    public function __construct(public array $texts, public array $campaigns)
    {
    }

    /**
     * Read from the playbooks themselves: what a list cites, not what it should.
     *
     * @return array<string, array{own: list<PlayedCampaign>, faced: list<PlayedCampaign>, left: list<PlayedCampaign>}>
     *     by list: those that studied it and that it cites, those it cites for having been faced there, and those that
     *     studied it and that it leaves aside
     */
    public function sources(): array
    {
        $choice = new CampaignChoice($this->campaigns);
        $sources = [];
        foreach (\array_slice($this->texts, 2) as $text) {
            $playbook = json_decode($text, true, 512, \JSON_THROW_ON_ERROR);
            $list = $playbook['deck']['list'];
            $cited = [];
            foreach ($playbook['matchups'] as $matchup) {
                foreach ([...$matchup['first']['campaigns'], ...$matchup['second']['campaigns']] as $campaign) {
                    $cited[$campaign['id']] = true;
                }
            }
            $of = ['own' => [], 'faced' => [], 'left' => []];
            foreach ($this->campaigns as $campaign) {
                // Two rows of the same games have one `id`: the choice tells them apart.
                $read = isset($cited[$campaign->id]) && $choice->enters($list, $campaign);
                if ($list === $campaign->deck) {
                    $of[$read ? 'own' : 'left'][] = $campaign;
                } elseif ($read) {
                    $of['faced'][] = $campaign;
                }
            }
            $sources[$list] = $of;
        }

        return $sources;
    }
}
