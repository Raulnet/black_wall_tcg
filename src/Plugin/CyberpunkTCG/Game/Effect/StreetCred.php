<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * A player's Street Cred, read from the state — 11.2.1 to 11.2.3: the sum of the values of the Gigs of their Gig
 * area, **`null` with none** (11.2.3: Null is not 0), never stored. The engine's own reading (`Game/` is pure): the
 * board the screen paints computes the same sum (`Service/GameSetup/CyberpunkBoard`).
 */
final class StreetCred
{
    public static function of(GameState $state, int $seat): ?int
    {
        $gigs = $state->seat($seat)->dice(ZoneKind::Gig);

        return [] === $gigs ? null : array_sum(array_map(static fn (GigDie $die): int => $die->value, $gigs));
    }
}
