<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;

/** The seat of a session at a position — every Cyberpunk session has its two (`CyberpunkSessionSetup`). */
final class CyberpunkSeats
{
    public static function at(GameSession $session, int $position): GameSessionSeat
    {
        foreach ($session->getSeats() as $seat) {
            if ($seat->getPosition() === $position) {
                return $seat;
            }
        }

        throw new \LogicException(sprintf('This session has no seat %d.', $position));
    }

    /** The position of the human seat — a session has one at most (`.agent/routing.md`) —, `null` without one. */
    public static function human(GameSession $session): ?int
    {
        foreach ($session->getSeats() as $seat) {
            if ($seat->isHuman()) {
                return $seat->getPosition();
            }
        }

        return null;
    }
}
