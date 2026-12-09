<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\State;

use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\Attack;
use App\Plugin\CyberpunkTCG\Game\State\AttackStep;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\DieIdentity;
use App\Plugin\CyberpunkTCG\Game\State\DieShape;
use App\Plugin\CyberpunkTCG\Game\State\GameEnd;
use App\Plugin\CyberpunkTCG\Game\State\GameResult;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateInvariants;
use App\Plugin\CyberpunkTCG\Game\State\Phase;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Cyberpunk E8/1.4 — each key contract 1.1 adds has its invariant, reported with its rule by
 * `GameStateInvariants::violations()` (through `TurnInvariants`). Pure: no kernel, no database.
 */
final class TurnInvariantsTest extends TestCase
{
    /** @return iterable<string, array{GameState}> */
    public static function holding(): iterable
    {
        yield 'a turn under way: lag, Gear, sale, call, steal' => [States::turning()];
        yield 'a game won in overtime' => [States::over()];
        yield 'the end of turn check, the sold card turned face down, the sale still counted' => [
            self::eddie(States::turning()->withAttack(null)->withTurn(3, 0, Phase::End), 's0-m4', false),
        ];
        yield 'an attack on a Unit, in its React Step' => [
            States::turning()->withAttack(new Attack('s0-m5', 's1-m1', AttackStep::React)),
        ];
        yield 'a tie on two empty decks' => [States::midGame()->withResult(new GameResult(null, GameEnd::EmptyDeck))];
    }

    #[DataProvider('holding')]
    public function test_a_state_of_the_turn_holds(GameState $state): void
    {
        self::assertSame([], GameStateInvariants::violations($state));
    }

    /** @return iterable<string, array{GameState, string}> */
    public static function broken(): iterable
    {
        $turning = States::turning();
        yield 'a card lagging in the Eddies area' => [self::card($turning, ZoneKind::Eddies, 0, static fn (
            CardInstance $c,
        ): CardInstance => $c->withLag(true)), '(5.6.4, 11.3.1)'];
        yield 'a card lagging before the first turn' => [self::field(States::placed(), static fn (
            CardInstance $c,
        ): CardInstance => $c->withFaceUp(true)->withReadiness(Readiness::Ready)->withLag(true)), '(5.6.4, 11.3.1)'];
        yield 'a Gear equipped in the hand' => [self::card($turning, ZoneKind::Hand, 0, static fn (
            CardInstance $c,
        ): CardInstance => $c->withEquippedTo('s0-m5')), '(4.10.2, 4.12.1)'];
        yield 'a Gear equipped to a card of another area' => [self::card($turning, ZoneKind::Field, 3, static fn (
            CardInstance $c,
        ): CardInstance => $c->withEquippedTo('s0-l3')), '(11.9.1.3)'];
        yield 'a Gear equipped to itself' => [self::card($turning, ZoneKind::Field, 3, static fn (
            CardInstance $c,
        ): CardInstance => $c->withEquippedTo('s0-m3')), '(11.9.1)'];
        yield 'a Gear equipped to a face-down Legend' => [self::legendGear($turning), '(4.10.1)'];
        yield 'a Gear equipped and spent' => [self::card($turning, ZoneKind::Field, 3, static fn (
            CardInstance $c,
        ): CardInstance => $c->withReadiness(Readiness::Spent)), '(11.9.1)'];
        yield 'a Gear equipped and lagging' => [self::card($turning, ZoneKind::Field, 3, static fn (
            CardInstance $c,
        ): CardInstance => $c->withLag(true)), 'an equipped Gear is no Unit (11.3.1)'];
        yield 'a sale for turn by the Rival' => [
            $turning->withSeat($turning->seat(1)->withTurnActions('s1-m2', 's1-l1')),
            '(8.11, 11.12.2)',
        ];
        yield 'a sale for turn of a Rival\'s card' => [
            self::eddie($turning->withSeat($turning->seat(0)->withTurnActions('s1-m2', 's0-l3')), 's0-m4', false),
            '(8.11, 11.12.2)',
        ];
        yield 'a face-up Eddie not sold for turn' => [self::eddie($turning, 's0-m6', true), '(ADR 0667, ADR 0690)'];
        yield 'a call before the first turn' => [
            States::placed()->withSeat(States::placed()->seat(0)->withTurnActions(null, 's0-l1')),
            '(7.4)',
        ];
        yield 'a call of a Rival\'s Legend' => [
            $turning->withSeat($turning->seat(1)->withTurnActions(null, 's0-l2')),
            '(11.14.1.1)',
        ];
        yield 'an attack in the Start Phase' => [$turning->withTurn(3, 0, Phase::Start), '(9.2)'];
        yield 'an attacker out of the field' => [
            $turning->withAttack(new Attack('s0-m1', null, AttackStep::React)),
            '(9.4.3, 9.13)',
        ];
        yield 'a defending Unit out of the Rival\'s field' => [
            $turning->withAttack(new Attack('s0-m5', 's0-m2', AttackStep::React)),
            '(9.4.4, 9.13)',
        ];
        yield 'a fight against the Gig area' => [
            $turning->withAttack(new Attack('s0-m5', null, AttackStep::Fight)),
            '(9.15, 9.18)',
        ];
        yield 'a die chosen in the React Step' => [
            $turning->withAttack(new Attack('s0-m5', null, AttackStep::React, [new DieIdentity(1, DieShape::D4)])),
            'Steal Step only (11.5.1.4)',
        ];
        yield 'a die chosen that is not in the defending Gig area' => [
            $turning->withAttack(new Attack('s0-m5', null, AttackStep::Steal, [new DieIdentity(0, DieShape::D6)])),
            'not in the defending Gig area (11.5.1.4)',
        ];
        yield 'a die chosen twice' => [
            $turning->withAttack(new Attack('s0-m5', null, AttackStep::Steal, [
                new DieIdentity(1, DieShape::D4),
                new DieIdentity(1, DieShape::D4),
            ])),
            'chosen twice',
        ];
        yield 'more turns begun fixers empty than turns' => [States::midGame()->withOvertime(4, false), '(1.11.1)'];
        yield 'an overtime after one turn' => [States::midGame()->withOvertime(1, true), '(1.11.1)'];
        yield 'a request open once the game has ended' => [
            States::over()->withRequest(new PendingRequest(0, RequestKind::Mulligan)),
            '(1.13, 1.17)',
        ];
        yield 'an overtime win without overtime' => [
            States::midGame()->withResult(new GameResult(1, GameEnd::Overtime)),
            '(1.11)',
        ];
        yield 'a tie by concession' => [
            States::midGame()->withResult(new GameResult(null, GameEnd::Concession)),
            '(1.17.1)',
        ];
    }

    #[DataProvider('broken')]
    public function test_a_broken_invariant_of_the_turn_is_named_with_its_rule(GameState $state, string $rule): void
    {
        $violations = GameStateInvariants::violations($state);

        self::assertNotSame([], $violations);
        self::assertStringContainsString($rule, implode("\n", $violations));
    }

    /** @param \Closure(CardInstance): CardInstance $change */
    private static function card(GameState $state, ZoneKind $zone, int $index, \Closure $change): GameState
    {
        $cards = $state->seat(0)->cards($zone);
        $cards[$index] = $change($cards[$index]);

        return $state->withSeat($state->seat(0)->withCards($zone, array_values($cards)));
    }

    /**
     * The first card of seat 0's deck put in its field, changed.
     *
     * @param \Closure(CardInstance): CardInstance $change
     */
    private static function field(GameState $state, \Closure $change): GameState
    {
        $deck = $state->seat(0)->cards(ZoneKind::Deck);
        $seat = $state->seat(0)
            ->withCards(ZoneKind::Deck, array_slice($deck, 1))
            ->withCards(ZoneKind::Field, [$change($deck[0])]);

        return $state->withSeat($seat);
    }

    /** Seat 0's Eddie of this identity turned to this face. */
    private static function eddie(GameState $state, string $id, bool $faceUp): GameState
    {
        $cards = array_map(
            static fn (CardInstance $c): CardInstance => $c->id === $id ? $c->withFaceUp($faceUp) : $c,
            $state->seat(0)->cards(ZoneKind::Eddies),
        );

        return $state->withSeat($state->seat(0)->withCards(ZoneKind::Eddies, $cards));
    }

    /** A Gear of seat 0's hand equipped to its face-down Legend `s0-l2`, in the Legends area. */
    private static function legendGear(GameState $state): GameState
    {
        $seat = $state->seat(0);
        $gear = $seat->cards(ZoneKind::Hand)[0]->withFaceUp(true)->withEquippedTo('s0-l2');

        return $state->withSeat($seat
            ->withCards(ZoneKind::Hand, [])
            ->withCards(ZoneKind::Legends, [...$seat->cards(ZoneKind::Legends), $gear]));
    }
}
