<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Play;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Game\Card\PrintedCards;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * 2.7.1, 2.7.6 — THE ONE READING of what a card costs to play from the hand, at a state.
 *
 * <a id="une-lecture"></a>
 * Today it is the PRINTED cost (`PrintedCards`): no effect is in progress yet. 2.7.6 says an effect may raise or lower
 * it; fiche 3.1 replaces the body of `of()` by the derived value, read from `GameState::$effects` — which is why the
 * state is a parameter. Everything that needs a cost (what is offered, what the payment owes, what the applier
 * checks) asks here, never `PrintedCards::card()->cost` directly. Never stored in a state (E5-5).
 *
 * Only Characters, Events and Stages have a cost (2.7.5): asking the cost of another card throws. A card of those
 * three categories whose corpus entry prints NO cost (`cost: null` — some Events of the tracked corpus) has an
 * UNKNOWN cost, returned as null and never read as zero: it is not offered and its play is refused, a gap of the
 * corpus named by fiche 2.3, never a guess.
 */
#[Draft]
final readonly class CurrentCost
{
    private const array COSTED = [
        OnePieceCardCategory::Character, OnePieceCardCategory::Event, OnePieceCardCategory::Stage,
    ];

    public function __construct(private PrintedCards $cards)
    {
    }

    public function of(GameState $state, CardInstance $card): ?int
    {
        $printed = $this->cards->card($card->cardNumber);
        if (!in_array($printed->category, self::COSTED, true)) {
            throw new \LogicException(sprintf(
                'Card %s (%s) has no cost: only Characters, Events and Stages have one (2.7.5).',
                $card->id,
                $card->cardNumber,
            ));
        }

        return $printed->cost;
    }
}
