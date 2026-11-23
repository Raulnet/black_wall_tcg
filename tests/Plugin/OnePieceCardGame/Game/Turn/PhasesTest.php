<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Turn;

use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\CardZone;
use App\Plugin\OnePieceCardGame\Game\State\DonCard;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\Phase;
use App\Plugin\OnePieceCardGame\Game\State\SeatState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Game\Turn\DonPhase;
use App\Plugin\OnePieceCardGame\Game\Turn\DrawPhase;
use App\Plugin\OnePieceCardGame\Game\Turn\FirstTurn;
use App\Plugin\OnePieceCardGame\Game\Turn\RefreshPhase;
use App\Plugin\OnePieceCardGame\Game\Turn\TurnEffects;
use PHPUnit\Framework\TestCase;

/** Each phase on a state built for it: what the end-to-end game, where nothing is played, cannot show. */
final class PhasesTest extends TestCase
{
    /**
     * 6.2.3 THEN 6.2.4: a DON!! given to the Leader comes back rested, then stands with every rested card — the
     * Leader, a Character, a DON!! rested in the cost area. The other seat's rested cards stay rested (« votre »).
     */
    public function test_the_refresh_returns_the_given_don_rested_then_sets_everything_active(): void
    {
        $state = $this->board();
        $active = $state->activeSeat;
        self::assertSame(0, $active);

        $returned = RefreshPhase::returnGivenDon($state->seat(0));
        self::assertSame(DonState::Rested, $returned->dons[0]->state, '6.2.3 alone: back to the cost area, rested');
        self::assertNull($returned->dons[0]->holder);

        $after = (new RefreshPhase(new TurnEffects()))->next($state);
        self::assertNotNull($after);
        self::assertSame(Phase::Draw, $after->phase);
        $seat = $after->seat(0);
        self::assertSame(['active', 'active', 'active', 'deck'], array_map(
            static fn (DonCard $don): string => $don->state->value,
            array_slice($seat->dons, 0, 4),
        ), '6.2.4 after 6.2.3: the DON!! returned rested stand up');
        foreach ([ZoneKind::Leader, ZoneKind::Character] as $zone) {
            self::assertSame(Orientation::Active, $seat->zone($zone)->cards[0]->orientation, $zone->value);
        }
        self::assertSame($state->seat(1)->toArray(), $after->seat(1)->toArray());
    }

    /** 6.4.1 → 6.4.3: two, one on the first player's first turn, what is left when the DON!! deck runs out. */
    public function test_the_don_phase_places_two_one_or_what_is_left(): void
    {
        $seat = $this->board()->seat(1);
        self::assertCount(2, DonPhase::place($seat, 2)->donsIn(DonState::Active));

        $nine = $seat->withDons([...array_map(
            static fn (int $n): DonCard => new DonCard(sprintf('s1-d%02d', $n), DonState::Active),
            range(1, 9),
        ), new DonCard('s1-d10')]);
        self::assertCount(10, DonPhase::place($nine, 2)->donsIn(DonState::Active), '6.4.2: one left, one placed');
        $ten = DonPhase::place($nine, 2);
        self::assertSame($ten->toArray(), DonPhase::place($ten, 2)->toArray(), '6.4.3: none left, none placed');

        $state = $this->board()->withTurn(1, 0, Phase::Don)->withFirstPlayer(0);
        $after = (new DonPhase(new TurnEffects()))->next($state);
        self::assertNotNull($after);
        self::assertSame(Phase::Main, $after->phase);
        self::assertCount(2, $after->seat(0)->donsIn(DonState::Active), 'one already active, one placed on turn 1');
    }

    /**
     * 6.3.1 — the active seat draws one, except the first player on its first turn. An empty deck is never met here:
     * it is a defeat the rule processing reads before every step (9.2.1.2), so a Draw phase reached on one is that
     * processing skipped, and `Move/Draw` throws.
     */
    public function test_the_draw_phase_draws_one_except_on_the_first_players_first_turn(): void
    {
        $second = $this->board()->withTurn(4, 0, Phase::Draw);
        $drawn = (new DrawPhase())->next($second);
        self::assertNotNull($drawn);
        self::assertSame(Phase::Don, $drawn->phase);
        self::assertSame(2, $drawn->seat(0)->zone(ZoneKind::Hand)->count());
        self::assertSame(1, $drawn->seat(0)->zone(ZoneKind::Deck)->count());

        $first = $this->board()->withFirstPlayer(0)->withTurn(1, 0, Phase::Draw);
        $after = (new DrawPhase())->next($first);
        self::assertNotNull($after);
        self::assertSame(Phase::Don, $after->phase);
        self::assertSame($first->seat(0)->toArray(), $after->seat(0)->toArray());

        $this->expectException(\LogicException::class);
        (new DrawPhase())->next($this->board()->withTurn(4, 1, Phase::Draw));
    }

    public function test_the_two_readings_of_the_first_turn(): void
    {
        $state = $this->board()->withFirstPlayer(1);
        $read = static fn (int $turn): array => [
            FirstTurn::ofTheFirstPlayer($state->withTurn($turn, 1, Phase::Main)),
            FirstTurn::isFirstTurnOf($state->withTurn($turn, 1, Phase::Main), 1),
            FirstTurn::isFirstTurnOf($state->withTurn($turn, 0, Phase::Main), 0),
        ];

        self::assertSame([true, true, false], $read(1));
        self::assertSame([false, false, true], $read(2));
        self::assertSame([false, false, false], $read(3));
        self::assertFalse(FirstTurn::ofTheFirstPlayer($this->board()->withFirstPlayer(null)));
    }

    /**
     * Seat 0 in its Refresh phase: its Leader and a Character rested, DON!! 1 given to the Leader, DON!! 2 rested and
     * DON!! 3 active in the cost area, one card in hand and two in the deck. Seat 1's Leader rested.
     */
    private function board(): GameState
    {
        $deck = [new CardInstance('s0-c03', 'C'), new CardInstance('s0-c04', 'C')];
        $seat0 = (new SeatState(0, [], $this->dons(0)))
            ->withZone(new CardZone(ZoneKind::Leader, [new CardInstance('s0-c00', 'L', Orientation::Rested)]))
            ->withZone(new CardZone(ZoneKind::Character, [new CardInstance('s0-c01', 'C', Orientation::Rested)]))
            ->withZone(new CardZone(ZoneKind::Hand, [new CardInstance('s0-c02', 'C')]))
            ->withZone(new CardZone(ZoneKind::Deck, $deck));
        $seat0 = $seat0->withDons([
            (new DonCard('s0-d01'))->givenTo('s0-c00'),
            new DonCard('s0-d02', DonState::Rested),
            new DonCard('s0-d03', DonState::Active),
            ...array_slice($seat0->dons, 3),
        ]);
        $seat1 = (new SeatState(1, [], $this->dons(1)))
            ->withZone(new CardZone(ZoneKind::Leader, [new CardInstance('s1-c00', 'L', Orientation::Rested)]));

        return new GameState(1, 'no-artefacts', [$seat0, $seat1], 3, 1, 0, Phase::Refresh);
    }

    /** @return list<DonCard> */
    private function dons(int $seat): array
    {
        return array_map(static fn (int $n): DonCard => new DonCard(sprintf('s%d-d%02d', $seat, $n)), range(1, 10));
    }
}
