<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **445.1 / 357.1 — « *If you've spent at least [A][A] this turn* »** (`Sivir, Mercenary`, task-168) :
 * le Power que le contrôleur a RETIRÉ de son Rune Pool depuis le début du tour, tous domaines
 * confondus, pour quoi que ce soit.
 *
 * ```
 * 445.1. Paying a resource is the act of removing that resource from your Rune Pool.
 * 167.   (le Rune Pool se vide ; ce qui en a été dépensé reste un fait du tour)
 * ```
 *
 * Le compte est tenu par le joueur au seul geste qui retire du Power ({@see \App\Plugin\Riftbound\Game\Player}
 * `#le-power-depense`) et remis à zéro avec le registre du tour (schéma 1.72,
 * [ADR 0106](../../../../../../docs/adr/0106-schema-1-72-le-power-depense-ce-tour.md)). **Elle ne lit
 * aucune Might**, donc elle peut porter la condition d'une passive sans relancer la 478.
 */
final readonly class PowerSpentThisTurn implements BoardPredicate
{
    public function __construct(
        private StatComparison $comparison,
        private int $quantity,
    ) {
    }

    public function rule(): string
    {
        return '444.1';
    }

    public function label(): string
    {
        return 'power_spent_this_turn';
    }

    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        return $this->comparison->satisfiedBy($game->player($seatIndex)->powerSpentThisTurn(), $this->quantity);
    }
}
