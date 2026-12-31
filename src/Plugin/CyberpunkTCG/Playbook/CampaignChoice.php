<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

/**
 * Which campaigns the playbook of a list is derived from (cyberpunk E18/2.7, ADR 0977,
 * `document/playbook/README.md#choix-campagnes`): a rule, and no list of names or numbers.
 *
 * - **A list the second pass studied** is derived from these campaigns of its own, and from nothing else.
 * - **Any other** is derived from all of its own, and from those it was faced in, without the second pass of the list
 *   studied there. A first pass that list leaves aside is still read by the lists of its series, the one of its seed.
 *
 * Without a second pass, every campaign enters.
 */
final readonly class CampaignChoice
{
    /** @var array<string, true> the lists the second pass studied */
    private array $replayed;

    /** @var array<string, array<int, true>> by list, the seeds it was studied at */
    private array $seeds;

    /** @param iterable<PlayedCampaign> $campaigns every one the library is derived from */
    public function __construct(iterable $campaigns)
    {
        $replayed = $seeds = [];
        foreach ($campaigns as $campaign) {
            $seeds[$campaign->deck][$campaign->seed] = true;
            if ($campaign->secondPass) {
                $replayed[$campaign->deck] = true;
            }
        }
        $this->replayed = $replayed;
        $this->seeds = $seeds;
    }

    /** Whether the playbook of this list reads this campaign, from whichever seat it sat in. */
    public function enters(string $list, PlayedCampaign $campaign): bool
    {
        if (isset($this->replayed[$list])) {
            return $campaign->secondPass && $list === $campaign->deck;
        }

        return $list === $campaign->deck
            || !isset($this->replayed[$campaign->deck])
            || (!$campaign->secondPass && isset($this->seeds[$list][$campaign->seed]));
    }
}
