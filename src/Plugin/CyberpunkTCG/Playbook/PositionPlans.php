<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Simulation\SynthesisJourneys;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisRows;

/**
 * Every plan of ONE position, against a signature or against all of them (cyberpunk E18/3.1,
 * `document/playbook/README.md#ligne-plan`): the same journey added over the campaigns that wrote it, in the order of
 * its value, then the line of each, which is read on these sums and never on one campaign.
 *
 * No plan is put aside here: what the campaigns cut is counted in `others`.
 */
final class PositionPlans
{
    /** The games a plan cites, to be replayed. */
    public const int EXAMPLES = 3;

    /**
     * @param list<DeckMatchup> $campaigns  those that counted their journeys, by campaign, then by signature
     * @param bool              $generalist whether they face several signatures, which each plan then names
     *
     * @return array<string, mixed> the answer of the position
     */
    public static function of(array $campaigns, bool $generalist = false): array
    {
        if ([] === $campaigns) {
            return PlayWeight::UNWRITTEN;
        }
        $rows = $others = [];
        foreach ($campaigns as $of) {
            foreach ($of->journeys['rows'] ?? [] as $row) {
                $rows[SynthesisJourneys::steps($row['steps'])][] = $row
                    + ['campaign' => $of->campaign, 'signature' => $of->rival];
            }
            foreach ($of->journeys['others'] ?? [] as ['length' => $length, 'plays' => $games]) {
                $others[$length] = ['length' => $length, 'games' => $games + ($others[$length]['games'] ?? 0)];
            }
        }
        ksort($others);
        $plans = self::ranked(array_map(static fn (array $of): array => self::sum($of, $generalist), $rows));
        $lines = self::lines($plans);
        $written = [];
        foreach ($plans as $name => $plan) {
            $line = $lines[$name] ?? null;
            $written[] = $plan + [
                'line' => $line,
                'outcomes' => PlanOutcomes::of($rows[$name], $line[\count($plan['steps'])] ?? null),
            ];
        }
        $none = array_map(static fn (DeckMatchup $of): array => $of->journeys['none'] ?? [], $campaigns);

        return ['answer' => 'weighed', 'campaigns' => array_values(array_unique(PlayWeight::ids($campaigns)))]
            + PlanOutcomes::games(array_map(
                static fn (DeckMatchup $of): array => ['games' => $of->games, 'wins' => $of->wins],
                $campaigns,
            ))
            + ['none' => PlanOutcomes::games($none), 'plans' => $written, 'others' => array_values($others)];
    }

    /**
     * Where a plan comes in its position: the greatest total value first, then the shortest, then the order of its
     * steps.
     *
     * @param array<string, mixed> $plan
     *
     * @return list<mixed> what {@see SynthesisRows::compare()} compares
     */
    public static function rank(array $plan): array
    {
        return [-$plan['value']['total'], \count($plan['steps']), ...SynthesisRows::name($plan, ['steps'])];
    }

    /**
     * The line of each plan another one goes on from: the first of these.
     *
     * @param array<array-key, array<string, mixed>> $plans in their order
     *
     * @return array<string, list<array<string, mixed>>> by the name of the plan
     */
    public static function lines(array $plans): array
    {
        $lines = [];
        foreach ($plans as $plan) {
            $steps = array_map(PlanOutcomes::step(...), array_values($plan['steps']));
            for ($length = \count($steps) - 1; $length > 0; --$length) {
                $lines[SynthesisJourneys::steps(\array_slice($steps, 0, $length))] ??= $steps;
            }
        }

        return $lines;
    }

    /**
     * @param array<string, array<string, mixed>> $plans
     *
     * @return array<string, array<string, mixed>>
     */
    private static function ranked(array $plans): array
    {
        $ranks = array_map(self::rank(...), $plans);
        uksort($plans, static fn (string $one, string $other): int
            => SynthesisRows::compare($ranks[$one], $ranks[$other]));

        return $plans;
    }

    /**
     * @param non-empty-list<array<string, mixed>> $rows the same journey, a row by campaign and by signature
     *
     * @return array<string, mixed> all a plan holds but its line and its outcomes
     */
    private static function sum(array $rows, bool $generalist): array
    {
        $steps = [];
        foreach ($rows[0]['steps'] as $place => $step) {
            $turns = array_map(static fn (array $row): array => $row['steps'][$place], $rows);
            $steps[] = PlanOutcomes::step($step) + PlayWeight::sums($turns, ['startTurn']);
        }
        $signatures = array_values(array_unique(array_column($rows, 'signature')));
        sort($signatures, \SORT_STRING);

        return ['steps' => $steps]
            + ($generalist ? ['signatures' => $signatures] : [])
            + ['campaigns' => array_values(array_unique(array_column($rows, 'campaign')))]
            + PlayWeight::sums($rows, ['games', 'wins', 'value', 'gap'])
            + ['examples' => self::examples($rows)];
    }

    /**
     * @param non-empty-list<array<string, mixed>> $rows
     *
     * @return list<array{campaign: string, rank: int}> the first ranks of the first campaigns
     */
    private static function examples(array $rows): array
    {
        $examples = [];
        $order = array_flip(array_values(array_unique(array_column($rows, 'campaign'))));
        foreach ($rows as ['campaign' => $campaign, 'examples' => $ranks]) {
            foreach ($ranks as $rank) {
                $examples[] = ['campaign' => $campaign, 'rank' => $rank];
            }
        }
        usort($examples, static fn (array $one, array $other): int
            => [$order[$one['campaign']], $one['rank']] <=> [$order[$other['campaign']], $other['rank']]);

        return \array_slice($examples, 0, self::EXAMPLES);
    }
}
