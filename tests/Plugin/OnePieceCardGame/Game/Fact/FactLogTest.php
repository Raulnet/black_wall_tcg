<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Fact;

use App\Plugin\OnePieceCardGame\Game\Fact\ComposedFactApplier;
use App\Plugin\OnePieceCardGame\Game\Fact\DonOrigin;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactApplier;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\Fact\FactLog;
use App\Plugin\OnePieceCardGame\Game\Fact\Payment;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\GameStateInvariants;
use PHPUnit\Framework\TestCase;

/**
 * A game IS its origin plus its facts: replaying them through a pure applier rebuilds the state, byte for byte.
 */
final class FactLogTest extends TestCase
{
    public function test_replaying_the_facts_rebuilds_the_state_to_the_byte(): void
    {
        $rules = new ComposedFactApplier(new PaymentOnlyApplier());
        $origin = PayingStates::mainPhase();
        $character = PayingStates::character($origin);
        $state = $origin;
        $log = new FactLog($origin);
        foreach ($this->facts($character) as $fact) {
            $state = $rules->apply($state, $fact);
            $log = $log->append($fact);
            self::assertSame([], GameStateInvariants::violations($state));
        }

        self::assertSame(PayingStates::json($state), PayingStates::json($log->replay($rules)));
        $reread = json_decode(json_encode($log->toArray(), JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($reread);
        self::assertSame(PayingStates::json($state), PayingStates::json(FactLog::fromArray($reread)->replay($rules)));
        self::assertSame(PayingStates::json($origin), PayingStates::json($log->upTo(0)->replay($rules)));
    }

    public function test_up_to_keeps_the_first_facts_and_refuses_a_length_the_game_does_not_have(): void
    {
        $log = new FactLog(PayingStates::mainPhase(), $this->facts('s0-c47'));

        self::assertSame(2, $log->upTo(2)->count());
        self::assertSame($log->facts[1], $log->upTo(2)->facts[1]);
        $this->expectException(\OutOfRangeException::class);
        $log->upTo(4);
    }

    public function test_the_composition_routes_by_kind_and_names_an_unwritten_rule(): void
    {
        $rules = new ComposedFactApplier(new PaymentOnlyApplier());

        self::assertSame([FactKind::PlayCard, FactKind::ActivateEffect, FactKind::GiveDon], $rules->kinds());
        try {
            $rules->apply(PayingStates::mainPhase(), new Fact(0, FactKind::EndMainPhase));
            self::fail('an unwritten rule applied');
        } catch (\LogicException $refusal) {
            self::assertStringContainsString('end_main_phase', $refusal->getMessage());
            self::assertStringContainsString('6.5.2.1', $refusal->getMessage());
        }
    }

    public function test_two_appliers_for_one_kind_are_refused(): void
    {
        $other = new class () implements FactApplier {
            public function kinds(): array
            {
                return [FactKind::GiveDon];
            }

            public function apply(GameState $state, Fact $fact): GameState
            {
                return $state;
            }
        };

        $this->expectException(\InvalidArgumentException::class);
        new ComposedFactApplier(new PaymentOnlyApplier(), $other);
    }

    /** @return list<Fact> */
    private function facts(string $character): array
    {
        return [
            new Fact(0, FactKind::GiveDon, [$character], count: 2),
            new Fact(0, FactKind::PlayCard, ['s0-c02'], payment: new Payment(2)),
            new Fact(0, FactKind::ActivateEffect, ['s0-c00'], 'effect-0', payment: new Payment(0, [
                DonOrigin::fromString('given:' . PayingStates::LEADER),
                DonOrigin::fromString('cost:rested'),
            ])),
        ];
    }
}
