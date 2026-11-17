<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game;

use App\Plugin\OnePieceCardGame\Game\Fact\ComposedFactApplier;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\Fact\FactLog;
use App\Plugin\OnePieceCardGame\Game\Fact\Payment;
use App\Plugin\OnePieceCardGame\Game\Fact\PaymentMode;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\GameStateInvariants;
use App\Tests\Plugin\OnePieceCardGame\Game\Fact\PayingStates;
use App\Tests\Plugin\OnePieceCardGame\Game\Fact\PaymentOnlyApplier;
use PHPUnit\Framework\TestCase;

/**
 * The guarantees of ADR 0224, each held by one test: a gesture of the buffer is no fact and no state, the paid
 * payment is ONE fact, giving DON!! is a fact beside the buffer, and returning to a recorded state loses the buffer.
 */
final class LiveGameTest extends TestCase
{
    private ComposedFactApplier $rules;

    protected function setUp(): void
    {
        $this->rules = new ComposedFactApplier(new PaymentOnlyApplier());
    }

    public function test_a_gesture_of_the_buffer_adds_no_fact_and_leaves_the_state_unchanged(): void
    {
        $live = new LiveGame(PayingStates::mainPhase());
        $before = PayingStates::json($live->state);
        $gestured = $this->opened($live, 3)
            ->engage('s0-d01', PaymentMode::Rest)
            ->engage('s0-d02', PaymentMode::Rest)
            ->disengage('s0-d01');

        self::assertSame(0, $gestured->log->count());
        self::assertSame($before, PayingStates::json($gestured->state));
        self::assertSame($live->state, $gestured->state);
    }

    public function test_the_serialised_state_never_contains_the_buffer(): void
    {
        $live = $this->opened(new LiveGame(PayingStates::mainPhase()), 2)->engage('s0-d03', PaymentMode::Rest);
        $served = $live->served();
        $state = json_encode($served['state'], JSON_THROW_ON_ERROR);

        self::assertSame(PayingStates::json($live->state), $state);
        self::assertSame(['s0-d03'], $served['payment']['engaged']['rest']);
        foreach (['engaged', 'due', '"for"', 'payment'] as $key) {
            self::assertStringNotContainsString($key, $state);
        }
    }

    /** One payment made, one fact written — and the buffer empty. */
    public function test_a_payment_made_writes_exactly_one_fact_and_empties_the_buffer(): void
    {
        $live = $this->opened(new LiveGame(PayingStates::mainPhase()), 2)
            ->engage('s0-d04', PaymentMode::Rest)
            ->engage('s0-d05', PaymentMode::Rest)
            ->pay($this->rules);

        self::assertSame(1, $live->log->count());
        self::assertTrue($live->buffer->isEmpty());
        self::assertSame(FactKind::PlayCard, $live->log->facts[0]->kind);
        self::assertSame(2, $live->log->facts[0]->payment->rested);
        self::assertCount(3, $live->state->seat(0)->donsIn(DonState::Rested));
    }

    /** The gestures leave no trace: the same fact recorded directly, and its replay, give the same bytes. */
    public function test_replaying_after_buffer_gestures_gives_the_state_without_them(): void
    {
        $origin = PayingStates::mainPhase();
        $card = PayingStates::handCard($origin);
        $paid = (new LiveGame($origin))
            ->openPayment(new Fact(0, FactKind::PlayCard, [$card]), 2)
            ->engage('s0-d05', PaymentMode::Rest)
            ->engage('s0-d01', PaymentMode::Rest)
            ->disengage('s0-d05')
            ->engage('s0-d03', PaymentMode::Rest)
            ->pay($this->rules);
        $direct = (new LiveGame($origin))->record(
            new Fact(0, FactKind::PlayCard, [$card], payment: new Payment(2)),
            $this->rules,
        );

        self::assertSame(PayingStates::json($direct->state), PayingStates::json($paid->state));
        self::assertSame($direct->log->toArray(), $paid->log->toArray());
        $json = json_encode($paid->log->toArray(), JSON_THROW_ON_ERROR);
        $reread = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($reread);
        $replayed = FactLog::fromArray($reread)->replay($this->rules);
        self::assertSame(PayingStates::json($paid->state), PayingStates::json($replayed));
    }

    public function test_returning_to_a_recorded_state_gives_an_empty_buffer(): void
    {
        $origin = PayingStates::mainPhase();
        $given = (new LiveGame($origin))->record($this->give($origin, 1), $this->rules);
        $engaged = $this->opened($given, 2)->engage('s0-d02', PaymentMode::Rest);
        $back = $engaged->rewind(1, $this->rules);

        self::assertFalse($engaged->buffer->isEmpty());
        self::assertTrue($back->buffer->isEmpty());
        self::assertSame(PayingStates::json($given->state), PayingStates::json($back->state));
        self::assertSame(PayingStates::json($origin), PayingStates::json($engaged->rewind(0, $this->rules)->state));
        self::assertSame(0, $engaged->rewind(0, $this->rules)->log->count());
    }

    /** Giving DON!! is an action (ADR 0224): a fact, which does not touch the payment in progress. */
    public function test_giving_don_is_a_fact_and_leaves_the_buffer_untouched(): void
    {
        $origin = PayingStates::mainPhase();
        $open = $this->opened(new LiveGame($origin), 1)->engage('s0-d05', PaymentMode::Rest);
        $after = $open->record($this->give($origin, 2), $this->rules);

        self::assertSame(1, $after->log->count());
        self::assertSame(FactKind::GiveDon, $after->log->facts[0]->kind);
        self::assertSame($open->buffer, $after->buffer);
        self::assertCount(4, $after->state->seat(0)->donsIn(DonState::Given));
        self::assertTrue((new LiveGame($origin))->record($this->give($origin, 1), $this->rules)->buffer->isEmpty());
    }

    /** The invariants of 1.1 hold with a buffer open, and an engaged DON!! is still active in the state. */
    public function test_the_invariants_hold_buffer_open_and_an_engaged_don_stays_active(): void
    {
        $live = $this->opened(new LiveGame(PayingStates::mainPhase()), 2, 1)
            ->engage('s0-d01', PaymentMode::Rest)
            ->engage('s0-d07', PaymentMode::Return);

        self::assertSame([], GameStateInvariants::violations($live->state));
        $states = [];
        foreach ($live->state->seat(0)->dons as $don) {
            $states[$don->id] = $don->state;
        }
        self::assertSame(DonState::Active, $states['s0-d01']);
        self::assertSame(DonState::Given, $states['s0-d07']);
        self::assertSame([], GameStateInvariants::violations($live->abandonPayment()->state));
    }

    public function test_abandoning_empties_the_buffer_and_writes_no_fact(): void
    {
        $live = new LiveGame(PayingStates::mainPhase());
        $abandoned = $this->opened($live, 2)->engage('s0-d01', PaymentMode::Rest)->abandonPayment();

        self::assertTrue($abandoned->buffer->isEmpty());
        self::assertSame(0, $abandoned->log->count());
        self::assertSame(PayingStates::json($live->state), PayingStates::json($abandoned->state));
    }

    private function opened(LiveGame $live, int $rest, int $return = 0): LiveGame
    {
        $for = new Fact(0, FactKind::PlayCard, [PayingStates::handCard($live->state)]);

        return $live->openPayment($for, $rest, $return);
    }

    private function give(GameState $state, int $count): Fact
    {
        return new Fact(0, FactKind::GiveDon, [PayingStates::character($state)], count: $count);
    }
}
