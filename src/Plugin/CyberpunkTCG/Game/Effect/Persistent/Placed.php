<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Persistent;

use App\Plugin\CyberpunkTCG\Game\Ability\AbilityLine;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * Where a card whose line is read without resolving stands — cyberpunk E8/2.20: the card, the seat that controls it,
 * its area (`null` for none), the line and the instruction read ({@see Standing}).
 */
final readonly class Placed
{
    public function __construct(
        public CardInstance $card,
        public int $seat,
        public ?ZoneKind $zone,
        public AbilityLine $line,
        public string $at,
    ) {
    }
}
