<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

/**
 * **355.3 — un `choice` NICHÉ dans une séquence est un choix de MODE de l'effet entier** (task-164,
 * `Angle Shot` : « *Choose a unit and an Equipment … Attach that Equipment to that unit OR detach
 * that Equipment from that unit. Draw 1.* »).
 *
 * <a id="distribuer"></a>
 * ## « A, puis (B ou C), puis D » est « (A, B, D) ou (A, C, D) »
 *
 * Le mode se choisit à l'annonce (355.3), avant les cibles, et la branche retenue prend la place de
 * l'effet ENTIER (`RiftboundEffectCompiler` `#modes`). Distribuer la séquence sur les modes fait donc
 * d'un `choice` niché un `choice` de racine sans rien lui ajouter : chaque mode devient la séquence
 * complète où la branche remplace le nœud, et les rangs se lisent sur l'effet retenu, jamais sur un
 * effet dont le mode serait encore ouvert — ce qui était la raison du refus `choice:nested`.
 *
 * **Une seule forme** : une `sequence` de racine qui porte UN `choice` parmi ses pas directs. Deux
 * `choice` demanderaient un produit de modes (deux questions de la 355.3), et restent refusés par
 * leur nom. Aucun schéma : le nœud est recomposé à chaque compilation.
 */
final class NestedChoiceShape
{
    /**
     * @return mixed le nœud dont le `choice` est remonté à la racine, ou le nœud reçu
     */
    public static function distribute(mixed $node): mixed
    {
        if (!is_array($node) || ($node['kind'] ?? null) !== 'sequence' || !is_array($node['steps'] ?? null)) {
            return $node;
        }

        $steps = array_values($node['steps']);
        $at = null;

        foreach ($steps as $index => $step) {
            if (is_array($step) && ($step['kind'] ?? null) === 'choice') {
                if ($at !== null) {
                    return $node;
                }

                $at = $index;
            }
        }

        if ($at === null || !is_array($steps[$at]['modes'] ?? null)) {
            return $node;
        }

        $choice = $steps[$at];
        $choice['modes'] = array_map(
            static fn (mixed $mode): array => [
                'kind' => 'sequence',
                'steps' => [...array_slice($steps, 0, $at), $mode, ...array_slice($steps, $at + 1)],
            ],
            array_values($choice['modes']),
        );

        return $choice;
    }
}
