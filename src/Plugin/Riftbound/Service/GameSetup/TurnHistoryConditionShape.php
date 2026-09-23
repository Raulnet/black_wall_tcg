<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\Condition\AnotherCardFinalizedThisTurn;
use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;
use App\Plugin\Riftbound\Game\Effect\Condition\CardDiscardedThisTurn;

/**
 * **Une condition NOMMÉE qui interroge le registre du TOUR du contrôleur** (383.1.b, schéma 1.35,
 * task-144) — ni le Board ({@see ExistenceConditionShape}) ni la source
 * ({@see SourceConditionShape}), mais ce que ce siège a fait depuis le début du tour.
 *
 * | `conditionId` | Règle | Prédicat |
 * |---|---|---|
 * | `has_played_card_this_turn` | 812.1.c (`[Legion]`) | {@see AnotherCardFinalizedThisTurn} |
 * | `has_discarded_card_this_turn` | 422.1.b | {@see CardDiscardedThisTurn} |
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
    ];

    /** @param array<string, mixed>|null $condition */
    public static function reads(?array $condition): bool
    {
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
        $named = is_string($condition['conditionId'] ?? null) ? $condition['conditionId'] : 'none';
        $class = self::PREDICATES[$named] ?? throw new UnreadableExistence('named:'.$named);

        $of = is_array($condition['of'] ?? null) ? $condition['of'] : [];
        $reference = is_array($of['reference'] ?? null) ? $of['reference'] : [];

        if (($reference['role'] ?? null) !== 'controller') {
            throw new UnreadableExistence('named:'.$named.':subject');
        }

        return new $class();
    }
}
