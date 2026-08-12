<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Boardgame;

/**
 * Rule 317.2 — the Expiration Step, and with it rule 317.3's handover to the next Turn Player.
 *
 * 317.2.a invokes an Ending Special Cleanup and 317.2.b-e insert four instructions into it. Only
 * one of them has anything to act on in this engine, and the other three are named here rather
 * than omitted, because a step that silently does a quarter of its job is indistinguishable from
 * one that works:
 *
 * | 317.2 | What it asks | Here |
 * |---|---|---|
 * | b | Heal all Units | **nothing** — no damage is tracked on a `CardInstance`, so there is none |
 * | c | All "this turn" effects expire | **nothing** — no `EffectExecutor`, so none were created |
 * | d | Each player's Rune Pool empties | done, for **every** player |
 * | f | If any items underwent FEPR, restart the step | **nothing** — no Chain items resolve yet |
 *
 * **"Each player", not the Turn Player.** `Boardgame::advanceToNextTurn()` used to clear the Turn
 * Player's resources on its way out, which reads plausibly and is not what 317.2.d says: both
 * players lose their unspent Energy and Power at the end of every turn, not only the one whose
 * turn it was. Nothing could have caught it — nothing fills a Rune Pool yet (`Channel` puts rune
 * *cards* on the board; spending them for Energy is a Discretionary Action that does not exist) —
 * so the clearing moved here, where the rule that asks for it can be read next to it.
 *
 * That same emptiness is why **316.3 is not a task of its own**: "at the start of the Main Phase
 * each player's Rune Pool empties" cannot find anything to empty that this step did not already
 * take, on any board this engine can produce. It becomes a real task the day something generates
 * Energy — see `.agent/roadmap.md`.
 */
final class ExpireTurn
{
    /**
     * @return array{cleared: list<int>, nextTurnPlayer: int, turnNumber: int}
     */
    public function apply(Boardgame $game): array
    {
        $cleared = [];
        foreach ($game->players() as $player) {
            // 317.2.d — unconditionally, so the list says "every seat" rather than "every seat
            // that happened to hold something".
            $player->clearExpiringResources();
            $cleared[] = $player->index;
        }

        // The per-turn Recycle tally expires with the resources it explained: once the Power
        // is lost (317.2.d above), a recycled rune is a plain deck card and a counter that
        // kept showing it would promise a take-back the rules refuse. See
        // `Boardgame::recycledRunes()` for the ruling.
        $game->clearRecycledRunes();

        // 317.3 — "The next player with their Turn queued becomes the Turn Player." The phase
        // pointer goes back to Awaken with it, which is rule 315 starting over rather than a
        // convenience of the method.
        $game->advanceToNextTurn();

        return [
            'cleared' => $cleared,
            'nextTurnPlayer' => $game->turnPlayerIndex(),
            'turnNumber' => $game->turnNumber(),
        ];
    }
}
