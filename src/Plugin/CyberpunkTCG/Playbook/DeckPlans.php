<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Simulation\CampaignCombos;

/**
 * The game plans of a deck list, from the journeys its campaigns wrote (cyberpunk E18/3.1,
 * `document/playbook/README.md#plans-derives`): by signature faced and by position, then all the opponents together.
 *
 * **Only campaigns that read their journeys the same way are added**: the same plays named, or a step seen by one is
 * unseen by the other, and the same conditions, or the generalist plan would add games played otherwise. Of several
 * such groups, {@see CampaignGroup} says which one is read; the others are cited nowhere here.
 */
final class DeckPlans
{
    /**
     * @param list<string> $cited every campaign of the library, by `id`, in its order
     *
     * @return array<string, mixed>|null the key `plans` of a playbook, `null` when no campaign wrote a journey
     */
    public static function of(DeckMatchups $matchups, array $cited): ?array
    {
        $read = CampaignGroup::most($matchups, array_flip($cited), static fn (DeckMatchup $of): ?string
            => 0 < ($of->journeys['named'] ?? 0) ? $of->reading : null);
        if ([] === $read) {
            return null;
        }
        $rows = $generalist = [];
        foreach ($matchups->signatures() as $signature) {
            $row = ['signature' => $signature];
            foreach (CampaignCombos::POSITIONS as $position) {
                $row[$position] = PositionPlans::of(CampaignGroup::only($read, $signature, $position));
            }
            $rows[] = $row;
        }
        foreach (CampaignCombos::POSITIONS as $position) {
            $generalist[$position] = PositionPlans::of(CampaignGroup::only($read, null, $position), true);
        }

        return ['named' => $read[0]->journeys['named'] ?? 0, 'matchups' => $rows, 'generalist' => $generalist];
    }

    /**
     * The key as a file holds it: one plan a line, so that a diff shows what moves.
     *
     * @param array<string, mixed> $plans
     */
    public static function text(array $plans): string
    {
        return \sprintf('{"named": %d, %s}', $plans['named'], PositionsText::of($plans, ['plans']));
    }
}
