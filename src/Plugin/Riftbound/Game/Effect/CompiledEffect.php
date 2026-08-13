<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

/**
 * **Ce qu'un Chain Item exécute quand il résout** (340.1, 359.3.d) — une suite ordonnée
 * d'instructions, et rien d'autre.
 *
 * <a id="ordre"></a>
 * ## L'ordre est celui de la carte, et il porte du sens
 *
 * 359.3.d : « *execute the game effect of the spell, **from top to bottom** of the rules text* ».
 * Un `sequence` du CardAst s'aplatit donc en plusieurs pas dans l'ordre du texte, jamais en un
 * ensemble — « Discard 2, then draw 2 » (359.3.e.11) ne dit pas la même chose dans l'autre sens.
 *
 * <a id="plat"></a>
 * ## Plat, et pas un arbre
 *
 * Le CardAst est un arbre ; ceci est une liste. Toute la structure conditionnelle du corpus
 * (`conditional`, `shortfall`, `optional`, `for_each`, `unless`…) est **hors périmètre de la
 * tranche**, donc rien à aplatir : `RiftboundEffectCompiler` refuse ces nœuds au lieu de les
 * approximer. Le jour où ils entrent, ils entrent comme structure ici — pas comme un champ
 * `condition` sur `EffectStep`, qui rendrait chaque handler responsable de la logique de la carte.
 */
final readonly class CompiledEffect
{
    /**
     * @param list<EffectStep> $steps dans l'ordre du texte (`#ordre`)
     */
    public function __construct(public array $steps)
    {
        if ($steps === []) {
            // Un sort sans instruction n'existe pas : le compilateur rend `null` quand il ne sait
            // pas compiler, et un `CompiledEffect` vide serait un troisième état qui résout à vide
            // en prétendant avoir suivi la carte.
            throw new \LogicException('Rule 359.3.d: a compiled effect with no instruction is not an effect.');
        }
    }
}
