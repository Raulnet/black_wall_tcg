<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

/**
 * **740.3.a / 466.1.a.2 / 370 — « *If a combat where you are the attacker ends in a TIE, recall ALL
 * units instead* »** (`Symbol of the Solari`, ogn-227-298, task-157).
 *
 * ```
 * 740.3.a.   A tie occurs when there are units controlled by different players located at a
 *            battlefield where combat is taking place during the step 3d of the combat cleanup.
 * 466.1.a.2. Insert "3d. Recall Attackers present at the Battlefield if Defenders are still present."
 * 370.1.b.   When a Replacement Effect applies, it replaces the qualifying event with one or more
 *            Game Actions or events …
 * 370.2.     A Replacement Effect can only be applied once to an event …
 * 455.       A Recall is when a Permanent is relocated from anywhere to its Base without it being a
 *            Move.
 * ```
 *
 * <a id="une-egalite-est-le-3d"></a>
 * ## Une égalité n'est pas une comparaison de Might
 *
 * La 740.3.a la définit par la PRÉSENCE : des unités de joueurs différents restent au Battlefield au
 * moment du 3d du Combat Cleanup — c'est-à-dire exactement la condition sous laquelle la 466.1.a.2
 * rappelle les Attackers (« *if Defenders are still present* »). Le rappel « des Attackers » est donc
 * l'événement que la passive REMPLACE, par le rappel de TOUTES les unités de ce Battlefield, et la
 * condition « *you are the attacker* » (464.2.c) se lit sur le contrôleur de la passive. Rien d'autre
 * qu'une lecture du plateau au 3d n'est nécessaire, donc aucun état n'est stocké.
 *
 * <a id="toutes-les-unites-du-combat"></a>
 * **« *ALL units* » est lu comme les unités du Battlefield du Combat**, et c'est un écart nommé : la
 * grammaire écrit « *recall each unit* » sans lieu ; la phrase oppose « *all units* » aux Attackers
 * que le 3d rappelle, au même endroit, et le rappel qu'elle remplace ne porte que sur ce Battlefield.
 *
 * Une seule forme est lue — celle de l'artefact, au nœud près ; toute autre garde le refus que
 * {@see PassiveAbility} lui donnait (`static:condition:…`).
 */
final class CombatTieReplacementShape
{
    private const PREFIX = 'static:tie_replacement';

    /**
     * Cette passive est-elle un remplacement du rappel du 3d ?
     *
     * @param array<string, mixed> $ability
     */
    public static function isTieReplacement(array $ability): bool
    {
        $modifier = $ability['modifier'] ?? null;

        if (($ability['kind'] ?? null) !== 'static' || !is_array($modifier) || ($modifier['kind'] ?? null) !== 'conditional') {
            return false;
        }

        $condition = is_array($modifier['condition'] ?? null) ? $modifier['condition'] : [];
        $conditions = ($condition['kind'] ?? null) === 'logical' && ($condition['op'] ?? null) === 'and'
            && is_array($condition['conditions'] ?? null) ? $condition['conditions'] : [];
        $named = array_map(
            static fn (mixed $c): ?string => is_array($c) && ($c['kind'] ?? null) === 'named'
                && ($c['of']['reference']['role'] ?? null) === 'controller' ? ($c['conditionId'] ?? null) : null,
            $conditions,
        );
        sort($named);

        return $named === ['combat_tied', 'is_attacker'];
    }

    /**
     * **La forme de ce qui est mis à la place** — « *recall ALL units* » —, ou un refus qui nomme ce
     * qu'elle demanderait d'autre.
     *
     * @param array<string, mixed> $ability
     *
     * @throws EffectNotCompilable
     */
    public static function assertReadable(array $ability): void
    {
        $modifier = is_array($ability['modifier'] ?? null) ? $ability['modifier'] : [];
        $then = is_array($modifier['then'] ?? null) ? $modifier['then'] : [];
        $target = is_array($then['target'] ?? null) ? $then['target'] : [];
        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];
        $rest = array_filter(
            $filter,
            static fn (mixed $value, string $key): bool => $key !== 'cardTypeIds' && $value !== null && $value !== [],
            \ARRAY_FILTER_USE_BOTH,
        );

        if (($modifier['else'] ?? null) !== null) {
            throw self::refuse('else');
        }

        if (($then['kind'] ?? null) !== 'action' || ($then['effectId'] ?? null) !== 'recall') {
            throw self::refuse('then:' . (is_string($then['effectId'] ?? null) ? $then['effectId'] : 'shape'));
        }

        if (($target['determiner'] ?? null) !== 'each' || ($filter['cardTypeIds'] ?? null) !== ['unit']
            || $rest !== [] || ($target['zone'] ?? null) !== null || ($target['reference'] ?? null) !== null
        ) {
            throw self::refuse('then:target');
        }
    }

    private static function refuse(string $detail): EffectNotCompilable
    {
        return new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, self::PREFIX . ':' . $detail);
    }
}
