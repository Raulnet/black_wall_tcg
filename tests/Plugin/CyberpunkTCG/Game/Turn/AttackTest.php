<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\Engine\Answer;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Engine\StepTaken;
use App\Plugin\CyberpunkTCG\Game\Fact\FactLog;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateInvariants;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Plugin\CyberpunkTCG\Game\Turn\SkippedEffect;
use App\Plugin\CyberpunkTCG\Game\Turn\TurnStep;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\SlugCharacteristics;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\TurnStates;
use PHPUnit\Framework\TestCase;

/**
 * The attack and its Fight Step — cyberpunk E8/2.9, kit B6, B7, on the Main Phase declared by hand
 * (`TurnStates::main()`): `s0-m5` a ready Unit of seat 0 wearing the Gear `s0-m10`, `s0-m6` lagging; `s1-m1` a spent
 * Unit of seat 1, `s1-m2` a ready one; seat 1's three face-down Legends. A power is set by the card key (`-p6`).
 */
final class AttackTest extends TestCase
{
    public function test_the_attacker_with_the_higher_power_wins_and_defeats_the_defender(): void
    {
        $main = self::powered(9, 0, 5);

        [$declared, $steps] = self::attackAndClose($main, 's1-m1');

        $spent = self::card($declared->state, 0, ZoneKind::Field, 's0-m5');
        self::assertSame(Readiness::Spent, $spent?->readiness, '9.3.3');
        self::assertSame(
            [TurnStep::OpenReactStep, TurnStep::Fight],
            array_map(static fn (StepTaken $step): mixed => $step->step, $steps),
        );
        $fight = $steps[1];
        self::assertSame(['attacker' => 9, 'defender' => 5], $fight->revealed['powers'], '6 + 3 against 5');
        self::assertSame(['s1-m1'], $fight->revealed['losers']);
        self::assertSame([['card' => 's1-m1', 'zone' => 'trash', 'gears' => []]], $fight->revealed['defeated']);
        $after = $fight->state;
        self::assertSame('s1-m1', $after->seat(1)->cards(ZoneKind::Trash)[0]->id, '11.6.1, on top of its trash');
        self::assertNull($after->seat(1)->cards(ZoneKind::Trash)[0]->readiness);
        self::assertNull($after->attack, '9.24');
        self::assertSame(['seat' => 0, 'kind' => 'main_phase'], $after->request?->toArray());
        self::assertSame([], GameStateInvariants::violations($after));
        self::assertSame([], GameStateInvariants::conservation($main, $after));
    }

    public function test_the_defender_with_the_higher_power_defeats_the_attacker_and_its_gear(): void
    {
        [, $steps] = self::attackAndClose(self::powered(6, 3, 12), 's1-m1');

        $fight = $steps[1];
        self::assertSame(['s0-m5'], $fight->revealed['losers']);
        self::assertSame([['card' => 's0-m5', 'zone' => 'trash', 'gears' => ['s0-m10']]], $fight->revealed['defeated']);
        $trash = $fight->state->seat(0)->cards(ZoneKind::Trash);
        self::assertSame(['s0-m5', 's0-m10'], array_map(static fn (CardInstance $card): string => $card->id, $trash));
        $gear = $trash[1];
        self::assertSame([null, null, true], [$gear->equippedTo, $gear->readiness, $gear->faceUp], '11.6.3.1');
        self::assertNotNull(self::card($fight->state, 1, ZoneKind::Field, 's1-m1'));
        self::assertSame([], GameStateInvariants::violations($fight->state));
    }

    public function test_equal_powers_make_both_lose_and_both_are_defeated(): void
    {
        [, $steps] = self::attackAndClose(self::powered(6, 3, 9), 's1-m1');

        $fight = $steps[1];
        self::assertSame(['s0-m5', 's1-m1'], $fight->revealed['losers'], '11.4.1.3');
        self::assertSame(['s0-m5', 's1-m1'], array_column($fight->revealed['defeated'], 'card'));
        self::assertNull(self::card($fight->state, 0, ZoneKind::Field, 's0-m5'));
        self::assertNull(self::card($fight->state, 1, ZoneKind::Field, 's1-m1'));
        self::assertSame([], GameStateInvariants::violations($fight->state));
    }

    public function test_two_units_of_power_zero_both_lose_and_neither_is_defeated(): void
    {
        $main = self::powered(0, 0, 0);

        [, $steps] = self::attackAndClose($main, 's1-m1');

        $fight = $steps[1];
        self::assertSame(['attacker' => 0, 'defender' => 0], $fight->revealed['powers']);
        self::assertSame(['s0-m5', 's1-m1'], $fight->revealed['losers'], '11.4.1.3');
        self::assertSame([], $fight->revealed['defeated'], '11.4.2.3.2: power 0 defeats nobody');
        self::assertNotNull(self::card($fight->state, 0, ZoneKind::Field, 's0-m5'));
        self::assertNotNull(self::card($fight->state, 1, ZoneKind::Field, 's1-m1'));

        [, $zero] = self::attackAndClose(self::powered(5, 0, 0), 's1-m1');
        self::assertSame(['s1-m1'], array_column($zero[1]->revealed['defeated'], 'card'), 'a power 0 is defeated');
    }

    public function test_a_legend_of_the_field_defeated_is_removed_from_the_game_and_its_gear_stays_in_the_trash(): void
    {
        $main = self::powered(9, 0, 5);
        $one = $main->seat(1);
        $field = $one->cards(ZoneKind::Field);
        $field[0] = new CardInstance('s1-m1', 'legend-3-p4', 1, true, Readiness::Spent);
        $field[] = (new CardInstance('s1-m9', 'gear-1-p1', 1, true))->withEquippedTo('s1-m1');
        $main = $main->withSeat($one->withCards(ZoneKind::Field, $field));

        [, $steps] = self::attackAndClose($main, 's1-m1');

        $after = $steps[1]->state;
        $removed = [['card' => 's1-m1', 'zone' => 'removed', 'gears' => ['s1-m9']]];
        self::assertSame($removed, $steps[1]->revealed['defeated']);
        self::assertSame(['s1-m1'], self::ids($after, 1, ZoneKind::Removed), '4.4.1');
        self::assertSame(['s1-m9'], self::ids($after, 1, ZoneKind::Trash), '4.12.2, FAQ A225');
        self::assertSame([], GameStateInvariants::violations($after));
    }

    public function test_the_effects_an_attack_reaches_are_skipped_and_named(): void
    {
        $main = self::named(self::named(self::named(
            TurnStates::main(),
            0,
            's0-m5',
            'unit-3-p6-atk-won',
        ), 0, 's0-m10', 'gear-2-p3-atk'), 1, 's1-m1', 'unit-3-p5-dft-lost');

        [$declared, $steps] = self::attackAndClose($main, 's1-m1');

        self::assertSame([
            ['card' => 's0-m5', 'printed' => 'unit-3-p6-atk-won', 'genre' => 'attack', 'rule' => '11.25.2'],
            ['card' => 's0-m10', 'printed' => 'gear-2-p3-atk', 'genre' => 'attack', 'rule' => '11.25.2'],
        ], self::skipped($declared->skipped), 'the {ATTACK} of the attacker and of its Gear (11.9.4)');
        self::assertSame([
            ['card' => 's0-m5', 'printed' => 'unit-3-p6-atk-won', 'genre' => 'fight', 'rule' => '11.4.2.2.1'],
            ['card' => 's1-m1', 'printed' => 'unit-3-p5-dft-lost', 'genre' => 'fight', 'rule' => '11.4.2.2.1'],
            ['card' => 's1-m1', 'printed' => 'unit-3-p5-dft-lost', 'genre' => 'defeated', 'rule' => '11.23.2'],
        ], self::skipped($steps[1]->skipped));
    }

    public function test_a_lagging_unit_and_a_ready_target_are_refused_and_change_nothing(): void
    {
        $main = self::powered(9, 0, 5);
        $referee = self::referee($main);

        $lagging = $referee->answer($main, 0, 'attack:s0-m6,s1-gig');
        $ready = $referee->answer($main, 0, 'attack:s0-m5,s1-m2');

        self::assertSame([false, '9.3.1.1'], [$lagging->isAccepted(), $lagging->verdict->rule]);
        self::assertSame([false, '9.3.2.1'], [$ready->isAccepted(), $ready->verdict->rule]);
        self::assertSame($main, $lagging->state);
        self::assertSame($main, $ready->state);
    }

    public function test_the_defending_player_calls_a_legend_in_the_react_step_once(): void
    {
        $main = self::powered(9, 0, 5);
        $referee = self::referee($main);
        $declared = $referee->answer($main, 0, 'attack:s0-m5,s1-m1');
        $react = $referee->settle($declared->state)->state;
        self::assertSame(['seat' => 1, 'kind' => 'react'], $react->request?->toArray(), '9.7.1');
        self::assertTrue($referee->plays($react), 'a CPU defender is asked: every answer of the React Step is played');

        $called = $referee->answer($react, 1, 'react_call_legend:s1-l1');

        self::assertTrue($called->isAccepted());
        self::assertSame(['s1-l1'], $called->paid, 'the Legend pays its own call (ADR 0695)');
        $legend = self::card($called->state, 1, ZoneKind::Legends, 's1-l1');
        self::assertSame([true, Readiness::Spent], [$legend?->faceUp, $legend?->readiness], '11.14.1.3');
        self::assertSame('s1-l1', $called->state->seat(1)->calledThisTurn, '11.14.2');
        self::assertSame(['seat' => 1, 'kind' => 'react'], $called->state->request?->toArray(), '9.7: more reactions');
        self::assertSame('11.14.2', $referee->answer($called->state, 1, 'react_call_legend:s1-l2')->verdict->rule);
        self::assertSame([], GameStateInvariants::violations($called->state));

        $closed = $referee->answer($called->state, 1, 'end_react_step');
        $over = $referee->settle($closed->state)->state;
        self::assertSame(['seat' => 0, 'kind' => 'main_phase'], $over->request?->toArray());
        self::assertSame(
            $over->toArray(),
            self::log($main, $declared, $called, $closed)->replay($referee)->toArray(),
            'the attack replays from its facts, to the byte',
        );
    }

    public static function log(GameState $origin, Answer ...$answers): FactLog
    {
        $log = new FactLog($origin);
        foreach ($answers as $answer) {
            $log = $log->append($answer->fact ?? self::fail('a refused answer leaves no fact'));
        }

        return $log;
    }

    /** @return array{0: Answer, 1: list<StepTaken>} the declaration, then every step until the Main Phase again */
    private static function attackAndClose(GameState $main, string $target): array
    {
        $referee = self::referee($main);
        $declared = $referee->answer($main, 0, 'attack:s0-m5,' . $target);
        self::assertTrue($declared->isAccepted(), (string) $declared->verdict->reason);
        self::assertNull($declared->state->request, '8.9: the turn player is taking an action');
        $open = $referee->settle($declared->state);
        $closed = $referee->answer($open->state, 1, 'end_react_step');
        self::assertTrue($closed->isAccepted());
        self::assertSame('fight', $closed->state->attack?->step->value, '9.14');

        return [$declared, [...$open->steps, ...$referee->settle($closed->state)->steps]];
    }

    /** `s0-m5` of power `$attacker`, its Gear `s0-m10` of power `$gear`, `s1-m1` of power `$defender`. */
    private static function powered(int $attacker, int $gear, int $defender): GameState
    {
        $state = self::named(TurnStates::main(), 0, 's0-m5', 'unit-3-p' . $attacker);
        $state = self::named($state, 0, 's0-m10', 'gear-2-p' . $gear);

        return self::named($state, 1, 's1-m1', 'unit-3-p' . $defender);
    }

    /** The card `$id` of `$seat`'s field given the card key `$card`, everything else kept. */
    public static function named(GameState $state, int $seat, string $id, string $card): GameState
    {
        $holder = $state->seat($seat);

        return $state->withSeat($holder->withCards(ZoneKind::Field, array_map(
            static fn (CardInstance $one): CardInstance => $one->id === $id
                ? new CardInstance($id, $card, $one->owner, $one->faceUp, $one->readiness, $one->lag, $one->equippedTo)
                : $one,
            $holder->cards(ZoneKind::Field),
        )));
    }

    public static function referee(GameState $state): Referee
    {
        return Referee::for($state, null, new SlugCharacteristics());
    }

    private static function card(GameState $state, int $seat, ZoneKind $zone, string $id): ?CardInstance
    {
        foreach ($state->seat($seat)->cards($zone) as $card) {
            if ($card->id === $id) {
                return $card;
            }
        }

        return null;
    }

    /** @return list<string> */
    private static function ids(GameState $state, int $seat, ZoneKind $zone): array
    {
        return array_map(static fn (CardInstance $card): string => $card->id, $state->seat($seat)->cards($zone));
    }

    /**
     * @param list<SkippedEffect> $skipped
     *
     * @return list<array{card: string, printed: string, genre: string, rule: string}>
     */
    private static function skipped(array $skipped): array
    {
        return array_map(static fn (SkippedEffect $effect): array => $effect->toArray(), $skipped);
    }
}
