<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

/**
 * **355.9.b / 359.3.e.14 — « *Deal 2 to an ENEMY unit here and 1 to all OTHER enemy units here* »**
 * (`Twisted Fate, Gambler`, branche `[Fury]`, task-162).
 *
 * La grammaire écrit « *other* » `excludes: {role: self}` — la source, la lecture juste de
 * « *another friendly unit* » (`TargetExclusion` `#deux-formes-un-champ`). Sur une population
 * **ENNEMIE**, elle est vide : la source n'est jamais l'ennemie de son contrôleur (740.1.b), donc
 * l'exclure n'exclut rien, et l'objet désigné juste avant prendrait les deux montants. La phrase
 * parle de CET objet : ce lecteur réécrit l'exclusion vers lui, la stance de
 * `RiftboundEffectCompiler` `#le-referent-est-une-designation`.
 *
 * <a id="la-forme-lue"></a>
 * **Une seule forme** : deux actions sœurs du MÊME `effectId`, la première désigne UN objet sans
 * liaison (`determiner: a`), la seconde porte sur `each` / `all` avec la même classification, le même
 * contrôleur `enemy` et les mêmes conditions, et `excludes: {role: self}`. La première reçoit une
 * liaison SYNTHÉTISÉE, la seconde l'exclut. Toute autre paire passe intacte. **Aucun schéma** : la
 * liaison est recompilée, jamais stockée.
 */
final class OtherThanTheDesignatedShape
{
    private const BINDING = '__other_than_';

    /**
     * @param list<mixed> $siblings
     *
     * @return list<mixed>
     */
    public static function rewrite(array $siblings): array
    {
        foreach ($siblings as $at => $first) {
            $second = $siblings[$at + 1] ?? null;

            if (!self::pairs($first, $second)) {
                continue;
            }

            $binding = self::BINDING . $at;
            $siblings[$at]['target']['bindingId'] = $binding;
            $siblings[$at + 1]['target']['filter']['excludes'] = ['role' => 'target_binding', 'targetBindingId' => $binding];
        }

        return array_values($siblings);
    }

    /**
     * <a id="sur-un-sort"></a>
     * **355.9.b — « *Deal 2 to a unit at a battlefield, then deal 2 to up to one OTHER unit* »**
     * (`Piercing Light`, task-164) : sur un SORT, « *other* » n'a pas la source pour référent — la
     * carte attend dans la zone de la Chain, à aucune Location du Board (`RiftboundEffectCompiler`
     * `#another-sur-un-sort`) —, donc il désigne l'objet de l'instruction SŒUR qui précède.
     *
     * **La forme est exacte** : deux actions sœurs du même `effectId`, la première désigne UN objet
     * sans liaison ni exclusion (`determiner: a`), la seconde porte `excludes: {role: self}`. Réservée
     * à la racine d'un sort : sur une capacité, la source EST un objet du Board et « *another* » la
     * désigne (`Ribbon Dancer`).
     */
    public static function rewriteOnASpell(mixed $effect): mixed
    {
        if (!is_array($effect) || ($effect['kind'] ?? null) !== 'sequence' || !is_array($effect['steps'] ?? null)) {
            return $effect;
        }

        $siblings = array_values($effect['steps']);

        foreach ($siblings as $at => $first) {
            $second = $siblings[$at + 1] ?? null;

            if (!is_array($first) || !is_array($second)
                || ($first['kind'] ?? null) !== 'action' || ($second['kind'] ?? null) !== 'action'
                || ($first['effectId'] ?? null) !== ($second['effectId'] ?? false)
                || ($first['target']['determiner'] ?? null) !== 'a'
                || ($first['target']['bindingId'] ?? null) !== null
                || ($first['target']['filter']['excludes'] ?? null) !== null
                || ($second['target']['filter']['excludes'] ?? null) !== ['role' => 'self']
            ) {
                continue;
            }

            $binding = self::BINDING . 'spell_' . $at;
            $siblings[$at]['target']['bindingId'] = $binding;
            $siblings[$at + 1]['target']['filter']['excludes'] = ['role' => 'target_binding', 'targetBindingId' => $binding];
        }

        $effect['steps'] = $siblings;

        return $effect;
    }

    private static function pairs(mixed $first, mixed $second): bool
    {
        if (!is_array($first) || !is_array($second)
            || ($first['kind'] ?? null) !== 'action' || ($second['kind'] ?? null) !== 'action'
            || ($first['effectId'] ?? null) !== ($second['effectId'] ?? false)
            || ($first['target']['determiner'] ?? null) !== 'a'
            || ($first['target']['bindingId'] ?? null) !== null
            || !in_array($second['target']['determiner'] ?? null, ['each', 'all'], true)
            || ($second['target']['filter']['excludes'] ?? null) !== ['role' => 'self']
        ) {
            return false;
        }

        $designated = is_array($first['target']['filter'] ?? null) ? $first['target']['filter'] : [];
        $rest = is_array($second['target']['filter'] ?? null) ? $second['target']['filter'] : [];
        unset($designated['excludes'], $rest['excludes']);

        return ($designated['controller'] ?? null) === 'enemy' && $designated == $rest
            && ($first['target']['zone'] ?? null) === ($second['target']['zone'] ?? null);
    }
}
