<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Simulation\CampaignCombos;

/**
 * Which campaigns of a list one part of its playbook reads, when it adds the opponents up (cyberpunk E18/3.1 and 3.2,
 * `document/playbook/README.md#plans-groupe`): of the groups that add up, the one of the most games, the last stored
 * of two equal ones.
 */
final class CampaignGroup
{
    /**
     * @param array<string, int>              $order the rank of each campaign in the library
     * @param \Closure(DeckMatchup): ?string $reads the same for two that add up, `null` for one without the part
     *
     * @return list<DeckMatchup> by campaign, then by signature; none when no campaign has the part
     */
    public static function most(DeckMatchups $matchups, array $order, \Closure $reads): array
    {
        $groups = [];
        foreach ($matchups->signatures() as $signature) {
            foreach (CampaignCombos::POSITIONS as $position) {
                foreach ($matchups->at($signature, $position) as $of) {
                    $name = $reads($of);
                    if (null !== $name) {
                        $groups[$name][] = $of;
                    }
                }
            }
        }
        $rank = static fn (DeckMatchup $of): int => $order[$of->campaign];
        $weight = static fn (array $group): array => [
            array_sum(array_map(static fn (DeckMatchup $of): int => $of->games, $group)),
            max([-1, ...array_map($rank, $group)]),
        ];
        usort($groups, static fn (array $one, array $other): int => $weight($other) <=> $weight($one));
        $read = $groups[0] ?? [];
        // The sort is stable: the signatures stay in their order.
        usort($read, static fn (DeckMatchup $one, DeckMatchup $other): int => $rank($one) <=> $rank($other));

        return $read;
    }

    /**
     * @param list<DeckMatchup> $read
     * @param string|null       $signature `null` for all of them
     *
     * @return list<DeckMatchup>
     */
    public static function only(array $read, ?string $signature, string $position): array
    {
        return array_values(array_filter($read, static fn (DeckMatchup $of): bool => $position === $of->position
            && ($signature ?? $of->rival) === $of->rival));
    }
}
