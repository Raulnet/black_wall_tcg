<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Simulation\SynthesisJourneys;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisRows;

/**
 * What must hold of ONE game plan (cyberpunk E18/3.1, `document/playbook/README.md#plan-garde`): its issues make its
 * games, and what followed its BREAK makes the games of that BREAK, twice. {@see PlansGuard} holds it among the
 * others.
 */
final class PlanGuard
{
    /**
     * @param array<string, mixed> $plan
     * @param list<string>         $campaigns those of its position
     *
     * @return iterable<string, string>
     */
    public static function violations(array $plan, array $campaigns, string $path): iterable
    {
        if (array_values(array_intersect($campaigns, $plan['campaigns'])) !== $plan['campaigns']) {
            yield $path.'.campaigns' => 'une campagne que cette position n\'a pas, ou pas dans leur ordre';
        }
        $names = array_map(SynthesisJourneys::name(...), $plan['steps']);
        if (array_unique($names) !== $names) {
            yield $path.'.steps' => 'le même pas deux fois';
        }
        if (\count($plan['examples']) !== min(PositionPlans::EXAMPLES, $plan['games'])
            || [] !== array_diff(array_column($plan['examples'], 'campaign'), $plan['campaigns'])) {
            yield $path.'.examples' => 'pas ses premières parties, ou celles d\'une campagne qu\'il ne cite pas';
        }
        ['held' => $held, 'drifts' => $drifts, 'break' => $break, 'gameOver' => $over] = $plan['outcomes'];
        if ((null === $held) !== (null === $plan['line'])) {
            yield $path.'.outcomes.held' => 'va avec une ligne, et seulement avec elle';
        }
        $issues = [...$drifts, $break, $over, ...(null === $held ? [] : [$held])];
        if (PlanOutcomes::games($issues) !== PlanOutcomes::games([$plan])) {
            yield $path.'.outcomes' => 'ses issues ne font pas ses parties et ses victoires';
        }
        foreach ([$plan, ...$issues] as $score) {
            if ($score['wins'] > $score['games']) {
                yield $path => 'plus de victoires que de parties';
            }
        }
        $next = $plan['line'][\count($plan['steps'])] ?? null;
        yield from self::drifts($drifts, $next, $path.'.outcomes.drifts');
        if (isset($break['after'])) {
            yield from self::after($break, $next, $path.'.outcomes.break.after');
        }
    }

    /**
     * @param list<array<string, mixed>> $drifts
     * @param array<string, mixed>|null  $next   the step of the line
     *
     * @return iterable<string, string>
     */
    private static function drifts(array $drifts, ?array $next, string $path): iterable
    {
        if (!self::ordered($drifts, ['pool', 'intention'])) {
            yield $path => 'pas dans l\'ordre de leurs pas, ou un deux fois';
        }
        foreach ($drifts as $rank => $drift) {
            if (null !== $next && PlanOutcomes::same($next, $drift)) {
                yield \sprintf('%s[%d]', $path, $rank) => 'le pas de la ligne n\'en est pas un DRIFT';
            }
        }
    }

    /**
     * @param array<string, mixed>      $break
     * @param array<string, mixed>|null $next
     *
     * @return iterable<string, string>
     */
    private static function after(array $break, ?array $next, string $path): iterable
    {
        $after = $break['after'];
        $all = PlanOutcomes::games([$break]);
        if (0 === $all['games']) {
            yield $path => 'écrit sans BREAK';
        }
        foreach (['opened' => 'notOpened', 'rejoined' => 'notRejoined'] as $key => $without) {
            if (PlanOutcomes::games([...$after[$key], $after[$without]]) !== $all) {
                yield $path.'.'.$key => 'avec les parties sans lui, pas toutes celles du BREAK';
            }
            foreach ($after[$key] as $rank => $row) {
                if (PlanOutcomes::games($row['gaps']) !== PlanOutcomes::games([$row])
                    || !self::ordered($row['gaps'], ['turns'])) {
                    yield \sprintf('%s.%s[%d].gaps', $path, $key, $rank)
                        => 'ne font pas ses parties, ou pas dans l\'ordre';
                }
            }
        }
        if (!self::ordered($after['opened'], ['pool', 'intention'])
            || !self::ordered($after['rejoined'], ['card', 'from'])) {
            yield $path => 'pas dans l\'ordre d\'une synthèse, ou une ligne deux fois';
        }
        foreach ($after['opened'] as $rank => $row) {
            if (isset($row['onLine']) !== (null !== $next && PlanOutcomes::same($next, $row))) {
                yield \sprintf('%s.opened[%d].onLine', $path, $rank)
                    => 'va avec le pas que la ligne attendait, et lui seul';
            }
        }
        yield from self::rejoined($after['rejoined'], $next, $path);
    }

    /**
     * @param list<array<string, mixed>> $rejoined
     * @param array<string, mixed>|null  $next
     *
     * @return iterable<string, string>
     */
    private static function rejoined(array $rejoined, ?array $next, string $path): iterable
    {
        foreach ($rejoined as $rank => $row) {
            $at = \sprintf('%s.rejoined[%d]', $path, $rank);
            if (('left' === $row['from']) !== isset($row['card'])) {
                yield $at.'.card' => 'va avec `left`, et seulement avec lui';
            }
            if (isset($row['onLine']) !== \in_array($row['card'] ?? null, $next['pool'] ?? [], true)) {
                yield $at.'.onLine' => 'va avec une carte du pas que la ligne attendait, et elle seule';
            }
            if ($row['afterOpened']['games'] > $row['games']) {
                yield $at.'.afterOpened' => 'plus de parties que le retour';
            }
        }
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @param list<string>               $keys
     */
    private static function ordered(array $rows, array $keys): bool
    {
        $before = null;
        foreach ($rows as $row) {
            $name = SynthesisRows::name($row, $keys);
            if (null !== $before && SynthesisRows::compare($before, $name) >= 0) {
                return false;
            }
            $before = $name;
        }

        return true;
    }
}
