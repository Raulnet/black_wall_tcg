<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\Engine\Answer;
use App\Plugin\CyberpunkTCG\Game\Engine\StepTaken;
use App\Plugin\CyberpunkTCG\Game\Policy\CpuBehaviour;
use App\Plugin\CyberpunkTCG\Game\State\DieShape;
use App\Plugin\CyberpunkTCG\Game\State\GameEnd;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateInvariants;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Plugin\CyberpunkTCG\Game\Turn\TurnStep;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\TurnStates;
use PHPUnit\Framework\TestCase;

/**
 * The Steal Step — cyberpunk E8/2.9, kit B8, on the Main Phase declared by hand (`TurnStates::main()`): `s0-m5`
 * attacks seat 1's Gig area, which holds its d4 showing 3 (and, when asked, its d6 showing 5); seat 0's Gig area is
 * empty, all its dice in its fixer area.
 */
final class StealTest extends TestCase
{
    public function test_a_power_of_one_to_nine_steals_one_gig_keeping_its_value_and_its_owner(): void
    {
        $main = self::powered(6);

        [$open, $chose, $steal] = self::steal($main, ['s1-d4']);

        self::assertSame(['power' => 6, 'steals' => 1, 'toChoose' => 1], $open->revealed, '9.20.1.2');
        self::assertSame(['seat' => 0, 'kind' => 'steal'], $open->state->request?->toArray(), '11.5.1.4.2');
        self::assertNull($chose[0]->state->request, 'the last Gig chosen: nobody is asked');
        self::assertSame([['die' => 's1-d4', 'owner' => 1, 'value' => 3]], $steal->revealed['stolen']);
        $after = $steal->state;
        self::assertEquals([new GigDie(1, DieShape::D4, 3)], $after->seat(0)->dice(ZoneKind::Gig), '11.5.1.2, 1.7.3');
        self::assertSame([], $after->seat(1)->dice(ZoneKind::Gig));
        self::assertSame(['seat' => 0, 'kind' => 'main_phase'], $after->request?->toArray(), '9.24');
        self::assertNull($after->attack);
        self::assertSame([], GameStateInvariants::violations($after));
        self::assertSame([], GameStateInvariants::conservation($main, $after));
    }

    public function test_a_power_of_ten_to_nineteen_steals_two_gigs_chosen_one_at_a_time_and_moved_together(): void
    {
        $main = self::withD6(self::powered(12));

        [$open, $chose, $steal] = self::steal($main, ['s1-d6', 's1-d4']);

        self::assertSame(['power' => 12, 'steals' => 2, 'toChoose' => 2], $open->revealed);
        self::assertSame(['seat' => 0, 'kind' => 'steal'], $chose[0]->state->request?->toArray(), 'one more to choose');
        self::assertCount(2, $chose[0]->state->seat(1)->dice(ZoneKind::Gig), '11.5.1.4: nothing moves before');
        self::assertSame('11.5.1.4.2', AttackTest::referee($main)->answer($chose[0]->state, 0, 'steal_gig:s1-d6')
            ->verdict->rule, 'each Gig is chosen once');
        self::assertSame(['s1-d6', 's1-d4'], array_column($steal->revealed['stolen'], 'die'), 'in the order chosen');
        self::assertEquals(
            [new GigDie(1, DieShape::D6, 5), new GigDie(1, DieShape::D4, 3)],
            $steal->state->seat(0)->dice(ZoneKind::Gig),
        );
        self::assertSame([], GameStateInvariants::violations($steal->state));
    }

    public function test_a_steal_larger_than_the_gig_area_takes_what_it_holds(): void
    {
        [$open, , $steal] = self::steal(self::powered(25), ['s1-d4']);

        self::assertSame(['power' => 25, 'steals' => 3, 'toChoose' => 1], $open->revealed, '9.20.1.3');
        self::assertCount(1, $steal->state->seat(0)->dice(ZoneKind::Gig));
    }

    public function test_a_power_of_thirty_and_of_forty_steals_four_and_five_gigs_of_the_six_there(): void
    {
        $dice = ['s1-d4', 's1-d6', 's1-d8', 's1-d10', 's1-d12', 's1-d20'];
        foreach ([30 => 4, 40 => 5] as $power => $steals) {
            $chosen = array_slice($dice, 0, $steals);

            [$open, , $steal] = self::steal(self::withEveryGig(self::powered($power)), $chosen);

            $announced = ['power' => $power, 'steals' => $steals, 'toChoose' => $steals];
            self::assertSame($announced, $open->revealed, '9.20.1');
            self::assertSame($chosen, array_column($steal->revealed['stolen'], 'die'));
            self::assertCount($steals, $steal->state->seat(0)->dice(ZoneKind::Gig));
            self::assertCount(6 - $steals, $steal->state->seat(1)->dice(ZoneKind::Gig));
        }
    }

    public function test_a_power_of_zero_steals_nothing_and_nobody_is_asked(): void
    {
        $main = self::powered(0);
        $referee = AttackTest::referee($main);
        $closed = self::closed($main);

        $steps = $referee->settle($closed->state)->steps;

        self::assertSame([TurnStep::Steal], array_map(static fn (StepTaken $step): mixed => $step->step, $steps));
        self::assertSame(['stolen' => []], $steps[0]->revealed, '9.20.1.1');
        self::assertCount(1, $steps[0]->state->seat(1)->dice(ZoneKind::Gig));
        self::assertSame(['seat' => 0, 'kind' => 'main_phase'], $steps[0]->state->request?->toArray());
    }

    public function test_in_overtime_the_seventh_gig_stolen_wins_the_game_in_the_middle_of_the_steal(): void
    {
        $sixGigs = self::powered(6);
        $zero = $sixGigs->seat(0);
        $zero = $zero->withDice(ZoneKind::Gig, array_map(
            static fn (GigDie $die): GigDie => $die->withValue(1),
            $zero->dice(ZoneKind::Fixer),
        ))->withDice(ZoneKind::Fixer, []);
        $sixGigs = $sixGigs->withSeat($zero);
        $overtime = $sixGigs->withOvertime(2, true);

        [, , $won] = self::steal($overtime, ['s1-d4']);
        [, , $notYet] = self::steal($sixGigs, ['s1-d4']);

        self::assertSame(['winner' => 0, 'cause' => GameEnd::Overtime->value], $won->state->result?->toArray(), '1.11');
        self::assertNull($won->state->request, '1.13, 1.17: nothing more is asked');
        self::assertNull($won->state->attack);
        self::assertNull(AttackTest::referee($overtime)->advance($won->state), 'the game is over');
        self::assertSame([], GameStateInvariants::violations($won->state));
        self::assertNull($notYet->state->result, 'seven Gigs outside overtime win at the Start Phase only (1.10.1)');
    }

    public function test_the_steal_of_the_attacker_is_skipped_and_the_cpu_answers_the_steal_step(): void
    {
        $main = AttackTest::named(self::powered(6), 0, 's0-m5', 'unit-3-p6-stl');
        $referee = AttackTest::referee($main);
        $open = $referee->settle(self::closed($main)->state)->state;
        $policy = CpuBehaviour::Baseline->profile();
        $choice = $policy->policyFor(($open->request ?? self::fail('no request'))->kind)->choose($referee->offer($open)
            ?? self::fail('no offer'));
        self::assertSame('steal_gig:s1-d4', $choice->actionId);

        [, , $steal] = self::steal($main, ['s1-d4']);

        self::assertSame(
            [['card' => 's0-m5', 'printed' => 'unit-3-p6-stl', 'genre' => 'steal', 'rule' => '11.5.1.7']],
            array_map(static fn ($effect): array => $effect->toArray(), $steal->skipped),
        );
    }

    /**
     * 11.5.1.6.2, 11.5.1.7 and the FAQ (A162, A26): each Gig stolen is a separate stolen Gig, so « when this Unit
     * steals a Gig » triggers once per Gig; « steals 1 or more Gigs » (Gorilla Arms) once per steal.
     */
    public function test_steals_a_gig_is_skipped_once_per_gig_and_steals_one_or_more_once(): void
    {
        $perGig = AttackTest::named(self::withD6(self::powered(12)), 0, 's0-m5', 'unit-3-p12-sag');
        $once = AttackTest::named(self::withD6(self::powered(12)), 0, 's0-m5', 'unit-3-p12-stl');

        [$open, , $twice] = self::steal($perGig, ['s1-d6', 's1-d4']);
        [, , $single] = self::steal($once, ['s1-d6', 's1-d4']);

        self::assertSame(2, $open->revealed['toChoose']);
        $effect = ['card' => 's0-m5', 'printed' => 'unit-3-p12-sag', 'genre' => 'steal', 'rule' => '11.5.1.7'];
        self::assertSame(
            [$effect, $effect],
            array_map(static fn ($effect): array => $effect->toArray(), $twice->skipped),
            'two Gigs stolen, two triggers skipped',
        );
        self::assertCount(1, $single->skipped, 'one steal of two Gigs, one trigger skipped');
    }

    /**
     * @param list<string> $dice the dice chosen, in order
     *
     * @return array{0: StepTaken, 1: list<Answer>, 2: StepTaken} `open_steal_step`, the choices, `steal`
     */
    private static function steal(GameState $main, array $dice): array
    {
        $referee = AttackTest::referee($main);
        [$open] = $referee->settle(self::closed($main)->state)->steps;
        self::assertSame(TurnStep::OpenStealStep, $open->step);
        $state = $open->state;
        $chose = [];
        foreach ($dice as $die) {
            $answer = $referee->answer($state, 0, 'steal_gig:' . $die);
            self::assertTrue($answer->isAccepted(), (string) $answer->verdict->reason);
            $chose[] = $answer;
            $state = $answer->state;
        }
        $steps = $referee->settle($state)->steps;
        self::assertCount(1, $steps);
        self::assertSame(TurnStep::Steal, $steps[0]->step);

        return [$open, $chose, $steps[0]];
    }

    /** The attack on seat 1's Gig area declared, then its React Step closed: the Steal Step, nobody asked. */
    private static function closed(GameState $main): Answer
    {
        $referee = AttackTest::referee($main);
        $declared = $referee->answer($main, 0, 'attack:s0-m5,s1-gig');
        self::assertTrue($declared->isAccepted(), (string) $declared->verdict->reason);
        $closed = $referee->answer($referee->settle($declared->state)->state, 1, 'end_react_step');
        self::assertSame('steal', $closed->state->attack?->step->value, '9.14');

        return $closed;
    }

    private static function powered(int $power): GameState
    {
        return AttackTest::named(TurnStates::main(), 0, 's0-m5', 'unit-3-p' . $power);
    }

    /** Seat 1's six dice in its Gig area: its d4 as it is, the five others out of its fixer area showing 1. */
    private static function withEveryGig(GameState $state): GameState
    {
        $one = $state->seat(1);
        $rolled = array_map(static fn (GigDie $die): GigDie => $die->withValue(1), $one->dice(ZoneKind::Fixer));

        return $state->withSeat($one->withDice(ZoneKind::Fixer, [])->withDice(ZoneKind::Gig, [
            ...$one->dice(ZoneKind::Gig),
            ...$rolled,
        ]));
    }

    /** Seat 1's d6 rolled to 5, out of its fixer area into its Gig area after its d4. */
    private static function withD6(GameState $state): GameState
    {
        $one = $state->seat(1);
        $fixer = array_values(array_filter(
            $one->dice(ZoneKind::Fixer),
            static fn (GigDie $die): bool => DieShape::D6 !== $die->shape,
        ));

        return $state->withSeat($one->withDice(ZoneKind::Fixer, $fixer)->withDice(ZoneKind::Gig, [
            ...$one->dice(ZoneKind::Gig),
            new GigDie(1, DieShape::D6, 5),
        ]));
    }
}
