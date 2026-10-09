<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetRelation;
use App\Plugin\Riftbound\Game\Play\TargetRelationKind;

/**
 * <a id="une-disjonction-de-relations"></a>
 * **355.9.b (task-208) — « *that's in combat with an enemy Fury unit OR that's being chosen by an enemy Fury
 * spell* »** (`Decree of Focus`, CardAst 2.178 `anyOfFilters`) : la disjonction de relations qu'une clause de cible
 * écrit, lue en {@see TargetRelation}, ou un refus nommé.
 *
 * Chaque filtre imbriqué porte UNE relation (`inCombatWith`, `chosenBy`) et rien d'autre ; l'objet relié se décrit
 * par sa classification (une seule), son camp (`friendly` / `enemy`, relatif au siège qui choisit — 740.1.a) et ses
 * domaines (les six des Basic Runes, 164.1). Toute autre forme refuse par son nom
 * (`{effet}:relation:{ce qui manque}`) : la jouer approximée ferait viser PLUS que la carte.
 */
final class TargetRelationShape
{
    /** 164.1 — les six domaines des Basic Runes. */
    private const DOMAINS = ['fury', 'calm', 'mind', 'body', 'chaos', 'order'];

    /** La classification que chaque relation admet pour l'autre objet (459 : des unités ; 355.6 : un sort). */
    private const TYPES = ['in_combat_with' => 'unit', 'chosen_by' => 'spell'];

    /** Le champ CardAst de chaque relation. */
    private const FIELDS = ['inCombatWith' => TargetRelationKind::InCombatWith, 'chosenBy' => TargetRelationKind::ChosenBy];

    /**
     * @return list<TargetRelation> `[]` quand la clause n'écrit aucune disjonction
     *
     * @throws EffectNotCompilable
     */
    public static function read(mixed $anyOfFilters, string $effectId): array
    {
        if ($anyOfFilters === null) {
            return [];
        }

        if (!is_array($anyOfFilters) || !array_is_list($anyOfFilters) || count($anyOfFilters) < 2) {
            throw new EffectNotCompilable(EffectCompilationRefusal::TargetingEffect, $effectId . ':relation:not_a_disjunction');
        }

        return array_map(static fn (mixed $filter): TargetRelation => self::relation($filter, $effectId), $anyOfFilters);
    }

    /** @throws EffectNotCompilable */
    private static function relation(mixed $filter, string $effectId): TargetRelation
    {
        $written = is_array($filter) ? array_filter($filter, static fn (mixed $value): bool => $value !== null && $value !== []) : [];
        $field = count($written) === 1 ? (string) array_key_first($written) : null;
        $kind = $field === null ? null : (self::FIELDS[$field] ?? null);
        $other = $kind === null ? [] : $written[$field];

        if ($kind === null || !is_array($other)) {
            throw new EffectNotCompilable(EffectCompilationRefusal::TargetingEffect, $effectId . ':relation:shape');
        }

        $types = $other['cardTypeIds'] ?? null;
        $controller = TargetController::tryFrom(is_string($other['controller'] ?? null) ? $other['controller'] : '');
        $domains = is_array($other['domainIds'] ?? null) ? array_values($other['domainIds']) : [];
        unset($other['cardTypeIds'], $other['controller'], $other['domainIds']);

        if ($types !== [self::TYPES[$kind->value]] || $controller === null
            || array_diff($domains, self::DOMAINS) !== [] || array_filter($other, static fn (mixed $v): bool => $v !== null && $v !== []) !== []
        ) {
            throw new EffectNotCompilable(EffectCompilationRefusal::TargetingEffect, $effectId . ':relation:' . $kind->value);
        }

        return new TargetRelation($kind, $controller, $types, array_map(strval(...), $domains));
    }
}
