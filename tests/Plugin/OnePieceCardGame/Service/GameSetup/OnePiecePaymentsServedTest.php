<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\Fact\Payment;
use App\Plugin\OnePieceCardGame\Game\PaymentBuffer;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePiecePayments;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/4.30 — which buffers the routes serve (`OnePiecePayments::served()`, ADR 0427): a card played and an
 * Event `[Contre]`, by resting DON!! only; a `[Contre]` whose own cost returns DON!! (`OP07-076`, `DON!! −1`) or
 * chooses cards (`OP06-115`, « trash 1 card from your hand ») stays refused `payment_not_served` (fiche 4.24).
 */
final class OnePiecePaymentsServedTest extends TestCase
{
    private const string EVENT = 's0-c44';

    public function test_the_cost_of_an_event_counter_in_dons_to_rest_is_served_opened_or_re_read(): void
    {
        $counter = new Fact(0, FactKind::Counter, [self::EVENT]);

        self::assertTrue(OnePiecePayments::served(new PaymentBuffer($counter, 1, about: [self::EVENT])));
        self::assertTrue(OnePiecePayments::served(new PaymentBuffer($counter, 2)), 'a line re-read has no `about`');
    }

    public function test_a_counter_whose_own_cost_returns_dons_or_chooses_cards_is_not_served(): void
    {
        $counter = new Fact(0, FactKind::Counter, [self::EVENT]);
        $chosen = $counter->withPayment(new Payment(0, [], ['s0-c12']));

        self::assertFalse(OnePiecePayments::served(new PaymentBuffer($counter, 1, 1, about: [self::EVENT])));
        self::assertFalse(OnePiecePayments::served(new PaymentBuffer($counter, 1, cardsDue: 1, about: [self::EVENT])));
        self::assertFalse(OnePiecePayments::served(new PaymentBuffer($chosen, 1, about: [self::EVENT])));
        self::assertFalse(OnePiecePayments::served(new PaymentBuffer($counter, 1, about: ['s0-c12'])));
    }

    public function test_a_card_played_is_served_and_an_activation_is_not(): void
    {
        $played = new Fact(0, FactKind::PlayCard, ['s0-c12']);
        $activated = new Fact(0, FactKind::ActivateEffect, ['s0-c12']);

        self::assertTrue(OnePiecePayments::served(new PaymentBuffer($played, 3)));
        self::assertFalse(OnePiecePayments::served(new PaymentBuffer($activated, 1)));
        self::assertFalse(OnePiecePayments::served(new PaymentBuffer()));
    }
}
