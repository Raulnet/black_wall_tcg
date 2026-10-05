<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **419.1.a / 811.3 — « *If you played this from your hand* »** (`Back Off`, unl-042-219, task-180).
 *
 * ```
 * 811.3.   Instead of being hidden, a card with Hidden may be played for its cost as normal, at its
 *          normal timing with no restrictions on targeting.
 * 811.1.c.3. Playing a card from facedown (or "from Hidden") does open a chain.
 * ```
 *
 * La zone d'où la carte est partie est un fait de son Chain Item (`ChainItem` `#origin`, schéma
 * 1.14), posé au jeu et relu tant que l'item est sur la Chain — c'est-à-dire pendant toute sa
 * résolution (359.3.d le retire après). Rien n'est compté ni stocké de plus : le sujet est la
 * SOURCE de l'effet qui résout, et l'item se retrouve par son instance.
 *
 * Un sujet absent, ou une carte que la Chain ne porte plus, répond `false` — la question ne se pose
 * que sur un sort en cours de résolution, et « je ne sais pas d'où il vient » n'est pas « de la
 * main ».
 */
final readonly class SourceWasPlayedFromHand implements BoardPredicate
{
    public function rule(): string
    {
        return '419.1.a';
    }

    public function label(): string
    {
        return 'was_played_from_hand';
    }

    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        if ($subject === null) {
            return false;
        }

        foreach ($game->chain()->items() as $item) {
            if ($item->instanceId === $subject) {
                return $item->origin === ZoneId::Hand;
            }
        }

        return false;
    }
}
