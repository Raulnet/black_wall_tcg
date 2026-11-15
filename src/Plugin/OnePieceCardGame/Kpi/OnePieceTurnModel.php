<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Kpi;

/**
 * The deterministic turn model of the deck analysis — one-piece E3/2.2, the two tables and the deck exhaustion of
 * `document/deck-analyse/game-model.md#tables` and `#epuisement`, which this service never contradicts.
 *
 * A turn T is the T-th turn OF THE MEASURED SEAT, starting at 1. No card effect is read: only what the rulebook
 * imposes on every game.
 */
final class OnePieceTurnModel
{
    /** The deck holds exactly 50 cards (5.1.2). */
    public const DECK_SIZE = 50;

    /** The opening hand is 5 cards, and a mulligan draws 5 again (5.2.1.6). */
    public const OPENING_HAND = 5;

    /** The DON!! deck holds 10 cards (5.1.2), so the Cost area holds 10 DON!! at most. */
    public const DON_DECK_SIZE = 10;

    /** The DON!! phase places 2 DON!! (6.4.1), or what remains of the DON!! deck (6.4.2, 6.4.3). */
    public const DON_PER_TURN = 2;

    /** The Draw phase draws 1 card (6.3.1); the first player places 1 DON!! on its first turn (6.4.1). */
    public const FIRST_TURN_SINGLE = 1;

    /**
     * The cards seen at turn T, Life excluded: the kept opening hand (5.2.1.6) plus the draws, the first player
     * skipping its first one (6.3.1) — 5 + (T − 1) first, 5 + T second.
     */
    public function cardsSeen(OnePieceSeat $seat, int $turn): int
    {
        $this->assertTurn($turn);

        return self::OPENING_HAND + $turn - (OnePieceSeat::First === $seat ? self::FIRST_TURN_SINGLE : 0);
    }

    /**
     * The DON!! available at turn T: 2 per turn, 1 on the first player's first turn (6.4.1), capped by the DON!!
     * deck (6.4.2, 6.4.3). Without effects every DON!! is refreshed for the turn (6.2.3, 6.2.4).
     */
    public function donAvailable(OnePieceSeat $seat, int $turn): int
    {
        $this->assertTurn($turn);
        $placed = self::DON_PER_TURN * $turn;
        if (OnePieceSeat::First === $seat) {
            $placed -= self::DON_PER_TURN - self::FIRST_TURN_SINGLE;
        }

        return min($placed, self::DON_DECK_SIZE);
    }

    /**
     * The deck after setup: 50 − 5 − Life (5.2.1.6, 5.2.1.7).
     */
    public function deckAfterSetup(int $life): int
    {
        $this->assertLife($life);

        return self::DECK_SIZE - self::OPENING_HAND - $life;
    }

    /**
     * The seat's turn at which its deck is empty, and the game lost as soon as it is (9.2.1.2): the
     * (45 − Life)-th draw, so turn 46 − Life first (no draw on turn 1, 6.3.1) and 45 − Life second.
     */
    public function exhaustionTurn(OnePieceSeat $seat, int $life): int
    {
        $draws = $this->deckAfterSetup($life);

        return $draws + (OnePieceSeat::First === $seat ? self::FIRST_TURN_SINGLE : 0);
    }

    private function assertTurn(int $turn): void
    {
        if ($turn < 1) {
            throw new \InvalidArgumentException(sprintf('A turn starts at 1, %d given.', $turn));
        }
    }

    private function assertLife(int $life): void
    {
        if ($life < 0 || $life > self::DECK_SIZE - self::OPENING_HAND) {
            throw new \InvalidArgumentException(sprintf('A Life value of %d does not fit the deck.', $life));
        }
    }
}
