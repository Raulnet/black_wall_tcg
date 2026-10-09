<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;

/**
 * **438.1.b / 364.3.a — « *While you control 7 or more runes, prevent all damage that enemy spells and abilities
 * would deal to me* »** (`Esteemed Hierophant`, task-194).
 *
 * ```
 * 438.1.b.   Prevent appears in statements that define an amount of damage and the source of the damage it will
 *            affect, as well as the timespan it will be relevant for.
 * 438.1.b.1.b. X can be "All," which specifies an infinite amount of damage.
 * 438.4.     Damage dealt to a Unit that has that all of that damage Prevented is not considered to have been dealt
 *            to it at all.
 * 364.3.a.   Conditional Passive Abilities can be recognized by the occurrence of "if" or "while" …
 * ```
 *
 * <a id="un-prevent-permanent"></a>
 * Un Prevent PERMANENT : la passive ne pose aucune entrée consommée (le Prevent de `DamagePrevention`
 * `#le-prochain-degat` en pose une) — elle est relue à chaque dégât, tant que sa source est sur le Board et que sa
 * condition (364.3.a) tient au moment du dégât. Montant « *all* » (438.1.b.1.b), source « *enemy spells and
 * abilities* » (un sort ou une capacité dont le contrôleur est un adversaire du contrôleur de l'unité, 418.6 : pas
 * le Combat), cible la source elle-même. Écrite pour X : la condition est lue par le lecteur d'existence
 * ({@see ExistenceConditionShape}) — tout compte, tout type —, absente elle vaut toujours.
 *
 * Le compilateur la lit pour la laisser passer, {@see RiftboundPrintedCharacteristics} pour la relire à chaque
 * dégât (`DamagePrevention` `#le-prevent-permanent`) — le MÊME lecteur. Toute autre forme refuse par son nom
 * (`static:prevent_damage:…`).
 */
final class SpellDamagePreventionShape
{
    private const PREFIX = 'static:prevent_damage';

    /** @param array<string, mixed> $ability */
    public static function isSpellDamagePrevention(array $ability): bool
    {
        $modifier = is_array($ability['modifier'] ?? null) ? $ability['modifier'] : [];

        return ($ability['kind'] ?? null) === 'static'
            && ($modifier['kind'] ?? null) === 'action'
            && ($modifier['effectId'] ?? null) === 'prevent_damage';
    }

    /**
     * La condition de la passive (364.3.a), ou `null` quand elle n'en porte aucune — elle vaut alors toujours.
     *
     * @param array<string, mixed> $ability
     *
     * @return array{0: BoardPredicate|null}
     *
     * @throws EffectNotCompilable
     */
    public static function read(array $ability, PrintedCharacteristics $printed): array
    {
        $modifier = is_array($ability['modifier'] ?? null) ? $ability['modifier'] : [];
        $target = is_array($modifier['target'] ?? null) ? $modifier['target'] : [];
        $reference = is_array($target['reference'] ?? null) ? $target['reference'] : [];

        // 438.1.b.1.b — « *all damage* » : aucun montant écrit.
        if (($modifier['amount'] ?? null) !== null) {
            throw self::refuse('amount');
        }

        // « *to me* » — la source elle-même.
        if (($reference['role'] ?? null) !== 'self') {
            throw self::refuse('target');
        }

        self::assertEnemySpellsAndAbilities($modifier['damageSource'] ?? null);

        $condition = $ability['condition'] ?? null;

        if ($condition === null) {
            return [null];
        }

        if (!is_array($condition) || !ExistenceConditionShape::reads($condition)) {
            throw self::refuse('condition:' . (is_array($condition) && is_string($condition['kind'] ?? null) ? $condition['kind'] : 'shape'));
        }

        try {
            return [ExistenceConditionShape::read($condition, $printed)];
        } catch (UnreadableExistence $refusal) {
            throw self::refuse('condition:' . $refusal->detail);
        }
    }

    /**
     * 418.6 — « *enemy spells and abilities* » : un sort ou une capacité, d'un adversaire, et rien d'autre.
     *
     * @throws EffectNotCompilable
     */
    private static function assertEnemySpellsAndAbilities(mixed $source): void
    {
        if (!is_array($source)) {
            throw self::refuse('source');
        }

        foreach ($source as $field => $value) {
            $expected = match ($field) {
                'cardTypeIds' => ['spell'],
                'controller' => 'enemy',
                'includesAbilities' => true,
                default => null,
            };

            if ($value !== $expected && $value !== [] && $value !== null) {
                throw self::refuse('source:' . (is_string($field) ? $field : 'malformed'));
            }
        }

        if (($source['controller'] ?? null) !== 'enemy' || ($source['includesAbilities'] ?? null) !== true
            || ($source['cardTypeIds'] ?? null) !== ['spell']
        ) {
            throw self::refuse('source');
        }
    }

    private static function refuse(string $detail): EffectNotCompilable
    {
        return new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, self::PREFIX . ':' . $detail);
    }
}
