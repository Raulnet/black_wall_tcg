<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Replacement;

use App\Plugin\Riftbound\Game\CardInstance;

/**
 * **Le Replacement que la 370.2 a retenu pour CETTE mort-là** — la passive lue, plus la source
 * vivante qui la porte.
 *
 * ```
 * 370.2. A Replacement Effect can only be applied once to an event.
 * ```
 *
 * Deux objets et pas un, parce que les deux sont nécessaires et qu'aucun ne se dérive de l'autre :
 * {@see DeathReplacement} est ce que la **carte** imprime (lu par `cardId`, partagé par toutes ses
 * copies — 119), `$source` est l'**instance** qui l'applique, celle que `ReplacementObject::Source`
 * désigne et celle dont le contrôleur décide du camp (740.1.a).
 */
final readonly class ApplicableDeathReplacement
{
    public function __construct(
        public CardInstance $source,
        public DeathReplacement $replacement,
    ) {
    }
}
