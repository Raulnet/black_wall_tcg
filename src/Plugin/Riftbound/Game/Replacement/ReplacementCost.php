<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Replacement;

use App\Plugin\Riftbound\Game\Play\CardCost;

/**
 * **371.2 — ce qu'un Replacement OPTIONNEL fait payer pour s'appliquer** (task-160, schéma 1.67) :
 * « *you may pay [A] and exhaust me to … instead* » (`The Boss`), « *you may pay [Fury] to … instead* »
 * (`Unlicensed Armory`).
 *
 * ```
 * 371.2.   If the Replacement Effect says a player "may" apply the Replacement Effect, the player has
 *          the choice of whether or not to apply it.
 * 371.2.a. When an event the Replacement Effect could apply to occurs, the player who controls the
 *          Replacement Effect may choose to apply it to the event.
 * ```
 *
 * Deux composantes, les seules que le corpus écrive sous cette forme : des ressources du Rune Pool
 * (445.1) et l'épuisement de la SOURCE (415). Rien n'est stocké : le coût se recompile de
 * l'artefact, seule la DÉCISION du contrôleur voyage dans l'état
 * ({@see ReplacementChoices} `#une-decision-pas-un-cout`).
 */
final readonly class ReplacementCost
{
    public function __construct(
        public CardCost $resources,
        /** 415 — « *and exhaust me* » : la source du Replacement doit être prête, et s'épuise. */
        public bool $exhaustsSource = false,
    ) {
    }
}
