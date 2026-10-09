<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\Condition\OpponentIsNearVictory;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Layers\VictoryScore;

/**
 * **471.1 — « *within N points of the Victory Score* »**, lu UNE fois pour trois appelants.
 *
 * <a id="deux-appelants"></a>
 * ## Un `conditional` d'effet, une remise de coût et une condition d'ENTRÉE posent la même question
 *
 * | Appelant | Refus | Occupant |
 * |---|---|---|
 * | `RiftboundEffectCompiler::nearVictoryPredicate()` | `unsupported_node: conditional:within_range:…` | les `conditional` d'effet |
 * | {@see CostModifierShape} `#la-carte-jouee` | `unsupported_node: cost_modifier:condition:within_range:…` | `Find Your Center` (ogn-047-298, task-140) |
 * | {@see EntryStateShape} (359.2.c remplacée) | `unsupported_ability: replacement:entered_board:condition:{détail}` | `Leona, Zealot` ×2 (ogn-079-298, task-148) |
 *
 * Le lecteur vivait en privé dans le compilateur ; la task-140 l'en a extrait parce qu'une remise
 * de coût se lit aussi dans {@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundPrintedCharacteristics},
 * qui ne connaît pas le compilateur. Deux lectures de la même phrase auraient divergé au premier
 * champ ajouté. Le prédicat est {@see OpponentIsNearVictory}, et ce lecteur rend le détail NU que
 * chaque appelant préfixe — la stance d'{@see ExistenceConditionShape}.
 *
 * Les trois champs sont vérifiés plutôt que supposés : la **statistique** lue doit être les points,
 * la **portée** un adversaire (`OpponentIsNearVictory` `#un-seul-adversaire`), et le repère le
 * **Victory Score** — « *within 3 of MY points* » serait une autre question, et aucune carte ne
 * l'écrit.
 */
final class NearVictoryShape
{
    public const KIND = 'within_range';

    /**
     * @param array<string, mixed> $condition
     *
     * @throws UnreadableExistence
     */
    public static function read(array $condition, ?PrintedCharacteristics $printed = null): OpponentIsNearVictory
    {
        $value = is_array($condition['value'] ?? null) ? $condition['value'] : [];
        $of = is_array($value['of'] ?? null) ? $value['of'] : [];
        $role = is_array($of['reference'] ?? null) ? ($of['reference']['role'] ?? null) : null;

        // `OpponentIsNearVictory` `#ton-score` (task-170) — « *your score* » : le siège qui demande.
        if (($value['stat'] ?? null) !== 'points' || ($role !== 'all_opponents' && $role !== 'controller')) {
            throw new UnreadableExistence(is_string($value['stat'] ?? null) ? $value['stat'] : 'shape');
        }

        if ((is_array($condition['of'] ?? null) ? ($condition['of']['kind'] ?? null) : null) !== 'victory_score') {
            throw new UnreadableExistence('of');
        }

        $range = is_array($condition['range'] ?? null) ? $condition['range'] : [];

        if (($range['kind'] ?? null) !== 'constant' || !is_int($range['amount'] ?? null)) {
            throw new UnreadableExistence('range');
        }

        // 194.3.a (task-159) — la distance se lit contre le Victory Score COURANT
        // ({@see VictoryScore} `#le-score-courant`), jamais contre celui du Mode seul.
        return new OpponentIsNearVictory(
            $range['amount'],
            $printed === null ? null : new VictoryScore($printed),
            $role === 'controller',
        );
    }
}
