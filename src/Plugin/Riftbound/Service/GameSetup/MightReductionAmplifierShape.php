<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Layers\MightReductionAmplifier;

/**
 * **369.1 / 370.1.b / 355.9 — le lecteur UNIQUE d'un amplificateur de -[M]** ({@see MightReductionAmplifier}
 * `#amplifier-un-moins`, task-207), pour le compilateur et pour {@see RiftboundPrintedCharacteristics}.
 *
 * La forme lue est celle que la grammaire écrit (`stat_grant_amplifier`, un seul occupant au corpus — `Mel, Newly
 * Awakened` ×2) : des SOURCES qui sont les items que le contrôleur de la carte contrôle (`cardTypeIds: [spell]`,
 * `controller: friendly`, `includesAbilities`), la Might, la direction `decrease`, un montant constant, et
 * l'objet « *a unit it chooses* » (`determiner: a`, une Unit, 355.9). **Toute autre forme refuse par son nom**,
 * sous le préfixe que l'appelant donne : une direction `increase` dirait une autre phrase, un `each` une
 * population que la carte ne choisit pas.
 */
final class MightReductionAmplifierShape
{
    public const KIND = 'stat_grant_amplifier';

    private const PREFIX = 'amplifier:';

    /**
     * @param array<string, mixed> $step
     */
    public static function reads(array $step): bool
    {
        return ($step['kind'] ?? null) === self::KIND;
    }

    /**
     * @param array<string, mixed> $step
     *
     * @throws EffectNotCompilable
     */
    public static function read(array $step, string $prefix, bool $requiresEmpowered): MightReductionAmplifier
    {
        $sources = is_array($step['sources'] ?? null) ? $step['sources'] : [];
        $amount = is_array($step['additionalAmount'] ?? null) ? $step['additionalAmount'] : [];

        if (($sources['cardTypeIds'] ?? null) !== ['spell'] || ($sources['controller'] ?? null) !== 'friendly'
            || !self::onlyReads($sources, ['cardTypeIds', 'controller', 'includesAbilities'])
        ) {
            throw self::refuse($prefix, 'sources');
        }

        if (($step['attribute'] ?? null) !== 'might' || ($step['direction'] ?? null) !== 'decrease') {
            throw self::refuse($prefix, 'direction');
        }

        if (($amount['kind'] ?? null) !== 'constant' || !is_int($amount['amount'] ?? null) || $amount['amount'] < 1) {
            throw self::refuse($prefix, 'amount');
        }

        self::assertChosenUnit(is_array($step['affecting'] ?? null) ? $step['affecting'] : [], $prefix);

        return new MightReductionAmplifier(
            $amount['amount'],
            ($sources['includesAbilities'] ?? null) === true,
            $requiresEmpowered,
        );
    }

    /**
     * 355.9 — « *a unit it chooses* » : une désignation (`a`), une Unit, rien d'autre.
     *
     * @param array<string, mixed> $affecting
     *
     * @throws EffectNotCompilable
     */
    private static function assertChosenUnit(array $affecting, string $prefix): void
    {
        $filter = is_array($affecting['filter'] ?? null) ? $affecting['filter'] : [];

        if (($affecting['determiner'] ?? null) !== 'a' || ($filter['cardTypeIds'] ?? null) !== ['unit']
            || ($affecting['zone'] ?? null) !== null || ($affecting['reference'] ?? null) !== null
            || ($affecting['quantity'] ?? null) !== null || !self::onlyReads($filter, ['cardTypeIds'])
        ) {
            throw self::refuse($prefix, 'affecting');
        }
    }

    /**
     * @param array<string, mixed> $filter
     * @param list<string>         $read
     */
    private static function onlyReads(array $filter, array $read): bool
    {
        foreach ($filter as $field => $value) {
            if (!in_array($field, $read, true) && $value !== null && $value !== [] && $value !== false) {
                return false;
            }
        }

        return true;
    }

    private static function refuse(string $prefix, string $detail): EffectNotCompilable
    {
        return new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, $prefix . self::PREFIX . $detail);
    }
}
