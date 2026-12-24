<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Measure;

use App\Plugin\CyberpunkTCG\Game\Measure\SetupMeasure;
use App\Plugin\CyberpunkTCG\Game\Measure\SetupPlan;
use App\Plugin\CyberpunkTCG\Game\Measure\SetupRun;
use App\Tests\Plugin\CyberpunkTCG\Game\Engine\Setups;
use PHPUnit\Framework\TestCase;

/**
 * One setup measured by the pure engine (cyberpunk E8/5.1): what it counts follows from the steps of fiche 2.3 —
 * six draws plus two per tie and one per mulligan, one snapshot per step and per answer beside the origin —, and it
 * replays to the byte.
 */
final class SetupMeasureTest extends TestCase
{
    public function test_baseline_against_baseline_answers_three_requests_and_replays_to_the_byte(): void
    {
        $run = $this->measure(SetupPlan::baseline());

        self::assertNull($run->failure);
        self::assertSame([3, 3], [$run->requests, $run->facts]);
        self::assertSame($run->throws + 3, $run->steps, 'the throws, then shuffle, draw, begin: no mulligan');
        self::assertSame(4 + 2 * $run->throws, $run->draws);
        self::assertSame(1 + $run->steps + $run->facts, $run->states);
        self::assertSame(['gig_control_ggy', 'hanako_control_bbg', 2026], [$run->first, $run->second, $run->seed]);
    }

    public function test_two_mulligans_add_two_steps_and_two_draws(): void
    {
        $plan = SetupPlan::all()[3];
        self::assertSame('go_first/mulligan/mulligan', $plan->name);

        $run = $this->measure($plan);

        self::assertNull($run->failure);
        self::assertSame($run->throws + 5, $run->steps);
        self::assertSame(6 + 2 * $run->throws, $run->draws);
        self::assertGreaterThan($this->measure(SetupPlan::all()[0])->factsBytes, $run->factsBytes);
    }

    public function test_the_same_setup_measured_twice_has_the_same_fingerprint_and_another_seed_another(): void
    {
        $one = $this->measure(SetupPlan::baseline());

        self::assertSame($one->toArray(), $this->measure(SetupPlan::baseline())->toArray());
        self::assertNotSame($one->fingerprint, $this->measure(SetupPlan::baseline(), 2027)->fingerprint);
    }

    public function test_the_eight_plans_are_every_combination_of_the_three_answers(): void
    {
        $names = array_map(static fn (SetupPlan $plan): string => $plan->name, SetupPlan::all());

        self::assertCount(8, array_unique($names));
        self::assertNotContains(SetupPlan::BASELINE, $names);
    }

    private function measure(SetupPlan $plan, int $seed = 2026): SetupRun
    {
        $origin = Setups::origin('gig_control_ggy.txt', 'hanako_control_bbg.txt', $seed);

        return (new SetupMeasure())->measure('gig_control_ggy', 'hanako_control_bbg', $origin, $plan);
    }
}
