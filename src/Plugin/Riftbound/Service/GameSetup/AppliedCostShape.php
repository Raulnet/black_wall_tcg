<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

/**
 * **204.4 — un COÛT APPLIQUÉ à une Game Action** (task-184, `Mageseeker Investigator`).
 *
 * ```
 * 204.4.   Applied Costs: These Costs are applied to one or more Game Actions, and typically take
 *          the form of a passive ability with a Cost within Instructions preceded by "must."
 * 204.4.b. Applied Costs are paid as the Game Action is performed. …
 * 204.4.c. If a player can't pay or chooses not to pay the Applied Cost, they cannot perform the
 *          associated Game Action.
 * 144.3.   Players may perform multiple Units' standard move simultaneously. This is treated as
 *          one game action performed on multiple Units.
 * ```
 *
 * <a id="une-action-que-le-moteur-noffre-pas"></a>
 * ## Un coût appliqué à une action que ce moteur n'offre pas ne se paie jamais
 *
 * Le coût est LIÉ à son action (204.4.a) : il n'est dû que lorsque cette action est accomplie. Ce
 * lecteur ne connaît qu'une action, et c'est la seule qu'il sache taire sans mentir — le **Move
 * SIMULTANÉ** de la 144.3, que `StandardMove` écarte nommément (`#ecarte`) : chaque unité bouge par
 * sa propre action, ce qui est moins que la règle et jamais faux. Aucun joueur de ce moteur ne
 * déplace donc plusieurs unités « *at the same time* », et le coût n'a jamais d'occasion d'être
 * dû — la stance du cas 1 de `#grain-action` (une capacité inerte par vacuité), pour un coût au lieu
 * d'un déclencheur. Le jour où la 144.3 aura un identifiant d'action à plusieurs instances, ce
 * lecteur devra rendre le coût à son site au lieu de le taire : la garde est ici, et c'est elle qui
 * rougira (`RiftboundEffectCompiler` lit `isAppliedCost()` avant toute passive).
 *
 * **Tout autre coût appliqué garde un refus nommé** — `static:applied_cost:{action}`, ou `:single`
 * pour un Move qui ne serait pas simultané : celui-là, le moteur l'offre, et le taire laisserait
 * jouer gratuitement ce que la carte taxe.
 */
final class AppliedCostShape
{
    public const PREFIX = 'static:applied_cost:';

    /** @param array<string, mixed> $ability */
    public static function isAppliedCost(array $ability): bool
    {
        $modifier = $ability['modifier'] ?? null;

        return is_array($modifier) && ($modifier['kind'] ?? null) === 'applied_cost';
    }

    /**
     * Vérifie que le coût porte sur une action que ce moteur n'accomplit jamais, ou refuse par son nom.
     *
     * @param array<string, mixed> $ability
     *
     * @throws EffectNotCompilable
     */
    public static function assertInert(array $ability): void
    {
        $modifier = is_array($ability['modifier'] ?? null) ? $ability['modifier'] : [];
        $action = is_array($modifier['action'] ?? null) ? $modifier['action'] : [];
        $kind = is_string($action['kind'] ?? null) ? $action['kind'] : 'none';

        if ($kind !== 'move') {
            throw self::refuse($kind);
        }

        if (($action['simultaneous'] ?? null) !== true) {
            throw self::refuse('move:single');
        }

        if (($ability['condition'] ?? null) !== null) {
            throw self::refuse('condition');
        }
    }

    private static function refuse(string $detail): EffectNotCompilable
    {
        return new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, self::PREFIX . $detail);
    }
}
