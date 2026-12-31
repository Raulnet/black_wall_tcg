<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Simulation\CampaignCombos;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisJourneys;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisRows;

/**
 * The guard of the game plans of a playbook (cyberpunk E18/3.1, `document/playbook/README.md#plan-garde`): the sums,
 * the order, the plan each one goes on from, its line, and a generalist plan that is the sum of the matchups. It
 * reads plans the schema accepts; {@see PlanGuard} holds each of them alone.
 */
final class PlansGuard
{
    private const string PATH = '$.plans';

    /**
     * @param array<string, mixed> $playbook one that has `plans`
     * @param list<string>         $known    the campaigns of the library, by `id`
     *
     * @return iterable<string, string> what is wrong, by its path
     */
    public static function violations(array $playbook, array $known): iterable
    {
        $plans = $playbook['plans'];
        if (array_column($plans['matchups'], 'signature') !== array_column($playbook['matchups'], 'signature')) {
            yield self::PATH.'.matchups' => 'pas une ligne par signature jouée, dans leur ordre';

            return;
        }
        foreach (CampaignCombos::POSITIONS as $position) {
            $weighed = [];
            foreach ($plans['matchups'] as $rank => $row) {
                $path = \sprintf('%s.matchups[%d].%s', self::PATH, $rank, $position);
                $campaigns = array_column($playbook['matchups'][$rank][$position]['campaigns'], null, 'id');
                yield from self::answer($row[$position], array_map(strval(...), array_keys($campaigns)), false, $path);
                if ('weighed' === $row[$position]['answer']) {
                    $played = array_intersect_key($campaigns, array_flip($row[$position]['campaigns']));
                    if (PlanOutcomes::games([$row[$position]]) !== PlanOutcomes::games(array_values($played))) {
                        yield $path.'.games' => 'pas les parties et les victoires des campagnes qu\'elle cite';
                    }
                    $weighed[$row['signature']] = $row[$position];
                }
            }
            $path = \sprintf('%s.generalist.%s', self::PATH, $position);
            yield from self::answer($plans['generalist'][$position], $known, true, $path);
            yield from self::added($plans['generalist'][$position], $weighed, $path);
        }
    }

    /**
     * @param array<string, mixed> $answer
     * @param list<string>         $campaigns those it may cite, in their order
     *
     * @return iterable<string, string>
     */
    private static function answer(array $answer, array $campaigns, bool $generalist, string $path): iterable
    {
        if ('weighed' !== $answer['answer']) {
            return;
        }
        if (array_values(array_intersect($campaigns, $answer['campaigns'])) !== $answer['campaigns']) {
            yield $path.'.campaigns' => 'une campagne que cette position n\'a pas, ou pas dans leur ordre';
        }
        $others = array_column($answer['others'], 'games', 'length');
        $started = $answer['none']['games'] + ($others[1] ?? 0);
        $sorted = $others;
        ksort($sorted);
        if ($sorted !== $others || \count($others) !== \count($answer['others'])) {
            yield $path.'.others' => 'pas dans l\'ordre de leur longueur, ou une longueur deux fois';
        }
        foreach ($answer['plans'] as $plan) {
            $started += 1 === \count($plan['steps']) ? $plan['games'] : 0;
        }
        if ($started !== $answer['games']) {
            yield $path.'.games' => \sprintf('%d, ses premiers pas et `none` en font %d', $answer['games'], $started);
        }
        if ($answer['wins'] > $answer['games'] || $answer['none']['wins'] > $answer['none']['games']) {
            yield $path.'.wins' => 'plus de victoires que de parties';
        }
        yield from self::plans($answer, $generalist, $path);
    }

    /**
     * @param array<string, mixed> $answer
     *
     * @return iterable<string, string>
     */
    private static function plans(array $answer, bool $generalist, string $path): iterable
    {
        $names = array_map(
            static fn (array $plan): string => SynthesisJourneys::steps($plan['steps']),
            $answer['plans'],
        );
        $byName = array_combine($names, $answer['plans']);
        $lines = PositionPlans::lines($answer['plans']);
        $before = null;
        foreach ($answer['plans'] as $rank => $plan) {
            $at = \sprintf('%s.plans[%d]', $path, $rank);
            $place = PositionPlans::rank($plan);
            if (null !== $before && SynthesisRows::compare($before, $place) >= 0) {
                yield $at => 'pas dans l\'ordre de leur value, ou là deux fois';
            }
            $before = $place;
            if (\count($plan['steps']) > 1
                && !isset($byName[SynthesisJourneys::steps(\array_slice($plan['steps'], 0, -1))])) {
                yield $at.'.steps' => 'le plan qu\'il prolonge n\'est pas écrit';
            }
            if (($lines[$names[$rank]] ?? null) != $plan['line']) {
                yield $at.'.line' => 'pas le plan plus long, qui commence par lui, de plus grande value';
            }
            if ($generalist !== isset($plan['signatures'])) {
                yield $at.'.signatures' => 'va avec un plan généraliste, et seulement avec lui';
            }
            yield from PlanGuard::violations($plan, $answer['campaigns'], $at);
        }
    }

    /**
     * The generalist plan is the sum of the matchups, the plans each one wrote and those alone.
     *
     * @param array<string, mixed>                       $generalist its answer
     * @param array<array-key, array<string, mixed>>     $matchups   the answers that are weighed, by signature
     *
     * @return iterable<string, string>
     */
    private static function added(array $generalist, array $matchups, string $path): iterable
    {
        if (('weighed' === $generalist['answer']) !== ([] !== $matchups)) {
            yield $path => 'écrit quand une signature l\'est, et seulement alors';

            return;
        }
        if ([] === $matchups) {
            return;
        }
        $sums = $others = [];
        foreach ($matchups as $signature => $answer) {
            foreach ($answer['plans'] as $plan) {
                $sums[SynthesisJourneys::steps($plan['steps'])][(string) $signature] = $plan;
            }
            foreach ($answer['others'] as ['length' => $length, 'games' => $games]) {
                $others[$length] = $games + ($others[$length] ?? 0);
            }
        }
        if (PlanOutcomes::games([$generalist]) !== PlanOutcomes::games(array_values($matchups))
            || PlanOutcomes::games([$generalist['none']]) !== PlanOutcomes::games(array_column($matchups, 'none'))
            || array_column($generalist['others'], 'games', 'length') != $others
            || \count($sums) !== \count($generalist['plans'])) {
            yield $path => 'pas la somme des signatures';
        }
        foreach ($generalist['plans'] as $rank => $plan) {
            $of = $sums[SynthesisJourneys::steps($plan['steps'])] ?? [];
            if (array_map(strval(...), array_keys($of)) !== ($plan['signatures'] ?? null)
                || !self::isSum($plan, array_values($of))) {
                yield \sprintf('%s.plans[%d]', $path, $rank) => 'pas la somme des signatures qu\'il nomme';
            }
        }
    }

    /**
     * @param array<string, mixed>       $plan
     * @param list<array<string, mixed>> $of   the same one, against each signature
     */
    private static function isSum(array $plan, array $of): bool
    {
        $keys = ['games', 'wins', 'value', 'gap'];
        $turns = static fn (array $one): array => array_column($one['steps'], 'startTurn');
        if ([] === $of) {
            return false;
        }
        foreach ($turns($plan) as $place => $turn) {
            $against = array_map(static fn (array $one): array => $turns($one)[$place], $of);
            if (PlayWeight::sums($against, ['total', 'inWins']) !== $turn) {
                return false;
            }
        }

        return PlayWeight::sums($of, $keys) === PlayWeight::sums([$plan], $keys);
    }
}
