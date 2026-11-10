<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Scoring;

use App\Plugin\Riftbound\Game\Decision\MainPhase\HidesWhatItCannotPlayPolicy;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseActionKind;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseView;
use App\Plugin\Riftbound\Game\Decision\MainPhase\OfferedAction;
use App\Plugin\Riftbound\Game\Decision\MainPhase\OrderedMainPhasePolicy;
use App\Plugin\Riftbound\Game\Decision\Scoring\AfterStateView;
use App\Plugin\Riftbound\Game\Decision\Scoring\BestAfterStatePolicy;
use App\Plugin\Riftbound\Game\Decision\Scoring\ScoredCandidate;
use App\Plugin\Riftbound\Game\Decision\Scoring\StateReading;
use PHPUnit\Framework\TestCase;

/**
 * task-176 — la politique qui garde la réponse dont l'état score le mieux, et la Main Phase qui cache ce qu'elle ne
 * peut pas jouer.
 */
final class BestAfterStatePolicyTest extends TestCase
{
    public function test_it_keeps_the_answer_whose_state_scores_best(): void
    {
        $view = new AfterStateView(0, [
            new ScoredCandidate('rescost:decline:x', [StateReading::Hand->value => 0.0, StateReading::Might->value => 2.0]),
            new ScoredCandidate('rescost:accept:x', [StateReading::Hand->value => 1.0, StateReading::Might->value => 2.0]),
        ]);

        self::assertSame('rescost:accept:x', BestAfterStatePolicy::uniform()->choose($view));
    }

    public function test_stopping_wins_a_tie_when_it_is_offered_first(): void
    {
        $same = [StateReading::Points->value => 1.0];
        $view = new AfterStateView(1, [
            new ScoredCandidate('chain:pass_priority', $same),
            new ScoredCandidate('play:p1:a', $same),
        ]);

        self::assertSame('chain:pass_priority', BestAfterStatePolicy::uniform()->choose($view));
    }

    public function test_its_name_is_the_policy_and_the_profile(): void
    {
        self::assertSame('best_after:uniform', BestAfterStatePolicy::uniform()->name());
    }

    public function test_every_state_reading_cites_its_rule_and_weighs_one_under_uniform(): void
    {
        foreach (StateReading::cases() as $reading) {
            self::assertNotSame('', $reading->rule());
        }

        self::assertSame(array_fill(0, 8, 1.0), array_values(StateReading::uniform()));
    }

    public function test_a_view_with_nothing_to_compare_is_refused(): void
    {
        $this->expectException(\LogicException::class);

        new AfterStateView(0, []);
    }

    public function test_the_main_phase_hides_what_no_play_offers_once_the_base_would_pass(): void
    {
        $policy = new HidesWhatItCannotPlayPolicy(OrderedMainPhasePolicy::activateBeforeMove());
        $view = new MainPhaseView(0, [
            new OfferedAction('pass', MainPhaseActionKind::Pass, '305'),
            new OfferedAction('hide:p0:a:battlefield:0', MainPhaseActionKind::Hide, '422', [], 'p0:a'),
        ]);

        self::assertSame('hide:p0:a:battlefield:0', $policy->choose($view));
        self::assertSame('first_play_activate_move+hides_what_it_cannot_play', $policy->name());
    }

    public function test_a_card_it_can_play_is_played_and_never_hidden(): void
    {
        $policy = new HidesWhatItCannotPlayPolicy(OrderedMainPhasePolicy::activateBeforeMove());
        $view = new MainPhaseView(0, [
            new OfferedAction('pass', MainPhaseActionKind::Pass, '305'),
            new OfferedAction('hide:p0:a:battlefield:0', MainPhaseActionKind::Hide, '422', [], 'p0:a'),
            new OfferedAction('play:p0:a', MainPhaseActionKind::Play, '353', [], 'p0:a'),
        ]);

        self::assertSame('play:p0:a', $policy->choose($view));
    }
}
