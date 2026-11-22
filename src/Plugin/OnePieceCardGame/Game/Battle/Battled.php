<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\Battle;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * ADR 0306 — « If this Leader battles your opponent's Character during this turn » is a fact ALREADY HAPPENED: the
 * state keeps which cards battled one of the opponent's Characters this turn (`SeatState::$battled`).
 *
 * <a id="ce-qui-compte"></a>
 * **What counts as having battled a Character**, by the official FAQ (`qa_op12`, on the Leader of ADR 0306): a battle
 * reaches the Damage step (7.1.4) with a CHARACTER as the target —
 * - the target chosen at the attack, or the Character that became the target by [Blocker] (10.1.4.1): it counts;
 * - a Leader that became the target by [Blocker]: it does not, the battle is against a Leader;
 * - a Character removed from the field during the Attack, Block or Counter step: it does not — the battle went to its
 *   End without a Damage step (7.1.1.4, 7.1.2.3, 7.1.3.1.3, `BattleSteps::after()`), so nothing is kept.
 * Both cards of such a battle are kept, each for its seat: the attacker battled a Character, and the target battled the
 * attacker when the attacker is a Character. Who wins the battle does not matter (« battled against that Character »).
 *
 * <a id="oubli"></a>
 * **Forgotten** at the end of the turn (6.6.1.4, « during this turn ») and, for one card, when it leaves the field: a
 * card that leaves is a new card (3.1.6).
 */
#[Draft]
final class Battled
{
    /** [Above](#ce-qui-compte) — the battle at its Damage step: who battled a Character, kept. */
    public static function atDamage(GameState $state, Battle $battle, int $active): GameState
    {
        $defender = 1 - $active;
        $target = (string) $battle->target;
        if (in_array($target, $state->seat($defender)->zone(ZoneKind::Character)->ids(), true)) {
            $state = self::kept($state, $active, $battle->attacker);
        }
        if (in_array($battle->attacker, $state->seat($active)->zone(ZoneKind::Character)->ids(), true)) {
            $state = self::kept($state, $defender, $target);
        }

        return $state;
    }

    /** Whether `$cardId` of `$seat` battled an opponent's Character this turn. */
    public static function has(GameState $state, int $seat, string $cardId): bool
    {
        return in_array($cardId, $state->seat($seat)->battled, true);
    }

    /** [Above](#oubli) — `$cardId` left the field: it is a new card. */
    public static function leaving(GameState $state, int $seat, string $cardId): GameState
    {
        $side = $state->seat($seat);
        $kept = array_values(array_diff($side->battled, [$cardId]));

        return count($kept) === count($side->battled) ? $state : $state->withSeat($side->withBattled($kept));
    }

    /** [Above](#oubli) — the turn ends: nothing battled during the next one yet. */
    public static function turnEnds(GameState $state): GameState
    {
        foreach ([0, 1] as $seat) {
            if ([] !== $state->seat($seat)->battled) {
                $state = $state->withSeat($state->seat($seat)->withBattled([]));
            }
        }

        return $state;
    }

    private static function kept(GameState $state, int $seat, string $cardId): GameState
    {
        $side = $state->seat($seat);

        return in_array($cardId, $side->battled, true)
            ? $state
            : $state->withSeat($side->withBattled([...$side->battled, $cardId]));
    }
}
