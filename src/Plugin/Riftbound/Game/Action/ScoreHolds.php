<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;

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
 * - **471.2's Score abilities do not trigger**, and that is now the only one of the three still
 *   true: the Hold itself DOES emit (`GameEvent::Held`, 469.2), so a "when you hold here" ability
 *   fires. What 471.2 asks for is different — an ability that triggers on the SCORE — and no card
 *   of the corpus listens for one this engine emits.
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

            // 469.2 — **un événement par Battlefield tenu, et il dit LEQUEL**. C'est le champ sans
            // lequel `Grove of the God-Willow` (« when you hold HERE ») partait deux fois, une par
            // battlefield tenu : la localité de la 359.3.f.1 se compare à cet identifiant-là.
            $game->emit(new EmittedEvent(
                GameEvent::Held,
                $turnPlayerIndex,
                $battlefield->card->instanceId,
            ));
        }

        // **No Victory Check here any more, and that is the task-05 move**: 472 makes winning a
        // *cleanup* check ("When a cleanup occurs and a player has accrued Points…"), and 194.2
        // says it again from the other end. This class used to ask itself, which was asking early
        // and in one place out of many. 319.2 now puts a real Cleanup right after this Phase ends,
        // and `Cleanup::victoryCheck()` (323.1) is its first sub-step — so the answer is the same
        // and it is given everywhere instead of here.
        //
        // Nothing regressed in doing so, and the reason is the paragraph above about Control:
        // `$held` is always empty on any board this engine can produce, so the call that was
        // removed had never fired. See `RiftboundTurnEngine` `#phase-et-pas-position`.
        return $held;
    }
}
