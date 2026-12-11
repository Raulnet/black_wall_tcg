<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\State;

use App\Plugin\CyberpunkTCG\Game\State\Attack;
use App\Plugin\CyberpunkTCG\Game\State\AttackStep;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\DieIdentity;
use App\Plugin\CyberpunkTCG\Game\State\DieShape;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\Effect\DelayedTiming;
use App\Plugin\CyberpunkTCG\Game\State\Effect\DelayedTrigger;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectDuration;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Effects;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectSource;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectWhile;
use App\Plugin\CyberpunkTCG\Game\State\Effect\LastingEffect;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Resolution;
use App\Plugin\CyberpunkTCG\Game\State\Effect\TurnMark;
use App\Plugin\CyberpunkTCG\Game\State\GameEnd;
use App\Plugin\CyberpunkTCG\Game\State\GameResult;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;
use App\Plugin\CyberpunkTCG\Game\State\Phase;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\SeatState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * States built by hand for the tests of the state — never by a rule, which this fiche does not write.
 *
 * A seat brings three Legends and a main deck of `$main` cards (7.3), named `s{seat}-l{n}` and `s{seat}-m{n}`, and its
 * six Gig dice (7.2), each at its highest value in the fixer area (ADR 0666).
 */
final class States
{
    /** The pieces of both seats in place: Legends face down, decks stacked, dice in the fixer area (7.6 → 7.8). */
    public static function placed(?int $seed = 7, int $main = 40): GameState
    {
        return new GameState($seed, [self::placedSeat(0, $main), self::placedSeat(1, $main)]);
    }

    /**
     * A game in its third turn, every area of seat 0 holding something: a hand, a field, Eddies, a trash, a removed
     * card, two Gigs rolled in — one of them the rival's d6, stolen (6.8) —, the rest still in the fixer area.
     */
    public static function midGame(): GameState
    {
        $state = self::placed(42);
        $zero = $state->seat(0);
        $deck = $zero->cards(ZoneKind::Deck);
        $legends = $zero->cards(ZoneKind::Legends);
        $zero = $zero
            ->withCards(ZoneKind::Deck, array_slice($deck, 9))
            ->withCards(ZoneKind::Hand, array_slice($deck, 0, 4))
            ->withCards(ZoneKind::Field, [$deck[4]->withFaceUp(true)->withReadiness(Readiness::Ready), $legends[0]
                ->withFaceUp(true)->withReadiness(Readiness::Spent)])
            ->withCards(ZoneKind::Legends, [$legends[1]->withReadiness(Readiness::Spent), $legends[2]])
            ->withCards(ZoneKind::Eddies, [$deck[5]->withReadiness(Readiness::Ready), $deck[6]
                ->withReadiness(Readiness::Spent)])
            ->withCards(ZoneKind::Trash, [$deck[7]->withFaceUp(true)])
            ->withCards(ZoneKind::Removed, [$deck[8]->withFaceUp(true)])
            ->withDice(ZoneKind::Fixer, self::fixer(0, [DieShape::D20, DieShape::D12, DieShape::D10, DieShape::D8]))
            ->withDice(ZoneKind::Gig, [new GigDie(0, DieShape::D6, 6), new GigDie(1, DieShape::D6, 1)]);
        $one = $state->seat(1);
        $one = $one
            ->withDice(ZoneKind::Fixer, self::fixer(1, [DieShape::D20, DieShape::D12, DieShape::D10, DieShape::D8]))
            ->withDice(ZoneKind::Gig, [new GigDie(0, DieShape::D4, 3), new GigDie(1, DieShape::D4, 4)]);

        return $state->withSeat($zero)->withSeat($one)->withFirstPlayer(0)->withTurn(3, 0, Phase::Main)
            ->withRandomDraws(5);
    }

    /**
     * Contract 1.1 (E8/1.4) — the same third turn, everything a turn writes in it: seat 0 played a Unit this turn (it
     * lags), equipped a Gear to its Unit `s0-m5`, sold `s0-m4` for turn (face up in its Eddies area) and called its
     * Legend `s0-l3`; seat 1 called its Legend `s1-l1` in a React Step and has a spent Unit in its field; and
     * `s0-m5` is stealing from seat 1's Gig area, the d4 of seat 1 chosen so far.
     */
    public static function turning(): GameState
    {
        $state = self::midGame();
        $zero = $state->seat(0);
        [$m1, $m2, $m3, $m4] = $zero->cards(ZoneKind::Hand);
        [$m5, $l1] = $zero->cards(ZoneKind::Field);
        [$l2, $l3] = $zero->cards(ZoneKind::Legends);
        $zero = $zero
            ->withCards(ZoneKind::Hand, [$m1])
            ->withCards(ZoneKind::Field, [
                $m5->withReadiness(Readiness::Spent),
                $l1,
                $m2->withFaceUp(true)->withReadiness(Readiness::Ready)->withLag(true),
                $m3->withFaceUp(true)->withEquippedTo($m5->id),
            ])
            ->withCards(ZoneKind::Legends, [$l2, $l3->withFaceUp(true)])
            ->withCards(ZoneKind::Eddies, [...$zero->cards(ZoneKind::Eddies), $m4->withReadiness(Readiness::Ready)
                ->withFaceUp(true)])
            ->withTurnActions($m4->id, $l3->id);
        $one = $state->seat(1);
        $deck = $one->cards(ZoneKind::Deck);
        [$k1, $k2, $k3] = $one->cards(ZoneKind::Legends);
        $one = $one
            ->withCards(ZoneKind::Deck, array_slice($deck, 1))
            ->withCards(ZoneKind::Field, [$deck[0]->withFaceUp(true)->withReadiness(Readiness::Spent)])
            ->withCards(ZoneKind::Legends, [$k1->withFaceUp(true), $k2, $k3])
            ->withTurnActions(null, $k1->id);

        return $state->withSeat($zero)->withSeat($one)
            ->withAttack((new Attack($m5->id, null, AttackStep::Steal))->withChosen(new DieIdentity(1, DieShape::D4)));
    }

    /** Contract 1.1 — the third turn won by seat 0 in overtime, after two turns begun with both fixer areas empty. */
    public static function over(): GameState
    {
        return self::midGame()->withOvertime(2, true)->withResult(new GameResult(0, GameEnd::Overtime));
    }

    /**
     * Contract 1.5 (E8/1.7) — the turn of `turning()`, every effect key holding something: the `{ATTACK}` of `s0-m5`
     * pending, the Gig it stole bound; the effect of line 1 of `s0-m2` resolving, its first instruction having drawn
     * `s0-m1` (in the hand: hidden to seat 1); `s0-m5` given +3 power this turn by `s0-m2`; seat 1's Unit `s1-m1`
     * forbidding until its next turn (begun turn 2); `s0-m3` defeating `s0-m5` at the end of this turn; and the first
     * time of line 1 of `card-6` past for seat 0, about `s0-m5`; seat 0 resolving (10.14.1).
     */
    public static function effects(): GameState
    {
        $m5 = new EffectSource('s0-m5', 'card-6', 0, 0, ZoneKind::Field, true, 3);
        $m2 = new EffectSource('s0-m2', 'card-3', 0, 0, ZoneKind::Field, true, 2);
        $m3 = new EffectSource('s0-m3', 'card-4', 0, 0, ZoneKind::Field, true);
        $rival = new EffectSource('s1-m1', 'card-2', 1, 1, ZoneKind::Field, true, 4);
        $stolen = new Binding('triggers.0.event.target', dice: [new DieIdentity(1, DieShape::D4)]);
        $effects = new Effects(
            5,
            [new EffectInstance(4, 0, $m5, 0, 0, null, [$stolen])],
            new Resolution(new EffectInstance(5, 0, $m2, 1), 'effects.1', [new Binding('effects.0', ['s0-m1'])]),
            [
                new LastingEffect($m2, 0, 0, 'effects.0', ['s0-m5'], 3, EffectDuration::ThisTurn, null, 3),
                new LastingEffect(
                    $rival,
                    1,
                    0,
                    'effects.0',
                    [],
                    null,
                    EffectDuration::UntilYourNextTurn,
                    EffectWhile::WhileAttacking,
                    2,
                ),
            ],
            [new DelayedTrigger($m3, 0, 1, 'effects.1', DelayedTiming::EndOfThisTurn, 3, [
                new Binding('effects.0.target', ['s0-m5']),
            ])],
            [new TurnMark('card-6', 1, 0, 's0-m5', 3)],
        );

        return self::turning()->withEffects($effects->resolvedBy(0));
    }

    private static function placedSeat(int $seat, int $main): SeatState
    {
        $legends = [];
        foreach ([1, 2, 3] as $n) {
            $id = sprintf('s%d-l%d', $seat, $n);
            $legends[] = new CardInstance($id, 'legend-' . $n, $seat, false, Readiness::Ready);
        }
        $deck = [];
        for ($n = 1; $n <= $main; ++$n) {
            $deck[] = new CardInstance(sprintf('s%d-m%d', $seat, $n), 'card-' . (($n % 14) + 1), $seat);
        }

        return (new SeatState($seat))
            ->withCards(ZoneKind::Legends, $legends)
            ->withCards(ZoneKind::Deck, $deck)
            ->withDice(ZoneKind::Fixer, self::fixer($seat, array_reverse(DieShape::cases())));
    }

    /**
     * @param list<DieShape> $shapes top first
     *
     * @return list<GigDie>
     */
    private static function fixer(int $seat, array $shapes): array
    {
        return array_map(static fn (DieShape $shape): GigDie => GigDie::atFixer($seat, $shape), $shapes);
    }
}
