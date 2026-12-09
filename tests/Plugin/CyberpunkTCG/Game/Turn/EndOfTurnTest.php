<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\Engine\Concession;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Fact\FactLog;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameEnd;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateInvariants;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;
use App\Plugin\CyberpunkTCG\Game\State\Phase;
use App\Plugin\CyberpunkTCG\Game\State\PhaseStep;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\SlugCharacteristics;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\TurnStates;
use PHPUnit\Framework\TestCase;

/**
 * Passing the turn and the End of Turn check (8.9, 8.16 → 8.18) — cyberpunk E8/2.10, kit B10, on the state of the
 * turn declared by hand (`TurnStates::main()`, seat 0's turn 3): each step one by one, the Lag lost by both seats, the
 * card sold turned face down, the actions once per turn available again, overtime begun at the right turn and its
 * immediate win, a concession at any point, and nothing after the end.
 */
final class EndOfTurnTest extends TestCase
{
    public function test_passing_takes_the_end_of_turn_check_step_by_step_then_the_rival_s_turn_begins(): void
    {
        $referee = self::referee();
        $sold = $referee->answer(self::main(), 0, 'sell_for_turn:s0-m4');
        $passed = $referee->answer($sold->state, 0, 'pass_turn');
        self::assertNotNull($passed->fact);
        self::assertSame([Phase::End, null, null], [$passed->state->phase, $passed->state->phaseStep,
            $passed->state->request]);

        [$steps, $states] = self::steps($referee, $passed->state, 5);

        self::assertSame(
            ['end_of_turn_effects', 'lose_lag', 'reset_turn_actions', 'begin_turn', 'check_seven_gigs'],
            $steps,
        );
        self::assertSame([PhaseStep::EndOfTurnEffects, Phase::End], [$states[0]->phaseStep, $states[0]->phase]);
        self::assertSame($passed->state->seats, $states[0]->seats, '8.16: no effect resolves at the palier B');
        self::assertSame([], self::lagging($states[1]), '11.3.2: all Units, of both fields');
        self::assertSame(['s0-m4'], self::faceUpEddies($states[1]), 'still face up until its own step');
        self::assertSame([], self::faceUpEddies($states[2]), 'ADR 0667: turned face down at the end of the turn');
        self::assertSame([[null, null], [null, null]], self::turnActions($states[2]), 'both seats (11.14.2)');
        self::assertSame([4, 1, Phase::Start, null], [$states[3]->turn, $states[3]->activeSeat, $states[3]->phase,
            $states[3]->phaseStep], '8.18: the Rival\'s turn, in its Start Phase');
        foreach ($states as $state) {
            self::assertSame([], GameStateInvariants::violations($state));
        }
        self::assertNotNull($sold->fact);
        $log = (new FactLog(self::main()))->append($sold->fact)->append($passed->fact);
        self::assertSame(
            $referee->settle($states[3])->state->toArray(),
            $log->replay($referee)->toArray(),
            'the pass replays from its fact, to the byte',
        );
    }

    public function test_the_lag_is_lost_by_the_units_of_both_seats_and_the_call_of_the_defender_is_reset(): void
    {
        $main = self::main();
        $one = $main->seat(1);
        $one = $one->withCards(ZoneKind::Field, array_map(
            static fn (CardInstance $card): CardInstance => $card->withLag(true),
            $one->cards(ZoneKind::Field),
        ))->withTurnActions(null, 's1-l1');
        $referee = self::referee();
        $passed = $referee->answer($main->withSeat($one), 0, 'pass_turn')->state;
        self::assertNotSame([], self::lagging($passed));

        [, $states] = self::steps($referee, $passed, 3);

        self::assertSame([], self::lagging($states[1]), '11.3.2: « all Units »');
        self::assertSame([[null, null], [null, null]], self::turnActions($states[2]), '« once per turn »: a new turn');
    }

    public function test_overtime_begins_at_the_end_of_the_second_turn_begun_with_both_fixer_areas_empty(): void
    {
        $referee = self::referee();
        $once = $referee->answer(self::emptyFixers(self::main()->withOvertime(1, false), 6), 0, 'pass_turn');
        [$steps] = self::steps($referee, $once->state, 4);
        self::assertSame(['end_of_turn_effects', 'lose_lag', 'reset_turn_actions', 'begin_turn'], $steps, 'one only');

        $twice = $referee->answer(self::emptyFixers(self::main()->withOvertime(2, false), 6), 0, 'pass_turn');
        [$steps, $states] = self::steps($referee, $twice->state, 5);
        self::assertSame(
            ['end_of_turn_effects', 'lose_lag', 'reset_turn_actions', 'begin_overtime', 'begin_turn'],
            $steps,
        );
        self::assertSame([true, null, ['gigs' => [6, 6]]], [$states[3]->overtime, $states[3]->result,
            self::revealed($referee, $states[2])]);
        self::assertTrue($states[4]->overtime);

        $again = $referee->answer(self::emptyFixers(self::main()->withOvertime(3, true), 6), 0, 'pass_turn');
        [$steps] = self::steps($referee, $again->state, 4);
        self::assertSame('begin_turn', $steps[3], 'overtime begins once');
    }

    public function test_seven_gigs_when_overtime_begins_win_at_once_and_nothing_follows(): void
    {
        $referee = self::referee();
        $passed = $referee->answer(self::emptyFixers(self::main()->withOvertime(2, false), 7), 0, 'pass_turn');

        [$steps, $states] = self::steps($referee, $passed->state, 4);

        self::assertSame(['end_of_turn_effects', 'lose_lag', 'reset_turn_actions', 'begin_overtime'], $steps);
        $won = $states[3];
        self::assertSame(['winner' => 0, 'cause' => 'overtime'], $won->result?->toArray(), '1.11.2, 1.13');
        self::assertSame([], GameStateInvariants::violations($won));
        self::assertNull($referee->advance($won), 'no step after the end');
        self::assertNull($referee->offer($won), 'nothing asked after the end');
        self::assertFalse($referee->answer($won, 1, 'pass_turn')->isAccepted());
    }

    public function test_a_seat_concedes_at_any_point_and_its_rival_wins(): void
    {
        $referee = self::referee();
        $main = self::main();
        $conceded = Concession::of($main, 0);

        self::assertSame(['winner' => 1, 'cause' => 'concession'], $conceded->result?->toArray(), '1.16, 1.16.1');
        self::assertNull($conceded->request);
        self::assertSame($main->seats, $conceded->seats, 'the state freezes where it stood');
        self::assertSame([], GameStateInvariants::violations($conceded));
        self::assertNull($referee->advance($conceded));
        self::assertSame(GameEnd::Concession, Concession::of(TurnStates::react(), 1)->result?->cause, 'mid-attack');

        $this->expectException(\LogicException::class);
        Concession::of($conceded, 1);
    }

    private static function referee(): Referee
    {
        return Referee::for(TurnStates::main(), null, new SlugCharacteristics());
    }

    private static function main(): GameState
    {
        return TurnStates::main();
    }

    /**
     * Both fixer areas emptied, seat 0 holding `$gigs` Gigs (its six and, past six, seat 1's taken), seat 1 the rest.
     */
    private static function emptyFixers(GameState $state, int $gigs): GameState
    {
        $dice = [];
        foreach ([0, 1] as $seat) {
            foreach ([ZoneKind::Fixer, ZoneKind::Gig] as $zone) {
                foreach ($state->seat($seat)->dice($zone) as $die) {
                    $dice[] = $die->withValue(1);
                }
            }
        }
        usort($dice, static fn (GigDie $a, GigDie $b): int => $a->owner <=> $b->owner);
        $zero = array_slice($dice, 0, $gigs);
        $one = array_slice($dice, $gigs);

        return $state
            ->withSeat($state->seat(0)->withDice(ZoneKind::Fixer, [])->withDice(ZoneKind::Gig, $zero))
            ->withSeat($state->seat(1)->withDice(ZoneKind::Fixer, [])->withDice(ZoneKind::Gig, $one));
    }

    /** @return array{0: list<string>, 1: list<GameState>} */
    private static function steps(Referee $referee, GameState $state, int $count): array
    {
        $steps = [];
        $states = [];
        for ($taken = 0; $taken < $count; ++$taken) {
            $step = $referee->advance($state) ?? self::fail('no step after ' . implode(', ', $steps));
            $steps[] = $step->step->value;
            $states[] = $state = $step->state;
        }

        return [$steps, $states];
    }

    /** @return array<string, mixed> */
    private static function revealed(Referee $referee, GameState $before): array
    {
        return $referee->advance($before)->revealed ?? [];
    }

    /** @return list<string> */
    private static function lagging(GameState $state): array
    {
        $lagging = [];
        foreach ($state->seats as $seat) {
            foreach ($seat->cards(ZoneKind::Field) as $card) {
                if ($card->lag) {
                    $lagging[] = $card->id;
                }
            }
        }

        return $lagging;
    }

    /** @return list<string> */
    private static function faceUpEddies(GameState $state): array
    {
        return array_values(array_map(
            static fn (CardInstance $card): string => $card->id,
            array_filter($state->seat(0)->cards(ZoneKind::Eddies), static fn (CardInstance $card): bool => $card->faceUp),
        ));
    }

    /** @return list<array{0: ?string, 1: ?string}> */
    private static function turnActions(GameState $state): array
    {
        return array_map(
            static fn ($seat): array => [$seat->soldThisTurn, $seat->calledThisTurn],
            $state->seats,
        );
    }
}
