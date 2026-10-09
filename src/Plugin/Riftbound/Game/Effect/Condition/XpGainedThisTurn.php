<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **« *If you've gained XP this turn* »** (`Wily Newtfish`, task-182) — un gain d'XP du siège depuis
 * le début du tour (730.1), lu sur `Player` `#lxp-gagnee`.
 *
 * ```
 * 730.1. To Gain XP, increase the value of XP marked on the Player gaining it.
 * ```
 *
 * L'XP marquée ne suffit pas : une dépense (730.2) dans le même tour la ferait redescendre sans
 * défaire le gain. **Elle ne lit aucune Might**, ce qui l'autorise sur une PASSIVE (478,
 * `ResourceSpentThisTurn` `#elle-ne-relance-pas-la-476`).
 */
final readonly class XpGainedThisTurn implements BoardPredicate
{
    public function rule(): string
    {
        return '730.1';
    }

    public function label(): string
    {
        return 'has_gained_xp_this_turn';
    }

    public function isSatisfiedBy(
        Boardgame $game,
        int $seatIndex,
        ?string $subject,
        EventFacts $facts = new EventFacts(),
    ): bool {
        return $game->player($seatIndex)->xpGainedThisTurn() > 0;
    }
}
