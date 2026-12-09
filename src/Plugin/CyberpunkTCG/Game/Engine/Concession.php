<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Engine;

use App\Plugin\CyberpunkTCG\Game\State\GameEnd;
use App\Plugin\CyberpunkTCG\Game\State\GameResult;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * A seat concedes — 1.16, cyberpunk E8/2.10: « *At any point, you may concede. When you concede, you lose
 * immediately* » (1.17), its Rival the winner (1.16.1).
 *
 * <a id="conceder"></a>
 * **Not an answer**: no request offers it, and it is open to either seat whoever is asked, during the setup as during
 * a turn. The state freezes where it stood — the phase, an attack in progress, the step of the phase stay as they are,
 * as for every instant end (1.13, 1.17) — with `result` written and the request open closed: nothing is asked and no
 * step is taken any more (`Referee::advance()`). A game already over is not conceded again.
 *
 * Its branching on the Core's `GameSessionConcedeInterface`, and how a session records it, are fiche E8/4.6's.
 */
final class Concession
{
    /** @throws \LogicException when the game has already ended */
    public static function of(GameState $state, int $seat): GameState
    {
        if (0 !== $seat && 1 !== $seat) {
            throw new \InvalidArgumentException(sprintf('A seat is 0 or 1, not %d.', $seat));
        }
        if (null !== $state->result) {
            throw new \LogicException(sprintf(
                'The game has already ended (%s): seat %d has nothing to concede (1.16).',
                $state->result->cause->value,
                $seat,
            ));
        }

        return $state->withResult(new GameResult(1 - $seat, GameEnd::Concession))->withRequest(null);
    }
}
