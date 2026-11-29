<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Turn;

use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\Assert;

/**
 * A test builder for the turn: a game set up (first player chosen, both hands kept), then turns in which the seat
 * asked only ends its Main phase. Every answer is accepted, and every state re-reads to the same bytes.
 */
final class TurnGames
{
    public const string ROBIN = 'robin_dalen_11_12_2026';
    public const string KOALA = 'koala_hand_cream_11_10_2026';

    public static function setUp(int $seed, string $list0, string $list1): LiveGame
    {
        $game = SetupGames::started($seed, $list0, $list1);
        foreach (['play_first', 'keep_hand', 'keep_hand'] as $answer) {
            $game = self::answer($game, $answer);
        }

        return $game;
    }

    public static function turns(LiveGame $game, int $turns): LiveGame
    {
        for ($turn = 0; $turn < $turns; ++$turn) {
            $game = self::endMainPhase($game);
        }

        return $game;
    }

    /**
     * `$turns` turns ended as `turns()` does, each one first marked as a turn in which a gesture counted
     * (`GameState::withLastGestureTurn()`): SCAFFOLDING, to reach a later turn without the draw of six turns passed
     * (ADR 0462) ending the game on the way. The state is arranged, not played: its log does not replay to it.
     */
    public static function heldTurns(LiveGame $game, int $turns): LiveGame
    {
        for ($turn = 0; $turn < $turns; ++$turn) {
            $game = self::endMainPhase(self::held($game));
        }

        return $game;
    }

    /** The turn in progress marked as one in which a gesture counted ([above](#heldTurns)), the log kept. */
    public static function held(LiveGame $game): LiveGame
    {
        return new LiveGame($game->state->withLastGestureTurn(), $game->buffer, $game->log);
    }

    public static function endMainPhase(LiveGame $game): LiveGame
    {
        return self::answer($game, 'end_main_phase');
    }

    private static function answer(LiveGame $game, string $actionId): LiveGame
    {
        $seat = $game->state->pending?->seat;
        Assert::assertNotNull($seat, 'a state at rest asks a seat');
        $ruling = SetupGames::referee()->answer($game, $seat, $actionId);
        Assert::assertTrue($ruling->verdict->isAccepted(), (string) $ruling->verdict->reason);
        $state = $ruling->game->state;
        Assert::assertSame(SetupGames::bytes($state), SetupGames::bytes(GameState::fromArray($state->toArray())));

        return $ruling->game;
    }
}
