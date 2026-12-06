<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis;

/**
 * The seat a deck is measured from — cyberpunk E5/2.2, rules 7.5.1 and 7.5.2.
 *
 * A player is chosen at random (7.5.1) and CHOOSES to go first or second (7.5.2): no seat is imposed, so every
 * quantity that depends on the seat is computed for both, side by side (ADR 0591).
 */
enum CyberpunkSeat: string
{
    case First = 'first';
    case Second = 'second';
}
