<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Tests\Plugin\OnePieceCardGame\Game\Cost\CostGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.15 — `ConditionLeaf.turn` in a clause of a PERMANENT, on the REAL card and its REAL artefact: `OP17-119`
 * (Loki) « This Character gains +12 cost, and if it is your opponent's turn, this Character gains +3000 power. »
 *
 * - `+12 cost` has no condition: a permanent of the card on the field (8.1.3.3, 2.7.6), whoever's turn it is; the
 *   card in its hand is not « this Character » on the field and keeps its printed cost (6);
 * - `+3000 power` is the clause « and if » opens (ADR 0259): it holds during the turn of the opponent of the card's
 *   controller (10.2.12.1), read where `[Opponent's Turn]` is (`Cost/Restrictions::turn()`).
 *
 * The cards that read its cost: `OP17-087`'s « If there is a Character with a cost of 12 or more » holds; `OP17-098`'s
 * « K.O. up to 2 of your opponent's Characters with a cost of 6 or less » does not offer it.
 */
final class TurnInAClauseTest extends TestCase
{
    private const string LOKI = 'OP17-119';
    private const string ROBIN_087 = 'OP17-087'; // « If there is a Character with a cost of 12 or more, this
    // Character gains +3000 power. »
    private const string KONG_GUN = 'OP17-098';
    private const string COST_FOUR = 'EB04-018';

    public function test_cost_18_on_the_field_and_3000_more_power_on_the_opponents_turn_only(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $inHand] = ResolveGames::inHand($game, 0, self::LOKI);
        $readers = FieldGames::readers();
        self::assertSame(6, $readers->cost->of($game->state, self::card($game, 0, $inHand)), 'in the hand: printed');

        [$game, $loki] = FieldGames::place($game, 0, self::LOKI);
        self::assertSame(0, $game->state->activeSeat);
        self::assertSame(18, $readers->cost->of($game->state, self::card($game, 0, $loki)), 'its turn: +12');
        self::assertSame(8000, $readers->power->of($game->state, 0, self::card($game, 0, $loki)), 'its turn: printed');

        $theirs = ResolveGames::answer($game, 'end_main_phase');
        self::assertSame([1, RequestKind::Main], [$theirs->state->activeSeat, $theirs->state->pending?->kind]);
        self::assertSame(18, $readers->cost->of($theirs->state, self::card($theirs, 0, $loki)), 'their turn: +12');
        self::assertSame(11000, $readers->power->of($theirs->state, 0, self::card($theirs, 0, $loki)), '+3000');
        self::assertSame(SetupGames::bytes($theirs->state), SetupGames::bytes(SetupGames::referee()->replay(
            $theirs->log,
        )));
    }

    public function test_a_cost_of_12_or_more_keeps_it_and_a_cost_of_6_or_less_does_not(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $loki] = FieldGames::place($game, 1, self::LOKI, 'rested');
        [$game, $four] = CostGames::onField($game, 1, self::COST_FOUR);
        [$game, $robin] = FieldGames::place($game, 0, self::ROBIN_087);
        $readers = FieldGames::readers();
        self::assertSame(5000, $readers->power->of($game->state, 0, self::card($game, 0, $robin)), '12 or more');

        [$game, $event] = ResolveGames::inHand($game, 0, self::KONG_GUN);
        $asked = ResolveGames::answer(ResolveGames::play($game, $event), 'apply_effect');
        if (RequestKind::Pay === ResolveGames::offerKind($asked)) {
            $asked = ResolveGames::answer($asked, 'pay_cost');
        }
        $offered = ResolveGames::ids($asked);
        self::assertSame(RequestKind::Target, ResolveGames::offerKind($asked));
        self::assertContains('choose_target:' . $four, $offered);
        self::assertNotContains('choose_target:' . $loki, $offered, 'cost 18: not « 6 or less »');
    }

    private static function card(LiveGame $game, int $seat, string $id): CardInstance
    {
        return $game->state->seat($seat)->cardsById()[$id];
    }
}
