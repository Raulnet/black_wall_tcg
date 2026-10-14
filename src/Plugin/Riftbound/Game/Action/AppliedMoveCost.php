<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Play\CardCost;

/**
 * **204.4 — un coût APPLIQUÉ au Move vers le Battlefield de sa source** (task-229, `Gravity Field` : « *Opponents must
 * pay [1][A] to move one or more units to this battlefield* »), lu de l'artefact par
 * {@see \App\Plugin\Riftbound\Service\GameSetup\AppliedCostShape}.
 *
 * ```
 * 204.4.   Applied Costs: These Costs are applied to one or more Game Actions …
 * 204.4.a. The associated Game Action is the linked Effect for the Cost.
 * 204.4.b. Applied Costs are paid as the Game Action is performed. They do not use the chain …
 * 204.4.c. If a player can't pay or chooses not to pay the Applied Cost, they cannot perform the associated Game Action.
 * ```
 *
 * Ce que la carte écrit et que cet objet ne porte PAS, parce que c'est la seule forme qu'il connaisse : le payeur est
 * un ADVERSAIRE du contrôleur de la source (740.1.b), la Game Action est un Move d'une ou plusieurs unités, la
 * destination est la Location de la source (830.1.b.1, relue à chaque question — 363). Rien n'est stocké : le coût
 * se relit des caractéristiques imprimées ({@see AppliedMoveCosts} `#rien-nest-stocke`).
 */
final readonly class AppliedMoveCost
{
    public function __construct(
        /** 445.1 — les ressources que le payeur retire de son Rune Pool. */
        public CardCost $cost,
        /**
         * <a id="par-unite-au-dela-de-la-premiere"></a>
         * **144.3 — « *for each unit beyond the first to move multiple units … at the same time* »** (`Mageseeker
         * Investigator`, task-232) : le coût n'est dû que par un Move SIMULTANÉ, une fois par unité au-delà de la
         * première ({@see AppliedMoveCosts::taxOn()}). `false` : une fois par Move, quel que soit le nombre d'unités
         * (« *one or more units* », `Gravity Field`).
         */
        public bool $perUnitBeyondFirst = false,
    ) {
    }
}
