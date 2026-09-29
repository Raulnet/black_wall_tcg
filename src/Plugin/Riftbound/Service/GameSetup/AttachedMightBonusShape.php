<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

/**
 * **137.1 / 137.3 / 477.3.d — « *Each Equipment attached to me gives double its base Might bonus* »**
 * (`Gearhead`, sfd-068-221, task-166).
 *
 * ```
 * 137.1.   Some cards have a Might Bonus in their lower right corner, expressed as an operator plus
 *          an integer.
 * 137.3.   A card's Might Bonus modulates the Might of the card to which the card that has the
 *          Might Bonus is Attached.
 * 477.3.d. Might Bonuses of Attached cards are applied in this layer.
 * 718.4.   While in this state, the card's Might Bonus modulates the Top-Most Card's Might by the
 *          value listed.
 * ```
 *
 * <a id="un-facteur-sur-un-terme"></a>
 * ## Un FACTEUR posé sur un seul terme de la couche arithmétique, jamais un doublement de la Might
 *
 * « *base Might bonus* » est la valeur IMPRIMÉE (137.1), et c'est la contribution de chaque attaché
 * que la passive double : `LayersResolver` somme les Might Bonus de la 477.3.d, et la passive
 * multiplie ce terme-là par deux — les autres termes de la couche ne bougent pas. Ce n'est pas
 * l'action Double de la 432 (qui augmente un attribut de sa valeur COURANTE, pour une durée) : rien
 * n'est posé, la passive se relit à chaque calcul (363), et une Gearhead qui quitte le Board cesse de
 * doubler sans qu'aucun chemin ait à défaire quoi que ce soit.
 *
 * **Une seule forme est lue**, celle que le corpus écrit une fois : sans condition, sur « *each
 * Equipment attached to me* ». Toute autre garde un refus nommé.
 */
final class AttachedMightBonusShape
{
    private const PREFIX = 'static:attached_might_bonus';

    /** Le facteur de la seule forme lue — « *double* ». */
    private const DOUBLE = 2;

    /** @param array<string, mixed> $ability */
    public static function isAttachedMightBonus(array $ability): bool
    {
        $modifier = $ability['modifier'] ?? null;

        return ($ability['kind'] ?? null) === 'static'
            && is_array($modifier)
            && ($modifier['operation'] ?? null) === 'double_attribute'
            && ($modifier['attribute'] ?? null) === 'might_bonus';
    }

    /**
     * Le facteur que la passive applique au Might Bonus de chacun de ses attachés, ou un refus qui
     * nomme ce qu'elle demanderait d'autre.
     *
     * @param array<string, mixed> $ability
     *
     * @throws EffectNotCompilable
     */
    public static function factorIn(array $ability): int
    {
        $modifier = is_array($ability['modifier'] ?? null) ? $ability['modifier'] : [];
        $target = is_array($modifier['target'] ?? null) ? $modifier['target'] : [];
        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];
        $duration = is_array($modifier['duration'] ?? null) ? $modifier['duration'] : [];

        if (($ability['condition'] ?? null) !== null) {
            throw self::refuse('condition');
        }

        if (($duration['kind'] ?? null) !== 'permanent' || ($duration['condition'] ?? null) !== null) {
            throw self::refuse('duration');
        }

        if (($target['determiner'] ?? null) !== 'each' || ($target['zone'] ?? null) !== null
            || ($target['reference'] ?? null) !== null
        ) {
            throw self::refuse('target');
        }

        // 718.4 / 133.8.a — « *Each Equipment attached to me* » : les cartes attachées à la source.
        // Un Might Bonus ne se lit que sur une carte ATTACHÉE (137.3), donc le tag ne restreint rien
        // de plus que ce que la 477.3.d somme déjà ; il est exigé pour que la forme lue soit exacte.
        foreach ($filter as $field => $value) {
            $expected = match ($field) {
                'tags' => ['Equipment'],
                'namedConditions' => ['is_attached_to_me'],
                default => null,
            };

            if ($value !== $expected && $value !== null && $value !== []) {
                throw self::refuse('target:filter:' . (is_string($field) ? $field : 'shape'));
            }
        }

        if (($filter['tags'] ?? null) !== ['Equipment'] || ($filter['namedConditions'] ?? null) !== ['is_attached_to_me']) {
            throw self::refuse('target:filter');
        }

        return self::DOUBLE;
    }

    private static function refuse(string $detail): EffectNotCompilable
    {
        return new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, self::PREFIX . ':' . $detail);
    }
}
