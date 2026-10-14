<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Play\TargetClause;

/**
 * <a id="une-disjonction-de-filtres"></a>
 * **355.9.b (task-231) — « *a unit with 3 [M] or less OR A GEAR* »** (`Burn Away`, CardAst 2.193 `anyOfFilters`) : la
 * disjonction de FILTRES qu'une clause de cible écrit, lue en {@see TargetClause}, ou un refus nommé.
 *
 * Le champ `anyOfFilters` porte deux disjonctions que la grammaire ne mêle jamais : des RELATIONS (`inCombatWith`,
 * `chosenBy` — {@see TargetRelationShape} `#une-disjonction-de-relations`) et, depuis la 2.193, des FILTRES. Une
 * alternative de filtre est UNE classification, et au plus une borne de Might CONSTANTE ({@see MightBoundShape}, sans
 * référent) ou `is_at_battlefield` (« *a unit at a battlefield or a gear* », `Fading Memories`). Toute autre forme
 * refuse par son nom (`{effet}:clause:{ce qui manque}`) : la jouer approximée ferait viser PLUS que la carte. Une
 * disjonction à TROIS alternatives, ou mêlée à une relation, n'a aucun occupant au corpus — la première passerait
 * telle quelle, la seconde refuse (`clause:relation`).
 */
final class TargetClauseShape
{
    /** 141.1.a.1 — « *at a battlefield* », le seul prédicat nommé qu'une alternative porte. */
    private const AT_A_BATTLEFIELD = 'is_at_battlefield';

    /** Les champs d'une RELATION, que {@see TargetRelationShape} lit. */
    private const RELATIONS = ['inCombatWith', 'chosenBy'];

    /**
     * @return list<TargetClause> `[]` quand la clause n'écrit aucune disjonction de filtres (aucune, ou des relations)
     *
     * @throws EffectNotCompilable
     */
    public static function read(mixed $anyOfFilters, string $effectId): array
    {
        if (!is_array($anyOfFilters) || !array_is_list($anyOfFilters) || count($anyOfFilters) < 2
            || self::relations($anyOfFilters) === count($anyOfFilters)
        ) {
            return [];
        }

        if (self::relations($anyOfFilters) > 0) {
            throw new EffectNotCompilable(EffectCompilationRefusal::TargetingEffect, $effectId . ':clause:relation');
        }

        return array_map(static fn (mixed $filter): TargetClause => self::clause($filter, $effectId), $anyOfFilters);
    }

    /** @param list<mixed> $anyOfFilters */
    private static function relations(array $anyOfFilters): int
    {
        return count(array_filter(
            $anyOfFilters,
            static fn (mixed $filter): bool => is_array($filter) && array_intersect_key($filter, array_flip(self::RELATIONS)) !== [],
        ));
    }

    /** @throws EffectNotCompilable */
    private static function clause(mixed $filter, string $effectId): TargetClause
    {
        $written = is_array($filter) ? array_filter($filter, static fn (mixed $value): bool => $value !== null && $value !== []) : [];
        $types = $written['cardTypeIds'] ?? null;
        $named = is_array($written['namedConditions'] ?? null) ? array_values($written['namedConditions']) : [];
        unset($written['cardTypeIds'], $written['namedConditions'], $written['statComparisons']);

        if (!is_array($types) || count($types) !== 1 || !is_string($types[0] ?? null) || $written !== []
            || ($named !== [] && $named !== [self::AT_A_BATTLEFIELD])
        ) {
            throw new EffectNotCompilable(EffectCompilationRefusal::TargetingEffect, $effectId . ':clause:shape');
        }

        try {
            // 710 — une borne sans référent : `relative: false` lève sur « *than me* », « *than it* ».
            $bound = MightBoundShape::read(is_array($filter) ? $filter : [], [], false);
        } catch (UnreadableMightBound $refusal) {
            throw new EffectNotCompilable(EffectCompilationRefusal::TargetingEffect, $effectId . ':clause:' . $refusal->detail);
        }

        return new TargetClause($types[0], $bound, $named !== []);
    }
}
