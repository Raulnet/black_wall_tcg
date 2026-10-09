<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Play\TargetState;

/**
 * **« *[Stun] an attacking enemy unit. If it's ALREADY stunned, return it to its owner's hand
 * INSTEAD* »** (task-183, `Existential Dread`) — un remplacement choisi par l'ÉTAT de la cible.
 *
 * ```
 * 369.1.     A Replacement Effect can usually be identified by the presence of the terms "as,"
 *            "would," or "instead."
 * 424.1.a.1. A Stunned Unit can not be Stunned again.
 * 359.3.e.14. Some instructions may reference Game Objects affected by … other instructions in a
 *             card.
 * ```
 *
 * <a id="avant-et-non-apres"></a>
 * ## « *Already* » se lit AVANT l'instruction qu'il remplace
 *
 * La fusion d'un « *instead* » ({@see RiftboundEffectCompiler} `#replaces-previous`) ne sait choisir
 * qu'un NOMBRE pour le même effet ; ici la branche fait AUTRE CHOSE (un renvoi en main, pas un Stun)
 * et sa condition porte sur l'état que l'instruction remplacée aurait posé. Lue après le Stun, elle
 * serait toujours vraie. C'est donc un choix entre deux instructions, tranché par l'état de la cible
 * au moment de la résolution — la forme de « *If it is stunned, kill it. Otherwise, stun it* »
 * (`Solari Chief`, `#letat-dune-cible`).
 *
 * La réécriture se fait sur l'artefact : l'instruction remplacée devient une désignation (la cible
 * reste choisie à l'étape 2, 355.5), puis un `conditional` dont l'`else` est l'instruction d'origine
 * redite sur la liaison. Seule cette forme est réécrite — un état de la 424 / 415 lu sur la liaison
 * de l'instruction d'avant, et une branche qui la redit ; tout autre « *instead* » garde son chemin.
 *
 * <a id="un-modificateur-a-la-place"></a>
 * **La branche peut être un modificateur** (task-210, `Iridescent Avian` : « *[Buff] a unit. If it's already buffed,
 * give it +2 [M] this turn instead* », 427.1.b.1) : « *already buffed* » est lu AVANT le Buff — c'est lui qu'il remplace
 * (427.1.c écrit la forme inverse, « *if it was buffed this way* », lue après).
 */
final class InsteadOnTheTargetStateShape
{
    /**
     * @param list<mixed> $siblings les nœuds d'une séquence
     *
     * @return list<mixed>
     */
    public static function rewrite(array $siblings): array
    {
        foreach ($siblings as $rank => $node) {
            $next = $siblings[$rank + 1] ?? null;

            if (!is_array($node) || !is_array($next) || !self::readsTheStateOfIts($node, $next)) {
                continue;
            }

            $binding = $node['target']['bindingId'];
            $siblings[$rank] = ['kind' => 'choose', 'target' => $node['target']];
            $node['target'] = [
                'bindingId' => null,
                'determiner' => 'self',
                'quantity' => null,
                'filter' => [],
                'zone' => null,
                'reference' => ['role' => 'target_binding', 'targetBindingId' => $binding],
            ];
            unset($next['replacesPrevious']);
            $next['else'] = $node;
            $siblings[$rank + 1] = $next;
        }

        return $siblings;
    }

    /**
     * @param array<mixed> $node
     * @param array<mixed> $next
     */
    private static function readsTheStateOfIts(array $node, array $next): bool
    {
        $binding = $node['target']['bindingId'] ?? null;
        $condition = is_array($next['condition'] ?? null) ? $next['condition'] : [];
        $then = is_array($next['then'] ?? null) ? $next['then'] : [];
        $thenKind = $then['kind'] ?? null;

        return ($node['kind'] ?? null) === 'action' && is_string($binding)
            && ($node['target']['reference'] ?? null) === null
            && ($next['kind'] ?? null) === 'conditional' && ($next['replacesPrevious'] ?? false) === true
            && ($next['else'] ?? null) === null
            && ($condition['kind'] ?? null) === 'named'
            && is_string($condition['conditionId'] ?? null) && TargetState::tryFrom($condition['conditionId']) !== null
            && ($condition['of']['reference']['role'] ?? null) === 'target_binding'
            && ($condition['of']['reference']['targetBindingId'] ?? null) === $binding
            // 427.1.b.1 (task-210) — « *[Buff] a unit. If it's already buffed, give it +2 [M] this turn instead* »
            // (`Iridescent Avian`) : la branche peut être un MODIFICATEUR, une autre sorte d'instruction redite sur la
            // même liaison (`#un-modificateur-a-la-place`).
            && in_array($thenKind, ['action', 'modifier'], true)
            && ($thenKind === 'modifier' || ($then['effectId'] ?? null) !== ($node['effectId'] ?? null))
            && ($then['target']['reference']['targetBindingId'] ?? null) === $binding;
    }
}
