<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State;

/**
 * A card of the field, the Legends area or the Eddies area is « ready » or « spent » (5.6.2, 7.7.4, 8.6.3, 11.12.1.1).
 *
 * The rules name no state for a card of any other area: there it is null (`CardInstance::$readiness`).
 */
enum Readiness: string
{
    case Ready = 'ready';
    case Spent = 'spent';
}
