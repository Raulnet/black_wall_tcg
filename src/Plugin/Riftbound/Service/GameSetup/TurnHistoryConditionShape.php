<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\Condition\AnotherCardFinalizedThisTurn;
use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;
use App\Plugin\Riftbound\Game\Effect\Condition\CardDiscardedThisTurn;
use App\Plugin\Riftbound\Game\Effect\Condition\SourceMovedThisTurn;
use App\Plugin\Riftbound\Game\Effect\Condition\XpGainedThisTurn;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;

/**
 * **Une condition NOMMÉE qui interroge le registre du TOUR du contrôleur** (383.1.b, schéma 1.35,
 * task-144) — ni le Board ({@see ExistenceConditionShape}) ni la source
 * ({@see SourceConditionShape}), mais ce que ce siège a fait depuis le début du tour.
 *
 * | `conditionId` | Règle | Prédicat |
 * |---|---|---|
 * | `has_played_card_this_turn` | 812.1.c (`[Legion]`) | {@see AnotherCardFinalizedThisTurn} |
 * | `has_discarded_card_this_turn` | 422.1.b | {@see CardDiscardedThisTurn} |
 * | `has_gained_xp_this_turn` | 730.1 | {@see XpGainedThisTurn} (task-182) |
 *
 * <a id="deux-appelants"></a>
 * ## Deux appelants, et pas le `conditional` d'effet
 *
 * Un modificateur de coût (`Noxus Hopeful`) et une passive (`Raging Soul`, les `[Legion] > I have …`)
 * le consultent. Un `conditional` d'EFFET ne le consulte pas : « *If you've played another card
 * this turn* » y serait lu pendant la résolution d'un sort déjà FINALISÉ, et ce que « *another* »
 * exclut n'y serait pas la source — aucun occupant ne l'a demandé, donc aucun lecteur n'est écrit.
 *
 * **La portée est le CONTRÔLEUR** (« *you* », 740.1.a) : une autre portée garde son refus sous
 * `subject`, que l'appelant préfixe.
 */
final class TurnHistoryConditionShape
{
    private const PREDICATES = [
        'has_played_card_this_turn' => AnotherCardFinalizedThisTurn::class,
        'has_discarded_card_this_turn' => CardDiscardedThisTurn::class,
        'has_gained_xp_this_turn' => XpGainedThisTurn::class,
    ];

    /** @param array<string, mixed>|null $condition */
    public static function reads(?array $condition): bool
    {
        if (self::countsTheSourcesMoves($condition)) {
            return true;
        }

        return is_array($condition)
            && ($condition['kind'] ?? null) === 'named'
            && is_string($condition['conditionId'] ?? null)
            && array_key_exists($condition['conditionId'], self::PREDICATES);
    }

    /**
     * @param array<string, mixed> $condition
     *
     * @throws UnreadableExistence
     */
    public static function read(array $condition): BoardPredicate
    {
        // `SourceMovedThisTurn` `#au-moins` — « *If I have moved twice this turn* » (`Kayn`).
        if (self::countsTheSourcesMoves($condition)) {
            return new SourceMovedThisTurn((int) $condition['ordinal']);
        }

        $named = is_string($condition['conditionId'] ?? null) ? $condition['conditionId'] : 'none';
        $class = self::PREDICATES[$named] ?? throw new UnreadableExistence('named:'.$named);

        $of = is_array($condition['of'] ?? null) ? $condition['of'] : [];
        $reference = is_array($of['reference'] ?? null) ? $of['reference'] : [];

        if (($reference['role'] ?? null) !== 'controller') {
            throw new UnreadableExistence('named:'.$named.':subject');
        }

        return new $class();
    }

    /**
     * <a id="les-moves-de-la-source"></a>
     * **420.1 — « *If I have moved N times this turn* »** (CardAst 2.164, task-155) : un
     * `ordinal_occurrence` AUTONOME sur `move_completed`, dont le sujet est la source (`of: self`).
     * Toute autre forme — une autre portée, un autre fait, un autre sujet — garde son refus
     * `condition:ordinal_occurrence`.
     *
     * @param array<string, mixed>|null $condition
     */
    private static function countsTheSourcesMoves(?array $condition): bool
    {
        return is_array($condition)
            && ($condition['kind'] ?? null) === 'ordinal_occurrence'
            && ($condition['scope'] ?? null) === 'this_turn'
            && ($condition['eventId'] ?? null) === GameEvent::MoveCompleted->value
            && ($condition['phase'] ?? null) === null
            && is_int($condition['ordinal'] ?? null) && $condition['ordinal'] >= 1
            && (($condition['of'] ?? [])['role'] ?? null) === 'self';
    }
}
