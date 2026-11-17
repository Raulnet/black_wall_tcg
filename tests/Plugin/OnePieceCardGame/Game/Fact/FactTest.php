<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Fact;

use App\Plugin\OnePieceCardGame\Game\Fact\DonOrigin;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\Fact\Payment;
use PHPUnit\Framework\TestCase;

/**
 * The shape of a recorded fact (ADR 0224): a seat, a closed kind, identities, and — on a paying kind — its payment.
 */
final class FactTest extends TestCase
{
    /** The three forms the fiche asks for, to the byte. */
    public function test_the_three_paying_and_giving_forms_serialise_to_the_byte(): void
    {
        $play = new Fact(0, FactKind::PlayCard, ['s0-c12'], payment: new Payment(3));
        $activate = new Fact(0, FactKind::ActivateEffect, ['s0-c00'], 'effect-0', payment: new Payment(0, [
            DonOrigin::fromString('given:s0-c00'),
            DonOrigin::fromString('cost:active'),
        ]));
        $give = new Fact(0, FactKind::GiveDon, ['s0-c00'], count: 2);

        self::assertSame(
            '{"seat":0,"kind":"play_card","cards":["s0-c12"],"payment":{"rest":3,"return":[],"cards":[]}}',
            $this->json($play),
        );
        self::assertSame(
            '{"seat":0,"kind":"activate_effect","cards":["s0-c00"],"option":"effect-0",'
            . '"payment":{"rest":0,"return":["cost:active","given:s0-c00"],"cards":[]}}',
            $this->json($activate),
        );
        self::assertSame('{"seat":0,"kind":"give_don","cards":["s0-c00"],"count":2}', $this->json($give));
    }

    public function test_every_kind_rereads_to_the_byte(): void
    {
        $facts = [
            new Fact(1, FactKind::ChooseTurnOrder, option: 'second'),
            new Fact(0, FactKind::Mulligan, option: 'redraw', answers: 'request-7'),
            new Fact(0, FactKind::PlayCard, ['s0-c12'], payment: new Payment(2, [], ['s0-c30'])),
            new Fact(0, FactKind::DeclareAttack, ['s0-c00', 's1-c00']),
            new Fact(1, FactKind::Block),
            new Fact(1, FactKind::Counter, ['s1-c08'], payment: new Payment(1)),
            new Fact(0, FactKind::RespondToEffect, ['s1-c03', 's1-c04'], 'choice-1'),
            new Fact(1, FactKind::RespondToTrigger, ['s1-c40'], 'decline'),
            new Fact(0, FactKind::DiscardCharacter, ['s0-c20']),
            new Fact(0, FactKind::EndMainPhase),
            new Fact(1, FactKind::Concede),
        ];
        foreach ($facts as $fact) {
            $json = $this->json($fact);
            $decoded = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
            self::assertIsArray($decoded);
            self::assertSame($json, $this->json(Fact::fromArray($decoded)));
        }
    }

    /** Two equivalent DON!! −X choices are the same payment: the origins sort. */
    public function test_returned_origins_have_a_canonical_order(): void
    {
        $a = new Payment(0, [DonOrigin::fromString('given:s0-c03'), DonOrigin::fromString('cost:rested')]);
        $b = new Payment(0, [DonOrigin::fromString('cost:rested'), DonOrigin::fromString('given:s0-c03')]);

        self::assertSame($a->toArray(), $b->toArray());
        self::assertSame(['cost:rested', 'given:s0-c03'], $a->toArray()['return']);
    }

    public function test_a_fact_refuses_a_shape_its_kind_cannot_carry(): void
    {
        $broken = [
            'seat 2' => static fn (): Fact => new Fact(2, FactKind::EndMainPhase),
            'turn order without option' => static fn (): Fact => new Fact(0, FactKind::ChooseTurnOrder),
            'mulligan option out of 5.2.1.6' => static fn (): Fact => new Fact(0, FactKind::Mulligan, option: 'pass'),
            'option on an attack' => static fn (): Fact => new Fact(0, FactKind::DeclareAttack, option: 'x'),
            'give without count' => static fn (): Fact => new Fact(0, FactKind::GiveDon, ['s0-c00']),
            'give zero' => static fn (): Fact => new Fact(0, FactKind::GiveDon, ['s0-c00'], count: 0),
            'count on a play' => static fn (): Fact => new Fact(0, FactKind::PlayCard, count: 1),
            'a give that pays' => static fn (): Fact => new Fact(
                0,
                FactKind::GiveDon,
                ['s0-c00'],
                count: 1,
                payment: new Payment(1),
            ),
            'an attack that pays' => static fn (): Fact => new Fact(
                0,
                FactKind::DeclareAttack,
                payment: new Payment(1),
            ),
            'negative rest' => static fn (): Payment => new Payment(-1),
            'a DON!! deck origin' => static fn (): DonOrigin => DonOrigin::fromString('deck'),
            'an empty holder' => static fn (): DonOrigin => DonOrigin::fromString('given:'),
        ];
        foreach ($broken as $label => $build) {
            try {
                $build();
                self::fail($label . ': accepted');
            } catch (\InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_a_payload_the_fact_cannot_carry_is_refused_on_reread(): void
    {
        $play = ['seat' => 0, 'kind' => 'play_card', 'cards' => ['s0-c12'], 'payment' => [
            'rest' => 1, 'return' => [], 'cards' => [],
        ]];
        $broken = [
            'unknown kind' => ['kind' => 'exhaust_rune'] + $play,
            'unknown key' => $play + ['don' => ['s0-d01']],
            'play without payment' => array_diff_key($play, ['payment' => true]),
            'payment on an end of phase' => ['kind' => 'end_main_phase', 'cards' => []] + $play,
            'a card number, not a list' => ['cards' => 's0-c12'] + $play,
            'an extra payment key' => ['payment' => ['rest' => 1, 'return' => [], 'cards' => [], 'ids' => []]] + $play,
        ];
        foreach ($broken as $label => $data) {
            try {
                Fact::fromArray($data);
                self::fail($label . ': accepted');
            } catch (\ValueError|\InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    private function json(Fact $fact): string
    {
        return json_encode($fact->toArray(), JSON_THROW_ON_ERROR);
    }
}
