<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Battle\CurrentPower;
use App\Plugin\OnePieceCardGame\Game\State\EndCause;
use App\Plugin\OnePieceCardGame\Game\State\GameResult;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * The end of the game (1.2, 9.2.1, one-piece E5/4.28) — read in the two states and the fact, never in the engine.
 *
 * <a id="fin"></a>
 * **`game_over {result, winner, causes}`** is the LAST move of the rank where `outcome` appears (null before, set
 * after), copied from it as the state serves it (`GameOutcome::toArray()`): `victory` and its winner, `double_defeat`
 * or `draw` and no winner; one cause per seat, null for the winner (`no_life`, `deck_out`, `concession`, `card_effect`,
 * `loop`). It ends the moves the rank serves, and the difference of a `partial` rank as well: the end is read in the
 * two states whatever came before it. A card that made a seat win or lose (`card_effect`, 1.2.5) is not served: the
 * outcome names none.
 *
 * <a id="avant"></a>
 * **What comes before it**, each read elsewhere:
 * - **the final blow** (7.1.4.1.1.1): the battle compared, its Life cards taken, the damage with no Life left — then
 *   the End is never played, the battle kept at its End step ([`DamageSteps`](DamageSteps.php#coup-final)); with an
 *   effect that opens or closes in the same rank, its moves first
 *   ([`BattleEffectSteps#coup-final`](BattleEffectSteps.php#coup-final), one-piece E5/5.2.7);
 * - **the empty deck** (9.2.1.2): the start of the turn whose draw empties it, to the DON!! phase it reaches
 *   ([`TurnSteps`](TurnSteps.php#ordre)) — the rule processing ends the game before that phase places anything;
 * - **nothing** ([`ruled()`](#rien)): a concession (the fact `concede`, 1.2.3, a victory of the other seat by
 *   `concession`), or the rule processing alone in an imposed rank — only `outcome` and `pending` change.
 */
final class EndSteps
{
    public const string CONCEDE = 'concede';

    /** @return list<StepMove> the `game_over` of the rank where the game ends, `[]` in any other */
    public static function over(GameState $before, GameState $after): array
    {
        $outcome = $after->outcome;
        if (null === $outcome || null !== $before->outcome) {
            return [];
        }

        return [StepMove::plain(StepMoveKind::GameOver, $outcome->toArray())];
    }

    /**
     * [Above](#avant) — what an imposed rank that ends the game did before the end, null when the states are not one.
     *
     * @return list<StepMove>|null
     */
    public static function imposed(GameState $before, GameState $after, ?CurrentPower $power): ?array
    {
        if (null === $after->outcome || null !== $before->outcome) {
            return null;
        }

        return self::ruled($before, $after) ? [] : DamageSteps::finalBlow($before, $after, $power);
    }

    /**
     * [Above](#avant) — the fact `concede`: nothing before the end, the seat that concedes the loser by `concession`.
     *
     * @return list<StepMove>|null
     */
    public static function fact(GameState $before, GameState $after, StepFact $fact): ?array
    {
        $outcome = $after->outcome;
        if (self::CONCEDE !== $fact->kind || null === $outcome || null !== $before->outcome
            || GameResult::Victory !== $outcome->result || 1 - $fact->seat !== $outcome->winner
            || EndCause::Concession !== $outcome->causes[$fact->seat]) {
            return null;
        }

        return self::ruled($before, $after) ? [] : null;
    }

    /**
     * <a id="rien"></a>
     * Whether the two states differ by their end alone: `$before`, its request lifted and `$after`'s outcome written,
     * is `$after` to the byte.
     */
    private static function ruled(GameState $before, GameState $after): bool
    {
        $ended = $before->withPending(null)->withOutcome($after->outcome);

        return json_encode($ended->toArray()) === json_encode($after->toArray());
    }
}
