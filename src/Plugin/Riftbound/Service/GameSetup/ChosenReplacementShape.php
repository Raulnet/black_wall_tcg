<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Layers\ChosenInstruction;
use App\Plugin\Riftbound\Game\Layers\ChosenReplacement;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;

/**
 * **369.1 / 370.1.b / 355.9 — le lecteur UNIQUE d'un Replacement « *that chooses me* »** (`ChosenReplacement`
 * `#remplacer-ce-qui-me-choisit`, task-197), pour le compilateur et pour {@see RiftboundPrintedCharacteristics}.
 *
 * La forme lue est celle que la grammaire écrit : un `static` dont le `modifier` est un `replacement`, qui regarde
 * des événements arrivant à la SOURCE (`subject.object: self`), filtrés par un `matches_filter` sur la source de
 * l'événement — un sort ou une capacité (`includesAbilities`) qui CHOISIT la source (`targets_me`) —, et remplacés
 * par un `+N [M]` sur la source. La condition de la capacité est soit absente (363), soit le statut Empowered de la
 * source (828.1.c, `EmpoweredAbility`). **Toute autre forme refuse par son nom**, sous le préfixe que l'appelant
 * donne (`static:empowered:replacement:…`).
 */
final class ChosenReplacementShape
{
    private const PREFIX = 'static:replacement:chosen:';

    /**
     * @param array<string, mixed> $ability
     */
    public static function reads(array $ability): bool
    {
        $modifier = is_array($ability['modifier'] ?? null) ? $ability['modifier'] : [];
        $watched = is_array($modifier['watchedEvent'] ?? null) ? $modifier['watchedEvent'] : [];
        $filters = is_array($watched['filters'] ?? null) ? $watched['filters'] : [];
        $filter = is_array($filters[0] ?? null) ? $filters[0] : [];
        $named = is_array($filter['filter']['namedConditions'] ?? null) ? $filter['filter']['namedConditions'] : [];

        return ($ability['kind'] ?? null) === 'static'
            && ($modifier['kind'] ?? null) === 'replacement'
            && ($filter['kind'] ?? null) === 'matches_filter'
            && in_array('targets_me', $named, true);
    }

    /**
     * @param array<string, mixed> $ability
     *
     * @throws EffectNotCompilable
     */
    public static function read(array $ability): ChosenReplacement
    {
        $condition = $ability['condition'] ?? null;
        $requiresEmpowered = is_array($condition) && EmpoweredAbility::isDependentAbility($ability);

        if ($condition !== null && !$requiresEmpowered) {
            throw self::refuse('condition');
        }

        $modifier = is_array($ability['modifier'] ?? null) ? $ability['modifier'] : [];

        return new ChosenReplacement(
            self::instructionsIn(is_array($modifier['watchedEvent'] ?? null) ? $modifier['watchedEvent'] : []),
            self::increaseIn(is_array($modifier['replacement'] ?? null) ? $modifier['replacement'] : []),
            EffectDuration::Permanent,
            $requiresEmpowered,
        );
    }

    /**
     * @param array<string, mixed> $watched
     *
     * @return list<ChosenInstruction>
     *
     * @throws EffectNotCompilable
     */
    private static function instructionsIn(array $watched): array
    {
        $subject = is_array($watched['subject'] ?? null) ? $watched['subject'] : [];

        if (($subject['object'] ?? null) !== 'self' || ($subject['filter'] ?? null) !== null) {
            throw self::refuse('subject');
        }

        $filters = is_array($watched['filters'] ?? null) ? $watched['filters'] : [];
        $of = is_array($filters[0]['of'] ?? null) ? $filters[0]['of'] : [];
        $source = is_array($filters[0]['filter'] ?? null) ? $filters[0]['filter'] : [];

        // 355.9 — « *a spell or ability* » : un item de la Chain, quel que soit son contrôleur.
        if (count($filters) !== 1 || ($of['eventParam'] ?? null) !== 'source' || ($source['cardTypeIds'] ?? null) !== ['spell']
            || ($source['includesAbilities'] ?? null) !== true || ($source['controller'] ?? null) !== null
        ) {
            throw self::refuse('source');
        }

        $instructions = [];

        foreach (is_array($watched['events'] ?? null) ? $watched['events'] : [] as $event) {
            $instructions[] = ChosenInstruction::tryFrom(is_string($event) ? $event : '')
                ?? throw self::refuse('event:' . (is_string($event) ? $event : 'shape'));
        }

        if ($instructions === [] || (count($instructions) > 1 && ($watched['logic'] ?? null) !== 'or')) {
            throw self::refuse('events');
        }

        return $instructions;
    }

    /**
     * 479.4 — « *give me +N [M] instead* » : un modificateur arithmétique de Might, constant, sur la source.
     *
     * @param array<string, mixed> $replacement
     *
     * @throws EffectNotCompilable
     */
    private static function increaseIn(array $replacement): int
    {
        $target = is_array($replacement['target'] ?? null) ? $replacement['target'] : [];
        $amount = is_array($replacement['amount'] ?? null) ? $replacement['amount'] : [];
        $duration = is_array($replacement['duration'] ?? null) ? $replacement['duration'] : [];

        if (($replacement['kind'] ?? null) !== 'modifier' || ($replacement['operation'] ?? null) !== 'increase'
            || ($replacement['attribute'] ?? null) !== 'might' || ($target['determiner'] ?? null) !== 'self'
            || ($amount['kind'] ?? null) !== 'constant' || !is_int($amount['amount'] ?? null) || $amount['amount'] < 1
            || ($duration['kind'] ?? null) !== 'permanent'
        ) {
            throw self::refuse('replacement');
        }

        return $amount['amount'];
    }

    private static function refuse(string $detail): EffectNotCompilable
    {
        return new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, self::PREFIX . $detail);
    }
}
