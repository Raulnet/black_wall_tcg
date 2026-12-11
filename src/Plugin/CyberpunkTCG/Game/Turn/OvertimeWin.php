<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\State\GameEnd;
use App\Plugin\CyberpunkTCG\Game\State\GameResult;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="victoire-d-overtime"></a>
 * 1.11: « *In overtime, if you have seven (7) or more Gig dice in the friendly Gig area at any point, you immediately
 * win the game* » — and 1.13, instantly, even in the middle of a game action or an effect's resolution. Read where a
 * die changes Gig area: the steal of an attack (`Steal`, E8/2.9) and, after each instruction an effect resolves, the
 * executor (`Effect\Executor`, E8/2.16: a steal or a swap by an effect). Outside overtime nothing is checked here:
 * 1.10 waits for the Start Phase (1.10.1, `StartPhaseSteps`).
 *
 * Two seats cannot both hold seven (twelve dice in play), so 1.13.1 has no tie to read here.
 */
final class OvertimeWin
{
    /** 1.10, 1.11: seven Gig dice or more in the friendly Gig area. */
    public const int WINNING_GIGS = 7;

    /** The seat that wins in overtime now, `null` when none does (or no overtime, or the game already ended). */
    public static function winner(GameState $state): ?int
    {
        if (!$state->overtime || null !== $state->result) {
            return null;
        }
        foreach ($state->seats as $seat) {
            if (\count($seat->dice(ZoneKind::Gig)) >= self::WINNING_GIGS) {
                return $seat->seat;
            }
        }

        return null;
    }

    /** The state with its result written when a seat wins in overtime, its request closed (1.17); else as given. */
    public static function checked(GameState $state): GameState
    {
        $winner = self::winner($state);

        return null === $winner
            ? $state
            : $state->withRequest(null)->withResult(new GameResult($winner, GameEnd::Overtime));
    }
}
