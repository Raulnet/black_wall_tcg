<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **141.1.a.1 — « *While I'm at a battlefield* ».**
 *
 * ```
 * 141.1.a.1. An object on the board is either at a player's Base or at a Battlefield.
 * ```
 *
 * Le prédicat le plus simple de ce dictionnaire fermé, et le seul dont la question tienne dans une
 * égalité : la 141.1.a.1 ne connaît que **deux** Locations, donc « à un Battlefield » est
 * exactement « pas à une Base », et `Boardgame::locationOf()` répond aux deux d'un coup.
 *
 * **Un sujet absent rend `false`**, comme partout dans ce dictionnaire (`BoardPredicate`) : une
 * carte en main, sur la Chain ou au Trash n'est **nulle part** au sens de cette règle
 * (`Boardgame::locationOf()` `#null` est un aveu), et une passive dont la source n'est pas posée
 * n'a rien à modifier.
 */
final readonly class SourceIsAtABattlefield implements BoardPredicate
{
    public function rule(): string
    {
        return '141.1.a.1';
    }

    public function label(): string
    {
        return 'is_at_battlefield';
    }

    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        if ($subject === null) {
            return false;
        }

        $location = $game->locationOf($subject);

        return $location !== null && str_starts_with($location, 'battlefield:');
    }
}
