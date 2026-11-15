<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Kpi;

/**
 * The seat a deck is measured from — one-piece E3/2.2. The first player skips its first draw (6.3.1) and places a
 * single DON!! on its first turn (6.4.1); the second player does neither.
 */
enum OnePieceSeat: string
{
    case First = 'first';
    case Second = 'second';
}
