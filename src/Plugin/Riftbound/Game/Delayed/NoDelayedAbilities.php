<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Delayed;

use App\Plugin\Riftbound\Game\Effect\DelayedInstruction;

/**
 * **Le lecteur d'un plateau DÉCLARÉ** — il ne rejoue rien, et c'est la réponse exacte.
 *
 * Le pendant de {@see \App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics} : un plateau monté
 * à la main n'a aucun artefact à recompiler, et rien n'y résout d'effet, donc aucune capacité
 * retardée ne peut y avoir été inscrite. Rendre `null` laisse ses deux lecteurs sous le défaut de la
 * règle — la 359.2.c/d pour l'entrée, le coût imprimé pour le prix.
 */
final readonly class NoDelayedAbilities implements DelayedAbilityReader
{
    public function read(DelayedAbility $entry): ?DelayedInstruction
    {
        return null;
    }
}
