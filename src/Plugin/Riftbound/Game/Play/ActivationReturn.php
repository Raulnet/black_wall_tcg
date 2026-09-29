<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **356.2.a.1 / 124 — « *As an additional cost to play me, return a friendly gear to its owner's
 * hand* »**, la population qu'il fait désigner — task-165 (`Legion Quartermaster`).
 *
 * ```
 * 356.2.a.1. Some Additional Costs … are Mandatory, and must be paid to complete playing the card.
 *            They use the phrase "as an additional cost" and don't include the word "may."
 * 357.2.     In addition, pay any non-standard Cost summed in step 3 in any order.
 * 203.3.     If the game action associated with a Cost is impossible for any reason such that a
 *            player cannot perform it, then they cannot pay the Cost …
 * 355.10.c.  It is included only as part of a cost … e.g., "As an additional cost to play me, kill a
 *            friendly unit" doesn't target anything.
 * ```
 *
 * <a id="le-sixieme-qui-designe"></a>
 * ## Le SIXIÈME coût qui désigne, le quatrième sur le BOARD
 *
 * Après le recyclage, la défausse, le Kill ({@see ActivationKill}), le buff dépensé et l'épuisement
 * ({@see ActivationExhaust}), il désigne un **objet ami du Board** et le renvoie dans la main de son
 * PROPRIÉTAIRE — le geste unique du *bounce* ({@see \App\Plugin\Riftbound\Game\Action\ReturnToHand}).
 * Ce n'est pas une cible (355.10.c) : ni la 809 ni un « *can't be chosen* » ne s'y appliquent. Il
 * partage l'arrêt de la 1.44 ({@see SuspensionStage::ActivationCost}) : **aucun schéma ne monte**.
 */
final readonly class ActivationReturn
{
    public function __construct(
        public TargetRequirement $requirement,
    ) {
        if ($requirement->zone !== null) {
            throw new \LogicException('Rule 124: a Return cost designates an object on the board.');
        }
    }

    /**
     * **203.3 — au moins un objet ami est-il là ?** Le corpus n'en fait renvoyer qu'UN par coût.
     *
     * @param list<mixed> $eligible
     */
    public function payableWith(array $eligible): bool
    {
        return $eligible !== [];
    }
}
