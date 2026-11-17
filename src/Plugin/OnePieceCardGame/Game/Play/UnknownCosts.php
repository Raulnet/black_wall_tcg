<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Play;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 2.7.5 — the cards of a hand that the Main phase could play (`PlayableCards`), or the Counter step activate (an
 * Event with `[Contre]`, 7.1.3.1.2), but whose cost the corpus does NOT print (`CurrentCost` returns null: the
 * official list prints « - »). They are never offered and their play is
 * refused; this reading makes that refusal VISIBLE instead of silent — a named answer the report of what a game did
 * not execute (fiche 4.2) reads beside the offer, without anything added to the state.
 *
 * Unknown is not zero: the day the « - » is decided to mean 0, `CurrentCost::of()` changes and this list empties.
 */
#[Draft]
final readonly class UnknownCosts
{
    public const string REASON = 'cost_not_printed';

    public function __construct(
        private PlayableCards $playable,
        private CurrentCost $cost,
    ) {
    }

    /**
     * The identities of `$seat`'s hand cards left out of the offer for a cost the corpus does not print, hand order.
     *
     * @return list<string>
     */
    public function inHand(GameState $state, int $seat): array
    {
        $unknown = [];
        foreach ($state->seat($seat)->zone(ZoneKind::Hand)->cards as $card) {
            $number = $card->cardNumber;
            $usable = $this->playable->isPlayable($number) || $this->playable->isCounterEvent($number);
            if ($usable && null === $this->cost->of($state, $card)) {
                $unknown[] = $card->id;
            }
        }

        return $unknown;
    }
}
