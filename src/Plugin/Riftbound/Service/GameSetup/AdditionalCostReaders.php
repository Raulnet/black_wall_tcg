<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;

/**
 * **Les deux lecteurs du compilateur qu'{@see AdditionalCostShape} emprunte** (task-156).
 *
 * <a id="pourquoi-emprunter"></a>
 * ## Un namer statique, et deux formes qu'il ne sait pas lire seul
 *
 * Un coût additionnel qui DÉSIGNE (« *kill a friendly unit* », « *exhaust a friendly unit* ») décrit
 * sa population par un filtre, et un filtre se lit par le lecteur de cibles du compilateur
 * (`RiftboundEffectCompiler::requirement()`) ; sa conséquence (« *If you do, draw 1* ») est une
 * instruction, qui se lit par `flatten()`. Recopier l'un ou l'autre dans le namer ferait deux
 * lecteurs de la même forme (`#jamais-deux-listes`) ; les lui PRÊTER garde le namer unique
 * ({@see AdditionalCostShape} `#un-seul-lecteur`) : ce qu'il refuse n'est chiffré nulle part.
 *
 * **Sans lecteurs, les deux formes restent refusées par leur nom**, au caractère près — c'est ce que
 * rend un namer appelé sans compilateur (un test).
 */
final readonly class AdditionalCostReaders
{
    /**
     * @param \Closure(array<string, mixed>, string): ?TargetRequirement $designation la population
     *        d'une composante qui désigne (le nœud de la composante, son verbe), `null` si illisible
     * @param \Closure(array<string, mixed>): ?CompiledEffect $instruction la conséquence compilée,
     *        `null` si illisible ou si elle désigne (359.2.b ne peut pas s'arrêter)
     */
    public function __construct(
        public \Closure $designation,
        public \Closure $instruction,
    ) {
    }
}
