<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **304 — « *If it's your turn* »** (`Rogue Assassin`, task-200) : le joueur qui résout est-il le Turn
 * Player ?
 *
 * ```
 * 304. The Turn Player is the player taking the current turn.
 * ```
 *
 * Le siège est celui de la résolution (« *your* » : le contrôleur de la capacité, 740.1.a), jamais le
 * contrôleur d'un objet désigné. Une `[Action]` s'active hors de son tour en Showdown (806.1.c.2) :
 * c'est exactement le cas que la condition écarte.
 */
final readonly class ItIsYourTurn implements BoardPredicate
{
    public function rule(): string
    {
        return '304';
    }

    public function label(): string
    {
        return 'is_your_turn';
    }

    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        return $game->turnPlayerIndex() === $seatIndex;
    }
}
