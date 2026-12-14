<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\GameSession;

/**
 * <a id="le-nom"></a>
 * **The name of each seat, as a line of the journal writes it** — cyberpunk E9/5.24.2, ADR 0836: the name the game
 * carries for the seat (`GameSessionSeat::$displayName`, the name given at creation), else `Player 1` / `Player 2`.
 * The rule of the One Piece journal (ADR 0374), written again here without importing anything of it (ADR 0064): not
 * the account, not the behaviour of a CPU seat, not the deck. The same for both seats and for a spectator.
 */
final class CyberpunkSeatNames
{
    /** @return array<int, string> the name of each position */
    public static function of(GameSession $session): array
    {
        $names = [0 => 'Player 1', 1 => 'Player 2'];
        foreach ($session->getSeats() as $seat) {
            $names[$seat->getPosition()] = $seat->getDisplayName() ?? sprintf('Player %d', $seat->getPosition() + 1);
        }

        return $names;
    }
}
