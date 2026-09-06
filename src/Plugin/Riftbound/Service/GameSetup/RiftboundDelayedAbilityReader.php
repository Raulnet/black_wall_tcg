<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Delayed\DelayedAbility;
use App\Plugin\Riftbound\Game\Delayed\DelayedAbilityReader;
use App\Plugin\Riftbound\Game\Effect\DelayedInstruction;

/**
 * **390 — rejouer l'effet d'une capacité retardée depuis son artefact** (⚖️ n°1 de la task-86).
 *
 * Trois lignes de code et une décision : ce qui est stocké est une **recette**, jamais un
 * `CompiledEffect`, et une compilation est une **fonction pure** de (`cardId`, section, rang de
 * capacité, choix figés) — donc rejouer rend exactement le nœud que la résolution avait lu.
 *
 * @see RiftboundEffectCompiler::delayedAt() le rejeu lui-même, `#rejouer-une-retardee`
 */
final readonly class RiftboundDelayedAbilityReader implements DelayedAbilityReader
{
    public function __construct(private RiftboundEffectCompiler $effects)
    {
    }

    public function read(DelayedAbility $entry): ?DelayedInstruction
    {
        return $this->effects->delayedAt($entry->address, $entry->stepIndex);
    }
}
