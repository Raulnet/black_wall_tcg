<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\PassivePermission;
use App\Plugin\Riftbound\Game\Layers\PermissionRestrictions;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\Turn\ProcedureReplacements;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * Rule 469.2 (Hold) as rule 315.2.b.2 makes it outstanding: "The Turn Player Holds all
 * Battlefields they Control."
 *
 * **Hold is one of the two ways to Score, and it is no longer the only one this engine can
 * reach**: task-06 gave 469.1 (Conquer) its producer, in `CombatProcess`. This class stays the
 * *Beginning Phase's* half of rule 469 — maintaining Control — while Conquer is *gaining* it, and
 * the two live apart because the rules put them in two different moments.
 *
 * Three consequences, of which the first two have changed:
 *
 * - **470 ("only Score once per Battlefield per turn") HAS bookkeeping now**, and this comment was
 *   the marker that asked for it: `Boardgame::$scoredThisTurn` ("nothing else would fail when it is
 *   missing" — nothing did). It was structural while the Scoring Step ran once a turn and was the
 *   only scorer; a Combat can now Score a Battlefield in a Main Phase that a Hold already scored in
 *   its Beginning Phase. **This class must therefore mark what it scores**, or a Conquer later in
 *   the same turn would score it again.
 * - **471.1.b's Final Point restrictions still do not apply here.** 471.1.a.1 is explicit: points
 *   gained from sources that are not Conquer are not beholden to them. A Hold therefore always
 *   gains its point, including the eighth — and `CombatProcess::conquer()` is where the other half
 *   of the rule lives, for the source that *is* beholden.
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

    public function __construct(
        // 054.1 / 471.1 (task-166) — « *opponents can't score points* » : le Gain retiré, le Hold
        // accompli ({@see PassivePermission} `#ne-pas-marquer`). `null` : rien n'est interdit, un
        // plateau monté à la main.
        private readonly ?PermissionRestrictions $restrictions = null,
        // 369.1 / 468.1 (task-195) — le point d'un Hold remplacé par une pioche ({@see ProcedureReplacements}
        // `#piocher-au-lieu-de-scorer`). `null` : rien ne le remplace.
        private readonly ?ProcedureReplacements $procedures = null,
    ) {
    }

    /**
     * @return list<string> the cardIds of the Battlefields Held, so the turn's narration names
     *                      what scored rather than only how much
     */
    public function forTurnPlayer(Boardgame $game): array
    {
        $turnPlayerIndex = $game->turnPlayerIndex();
        $held = [];

        foreach ($game->battlefields() as $index => $battlefield) {
            if ($battlefield->controllerIndex() !== $turnPlayerIndex) {
                continue;
            }

            // **470 — « a Battlefield they did not yet Score this turn » (469.2 le redit).** Le
            // contrôle est demandé DEUX fois par tour depuis que le Conquer existe : ici, et à la
            // Resolution d'un Combat. Sans cette garde, tenir un battlefield puis le reprendre après
            // l'avoir perdu dans le même tour marquerait deux points.
            if ($game->hasScoredThisTurn($index)) {
                continue;
            }

            // 471.1 / 383.4.d.2.c — un Score interdit ne gagne rien, et le Hold reste accompli : le
            // Battlefield est scoré (470) et ses Hold Effects partent quand même.
            if ($this->restrictions?->forbidsSeat($game, $turnPlayerIndex, PassivePermission::ScorePoints, $index) !== true
                && $this->procedures?->drawsInsteadOfScoring($game, $turnPlayerIndex) !== true
            ) {
                $game->player($turnPlayerIndex)->addPoints(self::POINTS_PER_SCORE);
            }

            $game->markScoredThisTurn($index);
            $held[] = $battlefield->card->cardId;

            // 469.2 — **un événement par Battlefield tenu, et il dit LEQUEL**. C'est le champ sans
            // lequel `Grove of the God-Willow` (« when you hold HERE ») partait deux fois, une par
            // battlefield tenu : la localité de la 359.3.f.1 se compare à cet identifiant-là.
            // 466.3.c / 823.1.c.1 — **et les PARTICIPANTS avec lui**, depuis la task-61 : la source
            // est la localité (le Battlefield, pour le « *here* » de la 359.3.f.1), les
            // participants sont les objets à qui le fait ARRIVE. Sans eux, un `[Hunt]` porté par
            // l'unité qui tient le lieu écouterait un fait dont le sujet est un carton de
            // Battlefield — c'est la forme que `Conquered` porte depuis la task-40.
            $game->emit(new EmittedEvent(
                GameEvent::Held,
                $turnPlayerIndex,
                $battlefield->card->instanceId,
                array_map(
                    static fn (CardInstance $unit): string => $unit->instanceId,
                    $battlefield->unitsOf($turnPlayerIndex),
                ),
                // 383.4.a / 359.3.f.3.b (task-209) — le LIEU du fait, la clef `at` qui existe depuis la task-181 :
                // une capacité générée par ce Hold le note (« *this battlefield* », `Iascylla`), et rien d'autre ne
                // le retrouverait quand elle résout.
                EventFacts::none()->with(EventFact::At, ZoneId::Battlefield->value . ':' . $index),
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
