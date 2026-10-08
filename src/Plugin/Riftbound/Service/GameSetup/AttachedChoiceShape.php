<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Effect\EffectStep;
use App\Plugin\Riftbound\Game\Effect\NamedChoice;
use App\Plugin\Riftbound\Game\Effect\NamedCopyInstruction;
use App\Plugin\Riftbound\Game\Effect\NameInstruction;
use App\Plugin\Riftbound\Game\Effect\NamingVocabulary;

/**
 * **718 / 477.1.b — « *As this is attached to a unit, choose another friendly unit. The equipped unit becomes
 * a copy of that unit for as long as this is attached to it* »** (`Shady Spectacles`, ven-137-166, task-204).
 *
 * ```
 * 718.     Attached is the state of a card being linked to another card in this way.
 * 718.1.   A card remains in this state until Detached.
 * 477.1.b. Copy effects are applied in this layer.
 * ```
 *
 * <a id="le-choix-a-lattache"></a>
 * ## Le choix se fait À L'ATTACHE, dans la résolution qui attache
 *
 * La grammaire écrit une passive (`static`, condition `is_attached`) dont le modificateur est une
 * `sequence` : un `choose` d'une unité amie autre que le porteur, puis un `become_copy_of` du porteur,
 * `while_attached`. « *As* » n'est pas une déclenchée : le choix se fait PENDANT que l'attache a lieu. Il
 * se pose donc dans la résolution de l'`[Equip]` qui attache la source (`compileAbility()` ajoute les deux
 * pas après l'`attach` de soi-même) : l'arrêt `naming` (`other_friendly_unit`, la valeur mémorisée sous la
 * clef de CETTE passive), puis la copie TENUE par la source ({@see NamedCopyInstruction},
 * `CopyOf` `#tant-que-attache`).
 *
 * Toute autre forme — un autre filtre, une autre durée, un autre geste — garde le refus `static:choose`.
 * Une attache par une AUTRE carte (« *attach it* », `[Weaponmaster]`) ne pose pas la question : seule
 * l'`[Equip]` de la carte elle-même l'ajoute (écart nommé de la task-204).
 */
final class AttachedChoiceShape
{
    private const BINDING_ROLE = 'target_binding';

    /** @param array<mixed> $ability */
    public static function reads(array $ability): bool
    {
        $condition = $ability['condition'] ?? null;
        $modifier = $ability['modifier'] ?? null;

        if (($ability['kind'] ?? null) !== 'static' || !is_array($condition) || !is_array($modifier)
            || ($condition['conditionId'] ?? null) !== 'is_attached'
            || ($condition['of']['reference']['role'] ?? null) !== 'self'
            || ($modifier['kind'] ?? null) !== 'sequence' || count($modifier['steps'] ?? []) !== 2
        ) {
            return false;
        }

        [$choose, $copy] = $modifier['steps'];

        return is_array($choose) && is_array($copy)
            && self::choosesAnotherFriendlyUnit($choose)
            && ($copy['operation'] ?? null) === 'become_copy_of'
            && ($copy['target']['reference']['role'] ?? null) === 'attached_to'
            && ($copy['copySource']['reference']['role'] ?? null) === self::BINDING_ROLE
            && ($copy['copySource']['reference']['targetBindingId'] ?? null) === ($choose['target']['bindingId'] ?? false)
            && ($copy['duration']['kind'] ?? null) === 'while_attached';
    }

    /**
     * `#le-choix-a-lattache` — les deux pas qu'une `[Equip]` de la carte ajoute après son `attach`, pour la
     * passive au rang `$abilityIndex`.
     *
     * @return list<EffectStep>
     */
    public static function stepsFor(AbilitySection $section, int $abilityIndex): array
    {
        $key = NamedChoice::keyOf($section, $abilityIndex);

        return [
            new EffectStep(new NameInstruction(NamingVocabulary::OtherFriendlyUnit, $key)),
            new EffectStep(new NamedCopyInstruction($key)),
        ];
    }

    /**
     * `#le-choix-a-lattache` — l'effet de cette capacité activée attache-t-il la SOURCE elle-même ?
     *
     * @param array<mixed> $ability
     */
    public static function attachesItself(array $ability): bool
    {
        $effect = $ability['effect'] ?? null;

        return is_array($effect) && ($effect['kind'] ?? null) === 'action' && ($effect['effectId'] ?? null) === 'attach'
            && ($effect['target']['determiner'] ?? null) === 'self';
    }

    /** @param array<mixed> $choose */
    private static function choosesAnotherFriendlyUnit(array $choose): bool
    {
        $target = $choose['target'] ?? null;
        $filter = is_array($target) ? ($target['filter'] ?? null) : null;

        if (($choose['kind'] ?? null) !== 'choose' || !is_array($filter) || !is_string($target['bindingId'] ?? null)) {
            return false;
        }

        foreach ($filter as $field => $value) {
            $expected = match ($field) {
                'cardTypeIds' => ['unit'],
                'controller' => 'friendly',
                'excludes' => ['role' => 'attached_to'],
                default => null,
            };

            if ($value !== $expected && !($expected === null && $value === [])) {
                return false;
            }
        }

        return ($target['determiner'] ?? null) === 'a';
    }
}
