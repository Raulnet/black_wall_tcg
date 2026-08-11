<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Boardgame;

/**
 * Rule 469.2 (Hold) as rule 315.2.b.2 makes it outstanding: "The Turn Player Holds all
 * Battlefields they Control."
 *
 * **Hold is one of the two ways to Score, and the only one this engine can reach.** 469.1
 * (Conquer) requires *gaining* Control of a Battlefield, which requires Combat, which does not
 * exist here — no attacker designation, no Units at a Battlefield, not a field. So this class
 * implements half of rule 469 on purpose, and the half it implements is the half the Beginning
 * Phase asks for.
 *
 * Three consequences of that, each a rule deliberately not written here:
 *
 * - **470 ("only Score once per Battlefield per turn") needs no bookkeeping yet.** The Scoring
 *   Step runs exactly once a turn and is the only scorer, so "once this turn" is structural. The
 *   day Conquer arrives, a per-turn set of scored Battlefields has to live on `Boardgame` — this
 *   comment is the marker for it, because nothing else would fail when it is missing.
 * - **471.1.b's Final Point restrictions do not apply.** 471.1.a.1 is explicit: points gained
 *   from sources that are not Conquer are not beholden to them. A Hold therefore always gains its
 *   point, including the eighth.
 * - **471.2's Score abilities do not trigger.** There is no effects engine to trigger them into.
 *
 * **It scores nothing today, and that is correct rather than broken.** `RiftboundGameSetup`
 * places both Battlefields uncontrolled (rule 190.2.b), and only Combat establishes Control — so
 * this task runs every turn and awards zero until there is something to win a Battlefield with.
 * A step that legitimately does nothing is still a step: it is where the points will come from.
 */
final class ScoreHolds
{
    /** Rule 471.1: a Score gains up to one Point, and a Hold is never restricted below that. */
    private const POINTS_PER_SCORE = 1;

    /**
     * @return list<string> the cardIds of the Battlefields Held, so the turn's narration names
     *                      what scored rather than only how much
     */
    public function forTurnPlayer(Boardgame $game): array
    {
        $turnPlayerIndex = $game->turnPlayerIndex();
        $held = [];

        foreach ($game->battlefields() as $battlefield) {
            if ($battlefield->controllerIndex() !== $turnPlayerIndex) {
                continue;
            }

            $game->player($turnPlayerIndex)->addPoints(self::POINTS_PER_SCORE);
            $held[] = $battlefield->card->cardId;
        }

        if ($held !== []) {
            // Rule 472 is a cleanup check, and 319.2 puts a Cleanup between every pair of phases —
            // so asking here is asking at the first legal moment rather than early. Only after a
            // Point actually moved: the method is cheap, but calling it on a turn where nothing
            // scored would make the call site say "a win may have happened" where nothing did.
            $game->checkVictoryCondition();
        }

        return $held;
    }
}
