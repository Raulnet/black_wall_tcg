<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game;

use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\Fact\Payment;
use App\Plugin\OnePieceCardGame\Game\Fact\PaymentMode;
use App\Plugin\OnePieceCardGame\Game\PaymentBuffer;
use App\Plugin\OnePieceCardGame\Game\PaymentRefused;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Tests\Plugin\OnePieceCardGame\Game\Fact\PayingStates;
use PHPUnit\Framework\TestCase;

/**
 * The payment in progress (ADR 0224): its gestures checked against the recorded state, a refusal with its reason,
 * and the one fact it settles into.
 */
final class PaymentBufferTest extends TestCase
{
    public function test_engaging_and_disengaging_then_settling_gives_the_fact_with_its_number(): void
    {
        $state = PayingStates::mainPhase();
        $buffer = $this->open($state, 2)
            ->engage($state, 's0-d03', PaymentMode::Rest)
            ->engage($state, 's0-d01', PaymentMode::Rest)
            ->disengage('s0-d03')
            ->engage($state, 's0-d05', PaymentMode::Rest);

        self::assertSame(['s0-d01', 's0-d05'], $buffer->resting);
        $fact = $buffer->settle($state);
        self::assertSame(FactKind::PlayCard, $fact->kind);
        self::assertSame(['rest' => 2, 'return' => [], 'cards' => []], $fact->payment->toArray());
    }

    /** DON!! −X: the fact says where each one came from; a rested one and a given one may be returned (8.3.1.6). */
    public function test_a_don_minus_x_payment_records_the_origin_of_each_don(): void
    {
        $state = PayingStates::mainPhase();
        $for = new Fact(0, FactKind::ActivateEffect, [PayingStates::LEADER], 'effect-0', payment: new Payment(
            cards: ['s0-c03'],
        ));
        $fact = (new PaymentBuffer())->open($for, 1, 2)
            ->engage($state, 's0-d08', PaymentMode::Return)
            ->engage($state, 's0-d06', PaymentMode::Return)
            ->engage($state, 's0-d02', PaymentMode::Rest)
            ->settle($state);

        self::assertSame([
            'rest' => 1,
            'return' => ['cost:rested', 'given:' . PayingStates::character($state)],
            'cards' => ['s0-c03'],
        ], $fact->payment->toArray());
    }

    public function test_a_gesture_the_state_does_not_allow_is_refused_with_its_reason(): void
    {
        $state = PayingStates::mainPhase();
        $open = $this->open($state, 1, 1);
        $refused = [
            'no payment in progress' => [
                static fn () => (new PaymentBuffer())->engage($state, 's0-d01', PaymentMode::Rest), null,
            ],
            'the opponent\'s DON!!' => [static fn () => $open->engage($state, 's1-d01', PaymentMode::Rest), '8.3.1.5'],
            'a rested DON!! to rest' => [static fn () => $open->engage($state, 's0-d06', PaymentMode::Rest), '8.3.1.5'],
            'a given DON!! to rest' => [static fn () => $open->engage($state, 's0-d07', PaymentMode::Rest), '8.3.1.5'],
            'a DON!! deck DON!! to return' => [
                static fn () => $open->engage($state, 's0-d09', PaymentMode::Return), '8.3.1.6',
            ],
            'the same DON!! twice' => [
                static fn () => $open->engage($state, 's0-d01', PaymentMode::Rest)
                    ->engage($state, 's0-d01', PaymentMode::Return),
                '8.3.1.6',
            ],
            'more than due' => [
                static fn () => $open->engage($state, 's0-d01', PaymentMode::Rest)
                    ->engage($state, 's0-d02', PaymentMode::Rest),
                '8.3.1.5',
            ],
            'nothing due to return' => [
                static fn () => self::openOn($state, 1)->engage($state, 's0-d06', PaymentMode::Return), '8.3.1.6',
            ],
            'settling short' => [
                static fn () => $open->engage($state, 's0-d01', PaymentMode::Rest)->settle($state), '8.3.1.3',
            ],
            'disengaging what is not engaged' => [static fn () => $open->disengage('s0-d01'), null],
            'a second payment' => [static fn () => $open->open($open->for ?? self::fail(), 1), null],
        ];
        foreach ($refused as $label => [$gesture, $rule]) {
            try {
                $gesture();
                self::fail($label . ': accepted');
            } catch (PaymentRefused $refusal) {
                self::assertSame($rule, $refusal->rule, $label);
                self::assertNotSame('', $refusal->reason, $label);
            }
        }
    }

    /** A DON!! that left the cost area after it was engaged is checked again when the payment is made. */
    public function test_settling_checks_the_engaged_don_again_against_the_state(): void
    {
        $state = PayingStates::mainPhase();
        $buffer = $this->open($state, 1)->engage($state, 's0-d01', PaymentMode::Rest);
        $seat = $state->seat(0);
        $dons = $seat->dons;
        $dons[0] = $dons[0]->givenTo(PayingStates::LEADER);

        $this->expectException(PaymentRefused::class);
        $buffer->settle($state->withSeat($seat->withDons($dons)));
    }

    public function test_the_buffer_opens_only_for_a_paying_fact_not_yet_paid_in_don(): void
    {
        foreach ([
            new Fact(0, FactKind::GiveDon, [PayingStates::LEADER], count: 1),
            new Fact(0, FactKind::PlayCard, ['s0-c02'], payment: new Payment(1)),
        ] as $for) {
            try {
                (new PaymentBuffer())->open($for, 1);
                self::fail($for->kind->value . ': opened');
            } catch (\InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    /** The form both seats are served: what it is for, what is due, what is engaged — by identity. */
    public function test_the_served_form_is_its_own_and_an_empty_buffer_says_so(): void
    {
        $state = PayingStates::mainPhase();
        $card = PayingStates::handCard($state);

        self::assertSame(
            ['for' => null, 'due' => ['rest' => 0, 'return' => 0, 'cards' => 0],
                'engaged' => ['rest' => [], 'return' => []]],
            (new PaymentBuffer())->toArray(),
        );
        self::assertSame([
            'for' => [
                'seat' => 0,
                'kind' => 'play_card',
                'cards' => [$card],
                'payment' => ['rest' => 0, 'return' => [], 'cards' => []],
            ],
            'due' => ['rest' => 3, 'return' => 0, 'cards' => 0],
            'engaged' => ['rest' => ['s0-d04'], 'return' => []],
        ], $this->open($state, 3)->engage($state, 's0-d04', PaymentMode::Rest)->toArray());
    }

    private function open(GameState $state, int $rest, int $return = 0): PaymentBuffer
    {
        return self::openOn($state, $rest, $return);
    }

    private static function openOn(GameState $state, int $rest, int $return = 0): PaymentBuffer
    {
        return (new PaymentBuffer())->open(
            new Fact(0, FactKind::PlayCard, [PayingStates::handCard($state)]),
            $rest,
            $return,
        );
    }
}
