<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Effect\EffectEngine;
use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\Gestures;
use App\Plugin\CyberpunkTCG\Game\Request\Turn\Board;
use App\Plugin\CyberpunkTCG\Game\Request\Turn\CallRules;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * The consequence of `call_legend` — 11.14, 8.12, cyberpunk E8/2.7, kit B4: 1 €$ paid ([`Pay`](Pay.php#payer)), then
 * the face-down Legend flipped face up in the orientation it has AFTER the payment (11.14.1.3): the Legend called may
 * pay for its own call, and is then flipped spent (ADR 0695). `calledThisTurn` keeps it (8.12.1, 11.14.2). The Main
 * Phase request stays open — or the `react` request, for a call as a reaction (`react_call_legend`, 11.14.2.2, 9.8).
 *
 * **Its {CALL} becomes pending as it is revealed** (11.14.1.4, 11.22.2, E8/2.13, [the
 * triggers](Triggering.php#les-declencheurs)): the request is then closed until the effects are resolved (10.11.1,
 * 9.11), `resume_main_phase` or `resume_react_step` opening it again. A line the engine does not execute stays a
 * [skipped effect](SkippedEffect.php#effet-saute). A call is no play: the Legend's {PLAY} does not trigger (FAQ A27).
 */
final readonly class CallALegend
{
    private Triggering $triggering;

    private ?Gestures $gestures;

    public function __construct(
        private Pay $pay,
        CharacteristicsReader $cards,
        ?EffectEngine $effects = null,
    ) {
        $this->triggering = new Triggering($cards, $effects);
        $this->gestures = null === $effects ? null : Gestures::of($cards); // E8/2.23.4: none at the palier B
    }

    public function consequence(GameState $state, int $seat, string $legendId): Played
    {
        $legend = Board::card($state->seat($seat), ZoneKind::Legends, $legendId) ?? throw new \LogicException(sprintf(
            '%s is not in the Legends area of seat %d: the offer of a call names one.',
            $legendId,
            $seat,
        ));
        // E8/2.23.4: « Call a Legend for free »
        $cost = $this->gestures?->callCost($state, $seat, CallRules::COST) ?? CallRules::COST;
        [$owner, $paid] = $this->pay->spend($state->seat($seat), $cost);
        $reached = self::flipped($this->triggering, $state->withSeat($owner), $seat, $legend, $paid);

        return new Played($reached->closed(), $paid, $reached->skipped);
    }

    /**
     * <a id="appeler"></a>
     * The Legend flipped face up and kept as the seat's call of the turn (11.14.1.3, 11.14.2), its {CALL} pending, the
     * Legends that paid heard spent — **the one writing of a call**: the gesture's once paid, and an effect's « Call a
     * Legend for free » (E8/2.23, `Effect\Handler\CallHandler`), which pays nothing.
     *
     * @param list<string> $paid
     */
    public static function flipped(
        Triggering $triggering,
        GameState $state,
        int $seat,
        CardInstance $legend,
        array $paid = [],
    ): Reached {
        $owner = $state->seat($seat);
        $owner = $owner->withCards(ZoneKind::Legends, array_map(
            static fn (CardInstance $card): CardInstance => $card->id === $legend->id ? $card->withFaceUp(true) : $card,
            $owner->cards(ZoneKind::Legends),
        ))->withTurnActions($owner->soldThisTurn, $legend->id);
        $reached = $triggering->reach($state->withSeat($owner), SkippedGenre::Call, [$legend]);

        return $reached->then($triggering->spent($reached->state, $paid)); // E8/2.18: a Legend paid with
    }
}
