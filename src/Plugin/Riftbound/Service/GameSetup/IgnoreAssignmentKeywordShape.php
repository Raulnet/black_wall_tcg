<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Layers\AssignmentKeyword;

/**
 * **815.1.c / 826.4 — « *You ignore [Tank] while assigning combat damage here* »** (`Dune Surfer`, task-194).
 *
 * ```
 * 815.1.b. [Tank] is functionally short for "I must be assigned lethal damage before any other unit with the
 *          same controller as me that does not have [Tank] during the Combat Damage step."
 * 815.1.c. It alters how players can elect to assign combat damage during combat.
 * 826.4.   [Backline] alters how players can elect to assign combat damage during combat.
 * 465.2.c.6. A player must obey all requirements and restrictions on damage assignment if able.
 * ```
 *
 * <a id="ignorer-un-mot-clef-dassignation"></a>
 * Une passive (363) qui ne pose AUCUN effet : elle retire au CONTRÔLEUR de sa source la contrainte qu'un mot-clef
 * d'ASSIGNATION ({@see AssignmentKeyword} — Tank, Backline) impose à son assignation des dégâts de Combat
 * (465.2.c.6), au lieu de la source quand la clause dit « *here* » (CardAst 2.172 `locationScope`), partout
 * sinon. « *while assigning combat damage* » n'est pas écrit par la grammaire, et c'est la règle qui le rend
 * superflu : un mot-clef d'assignation n'agit QUE pendant l'assignation (815.1.c, 826.4). Écrite pour X —
 * tout mot-clef de la famille, pas pour `Tank`.
 *
 * Le compilateur la lit pour la laisser passer, {@see RiftboundPrintedCharacteristics} pour la relire à chaque
 * assignation (`LayersResolver` `#ignorer-a-lassignation`) — le MÊME lecteur, donc une forme qui compile est
 * une forme appliquée. Un autre mot-clef (`[Deflect]` de `Heisho`, de `Decree of Insight`) n'est pas de cette
 * famille et garde son refus `static:operation:ignore_keyword` ; un autre sujet, une condition ou une durée
 * refusent par leur nom (`static:ignore_keyword:…`).
 */
final class IgnoreAssignmentKeywordShape
{
    private const PREFIX = 'static:ignore_keyword';

    /** @param array<string, mixed> $ability */
    public static function isIgnoredAssignmentKeyword(array $ability): bool
    {
        $modifier = is_array($ability['modifier'] ?? null) ? $ability['modifier'] : [];

        return ($ability['kind'] ?? null) === 'static'
            && ($modifier['kind'] ?? null) === 'modifier'
            && ($modifier['operation'] ?? null) === 'ignore_keyword'
            && AssignmentKeyword::tryFrom((string) ($modifier['grantedKeywordId'] ?? '')) !== null;
    }

    /**
     * Le mot-clef ignoré et la portée — `true` quand la clause dit « *here* » (le lieu de la source).
     *
     * @param array<string, mixed> $ability
     *
     * @return array{0: AssignmentKeyword, 1: bool}
     *
     * @throws EffectNotCompilable
     */
    public static function read(array $ability): array
    {
        $modifier = is_array($ability['modifier'] ?? null) ? $ability['modifier'] : [];
        $keyword = AssignmentKeyword::tryFrom((string) ($modifier['grantedKeywordId'] ?? ''))
            ?? throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, self::PREFIX . ':keyword');

        if (($ability['condition'] ?? null) !== null) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, self::PREFIX . ':condition');
        }

        // 740.1.a — « *You* » : le contrôleur de la source, seul sujet lu.
        if ((($modifier['target'] ?? [])['reference']['role'] ?? null) !== 'controller') {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, self::PREFIX . ':subject');
        }

        if ((($modifier['duration'] ?? [])['kind'] ?? null) !== 'permanent') {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, self::PREFIX . ':duration');
        }

        $scope = $modifier['locationScope'] ?? null;

        if ($scope !== null && $scope !== 'here') {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, self::PREFIX . ':scope');
        }

        return [$keyword, $scope === 'here'];
    }
}
