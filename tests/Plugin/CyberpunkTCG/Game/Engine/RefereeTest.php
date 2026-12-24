<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Engine;

use App\Plugin\CyberpunkTCG\Game\Chance\DrawList;
use App\Plugin\CyberpunkTCG\Game\Chance\PositionOrder;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Engine\StepTaken;
use App\Plugin\CyberpunkTCG\Game\Fact\Fact;
use App\Plugin\CyberpunkTCG\Game\Fact\FactLog;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\Setup\SetupStep;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateInvariants;
use App\Plugin\CyberpunkTCG\Game\State\Phase;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Plugin\CyberpunkTCG\Game\Turn\TurnStep;
use App\Tests\Plugin\CyberpunkTCG\Game\Card\Corpus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The pre-game setup through the loop of the engine — cyberpunk E8/2.3: from the origin (2.2) to the beginning of the
 * first player's first turn, every position reached by a declared source or a seed, never by searching one.
 */
final class RefereeTest extends TestCase
{
    public function test_a_declared_setup_reaches_the_first_turn_of_the_player_going_first(): void
    {
        $origin = Setups::origin('gig_control_ggy.txt', 'hanako_control_bbg.txt', null);
        $declared = new DrawList([14, 9, self::reversed($origin, 0), self::reversed($origin, 1),
            new PositionOrder([2, 0, 1]), new PositionOrder([2, 0, 1])]);
        $played = Setups::play(Referee::for($origin, $declared), $origin, ['go_second', 'keep_hand', 'keep_hand']);
        $state = $played['state'];

        self::assertSame(['first_or_second@0', 'mulligan@1', 'mulligan@0'], $played['asked']);
        self::assertSame(['roll_for_chooser', 'shuffle_and_draw', 'spend_legends', 'begin_first_turn'], array_map(
            static fn (StepTaken $step): string => $step->step->value,
            $played['steps'],
        ));
        self::assertSame(['rolls' => [14, 9], 'chooser' => 0], $played['steps'][0]->revealed);
        self::assertSame([[0, 1], [2, 3, 4, 5], [], []], array_map(
            static fn (StepTaken $step): array => $step->draws,
            $played['steps'],
        ));
        self::assertSame([1, 1, 1, Phase::Start, null, 6], [
            $state->turn, $state->firstPlayer, $state->activeSeat, $state->phase, $state->request, $state->randomDraws,
        ]);
        self::assertSame(['s1-l3:spent', 's1-l1:spent', 's1-l2:ready'], self::legends($state, 1));
        self::assertSame(['s0-l3:ready', 's0-l1:ready', 's0-l2:ready'], self::legends($state, 0));
        $last = count($origin->seat(0)->cards(ZoneKind::Deck));
        $expected = array_map(static fn (int $n): string => sprintf('s0-m%02d', $n), range($last, $last - 5));
        self::assertSame($expected, self::ids($state->seat(0)->cards(ZoneKind::Hand)));
        self::assertSame(sprintf('s0-m%02d', $last - 6), $state->seat(0)->cards(ZoneKind::Deck)[0]->id);
    }

    public function test_a_tie_of_the_two_d20_is_thrown_again(): void
    {
        $origin = Setups::origin('yyr.txt', 'ola_rrg.txt', null);
        $declared = new DrawList([11, 11, 3, 17, self::reversed($origin, 0), self::reversed($origin, 1),
            new PositionOrder([0, 1, 2]), new PositionOrder([0, 1, 2])]);
        $referee = Referee::for($origin, $declared);

        $tie = $referee->advance($origin);
        self::assertNotNull($tie);
        self::assertSame([SetupStep::RollForChooser, null, ['rolls' => [11, 11], 'chooser' => null], [0, 1]], [
            $tie->step, $tie->seat, $tie->revealed, $tie->draws,
        ]);
        self::assertNull($tie->state->request);
        $again = $referee->advance($tie->state);
        self::assertNotNull($again);
        self::assertSame([SetupStep::RollForChooser, 1, ['rolls' => [3, 17], 'chooser' => 1], [2, 3]], [
            $again->step, $again->seat, $again->revealed, $again->draws,
        ]);
        self::assertSame(['seat' => 1, 'kind' => 'first_or_second'], $again->state->request?->toArray());
        self::assertNull($referee->advance($again->state), 'a request open: nothing is imposed');
        $played = Setups::play($referee, $origin, ['go_first', 'keep_hand', 'keep_hand']);
        self::assertSame(1, $played['state']->activeSeat);
    }

    public function test_a_mulligan_returns_the_whole_hand_reshuffles_and_draws_six(): void
    {
        $origin = Setups::origin('relic_smasher_yyy.txt', 'ola_rry.txt', null);
        $size = count($origin->seat(0)->cards(ZoneKind::Deck));
        $other = count($origin->seat(1)->cards(ZoneKind::Deck));
        $declared = new DrawList([20, 1, self::identity($size), self::identity($other), new PositionOrder([0, 1, 2]),
            new PositionOrder([0, 1, 2]), new PositionOrder(array_reverse(range(0, $size - 1)))]);
        $referee = Referee::for($origin, $declared);
        $played = Setups::play($referee, $origin, ['go_first', 'use_mulligan', 'keep_hand']);

        $answered = array_values(array_filter(
            $played['states'],
            static fn (GameState $state): bool => null === $state->request && null !== $state->firstPlayer
                && [] === $state->seat(0)->cards(ZoneKind::Hand) && [] !== $state->seat(1)->cards(ZoneKind::Hand),
        ));
        self::assertCount(1, $answered, 'the hand went back to the deck once');
        $back = $answered[0]->seat(0)->cards(ZoneKind::Deck);
        $hand = ['s0-m01', 's0-m02', 's0-m03', 's0-m04', 's0-m05', 's0-m06'];
        self::assertSame($hand, self::ids(array_slice($back, 0, 6)));
        self::assertCount($size, $back);

        $redraw = $played['steps'][2];
        self::assertSame([SetupStep::MulliganRedraw, 0, [6]], [$redraw->step, $redraw->seat, $redraw->draws]);
        self::assertSame(['seat' => 1, 'kind' => 'mulligan'], $redraw->state->request?->toArray());
        $expected = array_map(static fn (int $n): string => sprintf('s0-m%02d', $n), range($size, $size - 5));
        self::assertSame($expected, self::ids($played['state']->seat(0)->cards(ZoneKind::Hand)));
        self::assertSame(7, $played['state']->randomDraws);
        self::assertSame(['first_or_second@0', 'mulligan@0', 'mulligan@1'], $played['asked']);
    }

    /** @return iterable<string, array{string, string, string, int}> */
    public static function answers(): iterable
    {
        foreach (['go_first', 'go_second'] as $order) {
            foreach (['keep_hand', 'use_mulligan'] as $first) {
                foreach (['keep_hand', 'use_mulligan'] as $second) {
                    $mulligans = (int) ('use_mulligan' === $first) + (int) ('use_mulligan' === $second);
                    yield sprintf('%s, %s then %s', $order, $first, $second) => [$order, $first, $second, $mulligans];
                }
            }
        }
    }

    #[DataProvider('answers')]
    public function test_each_order_and_each_mulligan_reach_the_first_turn_holding_every_invariant(
        string $order,
        string $first,
        string $second,
        int $mulligans,
    ): void {
        $origin = Setups::origin('gig_control_ggy.txt', 'ideal_blue_mono_bbb.txt', 2026);
        $played = Setups::play(Referee::for($origin), $origin, [$order, $first, $second]);
        $state = $played['state'];

        foreach ($played['states'] as $index => $each) {
            self::assertSame([], GameStateInvariants::violations($each), 'state ' . $index);
            self::assertSame([], GameStateInvariants::conservation($origin, $each), 'state ' . $index);
        }
        $chooser = $played['steps'][count($played['steps']) - 1 - 3 - $mulligans]->seat ?? -1;
        $goingFirst = 'go_first' === $order ? $chooser : 1 - $chooser;
        self::assertSame([1, $goingFirst, $goingFirst, Phase::Start, null], [
            $state->turn, $state->firstPlayer, $state->activeSeat, $state->phase, $state->request,
        ]);
        $throws = count(array_filter(
            $played['steps'],
            static fn (StepTaken $step): bool => SetupStep::RollForChooser === $step->step,
        ));
        self::assertSame(2 * $throws + 4 + $mulligans, $state->randomDraws);
        $mulligans = ['mulligan@' . $goingFirst, 'mulligan@' . (1 - $goingFirst)];
        self::assertSame($mulligans, array_slice($played['asked'], 1));
        self::assertSame(3, $played['log']->count());
        foreach ($state->seats as $seat) {
            self::assertCount(6, $seat->cards(ZoneKind::Hand));
        }
        self::assertSame(
            [Readiness::Spent, Readiness::Spent, Readiness::Ready],
            array_map(
                static fn (CardInstance $legend): ?Readiness => $legend->readiness,
                $state->seat($goingFirst)->cards(ZoneKind::Legends),
            ),
        );
    }

    public function test_the_same_seed_and_answers_give_the_same_state_and_the_facts_replay_it_to_the_byte(): void
    {
        $answers = ['go_second', 'use_mulligan', 'use_mulligan'];
        $origin = Setups::origin('hanako_control_bbg.txt', 'yyr_river.txt', 77);
        $one = Setups::play(Referee::for($origin), $origin, $answers);
        $again = Setups::origin('hanako_control_bbg.txt', 'yyr_river.txt', 77);
        $two = Setups::play(Referee::for($again), $again, $answers);

        self::assertSame(Setups::json($one['state']), Setups::json($two['state']));
        $log = FactLog::fromArray(json_decode((string) json_encode($one['log']->toArray()), true));
        $settled = Referee::for($origin)->settle($one['state'])->state;
        self::assertSame(Setups::json($settled), Setups::json($log->replay(Referee::for($log->origin))));
        self::assertSame(Setups::json($origin), Setups::json((new FactLog($origin))->replay(Referee::for($origin))));
        $other = Setups::origin('hanako_control_bbg.txt', 'yyr_river.txt', 78);
        $three = Setups::play(Referee::for($other), $other, $answers);
        self::assertNotSame(Setups::json($one['state']), Setups::json($three['state']));
    }

    public function test_an_answer_outside_the_offer_is_refused_with_its_rule_and_the_state_unchanged(): void
    {
        $origin = Setups::origin('gig_control_ggy.txt', 'yyr.txt', null);
        $declared = new DrawList([5, 18, self::reversed($origin, 0), self::reversed($origin, 1),
            new PositionOrder([0, 1, 2]), new PositionOrder([0, 1, 2])]);
        $referee = Referee::for($origin, $declared);

        $early = $referee->answer($origin, 0, 'go_first');
        self::assertSame([false, '7.4', null], [$early->isAccepted(), $early->verdict->rule, $early->fact]);
        self::assertSame($origin, $early->state);

        $asked = $referee->settle($origin)->state;
        foreach ([[0, 'go_first'], [1, 'keep_hand'], [1, 'go_third']] as [$seat, $id]) {
            $refused = $referee->answer($asked, $seat, $id);
            self::assertSame([false, '7.5.2'], [$refused->isAccepted(), $refused->verdict->rule], $id);
            self::assertSame(Setups::json($asked), Setups::json($refused->state));
        }
        $ended = Setups::play($referee, $origin, ['go_first', 'keep_hand', 'keep_hand'])['state'];
        self::assertSame('8.1', $referee->answer($ended, 1, 'keep_hand')->verdict->rule);
        $next = $referee->advance($ended)?->step;
        self::assertSame(TurnStep::CheckSevenGigs, $next, 'the Start Phase follows (E8/2.6)');

        $this->expectException(\LogicException::class);
        $referee->apply($origin, new Fact(0, RequestKind::FirstOrSecond, new LegalAction(ActionKind::GoFirst)));
    }

    public function test_every_ordered_pair_of_the_eight_lists_reaches_the_first_turn(): void
    {
        $corpus = Corpus::tracked();
        $lists = Corpus::lists();
        self::assertCount(9, $lists);
        $combos = iterator_to_array(self::answers(), false);
        $reached = 0;
        foreach ($lists as $i => $first) {
            foreach ($lists as $j => $second) {
                $origin = Setups::origin($first, $second, 8 * $i + $j, $corpus);
                $answers = array_slice($combos[(8 * $i + $j) % 8], 0, 3);
                $played = Setups::play(Referee::for($origin), $origin, $answers);
                self::assertSame([], GameStateInvariants::violations($played['state']), $first . ' / ' . $second);
                self::assertSame([], GameStateInvariants::conservation($origin, $played['state']));
                self::assertSame([1, null], [$played['state']->turn, $played['state']->request]);
                ++$reached;
            }
        }
        self::assertSame(81, $reached);
    }

    private static function reversed(GameState $origin, int $seat): PositionOrder
    {
        return new PositionOrder(array_reverse(range(0, count($origin->seat($seat)->cards(ZoneKind::Deck)) - 1)));
    }

    private static function identity(int $size): PositionOrder
    {
        return new PositionOrder(range(0, $size - 1));
    }

    /** @return list<string> */
    private static function legends(GameState $state, int $seat): array
    {
        return array_map(
            static fn (CardInstance $card): string => $card->id . ':' . $card->readiness?->value,
            $state->seat($seat)->cards(ZoneKind::Legends),
        );
    }

    /**
     * @param list<CardInstance> $cards
     *
     * @return list<string>
     */
    private static function ids(array $cards): array
    {
        return array_map(static fn (CardInstance $card): string => $card->id, $cards);
    }
}
