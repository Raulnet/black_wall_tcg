<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **356.4.b / 355.5 — « *This costs [2] less if you choose a Bird, Cat, Dog, or Poro* »** (`Undying Loyalty`,
 * task-205) : ce que l'instruction de RANG `$step` du sort a désigné à l'étape 2 répond à `$requirement`.
 *
 * ```
 * 355.5.   If a card requires you to specifically choose one or more Game Objects, that choice is made now.
 * 356.     3. Determine Total Cost.
 * 356.4.   Apply discounts.
 * ```
 *
 * Les remises s'appliquent à l'étape 3 (356, 356.4), APRÈS les choix de l'étape 2 (355) : la condition d'une remise
 * peut donc lire une cible déjà choisie, et seulement sur l'ITEM qui la porte (`ChainItem::firstDesignationByRank()`).
 * Sans item — l'offre, la carte encore en main —, rien n'est choisi : la remise ne s'applique pas, et la carte
 * est offerte au plus cher (`CostModifier` `#selon-ses-cibles`, la même stance).
 *
 * Le rang est celui de l'effet COMPILÉ, posé par le compilateur qui seul le connaît
 * (`CostModifierShape` `#la-condition-liee-en-avant`) : une valeur, jamais une liaison à résoudre ici.
 */
final readonly class StepDesignation
{
    public function __construct(
        public int $step,
        public TargetRequirement $requirement,
    ) {
        if ($step < 0) {
            throw new \LogicException('Rule 355.5: an instruction rank is never negative.');
        }
    }
}
