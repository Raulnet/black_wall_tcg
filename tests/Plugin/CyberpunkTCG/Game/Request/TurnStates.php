<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Request;

use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\Attack;
use App\Plugin\CyberpunkTCG\Game\State\AttackStep;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\DieIdentity;
use App\Plugin\CyberpunkTCG\Game\State\DieShape;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;
use App\Plugin\CyberpunkTCG\Game\State\Phase;
use App\Plugin\CyberpunkTCG\Game\State\PhaseStep;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\SeatState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * States of the turn declared by hand for the offer (cyberpunk E8/1.5), each read by {@see SlugCharacteristics}.
 *
 * `main()` — turn 3, seat 0's Main Phase, the request open to it:
 *
 * - hand: `s0-m1` Unit 2, `s0-m2` Unit 9, `s0-m3` Gear 1 with a Sell Tag, `s0-m4` Program 3 with a Sell Tag;
 * - field: `s0-m5` a ready Unit, `s0-m6` a ready lagging Unit, `s0-m7` a spent Unit, `s0-m10` a Gear equipped to
 *   `s0-m5`;
 * - Legends area: `s0-l1` face down, null cost (ready); `s0-l2` face up, cost 4, Sell Tag (ready); `s0-l3` face up,
 *   cost 2, no Sell Tag (ready);
 * - Eddies area: `s0-m8` ready, `s0-m9` spent — so 3 €$ payable: `s0-m8`, `s0-l1`, `s0-l2` (5.7.2.2 leaves `s0-l3`
 * out);
 * - seat 1: `s1-m1` a spent Unit, `s1-m2` a ready Unit, its d4 rolled to 3 in its Gig area, three face-down Legends.
 */
final class TurnStates
{
    public static function main(): GameState
    {
        return self::game(self::zero(), self::one(), 3, Phase::Main)
            ->withRequest(new PendingRequest(0, RequestKind::MainPhase));
    }

    /** Seat 0's Start Phase, turn 3, the dice of `$fixer` left in its fixer area and the rest in its Gig area. */
    public static function rollIn(DieShape ...$fixer): GameState
    {
        $gig = array_filter(DieShape::cases(), static fn (DieShape $shape): bool => !in_array($shape, $fixer, true));
        $zero = self::zero()
            ->withDice(ZoneKind::Fixer, array_values(array_map(
                static fn (DieShape $s): GigDie => GigDie::atFixer(0, $s),
                $fixer,
            )))
            ->withDice(ZoneKind::Gig, array_values(array_map(
                static fn (DieShape $s): GigDie => new GigDie(0, $s, 1),
                $gig,
            )));

        return self::game($zero, self::one(), 3, Phase::Start)
            ->withPhaseStep(PhaseStep::Draw)
            ->withRequest(new PendingRequest(0, RequestKind::RollIn));
    }

    /** `s0-m5` attacks seat 1's Gig area, in the React Step: seat 1 is asked. */
    public static function react(): GameState
    {
        $zero = self::zero();
        $attacker = $zero->cards(ZoneKind::Field);
        $attacker[0] = $attacker[0]->withReadiness(Readiness::Spent);

        return self::main()->withSeat($zero->withCards(ZoneKind::Field, $attacker))
            ->withAttack(new Attack('s0-m5', null, AttackStep::React))
            ->withRequest(new PendingRequest(1, RequestKind::React));
    }

    /** The same attack in its Steal Step: seat 1's Gig area holds its d4 and seat 0's d6, its d4 chosen already. */
    public static function steal(): GameState
    {
        $state = self::react();
        $zero = $state->seat(0);
        $fixer = array_values(array_filter(
            $zero->dice(ZoneKind::Fixer),
            static fn (GigDie $die): bool => DieShape::D6 !== $die->shape,
        ));
        $gig = [new GigDie(1, DieShape::D4, 3), new GigDie(0, DieShape::D6, 2)];
        $one = $state->seat(1)->withDice(ZoneKind::Gig, $gig);

        return $state->withSeat($zero->withDice(ZoneKind::Fixer, $fixer))->withSeat($one)
            ->withAttack((new Attack('s0-m5', null, AttackStep::Steal))->withChosen(new DieIdentity(1, DieShape::D4)))
            ->withRequest(new PendingRequest(0, RequestKind::Steal));
    }

    public static function card(string $id, string $card, int $owner, bool $faceUp, ?Readiness $state): CardInstance
    {
        return new CardInstance($id, $card, $owner, $faceUp, $state);
    }

    private static function game(SeatState $zero, SeatState $one, int $turn, Phase $phase): GameState
    {
        return (new GameState(7, [$zero, $one]))->withFirstPlayer(0)->withTurn($turn, 0, $phase);
    }

    private static function zero(): SeatState
    {
        $ready = Readiness::Ready;

        return (new SeatState(0))
            ->withCards(ZoneKind::Hand, [
                self::card('s0-m1', 'unit-2', 0, false, null),
                self::card('s0-m2', 'unit-9', 0, false, null),
                self::card('s0-m3', 'gear-1-sell', 0, false, null),
                self::card('s0-m4', 'program-3-sell', 0, false, null),
            ])
            ->withCards(ZoneKind::Field, [
                self::card('s0-m5', 'unit-3', 0, true, $ready),
                self::card('s0-m6', 'unit-3', 0, true, $ready)->withLag(true),
                self::card('s0-m7', 'unit-3', 0, true, Readiness::Spent),
                self::card('s0-m10', 'gear-2', 0, true, null)->withEquippedTo('s0-m5'),
            ])
            ->withCards(ZoneKind::Legends, [
                self::card('s0-l1', 'legend-x-sell', 0, false, $ready),
                self::card('s0-l2', 'legend-4-sell', 0, true, $ready),
                self::card('s0-l3', 'legend-2', 0, true, $ready),
            ])
            ->withCards(ZoneKind::Eddies, [
                self::card('s0-m8', 'unit-1', 0, false, $ready),
                self::card('s0-m9', 'unit-1-b', 0, false, Readiness::Spent),
            ])
            ->withCards(ZoneKind::Deck, [self::card('s0-m11', 'unit-1-c', 0, false, null)])
            ->withDice(ZoneKind::Fixer, array_map(
                static fn (DieShape $shape): GigDie => GigDie::atFixer(0, $shape),
                array_reverse(DieShape::cases()),
            ));
    }

    private static function one(): SeatState
    {
        $fixer = [DieShape::D20, DieShape::D12, DieShape::D10, DieShape::D8, DieShape::D6];

        return (new SeatState(1))
            ->withCards(ZoneKind::Field, [
                self::card('s1-m1', 'unit-3', 1, true, Readiness::Spent),
                self::card('s1-m2', 'unit-3', 1, true, Readiness::Ready),
            ])
            ->withCards(ZoneKind::Legends, [
                self::card('s1-l1', 'legend-x-sell', 1, false, Readiness::Ready),
                self::card('s1-l2', 'legend-5-sell', 1, false, Readiness::Ready),
                self::card('s1-l3', 'legend-2', 1, false, Readiness::Ready),
            ])
            ->withDice(ZoneKind::Fixer, array_map(
                static fn (DieShape $shape): GigDie => GigDie::atFixer(1, $shape),
                $fixer,
            ))
            ->withDice(ZoneKind::Gig, [new GigDie(1, DieShape::D4, 3)]);
    }
}
