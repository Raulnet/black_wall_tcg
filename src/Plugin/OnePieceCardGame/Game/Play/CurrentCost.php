<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Play;

use App\Plugin\OnePieceCardGame\Game\Card\PrintedCards;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Effect\CountedValues;
use App\Plugin\OnePieceCardGame\Game\Effect\DerivedValue;
use App\Plugin\OnePieceCardGame\Game\Effect\NoCountedValues;
use App\Plugin\OnePieceCardGame\Game\Effect\NoPermanentEffects;
use App\Plugin\OnePieceCardGame\Game\Effect\PermanentEffects;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;

/**
 * 2.7.1, 2.7.6 — THE ONE READING of what a card costs, at a state, recomputed at each read.
 *
 * <a id="une-lecture"></a>
 * **The formula**: the printed cost — or the BASE cost an effect sets, the highest of several (4.9.2.2) —, plus every
 * raise and reduction of the effects in progress on the card and of the permanent effects valid now
 * (`Effect/DerivedValue`). The sum may be negative « pendant le calcul » and counts every modification with that
 * negative value (1.3.6.2.1); « Le coût d'une carte devenu négatif est considéré comme étant de 0 en dehors du
 * calcul » (1.3.6.2): the value returned is never below zero. Everything that needs a cost — what is offered, what the
 * payment owes, what the applier checks — asks here, at the same state, so the same number. Never stored (E5-5).
 *
 * Only Characters, Events and Stages have a cost (2.7.5): asking the cost of another card throws. A cost printed « - »
 * is read as 0 (`PrintedCost`, ADR 0253): the card is offered and played without resting a DON!!.
 */
#[Draft]
final readonly class CurrentCost
{
    private DerivedValue $derived;

    public function __construct(
        private PrintedCards $cards,
        PermanentEffects $permanents = new NoPermanentEffects(),
        CountedValues $counts = new NoCountedValues(),
    ) {
        $this->derived = new DerivedValue($permanents, $counts);
    }

    public function of(GameState $state, CardInstance $card): int
    {
        $printed = PrintedCost::value($this->cards->card($card->cardNumber));
        if (null === $printed) {
            throw new \LogicException(sprintf(
                'Card %s (%s) has no cost: only Characters, Events and Stages have one (2.7.5).',
                $card->id,
                $card->cardNumber,
            ));
        }

        return max(0, $this->derived->of($state, $card, $printed, ModifiedValue::BaseCost, ModifiedValue::Cost));
    }

    /** 4.9.2, 4.9.2.2 — the base cost: printed, or fixed by an effect (the highest); null when it has no cost. */
    public function base(GameState $state, CardInstance $card): ?int
    {
        $printed = PrintedCost::value($this->cards->card($card->cardNumber));

        return null === $printed ? null : $this->derived->base($state, $card, $printed, ModifiedValue::BaseCost);
    }
}
