<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Layers\VictoryScore;

/**
 * Rule 431.2 — what a player does when their Main Deck cannot answer a Draw.
 *
 * The four sub-steps happen in the order 431.2 lists them, and the order is the class:
 * a) as much of the action as possible (the caller's job — `TurnDraw` has already drawn what it
 * could before reaching here), b) recycle the trash into the Main Deck, randomized, c) an
 * opponent gains 1 point, d) the caller completes the rest of the action.
 *
 * **This is where a game of Riftbound actually ends today.** With no Combat, no Battlefield ever
 * changes hands, so `ScoreHolds` awards nothing and Points have exactly one source: 431.2.c. A
 * deck runs out around turn 35, both seats then burn out once a turn, and 431.3.a's "until an
 * opponent passes the Victory Score" is reached for real. That makes rule 472 reachable — and
 * `GameSessionLifecycle::conclude()` callable — through this class and no other.
 *
 * **431.2.c says "Chooses an opponent", and this engine does not ask.** Rule 485's 1v1 Duel has
 * exactly one opponent, so the choice has one outcome and offering it would be inventing a
 * decision the table does not have. A Mode of Play with three or more players turns this into a
 * real `AwaitingKind::Choice` (355.3) and this method into something that returns rather than acts.
 *
 * **431.3 is left to the caller, on purpose.** A player whose trash is also empty burns out again
 * on the next attempt, and 431.3.a describes that loop as the intended behaviour rather than an
 * error. Putting the loop here would hide it inside an action; the caller that is repeating the
 * draw is the one that can see it repeating.
 */
final class BurnOut
{
    /** Names the RNG stream 431.2.b's randomized recycle draws from, distinct from the Mulligan's. */
    public const REASON = 'burn_out';

    public function __construct(
        private readonly Recycle $recycle,
        // 194.3.a (task-159) — le Victory Score COURANT que la 431.3.c.1 compare. `null` chez les
        // montages à la main : celui du Mode.
        private readonly ?PrintedCharacteristics $printed = null,
    ) {
    }

    /** 194.3.a — {@see VictoryScore} `#le-score-courant`, ou celui du Mode sans corpus. */
    public function victoryScore(Boardgame $game): int
    {
        return $this->printed === null ? $game->victoryScore : (new VictoryScore($this->printed))->of($game);
    }

    /**
     * @return array{recycled: int, pointTo: int} how many cards went back under the deck, and the
     *                                            seat 431.2.c gave a point to
     */
    public function forPlayer(Boardgame $game, int $playerIndex): array
    {
        $player = $game->player($playerIndex);

        // 431.2.b — the cards must leave the Trash before `Recycle` places them: that action
        // places, it does not take, which is what keeps "which zone did these come from" visible
        // at the call site instead of buried one level down.
        $trashed = $player->trash->cards();
        foreach ($trashed as $card) {
            $player->trash->remove($card->instanceId);
        }
        $this->recycle->toMainDeck($game, $player, $trashed, self::REASON);

        // 431.2.c — and 431.3.c.1, **the one rule that wins a game without a Cleanup**:
        //
        //   431.3.c.1. The player wins immediately, without needing to wait for a cleanup to occur.
        //
        // That is why this call survived the task-05 move that took the same call out of
        // `ScoreHolds`: 472 and 194.2 make winning a cleanup check, and `Cleanup::victoryCheck()`
        // (323.1) is now the seat of it — except here, where the rulebook writes the exception in
        // so many words. It matters more than it looks: with no Combat, repeated Burn Out is the
        // ONLY way a game of this engine ends (see the paragraph above), so this exception is the
        // path every finished game actually takes.
        //
        // Written wider than 431.3.c on purpose: the rule exempts points gained *after the first*
        // Burn Out of a sequence, and this asks on every one. The difference is a moment, never an
        // outcome — a first Burn Out that crossed the Victory Score would be noticed by the very
        // next Cleanup — and narrowing it would mean keeping a "how many Burn Outs in sequence"
        // counter on the board that nothing else would ever read.
        $opponent = $game->opponentOf($playerIndex);
        $opponent->addPoints(1);
        $game->checkVictoryCondition($this->victoryScore($game));

        return ['recycled' => count($trashed), 'pointTo' => $opponent->index];
    }
}
