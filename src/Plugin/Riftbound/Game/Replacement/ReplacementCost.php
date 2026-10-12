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
 * Trois composantes, les seules que le corpus écrive sous cette forme : des ressources du Rune Pool
 * (445.1), l'épuisement de la SOURCE (415), et le Kill d'une unité amie que le contrôleur choisit (204.3 dans
 * 371.2, task-229 : « *you may kill a friendly unit to … instead* », `Mordekaiser, Twice Slain`). Rien n'est
 * stocké : le coût se recompile de l'artefact, seule la DÉCISION du contrôleur voyage dans l'état — et, pour un
 * Kill, l'unité qu'elle nomme ({@see ReplacementChoices} `#une-decision-pas-un-cout`, schéma 1.105).
 */
final readonly class ReplacementCost
{
    public function __construct(
        public CardCost $resources,
        /** 415 — « *and exhaust me* » : la source du Replacement doit être prête, et s'épuise. */
        public bool $exhaustsSource = false,
        /**
         * <a id="tuer-une-unite-amie"></a>
         * **204.3 / 429 — « *kill a friendly unit* »** (task-229) : une unité que le contrôleur du Replacement
         * contrôle (740.1.a), tuée par une Kill Instruction (ses Deathknells partent, 370.2 ne s'y applique pas).
         * **La population EXCLUT la source et l'objet qui allait mourir** (⚖️ n°1 de la task-229, option A,
         * 359.3.e.11) : tuer ce qu'on sauve rendrait le corps sans objet, et une offre doit être vraie.
         */
        public bool $killsAFriendlyUnit = false,
    ) {
    }
}
