<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;
use App\Plugin\Riftbound\Game\Play\CardCost;

/**
 * **356.1.a / 366.2.a — un coût qui REMPLACE l'imprimé depuis la main, ouvert par un fait du tour** (task-206,
 * `Jhin, Meticulous Killer` : « *If you've spent [4] or more to play a spell this turn, you may play me for
 * [Mind].* »).
 *
 * ```
 * 356.1.a. If an ability or instruction allows you to play a card "for [Cost]", replace the card's Base Costs
 *          with [Cost].
 * 366.2.a. These apply at all times in any zone from which the card with the ability can be played.
 * ```
 *
 * La condition est lue par le lecteur qui la lit déjà ailleurs (`ComparisonConditionShape`, la somme du registre
 * du tour de la task-131) : la même phrase sur `Prepared Neophyte` et sur `Jhin` ne se lit pas de deux façons.
 * L'offre la relit à chaque question et en fait une SECONDE forme de la même instance
 * ({@see \App\Plugin\Riftbound\Game\Play\AlternatePlayCost::OpenedThisTurn}).
 */
final readonly class OpenedAlternateCost
{
    public function __construct(
        public CardCost $cost,
        public BoardPredicate $condition,
    ) {
    }
}
