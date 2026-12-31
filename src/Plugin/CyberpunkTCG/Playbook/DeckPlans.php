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
 * such groups, the one of the most games is read, the last stored of two equal ones; the others are cited nowhere
 * here.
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
        $order = array_flip($cited);
        $read = self::read($matchups, $order);
        if ([] === $read) {
            return null;
        }
        $rows = $generalist = [];
        foreach ($matchups->signatures() as $signature) {
            $row = ['signature' => $signature];
            foreach (CampaignCombos::POSITIONS as $position) {
                $row[$position] = PositionPlans::of(self::only($read, $signature, $position));
            }
            $rows[] = $row;
        }
        foreach (CampaignCombos::POSITIONS as $position) {
            $generalist[$position] = PositionPlans::of(self::only($read, null, $position), true);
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
        $rows = array_map(static fn (array $row): string => \sprintf(
            "    {\"signature\": %s, %s}",
            self::json($row['signature']),
            self::positions($row),
        ), $plans['matchups']);

        return \sprintf(
            "{\"named\": %d, \"matchups\": [\n%s\n  ], \"generalist\": {%s}}",
            $plans['named'],
            implode(",\n", $rows),
            self::positions($plans['generalist']),
        );
    }

    /**
     * @param array<string, int> $order the rank of each campaign in the library
     *
     * @return list<DeckMatchup> those of the group that is read, by campaign, then by signature
     */
    private static function read(DeckMatchups $matchups, array $order): array
    {
        $groups = [];
        foreach ($matchups->signatures() as $signature) {
            foreach (CampaignCombos::POSITIONS as $position) {
                foreach ($matchups->at($signature, $position) as $of) {
                    if (0 < ($of->journeys['named'] ?? 0)) {
                        $groups[$of->reading][] = $of;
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
    private static function only(array $read, ?string $signature, string $position): array
    {
        return array_values(array_filter($read, static fn (DeckMatchup $of): bool => $position === $of->position
            && ($signature ?? $of->rival) === $of->rival));
    }

    /** @param array<string, mixed> $of a matchup, or the generalist plan */
    private static function positions(array $of): string
    {
        return implode(', ', array_map(
            static fn (string $position): string => \sprintf('"%s": %s', $position, self::answer($of[$position])),
            CampaignCombos::POSITIONS,
        ));
    }

    /** @param array<string, mixed> $answer */
    private static function answer(array $answer): string
    {
        $keys = [];
        $line = static fn (array $plan): string => '      '.self::json($plan);
        foreach ($answer as $key => $value) {
            $keys[] = \sprintf('"%s": %s', $key, 'plans' === $key && [] !== $value
                ? "[\n".implode(",\n", array_map($line, $value))."\n    ]"
                : self::json($value));
        }

        return '{'.implode(', ', $keys).'}';
    }

    private static function json(mixed $value): string
    {
        return json_encode($value, LibraryCampaign::COMPACT);
    }
}
