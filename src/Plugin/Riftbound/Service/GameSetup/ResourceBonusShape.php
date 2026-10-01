<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Layers\ResourceBonus;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;

/**
 * **Ce qu'un nœud `resource_bonus_modifier` du CardAst dit** (`Chem-Baroness`, task-170) — le lecteur
 * unique, partagé par le compilateur (accepter ou refuser par le nom) et par
 * `RiftboundPrintedCharacteristics::resourceBonuses()` (appliquer). La forme de {@see BonusDamageShape}.
 *
 * Une seule carte au corpus : « *While your score is within 3 points of the Victory Score, your Gold
 * [Add] an additional [1]* ». Chaque champ est lu ET refusé quand il dit autre chose — une condition
 * hors de `within_range`, un filtre qui ne soit ni un tag ni un camp, un montant non constant.
 */
final class ResourceBonusShape
{
    private const PREFIX = 'resource_bonus';

    /** @param array<string, mixed> $ability */
    public static function isResourceBonus(array $ability): bool
    {
        $modifier = $ability['modifier'] ?? null;

        return is_array($modifier) && ($modifier['kind'] ?? null) === 'resource_bonus_modifier';
    }

    /**
     * @param array<string, mixed> $ability
     *
     * @throws EffectNotCompilable
     */
    public static function read(array $ability, PrintedCharacteristics $printed, ?RiftboundTokenIdentity $tokens): ResourceBonus
    {
        $modifier = is_array($ability['modifier'] ?? null) ? $ability['modifier'] : [];
        $amount = is_array($modifier['amount'] ?? null) ? $modifier['amount'] : [];
        $resource = $modifier['resource'] ?? null;

        if (($amount['kind'] ?? null) !== 'constant' || !is_int($amount['amount'] ?? null) || $amount['amount'] < 1) {
            throw self::refuse('amount');
        }

        if ($resource !== 'energy' && $resource !== 'power') {
            throw self::refuse('resource');
        }

        $condition = $ability['condition'] ?? null;

        try {
            $predicate = $condition === null ? null : (
                is_array($condition) && ($condition['kind'] ?? null) === NearVictoryShape::KIND
                    ? NearVictoryShape::read($condition, $printed)
                    : throw self::refuse('condition:' . (is_array($condition) && is_string($condition['kind'] ?? null) ? $condition['kind'] : 'shape'))
            );
        } catch (UnreadableExistence $refusal) {
            throw self::refuse('condition:' . $refusal->detail);
        }

        [$source, $tokenCardId] = self::sourceOf($modifier['sourceFilter'] ?? null, $tokens);

        return new ResourceBonus(
            $source,
            $resource,
            is_string($modifier['domain'] ?? null) ? $modifier['domain'] : null,
            $amount['amount'],
            $predicate,
            $tokenCardId,
        );
    }

    /**
     * « *your Gold* » — un camp et des tags, ou le NOM d'un token (187.5), rien d'autre (740.1.a, 150.2).
     *
     * @return array{0: TargetRequirement, 1: string|null}
     */
    private static function sourceOf(mixed $selector, ?RiftboundTokenIdentity $tokens): array
    {
        $filter = is_array($selector) && is_array($selector['filter'] ?? null) ? $selector['filter'] : [];

        foreach ($filter as $field => $value) {
            if (!in_array($field, ['tags', 'controller', 'cardTypeIds'], true) && $value !== null && $value !== []) {
                throw self::refuse('source:filter:' . (is_string($field) ? $field : 'malformed'));
            }
        }

        $tags = [];
        $tokenCardId = null;
        foreach (is_array($filter['tags'] ?? null) ? $filter['tags'] : [] as $label) {
            // 187.5 — « *Gold* » nomme un TOKEN (la carte qui le décrit n'imprime aucun tag) : le nom
            // l'emporte, la grammaire le rangeant dans `tags` faute d'un champ de nom.
            $named = is_string($label) ? $tokens?->cardIdFor($label, ['gear'], null) : null;

            if ($named !== null && $tokenCardId === null) {
                $tokenCardId = $named;

                continue;
            }

            $tags[] = (is_string($label) ? TagVocabulary::originIdOf($label) : null)
                ?? throw self::refuse('source:tag:' . (is_string($label) ? $label : 'shape'));
        }

        $types = array_values(array_map(strval(...), is_array($filter['cardTypeIds'] ?? null) ? $filter['cardTypeIds'] : []));

        // 187.5 — « *A Gold gear token* » : le token nommé porte son type.
        if ($tokenCardId !== null && $types === []) {
            $types = ['gear'];
        }
        $controller = is_string($filter['controller'] ?? null) ? TargetController::tryFrom($filter['controller']) : null;

        if (($types === [] && $tags === []) || (($filter['controller'] ?? null) !== null && $controller === null)) {
            throw self::refuse('source:shape');
        }

        return [new TargetRequirement($types, $controller, tags: $tags), $tokenCardId];
    }

    private static function refuse(string $detail): EffectNotCompilable
    {
        return new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, self::PREFIX . ':' . $detail);
    }
}
